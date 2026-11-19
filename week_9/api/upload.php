<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
];

function receiveImage(): array
{
    $file = $_FILES['image'] ?? null;
    $error = $file['error'] ?? null;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        respond(413, ['success' => false, 'message' => 'Ảnh phải có dung lượng tối đa 2 MB.']);
    }
    if ($error !== UPLOAD_ERR_OK) {
        if ($file === null && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > MAX_IMAGE_BYTES) {
            respond(413, ['success' => false, 'message' => 'Ảnh phải có dung lượng tối đa 2 MB.']);
        }
        respond(400, ['success' => false, 'message' => 'Không nhận được ảnh hợp lệ. Hãy chọn một tệp và thử lại.']);
    }

    $tempPath = $file['tmp_name'];
    $size = filesize($tempPath);
    if ($size > MAX_IMAGE_BYTES) {
        respond(413, ['success' => false, 'message' => 'Ảnh phải có dung lượng tối đa 2 MB.']);
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tempPath);
    $dimensions = @getimagesize($tempPath);
    if (!isset(IMAGE_TYPES[$extension])
        || $mime !== IMAGE_TYPES[$extension]
        || $dimensions === false
        || $dimensions['mime'] !== $mime
    ) {
        respond(422, ['success' => false, 'message' => 'Chỉ chấp nhận ảnh JPG, JPEG hoặc PNG hợp lệ.']);
    }

    return [$tempPath, $mime === 'image/png' ? 'png' : 'jpg'];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}

$newImage = null;
try {
    [$tempPath, $extension] = receiveImage();
    $id = requireProductId($_POST['id'] ?? null);
    $pdo = connectDatabase();
    $pdo->beginTransaction();
    $product = lockProduct($pdo, $id);

    $directory = dirname(__DIR__) . '/uploads';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không tạo được thư mục uploads.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($tempPath, $directory . '/' . $name)) {
        throw new RuntimeException('Không ghi được tệp ảnh vào thư mục uploads.');
    }
    $newImage = 'uploads/' . $name;

    $stmt = $pdo->prepare('UPDATE products SET image = :image WHERE id = :id');
    $stmt->execute(['image' => $newImage, 'id' => $id]);
    $pdo->commit();

    // Chỉ xóa ảnh cũ sau khi đường dẫn mới đã được lưu.
    removeUploadedImage($product['image']);
    respond(200, ['success' => true, 'message' => 'Đã tải ảnh lên.', 'image' => $newImage]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
        removeUploadedImage($newImage);
    }
    error_log((string) $e);
    respond(500, ['success' => false, 'message' => 'Chưa tải được ảnh. Hãy thử lại.']);
}
