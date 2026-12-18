<h1 class="titulo-principal"><i class="fas fa-cogs"></i> <?php echo $this->titlesection; ?></h1>
<div class="container-fluid">
	<form class="text-left" method="post" action="<?php echo $this->routeform; ?>" data-bs-toggle="validator">
		<div class="content-dashboard">
			<input type="hidden" name="csrf" id="csrf" value="<?php echo $this->csrf ?>">
			<input type="hidden" name="csrf_section" id="csrf_section" value="<?php echo $this->csrf_section ?>">
			<?php $esHome = $this->getObjectVariable($this->content, 'pagina_id') == 1; ?>
			<?php if ($this->content->pagina_id) { ?>
				<input type="hidden" name="id" id="id" value="<?= Core_Model_IdCrypt::encrypt($this->content->pagina_id); ?>" />
			<?php } ?>

			<div class="row">
				<div class="col-12 col-md-6 form-group">
					<label for="pagina_titulo" class="control-label">Título</label>
					<label class="input-group">
						<div class="input-group-prepend">
							<span class="input-group-text input-icono fondo-verde-claro "><i class="fas fa-pencil-alt"></i></span>
						</div>
						<input type="text" value="<?= $this->e($this->getObjectVariable($this->content, 'pagina_titulo')) ?>"
							name="pagina_titulo" id="pagina_titulo" class="form-control" required>
					</label>
					<div class="help-block with-errors"></div>
				</div>

				<?php if (!$esHome) { ?>
					<div class="col-12 col-md-6 form-group">
						<label for="pagina_slug" class="control-label">Dirección</label>
						<label class="input-group">
							<div class="input-group-prepend">
								<span class="input-group-text input-icono fondo-morado "><i class="fas fa-link"></i></span>
							</div>
							<input type="text" value="<?= $this->e($this->getObjectVariable($this->content, 'pagina_slug')) ?>"
								name="pagina_slug" id="pagina_slug" class="form-control" placeholder="about">
						</label>
						<div class="help-block">Si se deja vacía se genera a partir del título. Quedará como /page/about o
							/page/about/vision.</div>
					</div>

					<div class="col-12 col-md-6 form-group">
						<label for="pagina_padre" class="control-label">Depende de</label>
						<label class="input-group">
							<div class="input-group-prepend">
								<span class="input-group-text input-icono fondo-azul "><i class="fas fa-sitemap"></i></span>
							</div>
							<select class="form-control" name="pagina_padre" id="pagina_padre">
								<option value="0">Ninguna (página principal)</option>
								<?php foreach ($this->list_padres as $padre) { ?>
									<option value="<?= (int) $padre->pagina_id ?>" <?php if ($this->getObjectVariable($this->content, 'pagina_padre') == $padre->pagina_id) {
											 echo "selected";
										 } ?>><?= $this->e($padre->pagina_titulo) ?>
									</option>
								<?php } ?>
							</select>
						</label>
					</div>
				<?php } ?>

				<div class="col-12 col-md-6 form-group">
					<label for="pagina_banner_tipo" class="control-label">Banner</label>
					<label class="input-group">
						<div class="input-group-prepend">
							<span class="input-group-text input-icono fondo-rosado "><i class="far fa-images"></i></span>
						</div>
						<select class="form-control" name="pagina_banner_tipo" id="pagina_banner_tipo">
							<?php foreach ($this->list_pagina_banner_tipo as $key => $value) { ?>
								<option value="<?= $key ?>" <?php if ($this->getObjectVariable($this->content, 'pagina_banner_tipo') == $key) {
										echo "selected";
									} ?>><?= $value ?></option>
							<?php } ?>
						</select>
					</label>
					<div class="help-block">Las imágenes se cargan después, en Administrar Publicidad.</div>
				</div>

				<div class="col-12 form-group">
					<label for="pagina_descripcion" class="control-label">Descripción para buscadores</label>
					<label class="input-group">
						<div class="input-group-prepend">
							<span class="input-group-text input-icono fondo-cafe "><i class="fas fa-search"></i></span>
						</div>
						<input type="text" value="<?= $this->e($this->getObjectVariable($this->content, 'pagina_descripcion')) ?>"
							name="pagina_descripcion" id="pagina_descripcion" class="form-control" maxlength="255">
					</label>
				</div>

				<?php // Una pagina nueva se crea visible y en el menu: es lo que se espera al crearla. ?>
				<div class="col-6 col-md-3 form-group">
					<label class="control-label">Mostrar en el menú</label>
					<input type="checkbox" name="pagina_menu" value="1" class="form-control switch-form" <?php if (!$this->content || $this->content->pagina_menu) {
						echo "checked";
					} ?>>
				</div>

				<div class="col-6 col-md-3 form-group">
					<label class="control-label">Página activa</label>
					<input type="checkbox" name="pagina_estado" value="1" class="form-control switch-form" <?php if (!$this->content || $this->content->pagina_estado) {
						echo "checked";
					} ?>>
				</div>
			</div>
		</div>
		<div class="botones-acciones">
			<button class="btn btn-guardar" type="submit">Guardar</button>
			<a href="<?php echo $this->route; ?>" class="btn btn-cancelar">Cancelar</a>
		</div>
	</form>
</div>
<?php // Librerias que usa solo este formulario (ver contenido/manage.php). ?>
<!-- Interruptores Si/No (.switch-form) -->
<script src="/components/bootstrap-toggle/bootstrap5-toggle.jquery.min.js"></script>
