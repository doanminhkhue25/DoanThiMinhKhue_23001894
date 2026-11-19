-- dùng khi chưa có bảng `vue_products.products` từ bài 8
CREATE DATABASE IF NOT EXISTS vue_products
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vue_products;

CREATE TABLE products (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price INT NOT NULL,
  stock INT NOT NULL,
  image VARCHAR(255) NULL DEFAULT NULL,
  CONSTRAINT chk_price CHECK (price > 0),
  CONSTRAINT chk_stock CHECK (stock >= 0),
  CONSTRAINT chk_name CHECK (CHAR_LENGTH(TRIM(name)) BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (name, price, stock) VALUES
('Bút bi', 5000, 20),
('Vở ô ly', 12000, 15),
('Thước kẻ', 8000, 0),
('Bút chì', 6000, 34),
('Gôm tẩy', 4000, 28),
('Bút dạ quang', 14000, 16),
('Hộp bút', 49000, 9),
('Giấy ghi chú', 18000, 24),
('Kéo thủ công', 22000, 10),
('Băng keo giấy', 12000, 13),
('Sổ tay A5', 38000, 18),
('Kẹp giấy', 9500, 21);
