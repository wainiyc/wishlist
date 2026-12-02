<?php
/**
 * 心愿清单写操作接口
 *
 * 所有操作使用 POST + CSRF Token，返回 JSON。页面提交成功后由前端刷新，
 * 刷新时使用 Session Flash 展示提示。
 */

require_once __DIR__ . '/includes/bootstrap.php';

class ApiNotFoundException extends RuntimeException
{
}

if (!is_configured()) {
    json_error('站点尚未完成初始化。', 409, ['code' => 'not_installed']);
}

if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
    header('Allow: POST');
    json_error('请求方式不正确。', 405, ['code' => 'method_not_allowed']);
}

if (empty($_POST) && empty($_FILES)
    && isset($_SERVER['CONTENT_LENGTH'])
    && (int) $_SERVER['CONTENT_LENGTH'] > 0
) {
    json_error('提交内容超过了服务器允许的大小，请调整 PHP 或 Nginx 的上传限制。', 413, [
        'code' => 'payload_too_large',
    ]);
}

verify_csrf_or_fail();

$action = isset($_POST['action']) ? (string) $_POST['action'] : '';

try {
    $pdo = db();

    if ($action === 'create') {
        handle_create($pdo);
    }

    if ($action === 'update') {
        handle_update($pdo);
    }

    if ($action === 'delete') {
        handle_delete($pdo);
    }

    if ($action === 'purchase') {
        handle_purchase($pdo);
    }

    if ($action === 'restore') {
        handle_restore($pdo);
    }

    json_error('未知操作。', 400, ['code' => 'unknown_action']);
} catch (ApiNotFoundException $exception) {
    json_error($exception->getMessage(), 404, ['code' => 'not_found']);
} catch (InvalidArgumentException $exception) {
    json_error($exception->getMessage(), 422, ['code' => 'invalid_input']);
} catch (PDOException $exception) {
    log_exception($exception, 'api database');
    json_error('数据库操作失败，请稍后重试。', 500, ['code' => 'database_error']);
} catch (Throwable $exception) {
    log_exception($exception, 'api');
    json_error($exception->getMessage() !== '' ? $exception->getMessage() : '操作失败，请稍后重试。', 500, [
        'code' => 'server_error',
    ]);
}

function handle_create(PDO $pdo): void
{
    $name = read_required_name();
    $price = read_price();
    $recordDate = read_date('record_date', '记录日期', true);
    $remark = read_optional_remark();
    $relativeImage = store_uploaded_file(isset($_FILES['image']) && is_array($_FILES['image']) ? $_FILES['image'] : []);

    try {
        $statement = $pdo->prepare(
            'INSERT INTO `wish_items` (`name`, `image_path`, `price`, `record_date`, `remark`, `status`)
             VALUES (?, ?, ?, ?, ?, 0)'
        );
        $statement->execute([$name, $relativeImage, $price, $recordDate, $remark]);
    } catch (Throwable $exception) {
        delete_upload_file($relativeImage);
        throw $exception;
    }

    set_flash('success', '心愿已加入清单。');

    json_response([
        'ok' => true,
        'message' => '心愿已加入清单。',
        'id' => (int) $pdo->lastInsertId(),
    ]);
}

function handle_update(PDO $pdo): void
{
    $id = read_item_id();
    $item = find_item($pdo, $id);

    if ((int) $item['status'] !== 0) {
        throw new InvalidArgumentException('已购买的心愿不能在这里编辑，请先移回心愿清单。');
    }

    $name = read_required_name();
    $price = read_price();
    $recordDate = read_date('record_date', '记录日期', true);
    $remark = read_optional_remark();
    $oldImage = isset($item['image_path']) ? (string) $item['image_path'] : null;
    $newImage = null;

    if (has_uploaded_file(isset($_FILES['image']) ? $_FILES['image'] : null)) {
        $newImage = store_uploaded_file($_FILES['image']);
    }

    $imageToSave = $newImage !== null ? $newImage : $oldImage;
    if ($imageToSave === null || $imageToSave === '') {
        if ($newImage !== null) {
            delete_upload_file($newImage);
        }
        throw new InvalidArgumentException('请选择一张图片。');
    }

    try {
        $statement = $pdo->prepare(
            'UPDATE `wish_items`
             SET `name` = ?, `image_path` = ?, `price` = ?, `record_date` = ?, `remark` = ?
             WHERE `id` = ? AND `status` = 0'
        );
        $statement->execute([$name, $imageToSave, $price, $recordDate, $remark, $id]);
    } catch (Throwable $exception) {
        if ($newImage !== null) {
            delete_upload_file($newImage);
        }
        throw $exception;
    }

    if ($newImage !== null && $oldImage !== null && $oldImage !== $newImage) {
        delete_upload_file($oldImage);
    }

    set_flash('success', '心愿信息已更新。');

    json_response([
        'ok' => true,
        'message' => '心愿信息已更新。',
        'id' => $id,
    ]);
}

