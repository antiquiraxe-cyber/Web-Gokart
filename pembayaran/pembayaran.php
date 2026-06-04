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

// =========================================================================
// KONFIGURASI INTEGRASI MIDTRANS GATEWAY (SANDBOX TARGET)
// =========================================================================
$server_key = "Mid-server-erWhl2K9ADsOPdwg9_9pPu0f";
$snap_token = "";
$curl_error = "";
$response = "";

$all_bookings_query = mysqli_query($koneksi, "
    SELECT b.*, p.nama_paket 
    FROM booking b
    INNER JOIN paket_bermain p ON b.paket_id = p.id
    WHERE b.user_id = '$user_id' AND b.status = 'aktif'
    ORDER BY b.created_at DESC
");

$selected_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data_booking = null;

if ($selected_id > 0) {
    $single_query = mysqli_query($koneksi, "
        SELECT b.*, p.nama_paket, u.nama_lengkap, u.email, u.nomor_hp 
        FROM booking b
        INNER JOIN paket_bermain p ON b.paket_id = p.id
        INNER JOIN users u ON b.user_id = u.id
        WHERE b.id = '$selected_id' AND b.user_id = '$user_id' AND b.status = 'aktif'
    ");
    $data_booking = mysqli_fetch_assoc($single_query);

    if ($data_booking) {
        if (!empty($data_booking['snap_token'])) {
            $snap_token = $data_booking['snap_token'];
        } else {
            $midtrans_url = "https://app.sandbox.midtrans.com/snap/v1/transactions";
            
            $payload = [
                'transaction_details' => [
                    'order_id' => 'GOKART-' . $data_booking['id'] . '-' . time(),
                    'gross_amount' => intval($data_booking['total_harga']),
                ],
                'customer_details' => [
                    'first_name' => $data_booking['nama_lengkap'],
                    'email'      => $data_booking['email'],
                    'phone'      => $data_booking['nomor_hp'],
                ],
                'item_details' => [[
                    'id'       => $data_booking['paket_id'],
                    'price'    => intval($data_booking['total_harga']),
                    'quantity' => 1,
                    'name'     => $data_booking['nama_paket']
                ]]
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $midtrans_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_USERPWD, $server_key . ":");
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json'
            ]);

            $response = curl_exec($ch);
            if ($response === false) {
                $curl_error = curl_error($ch);
            }
            curl_close($ch);
            $result = json_decode($response, true);

            if (isset($result['token'])) {
                $snap_token = $result['token'];
                mysqli_query($koneksi, "UPDATE booking SET snap_token = '$snap_token' WHERE id = '$selected_id'");
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoKart Racing - Pembayaran</title>
    <!-- Sinkron dengan dashboard: Segoe UI via system stack -->
    <link rel="stylesheet" href="../dashboard/style.css">
    <script type="text/javascript" 
            src="https://app.sandbox.midtrans.com/snap/snap.js" 
            data-client-key="Mid-client-afwdGQ7rcekTGS-9"></script>
    <style>
        /* ============================================================
           OVERRIDE & TAMBAHAN KHUSUS HALAMAN PEMBAYARAN
           Mengikuti token warna & spacing dari dashboard/style.css
           ============================================================ */

        /* --- TAGIHAN LIST TABLE --- */
        .bill-table-wrapper {
            overflow-x: auto;
            margin-top: 0.5rem;
        }

        .bill-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bill-table th {
            padding: 0.8rem 1rem;
            color: var(--gray);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #eee;
            text-align: left;
        }

        .bill-table td {
            padding: 1.1rem 1rem;
            border-bottom: 1px solid #f1f1f1;
            vertical-align: middle;
            font-size: 0.95rem;
        }

        .bill-table tbody tr {
            transition: var(--transition);
        }

        .bill-table tbody tr:hover {
            background-color: var(--bg-body);
        }

        /* --- BADGE PAKET --- */
        .badge-paket {
            background-color: var(--primary-light);
            color: var(--primary);
            padding: 0.25rem 0.7rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-block;
        }

        /* --- TOMBOL BAYAR DI TABEL --- */
        .btn-pay-inline {
            display: inline-block;
            padding: 0.45rem 1.1rem;
            background-color: var(--primary);
            color: var(--white);
            border-radius: 7px;
            font-weight: 700;
            font-size: 0.85rem;
            text-decoration: none;
            transition: var(--transition);
        }

        .btn-pay-inline:hover {
            background-color: #c12e3a;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(230, 57, 70, 0.25);
        }

        /* --- GRID DETAIL PEMBAYARAN --- */
        .payment-detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            align-items: start;
        }

        @media (max-width: 992px) {
            .payment-detail-grid {
                grid-template-columns: 1fr;
            }
        }

        /* --- RINCIAN TAGIHAN --- */
        .bill-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.65rem 0;
            font-size: 0.95rem;
            border-bottom: 1px solid #f1f1f1;
        }

        .bill-row:last-child {
            border-bottom: none;
        }

        .bill-row .label-text {
            color: var(--gray);
        }

        .bill-row .value-text {
            font-weight: 600;
            color: var(--dark);
        }

        .bill-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid #eee;
        }

        .bill-total-row .total-label {
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--gray);
            letter-spacing: 0.5px;
        }

        .bill-total-row .total-amount {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary);
        }

        /* --- PANEL METODE PEMBAYARAN --- */
        .payment-method-panel {
            text-align: center;
            padding: 2.5rem 1.5rem;
        }

        .payment-method-panel .method-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }

        .payment-method-panel h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .payment-method-panel p {
            color: var(--gray);
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 2rem;
            max-width: 280px;
            margin-left: auto;
            margin-right: auto;
        }

        /* --- TOMBOL UTAMA BUKA GATEWAY --- */
        .btn-gateway {
            display: inline-block;
            width: 100%;
            padding: 1rem;
            background-color: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            letter-spacing: 0.3px;
        }

        .btn-gateway:hover {
            background-color: #c12e3a;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(230, 57, 70, 0.3);
        }

        .btn-gateway:active {
            transform: translateY(0);
        }

        /* --- ALERT ERROR --- */
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-left: 4px solid #dc3545;
            padding: 1rem 1.2rem;
            border-radius: 8px;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .alert-error strong {
            display: block;
            margin-bottom: 0.4rem;
        }

        .alert-error code {
            display: block;
            margin-top: 0.3rem;
            font-size: 0.8rem;
            color: #9b1c2a;
            background: rgba(0,0,0,0.05);
            padding: 0.3rem 0.5rem;
            border-radius: 4px;
            word-break: break-all;
        }

        /* --- EMPTY STATE --- */
        .empty-state-box {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state-box .empty-icon {
            font-size: 3.5rem;
            display: block;
            margin-bottom: 1rem;
        }

        .empty-state-box h3 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .empty-state-box p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* --- BACK LINK --- */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            transition: var(--transition);
        }

        .back-link:hover {
            gap: 10px;
        }

        /* --- SECTION HEADER DALAM CARD --- */
        .card-section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
            border-left: 4px solid var(--primary);
            padding-left: 10px;
            margin-bottom: 1.2rem;
        }

        /* --- RESPONSIVE MOBILE SIDEBAR --- */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 2rem 0.3rem;
            }
            .brand h2, .brand p, .sidebar-user, .logout-btn, .nav-menu .nav-link {
                font-size: 0;
                text-align: center;
            }
            .main {
                margin-left: 70px;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
<div class="container">

    <!-- SIDEBAR — sinkron dengan dashboard -->
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand">
                <h2>GoKart Racing</h2>
                <p>Booking System</p>
            </div>
            <ul class="nav-menu">
                <li><a href="../dashboard/dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="../booking/booking.php" class="nav-link">Booking</a></li>
                <li><a href="../open_match/open_match.php" class="nav-link">Open Match</a></li>
                <li><a href="../riwayat booking/riwayat.php" class="nav-link">Riwayat Booking</a></li>
                <li><a href="../hasil_balapan/hasil_balapan.php" class="nav-link">Hasil Balapan</a></li>
                <li><a href="../leaderboard/leaderboard.php" class="nav-link">Leaderboard</a></li>
                <li><a href="pembayaran.php" class="nav-link active">Pembayaran</a></li>
                <li><a href="../Profil/profil.php" class="nav-link">Profil Saya</a></li>
            </ul>
        </div>
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                <p><strong><?= htmlspecialchars($user_logged['nama_lengkap']); ?></strong></p>
                <small><?= htmlspecialchars($user_logged['email']); ?></small>
            </div>
            <button class="logout-btn" 
                    onclick="if(confirm('Keluar dari sistem GoKart Racing?')) window.location.href='../logout.php'">
                Logout
            </button>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">
        <header class="header">
            <h1>Pusat Pembayaran</h1>
            <p>Selesaikan tagihan Anda via Midtrans Sandbox Gateway</p>
        </header>

        <?php if (mysqli_num_rows($all_bookings_query) > 0): ?>

            <?php if (!$data_booking): ?>
                <!-- MODE: DAFTAR SEMUA TAGIHAN AKTIF -->
                <section class="card">
                    <h3 class="card-section-title">Tagihan Menunggu Pembayaran</h3>
                    <div class="bill-table-wrapper">
                        <table class="bill-table">
                            <thead>
                                <tr>
                                    <th>ID Booking</th>
                                    <th>Paket</th>
                                    <th>Tanggal Sesi</th>
                                    <th>Pemain</th>
                                    <th style="text-align:right;">Total Tagihan</th>
                                    <th style="text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($bill = mysqli_fetch_assoc($all_bookings_query)): ?>
                                <tr>
                                    <td><strong>#BK-<?= str_pad($bill['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><span class="badge-paket"><?= htmlspecialchars($bill['nama_paket']); ?></span></td>
                                    <td>
                                        <?= date('d M Y', strtotime($bill['tanggal_booking'])); ?><br>
                                        <small style="color:var(--gray);">⏰ <?= date('H:i', strtotime($bill['jam_booking'])); ?> WIB</small>
                                    </td>
                                    <td><?= $bill['jumlah_orang']; ?> orang</td>
                                    <td style="text-align:right; font-weight:800; color:var(--primary); font-size:1.05rem;">
                                        Rp <?= number_format($bill['total_harga'], 0, ',', '.'); ?>
                                    </td>
                                    <td style="text-align:center;">
                                        <a href="pembayaran.php?id=<?= $bill['id']; ?>" class="btn-pay-inline">
                                            Bayar Sekarang
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php else: ?>
                <!-- MODE: DETAIL PEMBAYARAN SPESIFIK -->
                <a href="pembayaran.php" class="back-link">← Kembali ke Daftar Tagihan</a>

                <div class="payment-detail-grid">

                    <!-- KOLOM KIRI: Rincian Tagihan -->
                    <section class="card">
                        <h3 class="card-section-title">Rincian Tagihan</h3>

                        <div class="bill-row">
                            <span class="label-text">ID Booking</span>
                            <span class="value-text">#BK-<?= str_pad($data_booking['id'], 3, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="bill-row">
                            <span class="label-text">Nama Pemesan</span>
                            <span class="value-text"><?= htmlspecialchars($data_booking['nama_lengkap']); ?></span>
                        </div>
                        <div class="bill-row">
                            <span class="label-text">Paket Balap</span>
                            <span class="value-text">
                                <span class="badge-paket"><?= htmlspecialchars($data_booking['nama_paket']); ?></span>
                            </span>
                        </div>
                        <div class="bill-row">
                            <span class="label-text">Tanggal Sesi</span>
                            <span class="value-text"><?= date('d F Y', strtotime($data_booking['tanggal_booking'])); ?></span>
                        </div>
                        <div class="bill-row">
                            <span class="label-text">Jam Sesi</span>
                            <span class="value-text"><?= date('H:i', strtotime($data_booking['jam_booking'])); ?> WIB</span>
                        </div>
                        <div class="bill-row">
                            <span class="label-text">Jumlah Pemain</span>
                            <span class="value-text"><?= $data_booking['jumlah_orang']; ?> orang</span>
                        </div>

                        <div class="bill-total-row">
                            <span class="total-label">Total yang Harus Dibayar</span>
                            <span class="total-amount">Rp <?= number_format($data_booking['total_harga'], 0, ',', '.'); ?></span>
                        </div>
                    </section>

                    <!-- KOLOM KANAN: Metode Pembayaran -->
                    <section class="card payment-method-panel">
                        <span class="method-icon">🏦</span>
                        <h3>Metode Pembayaran Online</h3>
                        <p>Mendukung QRIS, Virtual Account, Kartu Kredit, dan berbagai e-Wallet via Midtrans Sandbox.</p>

                        <?php if ($snap_token != ""): ?>
                            <button id="pay-button" class="btn-gateway">
                                🚀 Buka Gerbang Pembayaran
                            </button>
                        <?php else: ?>
                            <div class="alert-error">
                                <strong>⚠️ Gagal memuat sesi transaksi!</strong>
                                <?php if ($curl_error != ""): ?>
                                    <code>cURL Error: <?= htmlspecialchars($curl_error); ?></code>
                                <?php endif; ?>
                                <code>Respon Midtrans: <?= $response != "" ? htmlspecialchars($response) : "Tidak ada koneksi ke server Midtrans."; ?></code>
                            </div>
                        <?php endif; ?>
                    </section>

                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- STATE KOSONG: Tidak ada tagihan -->
            <section class="card">
                <div class="empty-state-box">
                    <span class="empty-icon">🎉</span>
                    <h3>Tidak Ada Tagihan Aktif</h3>
                    <p>Semua booking Anda sudah lunas atau belum ada booking yang dibuat.</p>
                </div>
            </section>
        <?php endif; ?>

    </main>
</div>

<?php if ($snap_token != ""): ?>
<script type="text/javascript">
    const payButton = document.getElementById('pay-button');
    if (payButton) {
        payButton.addEventListener('click', function () {
            window.snap.pay('<?= $snap_token; ?>', {
                onSuccess: function (result) {
                    alert("🎉 Pembayaran Sukses! Terima kasih.");
                    window.location.href = "../riwayat booking/riwayat.php";
                },
                onPending: function (result) {
                    alert("Menunggu Anda menyelesaikan transaksi.");
                },
                onError: function (result) {
                    alert("Transaksi ditolak atau gagal. Silakan coba lagi.");
                }
            });
        });
    }
</script>
<?php endif; ?>
</body>
</html>