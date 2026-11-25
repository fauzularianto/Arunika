<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
$user_id = $_SESSION['user_id'];
$userDashboardSection = 'cart';
// Ambil data keranjang user
$q = $conn->query("SELECT k.*, f.nama_furniture, f.gambar_furniture, f.harga, f.stok FROM keranjang k JOIN furniture f ON k.furniture_id = f.furniture_id WHERE k.user_id = $user_id");
$cart = [];
while ($row = $q->fetch_assoc()) {
    $cart[] = $row;
}
// Ambil 16 produk random untuk rekomendasi
$rekom = [];
$rq = $conn->query("SELECT * FROM furniture WHERE is_active=1 ORDER BY RAND() LIMIT 16");
while ($row = $rq->fetch_assoc()) {
    $rekom[] = $row;
}
ob_start();
?>
<div class="container-fluid px-4 px-xl-5 py-4 cart-page">
  <div class="row g-4">
    <div class="col-lg-8 mb-4">
      <h2 class="mb-3">Keranjang</h2>
      <?php if (isset($_SESSION['message'])): ?>
        <div id="toast-msg" class="toast align-items-center text-bg-<?= $_SESSION['message_type'] ?? 'info' ?> border-0 position-fixed top-0 end-0 m-4 show" role="alert" aria-live="assertive" aria-atomic="true" style="z-index:9999; min-width:280px;">
          <div class="d-flex">
            <div class="toast-body">
              <?= $_SESSION['message'] ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
          </div>
        </div>
        <script>
          setTimeout(function(){
            var toast = document.getElementById('toast-msg');
            if(toast){ toast.classList.remove('show'); toast.classList.add('fade'); setTimeout(()=>toast.remove(), 500); }
          }, 2500);
        </script>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
      <?php endif; ?>
      <div class="card p-3 mb-3">
        <div class="d-flex align-items-center mb-2">
          <input type="checkbox" id="select-all" class="form-check-input me-2">
          <label for="select-all" class="form-label mb-0">Pilih Semua (<?= count($cart) ?>)</label>
        </div>
        <div id="cart-list">
          <?php if (empty($cart)): ?>
            <div class="alert alert-info">Keranjang kosong.</div>
          <?php else: ?>
            <?php foreach ($cart as $item): ?>
              <div class="cart-item d-flex align-items-center border-bottom py-3" data-id="<?= $item['keranjang_id'] ?>">
                <input type="checkbox" class="form-check-input cart-check me-3">
                <a href="/Arunika/view/user/product/detail.php?id=<?= (int)$item['furniture_id'] ?>" class="cart-furniture-link d-flex align-items-center flex-grow-1" style="text-decoration:none;color:inherit;min-width:0;">
                  <img src="/Arunika/assets/img/<?= htmlspecialchars($item['gambar_furniture'] ?? 'noimage.jpg') ?>" alt="<?= htmlspecialchars($item['nama_furniture']) ?>" style="width:96px; height:96px; object-fit:cover; border-radius:10px; margin-right:18px;">
                  <div class="flex-grow-1">
                    <div class="fw-bold mb-1 fs-6"><?= htmlspecialchars($item['nama_furniture']) ?></div>
                    <div class="text-muted mb-1" style="font-size:0.9rem;">Stok: <?= (int)$item['stok'] ?></div>
                  </div>
                </a>
                <div class="cart-item-actions d-grid ms-3">
                  <div class="cart-action-row">
                    <div class="text-end cart-price-stack">
                      <div class="fw-bold item-price" data-price="<?= $item['harga'] ?>">Rp<?= number_format($item['harga'],0,',','.') ?></div>
                      <?php if ($item['harga_satuan'] > $item['harga']): ?>
                        <div class="text-decoration-line-through text-muted small">Rp<?= number_format($item['harga_satuan'],0,',','.') ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="cart-action-row qty-row">
                    <form method="post" action="/Arunika/controller/keranjang_update.php" class="qty-controls d-none d-flex align-items-center gap-2">
                      <input type="hidden" name="keranjang_id" value="<?= $item['keranjang_id'] ?>">
                      <button type="button" data-action="minus" class="btn btn-outline-secondary btn-sm qty-minus">-</button>
                      <input type="text" name="jumlah" class="form-control form-control-sm text-center item-qty" value="<?= $item['jumlah'] ?>" style="width:48px;" readonly>
                      <button type="button" data-action="plus" class="btn btn-outline-secondary btn-sm qty-plus">+</button>
                    </form>
                  </div>
                  <button type="button" class="btn btn-delete" data-id="<?= $item['keranjang_id'] ?>" title="Hapus" aria-label="Hapus barang">
                    <i class="fa fa-trash"></i>
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <!-- Section Rekomendasi Untukmu -->
      <div class="card p-3 mb-3 mt-4">
        <h4 class="mb-3">Rekomendasi Untukmu</h4>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-3">
          <?php foreach ($rekom as $r): ?>
            <div class="col">
              <div class="card h-100 shadow-sm border-0">
                <a href="/Arunika/view/user/product/detail.php?id=<?= $r['furniture_id'] ?>" style="text-decoration:none; color:inherit;">
                  <img src="/Arunika/assets/img/<?= htmlspecialchars($r['gambar_furniture'] ?? 'noimage.jpg') ?>" class="card-img-top" alt="<?= htmlspecialchars($r['nama_furniture']) ?>" style="height:140px;object-fit:cover;">
                  <div class="fw-bold mb-1 text-center" style="font-size:1rem;min-height:38px;">
                    <?= htmlspecialchars($r['nama_furniture']) ?>
                  </div>
                </a>
                <div class="card-body d-flex flex-column">
                  <div class="mb-2 text-muted text-center" style="font-size:0.95rem;">Rp<?= number_format($r['harga'],0,',','.') ?></div>
                  <button type="button" class="btn btn-sm btn-success w-100 mt-auto btn-rekom-add" data-id="<?= $r['furniture_id'] ?>"><i class="fa fa-cart-plus"></i> + Keranjang</button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="cart-summary card p-3 sticky-top" style="top:120px;">
        <h5 class="mb-3">Ringkasan belanja</h5>
        <div class="d-flex justify-content-between mb-2">
          <span>Total</span>
          <span id="cart-total" class="fw-bold">Rp0</span>
        </div>
        <div id="cart-info-promo" class="alert alert-info py-2 small mb-3">Pilih barang dulu sebelum pakai promo</div>
        <form id="checkout-form" method="post" action="/Arunika/view/user/cart/checkout.php">
          <input type="hidden" name="keranjang_ids" id="keranjang-ids">
          <button type="submit" class="btn btn-success w-100" id="checkout-btn" disabled>Beli</button>
        </form>
      </div>
    </div>
  </div>
