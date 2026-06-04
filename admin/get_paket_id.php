<?php
require '../koneksi.php';
$type = isset($_GET['type']) ? $_GET['type'] : 'weekday';
$type = ($type === 'weekend') ? 'weekend' : 'weekday';
$r = mysqli_query($koneksi, "SELECT id FROM paket_bermain WHERE nama_paket = '$type' LIMIT 1");
if ($row = mysqli_fetch_assoc($r)) {
    echo $row['id'];
} else {
    // Fallback: ambil paket pertama
    $r2 = mysqli_query($koneksi, "SELECT id FROM paket_bermain LIMIT 1");
    $row2 = mysqli_fetch_assoc($r2);
    echo $row2 ? $row2['id'] : '0';
}