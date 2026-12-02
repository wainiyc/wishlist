<?php
/**
 * 心愿清单主界面。
 *
 * @var array<int, array<string, mixed>> $wishItems
 * @var array<int, array<string, mixed>> $purchasedItems
 * @var array<string, mixed> $wishStats
 * @var array<string, mixed> $purchasedStats
 * @var array{type: string, message: string}|null $flash
 * @var string $csrf
 * @var string $today
 * @var string $todayLabel
 * @var string $greeting
 * @var string $activeTab
 * @var int $wishCount
 * @var float $wishTotal
 * @var int $purchasedCount
 * @var float $purchasedTotal
 */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f8f2ea">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <meta name="today" content="<?= e($today) ?>">
    <title>心愿清单</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/base.css?v=<?= e(WISH_VERSION) ?>">
    <link rel="stylesheet" href="assets/app.css?v=<?= e(WISH_VERSION) ?>">
    <script src="assets/app.js?v=<?= e(WISH_VERSION) ?>" defer></script>
</head>
<body class="app-page" data-active-tab="<?= e($activeTab) ?>">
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
        <button class="btn btn--primary btn--compact js-add-item" type="button">
            <?= icon('plus') ?>
            <span>添加心愿</span>
        </button>
    </div>
</header>

<main class="app-main" id="main-content">
    <section class="page-intro" aria-labelledby="page-title">
        <div class="page-intro__copy">
            <p class="page-intro__date"><?= icon('calendar') ?><?= e($todayLabel) ?></p>
            <h1 id="page-title"><?= e($greeting) ?>，<br><span>今天也有想实现的心愿。</span></h1>
        </div>
        <div class="page-intro__note" aria-hidden="true">
            <span><?= icon('sparkle') ?></span>
            <p>喜欢的东西<br>值得被记住</p>
        </div>
    </section>

    <nav class="tabs" role="tablist" aria-label="心愿分类">
        <button class="tab<?= $activeTab === 'wishlist' ? ' is-active' : '' ?>"
                id="tab-wishlist" type="button" role="tab"
                aria-selected="<?= $activeTab === 'wishlist' ? 'true' : 'false' ?>"
                aria-controls="panel-wishlist"
                tabindex="<?= $activeTab === 'wishlist' ? '0' : '-1' ?>"
                data-tab-target="wishlist">
            <?= icon('heart') ?>
            <span>心愿清单</span>
            <span class="tab__badge"><?= e((string) $wishCount) ?></span>
        </button>
        <button class="tab<?= $activeTab === 'purchased' ? ' is-active' : '' ?>"
                id="tab-purchased" type="button" role="tab"
                aria-selected="<?= $activeTab === 'purchased' ? 'true' : 'false' ?>"
                aria-controls="panel-purchased"
                tabindex="<?= $activeTab === 'purchased' ? '0' : '-1' ?>"
                data-tab-target="purchased">
            <?= icon('bag') ?>
            <span>已购买</span>
            <span class="tab__badge"><?= e((string) $purchasedCount) ?></span>
        </button>
    </nav>

    <section class="tab-panel" id="panel-wishlist" role="tabpanel" aria-labelledby="tab-wishlist"
             data-tab-panel="wishlist"<?= $activeTab !== 'wishlist' ? ' hidden' : '' ?>>
        <div class="summary summary--wish"
             aria-label="共 <?= e((string) $wishCount) ?> 件心愿，预计总价 <?= e(format_money($wishTotal)) ?> 元">
            <div class="summary__top">
                <span class="summary__eyebrow"><?= icon('heart') ?>心愿进行中</span>
                <span class="summary__count">共 <strong><?= e((string) $wishCount) ?></strong> 件</span>
            </div>
            <div class="summary__bottom">
                <div class="summary__amount">
                    <span>预计总价</span>
                    <strong>¥<?= e(format_money($wishTotal)) ?></strong>
                </div>
                <span class="summary__hint">按记录日期 · 最新在前</span>
            </div>
        </div>

        <div class="section-heading">
            <div>
                <h2>我的心愿</h2>
                <p>每一个被写下来的喜欢，都值得期待。</p>
            </div>
            <span class="section-heading__count"><?= e((string) $wishCount) ?> 件</span>
        </div>

        <?php if ($wishItems === []): ?>
            <div class="empty-state">
                <span class="empty-state__icon"><?= icon('heart') ?></span>
                <h3>还没有写下心愿</h3>
                <p>把最近想要拥有的东西记下来吧，<br>从一个小愿望开始。</p>
                <button class="btn btn--primary js-add-item" type="button">
                    <?= icon('plus') ?>
                    <span>添加第一个心愿</span>
                </button>
            </div>
        <?php else: ?>
            <div class="item-grid">
                <?php foreach ($wishItems as $item): ?>
                    <?php
                    $itemId = (int) $item['id'];
                    $itemName = (string) $item['name'];
                    $itemPrice = (float) $item['price'];
                    $recordDate = (string) $item['record_date'];
                    $remark = isset($item['remark']) ? (string) $item['remark'] : '';
                    $imagePath = safe_upload_relative_path($item['image_path'] ?? null);
                    $payload = [
                        'id' => $itemId,
                        'name' => $itemName,
                        'price' => number_format($itemPrice, 2, '.', ''),
                        'record_date' => $recordDate,
                        'remark' => $remark,
                        'image_path' => $imagePath,
                    ];
                    $payloadJson = json_encode(
                        $payload,
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                        | JSON_INVALID_UTF8_SUBSTITUTE
                    );
                    if ($payloadJson === false) {
                        $payloadJson = '{}';
                    }
                    ?>
                    <article class="item-card item-card--wish">
                        <button class="item-card__media js-view-image<?= $imagePath === null ? ' is-empty' : '' ?>"
                                type="button"
                                <?php if ($imagePath !== null): ?>
                                    data-src="<?= e($imagePath) ?>"
                                    aria-label="查看「<?= e($itemName) ?>」的图片"
                                <?php else: ?>
                                    disabled aria-label="暂无图片"
                                <?php endif; ?>>
                            <span class="item-card__media-fallback">
                                <?= icon('image') ?>
                                <small>暂无图片</small>
                            </span>
                            <?php if ($imagePath !== null): ?>
                                <img class="js-item-image" src="<?= e($imagePath) ?>" alt="" loading="lazy" decoding="async">
                            <?php endif; ?>
                        </button>

                        <div class="item-card__body">
                            <div class="item-card__top">
                                <h3 class="item-card__name"><?= e($itemName) ?></h3>
                                <span class="item-card__price">¥<?= e(format_money($itemPrice)) ?></span>
                            </div>

                            <p class="item-card__date">
                                <?= icon('calendar') ?>
                                <time datetime="<?= e($recordDate) ?>"><?= e($recordDate) ?></time>
                                <span>记录</span>
                            </p>

                            <?php if ($remark !== ''): ?>
                                <p class="item-card__remark" title="<?= e($remark) ?>"><?= e($remark) ?></p>
                            <?php endif; ?>

                            <div class="item-card__actions">
                                <button class="action-chip js-edit-item" type="button"
                                        data-payload="<?= e($payloadJson) ?>">
                                    <?= icon('pencil') ?>编辑
                                </button>
                                <button class="action-chip action-chip--accent js-purchase-item" type="button"
                                        data-id="<?= e((string) $itemId) ?>" data-name="<?= e($itemName) ?>">
                                    <?= icon('bag') ?>已购买
                                </button>
                                <button class="icon-action icon-action--danger js-delete-item" type="button"
                                        data-id="<?= e((string) $itemId) ?>" data-name="<?= e($itemName) ?>"
                                        data-kind="wish" aria-label="删除「<?= e($itemName) ?>」">
                                    <?= icon('trash') ?>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="tab-panel" id="panel-purchased" role="tabpanel" aria-labelledby="tab-purchased"
             data-tab-panel="purchased"<?= $activeTab !== 'purchased' ? ' hidden' : '' ?>>
        <div class="summary summary--bought"
             aria-label="共 <?= e((string) $purchasedCount) ?> 件已购买，已花费总额 <?= e(format_money($purchasedTotal)) ?> 元">
            <div class="summary__top">
                <span class="summary__eyebrow"><?= icon('check-circle') ?>已经实现</span>
                <span class="summary__count">共 <strong><?= e((string) $purchasedCount) ?></strong> 件</span>
            </div>
            <div class="summary__bottom">
                <div class="summary__amount">
                    <span>已花费总额</span>
                    <strong>¥<?= e(format_money($purchasedTotal)) ?></strong>
                </div>
                <span class="summary__hint">每一次拥有 · 都值得纪念</span>
            </div>
        </div>

        <div class="section-heading">
            <div>
                <h2>已购买</h2>
                <p>那些终于被你带回家的小心愿。</p>
            </div>
            <span class="section-heading__count"><?= e((string) $purchasedCount) ?> 件</span>
        </div>

        <?php if ($purchasedItems === []): ?>
            <div class="empty-state empty-state--bought">
                <span class="empty-state__icon"><?= icon('bag') ?></span>
                <h3>还没有买到的心愿</h3>
                <p>在心愿清单里标记「已购买」，<br>实现的心愿就会收进这里。</p>
                <button class="btn btn--soft js-switch-tab" type="button" data-target="wishlist">
                    <?= icon('heart') ?>
                    <span>去看看心愿清单</span>
                </button>
            </div>
        <?php else: ?>
            <div class="item-grid">
                <?php foreach ($purchasedItems as $item): ?>
                    <?php
                    $itemId = (int) $item['id'];
                    $itemName = (string) $item['name'];
                    $itemPrice = (float) $item['price'];
                    $recordDate = (string) $item['record_date'];
                    $remark = isset($item['remark']) ? (string) $item['remark'] : '';
                    $imagePath = safe_upload_relative_path($item['image_path'] ?? null);
                    $purchaseDate = isset($item['purchase_date']) && $item['purchase_date'] !== null
                        ? (string) $item['purchase_date']
                        : '';
                    $purchaseSource = isset($item['purchase_source']) ? trim((string) $item['purchase_source']) : '';
                    ?>
                    <article class="item-card item-card--purchased">
                        <button class="item-card__media js-view-image<?= $imagePath === null ? ' is-empty' : '' ?>"
                                type="button"
                                <?php if ($imagePath !== null): ?>
                                    data-src="<?= e($imagePath) ?>"
                                    aria-label="查看「<?= e($itemName) ?>」的图片"
                                <?php else: ?>
                                    disabled aria-label="暂无图片"
                                <?php endif; ?>>
                            <span class="item-card__media-fallback">
                                <?= icon('image') ?>
                                <small>暂无图片</small>
                            </span>
                            <?php if ($imagePath !== null): ?>
                                <img class="js-item-image" src="<?= e($imagePath) ?>" alt="" loading="lazy" decoding="async">
                            <?php endif; ?>
                            <span class="item-card__stamp"><?= icon('check') ?>已实现</span>
                        </button>

                        <div class="item-card__body">
                            <div class="item-card__top">
                                <h3 class="item-card__name"><?= e($itemName) ?></h3>
                                <span class="item-card__price">¥<?= e(format_money($itemPrice)) ?></span>
                            </div>

                            <p class="item-card__date">
                                <?= icon('calendar') ?>
                                <time datetime="<?= e($recordDate) ?>"><?= e($recordDate) ?></time>
                                <span>记录</span>
                            </p>

                            <?php if ($remark !== ''): ?>
                                <p class="item-card__remark" title="<?= e($remark) ?>"><?= e($remark) ?></p>
                            <?php endif; ?>

                            <div class="purchase-info">
                                <div class="purchase-info__row">
                                    <span class="purchase-info__label"><?= icon('bag') ?>购买日期</span>
                                    <span class="purchase-info__value">
                                        <?php if ($purchaseDate !== ''): ?>
                                            <time datetime="<?= e($purchaseDate) ?>"><?= e($purchaseDate) ?></time>
                                        <?php else: ?>
                                            未填写
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="purchase-info__row">
                                    <span class="purchase-info__label"><?= icon('sparkle') ?>购买来源</span>
                                    <span class="purchase-info__value" title="<?= e($purchaseSource) ?>">
                                        <?= $purchaseSource !== '' ? e($purchaseSource) : '未填写' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="item-card__actions">
                                <button class="action-chip js-restore-item" type="button"
                                        data-id="<?= e((string) $itemId) ?>" data-name="<?= e($itemName) ?>">
                                    <?= icon('rotate') ?>移回心愿
                                </button>
                                <button class="icon-action icon-action--danger js-delete-item" type="button"
                                        data-id="<?= e((string) $itemId) ?>" data-name="<?= e($itemName) ?>"
                                        data-kind="purchased" aria-label="删除「<?= e($itemName) ?>」">
                                    <?= icon('trash') ?>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="app-footer">
    <span class="app-footer__heart"><?= icon('heart') ?></span>
    <p>把喜欢写下来，就已经离它更近了一点。</p>
