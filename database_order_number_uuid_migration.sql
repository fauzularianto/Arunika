ALTER TABLE orders
    MODIFY nomor_order VARCHAR(50) NOT NULL;

DROP TRIGGER IF EXISTS generate_nomor_order;

CREATE TRIGGER generate_nomor_order
BEFORE INSERT ON orders
FOR EACH ROW
SET NEW.nomor_order = CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', REPLACE(UUID(), '-', ''));
