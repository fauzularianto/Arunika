<?php
ob_start();
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/controller/admin_access.php';
requireAdminRole(['admin', 'super_admin']);
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$isSuperAdmin = $_SESSION['admin_role'] === 'super_admin';
$csrfToken = adminCsrfToken();
$orderMessage = $_SESSION['order_action_message'] ?? null;
unset($_SESSION['order_action_message']);

function highlightOrderSearch($value, $search)
{
    $escapedValue = htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if ($search === '') {
        return $escapedValue;
    }

    $escapedSearch = preg_quote(htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '/');
    $highlighted = preg_replace('/(' . $escapedSearch . ')/iu', '<mark class="order-search-highlight">$1</mark>', $escapedValue);

    return $highlighted ?? $escapedValue;
}

$searchInput = $_GET['q'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$statusInput = $_GET['status'] ?? '';
$statusFilter = is_string($statusInput) ? $statusInput : '';
$statusValues = [
    'pending' => ['pending'],
    'processing' => ['processing', 'confirmed', 'sedang diproses'],
    'shipped' => ['shipped', 'sedang dikirim'],
    'delivered' => ['delivered'],
];
if (!array_key_exists($statusFilter, $statusValues)) {
    $statusFilter = '';
}

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(
        CAST(o.order_id AS CHAR) LIKE ?
        OR o.nomor_order LIKE ?
        OR u.nama LIKE ?
        OR o.nama_penerima LIKE ?
        OR o.no_hp_penerima LIKE ?
        OR o.alamat_pengiriman LIKE ?
        OR CAST(o.tanggal_order AS CHAR) LIKE ?
        OR o.status_order LIKE ?
        OR CASE LOWER(o.status_order)
            WHEN 'confirmed' THEN 'sedang diproses'
            WHEN 'processing' THEN 'sedang diproses'
            WHEN 'shipped' THEN 'sedang dikirim'
            WHEN 'delivered' THEN 'diterima'
            ELSE LOWER(o.status_order)
        END LIKE ?
        OR CAST(o.total_harga AS CHAR) LIKE ?
        OR o.status_pembayaran LIKE ?
        OR COALESCE(o.metode_pembayaran, '') LIKE ?
        OR COALESCE(REPLACE(o.metode_pembayaran, '_', ' '), '') LIKE ?
        OR COALESCE(o.catatan, '') LIKE ?
        OR EXISTS (
            SELECT 1
            FROM detail_order d
            JOIN furniture f ON f.furniture_id = d.furniture_id
            WHERE d.order_id = o.order_id
              AND (f.nama_furniture LIKE ? OR CAST(d.jumlah AS CHAR) LIKE ?)
        )
    )";

    $searchPattern = '%' . $search . '%';
    for ($i = 0; $i < 16; $i++) {
        $params[] = $searchPattern;
        $types .= 's';
    }
}

if ($statusFilter !== '') {
    $placeholders = implode(',', array_fill(0, count($statusValues[$statusFilter]), '?'));
    $where[] = 'LOWER(o.status_order) IN (' . $placeholders . ')';
    foreach ($statusValues[$statusFilter] as $statusValue) {
        $params[] = $statusValue;
        $types .= 's';
    }
}

$sql = "SELECT
            o.order_id,
            o.nomor_order,
            u.nama AS nama_pemesan,
            o.nama_penerima,
            o.no_hp_penerima,
            o.alamat_pengiriman,
            o.tanggal_order,
            o.status_order,
            o.status_pembayaran,
            o.payment_simulated,
            o.total_harga,
            o.metode_pembayaran,
            (SELECT COUNT(*) FROM detail_order d WHERE d.order_id = o.order_id) AS jumlah_item,
            (
                SELECT GROUP_CONCAT(DISTINCT f.nama_furniture ORDER BY f.nama_furniture SEPARATOR ', ')
                FROM detail_order d
                JOIN furniture f ON f.furniture_id = d.furniture_id
                WHERE d.order_id = o.order_id
            ) AS daftar_produk
        FROM orders o
        JOIN user u ON o.user_id = u.user_id";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " ORDER BY CASE
            WHEN LOWER(o.status_order) = 'pending' THEN 1
            WHEN LOWER(o.status_order) IN ('processing', 'confirmed', 'sedang diproses') THEN 2
            WHEN LOWER(o.status_order) IN ('shipped', 'sedang dikirim') THEN 3
            ELSE 4
        END, o.tanggal_order DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$statusLabels = [
    'pending' => 'Pending',
    'processing' => 'Sedang Diproses',
    'confirmed' => 'Sedang Diproses',
    'sedang diproses' => 'Sedang Diproses',
    'shipped' => 'Sedang Dikirim',
    'sedang dikirim' => 'Sedang Dikirim',
    'delivered' => 'Diterima',
    'settlement' => 'Lunas',
    'delivered' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];
