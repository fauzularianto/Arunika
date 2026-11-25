<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$userDashboardSection = 'wishlist';
$userId = (int)$_SESSION['user_id'];
$items = [];
$stmt = $conn->prepare(
    'SELECT w.furniture_id, w.created_at, f.nama_furniture, f.gambar_furniture, f.harga, k.nama_kategori
     FROM wishlist w
     JOIN furniture f ON f.furniture_id = w.furniture_id
     LEFT JOIN kategori k ON k.kategori_id = f.kategori_id
     WHERE w.user_id = ? AND f.is_active = 1
     ORDER BY w.created_at DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

ob_start();
?>
<section>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><p class="text-uppercase small fw-semibold text-secondary mb-1">Profil Saya</p><h1 class="h2 mb-0">Wishlist</h1></div>
    <a class="btn btn-outline-secondary" href="/Arunika/view/user/product/furniture.php">Jelajahi Furniture</a>
  </div>
  <?php if (!empty($_SESSION['message'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['message_type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
  <?php endif; ?>
  <?php if (empty($items)): ?>
    <div class="card border-0 shadow-sm rounded-4 text-center p-5">
      <i class="fa-regular fa-heart fs-1 text-secondary mb-3" aria-hidden="true"></i>
      <h2 class="h5">Wishlist Anda masih kosong</h2>
      <p class="text-muted">Simpan furniture yang Anda sukai agar mudah ditemukan kembali.</p>
      <a class="btn btn-success align-self-center" href="/Arunika/view/user/product/furniture.php">Lihat Furniture</a>
    </div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($items as $item): ?>
        <div class="col-sm-6 col-xl-4">
          <article class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
            <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>" class="text-decoration-none">
              <img src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="w-100" style="height:190px;object-fit:cover;">
            </a>
            <div class="card-body d-flex flex-column">
              <div class="small text-muted"><?= htmlspecialchars($item['nama_kategori'] ?? 'Furniture', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
              <h2 class="h6 mt-1"><?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
              <div class="fw-semibold text-success mb-3">Rp<?= number_format((float)$item['harga'], 0, ',', '.') ?></div>
              <div class="d-flex gap-2 mt-auto">
                <a class="btn btn-success flex-grow-1" href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>">Lihat Produk</a>
                <form method="post" action="/Arunika/controller/wishlist_toggle.php">
                  <input type="hidden" name="furniture_id" value="<?= (int)$item['furniture_id'] ?>">
                  <input type="hidden" name="action" value="remove">
                  <button type="submit" class="btn btn-outline-danger" aria-label="Hapus <?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> dari wishlist"><i class="fa fa-trash" aria-hidden="true"></i></button>
                </form>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php';
?>
