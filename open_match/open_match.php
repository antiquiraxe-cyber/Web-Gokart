<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

require '../koneksi.php';

$user_id = $_SESSION['id_user'];
$user_query = mysqli_query($koneksi, "SELECT * FROM users WHERE id = '$user_id'");
$user_logged = mysqli_fetch_assoc($user_query);

// Ambil filter tanggal (opsional)
$filter_tanggal = isset($_GET['tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['tanggal']) : '';

// Query Open Match yang tersedia
// Syarat: is_open_match=1, status=aktif, bukan milik user sendiri, masih ada slot
$where_tanggal = $filter_tanggal ? "AND b.tanggal_booking = '$filter_tanggal'" : '';

$open_query = mysqli_query($koneksi, "
    SELECT b.*, u.nama_lengkap, p.nama_paket, p.durasi_menit,
           (SELECT COUNT(*) FROM peserta_open_match pom WHERE pom.booking_id = b.id AND pom.status = 'bergabung') as jumlah_peserta
    FROM booking b
    JOIN users u ON b.user_id = u.id
    JOIN paket_bermain p ON b.paket_id = p.id
    WHERE b.is_open_match = 1 
      AND b.status = 'aktif'
      AND b.user_id != '$user_id'
      $where_tanggal
      AND (
          (b.tanggal_booking > CURDATE()) 
          OR (b.tanggal_booking = CURDATE() AND TIMEDIFF(b.jam_booking, CURTIME()) > '03:00:00')
      )
    HAVING jumlah_peserta < b.maks_slot_open
    ORDER BY b.tanggal_booking ASC, b.jam_booking ASC
");

// Query partisipasi user (Open Match yang sudah di-join)
$partisipasi_query = mysqli_query($koneksi, "
    SELECT b.*, u.nama_lengkap, p.nama_paket, p.durasi_menit, pom.waktu_bergabung, pom.id as partisipasi_id,
           (SELECT COUNT(*) FROM peserta_open_match pom2 WHERE pom2.booking_id = b.id AND pom2.status = 'bergabung') as jumlah_peserta
    FROM peserta_open_match pom
    JOIN booking b ON pom.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    JOIN paket_bermain p ON b.paket_id = p.id
    WHERE pom.user_id = '$user_id' AND pom.status = 'bergabung' AND b.status = 'aktif'
    ORDER BY b.tanggal_booking ASC, b.jam_booking ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoKart Racing - Open Match</title>
    <link rel="stylesheet" href="../booking/style1.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand"><h2>GoKart Racing</h2><p>Booking System</p></div>
            <ul class="nav-menu">
                <li><a href="../dashboard/dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="../booking/booking.php" class="nav-link">Booking</a></li>
                <li><a href="../open_match/open_match.php" class="nav-link active">Open Match</a></li>
                <li><a href="../riwayat booking/riwayat.php" class="nav-link">Riwayat Booking</a></li>
                <li><a href="../hasil_balapan/hasil_balapan.php" class="nav-link">Hasil Balapan</a></li>
                <li><a href="../leaderboard/leaderboard.php" class="nav-link">Leaderboard</a></li>
                <li><a href="../pembayaran/pembayaran.php" class="nav-link">Pembayaran</a></li>
                <li><a href="../Profil/profil.php" class="nav-link">Profil Saya</a></li>
            </ul>
        </div>
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                <p><strong><?= htmlspecialchars($user_logged['nama_lengkap']); ?></strong></p>
                <small><?= htmlspecialchars($user_logged['email']); ?></small>
            </div>
            <button class="logout-btn">Logout</button>
        </div>
    </aside>

    <main class="main">
        <header class="page-header">
            <h1>🏁 Open Match</h1>
            <p>Cari lawan tanding dan bergabung ke sesi balapan yang terbuka</p>
        </header>

        <!-- FILTER TANGGAL -->
        <section class="card filter-section">
            <form method="GET" class="filter-form">
                <label class="form-label" for="filterTanggal">Filter Tanggal:</label>
                <div style="display:flex;gap:10px;align-items:center;">
                    <input type="date" id="filterTanggal" name="tanggal" class="input-field" 
                           value="<?= htmlspecialchars($filter_tanggal); ?>" 
                           min="<?= date('Y-m-d'); ?>" style="max-width:250px;">
                    <button type="submit" class="btn btn-filter">🔍 Filter</button>
                    <?php if ($filter_tanggal): ?>
                        <a href="open_match.php" class="btn btn-secondary btn-filter">✕ Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- DAFTAR OPEN MATCH TERSEDIA -->
        <section class="open-match-section">
            <h2>🏎️ Sesi Open Match Tersedia</h2>
            <div class="open-match-grid">
                <?php if ($open_query && mysqli_num_rows($open_query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($open_query)): ?>
                        <?php 
                            $slot_terisi = $row['jumlah_peserta'];
                            $slot_total = $row['maks_slot_open'];
                            $slot_sisa = $slot_total - $slot_terisi;
                            $first_name_host = explode(' ', $row['nama_lengkap'])[0];
                            $tanggal_fmt = date('d M Y', strtotime($row['tanggal_booking']));
                            $jam_fmt = date('H:i', strtotime($row['jam_booking']));
                            
                            // Cek apakah user sudah pernah join booking ini
                            $cek_join = mysqli_query($koneksi, "SELECT id FROM peserta_open_match WHERE booking_id = '{$row['id']}' AND user_id = '$user_id' AND status = 'bergabung'");
                            $sudah_join = mysqli_num_rows($cek_join) > 0;
                        ?>
                        <div class="card open-match-card" id="match-card-<?= $row['id']; ?>">
                            <div class="match-header">
                                <div class="host-info">
                                    <div class="host-avatar"><?= strtoupper(substr($first_name_host, 0, 1)); ?></div>
                                    <div>
                                        <span class="host-name"><?= htmlspecialchars($first_name_host); ?></span>
                                        <span class="match-badge">HOST</span>
                                    </div>
                                </div>
                                <div class="slot-indicator">
                                    <span class="slot-filled"><?= ($row['jumlah_orang'] + $slot_terisi); ?></span>
                                    <span class="slot-separator">/</span>
                                    <span class="slot-total"><?= ($row['jumlah_orang'] + $slot_total); ?></span>
                                    <span class="slot-label">pemain</span>
                                </div>
                            </div>
                            
                            <div class="match-details">
                                <div class="detail-row">
                                    <span>📅</span>
                                    <span><?= $tanggal_fmt; ?></span>
                                </div>
                                <div class="detail-row">
                                    <span>⏰</span>
                                    <span><?= $jam_fmt; ?> WIB</span>
                                </div>
                                <div class="detail-row">
                                    <span>🏎️</span>
                                    <span><?= htmlspecialchars($row['nama_paket']); ?> (<?= $row['durasi_menit']; ?> menit)</span>
                                </div>
                                <div class="detail-row">
                                    <span>👥</span>
                                    <span>Slot tersisa: <strong><?= $slot_sisa; ?></strong></span>
                                </div>
                            </div>

                            <?php if (!empty($row['catatan_open_match'])): ?>
                                <div class="match-note">
                                    <span>💬</span>
                                    <em><?= htmlspecialchars($row['catatan_open_match']); ?></em>
                                </div>
                            <?php endif; ?>

                            <div class="match-action">
                                <?php if ($sudah_join): ?>
                                    <button class="btn btn-joined" disabled>✅ Sudah Bergabung</button>
                                <?php elseif ($slot_sisa > 0): ?>
                                    <button class="btn btn-join" onclick="gabungMatch(<?= $row['id']; ?>, this)">🏁 GABUNG MATCH</button>
                                <?php else: ?>
                                    <button class="btn btn-full" disabled>🔴 SLOT PENUH</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card empty-match">
                        <div class="empty-icon">🏁</div>
                        <h3>Belum Ada Open Match</h3>
                        <p>Belum ada sesi balapan terbuka saat ini. Coba lagi nanti atau buat booking dengan opsi Open Match!</p>
                        <a href="../booking/booking.php" class="btn" style="max-width:250px;margin:1rem auto 0;display:block;text-align:center;text-decoration:none;">Buat Booking Baru</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- PARTISIPASI SAYA -->
        <section class="open-match-section" style="margin-top:2rem;">
            <h2>🤝 Partisipasi Saya</h2>
            <div class="open-match-grid">
                <?php if ($partisipasi_query && mysqli_num_rows($partisipasi_query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($partisipasi_query)): ?>
                        <?php 
                            $first_name_host = explode(' ', $row['nama_lengkap'])[0];
                            $tanggal_fmt = date('d M Y', strtotime($row['tanggal_booking']));
                            $jam_fmt = date('H:i', strtotime($row['jam_booking']));
                        ?>
                        <div class="card open-match-card partisipasi-card" id="partisipasi-<?= $row['partisipasi_id']; ?>">
                            <div class="match-header">
                                <div class="host-info">
                                    <div class="host-avatar"><?= strtoupper(substr($first_name_host, 0, 1)); ?></div>
                                    <div>
                                        <span class="host-name"><?= htmlspecialchars($first_name_host); ?></span>
                                        <span class="match-badge badge-host">HOST</span>
                                    </div>
                                </div>
                                <span class="match-badge badge-joined">BERGABUNG</span>
                            </div>
                            <div class="match-details">
                                <div class="detail-row"><span>📅</span><span><?= $tanggal_fmt; ?></span></div>
                                <div class="detail-row"><span>⏰</span><span><?= $jam_fmt; ?> WIB</span></div>
                                <div class="detail-row"><span>🏎️</span><span><?= htmlspecialchars($row['nama_paket']); ?> (<?= $row['durasi_menit']; ?> menit)</span></div>
                                <div class="detail-row"><span>👥</span><span>Total Pemain: <strong><?= ($row['jumlah_orang'] + $row['jumlah_peserta']); ?></strong></span></div>
                            </div>
                            <div class="match-action">
                                <button class="btn btn-cancel" onclick="batalMatch(<?= $row['partisipasi_id']; ?>, this)">❌ Batalkan</button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card empty-match">
                        <div class="empty-icon">🤝</div>
                        <h3>Belum Ada Partisipasi</h3>
                        <p>Anda belum bergabung ke sesi Open Match manapun. Cari sesi di atas dan mulai bermain!</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<script>
function gabungMatch(bookingId, btn) {
    if (!confirm('Yakin ingin bergabung ke sesi ini? Anda akan membayar sendiri sesuai harga per kart.')) return;
    
    btn.disabled = true;
    btn.textContent = 'Memproses...';
    
    const formData = new FormData();
    formData.append('booking_id', bookingId);
    
    fetch('proses_gabung.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.sukses) {
                alert('🎉 Berhasil bergabung! Silakan lakukan pembayaran.');
                location.reload();
            } else {
                alert('❌ Gagal: ' + data.pesan);
                btn.disabled = false;
                btn.textContent = '🏁 GABUNG MATCH';
            }
        })
        .catch(() => {
            alert('Koneksi gagal. Coba lagi.');
            btn.disabled = false;
            btn.textContent = '🏁 GABUNG MATCH';
        });
}

function batalMatch(partisipasiId, btn) {
    if (!confirm('Yakin ingin membatalkan partisipasi di sesi ini?')) return;
    
    btn.disabled = true;
    btn.textContent = 'Memproses...';
    
    const formData = new FormData();
    formData.append('partisipasi_id', partisipasiId);
    
    fetch('proses_batal.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.sukses) {
                alert('✅ Partisipasi berhasil dibatalkan.');
                location.reload();
            } else {
                alert('❌ Gagal: ' + data.pesan);
                btn.disabled = false;
                btn.textContent = '❌ Batalkan';
            }
        })
        .catch(() => {
            alert('Koneksi gagal. Coba lagi.');
            btn.disabled = false;
            btn.textContent = '❌ Batalkan';
        });
}

// Logout
const logoutBtn = document.querySelector('.logout-btn');
if (logoutBtn) {
    logoutBtn.removeAttribute('onclick');
    logoutBtn.addEventListener('click', e => {
        e.preventDefault();
        if (confirm('Keluar dari sistem GoKart Racing?')) window.location.href = '../logout.php';
    });
}
</script>
</body>
</html>
