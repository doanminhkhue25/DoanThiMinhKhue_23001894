<?php
declare(strict_types=1);

// Lỗi kỹ thuật được ghi vào nhật ký, phản hồi API luôn là JSON.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function connectDatabase(): PDO
{
    // Giá trị mặc định tương ứng với MySQL của XAMPP.
    $host = getenv('PRODUCTS_DB_HOST') ?: '127.0.0.1';
    $port = getenv('PRODUCTS_DB_PORT') ?: '3306';
    $database = getenv('PRODUCTS_DB_NAME') ?: 'vue_products';
    $username = getenv('PRODUCTS_DB_USER') ?: 'root';
    $password = getenv('PRODUCTS_DB_PASSWORD');
    return new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $username,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function requireProductId($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);
    if ($id === false) {
        respond(400, ['success' => false, 'message' => 'id phải là số nguyên dương.']);
    }
    return $id;
}

function lockProduct(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT image FROM products WHERE id = :id FOR UPDATE');
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();
    if ($product === false) {
        $pdo->rollBack();
        respond(404, ['success' => false, 'message' => 'Sản phẩm không tồn tại.']);
    }
    return $product;
}

function removeUploadedImage(?string $image): void
{
    if ($image === null || !preg_match('~\Auploads/[a-f0-9]{32}\.(jpg|png)\z~', $image)) {
        return;
    }
    $path = dirname(__DIR__) . '/' . $image;
    if (is_file($path) && !@unlink($path)) {
        error_log('Không xóa được ảnh: ' . $path);
    }
}
