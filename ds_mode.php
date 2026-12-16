<?php
// Discordant Stars site (discordantstars.tirules2.com): unofficial notes on the fan-made
// Discordant Stars factions, kept on their own subdomain so they are never mistaken for the
// official rules. Its pages live in discordantstars/ and are served at the subdomain's root
// (/F_axis), by .platform/nginx/conf.d/elasticbeanstalk/rewrite.conf in production and
// router.php locally (discordantstars.localhost:8000). Shared files (style.css, fonts, /report,
// /search) come from the main site's folder. On the main site, a Discordant Stars page sends the
// reader to the subdomain. Required by prefix.php and index.php before any output.

const DS_BASE_HOSTS = ['tirules2.com', 'localhost'];

$ds_host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$ds_port = preg_match('/(:\d+)$/', $_SERVER['HTTP_HOST'] ?? '', $dm) ? $dm[1] : '';
$is_ds = false;
$ds_base = null;
foreach (DS_BASE_HOSTS as $base) {
    if ($ds_host === 'discordantstars.' . $base) {
        $is_ds = true;
        $ds_base = $base;
    } elseif ($ds_host === $base || str_ends_with($ds_host, '.' . $base)) {
        $ds_base = $base;
    }
}

// Absolute URL on the Discordant Stars site (true) or the main site (false)
function ds_url(bool $ds, string $path): string
{
    global $ds_base, $ds_port;
    $base = $ds_base ?? 'tirules2.com';
    $scheme = $base === 'localhost' ? 'http' : 'https';
    return $scheme . '://' . ($ds ? 'discordantstars.' : '') . $base . ($base === 'localhost' ? $ds_port : '') . $path;
}

// The notice at the top of every Discordant Stars page (prefix.php)
function ds_notice(): string
{
    return '<p class="ds-notice"><b>Unofficial.</b> Discordant Stars is a fan-made faction expansion, not a Fantasy Flight Games product. '
        . 'The notes here are community clarifications, not official rulings. '
        . 'For the official rules, see <a href="' . ds_url(false, '/') . '">tirules2.com</a>.</p>' . "\n";
}

// A Discordant Stars page sets $ds_page to its own file before it includes prefix.php. Asked
// for on another host (/discordantstars/F_axis on tirules2.com), it sends the reader to the same
// page on the subdomain.
if (!$is_ds && !empty($ds_page)) {
    $ds_name = basename($ds_page, '.php');
    header('Location: ' . ds_url(true, $ds_name === 'index' ? '/' : '/' . $ds_name), true, 301);
    exit;
}
