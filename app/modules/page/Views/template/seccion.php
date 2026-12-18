<?php
/*
 * Contenedor de seccion (contenido_tipo 2 y 3).
 *
 * Pinta el contenedor y adentro pinta cada hijo segun su tipo:
 *
 *   tipo 5  contenido suelto   -> disenio{N}.php
 *   tipo 6  carrousel          -> carrousel.php
 *   tipo 7  acordion           -> acordion.php
 *   tipo 8  slider             -> slider.php
 *
 * Variables que llegan de contenedor.php:
 *   $contenedor    fila del contenedor
 *   $rescontenido  array con 'detalle' y 'hijos'
 */

// Color y fondo del contenedor. cssColor() descarta lo que no sea un color:
// el valor termina dentro de un atributo style y sin validarlo se podria
// cerrar la regla e inyectar CSS.
$color = $this->cssColor($contenedor->contenido_fondo_color);
$fondo = $this->mediaFile($contenedor->contenido_fondo_imagen);

// Alineacion de la fila de hijos.
if ($contenedor->contenido_columna_alineacion == 2) {
	$alineacion = "justify-content-center text-center";
} else if ($contenedor->contenido_columna_alineacion == 3) {
	$alineacion = "justify-content-end text-end";
} else if ($contenedor->contenido_columna_alineacion == 4) {
	$alineacion = "justify-content-around text-center";
} else if ($contenedor->contenido_columna_alineacion == 5) {
	$alineacion = "justify-content-between text-start";
} else {
	$alineacion = "justify-content-start text-start";
}

// Sin espacios entre columnas. En Bootstrap 5 la clase es g-0; antes decia
// no-gutters, que es de Bootstrap 4, asi que la opcion no hacia nada.
//
// "Con espacios" antes quedaba en cadena vacia: eso le deja a Bootstrap solo
// el gutter horizontal por defecto y ninguno vertical, asi que dos tarjetas
// que bajan de fila (por ejemplo 4 tarjetas de a 2 por fila) quedaban pegadas
// arriba/abajo aunque a los costados si tuvieran separacion.
$espacios = ($contenedor->contenido_columna_espacios == 2 || $contenedor->contenido_columna_espacios == 4) ? "g-0" : "g-4";

$enlace = $this->href($contenedor->contenido_enlace);

// Los anchos se guardan como clases col-sm-* de Bootstrap 3, donde "sm"
// significaba "de tablet para arriba". En Bootstrap 5 ese mismo prefijo
// arranca en 576px, asi que un col-sm-3 mete cuatro columnas por fila ya en
// un telefono apaisado. El mapa traduce cada ancho guardado a una escala de
// tres pasos — movil apilado, tablet de a dos, escritorio el ancho elegido —
// sin tocar lo que se guarda ni el formulario del administrador.
//
// col-sm-3 es el unico que no apila del todo: cuatro columnas suelen ser
// iconos o cifras, que de a dos se siguen leyendo y evitan una tira vertical
// larguisima.
//
// Un valor que no este en el mapa se devuelve tal cual: puede ser una clase
// puesta a mano y la traduccion no tiene por que romperla.
$anchos = array(
	"col-sm-12" => "col-12",
	"col-sm-9"  => "col-12 col-lg-9",
	"col-sm-8"  => "col-12 col-lg-8",
	"col-sm-6"  => "col-12 col-md-6",
	"col-sm-4"  => "col-12 col-sm-6 col-lg-4",
	"col-sm-3"  => "col-6 col-md-4 col-lg-3",
);

// El contenedor de seccion normalmente no tiene ancho guardado, y ahi tiene
// que seguir sin clase: un <section> que no era columna se llevaria los
// gutters laterales de Bootstrap y cambiaria el layout de todas las paginas.
// Los hijos, en cambio, estan adentro de un .row, asi que sin ancho van a
// col-12.
$ancho_seccion = trim((string) $contenedor->contenido_columna);
if (isset($anchos[$ancho_seccion])) {
	$ancho_seccion = $anchos[$ancho_seccion];
}
?>

<?php
/*
  El ancla de la seccion. La escribe el editor en el administrador para que el
  enlace del menu se lea (/#nosotros); vacia se cae a "seccion-<id>", que es lo
  que el sitio emitia antes de que el campo existiera y lo que mantiene
  funcionando cualquier enlace ya publicado.

  Page_Model_Menu resuelve lo mismo para armar el href: los dos extremos del
  enlace salen de ahi a proposito, si esto cambia el enlace deja de llevar a
  ningun lado.
*/
$ancla = Page_Model_Menu::ancla($contenedor);
?>

