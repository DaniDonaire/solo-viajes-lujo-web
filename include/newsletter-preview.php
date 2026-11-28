<?php
/** Read-only context shared by the newsletter models linked from the admin. */
require_once __DIR__.'/sql.php';
require_once __DIR__.'/execute_sql.php';
header('Content-Type: text/html; charset=UTF-8');
$value = $_GET['id_lanza'] ?? '1';
if ($value === '') $value = '1';
$id_lanza = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
if ($id_lanza === false) {
    http_response_code(404);
    exit('Lanzamiento no encontrado.');
}
$idioma = ($_GET['idioma'] ?? 'es') === 'ca' ? 'ca' : 'es';
$svlPreviewConnection = null;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $svlPreviewConnection = seConnecter();
    $svlPreviewStatement = $svlPreviewConnection->prepare('SELECT * FROM lanzamientos WHERE id_lanzamiento=?');
    $svlPreviewStatement->execute(array($id_lanza));
    $svlPreviewLaunch = $svlPreviewStatement->get_result()->fetch_assoc();
    $svlPreviewStatement->close();
    $svlPreviewStatement = $svlPreviewConnection->prepare('SELECT id_news FROM newsletter WHERE id_lanzamiento=? LIMIT 1');
    $svlPreviewStatement->execute(array($id_lanza));
    $svlPreviewHasOffers = (bool) $svlPreviewStatement->get_result()->fetch_assoc();
    $svlPreviewStatement->close();
} catch (Throwable $error) {
    error_log('SVL newsletter preview unavailable (code '.(int) $error->getCode().').');
    http_response_code(503);
    exit('No se ha podido cargar la vista previa. Inténtalo de nuevo más tarde.');
} finally {
    if ($svlPreviewConnection instanceof mysqli) $svlPreviewConnection->close();
}
if (!$svlPreviewLaunch) {
    http_response_code(404);
    exit('Lanzamiento no encontrado.');
}
if (!$svlPreviewHasOffers) {
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Vista previa de newsletter</title><body><h1>'
        .htmlspecialchars($svlPreviewLaunch['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        .'</h1><p>Este lanzamiento todavía no tiene ofertas. Añade una oferta al lanzamiento para ver el modelo.</p></body></html>';
    exit;
}
$titulo = $svlPreviewLaunch['nombre'];
foreach (array('texto_click', 'logo', 'texto_cabecera', 'logo_pie_wrld', 'logo_pie_svl', 'logo_pie_eve', 'logo_pie_cru') as $svlPreviewField) {
    $$svlPreviewField = $svlPreviewLaunch[$svlPreviewField];
}
