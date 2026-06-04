<?php
session_start();
require '../koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['id_user'])) { echo "error_session"; exit; }
    $user_id = $_SESSION['id_user'];

    $tanggal      = isset($_POST['tanggal_booking']) ? mysqli_real_escape_string($koneksi, $_POST['tanggal_booking']) : '';
    $jam          = isset($_POST['jam_booking'])     ? mysqli_real_escape_string($koneksi, $_POST['jam_booking'])     : '';
    $jumlah_orang = isset($_POST['jumlah_orang'])    ? intval($_POST['jumlah_orang'])                                 : 1;
    $total_harga  = isset($_POST['total_harga'])     ? intval($_POST['total_harga'])                                  : 0;
    $paket_id     = isset($_POST['paket_id'])        ? intval($_POST['paket_id'])                                     : 0;
    $is_open_match    = isset($_POST['is_open_match'])    ? intval($_POST['is_open_match'])                                  : 0;
    $maks_slot_open   = isset($_POST['maks_slot_open'])   ? intval($_POST['maks_slot_open'])                                 : 0;
    $catatan_open     = isset($_POST['catatan_open_match']) ? mysqli_real_escape_string($koneksi, $_POST['catatan_open_match']) : '';

    // Validasi jumlah kart (1-5)
    if ($jumlah_orang < 1) $jumlah_orang = 1;
    if ($jumlah_orang > 5) $jumlah_orang = 5;

    // Validasi Open Match
    if ($is_open_match) {
        if ($maks_slot_open < 1) $maks_slot_open = 1;
        if ($maks_slot_open > (5 - $jumlah_orang)) $maks_slot_open = 5 - $jumlah_orang;
    } else {
        $maks_slot_open = 0;
        $catatan_open = '';
    }

    // Validasi jam: harus kelipatan 5 dan dalam range 10:00–21:55
    if (!preg_match('/^\d{2}:\d{2}$/', $jam)) { echo "Error: Format jam tidak valid."; exit; }
    list($h, $m) = explode(':', $jam);
    $h = intval($h); $m = intval($m);
    $totalMins = $h * 60 + $m;
    if ($totalMins < 600 || $totalMins > 1315) { echo "Error: Jam harus antara 10:00–21:55."; exit; }
    if ($m % 5 !== 0) { echo "Error: Menit harus kelipatan 5."; exit; }

    if (empty($tanggal)) { echo "Error: Tanggal belum dipilih."; exit; }
    if (empty($paket_id)) { echo "Error: Paket ID tidak valid."; exit; }

    $status = 'aktif';
    $query = "INSERT INTO booking (user_id, paket_id, tanggal_booking, jam_booking, jumlah_orang, total_harga, status, is_open_match, maks_slot_open, catatan_open_match) 
              VALUES ('$user_id', '$paket_id', '$tanggal', '$jam', '$jumlah_orang', '$total_harga', '$status', '$is_open_match', '$maks_slot_open', '$catatan_open')";

    if (mysqli_query($koneksi, $query)) {
        echo trim(mysqli_insert_id($koneksi));
    } else {
        echo "Error MySQL: " . mysqli_error($koneksi);
    }
    exit;
} else {
    header("Location: booking.php");
    exit;
}