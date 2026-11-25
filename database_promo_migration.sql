-- Jalankan sekali pada database Arunika yang sudah ada.

ALTER TABLE furniture
ADD COLUMN harga_asli DECIMAL(10,2) NULL AFTER harga;

DROP TRIGGER IF EXISTS diskon_after_insert;
DROP TRIGGER IF EXISTS diskon_after_update;
DROP TRIGGER IF EXISTS diskon_after_delete;
DROP EVENT IF EXISTS sinkronkan_harga_diskon_event;
DROP PROCEDURE IF EXISTS sinkronkan_harga_diskon;

DELIMITER //

CREATE PROCEDURE sinkronkan_harga_diskon()
BEGIN
    UPDATE furniture f
    LEFT JOIN (
        SELECT furniture_id
        FROM diskon
        WHERE is_active = 1
          AND tanggal_mulai IS NOT NULL
          AND tanggal_selesai IS NOT NULL
          AND NOW() BETWEEN tanggal_mulai AND tanggal_selesai
        GROUP BY furniture_id
    ) d ON d.furniture_id = f.furniture_id
    SET f.harga = f.harga_asli,
        f.harga_asli = NULL
    WHERE d.furniture_id IS NULL
      AND f.harga_asli IS NOT NULL;

    UPDATE furniture f
    JOIN (
        SELECT d1.*
        FROM diskon d1
        JOIN (
            SELECT furniture_id, MAX(diskon_id) AS diskon_id
            FROM diskon
            WHERE is_active = 1
              AND tanggal_mulai IS NOT NULL
              AND tanggal_selesai IS NOT NULL
              AND NOW() BETWEEN tanggal_mulai AND tanggal_selesai
            GROUP BY furniture_id
        ) d2 ON d2.diskon_id = d1.diskon_id
    ) d ON d.furniture_id = f.furniture_id
    SET f.harga_asli = COALESCE(f.harga_asli, f.harga),
        f.harga = CASE d.tipe
            WHEN 'persen' THEN GREATEST(COALESCE(f.harga_asli, f.harga) * (1 - d.nilai / 100), 0)
            ELSE GREATEST(COALESCE(f.harga_asli, f.harga) - d.nilai, 0)
        END;
END//

CREATE TRIGGER diskon_after_insert
AFTER INSERT ON diskon
FOR EACH ROW
BEGIN
    CALL sinkronkan_harga_diskon();
END//

CREATE TRIGGER diskon_after_update
AFTER UPDATE ON diskon
FOR EACH ROW
BEGIN
    CALL sinkronkan_harga_diskon();
END//

CREATE TRIGGER diskon_after_delete
AFTER DELETE ON diskon
FOR EACH ROW
BEGIN
    CALL sinkronkan_harga_diskon();
END//

DELIMITER ;

SET GLOBAL event_scheduler = ON;

CREATE EVENT IF NOT EXISTS sinkronkan_harga_diskon_event
ON SCHEDULE EVERY 1 MINUTE
DO CALL sinkronkan_harga_diskon();

CALL sinkronkan_harga_diskon();