$statusClasses = [
    'pending' => 'warning text-dark',
    'processing' => 'info text-dark',
    'confirmed' => 'info text-dark',
    'sedang diproses' => 'info text-dark',
    'shipped' => 'primary',
    'sedang dikirim' => 'primary',
    'settlement' => 'success',
    'delivered' => 'success',
    'cancelled' => 'danger',
];
$paymentStatusLabels = [
    'pending' => 'Menunggu pembayaran',
    'settlement' => 'Pembayaran Berhasil',
    'capture' => 'Pembayaran Berhasil',
    'challenge' => 'Perlu verifikasi',
    'deny' => 'Ditolak',
    'expire' => 'Kedaluwarsa',
    'cancel' => 'Dibatalkan',
];
$paymentStatusClasses = [
    'pending' => 'warning text-dark',
    'settlement' => 'success',
    'capture' => 'success',
    'challenge' => 'warning text-dark',
    'deny' => 'danger',
    'expire' => 'secondary',
    'cancel' => 'secondary',
];
$paymentMethodLabels = [
    'bank_transfer' => 'Bank Transfer',
    'transfer_bank' => 'Bank Transfer',
    'credit_card' => 'Kartu Kredit',
    'gopay' => 'GoPay',
    'qris' => 'QRIS',
    'shopeepay' => 'ShopeePay',
    'shopee_pay' => 'ShopeePay',
    'cstore' => 'Gerai Retail',
    'echannel' => 'Mandiri Bill',
    'permata_va' => 'Virtual Account Permata',
    'cod' => 'Cash on Delivery',
    'e_wallet' => 'E-Wallet',
];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h2 class="mb-0">Data Order</h2>
    <span class="text-muted"><?= $result->num_rows ?> pesanan ditemukan</span>
</div>