</footer>

<button class="fab js-add-item" type="button" aria-label="添加心愿">
    <?= icon('plus') ?>
</button>

<?php if ($flash !== null): ?>
    <div id="flash-data" data-type="<?= e($flash['type']) ?>" data-message="<?= e($flash['message']) ?>" hidden></div>
<?php endif; ?>

<div class="toast" id="toast" role="status" aria-live="polite" hidden>
    <span class="toast__icon" id="toast-icon"><?= icon('check-circle') ?></span>
    <span id="toast-message"></span>
</div>

<!-- 添加 / 编辑心愿 -->
<div class="modal" id="item-modal" hidden>
    <div class="modal__backdrop" data-modal-close="item-modal"></div>
    <div class="modal__sheet" role="dialog" aria-modal="true" aria-labelledby="item-modal-title" tabindex="-1">
        <div class="modal__handle" aria-hidden="true"></div>
        <div class="modal__head">
            <div>
                <p class="modal__kicker" id="item-modal-kicker">NEW WISH</p>
                <h2 id="item-modal-title">添加心愿</h2>
            </div>
            <button class="modal__close" type="button" data-modal-close="item-modal" aria-label="关闭">
                <?= icon('x') ?>
            </button>
        </div>

        <form class="modal__form" id="item-form" enctype="multipart/form-data">
            <input type="hidden" name="action" id="item-action" value="create">
            <input type="hidden" name="id" id="item-id" value="">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

            <div class="form-error" id="item-form-error" role="alert" hidden>
                <?= icon('alert') ?><span></span>
            </div>

            <label class="field" for="item-name">
                <span class="field__label">心愿名称<span class="required-mark" aria-hidden="true">*</span></span>
                <input class="input" id="item-name" name="name" type="text" maxlength="255" required
                       autocomplete="off" placeholder="例如：一台胶片相机">
            </label>

            <div class="field-row field-row--equal">
                <label class="field" for="item-price">
                    <span class="field__label">价格（元）<span class="required-mark" aria-hidden="true">*</span></span>
                    <input class="input" id="item-price" name="price" type="number" min="0" max="99999999.99"
                           step="0.01" inputmode="decimal" required placeholder="0.00">
                </label>
                <label class="field" for="item-record-date">
                    <span class="field__label">记录日期<span class="required-mark" aria-hidden="true">*</span></span>
                    <input class="input" id="item-record-date" name="record_date" type="date" required
                           value="<?= e($today) ?>">
                </label>
            </div>

            <label class="field" for="item-remark">
                <span class="field__label">备注<span class="field__optional">可选</span></span>
                <textarea class="input" id="item-remark" name="remark" rows="3"
                          placeholder="为什么想要它？想在哪里使用？"></textarea>
            </label>

            <div class="field">
                <span class="field__label">图片<span class="required-mark" aria-hidden="true">*</span></span>

                <div class="upload-preview" id="item-image-preview" hidden>
                    <span class="upload-preview__thumb">
                        <img id="item-image-preview-img" alt="已选择的图片预览">
                    </span>
                    <span class="upload-preview__copy">
                        <strong id="item-image-preview-title">当前图片</strong>
                        <small id="item-image-preview-hint">选择新图片后会替换</small>
                    </span>
                </div>

                <label class="upload-zone" for="item-image-input">
                    <input class="file-input" id="item-image-input" name="image" type="file" required>
                    <span class="upload-zone__icon"><?= icon('camera') ?></span>
                    <span class="upload-zone__copy">
                        <strong id="item-file-title">点击选择图片</strong>
                        <small id="item-file-note">格式与大小不限</small>
                    </span>
                </label>
            </div>

            <div class="modal__actions">
                <button class="btn btn--ghost" type="button" data-modal-close="item-modal">取消</button>
                <button class="btn btn--primary" id="item-submit" type="submit">
                    <span class="btn__label">保存心愿</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 标记已购买 -->
