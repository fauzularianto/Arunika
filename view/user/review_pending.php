<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$userDashboardSection = 'pending-reviews';
$userId = (int)$_SESSION['user_id'];
$pendingReviews = [];
$stmt = $conn->prepare(
    "SELECT o.order_id, o.nomor_order, o.tanggal_diterima,
            d.furniture_id, d.jumlah, f.nama_furniture, f.gambar_furniture
     FROM orders o
     JOIN detail_order d ON d.order_id = o.order_id
     JOIN furniture f ON f.furniture_id = d.furniture_id
     LEFT JOIN review r
       ON r.user_id = o.user_id
      AND r.order_id = o.order_id
      AND r.furniture_id = d.furniture_id
     WHERE o.user_id = ?
       AND LOWER(o.status_order) = 'delivered'
       AND r.review_id IS NULL
     ORDER BY o.tanggal_diterima DESC, o.order_id DESC"
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pendingReviews[] = $row;
}
$stmt->close();

ob_start();
?>
<section>
  <div class="mb-4">
    <p class="text-uppercase small fw-semibold text-secondary mb-1">Ulasan</p>
    <h1 class="h2 mb-1">Menunggu Diulas</h1>
    <p class="text-muted mb-0">Bagikan pengalaman Anda untuk furniture dari pesanan yang telah selesai.</p>
  </div>
  <?php if (!empty($_SESSION['message'])): ?>
    <div class="alert alert-<?= htmlspecialchars($_SESSION['message_type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
  <?php endif; ?>
  <?php if (empty($pendingReviews)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
      <i class="fa-regular fa-comment-dots fs-1 text-secondary mb-3" aria-hidden="true"></i>
      <h2 class="h5">Tidak ada ulasan yang menunggu</h2>
      <p class="text-muted mb-0">Produk dari pesanan berstatus selesai akan muncul di sini.</p>
    </div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($pendingReviews as $item): ?>
        <article class="card border-0 shadow-sm rounded-4">
          <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
              <img src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="rounded" style="width:76px;height:76px;object-fit:cover;">
              <div>
                <h2 class="h5 mb-1"><a class="text-decoration-none link-dark" href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>"><?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></h2>
                <div class="small text-muted">Pesanan <?= htmlspecialchars($item['nomor_order'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · <?= (int)$item['jumlah'] ?> unit</div>
              </div>
            </div>
            <form method="post" action="/Arunika/controller/review_submit.php">
              <input type="hidden" name="order_id" value="<?= (int)$item['order_id'] ?>">
              <input type="hidden" name="furniture_id" value="<?= (int)$item['furniture_id'] ?>">
              <div class="row g-3">
                <div class="col-md-3">
                  <label for="rating-<?= (int)$item['order_id'] ?>-<?= (int)$item['furniture_id'] ?>" class="form-label">Rating</label>
                  <select class="form-select" id="rating-<?= (int)$item['order_id'] ?>-<?= (int)$item['furniture_id'] ?>" name="rating" required>
                    <option value="5">5 - Sangat puas</option>
                    <option value="4">4 - Puas</option>
                    <option value="3">3 - Cukup</option>
                    <option value="2">2 - Kurang puas</option>
                    <option value="1">1 - Tidak puas</option>
                  </select>
                </div>
                <div class="col-md-9">
                  <label for="comment-<?= (int)$item['order_id'] ?>-<?= (int)$item['furniture_id'] ?>" class="form-label">Komentar (opsional)</label>
                  <textarea class="form-control" id="comment-<?= (int)$item['order_id'] ?>-<?= (int)$item['furniture_id'] ?>" name="komentar" rows="2" maxlength="2000" placeholder="Ceritakan pengalaman Anda"></textarea>
                </div>
              </div>
              <button type="submit" class="btn btn-success mt-3">Kirim Ulasan</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php';
?>
