<?php
/**
 * Campo de formulario: label arriba, ayuda y error debajo. Recibe:
 *  $id, $nombre, $etiqueta (string); $tipo (text|email|tel|date|textarea|select…)
 *  $valor (string), $requerido (bool), $ayuda (string), $error (string), $ancho (2..12)
 *  $opciones (array valor => texto, para select), $atributos (string HTML extra ya escapado)
 */
use Core_Model_Ui as Ui;

$tipo = $tipo ?? 'text';
$valor = (string) ($valor ?? '');
$describe = trim((!empty($ayuda) ? "{$id}_a " : '') . "{$id}_e");
$attr = 'class="control" id="' . Ui::e($id) . '" name="' . Ui::e($nombre) . '" aria-describedby="' . Ui::e($describe) . '"'
  . (!empty($requerido) ? ' required' : '') . (!empty($error) ? ' aria-invalid="true"' : '') . (isset($atributos) ? ' ' . $atributos : '');
?>
<div class="campo<?= !empty($ancho) && $ancho < 12 ? ' campo--' . (int) $ancho : '' ?>">
  <label class="campo__etiqueta" for="<?= Ui::e($id) ?>"><?= Ui::e($etiqueta) ?><?= !empty($requerido) ? '<span class="obligatorio" aria-hidden="true">*</span>' : '' ?></label>
  <?php if ($tipo === 'textarea') { ?>
    <textarea <?= $attr ?>><?= Ui::e($valor) ?></textarea>
  <?php } elseif ($tipo === 'select') { ?>
    <select <?= $attr ?>><?php foreach ($opciones ?? array() as $k => $t) { ?><option value="<?= Ui::e($k) ?>"<?= (string) $k === $valor ? ' selected' : '' ?>><?= Ui::e($t) ?></option><?php } ?></select>
  <?php } else { ?>
    <input <?= $attr ?> type="<?= Ui::e($tipo) ?>" value="<?= Ui::e($valor) ?>">
  <?php } ?>
  <?php if (!empty($ayuda)) { ?><p class="campo__ayuda" id="<?= Ui::e($id) ?>_a"><?= Ui::e($ayuda) ?></p><?php } ?>
  <p class="campo__error" id="<?= Ui::e($id) ?>_e"><?= Ui::e($error ?? '') ?></p>
</div>
