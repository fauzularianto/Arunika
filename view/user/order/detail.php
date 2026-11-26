<?php
ob_start();
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
$user_id = $_SESSION['user_id'];
$userDashboardSection = 'transactions';
$order_id = (int)($_GET['order_id'] ?? 0);

// Ambil pesanan berdasarkan primary key order_id.
$stmt = $conn->prepare("SELECT order_id, nomor_order, tanggal_order, status_order, status_pembayaran, metode_pembayaran, total_harga FROM orders WHERE order_id = ? AND user_id = ?");
$stmt->bind_param('ii', $order_id, $user_id);
$stmt->execute();
$stmt->bind_result($order_id, $nomor_order, $tanggal_order, $status_order, $status_pembayaran, $metode_pembayaran, $total_harga);
if (!$stmt->fetch()) {
    $stmt->close();
    echo '<div class="container py-5 text-center"><div class="alert alert-danger">Pesanan tidak ditemukan.</div></div>';
    exit();
}
$stmt->close();

// Ambil detail barang memakai foreign key order_id.
$items = [];
$stmt = $conn->prepare("SELECT f.nama_furniture, f.gambar_furniture, d.jumlah, d.harga_satuan, d.subtotal FROM detail_order d JOIN furniture f ON d.furniture_id = f.furniture_id WHERE d.order_id = ?");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$stmt->bind_result($nama_furniture, $gambar_furniture, $jumlah, $harga_satuan, $subtotal);
while ($stmt->fetch()) {
    $items[] = [
        'nama_furniture' => $nama_furniture,
        'gambar_furniture' => $gambar_furniture,
        'jumlah' => $jumlah,
        'harga_satuan' => $harga_satuan,
        'subtotal' => $subtotal,
    ];
}
$stmt->close();

$orderStatusKey = strtolower(trim($status_order));
$orderStatusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Sedang Diproses',
    'processing' => 'Sedang Diproses',
    'sedang diproses' => 'Sedang Diproses',
    'shipped' => 'Sedang Dikirim',
    'sedang dikirim' => 'Sedang Dikirim',
    'delivered' => 'Diterima',
    'cancelled' => 'Dibatalkan',
];
$orderStatusClasses = [
    'pending' => 'warning text-dark',
    'confirmed' => 'info text-dark',
    'processing' => 'info text-dark',
    'sedang diproses' => 'info text-dark',
    'shipped' => 'primary',
    'sedang dikirim' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger',
];
$paymentStatusLabels = [
    'pending' => 'Menunggu Pembayaran',
    'settlement' => 'Pembayaran Berhasil',
    'capture' => 'Pembayaran Berhasil',
    'challenge' => 'Perlu Verifikasi',
    'deny' => 'Ditolak',
    'expire' => 'Kedaluwarsa',
    'cancel' => 'Dibatalkan',
];
$paymentStatusKey = strtolower(trim($status_pembayaran));
$paymentStatusLabel = $paymentStatusLabels[$paymentStatusKey] ?? ucfirst($paymentStatusKey);
$paymentMethodKey = strtolower(trim((string)$metode_pembayaran));
$paymentMethodLabels = [
    'bank_transfer' => 'Transfer Bank',
    'credit_card' => 'Kartu Kredit',
    'gopay' => 'GoPay',
    'qris' => 'QRIS',
    'shopeepay' => 'ShopeePay',
    'shopee_pay' => 'ShopeePay',
    'cstore' => 'Gerai Retail',
    'echannel' => 'Mandiri Bill',
    'permata_va' => 'Virtual Account Permata',
];
$paymentMethodLabel = $paymentMethodLabels[$paymentMethodKey] ?? ($paymentMethodKey !== '' ? ucfirst(str_replace('_', ' ', $paymentMethodKey)) : 'Belum tersedia');
$progressLabels = ['Pesanan Diterima', 'Sedang Diproses', 'Sedang Dikirim', 'Selesai'];
$progressIndexes = [
    'pending' => 0,
    'confirmed' => 1,
    'processing' => 1,
    'sedang diproses' => 1,
    'shipped' => 2,
    'sedang dikirim' => 2,
    'delivered' => 3,
];
$currentProgress = $progressIndexes[$orderStatusKey] ?? -1;
$orderStatusLabel = $orderStatusLabels[$orderStatusKey] ?? ucfirst($status_order);
$orderStatusClass = $orderStatusClasses[$orderStatusKey] ?? 'secondary';

