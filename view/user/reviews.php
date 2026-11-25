<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$userDashboardSection = 'reviews';
$userId = (int)$_SESSION['user_id'];
$reviews = [];
$stmt = $conn->prepare(
    'SELECT r.review_id, r.rating, r.komentar, r.created_at, r.order_id,
            o.nomor_order, f.furniture_id, f.nama_furniture, f.gambar_furniture
     FROM review r
     JOIN furniture f ON f.furniture_id = r.furniture_id
     JOIN orders o ON o.order_id = r.order_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC, r.review_id DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}
$stmt->close();

ob_start();
?>
<section>
  <div class="mb-4">
    <p class="text-uppercase small fw-semibold text-secondary mb-1">Ulasan</p>
    <h1 class="h2 mb-1">Ulasan Saya</h1>
    <p class="text-muted mb-0">Semua ulasan yang pernah Anda kirim.</p>
  </div>
  <?php if (empty($reviews)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
      <i class="fa-regular fa-comment fs-1 text-secondary mb-3" aria-hidden="true"></i>
      <h2 class="h5">Anda belum memberikan ulasan</h2>
      <a class="btn btn-outline-success align-self-center mt-2" href="/Arunika/view/user/review_pending.php">Lihat produk yang menunggu diulas</a>
    </div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($reviews as $review): ?>
        <article class="card border-0 shadow-sm rounded-4">
          <div class="card-body p-4 d-flex gap-3">
            <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$review['furniture_id'] ?>">
              <img src="/Arunika/assets/img/<?= htmlspecialchars($review['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars($review['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="rounded" style="width:76px;height:76px;object-fit:cover;">
            </a>
            <div class="flex-grow-1">
              <div class="d-flex flex-wrap justify-content-between gap-2">
                <h2 class="h5 mb-1"><a class="text-decoration-none link-dark" href="/Arunika/view/user/product/detail.php?id=<?= (int)$review['furniture_id'] ?>"><?= htmlspecialchars($review['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></h2>
                <time class="small text-muted" datetime="<?= htmlspecialchars(date(DATE_ATOM, strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m/Y', strtotime($review['created_at'])) ?></time>
              </div>
              <div class="text-warning mb-2" aria-label="Rating <?= (int)$review['rating'] ?> dari 5"><?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', 5 - (int)$review['rating']) ?></div>
              <?php if (!empty($review['komentar'])): ?>
                <p class="mb-2"><?= nl2br(htmlspecialchars($review['komentar'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
              <?php endif; ?>
              <div class="small text-muted">Pesanan <?= htmlspecialchars($review['nomor_order'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
            </div>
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
