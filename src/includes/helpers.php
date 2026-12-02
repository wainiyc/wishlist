<?php
/**
 * 心愿清单 - 通用函数库
 */

/**
 * HTML 转义。
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 配置文件路径。文件存在即代表已经完成初始化。
 */
function config_file_path(): string
{
    return WISH_ROOT . '/config.php';
}

function is_configured(): bool
{
    return is_file(config_file_path());
}

/**
 * 读取并校验 config.php。
 *
 * @return array{db: array<string, mixed>}
 */
function app_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $file = config_file_path();
    if (!is_file($file)) {
        throw new RuntimeException('站点尚未完成初始化。');
    }

    $loaded = require $file;
    if (!is_array($loaded) || !isset($loaded['db']) || !is_array($loaded['db'])) {
        throw new RuntimeException('config.php 格式不正确，请删除该文件后重新初始化。');
    }

    $db = $loaded['db'];
    foreach (['host', 'database', 'username'] as $key) {
        if (!isset($db[$key]) || !is_string($db[$key]) || $db[$key] === '') {
            throw new RuntimeException('config.php 缺少数据库配置项，请删除该文件后重新初始化。');
        }
    }
    if (!array_key_exists('password', $db) || !is_string($db['password'])) {
        throw new RuntimeException('config.php 缺少数据库密码配置，请删除该文件后重新初始化。');
    }

    $db['port'] = isset($db['port']) ? (int) $db['port'] : 3306;
    $db['charset'] = 'utf8mb4';
    $loaded['db'] = $db;

    $config = $loaded;

    return $config;
}

/**
 * 创建 PDO 连接。初始化页面也会直接使用本函数。
 *
 * @param array<string, mixed> $db
 */
function make_pdo(array $db): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        (string) $db['host'],
        (int) ($db['port'] ?? 3306),
        (string) $db['database']
    );

    return new PDO($dsn, (string) $db['username'], (string) $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * 获取应用数据库连接（单例）。
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $config = app_config();
        $pdo = make_pdo($config['db']);
    } catch (PDOException $exception) {
        log_exception($exception, 'database connection');
        throw new RuntimeException('无法连接数据库，请检查数据库服务是否正常，或数据库配置是否有效。', 0, $exception);
    }

    return $pdo;
}

/**
 * 返回 JSON 并结束请求。
 *
 * @param array<string, mixed> $payload
 */
function json_response(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }

    $json = json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );

    if ($json === false) {
        http_response_code(500);
        $json = '{"ok":false,"message":"响应数据编码失败"}';
    }

    echo $json;
    exit;
}

/**
 * @param array<string, mixed> $extra
 */
function json_error(string $message, int $status = 400, array $extra = []): void
{
    json_response(array_merge([
        'ok' => false,
        'message' => $message,
    ], $extra), $status);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_is_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function verify_csrf_or_fail(): void
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!csrf_is_valid($token)) {
        json_error('页面已过期，请刷新页面后重试。', 419, ['code' => 'csrf_expired']);
    }
}

/**
 * 设置一次性提示，主页面加载后以 Toast 展示。
 */
function set_flash(string $type, string $message): void
{
    if (!in_array($type, ['success', 'error', 'info'], true)) {
        $type = 'info';
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * @return array{type: string, message: string}|null
 */
function pull_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if (!isset($flash['type'], $flash['message']) || !is_string($flash['message'])) {
        return null;
    }

    return [
        'type' => in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info',
        'message' => $flash['message'],
    ];
}

function today(): string
{
    return date('Y-m-d');
}

/**
 * 严格校验 YYYY-MM-DD。
 */
function valid_date_string($value): bool
{
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
        return false;
    }

    $year = (int) $matches[1];
    $month = (int) $matches[2];
    $day = (int) $matches[3];

    return $year >= 1000 && checkdate($month, $day, $year);
}

/**
 * 两位小数金额，用于页面展示。
 */
function format_money($amount): string
{
    return number_format((float) $amount, 2, '.', ',');
}

/**
 * 只允许展示 / 删除 uploads 目录内的安全相对路径。
 */
function safe_upload_relative_path($path): ?string
{
    if (!is_string($path) || $path === '') {
        return null;
    }

    if (!preg_match('#\Auploads/[A-Za-z0-9][A-Za-z0-9._-]*\z#', $path)) {
        return null;
    }

    return $path;
}

function uploads_dir(): string
{
    return WISH_ROOT . '/uploads';
}

function ensure_uploads_dir(): string
{
    $dir = uploads_dir();

    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('无法创建 uploads 上传目录，请检查站点目录权限。');
    }

    return $dir;
}

function upload_fs_path($relativePath): ?string
{
    $relative = safe_upload_relative_path($relativePath);
    if ($relative === null) {
        return null;
    }

    return WISH_ROOT . '/' . $relative;
}

/**
 * 删除上传文件。数据库中的路径不受信任，始终只按文件名定位到 uploads 内。
 */
function delete_upload_file($relativePath): void
{
    $path = upload_fs_path($relativePath);
    if ($path !== null && is_file($path)) {
        @unlink($path);
    }
}

