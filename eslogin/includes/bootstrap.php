<?php
/** Shared encoding and request protection; Apache keeps authenticating the admin. */
require_once __DIR__.'/../../config/database.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    if (session_status() === PHP_SESSION_NONE) {
        session_name('svl_admin_session');
        session_start(array('use_strict_mode' => 1, 'use_only_cookies' => 1,
            'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_path' => svl_configuration()['base_path'].'/eslogin/'));
    }
}

function svl_admin_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function svl_admin_csrf_token()
{
    if (!isset($_SESSION['svl_admin_csrf']) || !is_string($_SESSION['svl_admin_csrf'])) {
        $_SESSION['svl_admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['svl_admin_csrf'];
}

function svl_admin_csrf_field()
{
    echo '<input type="hidden" name="_csrf" value="'.svl_admin_escape(svl_admin_csrf_token()).'">';
}

function svl_admin_valid_csrf()
{
    return isset($_POST['_csrf'], $_SESSION['svl_admin_csrf']) && is_string($_POST['_csrf'])
        && hash_equals($_SESSION['svl_admin_csrf'], $_POST['_csrf']);
}

function svl_admin_return_url($fallback)
{
    $url = $_POST['return_to'] ?? '';
    if (!is_string($url) || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
        return $fallback;
    }
    $parts = parse_url($url);
    $allowed = array('admin_destinos_visul.php', 'admin_especialidad_visul.php',
        'admin_news_visul.php', 'admin_news_agencias_visul.php', 'admin_lanza_visul.php');
    return $parts && !isset($parts['scheme']) && !isset($parts['host'])
        && in_array($parts['path'] ?? '', $allowed, true) ? $url : $fallback;
}

function svl_admin_delete_form($endpoint, $id, $returnTo, $class = '')
{
    if (svl_configuration()['env'] !== 'production') {
        echo '<span class="svl-admin-muted" title="El borrado está desactivado en esta vista de pruebas">Quitar · desactivado en local</span>';
        return;
    }
    echo '<form class="svl-admin-delete-form" method="post" action="'.svl_admin_escape($endpoint)
        .'" onsubmit="if (!confirm(\'¿Seguro que quieres quitar este registro?\')) return false; return window.svlSubmitAdminForm ? window.svlSubmitAdminForm(this) : true;">';
    svl_admin_csrf_field();
    echo '<input type="hidden" name="id" value="'.(int) $id.'">'
        .'<input type="hidden" name="return_to" value="'.svl_admin_escape($returnTo).'">'
        .'<button type="submit" class="svl-admin-delete-button '.svl_admin_escape($class).'">Quitar</button></form>';
}
