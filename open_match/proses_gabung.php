<?php
session_start();
require '../koneksi.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sukses' => false, 'pesan' => 'Method tidak valid.']);
    exit;
}

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['sukses' => false, 'pesan' => 'Sesi berakhir. Silakan login kembali.']);
    exit;
}

$user_id = $_SESSION['id_user'];
$booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;

if ($booking_id <= 0) {
    echo json_encode(['sukses' => false, 'pesan' => 'ID Booking tidak valid.']);
    exit;
}

// Cek booking: harus aktif, open match, dan bukan milik sendiri
$booking_query = mysqli_query($koneksi, "
    SELECT b.*, 
           (SELECT COUNT(*) FROM peserta_open_match pom WHERE pom.booking_id = b.id AND pom.status = 'bergabung') as jumlah_peserta
    FROM booking b 
    WHERE b.id = '$booking_id' AND b.status = 'aktif' AND b.is_open_match = 1
");

if (mysqli_num_rows($booking_query) === 0) {
    echo json_encode(['sukses' => false, 'pesan' => 'Booking tidak ditemukan atau sudah tidak tersedia.']);
    exit;
}

$booking = mysqli_fetch_assoc($booking_query);

// Tidak boleh join booking sendiri
if ($booking['user_id'] == $user_id) {
    echo json_encode(['sukses' => false, 'pesan' => 'Anda tidak bisa bergabung ke booking sendiri.']);
    exit;
}

// Cek batas waktu bergabung
$tanggal_booking = $booking['tanggal_booking'];
$jam_booking = $booking['jam_booking'];
$now = new DateTime();
$booking_datetime = new DateTime($tanggal_booking . ' ' . $jam_booking);
$today = new DateTime(date('Y-m-d'));
$booking_date = new DateTime($tanggal_booking);

if ($booking_date->format('Y-m-d') === $today->format('Y-m-d')) {
    // Hari yang sama: tutup 3 jam sebelum bermain
    $batas = clone $booking_datetime;
    $batas->modify('-3 hours');
    if ($now >= $batas) {
        echo json_encode(['sukses' => false, 'pesan' => 'Pendaftaran sudah ditutup (maksimal 3 jam sebelum bermain untuk booking hari ini).']);
        exit;
    }
} else {
    // Beda hari: tutup H-1
    $batas = clone $booking_date;
    $batas->modify('-1 day');
    $batas->setTime(23, 59, 59);
    if ($now > $batas) {
        echo json_encode(['sukses' => false, 'pesan' => 'Pendaftaran sudah ditutup (maksimal H-1 sebelum hari bermain).']);
        exit;
    }
}

// Cek slot tersedia
if ($booking['jumlah_peserta'] >= $booking['maks_slot_open']) {
    echo json_encode(['sukses' => false, 'pesan' => 'Slot sudah penuh.']);
    exit;
}

// Cek apakah user sudah pernah join
$cek_existing = mysqli_query($koneksi, "
    SELECT id FROM peserta_open_match 
    WHERE booking_id = '$booking_id' AND user_id = '$user_id' AND status = 'bergabung'
");

if (mysqli_num_rows($cek_existing) > 0) {
    echo json_encode(['sukses' => false, 'pesan' => 'Anda sudah bergabung di sesi ini.']);
    exit;
}

// Insert peserta
$insert = mysqli_query($koneksi, "
    INSERT INTO peserta_open_match (booking_id, user_id, status) 
    VALUES ('$booking_id', '$user_id', 'bergabung')
");

if ($insert) {
    echo json_encode(['sukses' => true, 'pesan' => 'Berhasil bergabung!']);
} else {
    echo json_encode(['sukses' => false, 'pesan' => 'Gagal menyimpan data: ' . mysqli_error($koneksi)]);
}
?>
