<?php

if (!function_exists('safe_query')) {
    die('Access denied');
}

global $_database, $modulname, $version, $plugin;

$modulname = 'youtube';
$version = isset($plugin['version']) ? (string)$plugin['version'] : ($version ?? '0.0.0');

if (!function_exists('youtube_column_exists')) {
    function youtube_column_exists(string $table, string $column): bool
    {
        $tableEsc = str_replace('`', '``', $table);
        $res = safe_query("SHOW COLUMNS FROM `{$tableEsc}` LIKE '" . escape($column) . "'");
        return $res && mysqli_num_rows($res) > 0;
    }
}

require __DIR__ . '/install.php';

if (!youtube_column_exists('plugins_youtube', 'sort_order')) {
    safe_query("ALTER TABLE plugins_youtube ADD COLUMN sort_order INT(11) NOT NULL DEFAULT 0 AFTER is_first");
    $sortInit = safe_query("
        SELECT id
        FROM plugins_youtube
        WHERE plugin_name='youtube' AND setting_key LIKE 'video_%'
        ORDER BY id DESC
    ");
    if ($sortInit) {
        $pos = 1;
        while ($sortRow = mysqli_fetch_assoc($sortInit)) {
            safe_query("
                UPDATE plugins_youtube
                SET sort_order = " . $pos . "
                WHERE id = " . (int)$sortRow['id']
            );
            $pos++;
        }
    }
}
