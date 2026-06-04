<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

require '../koneksi.php';

$user_id    = $_SESSION['id_user'];
$booking_id = isset($_GET['id']) ? mysqli_real_escape_string($koneksi, $_GET['id']) : 0;

$user_query = mysqli_query($koneksi, "SELECT * FROM users WHERE id = '$user_id'");
$user       = mysqli_fetch_assoc($user_query);

$query = mysqli_query($koneksi, "
    SELECT b.*, p.nama_paket, p.durasi_menit, p.harga as harga_paket, u.nama_lengkap as nama_user
    FROM booking b
    JOIN paket_bermain p ON b.paket_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = '$booking_id' AND b.user_id = '$user_id'
");

$data = mysqli_fetch_assoc($query);

if (!$data) {
    header("Location: riwayat.php");
    exit;
}

$status     = strtolower($data['status']);
// Bisa dibatalkan: status aktif DAN belum ada bukti transfer (belum bayar)
$can_cancel = ($status === 'aktif' && empty($data['bukti_transfer']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Booking #<?= $booking_id; ?> - GoKart Racing</title>
    <link rel="stylesheet" href="../booking/style1.css">
    <style>
        .detail-container {
            max-width: 800px;
            margin: 0 auto;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           INFO CARD
           ============================================================ */
        .info-card {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
        }

        .info-card h3 {
            margin-bottom: 18px;
            color: var(--text-dark);
            font-size: 1.05rem;
            border-left: 4px solid var(--primary);
            padding-left: 12px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 11px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .info-row:last-child { border-bottom: none; }

        .label { color: var(--text-gray); font-weight: 500; font-size: 0.92rem; }
        .value { color: var(--text-dark); font-weight: 600; text-align: right; font-size: 0.92rem; }

        /* ============================================================
           STATUS BADGE
           ============================================================ */
        .status-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-block;
        }

        .status-badge.aktif      { background: #dbeafe; color: #1e40af; }
        .status-badge.selesai    { background: #d4edda; color: #155724; }
        .status-badge.dibatalkan { background: #f8d7da; color: #721c24; }
        .status-badge.pending    { background: #fff3cd; color: #856404; }

        /* ============================================================
           BUTTON GROUP
           ============================================================ */
        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .btn-action {
            flex: 1;
            min-width: 140px;
            padding: 12px;
            border-radius: 9px;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            font-size: 0.92rem;
        }

        .btn-action.primary {
            background: var(--primary);
            color: white;
        }

        .btn-action.primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn-action.secondary {
            background: var(--bg-body);
            color: var(--text-dark);
            border: 1px solid var(--border-color);
        }

        .btn-action.secondary:hover {
            background: #e2e8f0;
        }

        .btn-action.danger {
            background: transparent;
            color: #dc2626;
            border: 1.5px solid #dc2626;
        }

        .btn-action.danger:hover {
            background: #dc2626;
            color: white;
            transform: translateY(-1px);
        }

        /* ============================================================
           CANCEL NOTICE (info di bawah tombol)
           ============================================================ */
        .cancel-notice {
            background: #fff8e1;
            border: 1px solid #ffe082;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 0.8rem 1rem;
            margin-top: 12px;
            font-size: 0.85rem;
            color: #92400e;
            line-height: 1.5;
        }

        /* ============================================================
           MODAL KONFIRMASI
           ============================================================ */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }

        .modal-overlay.show {
            opacity: 1;
            pointer-events: all;
        }

        .modal-box {
            background: var(--white);
            border-radius: 14px;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            text-align: center;
            transform: scale(0.95);
            transition: transform 0.2s ease;
        }

        .modal-overlay.show .modal-box {
            transform: scale(1);
        }

        .modal-box .modal-icon { font-size: 2.5rem; display: block; margin-bottom: 0.8rem; }
        .modal-box h3 { font-size: 1.15rem; margin-bottom: 0.4rem; color: var(--text-dark); }
        .modal-box p  { font-size: 0.88rem; color: var(--text-gray); margin-bottom: 1.5rem; line-height: 1.55; }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .modal-btn-back {
            padding: 0.7rem 1.4rem;
            background: var(--bg-body);
            color: var(--text-dark);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.88rem;
            transition: var(--transition);
        }

        .modal-btn-back:hover { background: #e2e8f0; }

        .modal-btn-confirm {
            padding: 0.7rem 1.4rem;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.88rem;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }

        .modal-btn-confirm:hover { background: #b91c1c; }

        @media (max-width: 768px) {
            .btn-group { flex-direction: column; }
            .btn-action { flex: unset; width: 100%; }
        }
    </style>
</head>
<body>
<div class="container">
    <aside class="sidebar">
        <div class="brand">
            <h2>GOKART RACING</h2>
            <p>Management System</p>
        </div>
        <nav>
            <ul class="nav-menu">
                <li><a href="../dashboard/dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="../booking/booking.php" class="nav-link">Booking</a></li>
                <li><a href="../open_match/open_match.php" class="nav-link">Open Match</a></li>
                <li><a href="riwayat.php" class="nav-link active">Riwayat Booking</a></li>
                <li><a href="../hasil_balapan/hasil_balapan.php" class="nav-link">Hasil Balapan</a></li>
                <li><a href="../leaderboard/leaderboard.php" class="nav-link">Leaderboard</a></li>
                <li><a href="../pembayaran/pembayaran.php" class="nav-link">Pembayaran</a></li>
                <li><a href="../Profil/profil.php" class="nav-link">Profil Saya</a></li>
            </ul>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                <p><strong><?= htmlspecialchars($user['nama_lengkap']); ?></strong></p>
                <small><?= htmlspecialchars($user['email']); ?></small>
            </div>
            <button class="logout-btn"
                    onclick="if(confirm('Keluar sistem?')) location.href='../logout.php'">
                Logout
            </button>
        </div>
    </aside>

    <main class="main">
        <header class="page-header">
            <a href="riwayat.php"
               style="text-decoration:none; color:var(--primary); font-weight:600; display:inline-block; margin-bottom:10px;">
                ← Kembali ke Daftar Riwayat
            </a>
            <h1>Detail Pesanan #BK<?= str_pad($data['id'], 3, '0', STR_PAD_LEFT); ?></h1>
        </header>

        <div class="detail-container">

            <!-- INFO STATUS -->
            <div class="info-card">
                <h3>Informasi Status</h3>
                <div class="info-row">
                    <span class="label">ID Transaksi</span>
                    <span class="value">#BK<?= str_pad($data['id'], 3, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Status Pesanan</span>
                    <span class="value">
                        <span class="status-badge <?= $status; ?>">
                            <?= ucfirst($data['status']); ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="label">Nama Pemesan</span>
                    <span class="value"><?= htmlspecialchars($data['nama_user']); ?></span>
                </div>
            </div>

            <!-- RINCIAN BALAPAN -->
            <div class="info-card">
                <h3>Rincian Balapan</h3>
                <div class="info-row">
                    <span class="label">Tanggal Bermain</span>
                    <span class="value"><?= date('d F Y', strtotime($data['tanggal_booking'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Sesi Waktu</span>
                    <span class="value"><?= date('H:i', strtotime($data['jam_booking'])); ?> WIB</span>
                </div>
                <div class="info-row">
                    <span class="label">Paket Balapan</span>
                    <span class="value"><?= htmlspecialchars($data['nama_paket']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Durasi</span>
                    <span class="value"><?= $data['durasi_menit']; ?> Menit</span>
                </div>
                <div class="info-row">
                    <span class="label">Jumlah Pemain</span>
                    <span class="value"><?= $data['jumlah_orang']; ?> Orang</span>
                </div>
                <div class="info-row" style="margin-top:12px; border-top:2px solid var(--border-color); padding-top:16px;">
                    <span class="label" style="font-size:1rem; color:var(--text-dark); font-weight:600;">Total Bayar</span>
                    <span class="value" style="color:var(--primary); font-size:1.3rem; font-weight:800;">
                        Rp <?= number_format($data['total_harga'], 0, ',', '.'); ?>
                    </span>
                </div>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="btn-group">
                <?php if ($status === 'aktif'): ?>
                    <a href="../pembayaran/pembayaran.php?id=<?= $data['id']; ?>"
                       class="btn-action primary">
                        Bayar Sekarang
                    </a>
                <?php endif; ?>

                <button class="btn-action secondary" onclick="window.print()">
                    Cetak Nota
                </button>

                <?php if ($can_cancel): ?>
                    <button class="btn-action danger" id="btnBatalkan">
                        Batalkan Booking
                    </button>
                <?php endif; ?>
            </div>

            <!-- Keterangan syarat pembatalan -->
            <?php if ($status === 'aktif' && !$can_cancel): ?>
                <div class="cancel-notice">
                    ⚠️ Booking ini tidak dapat dibatalkan karena bukti pembayaran sudah diunggah dan sedang menunggu verifikasi admin.
                </div>
            <?php elseif ($can_cancel): ?>
                <div class="cancel-notice">
                    ℹ️ Pembatalan hanya tersedia selama belum ada pembayaran yang diunggah.
                </div>
            <?php endif; ?>

        </div><!-- /.detail-container -->
    </main>
</div>

<!-- Modal Konfirmasi Pembatalan -->
<?php if ($can_cancel): ?>
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <span class="modal-icon">🚫</span>
        <h3>Batalkan Booking?</h3>
        <p>
            Yakin membatalkan
            <strong>#BK<?= str_pad($data['id'], 3, '0', STR_PAD_LEFT); ?></strong>
            — paket <strong><?= htmlspecialchars($data['nama_paket']); ?></strong>
            pada <strong><?= date('d M Y', strtotime($data['tanggal_booking'])); ?></strong>?
            <br><br>Tindakan ini tidak dapat diurungkan.
        </p>
        <div class="modal-actions">
            <button class="modal-btn-back" onclick="closeModal()">Tidak, Kembali</button>
            <a href="batal_booking.php?id=<?= $data['id']; ?>"
               class="modal-btn-confirm">Ya, Batalkan</a>
        </div>
    </div>
</div>

<script>
    document.getElementById('btnBatalkan').addEventListener('click', () => {
        document.getElementById('cancelModal').classList.add('show');
    });

    function closeModal() {
        document.getElementById('cancelModal').classList.remove('show');
    }

    document.getElementById('cancelModal').addEventListener('click', function (e) {
        if (e.target === this) closeModal();
    });
</script>
<?php endif; ?>

</body>
</html>