<?php
require_once __DIR__.'/includes/bootstrap.php';
require __DIR__.'/includes/copy-news.php';
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Copiar viajes</title>
    <script>
    function svlCopySubmit(event, form) {
        if (event.submitter && event.submitter.name === 'copy_filter') return true;
        if (form.id_lanzamiento_1.value === '0') {
            window.alert('Elige el lanzamiento de destino para guardar la copia.');
            form.id_lanzamiento_1.focus();
            return false;
        }
        if (form.id_news.value === '0') {
            window.alert('Elige el viaje que quieres copiar.');
            form.id_news.focus();
            return false;
        }
        return window.svlSubmitAdminForm ? window.svlSubmitAdminForm(form) : true;
    }
    </script>
</head>
<body>
<table width="800" border="0" cellspacing="0" cellpadding="0">
    <tr><td colspan="2"><img src="top.jpg" width="800" height="120" alt=""></td></tr>
    <tr>
        <td valign="top" width="200"><?php require __DIR__.'/includes/menu.php'; ?></td>
        <td width="600" valign="top">
            <h1>Copiar viajes</h1>
            <p>Puedes copiar cualquier viaje guardado. El viaje original se conserva.</p>
            <?php if ($copyError !== ''): ?>
                <p class="svl-admin-note svl-admin-error" role="alert"><?= svl_admin_escape($copyError) ?></p>
            <?php else: ?>
            <form name="formulaire" method="post" accept-charset="UTF-8" action="admin_copiarNews_add_script.php" onsubmit="return svlCopySubmit(event, this);">
                <?php svl_admin_csrf_field(); ?>
                <table width="100%" border="0" cellspacing="5" cellpadding="5">
                    <tr><td>
                        <label for="copy-destination"><strong>Lanzamiento de destino (dónde se guardará la copia)</strong></label><br>
                        <select id="copy-destination" name="id_lanzamiento_1" required>
                            <option value="0">Elegir lanzamiento de destino</option>
                            <?php foreach ($copyLaunches as $launch): ?>
                                <option value="<?= (int) $launch['id_lanzamiento'] ?>"<?= $copyDestination === (int) $launch['id_lanzamiento'] ? ' selected' : '' ?>><?= svl_admin_escape($launch['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td></tr>
                    <tr><td>
                        <label for="copy-source"><strong>Origen del viaje</strong></label><br>
                        <select id="copy-source" name="id_lanzamiento_2">
                            <option value="0"<?= $copySource === 0 ? ' selected' : '' ?>>Todos los lanzamientos</option>
                            <?php foreach ($copyLaunches as $launch): ?>
                                <option value="<?= (int) $launch['id_lanzamiento'] ?>"<?= $copySource === (int) $launch['id_lanzamiento'] ? ' selected' : '' ?>><?= svl_admin_escape($launch['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td></tr>
                    <tr><td>
                        <label for="copy-search"><strong>Buscar por título</strong></label><br>
                        <input id="copy-search" type="search" name="q" value="<?= svl_admin_escape($copySearch) ?>" size="50" maxlength="500">
                        <button type="submit" name="copy_filter" value="1" formaction="admin_copiarNews_add.php" formnovalidate>Mostrar viajes</button>
                    </td></tr>
                    <tr><td>
                        <label for="copy-offer"><strong>Viaje que quieres copiar</strong></label><br>
                        <select id="copy-offer" name="id_news" required style="width:100%;max-width:600px">
                            <option value="0">Elegir viaje</option>
                            <?php foreach ($copyOffers as $offer): ?>
                                <option value="<?= (int) $offer['id_news'] ?>"<?= $copySelected === (int) $offer['id_news'] ? ' selected' : '' ?>><?= svl_admin_escape('#'.$offer['id_news'].' · '.$offer['titulo'].' — '.($offer['launch_name'] ?? 'Sin lanzamiento')) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p><?= number_format(count($copyOffers), 0, ',', '.') ?> viajes disponibles<?= $copySource > 0 || $copySearch !== '' ? ' con estos filtros' : ' de todos los lanzamientos' ?>.</p>
                        <?php if (!$copyOffers): ?><p>No hay viajes con estos filtros. Prueba otro título o elige «Todos los lanzamientos».</p><?php endif; ?>
                    </td></tr>
                    <tr><td><button type="submit" name="Submit" data-primary-submit<?= !$copyOffers || !$copyLaunches ? ' disabled' : '' ?>>Copiar viaje</button></td></tr>
                </table>
            </form>
            <?php endif; ?>
        </td>
    </tr>
</table>
</body>
</html>
