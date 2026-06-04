<?php
session_start(); // Memulai session untuk membaca data user yang login

// 1. PROTEKSI HALAMAN: Jika belum login, tendang kembali ke login.php
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

require '../koneksi.php'; // Hubungkan ke file koneksi utama database Anda

// 2. AMBIL DATA USER DARI SESSION
$user_id = $_SESSION['id_user']; 

/**
 * ==========================================================================
 * DATA FETCHING & STATISTIK REAL-TIME (JALUR OTOMATIS)
 * ==========================================================================
 */

// A. Ambil Data Profil User dari Tabel 'users'
$user_query = mysqli_query($koneksi, "SELECT * FROM users WHERE id = '$user_id'");
$user       = mysqli_fetch_assoc($user_query);

// Antisipasi jika data user tiba-tiba tidak ada di database (misal setelah dibersihkan)
if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Ambil kata pertama dari nama lengkap untuk sapaan hangat di header
$first_name = explode(' ', $user['nama_lengkap'])[0];

// B. STATISTIK 1: Total Selesai Bermain (Dihitung otomatis dari tabel booking)
$total_query = mysqli_query($koneksi, "
    SELECT COUNT(*) as total 
    FROM booking 
    WHERE user_id = '$user_id' AND status = 'selesai'
");
$total = mysqli_fetch_assoc($total_query)['total'];

// C. STATISTIK 2: Waktu Terbaik 1 Lap (Mencari nilai terkecil/MIN dari hasil_balapan)
$best_query = mysqli_query($koneksi, "
    SELECT MIN(total_lap) as best_time 
    FROM hasil_balapan 
    WHERE user_id = '$user_id'
");
$best_data = mysqli_fetch_assoc($best_query);
$best_time = ($best_data && $best_data['best_time'] > 0) ? number_format($best_data['best_time'], 3) . ' detik' : 'Belum Ada';

// D. STATISTIK 3: Booking Aktif (Menghitung booking yang statusnya masih 'aktif')
$aktif_query = mysqli_query($koneksi, "
    SELECT COUNT(*) as total 
    FROM booking 
    WHERE user_id = '$user_id' AND status = 'aktif'
");
$aktif_count = mysqli_fetch_assoc($aktif_query)['total'];

// E. LISTING: Daftar Semua Jadwal Booking Aktif Milik User Terkait
$next_query = mysqli_query($koneksi, "
    SELECT b.*, p.nama_paket, p.durasi_menit
    FROM booking b
    JOIN paket_bermain p ON b.paket_id = p.id
    WHERE b.user_id = '$user_id' AND b.status = 'aktif'
    ORDER BY b.tanggal_booking ASC, b.jam_booking ASC
");

// F. OPEN MATCH: Ambil 3 Open Match terdekat yang bisa diikuti
$open_match_query = mysqli_query($koneksi, "
    SELECT b.*, u.nama_lengkap, p.nama_paket, p.durasi_menit,
           (SELECT COUNT(*) FROM peserta_open_match pom WHERE pom.booking_id = b.id AND pom.status = 'bergabung') as jumlah_peserta
    FROM booking b
    JOIN users u ON b.user_id = u.id
    JOIN paket_bermain p ON b.paket_id = p.id
    WHERE b.is_open_match = 1 
      AND b.status = 'aktif'
      AND b.user_id != '$user_id'
      AND (
          (b.tanggal_booking > CURDATE()) 
          OR (b.tanggal_booking = CURDATE() AND TIMEDIFF(b.jam_booking, CURTIME()) > '03:00:00')
      )
    HAVING jumlah_peserta < b.maks_slot_open
    ORDER BY b.tanggal_booking ASC, b.jam_booking ASC
    LIMIT 3
");

// G. PARTISIPASI: Open Match yang sudah di-join oleh user
$partisipasi_query = mysqli_query($koneksi, "
    SELECT b.tanggal_booking, b.jam_booking, u.nama_lengkap, p.nama_paket, pom.id as partisipasi_id
    FROM peserta_open_match pom
    JOIN booking b ON pom.booking_id = b.id
    JOIN users u ON b.user_id = u.id
    JOIN paket_bermain p ON b.paket_id = p.id
    WHERE pom.user_id = '$user_id' AND pom.status = 'bergabung' AND b.status = 'aktif'
    ORDER BY b.tanggal_booking ASC, b.jam_booking ASC
");
$partisipasi_count = $partisipasi_query ? mysqli_num_rows($partisipasi_query) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoKart Racing - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Mengubah container aksi cepat agar otomatis muat 4 kolom sebaris di PC */
        .aksi-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }
        .stats {
            grid-template-columns: repeat(4, 1fr);
        }

        /* Open Match Dashboard */
        .om-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }
        .om-card { border-left: 4px solid var(--primary); transition: all 0.3s ease; }
        .om-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,0.1); }
        .om-card .om-host { font-weight: 700; font-size: 1rem; margin-bottom: 0.3rem; }
        .om-card .om-info { font-size: 0.85rem; color: var(--text-gray); margin-bottom: 0.2rem; }
        .om-card .om-slot { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 0.78rem; font-weight: 600; margin-top: 0.5rem; }
        .om-card .om-slot.available { background: #d1fae5; color: #065f46; }
        .om-badge { display: inline-block; background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: 700; margin-left: 6px; }
        .om-section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .om-section-header a { font-size: 0.85rem; color: var(--primary); text-decoration: none; font-weight: 600; }
        .om-section-header a:hover { text-decoration: underline; }
        .om-empty { text-align: center; padding: 2rem; color: var(--text-gray); }

        /* Responsif untuk layar tablet dan HP agar tidak sempit */
        @media (max-width: 1200px) {
            .aksi-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 576px) {
            .aksi-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand">
                <h2>GoKart Racing</h2>
                <p>Booking System</p>
            </div>
            <ul class="nav-menu">
                <li><a href="../dashboard/dashboard.php" class="nav-link active">Dashboard</a></li>
                <li><a href="../booking/booking.php" class="nav-link">Booking</a></li>
                <li><a href="../open_match/open_match.php" class="nav-link">Open Match</a></li>
                <li><a href="../riwayat booking/riwayat.php" class="nav-link">Riwayat Booking</a></li>
                <li><a href="../hasil_balapan/hasil_balapan.php" class="nav-link">Hasil Balapan</a></li>
                <li><a href="../leaderboard/leaderboard.php" class="nav-link">Leaderboard</a></li>
                <li><a href="../pembayaran/pembayaran.php" class="nav-link">Pembayaran</a></li>
                <li><a href="../Profil/profil.php" class="nav-link">Profil Saya</a></li>
            </ul>       
        </div>

        <div class="sidebar-bottom">
            <div class="sidebar-user">
                <p><strong><?= htmlspecialchars($user['nama_lengkap']); ?></strong></p>
                <small><?= htmlspecialchars($user['email']); ?></small>
            </div>
            <button class="logout-btn" onclick="if(confirm('Keluar dari sistem?')) window.location.href='../logout.php'">Logout</button>
        </div>
    </aside>

    <main class="main">
        <header class="header">
            <h1>Halo, <?= htmlspecialchars($first_name); ?>!</h1>
            <p>Siap untuk memecahkan rekor waktu hari ini? 🏁</p>
        </header>

        <section class="stats">
            <div class="card stat-card">
                <p>Total Bermain</p>
                <h3 class="stat-number"><?= $total; ?></h3>
            </div>

            <div class="card stat-card">
                <p>Waktu Terbaik (1 Lap)</p>
                <h3 class="stat-number"><?= $best_time; ?></h3>
            </div>

            <div class="card stat-card">
                <p>Booking Aktif</p>
                <h3 class="stat-number"><?= $aktif_count; ?></h3>
            </div>

            <div class="card stat-card">
                <p>Open Match Diikuti</p>
                <h3 class="stat-number"><?= $partisipasi_count; ?></h3>
            </div>
        </section>

        <section class="booking">
            <h2>Booking Berikutnya</h2>
            <div class="booking-list">
                <?php if (mysqli_num_rows($next_query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($next_query)): ?>
                        <div class="card booking-box" style="margin-bottom: 1rem;">
                            <div class="booking-left">
                                <p class="booking-date">
                                    📅 <?= date('d M Y', strtotime($row['tanggal_booking'])); ?> | 
                                    ⏰ <?= date('H:i', strtotime($row['jam_booking'])); ?>
                                </p>
                                <div class="booking-detail">
                                    <span><strong>Paket:</strong> <?= htmlspecialchars($row['nama_paket']); ?></span>
                                    <span><strong>Durasi:</strong> <?= $row['durasi_menit']; ?> Menit</span>
                                    <span><strong>Pemain:</strong> <?= $row['jumlah_orang']; ?> Orang</span>
                                    <?php if (!empty($row['is_open_match'])): ?>
                                        <span class="om-badge" style="margin-left:0;">🟢 OPEN MATCH</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="booking-right">
                                <button class="btn btn-secondary" onclick="window.location.href='../riwayat booking/riwayat.php'">
                                    Detail
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card booking-box">
                        <p class="empty-state">Belum ada jadwal balapan aktif. Yuk, booking sekarang!</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="aksi">
            <h2>Aksi Cepat</h2>
            <div class="aksi-container">
                <div class="card aksi-box clickable" onclick="window.location.href='../booking/booking.php'">
                    <h3>Booking Sekarang</h3>
                    <p>Pilih jadwal dan mulai balapan</p>
                </div>

                <div class="card aksi-box clickable" onclick="window.location.href='../leaderboard/leaderboard.php'">
                    <h3>Lihat Leaderboard</h3>
                    <p>Cek ranking pemain terbaik</p>
                </div>

                <div class="card aksi-box clickable" onclick="window.location.href='../Profil/profil.php'">
                    <h3>Profil Saya</h3>
                    <p>Kelola data diri dan keamanan sandi</p>
                </div>

                <div class="card aksi-box clickable" onclick="window.location.href='../lisensi/lisensi.php'">
                    <h3>Lisensi Pembalap</h3>
                    <p>Lihat status nomor lisensi balap Anda</p>
                </div>
            </div>
        </section>

        <!-- OPEN MATCH TERSEDIA -->
        <section>
            <div class="om-section-header">
                <h2>🏁 Open Match Tersedia</h2>
                <a href="../open_match/open_match.php">Lihat Semua &rarr;</a>
            </div>
            <div class="om-grid">
                <?php if ($open_match_query && mysqli_num_rows($open_match_query) > 0): ?>
                    <?php while ($om = mysqli_fetch_assoc($open_match_query)): ?>
                        <?php
                            $host_name = explode(' ', $om['nama_lengkap'])[0];
                            $slot_sisa = $om['maks_slot_open'] - $om['jumlah_peserta'];
                        ?>
                        <div class="card om-card">
                            <div class="om-host">
                                <?= htmlspecialchars($host_name); ?>
                                <span class="om-badge">HOST</span>
                            </div>
                            <div class="om-info">📅 <?= date('d M Y', strtotime($om['tanggal_booking'])); ?> | ⏰ <?= date('H:i', strtotime($om['jam_booking'])); ?> WIB</div>
                            <div class="om-info">🏎️ <?= htmlspecialchars($om['nama_paket']); ?> (<?= $om['durasi_menit']; ?> menit)</div>
                            <?php if (!empty($om['catatan_open_match'])): ?>
                                <div class="om-info">💬 <em><?= htmlspecialchars($om['catatan_open_match']); ?></em></div>
                            <?php endif; ?>
                            <span class="om-slot available">👥 <?= $slot_sisa; ?> slot tersisa</span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card om-empty" style="grid-column: 1/-1;">
                        <p>🏁 Belum ada Open Match saat ini. <a href="../open_match/open_match.php" style="color:var(--primary);">Cek nanti</a> atau <a href="../booking/booking.php" style="color:var(--primary);">buat booking baru!</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- PARTISIPASI OPEN MATCH -->
        <?php if ($partisipasi_count > 0): ?>
        <section style="margin-top:1.5rem;">
            <h2>🤝 Partisipasi Open Match Saya</h2>
            <div class="booking-list" style="margin-top:1rem;">
                <?php while ($p = mysqli_fetch_assoc($partisipasi_query)): ?>
                    <div class="card booking-box" style="margin-bottom:1rem;border-left-color:#10b981;">
                        <div class="booking-left">
                            <p class="booking-date">
                                📅 <?= date('d M Y', strtotime($p['tanggal_booking'])); ?> | 
                                ⏰ <?= date('H:i', strtotime($p['jam_booking'])); ?> WIB
                            </p>
                            <div class="booking-detail">
                                <span><strong>Host:</strong> <?= htmlspecialchars(explode(' ', $p['nama_lengkap'])[0]); ?></span>
                                <span><strong>Paket:</strong> <?= htmlspecialchars($p['nama_paket']); ?></span>
                            </div>
                        </div>
                        <div class="booking-right">
                            <button class="btn btn-secondary" onclick="window.location.href='../open_match/open_match.php'">
                                Detail
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </section>
        <?php endif; ?>

    </main>
</div>

<script src="script.js"></script>
</body>
</html>