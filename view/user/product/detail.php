<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /Arunika/view/user/product/furniture.php');
    exit();
}
$id = (int)$_GET['id'];
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

// Query detail furniture + kategori
$stmt = $conn->prepare("SELECT f.*, k.nama_kategori FROM furniture f LEFT JOIN kategori k ON f.kategori_id = k.kategori_id WHERE f.furniture_id = ? AND f.is_active = 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows < 1) {
    echo '<div class="container py-5 text-center"><h3>Produk tidak ditemukan.</h3></div>';
    exit();
}
$f = $res->fetch_assoc();

// Query diskon jika ada
$diskon = null;
$dq = $conn->prepare("SELECT * FROM diskon WHERE furniture_id = ? AND is_active = 1 AND NOW() BETWEEN tanggal_mulai AND tanggal_selesai LIMIT 1");
$dq->bind_param("i", $id);
$dq->execute();
$dr = $dq->get_result();
if ($dr->num_rows > 0) $diskon = $dr->fetch_assoc();

// Hitung harga lama jika diskon
$harga_lama = null;
$harga_promo = null;
$badge_diskon = '';
if ($diskon) {
    $harga_lama = $f['harga_asli'] ?? $f['harga'];
    $harga_promo = $f['harga'];
    if ($diskon['tipe'] == 'persen') {
        $badge_diskon = 'Diskon ' . number_format($diskon['nilai'],0) . '%';
    } else {
        $badge_diskon = 'Hemat Rp' . number_format($diskon['nilai'],0,',','.');
    }
}

$similarItems = [];
$similarStmt = $conn->prepare("SELECT furniture_id, nama_furniture, gambar_furniture, harga FROM furniture WHERE kategori_id = ? AND furniture_id <> ? AND is_active = 1 ORDER BY RAND() LIMIT 12");
$categoryId = (int)$f['kategori_id'];
$similarStmt->bind_param('ii', $categoryId, $id);
$similarStmt->execute();
$similarResult = $similarStmt->get_result();
while ($row = $similarResult->fetch_assoc()) {
    $similarItems[] = $row;
}
$similarStmt->close();

$excludedIds = [$id];
foreach ($similarItems as $similarItem) {
    $excludedIds[] = (int)$similarItem['furniture_id'];
}
$recommendationPlaceholders = implode(',', array_fill(0, count($excludedIds), '?'));
$recommendationTypes = str_repeat('i', count($excludedIds));
$recommendationSql = "SELECT furniture_id, nama_furniture, gambar_furniture, harga FROM furniture WHERE is_active = 1 AND furniture_id NOT IN ($recommendationPlaceholders) ORDER BY RAND() LIMIT 16";
$recommendationStmt = $conn->prepare($recommendationSql);
$recommendationStmt->bind_param($recommendationTypes, ...$excludedIds);
$recommendationStmt->execute();
$recommendationResult = $recommendationStmt->get_result();
$recommendations = [];
while ($row = $recommendationResult->fetch_assoc()) {
    $recommendations[] = $row;
}
$recommendationStmt->close();

$productReviews = [];
$reviewRatingTotal = 0;
$reviewStmt = $conn->prepare(
    'SELECT r.rating, r.komentar, r.created_at, u.nama
     FROM review r
     JOIN user u ON u.user_id = r.user_id
     WHERE r.furniture_id = ?
     ORDER BY r.created_at DESC, r.review_id DESC'
);
$reviewStmt->bind_param('i', $id);
$reviewStmt->execute();
$reviewResult = $reviewStmt->get_result();
while ($row = $reviewResult->fetch_assoc()) {
    $productReviews[] = $row;
    $reviewRatingTotal += (int)$row['rating'];
}
$reviewStmt->close();
$reviewCount = count($productReviews);
$averageReviewRating = $reviewCount > 0 ? $reviewRatingTotal / $reviewCount : 0;

