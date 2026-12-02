<?php
/**
 * 首次初始化页面。
 * config.php 存在时不再展示本页面。
 */

require_once __DIR__ . '/includes/bootstrap.php';

if (is_configured()) {
    header('Location: index.php', true, 302);
    exit;
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f7f1e8">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <title>初始化 · 心愿清单</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/base.css?v=<?= e(WISH_VERSION) ?>">
    <link rel="stylesheet" href="assets/install.css?v=<?= e(WISH_VERSION) ?>">
    <script src="assets/install.js?v=<?= e(WISH_VERSION) ?>" defer></script>
</head>
<body class="install-page">
<?php require __DIR__ . '/includes/icons.php'; ?>

<div class="install-decor install-decor--one" aria-hidden="true"></div>
<div class="install-decor install-decor--two" aria-hidden="true"></div>

<div class="install-shell">
    <header class="install-topbar">
        <a class="brand brand--install" href="install.php" aria-label="心愿清单初始化">
            <span class="brand__mark"><?= icon('heart') ?></span>
            <span class="brand__text">
                <strong>心愿清单</strong>
                <small>Wish List</small>
            </span>
        </a>
        <span class="setup-badge"><span class="setup-badge__dot"></span>首次使用 · 尚未初始化</span>
    </header>

    <main class="install-main">
        <section class="install-intro" aria-labelledby="intro-title">
            <p class="eyebrow">A LITTLE SPACE FOR WISHES</p>
            <h1 id="intro-title">把喜欢的东西，<br><em>写进清单里。</em></h1>
            <p class="install-intro__lead">
                记录想要拥有的每一件小物，存下价格与心动瞬间。等某一天把它带回家，再轻轻说一句：终于拥有啦。
            </p>

            <ul class="feature-list">
                <li>
                    <span class="feature-list__icon"><?= icon('database') ?></span>
                    <span>
                        <strong>数据保存在自己的数据库</strong>
                        <small>MySQL 持久化存储，不依赖第三方服务</small>
                    </span>
                </li>
                <li>
                    <span class="feature-list__icon"><?= icon('heart') ?></span>
                    <span>
                        <strong>心愿与已购分开整理</strong>
                        <small>买到的会自动收进「已购买」，随时可以移回</small>
                    </span>
                </li>
                <li>
                    <span class="feature-list__icon"><?= icon('lock') ?></span>
                    <span>
                        <strong>无需注册，没有多余打扰</strong>
                        <small>只属于你的私人清单，建议不要公开分享网址</small>
                    </span>
                </li>
            </ul>

            <div class="install-tip">
                <span class="install-tip__icon"><?= icon('info') ?></span>
                <p>请先在宝塔面板中创建 MySQL 数据库。本页面只会创建数据表，不会替你创建数据库。</p>
            </div>
        </section>

        <section class="install-card" aria-labelledby="setup-title">
            <div class="install-card__heading">
                <span class="step-pill">第一次见面</span>
                <h2 id="setup-title">连接你的数据库</h2>
                <p>填写宝塔面板「数据库」页面中的连接信息，测试通过后即可一键初始化。</p>
            </div>

            <form id="setup-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="field-row">
                    <label class="field" for="db-host">
                        <span class="field__label">数据库主机</span>
                        <input class="input" id="db-host" name="db_host" type="text" value="localhost"
                               inputmode="url" required autocomplete="off" spellcheck="false"
                               placeholder="localhost 或 127.0.0.1">
                    </label>
                    <label class="field field--port" for="db-port">
                        <span class="field__label">端口</span>
                        <input class="input" id="db-port" name="db_port" type="number" value="3306"
                               min="1" max="65535" step="1" inputmode="numeric" required>
                    </label>
                </div>

                <label class="field" for="db-name">
                    <span class="field__label">数据库名</span>
                    <input class="input" id="db-name" name="db_name" type="text" required
                           autocomplete="off" spellcheck="false" placeholder="例如：wishlist_db">
                </label>

                <label class="field" for="db-user">
                    <span class="field__label">数据库用户名</span>
                    <input class="input" id="db-user" name="db_user" type="text" required
                           autocomplete="username" spellcheck="false" placeholder="例如：wishlist_user">
                </label>

                <label class="field" for="db-password">
                    <span class="field__label">数据库密码</span>
                    <span class="password-wrap">
                        <input class="input" id="db-password" name="db_password" type="password"
                               autocomplete="current-password" placeholder="输入数据库密码">
                        <button class="password-toggle" id="toggle-password" type="button"
                                aria-controls="db-password" aria-pressed="false">显示</button>
                    </span>
                </label>

                <p class="form-hint">
                    <span><?= icon('lock') ?></span>
                    密码只会写入服务器上的 config.php，不会被发送到任何第三方。
                </p>

                <div class="install-actions">
                    <button class="btn btn--ghost" id="test-db-btn" type="button">
                        <span class="btn__label"><?= icon('database') ?>测试数据库</span>
                    </button>
                    <button class="btn btn--primary" id="init-btn" type="submit">
                        <span class="btn__label">开始初始化<?= icon('arrow-right') ?></span>
                    </button>
                </div>
            </form>

            <div class="install-card__foot">
                <span class="install-card__line"></span>
                <p>初始化会依次完成：连接数据库 → 创建数据表 → 准备图片目录 → 生成 config.php</p>
            </div>
        </section>
    </main>

    <footer class="install-footer">
        <p>心愿清单 · 一个安静记录喜欢的地方</p>
        <p>© <?= e(date('Y')) ?> · 仅建议自己使用</p>
    </footer>
</div>

<div class="setup-modal" id="setup-modal" hidden>
    <div class="setup-modal__backdrop" data-modal-dismiss></div>
    <div class="setup-modal__panel" role="dialog" aria-modal="true" aria-labelledby="modal-title"
         aria-describedby="modal-message" tabindex="-1">
        <button class="setup-modal__close" id="modal-close" type="button" aria-label="关闭弹窗" data-modal-dismiss>
            <?= icon('x') ?>
        </button>

        <div class="setup-modal__badge" id="modal-badge" data-state="loading" aria-hidden="true">
            <svg class="icon" focusable="false"><use id="modal-badge-icon" href="#i-loader"></use></svg>
        </div>

        <p class="setup-modal__kicker" id="modal-kicker">请稍候</p>
        <h2 id="modal-title">正在连接数据库</h2>
        <p class="setup-modal__message" id="modal-message" aria-live="polite">正在验证数据库连接，请不要关闭页面。</p>

        <div class="init-progress" id="init-progress" hidden>
            <ol class="progress-list">
                <li class="progress-step" data-step="1" data-status="pending">
                    <span class="progress-step__dot">1</span>
                    <span class="progress-step__body">
                        <strong>连接数据库</strong>
                        <small>验证主机、端口与账号</small>
                    </span>
                    <span class="progress-step__status">等待</span>
                </li>
                <li class="progress-step" data-step="2" data-status="pending">
                    <span class="progress-step__dot">2</span>
                    <span class="progress-step__body">
                        <strong>创建数据表</strong>
                        <small>创建 wish_items，写入字段与索引</small>
                    </span>
                    <span class="progress-step__status">等待</span>
                </li>
                <li class="progress-step" data-step="3" data-status="pending">
                    <span class="progress-step__dot">3</span>
                    <span class="progress-step__body">
                        <strong>准备图片目录</strong>
                        <small>检查 uploads 目录写入权限</small>
                    </span>
                    <span class="progress-step__status">等待</span>
                </li>
                <li class="progress-step" data-step="4" data-status="pending">
                    <span class="progress-step__dot">4</span>
                    <span class="progress-step__body">
                        <strong>写入配置文件</strong>
                        <small>生成 config.php，记录数据库连接</small>
                    </span>
                    <span class="progress-step__status">等待</span>
                </li>
            </ol>
        </div>

        <div class="test-details" id="test-details" hidden>
            <dl id="details-list"></dl>
        </div>

        <div class="setup-modal__error" id="modal-error" role="alert" hidden></div>

        <div class="setup-modal__actions">
            <a class="btn btn--primary" id="enter-site" href="index.php" hidden>
                <span class="btn__label">进入心愿清单<?= icon('arrow-right') ?></span>
            </a>
            <button class="btn btn--ghost" id="modal-close-btn" type="button" data-modal-dismiss>关闭</button>
        </div>
    </div>
</div>

<noscript>
    <div class="noscript-note">初始化需要启用 JavaScript，请在浏览器设置中开启后刷新页面。</div>
</noscript>
</body>
</html>
