-- Chạy sau khi đã nhập database.sql của bài 8. Chỉ chạy một lần.
USE vue_products;

ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL DEFAULT NULL;

-- Bổ sung sản phẩm mẫu theo tên, giữ nguyên các sản phẩm đã có.
INSERT INTO products (name, price, stock)
SELECT sample.name, sample.price, sample.stock
FROM (
  SELECT 'Bút bi' AS name, 5000 AS price, 20 AS stock
  UNION ALL SELECT 'Vở ô ly', 12000, 15
  UNION ALL SELECT 'Thước kẻ', 8000, 0
  UNION ALL SELECT 'Bút chì', 6000, 34
  UNION ALL SELECT 'Gôm tẩy', 4000, 28
  UNION ALL SELECT 'Bút dạ quang', 14000, 16
  UNION ALL SELECT 'Hộp bút', 49000, 9
  UNION ALL SELECT 'Giấy ghi chú', 18000, 24
  UNION ALL SELECT 'Kéo thủ công', 22000, 10
  UNION ALL SELECT 'Băng keo giấy', 12000, 13
  UNION ALL SELECT 'Sổ tay A5', 38000, 18
  UNION ALL SELECT 'Kẹp giấy', 9500, 21
) AS sample
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = sample.name);
