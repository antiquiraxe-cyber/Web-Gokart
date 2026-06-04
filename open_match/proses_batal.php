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
$partisipasi_id = isset($_POST['partisipasi_id']) ? intval($_POST['partisipasi_id']) : 0;

if ($partisipasi_id <= 0) {
    echo json_encode(['sukses' => false, 'pesan' => 'ID Partisipasi tidak valid.']);
    exit;
}

// Cek partisipasi milik user ini
$cek = mysqli_query($koneksi, "
    SELECT * FROM peserta_open_match 
    WHERE id = '$partisipasi_id' AND user_id = '$user_id' AND status = 'bergabung'
");

if (mysqli_num_rows($cek) === 0) {
    echo json_encode(['sukses' => false, 'pesan' => 'Data partisipasi tidak ditemukan.']);
    exit;
}

// Update status menjadi dibatalkan
$update = mysqli_query($koneksi, "
    UPDATE peserta_open_match SET status = 'dibatalkan' WHERE id = '$partisipasi_id'
");

if ($update) {
    echo json_encode(['sukses' => true, 'pesan' => 'Partisipasi berhasil dibatalkan.']);
} else {
    echo json_encode(['sukses' => false, 'pesan' => 'Gagal membatalkan: ' . mysqli_error($koneksi)]);
}
?>
