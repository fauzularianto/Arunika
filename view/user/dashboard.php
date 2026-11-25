<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$userId = (int)$_SESSION['user_id'];
$userDashboardSection = 'profile';
$stmt = $conn->prepare('SELECT nama, email, alamat, no_hp, foto, tanggal_daftar FROM user WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    session_unset();
    session_destroy();
    header('Location: /Arunika/view/auth/login.php');
    exit();
}

$counts = [];
foreach ([
    'orders' => 'SELECT COUNT(*) FROM orders WHERE user_id = ?',
    'wishlist' => 'SELECT COUNT(*) FROM wishlist WHERE user_id = ?',
    'reviews' => 'SELECT COUNT(*) FROM review WHERE user_id = ?',
] as $key => $sql) {
    $countStmt = $conn->prepare($sql);
    $countStmt->bind_param('i', $userId);
    $countStmt->execute();
    $count = 0;
    $countStmt->bind_result($count);
    $countStmt->fetch();
    $counts[$key] = $count;
    $countStmt->close();
}

$photoUrl = !empty($user['foto'])
    ? '/Arunika/assets/img/profile/' . rawurlencode($user['foto'])
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']);

ob_start();
?>
<section class="account-overview">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <p class="text-uppercase small fw-semibold text-secondary mb-1">Akun Anda</p>
      <h1 class="h2 mb-1">Profil Saya</h1>
      <p class="text-muted mb-0">Kelola profil, pembelian, wishlist, dan ulasan Anda.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/Arunika/view/user/profile.php">Edit Profil</a>
  </div>

  <div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">
      <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="Foto profil" class="rounded-circle" style="width:88px;height:88px;object-fit:cover;">
      <div>
        <h2 class="h4 mb-1"><?= htmlspecialchars($user['nama'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
        <div class="text-muted"><?= htmlspecialchars($user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <div class="small text-muted mt-1">Bergabung sejak <?= date('d/m/Y', strtotime($user['tanggal_daftar'])) ?></div>
      </div>
    </div>
    <div class="card-body border-top px-4 py-3">
      <div class="row g-3">
        <div class="col-md-6"><span class="text-muted">Nomor telepon</span><div class="fw-semibold"><?= htmlspecialchars($user['no_hp'] ?: 'Belum diisi', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div></div>
        <div class="col-md-6"><span class="text-muted">Alamat</span><div class="fw-semibold"><?= htmlspecialchars($user['alamat'] ?: 'Belum diisi', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div></div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-sm-4">
      <a class="card h-100 text-decoration-none text-dark shadow-sm border-0 rounded-4" href="/Arunika/view/user/order/index.php">
        <div class="card-body"><div class="text-muted small">Daftar Transaksi</div><div class="fs-3 fw-bold"><?= (int)$counts['orders'] ?></div></div>
      </a>
    </div>
    <div class="col-sm-4">
      <a class="card h-100 text-decoration-none text-dark shadow-sm border-0 rounded-4" href="/Arunika/view/user/wishlist.php">
        <div class="card-body"><div class="text-muted small">Wishlist</div><div class="fs-3 fw-bold"><?= (int)$counts['wishlist'] ?></div></div>
      </a>
    </div>
    <div class="col-sm-4">
      <a class="card h-100 text-decoration-none text-dark shadow-sm border-0 rounded-4" href="/Arunika/view/user/reviews.php">
        <div class="card-body"><div class="text-muted small">Ulasan Saya</div><div class="fs-3 fw-bold"><?= (int)$counts['reviews'] ?></div></div>
      </a>
    </div>
  </div>
</section>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php';
?>