<section id="<?= $this->e($ancla) ?>"
	class="id_<?= (int) $contenedor->contenido_id ?> <?= $this->e($ancho_seccion) ?> contenedor-seccion <?php if ($contenedor->contenido_fondo_imagen_tipo == 2) { ?>dinamica<?php } ?>"
	style="<?php if ($color) { ?>--dsn-bg:<?= $color ?>;<?php } ?><?php if ($fondo) { ?>--dsn-bg-image:url('/images/<?= $fondo ?>')<?php } ?>">

	<div class="content-box container">

		<?php if ($contenedor->contenido_titulo_ver == 1) { ?>
			<h2><?= $this->richText($contenedor->contenido_titulo) ?></h2>
		<?php } ?>

		<?php if ($contenedor->contenido_imagen) { ?>
			<div class="imagen-seccion">
				<picture><?= $this->raw($this->fuenteMovil($contenedor->contenido_imagen_responsive)) ?>
					<img src="/images/<?= $this->mediaFile($contenedor->contenido_imagen) ?>" class="img-fluid" alt="<?= $this->eText($contenedor->contenido_titulo) ?>"></picture>
			</div>
		<?php } ?>

		<?php if ($contenedor->contenido_introduccion) { ?>
			<div class="descripcion-seccion"><?= $this->richText($contenedor->contenido_introduccion) ?></div>
		<?php } ?>

		<?php if ($contenedor->contenido_descripcion) { ?>
			<div class="descripcion-seccion"><?= $this->richText($contenedor->contenido_descripcion) ?></div>
		<?php } ?>

		<?php if ($enlace) { ?>
			<div class="boton">
				<?php // El texto se leia de "contenedor_vermas", que no existe: la
					// propiedad es contenido_vermas. Por ese typo el boton decia
					// siempre "VER MAS". ?>
				<a href="<?= $enlace ?>" <?php if ($contenedor->contenido_enlace_abrir == 1) { ?>target="_blank"
						rel="noopener noreferrer" <?php } ?> class="btn btn-vermas btn-vermas-principal">
					<?php if ($contenedor->contenido_vermas) { ?>
						<?= $this->e($contenedor->contenido_vermas) ?>
					<?php } else { ?>
						Ver Más
					<?php } ?>
				</a>
			</div>
		<?php } ?>

		<?php if (isset($rescontenido['hijos']) && count($rescontenido['hijos']) > 0) { ?>
			<div class="row fila-contenidos <?= $alineacion ?> <?= $espacios ?>">

				<?php foreach ($rescontenido['hijos'] as $rescolumna) { ?>
					<?php
					$columna = $rescolumna['detalle'];
					$hijos = isset($rescolumna['hijos']) ? $rescolumna['hijos'] : array();

					// Ruta del template del disenio elegido. Se calcula aca, en cada
					// vuelta del foreach: antes se asignaba dentro de un if/else sin
					// rama por defecto, asi que un item con un disenio no contemplado
					// se quedaba con la ruta de la vuelta anterior y se pintaba con
					// el template equivocado.
					$disenio = (int) $columna->contenido_disenio;
					$disenio_ruta = APP_PATH . "modules/page/Views/template/disenio" . $disenio . ".php";
					if ($disenio < 1 || !file_exists($disenio_ruta)) {
						$disenio_ruta = "";
					}
					?>

					<?php
					$ancho_columna = trim((string) $columna->contenido_columna);
					if (isset($anchos[$ancho_columna])) {
						$ancho_columna = $anchos[$ancho_columna];
					} else if ($ancho_columna === "") {
						$ancho_columna = "col-12";
					}
					?>

					<div class="<?= $this->e($ancho_columna) ?>">

						<?php if ($columna->contenido_tipo == 5) { ?>

							<?php $contenido = $columna; ?>
							<?php if ($disenio_ruta) { ?>
								<?php include($disenio_ruta); ?>
							<?php } ?>

						<?php } else if ($columna->contenido_tipo == 6) { ?>

							<?php // El carrusel usa los mismos disenios que el contenido
										// suelto. Antes tenia su propio if/else que solo llegaba
										// hasta el 5: elegir el 6 o cualquiera de los nuevos
										// dejaba los items sin pintar. ?>
							<?php $carrousel = $hijos; ?>
								<div
									class="<?php if ($columna->contenido_columna_espacios == 1 || $columna->contenido_columna_espacios == 3) { ?>con-espacios<?php } ?>">
								<?php include(APP_PATH . "modules/page/Views/template/carrousel.php"); ?>
								</div>

						<?php } else if ($columna->contenido_tipo == 7) { ?>

							<?php $acordioncontent = $hijos; ?>
							<?php include(APP_PATH . "modules/page/Views/template/acordion.php"); ?>

						<?php } else if ($columna->contenido_tipo == 8) { ?>

							<?php // El slider tiene su propia lista de disenios, aparte de la
										// del contenido: se guardan en la misma columna
										// (contenido_disenio) pero un slider nunca usa un disenio
										// de contenido ni al reves. El registro resuelve que
										// template incluir y con que modo inicializarlo, y manda al
										// disenio 1 cualquier valor que no sea de esta lista (los
										// sliders creados antes de que el selector existiera
										// quedaron con lo que hubiera del grupo de radios de
										// contenido, que para ellos no significa nada). ?>
							<?php $slidercontent = $hijos; ?>
							<?php $sliderModo = Page_Model_Slider_Registry::modo($columna->contenido_disenio); ?>
							<?php include(Page_Model_Slider_Registry::template($columna->contenido_disenio)); ?>

						<?php } ?>

					</div>
				<?php } ?>

			</div>
		<?php } ?>

	</div>
</section>