function handle_delete(PDO $pdo): void
{
    $id = read_item_id();
    $item = find_item($pdo, $id);

    $statement = $pdo->prepare('DELETE FROM `wish_items` WHERE `id` = ?');
    $statement->execute([$id]);

    if (isset($item['image_path'])) {
        delete_upload_file($item['image_path']);
    }

    $wasPurchased = (int) $item['status'] === 1;
    $message = $wasPurchased ? '已购买记录已删除。' : '心愿已删除。';
    set_flash('success', $message);

    json_response([
        'ok' => true,
        'message' => $message,
        'id' => $id,
    ]);
}

function handle_purchase(PDO $pdo): void
{
    $id = read_item_id();
    $item = find_item($pdo, $id);

    if ((int) $item['status'] !== 0) {
        json_error('这条心愿已经在已购买列表中。', 409, ['code' => 'already_purchased']);
    }

    $purchaseDate = read_date('purchase_date', '购买日期', true);
    $purchaseSource = read_optional_purchase_source();

    $statement = $pdo->prepare(
        'UPDATE `wish_items`
         SET `status` = 1, `purchase_date` = ?, `purchase_source` = ?
         WHERE `id` = ? AND `status` = 0'
    );
    $statement->execute([$purchaseDate, $purchaseSource, $id]);

    set_flash('success', '已标记为已购买，移入已购买列表。');

    json_response([
        'ok' => true,
        'message' => '已标记为已购买。',
        'id' => $id,
    ]);
}

function handle_restore(PDO $pdo): void
{
    $id = read_item_id();
    $item = find_item($pdo, $id);

    if ((int) $item['status'] !== 1) {
        json_error('这条心愿已经在心愿清单中。', 409, ['code' => 'not_purchased']);
    }

    $statement = $pdo->prepare(
        'UPDATE `wish_items`
         SET `status` = 0, `purchase_date` = NULL, `purchase_source` = NULL
         WHERE `id` = ? AND `status` = 1'
    );
    $statement->execute([$id]);

    set_flash('success', '已移回心愿清单，原记录日期保持不变。');

    json_response([
        'ok' => true,
        'message' => '已移回心愿清单。',
        'id' => $id,
    ]);
}

/**
 * @return array<string, mixed>
 */
function find_item(PDO $pdo, int $id): array
{
    $statement = $pdo->prepare('SELECT * FROM `wish_items` WHERE `id` = ? LIMIT 1');
    $statement->execute([$id]);
    $item = $statement->fetch();

    if (!is_array($item)) {
        throw new ApiNotFoundException('这条记录不存在，可能已被删除。');
    }

    return $item;
}

function read_item_id(): int
{
    $raw = isset($_POST['id']) ? $_POST['id'] : '';
    if (!is_string($raw) || !preg_match('/^[1-9]\d*$/', $raw)) {
        throw new InvalidArgumentException('记录 ID 不正确。');
    }

    return (int) $raw;
}

function read_required_name(): string
{
    $name = trim((string) ($_POST['name'] ?? ''));

    if ($name === '') {
        throw new InvalidArgumentException('请填写心愿名称。');
    }
    if (text_length($name) > 255) {
        throw new InvalidArgumentException('心愿名称不能超过 255 个字符。');
    }

    return $name;
}

/**
 * @return string 已格式化为两位小数的金额字符串
 */
function read_price(): string
{
    $raw = trim((string) ($_POST['price'] ?? ''));

    if ($raw === '') {
        throw new InvalidArgumentException('请填写价格。');
    }
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $raw)) {
        throw new InvalidArgumentException('价格应为不超过两位小数的非负数字，最大 99999999.99 元。');
    }

    $normalized = number_format((float) $raw, 2, '.', '');
    if ((float) $normalized > 99999999.99) {
        throw new InvalidArgumentException('价格不能超过 99999999.99 元。');
    }

    return $normalized;
}

function read_date(string $key, string $label, bool $defaultToday): string
{
    $raw = trim((string) ($_POST[$key] ?? ''));

    if ($raw === '') {
        if ($defaultToday) {
            return today();
        }
        throw new InvalidArgumentException('请选择' . $label . '。');
    }

    if (!valid_date_string($raw)) {
        throw new InvalidArgumentException($label . '格式不正确，应为 YYYY-MM-DD。');
    }

    return $raw;
}

function read_optional_remark(): ?string
{
    $remark = trim((string) ($_POST['remark'] ?? ''));

    if ($remark === '') {
        return null;
    }
    if (strlen($remark) > 65000) {
        throw new InvalidArgumentException('备注内容过长，请适当精简。');
    }

    return $remark;
}

function read_optional_purchase_source(): ?string
{
    $source = trim((string) ($_POST['purchase_source'] ?? ''));

    if ($source === '') {
        return null;
    }
    if (text_length($source) > 255) {
        throw new InvalidArgumentException('购买来源不能超过 255 个字符。');
    }

    return $source;
}
