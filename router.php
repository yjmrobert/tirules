<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = urldecode($path ?? '/');

$docRoot = realpath(__DIR__);

// discordantstars.localhost:8000 serves the Discordant Stars pages in discordantstars/ at its
// root, as rewrite.conf does for discordantstars.tirules2.com. Everything else (style.css,
// fonts, /search, /report) comes from the main folder.
if (str_starts_with(strtolower($_SERVER['HTTP_HOST'] ?? ''), 'discordantstars.')) {
    if ($path === '/') {
        require __DIR__ . '/discordantstars/index.php';
        return true;
    }
    if (preg_match('#^/(F_[A-Za-z0-9_]+)$#', $path, $m) && is_file(__DIR__ . '/discordantstars/' . $m[1] . '.php')) {
        require __DIR__ . '/discordantstars/' . $m[1] . '.php';
        return true;
    }
    // The main site's rule and component pages (and proofs) live on the main site
    if (preg_match('#^/[RC]_[A-Za-z0-9_]+(/pudding)?$#', $path)) {
        header('Location: http://localhost:' . $_SERVER['SERVER_PORT'] . $path, true, 301);
        return true;
    }
    // Any other faction page is a missing Discordant Stars page
    if (preg_match('#^/F_[A-Za-z0-9_]+(/pudding)?$#', $path)) {
        require __DIR__ . '/404.php';
        return true;
    }
}

if ($path === '' || $path === '/') {
    require __DIR__ . '/index.php';
    return true;
}

// /R_combat/pudding serves pudding/R_combat.php (the page's note proofs)
if (preg_match('#^/([RFC]_[A-Za-z0-9_]+)/pudding$#', $path, $m) && is_file(__DIR__ . '/pudding/' . $m[1] . '.php')) {
    require __DIR__ . '/pudding/' . $m[1] . '.php';
    return true;
}

$resolvedPath = realpath(__DIR__ . $path);
if ($resolvedPath !== false && str_starts_with($resolvedPath, $docRoot . DIRECTORY_SEPARATOR) && is_file($resolvedPath)) {
    return false;
}

$resolvedPhpPath = realpath(__DIR__ . $path . '.php');
if ($resolvedPhpPath !== false && str_starts_with($resolvedPhpPath, $docRoot . DIRECTORY_SEPARATOR) && is_file($resolvedPhpPath)) {
    require $resolvedPhpPath;
    return true;
}

// Anything else is a missing page
require __DIR__ . '/404.php';
return true;
