-- Jalankan satu kali pada database yang sudah ada sebelum memakai alur order baru.
ALTER TABLE orders
ADD COLUMN status_pembayaran VARCHAR(30) NOT NULL DEFAULT 'pending' AFTER status_order;

UPDATE orders
SET status_pembayaran = CASE LOWER(status_order)
        WHEN 'settlement' THEN 'settlement'
        WHEN 'capture' THEN 'capture'
        WHEN 'challenge' THEN 'challenge'
        WHEN 'deny' THEN 'deny'
        WHEN 'expire' THEN 'expire'
        WHEN 'cancel' THEN 'cancel'
        ELSE 'pending'
    END,
    status_order = CASE
        WHEN LOWER(status_order) IN ('settlement', 'capture', 'challenge') THEN 'pending'
        WHEN LOWER(status_order) IN ('deny', 'expire', 'cancel') THEN 'cancelled'
        WHEN LOWER(status_order) IN ('confirmed', 'sedang diproses') THEN 'processing'
        WHEN LOWER(status_order) = 'sedang dikirim' THEN 'shipped'
        ELSE status_order
    END
WHERE LOWER(status_order) IN (
    'settlement',
    'capture',
    'challenge',
    'deny',
    'expire',
    'cancel',
    'confirmed',
    'sedang diproses',
    'sedang dikirim'
);
