<?php
/**
 * 心愿清单 - 公共引导文件
 *
 * 所有入口文件都会先加载本文件，用于统一完成：
 * - 常量与目录定义
 * - 时区与错误日志设置
 * - Session / CSRF Token
 * - 安全响应头
 */

if (!defined('WISH_ROOT')) {
    define('WISH_ROOT', dirname(__DIR__));
}
if (!defined('WISH_APP')) {
    define('WISH_APP', true);
}
if (!defined('WISH_VERSION')) {
    define('WISH_VERSION', '1.0.0');
}

date_default_timezone_set('Asia/Shanghai');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('wishlist_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header(
        "Content-Security-Policy: default-src 'self'; base-uri 'none'; object-src 'none'; "
        . "frame-ancestors 'self'; form-action 'self'; img-src 'self' data: blob:; "
        . "style-src 'self'; script-src 'self'; connect-src 'self'"
    );
}

require_once __DIR__ . '/helpers.php';
