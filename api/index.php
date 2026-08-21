<?php
// ==============================================================================
// VERCEL SERVERLESS PHP ROUTER & ENTRYPOINT
// ==============================================================================

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$parsedPath = parse_url($requestUri, PHP_URL_PATH);
$parsedPath = urldecode($parsedPath);

$baseDir = dirname(__DIR__);

// 1. Route Root -> index.php
if ($parsedPath === '/' || $parsedPath === '' || $parsedPath === '/index.php') {
    chdir($baseDir);
    require $baseDir . '/index.php';
    exit;
}

// 2. Route Admin -> admin.php
if ($parsedPath === '/admin' || $parsedPath === '/admin.php') {
    chdir($baseDir);
    require $baseDir . '/admin.php';
    exit;
}

// 3. Route Akses Langsung File PHP (auth, actions, api, includes)
$targetFile = realpath($baseDir . $parsedPath);

if ($targetFile && strpos($targetFile, $baseDir) === 0 && is_file($targetFile) && pathinfo($targetFile, PATHINFO_EXTENSION) === 'php') {
    // Jangan redirect rekursif ke router diri sendiri
    if ($targetFile === __FILE__) {
        chdir($baseDir);
        require $baseDir . '/index.php';
        exit;
    }
    chdir(dirname($targetFile));
    require $targetFile;
    exit;
}

// 4. Route URL tanpa ekstensi .php (misal /auth/login -> /auth/login.php)
$targetPhpFile = realpath($baseDir . $parsedPath . '.php');
if ($targetPhpFile && strpos($targetPhpFile, $baseDir) === 0 && is_file($targetPhpFile)) {
    chdir(dirname($targetPhpFile));
    require $targetPhpFile;
    exit;
}

// 5. Default Fallback
chdir($baseDir);
require $baseDir . '/index.php';