<div class="modal" id="purchase-modal" hidden>
    <div class="modal__backdrop" data-modal-close="purchase-modal"></div>
    <div class="modal__sheet" role="dialog" aria-modal="true" aria-labelledby="purchase-modal-title" tabindex="-1">
        <div class="modal__handle" aria-hidden="true"></div>
        <div class="modal__head">
            <div>
                <p class="modal__kicker">A WISH COME TRUE</p>
                <h2 id="purchase-modal-title">标记为已购买</h2>
            </div>
            <button class="modal__close" type="button" data-modal-close="purchase-modal" aria-label="关闭">
                <?= icon('x') ?>
            </button>
        </div>

        <form class="modal__form" id="purchase-form">
            <input type="hidden" name="action" value="purchase">
            <input type="hidden" name="id" id="purchase-id" value="">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

            <div class="form-error" id="purchase-form-error" role="alert" hidden>
                <?= icon('alert') ?><span></span>
            </div>

            <div class="purchase-summary">
                <span class="purchase-summary__icon"><?= icon('bag') ?></span>
                <span>
                    <small>就要实现的心愿</small>
                    <strong id="purchase-item-name">心愿名称</strong>
                </span>
            </div>

            <label class="field" for="purchase-date">
                <span class="field__label">购买日期<span class="required-mark" aria-hidden="true">*</span></span>
                <input class="input" id="purchase-date" name="purchase_date" type="date" required
                       value="<?= e($today) ?>">
            </label>

            <label class="field" for="purchase-source">
                <span class="field__label">购买来源<span class="field__optional">可选</span></span>
                <input class="input" id="purchase-source" name="purchase_source" type="text" maxlength="255"
                       autocomplete="off" placeholder="例如：淘宝、线下门店、朋友送的">
            </label>

            <p class="form-tip"><?= icon('info') ?>标记后会从心愿清单移到「已购买」，原记录日期会保留。</p>

            <div class="modal__actions">
                <button class="btn btn--ghost" type="button" data-modal-close="purchase-modal">取消</button>
                <button class="btn btn--primary" id="purchase-submit" type="submit">
                    <span class="btn__label"><?= icon('check') ?>确认已购买</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 二次确认 -->
