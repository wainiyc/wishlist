<?php
/**
 * 主界面加载失败时的友好错误页。
 *
 * @var string $pageErrorTitle
 * @var string $pageErrorMessage
 */
$pageErrorTitle = isset($pageErrorTitle) ? $pageErrorTitle : '暂时无法打开心愿清单';
$pageErrorMessage = isset($pageErrorMessage)
    ? $pageErrorMessage
    : '请稍后重试。如果问题持续出现，请检查数据库服务与站点配置。';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f8f2ea">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageErrorTitle) ?> · 心愿清单</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/base.css?v=<?= e(WISH_VERSION) ?>">
    <link rel="stylesheet" href="assets/app.css?v=<?= e(WISH_VERSION) ?>">
</head>
<body class="app-page error-page">
<?php require __DIR__ . '/../includes/icons.php'; ?>

<div class="app-glow app-glow--one" aria-hidden="true"></div>
<div class="app-glow app-glow--two" aria-hidden="true"></div>

<header class="app-header">
    <div class="app-header__inner">
        <a class="brand" href="index.php" aria-label="心愿清单首页">
            <span class="brand__mark"><?= icon('heart') ?></span>
            <span class="brand__text">
                <strong>心愿清单</strong>
                <small>Wish List</small>
            </span>
        </a>
    </div>
</header>

<main class="error-shell">
    <div class="error-card">
        <span class="error-card__icon"><?= icon('alert') ?></span>
        <p class="modal__kicker">SOMETHING WENT WRONG</p>
        <h1><?= e($pageErrorTitle) ?></h1>
        <p class="error-card__message"><?= e($pageErrorMessage) ?></p>
        <div class="error-card__help">
            <p>可以按顺序检查：</p>
            <ol>
                <li>宝塔面板中的 MySQL 服务是否正常运行；</li>
                <li>数据库名、用户名、密码是否仍然有效；</li>
                <li>uploads 目录是否存在且可写；</li>
                <li>如需重新初始化，先删除站点根目录的 config.php。</li>
            </ol>
        </div>
        <div class="error-card__actions">
            <a class="btn btn--primary" href="index.php">
                <?= icon('rotate') ?>
                <span>重新加载</span>
            </a>
        </div>
        <p class="error-card__note">详细错误已写入 PHP 错误日志，便于在宝塔面板中排查。</p>
    </div>
</main>
</body>
</html>
