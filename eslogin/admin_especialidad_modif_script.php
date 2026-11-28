<?php
require_once __DIR__.'/includes/bootstrap.php';
require __DIR__.'/includes/form-submit.php';

$message = svl_admin_form('admin_especialidad_visul.php?seccion=especialidades', static function () {
    $name = svl_admin_text('nombre_especialidad', 'Nombre de la especialidad', true);
    $id = svl_admin_number('id_destino', 'Especialidad');
    $current = svl_admin_place('destinos_svl', $id);
    $slug = svl_admin_existing_slug($current['nombre_pagina_destino']);
    $country = svl_admin_number('id_pais', 'Destino');
    $image = svl_admin_image();
    $active = svl_admin_text('activo', 'Activo') === 'on' ? 1 : 0;
    $root = dirname(__DIR__).'/viajes';
    $filename = $image['name'] ?? null;
    svl_admin_save(
        'UPDATE destinos_svl SET id_pais=?, destino=?, nombre_pagina_destino=?, imagen_destino=COALESCE(?, imagen_destino), activo=? WHERE id_destino=?',
        array($country, $name, $slug, $filename, $active, $id),
        static function () use ($root, $slug, $filename, $image) {
            $directory = $root.'/'.$slug;
            svl_admin_directory($directory);
            svl_admin_template($root.'/Alaska/viajes-Alaska.php', $directory.'/viajes-'.$slug.'.php');
            svl_admin_template($root.'/Alaska/viaje-Alaska.php', $directory.'/viaje-'.$slug.'.php');
            if ($image !== null) {
                svl_admin_store_image($image, $directory.'/img/'.$filename);
            }
        }
    );
    return 'Especialidad modificada correctamente.';
});
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<HTML>
<HEAD>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
	<TITLE>Modificada especialidad</TITLE>
</HEAD>
<body>
<table width="800px"  border="0" cellspacing="0" cellpadding="0">
	<tr>
		<td colspan="2"><img src="top.jpg" width="800" height="120" ></td>
	</tr>
	<tr>
		<td valign="top" width="200">
<?php
		include("includes/menu.php");
 ?>
 		</td>
		<td width="600">
			<?php echo htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
		</td>
	</tr>
</table>
</body>
</HTML>
