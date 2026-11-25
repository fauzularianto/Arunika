<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (!isset($title)) {
    $title = 'Default Title';
}
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/layout/header.php';
?>
<!-- CONTENT -->
<div id="content">
    <?php if (isset($content)) { ?>
        <?php if (!empty($userDashboardSection)): ?>
            <div class="user-dashboard-layout">
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/layout/dashboard_sidebar.php'; ?>
                <main class="user-dashboard-content"><?= $content ?></main>
            </div>
        <?php else: ?>
            <?= $content ?>
        <?php endif; ?>
    <?php } else { echo '<div style="color:red">Konten tidak ditemukan (variabel $content kosong)</div>'; } ?>
</div>
<?php if (!empty($userDashboardSection)): ?>
<style>
.user-dashboard-layout {
    display: grid;
    grid-template-columns: minmax(220px, 270px) minmax(0, 1fr);
    gap: 1.5rem;
    align-items: start;
    width: min(1440px, calc(100% - 2rem));
    margin: 2rem auto;
}
.user-dashboard-sidebar {
    align-self: start;
    background: #fff;
    border: 1px solid #eee8f4;
    border-radius: 1rem;
    box-shadow: 0 .4rem 1.5rem #3326420d;
    padding: 1rem;
}
.user-dashboard-sidebar h2 {
    color: #382d4c;
    font-size: 1rem;
    font-weight: 700;
    margin: 0 0 .75rem;
}
.user-dashboard-sidebar details + details { border-top: 1px solid #eee8f4; margin-top: .5rem; padding-top: .5rem; }
.user-dashboard-sidebar summary {
    color: #382d4c;
    cursor: pointer;
    font-weight: 700;
    list-style: none;
    padding: .65rem .5rem;
}
.user-dashboard-sidebar summary::-webkit-details-marker { display: none; }
.user-dashboard-sidebar summary::after { content: "+"; float: right; color: #8d78b2; }
.user-dashboard-sidebar details[open] summary::after { content: "−"; }
.user-dashboard-sidebar .dashboard-nav-links { display: grid; gap: .25rem; padding: 0 0 .4rem .7rem; }
.user-dashboard-sidebar a {
    border-radius: .6rem;
    color: #675f70;
    display: block;
    padding: .55rem .65rem;
    text-decoration: none;
}
.user-dashboard-sidebar a:hover,
.user-dashboard-sidebar a.active { background: #f1ebf8; color: #6a538b; }
.user-dashboard-content { min-width: 0; }
.user-dashboard-content > .container,
.user-dashboard-content > .container-fluid { max-width: 100%; }
@media (max-width: 767.98px) {
    .user-dashboard-layout { grid-template-columns: 1fr; gap: 1rem; margin: 1rem auto; }
    .user-dashboard-sidebar { padding: .75rem; }
}
</style>
<?php endif; ?>
<!-- END CONTENT -->
<?php include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/layout/footer.php'; ?>
</body>
</html>