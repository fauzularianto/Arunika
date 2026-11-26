<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
$user_id = $_SESSION['user_id'];
$q = $conn->query("SELECT k.*, f.nama_furniture, f.gambar_furniture, f.harga, f.stok FROM keranjang k JOIN furniture f ON k.furniture_id = f.furniture_id WHERE k.user_id = $user_id");
$cart = [];
while ($row = $q->fetch_assoc()) {
    $cart[] = $row;
}
?>
<?php if (empty($cart)): ?>
  <div class="alert alert-info">Keranjang kosong.</div>
<?php else: ?>
  <?php foreach ($cart as $item): ?>
    <div class="cart-item d-flex align-items-center border-bottom py-3" data-id="<?= $item['keranjang_id'] ?>">
      <input type="checkbox" class="form-check-input cart-check me-3" name="keranjang_ids[]" value="<?= (int)$item['keranjang_id'] ?>" form="checkout-form">
      <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>" class="cart-furniture-link d-flex align-items-center flex-grow-1" style="text-decoration:none;color:inherit;min-width:0;">
        <img src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?? 'noimage.jpg') ?>" alt="<?= htmlspecialchars($item['nama_furniture']) ?>" style="width:96px; height:96px; object-fit:cover; border-radius:10px; margin-right:18px;">
        <div class="flex-grow-1">
          <div class="fw-bold mb-1 fs-6"><?= htmlspecialchars($item['nama_furniture']) ?></div>
          <div class="text-muted mb-1" style="font-size:0.9rem;">Stok: <?= (int)$item['stok'] ?></div>
        </div>
      </a>
      <div class="cart-item-actions d-grid ms-3">
        <div class="cart-action-row">
          <div class="cart-price-stack">
            <div class="fw-bold item-price" data-price="<?= $item['harga'] ?>">Rp<?= number_format($item['harga'],0,',','.') ?></div>
            <?php if ($item['harga_satuan'] > $item['harga']): ?>
              <div class="text-decoration-line-through text-muted small">Rp<?= number_format($item['harga_satuan'],0,',','.') ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="cart-action-row qty-row">
          <form class="qty-controls d-none d-flex align-items-center gap-2">
            <input type="hidden" name="keranjang_id" value="<?= $item['keranjang_id'] ?>">
            <button type="button" name="action" value="minus" data-action="minus" class="btn btn-outline-secondary btn-sm qty-minus">-</button>
            <input type="text" name="jumlah" class="form-control form-control-sm text-center item-qty" value="<?= $item['jumlah'] ?>" style="width:48px;" readonly>
            <button type="button" name="action" value="plus" data-action="plus" class="btn btn-outline-secondary btn-sm qty-plus">+</button>
          </form>
        </div>
        <button type="button" class="btn btn-delete" data-id="<?= $item['keranjang_id'] ?>" title="Hapus" aria-label="Hapus barang"><i class="fa fa-trash"></i></button>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?> 