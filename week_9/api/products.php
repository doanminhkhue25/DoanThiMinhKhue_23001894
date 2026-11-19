<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const PAGE_SIZE = 5;

function readPage(): int
{
    $page = $_GET['page'] ?? '1';
    $limit = $_GET['limit'] ?? '5';
    if (!is_string($page) || !ctype_digit($page) || (int) $page < 1) {
        respond(400, ['success' => false, 'message' => 'page phải là số nguyên dương.']);
    }
    if (!is_string($limit) || !ctype_digit($limit) || (int) $limit !== PAGE_SIZE) {
        respond(400, ['success' => false, 'message' => 'limit phải bằng 5.']);
    }
    return (int) $page;
}

function listProducts(PDO $pdo, int $requestedPage): array
{
    // Đếm và truy vấn danh sách trên cùng một ảnh chụp dữ liệu.
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    $total = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $totalPages = max(1, (int) ceil($total / PAGE_SIZE));
    $page = min($requestedPage, $totalPages);
    $offset = ($page - 1) * PAGE_SIZE;

    $stmt = $pdo->prepare(
        'SELECT id, name, price, stock, image FROM products ORDER BY id DESC LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', PAGE_SIZE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $pdo->commit();

    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['price'] = (int) $row['price'];
        $row['stock'] = (int) $row['stock'];
    }
    unset($row);

    return [
        'success' => true,
        'data' => $rows,
        'pagination' => [
            'page' => $page,
            'limit' => PAGE_SIZE,
            'total' => $total,
            'total_pages' => $totalPages,
        ],
    ];
}

function readProduct(): array
{
    try {
        $body = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        respond(400, ['success' => false, 'message' => 'JSON không hợp lệ.']);
    }
    if (!is_object($body)) {
        respond(400, ['success' => false, 'message' => 'Dữ liệu phải là một đối tượng JSON.']);
    }

    if (!isset($body->name) || !is_string($body->name)) {
        respond(422, ['success' => false, 'message' => 'Tên sản phẩm phải là chuỗi.']);
    }
    // Bỏ cả khoảng trắng Unicode ở hai đầu; đếm ký tự tiếng Việt, không đếm byte.
    $name = preg_replace('/^\s+|\s+$/u', '', $body->name);
    $length = preg_match_all('/./us', $name);
    if ($length < 1 || $length > 100) {
        respond(422, ['success' => false, 'message' => 'Tên sản phẩm phải có từ 1 đến 100 ký tự.']);
    }
    // Giới hạn trên tương ứng với cột INT có dấu của MySQL.
    if (!isset($body->price) || !is_int($body->price) || $body->price <= 0 || $body->price > 2147483647) {
        respond(422, ['success' => false, 'message' => 'Đơn giá phải là số nguyên từ 1 đến 2147483647.']);
    }
    if (!isset($body->stock) || !is_int($body->stock) || $body->stock < 0 || $body->stock > 2147483647) {
        respond(422, ['success' => false, 'message' => 'Tồn kho phải là số nguyên từ 0 đến 2147483647.']);
    }
    return ['name' => $name, 'price' => $body->price, 'stock' => $body->stock];
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
        header('Allow: GET, POST, PUT, DELETE');
        respond(405, ['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
    }

    $id = ($method === 'PUT' || $method === 'DELETE') ? requireProductId($_GET['id'] ?? null) : null;
    // Kiểm tra dữ liệu trước khi kết nối và ghi vào cơ sở dữ liệu.
    $product = ($method === 'POST' || $method === 'PUT') ? readProduct() : null;
    $page = $method === 'GET' ? readPage() : null;
    $pdo = connectDatabase();

    if ($method === 'GET') {
        respond(200, listProducts($pdo, $page));
    }

    if ($method === 'POST') {
        $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (:name, :price, :stock)');
        $stmt->execute($product);
        respond(201, ['success' => true, 'message' => 'Đã thêm sản phẩm.', 'id' => (int) $pdo->lastInsertId()]);
    }

    // Khóa dòng đến khi cập nhật/xóa xong, tránh dòng biến mất giữa hai truy vấn.
    $pdo->beginTransaction();
    $lockedProduct = lockProduct($pdo, $id);

    if ($method === 'PUT') {
        $stmt = $pdo->prepare('UPDATE products SET name = :name, price = :price, stock = :stock WHERE id = :id');
        $stmt->execute($product + ['id' => $id]);
        $message = 'Đã cập nhật sản phẩm.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $message = 'Đã xóa sản phẩm.';
    }
    $pdo->commit();
    if ($method === 'DELETE') {
        removeUploadedImage($lockedProduct['image']);
    }
    respond(200, ['success' => true, 'message' => $message]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log((string) $e);
    respond(500, ['success' => false, 'message' => 'Lỗi máy chủ. Hãy kiểm tra MySQL và cấu hình kết nối.']);
}