<div class="modal modal--confirm" id="confirm-modal" hidden>
    <div class="modal__backdrop" data-confirm-cancel></div>
    <div class="modal__sheet modal__sheet--confirm" role="alertdialog" aria-modal="true"
         aria-labelledby="confirm-title" aria-describedby="confirm-message" tabindex="-1">
        <span class="confirm-icon" id="confirm-icon"><?= icon('trash') ?></span>
        <h2 id="confirm-title">确认删除？</h2>
        <p id="confirm-message">删除后无法恢复。</p>
        <div class="modal__actions">
            <button class="btn btn--ghost" id="confirm-cancel" type="button">取消</button>
            <button class="btn btn--danger" id="confirm-ok" type="button">删除</button>
        </div>
    </div>
</div>

<!-- 图片大图 -->
<div class="image-viewer" id="image-viewer" role="dialog" aria-modal="true" aria-label="查看大图" hidden>
    <button class="image-viewer__close" id="image-viewer-close" type="button" aria-label="关闭大图">
        <?= icon('x') ?>
    </button>
    <img id="image-viewer-img" alt="心愿图片大图">
</div>

<noscript>
    <div class="noscript-note">添加、编辑和删除心愿需要启用 JavaScript，请在浏览器设置中开启后刷新页面。</div>
</noscript>
</body>
</html>
