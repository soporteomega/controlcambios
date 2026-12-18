<?php
// Paginación de los listados del panel: usa el parcial común (app/layout/partials/ui/pager.php).
$p = $this->paginacion;
$q = $_GET;
unset($q['pagina']);
echo Core_Model_Ui::parcial('pager', array(
	'total' => (int) $p['total'],
	'pagina' => (int) $p['pagina'],
	'paginas' => (int) $p['paginas'],
	'url' => fn($n) => '?' . http_build_query(array('pagina' => $n) + $q),
	'unidad' => $unidadPaginas ?? array('registro', 'registros'),
));
