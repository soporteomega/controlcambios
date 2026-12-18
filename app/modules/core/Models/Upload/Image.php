<?php

/**
 * Subida y optimizacion de imagenes.
 *
 * Toda imagen que entra se redimensiona al limite configurado y se reescribe
 * en WebP, que suele pesar entre un 25% y un 35% menos que el JPEG o PNG
 * equivalente. Antes se guardaba el archivo original tal cual: los limites por
 * defecto eran de 19200px y 2GB, asi que la condicion de redimensionado no se
 * cumplia nunca.
 *
 * La API publica (upload, uploadmultiple, delete, changeConfig) se mantiene
 * igual que antes para no tocar los controladores que ya la usan.
 */
class Core_Model_Upload_Image
{
    /** Tipos MIME aceptados. Se valida con finfo, no con $_FILES['type'], que lo controla el cliente. */
    private $_exts = array("image/jpg", "image/jpeg", "image/png", "image/gif", "image/webp");

    private $_width = 1920;   // Ancho maximo. Solo se reduce, nunca se amplia.
    private $_height = 1920;  // Alto maximo.
    private $_size = 8388608; // Peso maximo de entrada: 8 MB.
    private $_quality = 82;   // Calidad de JPEG/WebP. 82 es el punto donde deja de notarse a simple vista.
    private $_webp = true;    // Convertir la salida a WebP.

    /** Extensiones que nunca deben quedar en el directorio publico. */
    private $_blocked = array('php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'exe', 'sh', 'cgi', 'pl', 'htaccess');

    public function changeConfig($exts, $size, $width, $height)
    {
        if ($exts != null) {
            $this->_exts = $exts;
        }
        if ($width != null) {
            $this->_width = $width;
        }
        if ($height != null) {
            $this->_height = $height;
        }
        if ($size != null) {
            $this->_size = $size;
        }
    }

    /**
     * Desactiva la conversion a WebP. Necesario para el favicon y para
     * cualquier imagen que deba conservar su formato original.
     */
    public function setWebp($enabled)
    {
        $this->_webp = (bool) $enabled;
    }

    public function setQuality($quality)
    {
        $quality = (int) $quality;
        if ($quality >= 1 && $quality <= 100) {
            $this->_quality = $quality;
        }
    }

    public function upload($image)
    {
        if (!isset($_FILES[$image]) || !isset($_FILES[$image]['tmp_name'])) {
            return false;
        }
        if ($_FILES[$image]['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        return $this->_handle(
            $_FILES[$image]['tmp_name'],
            $_FILES[$image]['name'],
            $_FILES[$image]['size']
        );
    }

    public function uploadmultiple($image)
    {
        if (!isset($_FILES[$image]) || !is_array($_FILES[$image]['tmp_name'])) {
            return false;
        }

        $images = array();
        foreach ($_FILES[$image]['tmp_name'] as $key => $tmp_name) {
            if ($_FILES[$image]['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }
            $name = $this->_handle(
                $tmp_name,
                $_FILES[$image]['name'][$key],
                $_FILES[$image]['size'][$key]
            );
            if ($name !== false) {
                $images[$key] = "images/" . $name;
            }
        }

        if (count($images) > 0) {
            return $images;
        }
        return false;
    }

    public function delete($image)
    {
        if ($image != '' && file_exists(IMAGE_PATH . $image)) {
            unlink(IMAGE_PATH . $image);
            return true;
        }
        return false;
    }

    /**
     * Valida, optimiza y guarda un archivo subido. Devuelve el nombre final o false.
     */
    private function _handle($tmp_name, $original_name, $size)
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp_name);

        if (!in_array($mime, $this->_exts) || $size > $this->_size) {
            return false;
        }

        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        if (in_array($extension, $this->_blocked)) {
            return false;
        }

        $dimensions = @getimagesize($tmp_name);
        if ($dimensions === false) {
            return false;
        }
        list($ancho_orig, $alto_orig) = $dimensions;

        $filename = $this->clearName(pathinfo($original_name, PATHINFO_FILENAME));
        if ($filename === '') {
            $filename = 'imagen';
        }

        // Un GIF animado pierde la animacion al pasar por GD, asi que se copia
        // sin tocar. Lo mismo para formatos que no sabemos reconstruir.
        $canProcess = $this->_isProcessable($mime) && !$this->_isAnimatedGif($tmp_name, $mime);

        $targetExt = $extension;
        if ($canProcess && $this->_webp && function_exists('imagewebp')) {
            $targetExt = 'webp';
        }

        $ruta = $this->_uniquePath($filename, $targetExt, $name);

        if (!$canProcess) {
            if (move_uploaded_file($tmp_name, $ruta)) {
                return $name;
            }
            return false;
        }

        $resized = ($ancho_orig > $this->_width || $alto_orig > $this->_height);

        if ($this->_optimize($tmp_name, $ruta, $mime, $targetExt, $ancho_orig, $alto_orig)) {
            // WebP con perdida no siempre gana: un logo pequenio de colores
            // planos pesa menos como PNG. Si no hubo que reducir el tamanio y
            // el resultado no es mas liviano, conservamos el archivo original.
            if (!$resized && filesize($ruta) >= $size) {
                unlink($ruta);
                $ruta = $this->_uniquePath($filename, $extension, $name);
                if (move_uploaded_file($tmp_name, $ruta)) {
                    return $name;
                }
                return false;
            }
            return $name;
        }

        // Si la optimizacion falla por cualquier motivo, no perdemos la subida.
        if (move_uploaded_file($tmp_name, $ruta)) {
            return $name;
        }
        return false;
    }

    /**
     * Redimensiona (solo hacia abajo) y reescribe la imagen en el formato destino.
     */
    private function _optimize($origen, $destino, $mime, $targetExt, $ancho_orig, $alto_orig)
    {
        $source = $this->_createFrom($origen, $mime);
        if ($source === false) {
            return false;
        }

        $source = $this->_fixOrientation($source, $origen, $mime);
        $ancho_orig = imagesx($source);
        $alto_orig = imagesy($source);

        // Escala manteniendo proporcion. Nunca se amplia una imagen pequenia.
        $ratio = min($this->_width / $ancho_orig, $this->_height / $alto_orig, 1);
        $ancho = max(1, (int) round($ancho_orig * $ratio));
        $alto = max(1, (int) round($alto_orig * $ratio));

        $canvas = imagecreatetruecolor($ancho, $alto);

        // Sin esto, un PNG o GIF con transparencia sale con fondo negro.
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $ancho, $alto, $transparent);
        imagealphablending($canvas, true);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $ancho, $alto, $ancho_orig, $alto_orig);
        imagedestroy($source);

        $ok = false;
        switch ($targetExt) {
            case 'webp':
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                // Que gane el modo con perdida o el modo sin perdida depende de
                // la imagen, no del formato: una foto guardada como PNG comprime
                // mucho mejor con perdida, y un logo de colores planos al reves.
                // Como no se puede saber de antemano, se generan ambos y se
                // conserva el mas liviano.
                $ok = $this->_writeWebp($canvas, $destino);
                break;
            case 'png':
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $ok = imagepng($canvas, $destino, 6); // 6 = buen balance. Antes estaba en 0: sin comprimir.
                break;
            case 'gif':
                $ok = imagegif($canvas, $destino);
                break;
            default:
                $ok = imagejpeg($canvas, $destino, $this->_quality); // Antes estaba en 100.
                break;
        }

        imagedestroy($canvas);
        return $ok;
    }

