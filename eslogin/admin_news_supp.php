<?php
require __DIR__.'/includes/form-submit.php';
$list = svl_admin_return_url('admin_news_visul.php');
$message = svl_admin_form($list, static function () {
    svl_admin_save('DELETE FROM newsletter WHERE id_news=?', array(svl_admin_number('id', 'Registro')));
    return 'Registro eliminado correctamente.';
});
header('Location: '.$list, true, 303);
exit;
