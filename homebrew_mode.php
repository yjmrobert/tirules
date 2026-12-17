<?php
// Homebrew site (homebrew.tirules2.com): unofficial notes on fan-made expansions (currently
// Discordant Stars), kept on their own subdomain so they are never mistaken for the official
// rules. Its pages live in homebrew/ and are served at the subdomain's root (/F_axis), by
// .platform/nginx/conf.d/elasticbeanstalk/rewrite.conf in production and router.php locally
// (homebrew.localhost:8000). Shared files (style.css, fonts, /report, /search) come from the
// main site's folder. On the main site, a homebrew page sends the reader to the subdomain.
// Required by prefix.php and index.php before any output.

const HOMEBREW_BASE_HOSTS = ['tirules2.com', 'localhost'];

$homebrew_host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$homebrew_port = preg_match('/(:\d+)$/', $_SERVER['HTTP_HOST'] ?? '', $hm) ? $hm[1] : '';
$is_homebrew = false;
$homebrew_base = null;
foreach (HOMEBREW_BASE_HOSTS as $base) {
    if ($homebrew_host === 'homebrew.' . $base) {
        $is_homebrew = true;
        $homebrew_base = $base;
    } elseif ($homebrew_host === $base || str_ends_with($homebrew_host, '.' . $base)) {
        $homebrew_base = $base;
    }
}

// Absolute URL on the Homebrew site (true) or the main site (false)
function homebrew_url(bool $homebrew, string $path): string
{
    global $homebrew_base, $homebrew_port;
    $base = $homebrew_base ?? 'tirules2.com';
    $scheme = $base === 'localhost' ? 'http' : 'https';
    return $scheme . '://' . ($homebrew ? 'homebrew.' : '') . $base . ($base === 'localhost' ? $homebrew_port : '') . $path;
}

// The notice at the top of every Homebrew page (prefix.php)
function homebrew_notice(): string
{
    return '<p class="homebrew-notice"><b>Unofficial.</b> These pages cover fan-made homebrew content (currently <i>Discordant Stars</i>), not Fantasy Flight Games products. '
        . 'The notes here are community clarifications, not official rulings. '
        . 'For the official rules, see <a href="' . homebrew_url(false, '/') . '">tirules2.com</a>.</p>' . "\n";
}

// A homebrew page sets $homebrew_page to its own file before it includes prefix.php. Asked for on
// another host (/homebrew/F_axis on tirules2.com), it sends the reader to the same page on the
// subdomain. On the homebrew host, /homebrew/... redirects to the clean root URL.
if (!$is_homebrew && !empty($homebrew_page)) {
    $hb_name = basename($homebrew_page, '.php');
    header('Location: ' . homebrew_url(true, $hb_name === 'index' ? '/' : '/' . $hb_name), true, 301);
    exit;
}
if ($is_homebrew) {
    $hb_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    if (preg_match('#^/homebrew(?:/(.*))?$#', $hb_path, $hbm)) {
        $sub = $hbm[1] ?? '';
        $target = ($sub === '' || $sub === 'index' || $sub === 'index.php') ? '/' : '/' . preg_replace('/\.php$/', '', $sub);
        header('Location: ' . homebrew_url(true, $target), true, 301);
        exit;
    }
}
