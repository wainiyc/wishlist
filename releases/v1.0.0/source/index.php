<?php
/**
 * 心愿清单主页。
 * 未检测到 config.php 时跳转到初始化页面。
 */

require_once __DIR__ . '/includes/bootstrap.php';

if (!is_configured()) {
    header('Location: install.php', true, 302);
    exit;
}

try {
    $pdo = db();

    $wishStatement = $pdo->query(
        'SELECT * FROM `wish_items` WHERE `status` = 0 ORDER BY `record_date` DESC, `id` DESC'
    );
    $wishItems = $wishStatement->fetchAll();

    $purchasedStatement = $pdo->query(
        'SELECT * FROM `wish_items` WHERE `status` = 1 ORDER BY `purchase_date` DESC, `id` DESC'
    );
    $purchasedItems = $purchasedStatement->fetchAll();

    $wishStats = $pdo->query(
        'SELECT COUNT(*) AS total_count, COALESCE(SUM(`price`), 0) AS total_price
         FROM `wish_items` WHERE `status` = 0'
    )->fetch();

    $purchasedStats = $pdo->query(
        'SELECT COUNT(*) AS total_count, COALESCE(SUM(`price`), 0) AS total_price
         FROM `wish_items` WHERE `status` = 1'
    )->fetch();

    if (!is_array($wishStats)) {
        $wishStats = ['total_count' => count($wishItems), 'total_price' => 0];
    }
    if (!is_array($purchasedStats)) {
        $purchasedStats = ['total_count' => count($purchasedItems), 'total_price' => 0];
    }
} catch (Throwable $exception) {
    log_exception($exception, 'home');
    http_response_code(500);

    $pageErrorTitle = '暂时无法打开心愿清单';
    $pageErrorMessage = '请检查 MySQL 服务是否正常运行，以及 config.php 中的数据库信息是否有效。'
        . '如果数据库表被删除，可先删除站点根目录下的 config.php，再重新访问站点进行初始化。';
    require __DIR__ . '/views/error.php';
    exit;
}

$flash = pull_flash();
$csrf = csrf_token();
$today = today();
$activeTab = (isset($_GET['tab']) && $_GET['tab'] === 'purchased') ? 'purchased' : 'wishlist';

$weekdays = ['日', '一', '二', '三', '四', '五', '六'];
$nowTimestamp = time();
$todayLabel = date('Y年n月j日', $nowTimestamp) . ' · 星期' . $weekdays[(int) date('w', $nowTimestamp)];
$currentHour = (int) date('G', $nowTimestamp);
$greeting = $currentHour < 12 ? '早上好' : ($currentHour < 18 ? '下午好' : '晚上好');

$wishCount = (int) $wishStats['total_count'];
$wishTotal = (float) $wishStats['total_price'];
$purchasedCount = (int) $purchasedStats['total_count'];
$purchasedTotal = (float) $purchasedStats['total_price'];

require __DIR__ . '/views/home.php';
