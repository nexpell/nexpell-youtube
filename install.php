<?php

if (!function_exists('safe_query')) {
    die('Access denied');
}

global $plugin;

PluginInstallerHelper::install([

    'modulname'  => 'youtube',
    'name'       => 'Youtube',
    'version'    => (string)($plugin['version'] ?? '0.0.0'),
    'author'     => 'T-Seven',
    'website'    => 'https://www.nexpell.de',
    'path'       => 'includes/plugins/youtube/',

    'admin_file' => 'admin_youtube',
    'index_link' => 'youtube',
    'sidebar'    => 'deactivated',

    'languages' => [
        'plugin_info_youtube' => [
            'de' => 'Mit diesem Plugin könnt ihr eure Youtube-Videos anzeigen lassen.',
            'en' => 'With this plugin you can display your Youtube videos.',
            'it' => 'Con questo plugin puoi visualizzare i tuoi video Youtube sul sito web.'
        ]
    ],

    'permissions' => [
        'youtube'
    ],

    'admin_navigation' => [
        [
            'url'   => 'admincenter.php?site=admin_youtube',
            'catID' => 9,
            'sort'  => 1,
            'labels' => [
                'de' => 'Youtube',
                'en' => 'Youtube',
                'it' => 'Youtube'
            ]
        ]
    ],

    'website_navigation' => [
        [
            'url'        => 'index.php?site=youtube',
            'mnavID'     => 4,
            'sort'       => 1,
            'indropdown' => 1,
            'labels' => [
                'de' => 'Youtube',
                'en' => 'Youtube',
                'it' => 'Youtube'
            ]
        ]
    ]

]);

safe_query("CREATE TABLE IF NOT EXISTS plugins_youtube (
  id int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  plugin_name varchar(50) NOT NULL,
  setting_key varchar(50) NOT NULL,
  setting_value text NOT NULL,
  is_first tinyint(1) NOT NULL DEFAULT 0,
  sort_order int(11) NOT NULL DEFAULT 0,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY plugin_key_unique (plugin_name, setting_key)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

safe_query("CREATE TABLE IF NOT EXISTS plugins_youtube_settings (
  id INT(11) NOT NULL AUTO_INCREMENT,
  plugin_name VARCHAR(50) NOT NULL,
  setting_key VARCHAR(50) NOT NULL,
  setting_value TEXT,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

safe_query("INSERT IGNORE INTO plugins_youtube (id, plugin_name, setting_key, setting_value, is_first, updated_at) VALUES
(2, 'youtube', 'video_1', 'FAfxTvlq87s', 0, '2025-08-23 16:17:11'),
(6, 'youtube', 'video_2', 'PPQeNNvOdis', 0, '2025-08-23 18:25:48'),
(8, 'youtube', 'video_4', 'N6DW31S_oyI', 0, '2025-08-23 17:23:35'),
(9, 'youtube', 'video_5', 'hqQY9UkGC_A', 0, '2025-08-23 15:57:28'),
(10, 'youtube', 'video_6', 'ft4jcPSLJfY', 0, '2025-08-23 18:22:53'),
(11, 'youtube', 'video_7', '8wRW57nBLMI', 0, '2025-08-23 16:55:32'),
(12, 'youtube', 'video_8', 'a0nPjZkxCzQ', 0, '2025-08-23 16:16:04'),
(13, 'youtube', 'video_9', 'C3sW15lSAlM', 0, '2025-08-23 17:39:41'),
(14, 'youtube', 'video_10', 'wTUtBMMLseQ', 0, '2025-08-23 17:40:08'),
(15, 'youtube', 'video_11', 'ahzO3kqxP8Q', 1, '2025-08-23 18:48:50')");

safe_query("INSERT IGNORE INTO plugins_youtube_settings (id, plugin_name, setting_key, setting_value, updated_at) VALUES
(1, 'youtube', 'default_video_id', 'N6DW31S_oyI', '2025-08-23 18:49:00'),
(2, 'youtube', 'videos_per_page', '4', '2025-08-23 18:49:00'),
(3, 'youtube', 'videos_per_page_other', '6', '2025-08-23 18:49:00'),
(4, 'youtube', 'display_mode', 'grid', '2025-08-23 18:49:00'),
(5, 'youtube', 'first_full_width', '1', '2025-08-23 18:49:00')");
