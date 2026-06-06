<?php

use nexpell\SeoUrlHandler;

global $languageService, $tpl;

$youtubeConsent = (isset($_COOKIE['nexpell_consent_youtube']) && $_COOKIE['nexpell_consent_youtube'] === 'accepted');
if (!$youtubeConsent) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

if (!function_exists('youtube_is_video_valid')) {
    function youtube_is_video_valid($videoId): bool
    {
        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1;
    }
}

if (!function_exists('youtube_watch_url')) {
    function youtube_watch_url(string $videoId): string
    {
        return SeoUrlHandler::convertToSeoUrl(
            'index.php?site=youtube&action=watch&video=' . rawurlencode($videoId)
        );
    }
}

if (!function_exists('youtube_external_url')) {
    function youtube_external_url(string $videoId): string
    {
        return 'https://www.youtube.com/watch?v=' . rawurlencode($videoId);
    }
}

if (!function_exists('youtube_thumb_url')) {
    function youtube_thumb_url(string $videoId, bool $large = false): string
    {
        $id = rawurlencode($videoId);
        return $large
            ? 'https://img.youtube.com/vi/' . $id . '/maxresdefault.jpg'
            : 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
    }
}

if (!function_exists('youtube_render_watch_badge')) {
    function youtube_render_watch_badge(string $videoId, string $ariaLabel, string $prefix, string $brand): string
    {
        $id = preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1 ? $videoId : '';
        if ($id === '') {
            return '';
        }

        $url = 'https://www.youtube.com/watch?v=' . $id;
        $urlEsc = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $ariaEsc = htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8');
        $prefixEsc = htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8');
        $brandEsc = htmlspecialchars($brand, ENT_QUOTES, 'UTF-8');
        $onClick = 'event.preventDefault();event.stopPropagation();window.open('
            . json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
            . ',\'_blank\',\'noopener,noreferrer\');return false;';
        $inlineStyle = 'position:absolute;right:8px;bottom:8px;z-index:99;display:inline-flex;align-items:center;'
            . 'gap:6px;padding:6px 12px;font-size:13px;font-weight:600;line-height:1.2;color:#fff;'
            . 'text-decoration:none;background:rgba(15,15,15,.78);border:1px solid rgba(255,255,255,.15);'
            . 'border-radius:999px;white-space:nowrap;box-shadow:0 2px 10px rgba(0,0,0,.3);';

        return '<a href="' . $urlEsc . '" class="youtube-watch-badge" style="' . $inlineStyle . '" '
            . 'target="_blank" rel="noopener noreferrer" '
            . 'data-youtube-external="1" data-youtube-url="' . $urlEsc . '" '
            . 'onclick="' . htmlspecialchars($onClick, ENT_QUOTES, 'UTF-8') . '" '
            . 'aria-label="' . $ariaEsc . '">'
            . '<span class="youtube-watch-badge__prefix">' . $prefixEsc . '</span>'
            . '<span class="youtube-watch-badge__icon" aria-hidden="true">'
            . '<svg viewBox="0 0 24 24" width="24" height="17" focusable="false">'
            . '<rect width="24" height="24" rx="4" fill="#fff"/>'
            . '<path d="M10 7.5l7 4.5-7 4.5v-9z" fill="#212121"/>'
            . '</svg>'
            . '</span>'
            . '<span class="youtube-watch-badge__brand">' . $brandEsc . '</span>'
            . '</a>';
    }
}

if (!function_exists('youtube_render_card')) {
    function youtube_render_card(
        string $videoId,
        string $defaultVideoId,
        string $alt,
        string $watchLabel,
        string $watchPrefix,
        string $watchBrand,
        bool $featured = false
    ): string {
        $id = youtube_is_video_valid($videoId) ? $videoId : $defaultVideoId;
        $class = 'youtube-card' . ($featured ? ' youtube-card--featured' : '');
        $altEsc = htmlspecialchars($alt, ENT_QUOTES, 'UTF-8');
        $href = htmlspecialchars(youtube_watch_url($id), ENT_QUOTES, 'UTF-8');
        $imgMain = htmlspecialchars(youtube_thumb_url($id, $featured), ENT_QUOTES, 'UTF-8');
        $imgFallback = htmlspecialchars(youtube_thumb_url($id, false), ENT_QUOTES, 'UTF-8');
        $badgeHtml = youtube_render_watch_badge($id, $watchLabel, $watchPrefix, $watchBrand);

        $wrapClass = $featured ? 'youtube-video-full' : '';
        $cardWrapClass = 'youtube-card-wrap' . ($featured ? ' youtube-card-wrap--featured' : '');

        return ($wrapClass !== '' ? '<div class="' . $wrapClass . '">' : '')
            . '<div class="' . $cardWrapClass . '">'
            . '<div class="' . $class . '">'
            . '<a href="' . $href . '" class="youtube-card__thumb" title="' . $altEsc . '">'
            . '<img src="' . $imgMain . '" alt="' . $altEsc . '" loading="lazy" '
            . 'onerror="this.onerror=null;this.src=\'' . $imgFallback . '\';">'
            . '<span class="youtube-play-btn" aria-hidden="true"></span>'
            . '</a>'
            . $badgeHtml
            . '</div>'
            . '</div>'
            . ($wrapClass !== '' ? '</div>' : '');
    }
}