?>
<div class="container py-4 py-lg-5 order-detail-page">
  <div class="d-flex align-items-end justify-content-between flex-wrap gap-3 mb-4">
    <div>
      <div class="order-eyebrow">Pesanan Saya</div>
      <h1 class="order-title mb-0">Detail Pesanan</h1>
    </div>
    <span class="badge rounded-pill bg-<?= $orderStatusClass ?> order-status">
      <?= htmlspecialchars($orderStatusLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </span>
  </div>

  <section class="card order-card shadow-sm mb-4" aria-label="Ringkasan pesanan">
    <div class="card-body p-4">
      <div class="row g-4 align-items-center">
        <div class="col-sm-6 col-lg-4">
          <div class="order-label">Nomor Pesanan</div>
          <div class="order-value"><?= htmlspecialchars($nomor_order) ?></div>
        </div>
        <div class="col-sm-6 col-lg-4">
          <div class="order-label">Tanggal Pesanan</div>
          <div class="order-value"><?= date('d M Y, H:i', strtotime($tanggal_order)) ?></div>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="order-label">Total Pembayaran</div>
          <div class="order-total">Rp<?= number_format($total_harga, 0, ',', '.') ?></div>
        </div>
      </div>
    </div>
  </section>

  <section class="card order-card shadow-sm mb-4">
    <div class="card-body p-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h2 class="order-section-title mb-0">Progres Pesanan</h2>
        <div>
          <span class="order-label me-2">Pembayaran</span>
          <span class="badge bg-<?= in_array($paymentStatusKey, ['settlement', 'capture'], true) ? 'success' : ($paymentStatusKey === 'pending' ? 'warning text-dark' : 'secondary') ?>">
            <?= htmlspecialchars($paymentStatusLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
          </span>
          <div class="small text-muted mt-2">
            Metode pembayaran: <?= htmlspecialchars($paymentMethodLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
          </div>
        </div>
      </div>
      <?php if ($orderStatusKey === 'cancelled'): ?>
        <div class="alert alert-danger mb-0">Pesanan ini telah dibatalkan.</div>
      <?php else: ?>
        <ol class="order-progress-steps">
          <?php foreach ($progressLabels as $stepIndex => $stepLabel): ?>
            <?php $stepClass = $currentProgress < 0 ? '' : ($stepIndex < $currentProgress ? 'is-complete' : ($stepIndex === $currentProgress ? 'is-current' : '')); ?>
            <li class="<?= $stepClass ?>">
              <span class="order-progress-marker"><?= $stepIndex + 1 ?></span>
              <span class="order-progress-label"><?= htmlspecialchars($stepLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
  </section>

  <section class="card order-card shadow-sm">
    <div class="card-header bg-white border-0 px-4 pt-4 pb-0">
      <h2 class="order-section-title mb-1">Produk dalam Pesanan</h2>
      <p class="text-muted mb-0"><?= count($items) ?> produk</p>
    </div>
    <div class="card-body px-4 pt-2 pb-4">
      <?php foreach ($items as $item): ?>
        <div class="order-item">
          <img
            src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?? 'noimage.jpg') ?>"
            alt="<?= htmlspecialchars($item['nama_furniture']) ?>"
            class="order-product-image"
          >
          <div class="flex-grow-1">
            <h3 class="order-product-name mb-2"><?= htmlspecialchars($item['nama_furniture']) ?></h3>
            <div class="order-item-meta">
              <?= (int)$item['jumlah'] ?> × Rp<?= number_format($item['harga_satuan'], 0, ',', '.') ?>
            </div>
          </div>
          <div class="order-item-subtotal">
            <div class="order-label">Subtotal</div>
            <div class="order-value">Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="mt-4 text-end">
    <a href="index.php" class="btn btn-outline-secondary">Kembali ke Pesanan Saya</a>
  </div>
</div>
<style>
  .order-detail-page {
    max-width: 1080px;
    color: #302b3a;
    font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
  }
  .order-eyebrow {
    color: #7b61a8;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-bottom: 0.4rem;
  }
  .order-title {
    font-size: clamp(1.7rem, 3vw, 2.25rem);
    font-weight: 750;
    letter-spacing: -0.035em;
  }
  .order-status {
    font-size: 0.85rem;
    padding: 0.55rem 0.9rem;
  }
  .order-card {
    border: 1px solid #eee9f4;
    border-radius: 1rem;
    overflow: hidden;
  }
  .order-label {
    color: #777180;
    font-size: 0.82rem;
    font-weight: 600;
    margin-bottom: 0.3rem;
  }
  .order-value {
    font-size: 1rem;
    font-weight: 650;
    overflow-wrap: anywhere;
  }
  .order-total {
    color: #4c8b62;
    font-size: clamp(1.35rem, 3vw, 1.75rem);
    font-weight: 750;
    letter-spacing: -0.025em;
  }
  .order-section-title {
    font-size: 1.2rem;
    font-weight: 700;
  }
  .order-item {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 1.35rem 0;
    border-bottom: 1px solid #f0edf3;
  }
  .order-item:last-child {
    border-bottom: 0;
    padding-bottom: 0;
  }
  .order-product-image {
    width: 112px;
    height: 112px;
    flex: 0 0 112px;
    border-radius: 0.85rem;
    background: #f7f4fa;
    object-fit: cover;
  }
  .order-product-name {
    font-size: 1.08rem;
    font-weight: 700;
    line-height: 1.4;
  }
  .order-item-meta {
    color: #777180;
    font-size: 0.95rem;
  }
  .order-item-subtotal {
    min-width: 150px;
    text-align: right;
  }
  .order-progress-steps {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.75rem;
    list-style: none;
    margin: 0;
    padding: 0;
  }
  .order-progress-steps li {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.6rem;
    color: #777180;
    text-align: center;
  }
  .order-progress-steps li:not(:last-child)::after {
    position: absolute;
    top: 1rem;
    left: calc(50% + 1.25rem);
    width: calc(100% - 1.75rem);
    height: 2px;
    background: #e7e1ed;
    content: "";
  }
  .order-progress-marker {
    z-index: 1;
    display: grid;
    width: 2rem;
    height: 2rem;
    place-items: center;
    border: 2px solid #d8d1e1;
    border-radius: 50%;
    background: #fff;
    font-size: 0.85rem;
    font-weight: 700;
  }
  .order-progress-label {
    font-size: 0.85rem;
    font-weight: 600;
  }
  .order-progress-steps .is-complete,
  .order-progress-steps .is-current {
    color: #4c8b62;
  }
  .order-progress-steps .is-complete .order-progress-marker,
  .order-progress-steps .is-current .order-progress-marker {
    border-color: #4c8b62;
    background: #4c8b62;
    color: #fff;
  }
  .order-progress-steps .is-complete:not(:last-child)::after {
    background: #4c8b62;
  }
  @media (max-width: 575.98px) {
    .order-item {
      display: grid;
      grid-template-columns: 84px minmax(0, 1fr);
      align-items: start;
      gap: 0.85rem;
    }
    .order-product-image {
      width: 84px;
      height: 84px;
      flex-basis: 84px;
    }
    .order-product-name {
      font-size: 0.98rem;
    }
    .order-item-subtotal {
      display: flex;
      grid-column: 2;
      align-items: baseline;
      gap: 0.45rem;
      min-width: auto;
      text-align: left;
    }
    .order-item-subtotal .order-label {
      margin-bottom: 0;
    }
    .order-item-subtotal .order-value {
      font-size: 0.9rem;
    }
    .order-progress-steps {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      row-gap: 1.25rem;
    }
    .order-progress-steps li::after {
      display: none;
    }
  }
</style>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php'; 