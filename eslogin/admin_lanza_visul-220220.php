<?php
require_once __DIR__.'/includes/bootstrap.php';
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET','HEAD'), true)) { http_response_code(405); header('Allow: GET, HEAD'); exit; }
$target = 'admin_lanza_visul.php';
if (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])) $target .= '?id='.(int) $_GET['id'];
header('Location: '.svl_configuration()['base_path'].'/eslogin/'.$target, true, 302);
exit;
