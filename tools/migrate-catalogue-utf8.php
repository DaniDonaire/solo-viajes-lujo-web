<?php
/**
 * CLI only. Default is a read-only inventory; never run automatically on a request.
 * SVL_CONFIG_FILE=/private/profile.php php tools/migrate-catalogue-utf8.php
 * To apply, pause catalogue edits, use a current full SQL backup as well, then add:
 * --apply --database=<exact configured database> --backup-dir=<private directory>
 * --maintenance-confirmed
 * Only the four catalogue tables change; contacts and subscriber tables are untouched.
 * The private JSONL + schema/trigger manifest is an additional full row verification
 * backup. DDL auto-commits: an interrupted conversion must be inspected, not blindly
 * reversed. The command is idempotent and verifies all row values, not just counts.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__.'/../config/database.php';

function svl_catalogue_fingerprint(mysqli $db, $table, $backup = null)
{
    $keys = $db->query('SHOW KEYS FROM `'.$table.'` WHERE Key_name="PRIMARY"')->fetch_all(MYSQLI_ASSOC);
    usort($keys, static function ($a, $b) { return $a['Seq_in_index'] <=> $b['Seq_in_index']; });
    if (!$keys) throw new RuntimeException('Missing primary key: '.$table);
    $order = implode(',', array_map(static function ($key) {
        return '`'.str_replace('`', '``', $key['Column_name']).'`';
    }, $keys));
    $rows = $db->query('SELECT * FROM `'.$table.'` ORDER BY '.$order, MYSQLI_USE_RESULT);
    $hash = hash_init('sha256');
    $count = 0;
    while ($row = $rows->fetch_assoc()) {
        $line = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
        hash_update($hash, $line);
        if ($backup !== null && gzwrite($backup, $line) !== strlen($line)) {
            throw new RuntimeException('Could not finish private backup.');
        }
        ++$count;
    }
    $rows->free();
    return array('rows' => $count, 'sha256' => hash_final($hash));
}

try {
    umask(0077);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $options = getopt('', array('apply', 'database:', 'backup-dir:', 'maintenance-confirmed'));
    $apply = isset($options['apply']);
    $profile = svl_database_configuration('web');
    if ($apply && (($options['database'] ?? '') !== $profile['database'] || !isset($options['maintenance-confirmed']))) {
        throw new RuntimeException('Apply requires --database=<exact configured name> and --maintenance-confirmed. Pause catalogue edits first.');
    }
    $db = new mysqli($profile['host'], $profile['user'], $profile['password'], $profile['database'], 0, $profile['socket'] ?: null);
    $db->set_charset('utf8mb4');
    $db->query("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    $tables = array('paises_svl', 'destinos_svl', 'lanzamientos', 'newsletter');
    $manifest = array('database' => $profile['database'], 'created_at' => gmdate('c'), 'tables' => array());
    foreach ($tables as $table) {
        $meta = $db->query("SHOW TABLE STATUS WHERE Name='".$table."'")->fetch_assoc();
        if (!$meta || $meta['Engine'] !== 'InnoDB') throw new RuntimeException('Expected InnoDB table: '.$table);
        $columns = $db->query('SHOW FULL COLUMNS FROM `'.$table.'`')->fetch_all(MYSQLI_ASSOC);
        $needsConversion = $meta['Collation'] !== 'utf8mb4_spanish_ci';
        foreach ($columns as $column) {
            if ($column['Collation'] !== null && $column['Collation'] !== 'utf8mb4_spanish_ci') $needsConversion = true;
        }
        $manifest['tables'][$table] = array('before_collation' => $meta['Collation'], 'convert' => $needsConversion);
        echo $table.': '.$meta['Collation'].($needsConversion ? ' -> utf8mb4_spanish_ci' : ' (ready)')."\n";
    }
    if (!$apply) {
        echo "Read-only inventory. No tables changed.\n";
        exit;
    }
    $parent = realpath($options['backup-dir'] ?? '');
    $site = realpath(dirname(__DIR__));
    if (!$parent || $parent[0] !== '/' || $parent === '/' || !is_writable($parent)
        || $parent === $site || strpos($parent, $site.'/') === 0) {
        throw new RuntimeException('Use an existing writable private backup directory outside the website.');
    }
    $backupDir = $parent.'/catalogue-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
    if (!mkdir($backupDir, 0700)) throw new RuntimeException('Could not create private backup.');
    // Keep all four backups complete before the first DDL statement (DDL auto-commits).
    foreach ($tables as $table) {
        $item = &$manifest['tables'][$table];
        $item['create_table'] = $db->query('SHOW CREATE TABLE `'.$table.'`')->fetch_row()[1];
        $item['triggers'] = array();
        $triggers = $db->query("SHOW TRIGGERS WHERE `Table`='".$table."'")->fetch_all(MYSQLI_ASSOC);
        foreach ($triggers as $trigger) {
            $item['triggers'][] = $db->query('SHOW CREATE TRIGGER `'.str_replace('`', '``', $trigger['Trigger']).'`')->fetch_assoc();
        }
        $file = $backupDir.'/'.$table.'.jsonl.gz';
        $stream = gzopen($file, 'wb9');
        if (!$stream) throw new RuntimeException('Could not open private backup.');
        $item['before'] = svl_catalogue_fingerprint($db, $table, $stream);
        gzclose($stream);
        $verify = gzopen($file, 'rb');
        $hash = hash_init('sha256');
        $count = 0;
        while (($line = gzgets($verify)) !== false) { hash_update($hash, $line); ++$count; }
        gzclose($verify);
        if ($count !== $item['before']['rows'] || hash_final($hash) !== $item['before']['sha256']) {
            throw new RuntimeException('Backup verification failed: '.$table);
        }
        unset($item);
    }
    $manifestPath = $backupDir.'/manifest.json';
    $saveManifest = static function () use (&$manifest, $manifestPath) {
        if (file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n") === false) {
            throw new RuntimeException('Could not save private backup manifest.');
        }
    };
    $saveManifest();
    echo 'Verified private backup: '.$backupDir."\n";
    foreach ($tables as $table) {
        if ($manifest['tables'][$table]['convert']) {
            $db->query('ALTER TABLE `'.$table.'` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci');
        }
        $after = svl_catalogue_fingerprint($db, $table);
        $manifest['tables'][$table]['after'] = $after;
        $saveManifest();
        if ($after !== $manifest['tables'][$table]['before']) {
            throw new RuntimeException('Data verification failed: '.$table.'. Stop and inspect the private backup; do not retry writes.');
        }
        echo $table.': '.$after['rows']." rows and full data SHA-256 unchanged.\n";
    }
    $db->close();
    echo "CATALOGUE CONVERSION VERIFIED\n";
} catch (Throwable $error) {
    // Do not echo SQL, row content or credentials from database exceptions.
    fwrite(STDERR, $error instanceof mysqli_sql_exception
        ? 'Database operation stopped (code '.(int) $error->getCode()."). Inspect the private backup before continuing.\n"
        : $error->getMessage()."\n");
    exit(1);
}
