<?php
/** Read-only filters for the copy form. Saving still uses the existing protected writer. */
require_once __DIR__.'/execute_sql_admin.php';

$copyError = '';
$copyLaunches = array();
$copyOffers = array();
$copySource = 0;
$copyDestination = 0;
$copySelected = 0;
$copySearch = '';
$copyConnection = null;
try {
    $request = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? $_POST : $_GET;
    $integer = static function ($key) use ($request) {
        $value = $request[$key] ?? '0';
        if (!is_string($value) || !ctype_digit($value) || strlen($value) > 10) {
            throw new InvalidArgumentException('Revisa el lanzamiento o el viaje seleccionado.');
        }
        $number = filter_var(ltrim($value, '0') ?: '0', FILTER_VALIDATE_INT,
            array('options' => array('min_range' => 0, 'max_range' => 2147483647)));
        if ($number === false) throw new InvalidArgumentException('La referencia seleccionada no es válida.');
        return $number;
    };
    $copySource = $integer('id_lanzamiento_2');
    $copyDestination = $integer('id_lanzamiento_1');
    $copySelected = $integer('id_news');
    $copySearch = $request['q'] ?? '';
    if (!is_string($copySearch) || !mb_check_encoding($copySearch, 'UTF-8') || mb_strlen($copySearch, 'UTF-8') > 500) {
        throw new InvalidArgumentException('Escribe un título o una parte del título de hasta 500 caracteres.');
    }
    $copySearch = trim($copySearch);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $copyConnection = seConnecter();
    $copyLaunches = $copyConnection->query('SELECT id_lanzamiento,nombre FROM lanzamientos ORDER BY id_lanzamiento DESC')->fetch_all(MYSQLI_ASSOC);
    $launchIds = array_map('intval', array_column($copyLaunches, 'id_lanzamiento'));
    if (($copySource > 0 && !in_array($copySource, $launchIds, true))
        || ($copyDestination > 0 && !in_array($copyDestination, $launchIds, true))) {
        throw new InvalidArgumentException('El lanzamiento seleccionado ya no está disponible.');
    }
    if ($copyDestination === 0 && !array_key_exists('id_lanzamiento_1', $request)) {
        $copyDestination = $launchIds[0] ?? 0;
    }
    // LEFT JOIN includes historical offers whose launch was removed; no visibility filter.
    $sql = 'SELECT n.id_news,n.titulo,n.id_lanzamiento,l.nombre AS launch_name FROM newsletter n LEFT JOIN lanzamientos l ON l.id_lanzamiento=n.id_lanzamiento WHERE 1=1';
    $parameters = array();
    if ($copySource > 0) {
        $sql .= ' AND n.id_lanzamiento=?';
        $parameters[] = $copySource;
    }
    if ($copySearch !== '') {
        $sql .= " AND n.titulo LIKE ? ESCAPE '='";
        $parameters[] = '%'.strtr($copySearch, array('=' => '==', '%' => '=%', '_' => '=_')).'%';
    }
    $statement = $copyConnection->prepare($sql.' ORDER BY n.id_news DESC');
    $statement->execute($parameters);
    $copyOffers = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    if (!in_array($copySelected, array_map('intval', array_column($copyOffers, 'id_news')), true)) {
        $copySelected = 0;
    }
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $copyError = $error->getMessage();
} catch (Throwable $error) {
    http_response_code(503);
    $copyError = 'No se han podido cargar los viajes. Inténtalo de nuevo más tarde.';
    error_log('SVL copy catalogue unavailable (code '.(int) $error->getCode().').');
} finally {
    if ($copyConnection instanceof mysqli) $copyConnection->close();
}
