<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';

$promo = [];
$query = "SELECT f.furniture_id, f.nama_furniture, f.gambar_furniture, f.harga,
                 k.kategori_id, k.nama_kategori, d.tipe, d.nilai, d.keterangan,
                 d.tanggal_selesai,
                 COALESCE(f.harga_asli, f.harga) AS harga_lama,
                 f.harga AS harga_promo,
                 CASE
                     WHEN d.tipe = 'persen' THEN d.nilai
                     ELSE (d.nilai / NULLIF(f.harga, 0)) * 100
                 END AS diskon_persen
          FROM furniture f
          JOIN kategori k ON f.kategori_id = k.kategori_id
          JOIN diskon d ON f.furniture_id = d.furniture_id
          WHERE f.is_active = 1
            AND d.is_active = 1
            AND NOW() BETWEEN d.tanggal_mulai AND d.tanggal_selesai
          ORDER BY d.tanggal_selesai ASC, f.nama_furniture ASC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $promo[] = $row;
}

$promoHampirHabis = array_slice($promo, 0, 6);
$kategoriPromo = [];
foreach ($promo as $item) {
    $kategoriPromo[(int)$item['kategori_id']] = $item['nama_kategori'];
}

ob_start();
?>
<main class="promo-page">
  <section class="promo-ending-section" aria-labelledby="promo-ending-title">
    <div class="container py-5">
      <div class="promo-heading text-center mb-4">
        <span class="promo-eyebrow"><i class="fa fa-bolt" aria-hidden="true"></i> Jangan sampai terlewat</span>
        <h1 id="promo-ending-title">Promo Segera Berakhir</h1>
        <p>Manfaatkan penawaran yang masa promonya paling dekat berakhir.</p>
      </div>

      <?php if (empty($promoHampirHabis)): ?>
        <div class="alert alert-info text-center mb-0">Belum ada promo aktif saat ini.</div>
      <?php else: ?>
        <div class="promo-ending-carousel swiper" aria-label="Promo yang segera berakhir">
          <div class="swiper-wrapper">
            <?php foreach ($promoHampirHabis as $item): ?>
              <div class="swiper-slide">
                <article class="promo-ending-card">
                  <img
                    src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    loading="lazy"
                  >
                  <div class="promo-ending-info">
                    <span class="promo-category"><?= htmlspecialchars($item['nama_kategori'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <h2><?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <p class="promo-expiry"><i class="fa-regular fa-clock" aria-hidden="true"></i> Berakhir <?= date('d/m/Y H:i', strtotime($item['tanggal_selesai'])) ?></p>
                    <span class="promo-discount">
                      <?php if ($item['tipe'] === 'persen'): ?>
                        Diskon <?= number_format((float)$item['diskon_persen'], 0) ?>%
                      <?php else: ?>
                        Hemat Rp<?= number_format((float)$item['nilai'], 0, ',', '.') ?>
                      <?php endif; ?>
                    </span>
                    <div class="promo-prices">
                      <span class="promo-old-price">Rp<?= number_format((float)$item['harga_lama'], 0, ',', '.') ?></span>
                      <strong>Rp<?= number_format((float)$item['harga_promo'], 0, ',', '.') ?></strong>
                    </div>
                    <?php if (!empty($item['keterangan'])): ?>
                      <p class="promo-description"><?= htmlspecialchars($item['keterangan'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <a class="btn btn-promo" href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>&promo=1">Lihat Promo</a>
                  </div>
                </article>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="swiper-button-next" aria-label="Promo berikutnya"></div>
          <div class="swiper-button-prev" aria-label="Promo sebelumnya"></div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="promo-list-section" aria-labelledby="promo-list-title">
    <div class="container py-5">
      <div class="text-center mb-4">
        <span class="promo-eyebrow">Pilihan untuk rumah Anda</span>
        <h2 id="promo-list-title">Semua Promo</h2>
        <p class="text-muted mb-0">Jelajahi promo furniture berdasarkan kategori.</p>
      </div>

      <?php if (empty($promo)): ?>
        <div class="alert alert-light border text-center">Belum ada barang dengan promo aktif.</div>
      <?php else: ?>
        <div class="promo-category-filters d-flex flex-wrap justify-content-center gap-2 mb-4" role="group" aria-label="Filter kategori promo">
          <button type="button" class="btn promo-filter active" data-promo-filter="all" aria-pressed="true">Semua</button>
          <?php foreach ($kategoriPromo as $kategoriId => $namaKategori): ?>
            <button type="button" class="btn promo-filter" data-promo-filter="<?= (int)$kategoriId ?>" aria-pressed="false">
              <?= htmlspecialchars($namaKategori, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="row g-4" id="promo-product-list">
          <?php foreach ($promo as $item): ?>
            <div class="col-12 col-sm-6 col-lg-4 promo-product-item" data-promo-category="<?= (int)$item['kategori_id'] ?>">
              <article class="card promo-product-card h-100">
                <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>&promo=1" class="promo-product-image-link">
                  <img
                    src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?: 'noimage.jpg', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    class="card-img-top"
                    alt="<?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    loading="lazy"
                  >
                </a>
                <div class="card-body d-flex flex-column">
                  <span class="promo-category align-self-start"><?= htmlspecialchars($item['nama_kategori'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                  <h3 class="h5 mt-2"><?= htmlspecialchars($item['nama_furniture'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                  <div class="mb-2">
                    <span class="promo-discount">
                      <?php if ($item['tipe'] === 'persen'): ?>
                        Diskon <?= number_format((float)$item['diskon_persen'], 0) ?>%
                      <?php else: ?>
                        Hemat Rp<?= number_format((float)$item['nilai'], 0, ',', '.') ?>
                      <?php endif; ?>
                    </span>
                  </div>
                  <div class="promo-prices mt-auto">
                    <span class="promo-old-price">Rp<?= number_format((float)$item['harga_lama'], 0, ',', '.') ?></span>
                    <strong>Rp<?= number_format((float)$item['harga_promo'], 0, ',', '.') ?></strong>
                  </div>
                  <p class="promo-expiry mt-2 mb-3"><i class="fa-regular fa-clock" aria-hidden="true"></i> Berakhir <?= date('d/m/Y H:i', strtotime($item['tanggal_selesai'])) ?></p>
                  <a class="btn btn-promo w-100 mt-auto" href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>&promo=1">Lihat Produk</a>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="alert alert-light border text-center mt-3" id="promo-filter-empty" hidden>Tidak ada promo untuk kategori ini.</p>
      <?php endif; ?>
    </div>
  </section>
</main>

<style>
.promo-page { background: #fff; }
.promo-ending-section { background: linear-gradient(135deg, #f8e9e8 0%, #f1eafb 100%); }
.promo-heading h1,
#promo-list-title { color: #382d4c; font-weight: 750; }
.promo-heading p { color: #655b6b; margin: 0; }
.promo-eyebrow {
  display: inline-block;
  color: #a44f76;
  font-size: .9rem;
  font-weight: 700;
  letter-spacing: .04em;
  margin-bottom: .6rem;
  text-transform: uppercase;
}
.promo-ending-carousel { position: relative; width: 100%; min-width: 0; overflow: hidden; }
.promo-ending-carousel .swiper-wrapper { align-items: stretch; }
.promo-ending-carousel .swiper-slide { height: auto; }
.promo-ending-card {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  min-height: 340px;
  overflow: hidden;
  background: #fff;
  border-radius: 1.25rem;
  box-shadow: 0 1rem 2.5rem #382d4c1a;
}
.promo-ending-card > img { width: 100%; height: 100%; min-height: 340px; object-fit: cover; }
.promo-ending-info { align-self: center; padding: 2rem clamp(1.25rem, 4vw, 3.5rem); }
.promo-ending-info h2 { color: #382d4c; font-size: clamp(1.5rem, 3vw, 2.2rem); font-weight: 700; margin: .75rem 0; }
.promo-category {
  display: inline-block;
  color: #6a538b;
  background: #f0eafa;
  border-radius: 999px;
  font-size: .8rem;
  font-weight: 600;
  padding: .35rem .75rem;
}
.promo-expiry { color: #716977; font-size: .9rem; }
.promo-discount {
  display: inline-block;
  background: #e85d75;
  border-radius: .45rem;
  color: #fff;
  font-size: .9rem;
  font-weight: 700;
  padding: .35rem .7rem;
}
.promo-prices { display: flex; flex-direction: column; gap: .1rem; margin: .75rem 0; }
.promo-old-price { color: #928b97; font-size: .95rem; text-decoration: line-through; }
.promo-prices strong { color: #332642; font-size: 1.45rem; }
.promo-description { color: #716977; margin: .5rem 0 1rem; }
.btn-promo { background: #a48ad4; border: 0; color: #fff; font-weight: 600; }
.btn-promo:hover, .btn-promo:focus { background: #8969c0; color: #fff; }
.promo-ending-carousel .swiper-button-next,
.promo-ending-carousel .swiper-button-prev {
  width: 2.7rem;
  height: 2.7rem;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 .25rem .75rem #0002;
}
.promo-ending-carousel .swiper-button-next::after,
.promo-ending-carousel .swiper-button-prev::after { color: #6a538b; font-size: 1rem; font-weight: 800; }
.promo-list-section { background: #fff; }
.promo-filter { background: #fff; border: 1px solid #d8cde8; border-radius: 999px; color: #655779; }
.promo-filter:hover, .promo-filter.active { background: #a48ad4; border-color: #a48ad4; color: #fff; }
.promo-product-card { border: 1px solid #eee8f4; border-radius: 1rem; overflow: hidden; transition: transform .2s, box-shadow .2s; }
.promo-product-card:hover { box-shadow: 0 .75rem 1.75rem #382d4c1a; transform: translateY(-3px); }
.promo-product-image-link { display: block; overflow: hidden; }
.promo-product-image-link img { height: 230px; object-fit: cover; }
.promo-product-card h3 { color: #382d4c; font-weight: 650; }
@media (max-width: 767.98px) {
  .promo-ending-card { grid-template-columns: 1fr; }
  .promo-ending-card > img { height: 230px; min-height: 230px; }
  .promo-ending-info { padding: 1.4rem; }
  .promo-ending-carousel .swiper-button-next,
  .promo-ending-carousel .swiper-button-prev { width: 2.2rem; height: 2.2rem; }
}
</style>

<?php if (!empty($promoHampirHabis)): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css">
<script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
<script>
new Swiper('.promo-ending-carousel', {
  slidesPerView: 1,
  spaceBetween: 16,
  grabCursor: true,
  navigation: {
    nextEl: '.promo-ending-carousel .swiper-button-next',
    prevEl: '.promo-ending-carousel .swiper-button-prev'
  }
});
</script>
<?php endif; ?>

<?php if (!empty($kategoriPromo)): ?>
<script>
const promoFilters = document.querySelectorAll('[data-promo-filter]');
const promoItems = document.querySelectorAll('.promo-product-item');
const promoEmptyState = document.getElementById('promo-filter-empty');

promoFilters.forEach((filter) => {
  filter.addEventListener('click', () => {
    const categoryId = filter.dataset.promoFilter;
    let visibleItems = 0;

    promoFilters.forEach((button) => {
      const active = button === filter;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', String(active));
    });

    promoItems.forEach((item) => {
      const visible = categoryId === 'all' || item.dataset.promoCategory === categoryId;
      item.hidden = !visible;
      if (visible) visibleItems++;
    });

    promoEmptyState.hidden = visibleItems > 0;
  });
});
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php';
?>