<?php if (is_array($orderMessage)): ?>
    <div class="alert alert-<?= in_array($orderMessage['type'] ?? '', ['success', 'danger', 'warning'], true) ? $orderMessage['type'] : 'info' ?>" role="alert">
        <?= htmlspecialchars($orderMessage['message'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form method="get" class="card card-body mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-lg-7">
            <label for="order-search" class="form-label">Cari pesanan</label>
            <input
                type="search"
                name="q"
                id="order-search"
                class="form-control"
                placeholder="Nomor, pemesan, penerima, produk, alamat, status..."
                value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
            <div class="form-text">Pencarian mencakup data pesanan dan nama produk.</div>
        </div>
        <div class="col-sm-8 col-lg-3">
            <label for="order-status" class="form-label">Filter status</label>
            <select name="status" id="order-status" class="form-select">
                <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua status</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Sedang diproses</option>
                <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Sedang dikirim</option>
                <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Diterima</option>
            </select>
        </div>
        <div class="col-sm-4 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Cari</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-bordered table-hover align-middle bg-white">
        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Nomor Order</th>
                <th>Pemesan &amp; Pengiriman</th>
                <th>Produk</th>
                <th>Total</th>
                <th>Tanggal Order</th>
                <th>Status Pesanan</th>
                <th>Pembayaran</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $statusKey = strtolower(trim($row['status_order']));
                    $statusLabel = $statusLabels[$statusKey] ?? ucfirst($row['status_order']);
                    $statusClass = $statusClasses[$statusKey] ?? 'secondary';
                    $isProcessing = in_array($statusKey, ['processing', 'sedang diproses', 'confirmed'], true);
                    $paymentStatusKey = strtolower(trim($row['status_pembayaran']));
                    $paymentStatusLabel = $paymentStatusLabels[$paymentStatusKey] ?? ucfirst($paymentStatusKey);
                    $paymentStatusClass = $paymentStatusClasses[$paymentStatusKey] ?? 'secondary';
                    $paymentMethodKey = strtolower(trim((string)$row['metode_pembayaran']));
                    $paymentMethodLabel = $paymentMethodLabels[$paymentMethodKey] ?? ucfirst(str_replace('_', ' ', $paymentMethodKey));
                    ?>
                    <tr>
                        <td><?= highlightOrderSearch($row['order_id'], $search) ?></td>
                        <td class="text-nowrap"><?= highlightOrderSearch($row['nomor_order'], $search) ?></td>
                        <td>
                            <div class="fw-semibold"><?= highlightOrderSearch($row['nama_pemesan'], $search) ?></div>
                            <div class="small">Penerima: <?= highlightOrderSearch($row['nama_penerima'], $search) ?></div>
                            <div class="small text-muted"><?= highlightOrderSearch($row['no_hp_penerima'], $search) ?></div>
                            <div class="small text-muted order-address"><?= highlightOrderSearch($row['alamat_pengiriman'], $search) ?></div>
                        </td>
                        <td>
                            <div class="order-products"><?= highlightOrderSearch($row['daftar_produk'] ?? 'Produk tidak ditemukan', $search) ?></div>
                            <small class="text-muted"><?= (int)$row['jumlah_item'] ?> jenis produk</small>
                        </td>
                        <td class="text-nowrap fw-semibold">
                            <?= highlightOrderSearch('Rp' . number_format((float)$row['total_harga'], 0, ',', '.'), $search) ?>
                            <?php if (!empty($row['metode_pembayaran'])): ?>
                                <div class="small text-muted fw-normal">Metode: <?= highlightOrderSearch($paymentMethodLabel, $search) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= highlightOrderSearch($row['tanggal_order'], $search) ?></td>
                        <td><span class="badge bg-<?= $statusClass ?>"><?= highlightOrderSearch($statusLabel, $search) ?></span></td>
                        <td>
                            <span class="badge bg-<?= $paymentStatusClass ?>"><?= highlightOrderSearch($paymentStatusLabel, $search) ?></span>
                            <?php if (!empty($row['payment_simulated'])): ?>
                                <span class="badge bg-warning text-dark">SIMULASI</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a href="detail_order.php?id=<?= (int)$row['order_id'] ?>" class="btn btn-sm btn-info">Detail</a>
                            <?php if ($isSuperAdmin): ?>
                                <a href="edit_order.php?id=<?= (int)$row['order_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <form action="/Arunika/controller/order_delete_process.php" method="post" class="d-inline" onsubmit="return confirm('Yakin hapus order?')">
                                    <input type="hidden" name="order_id" value="<?= (int)$row['order_id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($statusKey === 'pending'): ?>
                                <form action="/Arunika/controller/order_confirm_process.php" method="post" class="d-inline" onsubmit="return confirm('Konfirmasi pesanan ini?')">
                                    <input type="hidden" name="order_id" value="<?= (int)$row['order_id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Konfirmasi Pesanan</button>
                                </form>
                            <?php elseif ($isProcessing): ?>
                                <form action="/Arunika/controller/order_kirim_process.php" method="post" class="d-inline" onsubmit="return confirm('Konfirmasi kirim pesanan ini?')">
                                    <input type="hidden" name="order_id" value="<?= (int)$row['order_id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Konfirmasi Kirim</button>
                                </form>
                            <?php elseif (in_array($statusKey, ['shipped', 'sedang dikirim'], true)): ?>
                                <form action="/Arunika/controller/order_received_process.php" method="post" class="d-inline" onsubmit="return confirm('Konfirmasi pesanan ini sudah diterima?')">
                                    <input type="hidden" name="order_id" value="<?= (int)$row['order_id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Diterima</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($paymentStatusKey === 'pending' && $statusKey !== 'cancelled'): ?>
                                <form action="/Arunika/controller/order_simulate_payment_process.php" method="post" class="d-inline" onsubmit="return confirm('Tandai pembayaran sebagai berhasil untuk simulasi saja? Ini bukan pembayaran Midtrans dan tidak mengonfirmasi dana diterima.')">
                                    <input type="hidden" name="order_id" value="<?= (int)$row['order_id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-warning">Simulasikan Pembayaran</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="text-center py-4">
                        <?= $search !== '' || $statusFilter !== '' ? 'Tidak ada pesanan yang cocok.' : 'Belum ada data order.' ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
    .order-search-highlight {
        background-color: #ffe58f;
        border-radius: 0.15rem;
        padding: 0 0.08em;
    }
    .order-address {
        max-width: 260px;
        overflow-wrap: anywhere;
    }
    .order-products {
        max-width: 260px;
        overflow-wrap: anywhere;
    }
</style>
<?php
$stmt->close();
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/admin/master.php';
?>