</div>
<style>
.cart-page { max-width: 1600px; }
.cart-summary { margin-top: 52px; }
.cart-item { transition: background 0.2s; }
.cart-item:hover { background: #f7f7fa; }
.cart-item .cart-furniture-link { min-width: 0; }
.cart-item-actions {
  display: grid;
  grid-template-columns: 132px 58px;
  grid-template-rows: 58px 58px;
  width: 190px;
  flex-shrink: 0;
}
.cart-action-row {
  grid-column: 1;
  width: 132px;
  height: 58px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0;
  padding: 0;
}
.cart-action-row.qty-row { grid-row: 2; }
.cart-price-stack { width: 100%; height: 58px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; margin: 0; padding: 0; }
.item-price { font-size: 1rem; line-height: 1.2; }
.qty-controls { width: 132px; height: 58px; justify-content: center; flex-shrink: 0; }
.btn-delete {
  width: 58px;
  height: 116px;
  grid-column: 2;
  grid-row: 1 / 3;
  padding: 0;
  border: none;
  border-radius: 0;
  color: #dc3545;
  opacity: 0.25;
  background: transparent;
  transition: opacity 0.2s ease, color 0.2s ease;
}
.btn-delete i { font-size: 1.25rem; }
.btn-delete:hover,
.btn-delete:focus-visible {
  opacity: 1;
  background: transparent;
  color: #dc3545;
}
/* Grid rekomendasi agar lebar sama dengan keranjang */
.card .row-cols-md-4 { margin-left: 0; margin-right: 0; }
.card .col { padding-left: 0.5rem; padding-right: 0.5rem; }
/* Card rekomendasi: gambar, nama, harga, tombol urut dan tombol selalu di bawah */
.card-body { display: flex; flex-direction: column; justify-content: flex-start; padding-bottom: 1rem; }
.btn-rekom-add { margin-top: auto; }
@media (max-width: 991px) {
  .cart-summary { margin-top: 0; }
  .card .row-cols-md-4 { row-gap: 1rem; }
}
@media (max-width: 600px) {
  .cart-item { flex-direction: column; align-items: flex-start !important; }
  .cart-item img { margin-bottom: 8px; }
  .cart-item-actions { width: 190px; margin-left: 0 !important; justify-self: flex-end; }
}
</style>
<script>
// Checklist logic
const selectAll = document.getElementById('select-all');
const cartChecks = document.querySelectorAll('.cart-check');
const cartList = document.getElementById('cart-list');
const cartTotal = document.getElementById('cart-total');
const checkoutBtn = document.getElementById('checkout-btn');
function updateTotal() {
  let total = 0;
  let checked = 0;
  document.querySelectorAll('.cart-check').forEach((cb, i) => {
    if (cb.checked) {
      const item = cb.closest('.cart-item');
      const price = parseInt(item.querySelector('.item-price').dataset.price);
      const qty = parseInt(item.querySelector('.item-qty').value);
      total += price * qty;
      checked++;
    }
  });
  cartTotal.innerText = 'Rp' + total.toLocaleString('id-ID');
  checkoutBtn.disabled = (checked === 0);
}

// Update label jumlah jenis barang
function updateJenisBarangLabel() {
  const jenis = document.querySelectorAll('.cart-item').length;
  const label = document.querySelector('label[for="select-all"]');
  if(label) label.innerHTML = `Pilih Semua (${jenis})`;
}

selectAll && selectAll.addEventListener('change', function() {
  document.querySelectorAll('.cart-check').forEach(cb => cb.checked = this.checked);
  updateQuantityControls();
  updateTotal();
});

function updateQuantityControls() {
  document.querySelectorAll('.cart-item').forEach(item => {
    const checkbox = item.querySelector('.cart-check');
    const controls = item.querySelector('.qty-controls');
    if (controls) {
      controls.classList.toggle('d-none', !checkbox.checked);
    }
  });
}

// Attach event handler checklist per-item (dan update label) setelah setiap refresh
function attachChecklistEvents() {
  document.querySelectorAll('.cart-check').forEach(cb => {
    cb.addEventListener('change', function() {
      let all = document.querySelectorAll('.cart-check').length;
      let checked = document.querySelectorAll('.cart-check:checked').length;
      selectAll.checked = (all === checked);
      updateQuantityControls();
      updateTotal();
      updateCheckoutIds();
    });
  });
  updateJenisBarangLabel();
}

// Inisialisasi total dan checklist event
updateTotal();
attachChecklistEvents();
updateQuantityControls();
updateCheckoutIds();

// --- AJAX KERANJANG ---
function showToast(msg, type='success') {
  let toast = document.createElement('div');
  toast.className = `toast align-items-center text-bg-${type} border-0 position-fixed top-0 end-0 m-4 show`;
  toast.style.zIndex = 9999; toast.style.minWidth = '280px';
  toast.innerHTML = `<div class='d-flex'><div class='toast-body'>${msg}</div><button type='button' class='btn-close btn-close-white me-2 m-auto' data-bs-dismiss='toast'></button></div>`;
  document.body.appendChild(toast);
  setTimeout(()=>{toast.classList.remove('show');toast.classList.add('fade');setTimeout(()=>toast.remove(),500);}, 2500);
}
// Event delegation untuk qty plus/minus & delete
cartList.addEventListener('click', async function(e) {
  // Qty plus/minus
  if (e.target.closest('.qty-minus') || e.target.closest('.qty-plus')) {
    const btn = e.target.closest('button');
    const form = btn.closest('form');
    const keranjang_id = form.querySelector('[name=keranjang_id]').value;
    const action = btn.dataset.action;
    btn.disabled = true;
    let res = await fetch('/Arunika/controller/keranjang_update_ajax.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: `keranjang_id=${keranjang_id}&action=${action}`
    });
    let data = await res.json();
    btn.disabled = false;
    if(data.success){
      let qtyInput = form.querySelector('.item-qty');
      qtyInput.value = data.jumlah;
      updateTotal();
      attachChecklistEvents();
      updateQuantityControls();
    }
  }
  // Hapus item
  if (e.target.closest('.btn-delete')) {
    const btn = e.target.closest('.btn-delete');
    openDeleteModal(btn.dataset.id, btn);
  }
});
let pendingDeleteButton = null;
let pendingDeleteId = null;