$youtubeViewMode = $youtubeViewMode ?? ($_GET['view'] ?? 'list');
$watchVideoId = $watchVideoId ?? trim((string)($_GET['video'] ?? ''));
$defaultVideoId = $defaultVideoId ?? 'D_x8ms9nGQw';
$displayMode = $displayMode ?? ($_GET['displayMode'] ?? 'grid');
$page = $page ?? max(1, (int)($_GET['page'] ?? 1));
$totalVideos = (int)($totalVideos ?? (int)($_GET['totalVideos'] ?? 0));
$videosPerPageFirst = max(1, (int)($videosPerPageFirst ?? (int)($_GET['videosPerPageFirst'] ?? 4)));
$videosPerPageOther = max(1, (int)($videosPerPageOther ?? (int)($_GET['videosPerPageOther'] ?? 6)));
$featuredVideoId = $featuredVideoId ?? ($_GET['featuredVideoId'] ?? $_GET['fullWidthVideoId'] ?? null);
$videosToDisplay = $videosToDisplay ?? (isset($_GET['otherVideoIds']) ? explode(',', (string)$_GET['otherVideoIds']) : []);
$videosToDisplay = array_values(array_filter(array_map('trim', $videosToDisplay)));

$thumbAlt = (string)($languageService->get('alt_thumbnail') ?? 'YouTube Video');
$watchLabel = (string)($languageService->get('watch_on_youtube') ?? 'Ansehen auf YouTube');
$watchPrefix = (string)($languageService->get('watch_on_prefix') ?? 'Ansehen auf');
$watchBrand = (string)($languageService->get('watch_on_brand') ?? 'YouTube');
$backLabel = (string)($languageService->get('back_to_overview') ?? 'Zurück zur Übersicht');
$listUrl = SeoUrlHandler::convertToSeoUrl('index.php?site=youtube');

$videosAfterFirst = max(0, $totalVideos - $videosPerPageFirst);
$totalPagesOther = $videosPerPageOther > 0 ? (int)ceil($videosAfterFirst / $videosPerPageOther) : 0;
$totalPages = ($totalVideos > $videosPerPageFirst) ? 1 + $totalPagesOther : 1;

$baseUrl = SeoUrlHandler::convertToSeoUrl('index.php?site=youtube');
$baseUrl = rtrim($baseUrl, '/') . '/';
?>

<div class="youtube-page youtube-widget-container">
<?php if ($youtubeViewMode === 'watch'): ?>
    <?php
    $playId = youtube_is_video_valid($watchVideoId) ? $watchVideoId : $defaultVideoId;
    ?>
    <p class="mb-3">
        <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?>
        </a>
    </p>
    <div class="youtube-watch-player">
        <iframe
            src="https://www.youtube.com/embed/<?= htmlspecialchars($playId, ENT_QUOTES, 'UTF-8') ?>"
            title="<?= htmlspecialchars($thumbAlt, ENT_QUOTES, 'UTF-8') ?>"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen>
        </iframe>
    </div>
<?php else: ?>
    <?php if ($featuredVideoId): ?>
        <?= youtube_render_card((string)$featuredVideoId, $defaultVideoId, $thumbAlt, $watchLabel, $watchPrefix, $watchBrand, true) ?>
    <?php endif; ?>

    <?php if (!empty($videosToDisplay)): ?>
    <div class="<?= $displayMode === 'grid' ? 'youtube-video-grid' : 'youtube-video-list' ?>">
        <?php foreach ($videosToDisplay as $videoId): ?>
            <?php if ($displayMode === 'grid'): ?>
                <?= youtube_render_card((string)$videoId, $defaultVideoId, $thumbAlt, $watchLabel, $watchPrefix, $watchBrand, false) ?>
            <?php else: ?>
                <div class="youtube-video-list-item">
                    <?= youtube_render_card((string)$videoId, $defaultVideoId, $thumbAlt, $watchLabel, $watchPrefix, $watchBrand, false) ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <?= $tpl->renderPagination($baseUrl, (int)$page, (int)$totalPages) ?>
    <?php endif; ?>
<?php endif; ?>
</div>
