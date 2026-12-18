<?php
/**
 * Token CSRF por seccion, guardado en la sesion.
 *
 * El token es ESTABLE: una vez creado para una seccion, vive lo que vive la
 * sesion y no se rota en cada peticion. Ver la nota de abajo en generateCode().
 */

class Core_Model_Csrf
{
     public function __construct($section)
     {
          $this->generateCode($section);
     }

     public function deleteCode($section)
     {
          $csrf = Session::getInstance()->get('csrf');
          if (is_array($csrf) && isset($csrf[$section])) {
               unset($csrf[$section]);
               Session::getInstance()->set('csrf', $csrf);
          }
     }

     /**
      * Devuelve el token de la seccion, creandolo solo si todavia no existe.
      *
      * NO rotar el token aca. Antes esta linea era incondicional
      * ($csrf[$section] = $this->getRandomCode(20)) y pisaba el token en cada
      * peticion, porque el constructor de Controllers_Abstract instancia esta
      * clase en toda peticion del panel. El sintoma: se abre un listado (los
      * enlaces de eliminar llevan el token incrustado en el HTML), se entra a
      * una pantalla de edicion —lo que rota la seccion—, se vuelve atras con el
      * boton del navegador y el boton de eliminar ya no borra nada. Recargar el
      * listado lo "arregla", asi que se reporta como problema de cache.
      *
      * Un token estable por sesion y por seccion sigue siendo la defensa
      * completa: lo que protege es que un tercer origen no puede leerlo. Aca
      * ademas nunca se consumia al validarlo, asi que rotarlo no aportaba nada.
      */
     public function generateCode($section)
     {
          $csrf = Session::getInstance()->get('csrf');
          if (!is_array($csrf)) {
               $csrf = array();
          }
          if (isset($csrf[$section]) && is_string($csrf[$section]) && $csrf[$section] !== '') {
               return $csrf[$section];
          }
          $csrf[$section] = $this->getRandomCode(20);
          Session::getInstance()->set('csrf', $csrf);
          return $csrf[$section];
     }


     public function getRandomCode($length)
     {
          // random_bytes() es criptográficamente seguro (reemplaza rand())
          return bin2hex(random_bytes((int) ceil($length / 2)));
     }
}
