<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use nexpell\SeoUrlHandler;

global $languageService, $_database, $tpl;

$languageService->readPluginModule('youtube');

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$settings = [];
$result = $_database->query("SELECT setting_key, setting_value FROM plugins_youtube_settings WHERE plugin_name='youtube'");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$defaultVideoId = $settings['default_video_id'] ?? 'D_x8ms9nGQw';
$videosPerPageFirst = max(1, (int)($settings['videos_per_page'] ?? 4));
$videosPerPageOther = max(1, (int)($settings['videos_per_page_other'] ?? 6));
$displayMode = $settings['display_mode'] ?? 'grid';
$firstFullWidth = (int)($settings['first_full_width'] ?? 1);

$allVideos = [];
$firstVideo = null;
$youtubeOrderBy = 'id DESC';
$sortColCheck = $_database->query("SHOW COLUMNS FROM plugins_youtube LIKE 'sort_order'");
if ($sortColCheck && $sortColCheck->num_rows > 0) {
    $youtubeOrderBy = 'sort_order ASC, id ASC';
}
$result = $_database->query("
    SELECT setting_value, is_first
    FROM plugins_youtube
    WHERE plugin_name='youtube' AND setting_key LIKE 'video_%'
    ORDER BY {$youtubeOrderBy}
");

if ($result) {
    $tempVideos = [];
    while ($row = $result->fetch_assoc()) {
        $videoId = trim((string)($row['setting_value'] ?? ''));
        if ($videoId === '') {
            continue;
        }

        if ((int)$row['is_first'] === 1) {
            $firstVideo = $videoId;
        }
        $tempVideos[] = $videoId;
    }

    if ($firstVideo !== null) {
        $tempVideos = array_values(array_diff($tempVideos, [$firstVideo]));
        array_unshift($tempVideos, $firstVideo);
    }

    $allVideos = array_values($tempVideos);
}

if (empty($allVideos)) {
    $allVideos[] = $defaultVideoId;
    $firstVideo = $defaultVideoId;
}

$action = trim((string)($_GET['action'] ?? ''));
$watchVideoRaw = trim((string)($_GET['video'] ?? ''));
$isWatchView = ($action === 'watch' && $watchVideoRaw !== '');

$page = max(1, (int)($_GET['page'] ?? 1));
$videosToDisplay = [];
$featuredVideoId = null;
$watchVideoId = '';
$youtubeViewMode = 'list';

if ($isWatchView) {
    $youtubeViewMode = 'watch';
    $watchVideoId = preg_match('/^[A-Za-z0-9_-]{11}$/', $watchVideoRaw) === 1 ? $watchVideoRaw : '';
    if ($watchVideoId === '' || !in_array($watchVideoId, $allVideos, true)) {
        $watchVideoId = (string)($allVideos[0] ?? $defaultVideoId);
    }
} else {
    if ($page === 1) {
        if ($displayMode === 'grid' && $firstFullWidth && $firstVideo !== null) {
            $featuredVideoId = $allVideos[0] ?? null;
            $videosToDisplay = array_slice($allVideos, 1, max(0, $videosPerPageFirst - 1));
        } else {
            $videosToDisplay = array_slice($allVideos, 0, $videosPerPageFirst);
        }
    } else {
        $offset = $videosPerPageFirst + (($page - 2) * $videosPerPageOther);
        $videosToDisplay = array_slice($allVideos, $offset, $videosPerPageOther);
    }
}

$totalVideos = count($allVideos);

$youtubeConsent = (isset($_COOKIE['nexpell_consent_youtube']) && $_COOKIE['nexpell_consent_youtube'] === 'accepted');
$youtubeDeclined = (isset($_COOKIE['nexpell_consent_youtube']) && $_COOKIE['nexpell_consent_youtube'] === 'declined');

$langForFragment = (string)($_GET['lang'] ?? ($_SESSION['language'] ?? 'de'));
$fragmentUrl = '/index.php?site=youtube&nx_youtube_fragment=1&lang=' . rawurlencode($langForFragment);

// AJAX-Fragment (volles CMS, Cookie-Check) – nicht /includes/... direkt aufrufen
if (!empty($_GET['nx_youtube_fragment'])) {
    header('Content-Type: text/html; charset=utf-8');
    if (!$youtubeConsent) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Forbidden');
    }
    include __DIR__ . '/youtube-content.php';
    exit;
}

$config = mysqli_fetch_array(safe_query("SELECT selected_style FROM settings_headstyle_config WHERE id=1"));
$class = htmlspecialchars($config['selected_style'] ?? '', ENT_QUOTES, 'UTF-8');

$data_array = [
    'class' => $class,
    'title' => $languageService->get('title'),
    'subtitle' => 'youtube'
];

echo $tpl->loadTemplate('youtube', 'head', $data_array, 'plugin');
echo '<link rel="stylesheet" href="/includes/plugins/youtube/css/youtube.css?v=1.0.4.3">';

echo '<div id="youtube-video-container" class="youtube-consent-host"' . ($youtubeConsent ? '' : ' style="display:none;"') . '></div>';
echo '<div id="fallback-youtube" class="alert alert-info text-center mt-3"' . ($youtubeDeclined ? '' : ' style="display:none;"') . '>';
echo htmlspecialchars((string)$languageService->get('info_cookie'), ENT_QUOTES, 'UTF-8');
echo '</div>';

$youtubeConfig = [
    'view' => $youtubeViewMode,
    'watchVideoId' => $watchVideoId,
    'featuredVideoId' => $featuredVideoId ?? '',
    'otherVideoIds' => array_values($videosToDisplay),
    'displayMode' => $displayMode,
    'currentPage' => $page,
    'totalVideos' => count($allVideos),
    'videosPerPageFirst' => $videosPerPageFirst,
    'videosPerPageOther' => $videosPerPageOther,
    'fragmentUrl' => $fragmentUrl,
    'lang' => $langForFragment,
];
echo '<script>const YOUTUBE_CONFIG = ' . json_encode(
    $youtubeConfig,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) . '; window.NX_REQUIRE_YOUTUBE_CONSENT = true;</script>';