function upload_error_message(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
            return '图片超过了 PHP 的 upload_max_filesize 限制，请在宝塔面板调整 PHP 上传限制。';
        case UPLOAD_ERR_FORM_SIZE:
            return '图片超过了表单允许的大小。';
        case UPLOAD_ERR_PARTIAL:
            return '图片只上传了一部分，请重试。';
        case UPLOAD_ERR_NO_FILE:
            return '请选择一张图片。';
        case UPLOAD_ERR_NO_TMP_DIR:
            return '服务器缺少临时上传目录，请联系主机管理员。';
        case UPLOAD_ERR_CANT_WRITE:
            return '服务器无法写入上传文件，请检查目录权限。';
        case UPLOAD_ERR_EXTENSION:
            return '上传被 PHP 扩展阻止。';
        default:
            return '图片上传失败，请重试。';
    }
}

/**
 * 处理上传文件。
 *
 * 应用层不校验图片 MIME 和大小，常规扩展名会保留；可被 Web 服务器
 * 执行的脚本扩展名会被移除。实际大小仍受 PHP upload_max_filesize /
 * post_max_size 和 Web 服务器限制。
 */
function store_uploaded_file(array $file): string
{
    $error = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new InvalidArgumentException('请选择一张图片。');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(upload_error_message($error));
    }

    $tmpName = isset($file['tmp_name']) ? (string) $file['tmp_name'] : '';
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new InvalidArgumentException('上传文件无效，请重新选择。');
    }

    $dir = ensure_uploads_dir();
    if (!is_writable($dir)) {
        throw new RuntimeException('上传目录不可写，请检查 uploads 目录权限。');
    }

    $originalName = isset($file['name']) ? (string) $file['name'] : '';
    $rawExtension = pathinfo($originalName, PATHINFO_EXTENSION);
    $extension = '';

    if (is_string($rawExtension) && preg_match('/^[A-Za-z0-9]{1,12}$/', $rawExtension)) {
        $normalizedExtension = strtolower($rawExtension);
        // 不在应用层限制上传格式，但绝不保留可被 Web 服务器执行的脚本扩展名。
        $blockedPattern = '/^(?:php\d*|phtml|phar|pht|cgi|pl|py|sh|bash|asp|aspx|jsp|jspx|shtml|shtm|htaccess|ini|env)$/i';
        if (!preg_match($blockedPattern, $normalizedExtension)) {
            $extension = '.' . $normalizedExtension;
        }
    }

    try {
        $random = bin2hex(random_bytes(8));
    } catch (Throwable $exception) {
        throw new RuntimeException('生成图片文件名失败。', 0, $exception);
    }

    $filename = date('Ymd_His') . '_' . $random . $extension;
    $target = $dir . '/' . $filename;

    if (!@move_uploaded_file($tmpName, $target)) {
        throw new RuntimeException('图片保存失败，请检查 uploads 目录是否可写。');
    }

    @chmod($target, 0644);

    return 'uploads/' . $filename;
}

/**
 * 判断表单是否带了一个待上传文件（包括上传出错的情况）。
 */
function has_uploaded_file($file): bool
{
    return is_array($file)
        && isset($file['error'])
        && (int) $file['error'] !== UPLOAD_ERR_NO_FILE;
}

/**
 * 兼容未安装 mbstring 的环境。
 */
function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function text_cut(string $value, int $limit): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit, 'UTF-8');
    }

    return substr($value, 0, $limit);
}

/**
 * 把 PDO 异常转换为适合展示给管理员的原因。
 */
function friendly_db_reason(PDOException $exception): string
{
    $driverCode = null;
    if (isset($exception->errorInfo) && is_array($exception->errorInfo) && isset($exception->errorInfo[1])) {
        $driverCode = (int) $exception->errorInfo[1];
    }

    $messages = [
        1044 => '当前数据库用户没有访问该数据库的权限',
        1045 => '数据库用户名或密码错误',
        1049 => '指定的数据库不存在，请先在宝塔面板创建数据库',
        1130 => '当前服务器不允许该主机连接数据库',
        2002 => '无法连接数据库主机或端口，请检查主机地址与端口',
        2003 => '无法连接数据库主机或端口，请检查 MySQL 是否启动、端口是否正确',
        2006 => '数据库连接已断开，请稍后重试',
    ];

    $reason = $driverCode !== null && isset($messages[$driverCode])
        ? $messages[$driverCode]
        : '数据库返回错误';

    $detail = trim(preg_replace('/\s+/', ' ', $exception->getMessage()));
    if ($detail !== '') {
        $detail = text_cut($detail, 320);
        return $reason . '：' . $detail;
    }

    return $reason . '。';
}

function log_exception(Throwable $exception, string $context): void
{
    error_log(sprintf(
        '[wishlist] %s: %s in %s:%d',
        $context,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));
}

/**
 * 输出一个 SVG 图标（图标定义在 includes/icons.php）。
 */
function icon(string $name, string $class = ''): string
{
    $allowed = [
        'heart', 'plus', 'x', 'calendar', 'wallet', 'bag', 'check', 'rotate',
        'trash', 'pencil', 'camera', 'image', 'database', 'sparkle', 'arrow-right',
        'lock', 'loader', 'alert', 'check-circle', 'info', 'eye', 'eye-off',
    ];

    if (!in_array($name, $allowed, true)) {
        return '';
    }

    $classAttribute = $class !== '' ? ' ' . e($class) : '';

    return '<svg class="icon' . $classAttribute . '" aria-hidden="true" focusable="false">'
        . '<use href="#i-' . e($name) . '"></use></svg>';
}
