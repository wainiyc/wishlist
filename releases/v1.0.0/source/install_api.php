<?php
/**
 * 初始化接口：测试数据库 / 分步初始化
 *
 * 该文件只会在 config.php 不存在时工作。初始化完成后立即拒绝所有请求，
 * 避免已上线站点被重新写入配置。
 */

require_once __DIR__ . '/includes/bootstrap.php';

if (is_configured()) {
    json_error('站点已经完成初始化。如需重新初始化，请先删除根目录下的 config.php。', 409, [
        'code' => 'already_installed',
        'redirect' => 'index.php',
    ]);
}

if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
    header('Allow: POST');
    json_error('请求方式不正确。', 405, ['code' => 'method_not_allowed']);
}

verify_csrf_or_fail();

$action = isset($_POST['action']) ? (string) $_POST['action'] : '';

try {
    $database = read_setup_database_input($_POST);

    if ($action === 'test') {
        $pdo = make_pdo($database);
        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $currentDatabase = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $tableExists = wish_items_table_exists($pdo);

        json_response([
            'ok' => true,
            'message' => '数据库连接成功，可以开始初始化。',
            'details' => [
                'MySQL 版本' => $version !== '' ? $version : '未知',
                '当前数据库' => $currentDatabase !== '' ? $currentDatabase : $database['database'],
                'wish_items 数据表' => $tableExists ? '已存在（初始化时将校验并沿用）' : '尚未创建（初始化时自动创建）',
            ],
        ]);
    }

    if ($action === 'init_step') {
        $step = isset($_POST['step']) ? (int) $_POST['step'] : 0;
        if ($step < 1 || $step > 4) {
            json_error('初始化步骤不正确。', 422, ['code' => 'invalid_step']);
        }

        $pdo = make_pdo($database);

        if ($step === 1) {
            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            json_response([
                'ok' => true,
                'message' => '数据库连接成功' . ($version !== '' ? '，MySQL ' . $version : '') . '。',
                'step' => 1,
            ]);
        }

        if ($step === 2) {
            $schemaFile = WISH_ROOT . '/sql/schema.sql';
            if (!is_file($schemaFile) || !is_readable($schemaFile)) {
                throw new RuntimeException('缺少 sql/schema.sql 文件，请重新上传完整源码。');
            }

            $schema = file_get_contents($schemaFile);
            if (!is_string($schema) || trim($schema) === '') {
                throw new RuntimeException('sql/schema.sql 内容为空，无法创建数据表。');
            }

            $existed = wish_items_table_exists($pdo);
            $pdo->exec($schema);
            $created = wish_items_table_exists($pdo);

            if (!$created) {
                throw new RuntimeException('数据表创建后未检测到 wish_items，请检查数据库账号的建表权限。');
            }

            assert_wish_items_columns($pdo);

            json_response([
                'ok' => true,
                'message' => $existed
                    ? '数据表 wish_items 已存在，字段校验通过。'
                    : '数据表 wish_items 创建成功。',
                'step' => 2,
            ]);
        }

        if ($step === 3) {
            $uploadDir = ensure_uploads_dir();
            if (!is_writable($uploadDir)) {
                throw new RuntimeException('上传目录不可写，请把 uploads 目录权限设置为 755，并将所有者设为 PHP 运行用户（通常为 www）。');
            }

            try {
                $probeName = '.write_test_' . bin2hex(random_bytes(6));
            } catch (Throwable $exception) {
                $probeName = '.write_test_' . uniqid('', true);
            }

            $probePath = $uploadDir . '/' . $probeName;
            $written = @file_put_contents($probePath, 'ok', LOCK_EX);
            if ($written === false) {
                throw new RuntimeException('上传目录写入测试失败，请检查 uploads 目录权限。');
            }
            @unlink($probePath);

            json_response([
                'ok' => true,
                'message' => '上传目录已就绪（uploads/）。',
                'step' => 3,
            ]);
        }

        if ($step === 4) {
            $configPath = config_file_path();

            if (is_file($configPath)) {
                json_error('站点已经完成初始化。', 409, [
                    'code' => 'already_installed',
                    'redirect' => 'index.php',
                ]);
            }

            if (!is_writable(WISH_ROOT)) {
                throw new RuntimeException('站点根目录不可写，无法生成 config.php。请将站点根目录所有者设为 www，或临时授予写入权限后重试。');
            }

            $config = [
                'db' => [
                    'host' => $database['host'],
                    'port' => $database['port'],
                    'database' => $database['database'],
                    'username' => $database['username'],
                    'password' => $database['password'],
                    'charset' => 'utf8mb4',
                ],
                'timezone' => 'Asia/Shanghai',
            ];

            $content = "<?php\n"
                . "/**\n"
                . " * 心愿清单数据库配置\n"
                . " * 本文件由初始化程序自动生成，删除后再次访问站点会重新进入初始化界面。\n"
                . " */\n"
                . "if (!defined('WISH_APP')) {\n"
                . "    http_response_code(404);\n"
                . "    exit;\n"
                . "}\n\n"
                . 'return ' . var_export($config, true) . ";\n";

            try {
                $random = bin2hex(random_bytes(8));
            } catch (Throwable $exception) {
                $random = uniqid('', true);
            }

            $temporaryPath = WISH_ROOT . '/.config_' . $random . '.tmp.php';
            $bytes = @file_put_contents($temporaryPath, $content, LOCK_EX);

            if ($bytes === false) {
                @unlink($temporaryPath);
                throw new RuntimeException('写入临时配置文件失败，请检查站点根目录权限。');
            }

            @chmod($temporaryPath, 0640);

            if (!@rename($temporaryPath, $configPath)) {
                @unlink($temporaryPath);
                throw new RuntimeException('生成 config.php 失败，请检查站点根目录权限。');
            }

            @chmod($configPath, 0640);
            clearstatcache(true, $configPath);

            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($configPath, true);
            }

            if (!is_file($configPath) || !is_readable($configPath)) {
                throw new RuntimeException('config.php 已写入但无法读取，请检查文件权限。');
            }

            json_response([
                'ok' => true,
                'message' => 'config.php 已生成，初始化完成。',
                'step' => 4,
                'redirect' => 'index.php',
            ]);
        }
    }

    json_error('未知操作。', 400, ['code' => 'unknown_action']);
} catch (InvalidArgumentException $exception) {
    json_error($exception->getMessage(), 422, ['code' => 'invalid_input']);
} catch (PDOException $exception) {
    log_exception($exception, 'install database');
    json_error('数据库操作失败：' . friendly_db_reason($exception), 422, [
        'code' => 'database_error',
    ]);
} catch (Throwable $exception) {
    log_exception($exception, 'install');
    json_error($exception->getMessage(), 500, ['code' => 'install_error']);
}