function openDeleteModal(keranjangId, button) {
  pendingDeleteId = keranjangId;
  pendingDeleteButton = button;
  const modal = new bootstrap.Modal(document.getElementById('deleteCartModal'));
  modal.show();
}

const confirmDeleteCart = document.getElementById('confirm-delete-cart');
confirmDeleteCart && confirmDeleteCart.addEventListener('click', async function() {
  if (!pendingDeleteId) return;
  const btn = pendingDeleteButton;
  btn.disabled = true;
  try {
    let res = await fetch('/Arunika/controller/keranjang_delete_ajax.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: `keranjang_id=${pendingDeleteId}`
    });
    let data = await res.json();
    btn.disabled = false;
    if(data.success){
      btn.closest('.cart-item').remove();
      updateTotal();
      attachChecklistEvents();
      updateQuantityControls();
      // Tambahan: jika sudah tidak ada cart-item, tampilkan pesan keranjang kosong
      if(document.querySelectorAll('.cart-item').length === 0) {
        cartList.innerHTML = '<div class="alert alert-info">Keranjang kosong.</div>';
        cartTotal.innerText = 'Rp0';
        checkoutBtn.disabled = true;
      }
    }
  } finally {
    bootstrap.Modal.getInstance(document.getElementById('deleteCartModal')).hide();
    pendingDeleteId = null;
    pendingDeleteButton = null;
  }
});
// Tambah dari rekomendasi
const rekomBtns = document.querySelectorAll('.btn-rekom-add');
rekomBtns.forEach(btn => {
  btn.addEventListener('click', async function(){
    btn.disabled = true;
    let id = btn.dataset.id;
    let res = await fetch('/Arunika/controller/keranjang_add_ajax.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: `furniture_id=${id}&jumlah=1`
    });
    let data = await res.json();
    btn.disabled = false;
    showToast(data.message, data.success ? 'success' : 'danger');
    if(data.success){
      // Fetch ulang isi keranjang dan update DOM
      let cartRes = await fetch('/Arunika/controller/keranjang_list_ajax.php');
      let cartHtml = await cartRes.text();
      cartList.innerHTML = cartHtml;
      updateTotal();
      attachChecklistEvents();
      updateQuantityControls();
      updateCheckoutIds();
    }
  });
});