ob_start();
?>
<div class="container py-5" style="margin-top:40px;">
  <div class="row justify-content-center">
    <div class="col-lg-11">
      <div class="row g-4 align-items-start">
        <!-- Kiri: Gambar & Info -->
        <div class="col-md-7">
          <div class="card shadow-lg border-0 rounded-4 p-4 product-detail-container mb-4">
            <div class="row g-3">
              <div class="col-12">
                <nav aria-label="breadcrumb" class="mb-3">
                  <ol class="breadcrumb" style="background:transparent; padding:0; margin-bottom:1.2rem;">
                    <li class="breadcrumb-item">
                      <a href="/Arunika/view/user/product/furniture.php">Furniture</a>
                    </li>
                    <li class="breadcrumb-item">
                      <a href="/Arunika/view/user/product/furniture.php?cat=<?= urlencode($f['nama_kategori']) ?>">
                        <?= htmlspecialchars($f['nama_kategori']) ?>
                      </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                      <?= htmlspecialchars($f['nama_furniture']) ?>
                    </li>
                  </ol>
                </nav>
                <div class="detail-img-wrap mb-3">
                  <img src="/Arunika/assets/img/<?= htmlspecialchars($f['gambar_furniture'] ?? 'noimage.jpg') ?>" alt="<?= htmlspecialchars($f['nama_furniture']) ?>" class="img-fluid rounded shadow-sm w-100" style="max-height:350px;object-fit:cover;">
                </div>
              </div>
              <div class="col-12">
                <h2 class="mb-2" style="font-weight:700;"><?= htmlspecialchars($f['nama_furniture']) ?></h2>
                <div class="mb-2 text-muted">Kategori: <b><?= htmlspecialchars($f['nama_kategori']) ?></b></div>
                <?php if ($badge_diskon): ?>
                  <span class="badge bg-danger mb-2" style="font-size:1rem;"> <?= $badge_diskon ?> </span>
                <?php endif; ?>
                <div class="mb-3">
                  <?php if ($harga_lama): ?>
                    <span class="text-muted text-decoration-line-through" style="font-size:1.2rem;">Rp<?= number_format($harga_lama,0,',','.') ?></span>
                  <?php endif; ?>
                  <span class="ms-2" style="font-size:2rem;font-weight:700;color:#e07b87;">Rp<?= number_format($harga_promo ?? $f['harga'],0,',','.') ?></span>
                </div>
                <div class="mb-2">Stok: <b><?= (int)$f['stok'] ?></b></div>
                <div class="mb-2">Material: <b><?= htmlspecialchars($f['material']) ?></b></div>
                <div class="mb-2">Dimensi: <b><?= htmlspecialchars($f['dimensi']) ?></b></div>
                <div class="mb-3">Berat: <b><?= number_format($f['berat'],2) ?> kg</b></div>
                <!-- Deskripsi Produk Langsung -->
                <div class="mt-4">
                  <b>Deskripsi Produk:</b>
                  <?php
                  $deskripsi = trim($f['deskripsi']);
                  $max_char = 200;
                  if (mb_strlen($deskripsi) > $max_char) {
                    $short_desc = mb_substr($deskripsi, 0, $max_char);
                    // pastikan tidak memotong di tengah kata
                    $last_space = mb_strrpos($short_desc, ' ');
                    if ($last_space !== false) $short_desc = mb_substr($short_desc, 0, $last_space);
                  ?>
                    <div id="desc-short" style="white-space:pre-line;"> <?= nl2br(htmlspecialchars($short_desc)) ?>...</div>
                    <div id="desc-full" style="display:none; white-space:pre-line;"> <?= nl2br(htmlspecialchars($deskripsi)) ?> </div>
                    <button type="button" class="btn btn-link p-0 mt-1" id="toggle-desc" style="font-size:1rem;">Tampilkan Lebih Banyak</button>
                  <?php } else { ?>
                    <div style="white-space:pre-line;"> <?= nl2br(htmlspecialchars($deskripsi)) ?> </div>
                  <?php } ?>
                </div>
              </div>
            </div>
          </div>
        </div>
        <!-- Kanan: Atur Jumlah & Aksi -->
        <div class="col-md-5">
          <div class="card shadow border-0 rounded-4 p-4 detail-kanan-sticky">
            <h5 class="mb-3">Atur jumlah dan catatan</h5>
            <?php if (isset($_SESSION['message'])): ?>
              <div class="alert alert-<?= $_SESSION['message_type'] ?? 'info' ?> alert-dismissible fade show" role="alert">
                <?= $_SESSION['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
              <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            <?php endif; ?>
            <form method="post" action="/Arunika/controller/keranjang_add_ajax.php" id="form-keranjang" class="mb-2">
              <input type="hidden" name="furniture_id" value="<?= $f['furniture_id'] ?>">
              <div class="d-flex align-items-center mb-2 gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="qty-minus">-</button>
                <input type="number" id="jumlah" name="jumlah" value="1" min="1" max="<?= (int)$f['stok'] ?>" class="form-control text-center" style="width:70px;" required>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="qty-plus">+</button>
                <span class="ms-2 small">Stok Total: <b><?= (int)$f['stok'] ?></b></span>
              </div>
              <div class="mb-2">
                <label for="catatan" class="form-label">Catatan (opsional)</label>
                <input type="text" name="catatan" id="catatan" class="form-control" maxlength="100" placeholder="Contoh: warna coklat, kirim siang, dsb">
              </div>
              <div class="mb-3 d-flex justify-content-between align-items-center">
                <span>Subtotal</span>
                <span id="subtotal" class="fw-bold" style="font-size:1.3rem; color:#e07b87;">Rp<?= number_format($f['harga'],0,',','.') ?></span>
              </div>
              <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-shopping-cart"></i> + Keranjang</button>
              </div>
            </form>
            <form method="post" action="/Arunika/controller/checkout_direct.php" id="form-beli">
              <input type="hidden" name="furniture_id" value="<?= $f['furniture_id'] ?>">
              <input type="hidden" name="jumlah" id="jumlah-beli" value="1">
              <input type="hidden" name="catatan" id="catatan-beli">
              <button type="submit" name="beli_sekarang" class="btn btn-primary btn-lg w-100"><i class="fas fa-bolt"></i> Beli Sekarang</button>
            </form>
            <form method="post" action="/Arunika/controller/wishlist_toggle.php" class="mt-2">
              <input type="hidden" name="furniture_id" value="<?= (int)$f['furniture_id'] ?>">
              <input type="hidden" name="action" value="add">
              <button type="submit" class="btn btn-outline-danger w-100"><i class="fa fa-heart" aria-hidden="true"></i> Simpan ke Wishlist</button>
            </form>
          </div>
        </div>
      </div>

      <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" aria-labelledby="product-reviews-title">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
          <div>
            <h3 id="product-reviews-title" class="h4 mb-1">Ulasan Pengguna</h3>
            <p class="text-muted mb-0">Pengalaman pengguna untuk <?= htmlspecialchars($f['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
          </div>
          <?php if ($reviewCount > 0): ?>
            <div class="product-review-summary text-md-end">
              <div class="text-warning" aria-label="Rata-rata rating <?= number_format($averageReviewRating, 1) ?> dari 5">
                <?= str_repeat('★', (int)round($averageReviewRating)) . str_repeat('☆', 5 - (int)round($averageReviewRating)) ?>
              </div>
              <strong><?= number_format($averageReviewRating, 1) ?>/5</strong>
              <span class="text-muted small">(<?= $reviewCount ?> ulasan)</span>
            </div>
          <?php endif; ?>
        </div>
        <?php if ($reviewCount === 0): ?>
          <p class="text-muted mb-0">Belum ada ulasan untuk produk ini.</p>
        <?php else: ?>
          <div class="d-grid gap-3">
            <?php foreach ($productReviews as $review): ?>
              <?php $rating = max(1, min(5, (int)$review['rating'])); ?>
              <article class="product-review-item">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                  <strong><?= htmlspecialchars($review['nama'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                  <time class="small text-muted" datetime="<?= htmlspecialchars(date(DATE_ATOM, strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m/Y', strtotime($review['created_at'])) ?></time>
                </div>
                <div class="text-warning mb-2" aria-label="Rating <?= $rating ?> dari 5"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></div>
                <?php if (trim((string)$review['komentar']) !== ''): ?>
                  <p class="mb-0"><?= nl2br(htmlspecialchars($review['komentar'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                <?php else: ?>
                  <p class="text-muted small mb-0">Pengguna tidak menambahkan komentar.</p>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" aria-labelledby="similar-products-title">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
          <div>
            <h3 id="similar-products-title" class="h4 mb-1">Produk Serupa</h3>
            <div class="text-muted small">Pilihan acak dari kategori <?= htmlspecialchars($f['nama_kategori']) ?></div>
          </div>
        </div>
        <?php if (empty($similarItems)): ?>
          <p class="text-muted mb-0">Belum ada produk lain dalam kategori ini.</p>
        <?php else: ?>
          <div class="similar-products-carousel swiper" aria-label="Produk lain dalam kategori yang sama">
            <div class="swiper-wrapper">
            <?php foreach ($similarItems as $item): ?>
              <div class="swiper-slide">
                <article class="card h-100 border-0 shadow-sm similar-product-card">
                  <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>" class="text-decoration-none text-dark">
                    <img src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="card-img-top" alt="<?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" loading="lazy">
                    <div class="card-body pb-2">
                      <h4 class="h6 mb-2 product-suggestion-name"><?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h4>
                      <div class="fw-semibold text-success">Rp<?= number_format((float)$item['harga'], 0, ',', '.') ?></div>
                    </div>
                  </a>
                  <div class="px-3 pb-3 mt-auto">
                    <button type="button" class="btn btn-sm btn-success w-100 btn-add-recommendation" data-id="<?= (int)$item['furniture_id'] ?>">
                      <i class="fa fa-cart-plus" aria-hidden="true"></i> + Keranjang
                    </button>
                  </div>
                </article>
              </div>
            <?php endforeach; ?>
            </div>
            <div class="swiper-button-next" aria-label="Produk serupa berikutnya"></div>
            <div class="swiper-button-prev" aria-label="Produk serupa sebelumnya"></div>
          </div>
        <?php endif; ?>
      </section>

      <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" aria-labelledby="recommendations-title">
        <h3 id="recommendations-title" class="h4 mb-3">Rekomendasi Untuk Anda</h3>
        <?php if (empty($recommendations)): ?>
          <p class="text-muted mb-0">Belum ada rekomendasi produk lain.</p>
        <?php else: ?>
          <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($recommendations as $item): ?>
              <div class="col">
                <div class="card h-100 border-0 shadow-sm">
                  <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>" class="text-decoration-none text-dark">
                    <img src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="card-img-top recommendation-product-image" alt="<?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" loading="lazy">
                    <div class="card-body pb-2">
                      <h4 class="h6 mb-2 product-suggestion-name"><?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h4>
                      <div class="fw-semibold text-success">Rp<?= number_format((float)$item['harga'], 0, ',', '.') ?></div>
                    </div>
                  </a>
                  <div class="px-3 pb-3 mt-auto">
                    <button type="button" class="btn btn-sm btn-success w-100 btn-add-recommendation" data-id="<?= (int)$item['furniture_id'] ?>">
                      <i class="fa fa-cart-plus" aria-hidden="true"></i> + Keranjang
                    </button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</div>
<style>
.product-detail-container {
  background: #fff;
  border-radius: 24px;
  box-shadow: 0 4px 32px #0001;
}
.detail-img-wrap {
  background:#fff;border-radius:12px;box-shadow:0 2px 12px #0001;padding:1rem;
}
/* Tambahan padding pada tab deskripsi agar teks tidak menempel ke border */
.tab-content {
  padding: 1rem !important;
  background: #fff;
  border-radius: 0 0 16px 16px;
  min-height: 100px;
}
.tab-pane {
  padding: 0 !important;
}
/* Sticky kanan agar selalu di atas header saat scroll */
.detail-kanan-sticky {
  position: sticky;
  top: 72px; /* sesuaikan dengan tinggi header/navbar */
  z-index: 20;
}
@media (max-width: 991px) {
  .detail-kanan-sticky {
    position: static;
  }
}
@media (max-width: 900px) {
  .product-detail-container, .detail-kanan-sticky {margin-bottom: 2rem;}
}
.breadcrumb a { color: #a48ad4; text-decoration: none; }
.breadcrumb-item.active { color: #222; font-weight: 600; }
.product-review-summary { line-height: 1.5; }
.product-review-item {
  border-top: 1px solid #eee;
  padding-top: 1rem;
}
.similar-products-carousel {
  position: relative;
  width: 100%;
  max-width: 100%;
  min-width: 0;
  overflow: hidden;
}
.similar-products-carousel .swiper-wrapper { display: flex; align-items: stretch; }
.similar-products-carousel .swiper-slide { height: auto; }
.similar-products-carousel .similar-product-card { width: 100%; }
.similar-product-card img,
.recommendation-product-image {
  width: 100%;
  height: 150px;
  object-fit: cover;
}
.product-suggestion-name {
  min-height: 2.5rem;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}
@media (max-width: 575px) {
  .similar-product-card { flex-basis: 185px; }
}
</style>
<script>
// Qty plus/minus
const qtyInput = document.getElementById('jumlah');
document.getElementById('qty-minus').onclick = function(e){ e.preventDefault(); if(qtyInput.value>1) qtyInput.value--; updateSubtotal(); syncBeli(); };
document.getElementById('qty-plus').onclick = function(e){ e.preventDefault(); if(qtyInput.value<<?= (int)$f['stok'] ?>) qtyInput.value++; updateSubtotal(); syncBeli(); };
qtyInput.addEventListener('input', function(){ updateSubtotal(); syncBeli(); });
function updateSubtotal(){
  let harga = <?= (int)$f['harga'] ?>;
  let qty = parseInt(qtyInput.value)||1;
  document.getElementById('subtotal').innerText = 'Rp'+(harga*qty).toLocaleString('id-ID');
}
function syncBeli(){
  document.getElementById('jumlah-beli').value = qtyInput.value;
  document.getElementById('catatan-beli').value = document.getElementById('catatan').value;
}
document.getElementById('catatan').addEventListener('input', syncBeli);
updateSubtotal();
syncBeli();
// Toggle deskripsi lebih banyak/sedikit
const btnToggleDesc = document.getElementById('toggle-desc');
if(btnToggleDesc){
  btnToggleDesc.addEventListener('click', function(){
    const shortDiv = document.getElementById('desc-short');
    const fullDiv = document.getElementById('desc-full');
    if(shortDiv.style.display !== 'none'){
      shortDiv.style.display = 'none';
      fullDiv.style.display = 'block';
      btnToggleDesc.innerText = 'Tampilkan Lebih Sedikit';
    }else{
      shortDiv.style.display = 'block';
      fullDiv.style.display = 'none';
      btnToggleDesc.innerText = 'Tampilkan Lebih Banyak';
    }
  });
}
// Tambah ke keranjang via AJAX
const formKeranjang = document.getElementById('form-keranjang');
if(formKeranjang){
  formKeranjang.addEventListener('submit', async function(e){
    e.preventDefault();
    const form = this;
    const data = new FormData(form);
    const btn = form.querySelector('button[type=submit]');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menambah...';
    try {
      const res = await fetch('/Arunika/controller/keranjang_add_ajax.php', {
        method: 'POST',
        body: data
      });
      const json = await res.json();
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-shopping-cart"></i> + Keranjang';
      if(json.success){
        alert(json.message); // Ganti dengan toast jika ada
        form.jumlah.value = 1;
        updateSubtotal();
      }else{
        alert(json.message); // Ganti dengan toast jika ada
      }
    } catch(err){
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-shopping-cart"></i> + Keranjang';
      alert('Terjadi kesalahan. Coba lagi.');
    }
  });
}

document.querySelectorAll('.btn-add-recommendation').forEach(function(button){
  button.addEventListener('click', async function(){
    button.disabled = true;
    try {
      const data = new FormData();
      data.append('furniture_id', button.dataset.id);
      data.append('jumlah', '1');
      const response = await fetch('/Arunika/controller/keranjang_add_ajax.php', {
        method: 'POST',
        body: data
      });
      const result = await response.json();
      alert(result.message || 'Produk telah diproses.');
    } catch (error) {
      alert('Tidak dapat menambahkan produk ke keranjang. Silakan coba lagi.');
    } finally {
      button.disabled = false;
    }
  });
});
</script>
<?php if (!empty($similarItems)): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css">
<script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
<script>
new Swiper('.similar-products-carousel', {
  slidesPerView: 1,
  spaceBetween: 8,
  grabCursor: true,
  navigation: {
    nextEl: '.similar-products-carousel .swiper-button-next',
    prevEl: '.similar-products-carousel .swiper-button-prev'
  },
  breakpoints: {
    600: { slidesPerView: 2 },
    900: { slidesPerView: 3 },
    1200: { slidesPerView: 4 },
    1500: { slidesPerView: 5 }
  }
});
</script>
<?php endif; ?>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php'; 