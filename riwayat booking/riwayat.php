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

$riwayat_query = mysqli_query($koneksi, "
    SELECT b.*, p.nama_paket 
    FROM booking b 
    JOIN paket_bermain p ON b.paket_id = p.id 
    WHERE b.user_id = '$user_id' 
    ORDER BY b.tanggal_booking DESC, b.jam_booking DESC
");

// Pesan notifikasi dari redirect batal_booking.php
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
$notif = '';
$notif_type = '';

switch ($msg) {
    case 'cancel_success':
        $notif = '✅ Booking berhasil dibatalkan.';
        $notif_type = 'success';
        break;
    case 'cancel_failed':
        $notif = '❌ Gagal membatalkan booking. Silakan coba lagi.';
        $notif_type = 'danger';
        break;
    case 'cannot_cancel':
        $notif = '⚠️ Booking ini tidak dapat dibatalkan karena sudah diproses atau sudah dibayar.';
        $notif_type = 'warning';
        break;
    case 'notfound':
        $notif = '⚠️ Data booking tidak ditemukan.';
        $notif_type = 'warning';
        break;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Booking - GoKart Racing</title>
    <link rel="stylesheet" href="../booking/style1.css">
    <style>
        /* ============================================================
           TABEL RIWAYAT
           ============================================================ */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
        }

        .riwayat-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .riwayat-table th,
        .riwayat-table td {
            padding: 15px 18px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .riwayat-table th {
            background-color: var(--bg-body);
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .riwayat-table tr:last-child td {
            border: none;
        }

        .riwayat-table tbody tr {
            transition: var(--transition);
        }

        .riwayat-table tbody tr:hover {
            background-color: #fafafa;
        }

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

        .status-badge.aktif    { background: #dbeafe; color: #1e40af; }
        .status-badge.selesai  { background: #d4edda; color: #155724; }
        .status-badge.dibatalkan { background: #f8d7da; color: #721c24; }
        .status-badge.pending  { background: #fff3cd; color: #856404; }

        /* ============================================================
           ACTION BUTTONS
           ============================================================ */
        .btn-action-group {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn-detail {
            padding: 6px 14px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-size: 0.82rem;
            font-weight: 700;
            transition: var(--transition);
            white-space: nowrap;
        }

        .btn-detail:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .btn-cancel {
            padding: 6px 14px;
            background: transparent;
            color: #dc2626;
            border: 1.5px solid #dc2626;
            border-radius: 7px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
        }

        .btn-cancel:hover {
            background: #dc2626;
            color: white;
            transform: translateY(-1px);
        }

        /* ============================================================
           NOTIFIKASI
           ============================================================ */
        .notif-bar {
            padding: 0.85rem 1.2rem;
            border-radius: 9px;
            margin-bottom: 1.5rem;
            font-weight: 600;
            font-size: 0.92rem;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .notif-bar.success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .notif-bar.danger  { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .notif-bar.warning { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; }

        /* ============================================================
           EMPTY STATE
           ============================================================ */
        .empty-state {
            text-align: center;
            padding: 3.5rem 1rem;
            color: var(--text-gray);
        }

        .empty-state .empty-icon {
            font-size: 2.8rem;
            display: block;
            margin-bottom: 0.8rem;
        }

        .empty-state p {
            font-size: 0.95rem;
        }

        /* Modal Konfirmasi Batal */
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

        .modal-box .modal-icon {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 0.8rem;
        }

        .modal-box h3 {
            font-size: 1.15rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .modal-box p {
            font-size: 0.9rem;
            color: var(--text-gray);
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .modal-btn-confirm {
            padding: 0.7rem 1.5rem;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .modal-btn-confirm:hover {
            background: #b91c1c;
        }

        .modal-btn-cancel {
            padding: 0.7rem 1.5rem;
            background: var(--bg-body);
            color: var(--text-dark);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .modal-btn-cancel:hover {
            background: #e2e8f0;
        }
    </style>
</head>
<body>
<div class="container">
    <aside class="sidebar">
        <div class="brand">
            <h2>GoKart Racing</h2>
            <p>Booking System</p>
        </div>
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
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                <p><strong><?= htmlspecialchars($user_logged['nama_lengkap']); ?></strong></p>
                <small><?= htmlspecialchars($user_logged['email']); ?></small>
            </div>
            <button class="logout-btn"
                    onclick="if(confirm('Yakin ingin keluar?')) location.href='../logout.php'">
                Logout
            </button>
        </div>
    </aside>

    <main class="main">
        <header class="page-header">
            <h1>Riwayat Booking Anda</h1>
            <p>Pantau status jadwal balapan dan tiket gokart Anda di sini</p>
        </header>

        <!-- Notifikasi hasil aksi -->
        <?php if ($notif): ?>
            <div class="notif-bar <?= $notif_type; ?>">
                <?= $notif; ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="riwayat-table">
                <thead>
                    <tr>
                        <th>No Invoice</th>
                        <th>Paket</th>
                        <th>Tanggal Main</th>
                        <th>Jam Sesi</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($riwayat_query) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($riwayat_query)): 
                            $status      = strtolower($row['status']);
                            // Bisa dibatalkan hanya jika: status aktif DAN belum upload bukti
                            $can_cancel  = ($status === 'aktif' && empty($row['bukti_transfer']));
                        ?>
                            <tr>
                                <td><strong>#BK<?= str_pad($row['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_paket']); ?></td>
                                <td><?= date('d M Y', strtotime($row['tanggal_booking'])); ?></td>
                                <td><?= date('H:i', strtotime($row['jam_booking'])); ?> WIB</td>
                                <td><strong>Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></strong></td>
                                <td>
                                    <span class="status-badge <?= $status; ?>">
                                        <?= ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-action-group">
                                        <a href="detail_booking.php?id=<?= $row['id']; ?>"
                                           class="btn-detail">Detail</a>

                                        <?php if ($can_cancel): ?>
                                            <button class="btn-cancel"
                                                    onclick="confirmCancel(<?= $row['id']; ?>, '<?= date('d M Y', strtotime($row['tanggal_booking'])); ?>', '<?= htmlspecialchars($row['nama_paket']); ?>')">
                                                Batalkan
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <span class="empty-icon">🏁</span>
                                    <p>Anda belum pernah melakukan booking gokart.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Modal Konfirmasi Pembatalan -->
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <span class="modal-icon">🚫</span>
        <h3>Batalkan Booking?</h3>
        <p id="modalDesc">Apakah Anda yakin ingin membatalkan booking ini? Tindakan ini tidak dapat diurungkan.</p>
        <div class="modal-actions">
            <button class="modal-btn-cancel" onclick="closeModal()">Tidak, Kembali</button>
            <a href="#" id="modalConfirmBtn" class="modal-btn-confirm">Ya, Batalkan</a>
        </div>
    </div>
</div>

<script>
    function confirmCancel(bookingId, tanggal, paket) {
        document.getElementById('modalDesc').textContent =
            `Yakin membatalkan booking #BK${String(bookingId).padStart(3,'0')} — paket "${paket}" pada ${tanggal}? Tindakan ini tidak dapat diurungkan.`;
        document.getElementById('modalConfirmBtn').href =
            `batal_booking.php?id=${bookingId}`;
        document.getElementById('cancelModal').classList.add('show');
    }

    function closeModal() {
        document.getElementById('cancelModal').classList.remove('show');
    }

    // Tutup modal saat klik area gelap di luar box
    document.getElementById('cancelModal').addEventListener('click', function (e) {
        if (e.target === this) closeModal();
    });

    // Tutup notifikasi otomatis setelah 4 detik
    const notif = document.querySelector('.notif-bar');
    if (notif) {
        setTimeout(() => {
            notif.style.transition = 'opacity 0.4s ease';
            notif.style.opacity = '0';
            setTimeout(() => notif.remove(), 400);
        }, 4000);
    }
</script>
</body>
</html>