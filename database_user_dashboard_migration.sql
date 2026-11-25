-- Jalankan satu kali pada database Arunika yang sudah ada.
CREATE TABLE IF NOT EXISTS wishlist (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    furniture_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_furniture_wishlist (user_id, furniture_id),
    CONSTRAINT fk_wishlist_user
        FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_furniture
        FOREIGN KEY (furniture_id) REFERENCES furniture(furniture_id) ON DELETE CASCADE
) ENGINE=InnoDB;
