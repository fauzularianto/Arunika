ALTER TABLE orders
    ADD COLUMN payment_simulated TINYINT(1) NOT NULL DEFAULT 0 AFTER status_pembayaran;