/**
 * 读取并校验初始化表单里的数据库配置。
 *
 * @param array<string, mixed> $post
 * @return array{host: string, port: int, database: string, username: string, password: string}
 */
function read_setup_database_input(array $post): array
{
    $host = trim((string) ($post['db_host'] ?? ''));
    $portRaw = trim((string) ($post['db_port'] ?? '3306'));
    $database = trim((string) ($post['db_name'] ?? ''));
    $username = trim((string) ($post['db_user'] ?? ''));
    $password = isset($post['db_password']) ? (string) $post['db_password'] : '';

    if ($host === '') {
        throw new InvalidArgumentException('请填写数据库主机。');
    }
    if (text_length($host) > 255 || preg_match('/[;\s\/\\\\\x00-\x1F\x7F]/', $host)) {
        throw new InvalidArgumentException('数据库主机格式不正确。');
    }

    if ($database === '') {
        throw new InvalidArgumentException('请填写数据库名。');
    }
    if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $database)) {
        throw new InvalidArgumentException('数据库名只能包含字母、数字、下划线、美元符号或短横线，且不超过 64 个字符。');
    }

    if ($username === '') {
        throw new InvalidArgumentException('请填写数据库用户名。');
    }
    if (text_length($username) > 128 || preg_match('/[\x00-\x1F\x7F]/', $username)) {
        throw new InvalidArgumentException('数据库用户名格式不正确。');
    }

    if ($portRaw === '') {
        $port = 3306;
    } elseif (!preg_match('/^\d+$/', $portRaw) || (int) $portRaw < 1 || (int) $portRaw > 65535) {
        throw new InvalidArgumentException('数据库端口应为 1 - 65535 之间的整数。');
    } else {
        $port = (int) $portRaw;
    }

    return [
        'host' => $host,
        'port' => $port,
        'database' => $database,
        'username' => $username,
        'password' => $password,
    ];
}

function wish_items_table_exists(PDO $pdo): bool
{
    $statement = $pdo->query("SHOW TABLES LIKE 'wish_items'");

    return (bool) $statement->fetchColumn();
}

/**
 * 如果同名数据表已存在，至少确认核心字段齐全，给出明确错误。
 */
function assert_wish_items_columns(PDO $pdo): void
{
    $required = [
        'id', 'name', 'image_path', 'price', 'record_date', 'remark',
        'status', 'purchase_date', 'purchase_source', 'created_at', 'updated_at',
    ];

    $statement = $pdo->query('SHOW COLUMNS FROM `wish_items`');
    $columns = [];
    foreach ($statement->fetchAll() as $row) {
        if (isset($row['Field'])) {
            $columns[] = $row['Field'];
        }
    }

    $missing = array_values(array_diff($required, $columns));
    if ($missing !== []) {
        throw new RuntimeException(
            '数据库中已存在 wish_items 表，但缺少字段：' . implode('、', $missing)
            . '。请更换一个空数据库，或备份后手动调整该表结构。'
        );
    }
}
