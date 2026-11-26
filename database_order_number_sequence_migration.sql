-- Expand order numbers and install an atomic daily sequence.
ALTER TABLE orders
    MODIFY nomor_order VARCHAR(50) NOT NULL;

CREATE TABLE IF NOT EXISTS order_number_sequence (
    order_date DATE NOT NULL PRIMARY KEY,
    last_sequence INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

INSERT INTO order_number_sequence (order_date, last_sequence)
SELECT
    STR_TO_DATE(SUBSTRING(nomor_order, 5, 8), '%Y%m%d'),
    MAX(CAST(SUBSTRING_INDEX(nomor_order, '-', -1) AS UNSIGNED))
FROM orders
WHERE nomor_order REGEXP '^ORD-[0-9]{8}-[0-9]{4}$'
GROUP BY STR_TO_DATE(SUBSTRING(nomor_order, 5, 8), '%Y%m%d')
ON DUPLICATE KEY UPDATE last_sequence = GREATEST(last_sequence, VALUES(last_sequence));

DROP TRIGGER IF EXISTS generate_nomor_order;

DELIMITER //
CREATE TRIGGER generate_nomor_order
BEFORE INSERT ON orders
FOR EACH ROW
BEGIN
    DECLARE v_order_date DATE;
    DECLARE v_sequence INT UNSIGNED;

    SET v_order_date = CURRENT_DATE();
    INSERT INTO order_number_sequence (order_date, last_sequence)
    VALUES (v_order_date, 1)
    ON DUPLICATE KEY UPDATE last_sequence = last_sequence + 1;

    SELECT last_sequence INTO v_sequence
    FROM order_number_sequence
    WHERE order_date = v_order_date;

    SET NEW.nomor_order = CONCAT(
        'ORD-',
        DATE_FORMAT(v_order_date, '%Y%m%d'),
        '-',
        LPAD(v_sequence, 4, '0')
    );
END//
DELIMITER ;
