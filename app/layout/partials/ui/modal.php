<?php
/**
 * Modal con <dialog> y un formulario POST. Recibe:
 *  $id, $titulo (string), $accion (URL), $oculto (HTML de campos ocultos, ya escapado)
 *  $cuerpo (HTML), $boton (texto), $clase (clase del botón: '' primario, btn--danger-solid…)
 *  $descripcion (string, opcional)
 */
use Core_Model_Ui as Ui;
?>
<dialog id="<?= Ui::e($id) ?>" aria-labelledby="<?= Ui::e($id) ?>_t">
  <form method="post" action="<?= Ui::e($accion) ?>">
    <?= $oculto ?>
    <div class="modal__head"><h2 id="<?= Ui::e($id) ?>_t"><?= Ui::e($titulo) ?></h2><?php if (!empty($descripcion)) { ?><p><?= Ui::e($descripcion) ?></p><?php } ?></div>
    <?= $cuerpo ?>
    <div class="modal__actions"><button class="btn btn--ghost" type="button" data-cerrar>Volver</button><button class="btn <?= Ui::e($clase ?? '') ?>"><?= Ui::e($boton) ?></button></div>
  </form>
</dialog>
