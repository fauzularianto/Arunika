<?php
$dashboardSection = $userDashboardSection ?? '';
$profileSections = ['profile', 'settings', 'wishlist'];
$purchaseSections = ['transactions', 'cart'];
$reviewSections = ['pending-reviews', 'reviews'];
?>
<aside class="user-dashboard-sidebar" aria-label="Navigasi dashboard">
  <h2>Dashboard Saya</h2>
  <details <?= in_array($dashboardSection, $profileSections, true) ? 'open' : '' ?>>
    <summary>Profil Saya</summary>
    <nav class="dashboard-nav-links" aria-label="Menu profil">
      <a href="/Arunika/view/user/dashboard.php" class="<?= $dashboardSection === 'profile' ? 'active' : '' ?>">Ringkasan Profil</a>
      <a href="/Arunika/view/user/profile.php" class="<?= $dashboardSection === 'settings' ? 'active' : '' ?>">Pengaturan</a>
      <a href="/Arunika/view/user/wishlist.php" class="<?= $dashboardSection === 'wishlist' ? 'active' : '' ?>">Wishlist</a>
    </nav>
  </details>
  <details <?= in_array($dashboardSection, $purchaseSections, true) ? 'open' : '' ?>>
    <summary>Pembelian</summary>
    <nav class="dashboard-nav-links" aria-label="Menu pembelian">
      <a href="/Arunika/view/user/order/index.php" class="<?= $dashboardSection === 'transactions' ? 'active' : '' ?>">Daftar Transaksi</a>
      <a href="/Arunika/view/user/cart/index.php" class="<?= $dashboardSection === 'cart' ? 'active' : '' ?>">Keranjang</a>
    </nav>
  </details>
  <details <?= in_array($dashboardSection, $reviewSections, true) ? 'open' : '' ?>>
    <summary>Ulasan</summary>
    <nav class="dashboard-nav-links" aria-label="Menu ulasan">
      <a href="/Arunika/view/user/review_pending.php" class="<?= $dashboardSection === 'pending-reviews' ? 'active' : '' ?>">Menunggu Diulas</a>
      <a href="/Arunika/view/user/reviews.php" class="<?= $dashboardSection === 'reviews' ? 'active' : '' ?>">Ulasan Saya</a>
    </nav>
  </details>
</aside>