    /**
     * Escribe el WebP probando compresion con perdida y sin perdida, y deja
     * en disco unicamente el resultado mas liviano.
     */
    private function _writeWebp($canvas, $destino)
    {
        $lossy = imagewebp($canvas, $destino, $this->_quality);

        if (!defined('IMG_WEBP_LOSSLESS')) {
            return $lossy;
        }

        $alterno = $destino . '.lossless';
        $lossless = imagewebp($canvas, $alterno, IMG_WEBP_LOSSLESS);

        if (!$lossless) {
            @unlink($alterno);
            return $lossy;
        }

        if (!$lossy || filesize($alterno) < filesize($destino)) {
            rename($alterno, $destino);
            return true;
        }

        unlink($alterno);
        return true;
    }

    private function _isProcessable($mime)
    {
        switch ($mime) {
            case 'image/jpg':
            case 'image/jpeg':
                return function_exists('imagecreatefromjpeg');
            case 'image/png':
                return function_exists('imagecreatefrompng');
            case 'image/gif':
                return function_exists('imagecreatefromgif');
            case 'image/webp':
                return function_exists('imagecreatefromwebp');
        }
        return false;
    }

    private function _createFrom($origen, $mime)
    {
        switch ($mime) {
            case 'image/jpg':
            case 'image/jpeg':
                return @imagecreatefromjpeg($origen);
            case 'image/png':
                return @imagecreatefrompng($origen);
            case 'image/gif':
                return @imagecreatefromgif($origen);
            case 'image/webp':
                return @imagecreatefromwebp($origen);
        }
        return false;
    }

    /**
     * Las fotos de celular traen la rotacion en los metadatos EXIF en lugar de
     * en los pixeles. Sin esto salen acostadas.
     */
    private function _fixOrientation($source, $origen, $mime)
    {
        if ($mime !== 'image/jpeg' && $mime !== 'image/jpg') {
            return $source;
        }
        if (!function_exists('exif_read_data')) {
            return $source;
        }

        $exif = @exif_read_data($origen);
        if ($exif === false || empty($exif['Orientation'])) {
            return $source;
        }

        $angle = 0;
        switch ((int) $exif['Orientation']) {
            case 3:
                $angle = 180;
                break;
            case 6:
                $angle = -90;
                break;
            case 8:
                $angle = 90;
                break;
        }

        if ($angle === 0) {
            return $source;
        }

        $rotated = @imagerotate($source, $angle, 0);
        if ($rotated === false) {
            return $source;
        }

        imagedestroy($source);
        return $rotated;
    }

    /**
     * Un GIF animado contiene mas de un bloque de control grafico.
     */
    private function _isAnimatedGif($origen, $mime)
    {
        if ($mime !== 'image/gif') {
            return false;
        }

        $contents = @file_get_contents($origen);
        if ($contents === false) {
            return false;
        }

        return substr_count($contents, "\x00\x21\xF9\x04") > 1;
    }

    /**
     * Devuelve una ruta libre en IMAGE_PATH y deja el nombre final en $name.
     */
    private function _uniquePath($filename, $extension, &$name)
    {
        $name = $filename . '.' . $extension;
        $ruta = IMAGE_PATH . $name;

        $increment = 0;
        while (file_exists($ruta)) {
            $increment++;
            $name = $filename . $increment . '.' . $extension;
            $ruta = IMAGE_PATH . $name;
        }

        return $ruta;
    }

    private function clearName($str)
    {
        //Quitar tildes y ñ
        $tildes = array('á', 'é', 'í', 'ó', 'ú', 'ñ', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ');
        $vocales = array('a', 'e', 'i', 'o', 'u', 'n', 'A', 'E', 'I', 'O', 'U', 'N');
        $str = str_replace($tildes, $vocales, $str);
        //Quitar símbolos
        $str = preg_replace('/[^A-Za-z0-9_\- ]/', '', $str);
        //Quitar espacios
        $str = str_replace(" ", "_", $str);
        //Pasar a minúsculas
        return strtolower($str);
    }
}