function getCheckedKeranjangIds() {
  let ids = [];
  document.querySelectorAll('.cart-check:checked').forEach(cb => {
    const item = cb.closest('.cart-item');
    if(item) ids.push(item.getAttribute('data-id'));
  });
  return ids;
}
// Update hidden input setiap kali checklist berubah
function updateCheckoutIds() {
  const ids = getCheckedKeranjangIds();
  document.getElementById('keranjang-ids').value = ids.join(',');
}
document.querySelectorAll('.cart-check').forEach(cb => {
  cb.addEventListener('change', updateCheckoutIds);
});
selectAll && selectAll.addEventListener('change', updateCheckoutIds);
// Juga update saat halaman load
updateCheckoutIds();
// Validasi sebelum submit
const checkoutForm = document.getElementById('checkout-form');
checkoutForm && checkoutForm.addEventListener('submit', function(e){
  if(!document.getElementById('keranjang-ids').value) {
    e.preventDefault();
    alert('Pilih minimal 1 barang untuk checkout!');
  }
});
</script>
<div class="modal fade" id="deleteCartModal" tabindex="-1" aria-labelledby="deleteCartModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="deleteCartModalLabel">Hapus barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Batal"></button>
      </div>
      <div class="modal-body">Apakah Anda yakin ingin menghapus barang ini dari keranjang?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirm-delete-cart">Hapus</button>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php'; 