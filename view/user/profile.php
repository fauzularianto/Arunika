<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /Arunika/view/auth/login.php');
    exit();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/Arunika/config/connect.php';
$user_id = (int)$_SESSION['user_id'];
$userDashboardSection = 'settings';

$stmt = $conn->prepare('SELECT nama, email, alamat, foto, tanggal_daftar, no_hp FROM user WHERE user_id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($nama, $email, $alamat, $foto, $tanggal_daftar, $no_hp);
$stmt->fetch();
$stmt->close();

$foto_url = $foto
    ? '/Arunika/assets/img/profile/' . rawurlencode($foto)
    : 'https://ui-avatars.com/api/?name=' . urlencode($nama);

ob_start();
?>
<section class="profile-settings-page">
    <header class="profile-settings-heading">
        <div>
            <p class="profile-settings-eyebrow">Akun Saya</p>
            <h1>Pengaturan Profil</h1>
            <p class="text-muted mb-0">Perbarui informasi pribadi dan keamanan akun Anda.</p>
        </div>
        <a href="/Arunika/view/user/dashboard.php" class="btn btn-outline-secondary">Kembali ke Profil</a>
    </header>

    <form class="profile-settings-form" action="/Arunika/controller/user_update_profile.php" method="post" enctype="multipart/form-data">
        <section class="profile-photo-card">
            <img src="<?= htmlspecialchars($foto_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" id="foto-preview" alt="Foto Profil" class="profile-photo-preview">
            <div class="profile-photo-fields">
                <h2>Foto Profil</h2>
                <p class="text-muted">Gunakan foto JPG, JPEG, atau PNG untuk mengenali akun Anda.</p>
                <label for="foto-input" class="form-label">Pilih foto baru</label>
                <input type="file" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="form-control" id="foto-input">
            </div>
            <div class="profile-joined">
                <span class="text-muted">Terdaftar sejak</span>
                <strong><?= htmlspecialchars(date('d/m/Y', strtotime($tanggal_daftar)), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </section>

        <section class="profile-fields-card">
            <div class="profile-fields-heading">
                <h2>Informasi Pribadi</h2>
                <p class="text-muted mb-0">Pastikan data kontak Anda selalu terbaru.</p>
            </div>
            <div class="profile-fields-grid">
                <div class="profile-field">
                    <label for="nama" class="form-label">Nama</label>
                    <input type="text" class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($nama, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" autocomplete="name" required>
                </div>
                <div class="profile-field">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" autocomplete="email" required>
                </div>
                <div class="profile-field">
                    <label for="no_hp" class="form-label">Nomor HP</label>
                    <input type="tel" class="form-control" id="no_hp" name="no_hp" value="<?= htmlspecialchars($no_hp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="15" autocomplete="tel">
                </div>
                <div class="profile-field">
                    <label for="password" class="form-label">Password Baru</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" autocomplete="new-password" aria-describedby="password-help">
                    <div class="form-text" id="password-help">Kosongkan jika tidak ingin mengganti password.</div>
                </div>
                <div class="profile-field profile-field-wide">
                    <label for="alamat" class="form-label">Alamat</label>
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-2" id="btn-lokasi">
                        <i class="fa fa-map-marker-alt" aria-hidden="true"></i> Isi Alamat dari Lokasi Saya
                    </button>
                    <textarea class="form-control" id="alamat" name="alamat" rows="4" autocomplete="street-address"><?= htmlspecialchars($alamat, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                </div>
            </div>
            <div class="profile-form-actions">
                <a href="/Arunika/view/user/dashboard.php" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1" aria-hidden="true"></i> Simpan Perubahan</button>
            </div>
        </section>
    </form>
</section>

<style>
.profile-settings-page {
    min-height: max(420px, calc(100vh - 420px));
    width: 100%;
    color: #302b3a;
}
.profile-settings-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}
.profile-settings-heading h1 {
    color: #382d4c;
    font-size: clamp(1.7rem, 3vw, 2.2rem);
    font-weight: 750;
    margin: 0 0 .4rem;
}
.profile-settings-eyebrow {
    color: #8b70b5;
    font-size: .8rem;
    font-weight: 700;
    letter-spacing: .1em;
    margin-bottom: .35rem;
    text-transform: uppercase;
}
.profile-settings-form {
    display: grid;
    grid-template-columns: minmax(220px, .72fr) minmax(0, 1.8fr);
    gap: 1.25rem;
}
.profile-photo-card,
.profile-fields-card {
    background: #fff;
    border: 1px solid #eee8f4;
    border-radius: 1rem;
    box-shadow: 0 .4rem 1.5rem #3326420d;
    padding: clamp(1.1rem, 2.4vw, 1.75rem);
}
.profile-photo-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}
.profile-photo-preview {
    width: 132px;
    height: 132px;
    border: 4px solid #f1ebf8;
    border-radius: 50%;
    margin-bottom: 1rem;
    object-fit: cover;
}
.profile-photo-card h2,
.profile-fields-heading h2 {
    color: #382d4c;
    font-size: 1.15rem;
    font-weight: 700;
}
.profile-photo-card .form-control { text-align: left; }
.profile-joined {
    border-top: 1px solid #eee8f4;
    display: flex;
    flex-direction: column;
    gap: .25rem;
    margin-top: auto;
    padding-top: 1rem;
    width: 100%;
}
.profile-fields-card { display: flex; flex-direction: column; }
.profile-fields-heading {
    border-bottom: 1px solid #eee8f4;
    margin-bottom: 1.25rem;
    padding-bottom: 1rem;
}
.profile-fields-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.1rem 1.25rem;
}
.profile-field-wide { grid-column: 1 / -1; }
.profile-form-actions {
    border-top: 1px solid #eee8f4;
    display: flex;
    justify-content: flex-end;
    gap: .75rem;
    margin-top: auto;
    padding-top: 1.25rem;
}
@media (max-width: 900px) {
    .profile-settings-form { grid-template-columns: 1fr; }
    .profile-photo-card { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 1.25rem; text-align: left; }
    .profile-photo-preview { grid-row: span 2; margin-bottom: 0; }
    .profile-photo-card .profile-joined { grid-column: 1 / -1; }
}
@media (max-width: 575.98px) {
    .profile-settings-heading { flex-direction: column; }
    .profile-fields-grid { grid-template-columns: 1fr; }
    .profile-field-wide { grid-column: auto; }
    .profile-photo-card { display: flex; text-align: center; }
    .profile-photo-preview { margin-bottom: 1rem; }
    .profile-form-actions { flex-direction: column-reverse; }
    .profile-form-actions .btn { width: 100%; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('foto-input');
    const preview = document.getElementById('foto-preview');
    if (input && preview) {
        input.addEventListener('change', function() {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    preview.src = event.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        });
    }

    const addressInput = document.getElementById('alamat');
    const locationButton = document.getElementById('btn-lokasi');
    if (!addressInput || !locationButton) return;

    locationButton.addEventListener('click', function() {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung geolokasi.');
            return;
        }

        locationButton.disabled = true;
        locationButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Mengambil lokasi...';
        navigator.geolocation.getCurrentPosition(async function(position) {
            try {
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${position.coords.latitude}&lon=${position.coords.longitude}`);
                if (!response.ok) throw new Error('Layanan lokasi gagal merespons.');
                const data = await response.json();
                if (!data.display_name) throw new Error('Alamat tidak ditemukan dari koordinat.');
                addressInput.value = data.display_name;
            } catch (error) {
                alert(error.message || 'Gagal mendapatkan alamat dari lokasi.');
            } finally {
                locationButton.disabled = false;
                locationButton.innerHTML = '<i class="fa fa-map-marker-alt" aria-hidden="true"></i> Isi Alamat dari Lokasi Saya';
            }
        }, function(error) {
            alert('Gagal mendapatkan lokasi: ' + error.message);
            locationButton.disabled = false;
            locationButton.innerHTML = '<i class="fa fa-map-marker-alt" aria-hidden="true"></i> Isi Alamat dari Lokasi Saya';
        });
    });
});
</script>
<?php
$content = ob_get_clean();
include $_SERVER['DOCUMENT_ROOT'] . '/Arunika/view/user/master.php';
?>
