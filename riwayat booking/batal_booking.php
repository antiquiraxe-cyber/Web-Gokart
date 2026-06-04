<?php
session_start();

// Proteksi: Hanya user yang login yang bisa akses
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

require '../koneksi.php';

$user_id = $_SESSION['id_user'];

// Ambil & validasi ID booking dari URL
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id <= 0) {
    header("Location: riwayat.php?msg=invalid");
    exit;
}

// Ambil data booking — sekaligus validasi kepemilikan (user_id harus cocok)
$query = mysqli_query($koneksi, "
    SELECT id, status, bukti_transfer 
    FROM booking 
    WHERE id = '$booking_id' AND user_id = '$user_id'
");

$booking = mysqli_fetch_assoc($query);

// Jika booking tidak ditemukan atau bukan milik user ini
if (!$booking) {
    header("Location: riwayat.php?msg=notfound");
    exit;
}

// Hanya boleh dibatalkan jika statusnya 'aktif' DAN belum ada bukti transfer
// (artinya belum melakukan pembayaran apapun)
if ($booking['status'] !== 'aktif' || !empty($booking['bukti_transfer'])) {
    header("Location: riwayat.php?msg=cannot_cancel");
    exit;
}

// Semua validasi lolos — update status menjadi 'dibatalkan'
$update = mysqli_query($koneksi, "
    UPDATE booking 
    SET status = 'dibatalkan' 
    WHERE id = '$booking_id' AND user_id = '$user_id'
");

if ($update && mysqli_affected_rows($koneksi) > 0) {
    header("Location: riwayat.php?msg=cancel_success");
} else {
    header("Location: riwayat.php?msg=cancel_failed");
}

exit;
?>