<?php
// 1. Panggil koneksi database
require '../koneksi.php';

// 2. Server Key Midtrans Anda
$server_key = "Mid-server-erWhl2K9ADsOPdwg9_9pPu0f";

// 3. Tangkap data JSON yang dikirim oleh Midtrans
$json_result = file_get_contents('php://input');
$data = json_decode($json_result, true);

if ($data) {
    // Ambil variabel dari notifikasi Midtrans
    $order_id = $data['order_id'];
    $status_code = $data['status_code'];
    $gross_amount = $data['gross_amount'];
    $transaction_status = $data['transaction_status'];
    $signature_key_midtrans = $data['signature_key'];

    // 4. Validasi Keamanan (Memastikan data benar dari Midtrans)
    $my_signature_key = hash('sha512', $order_id . $status_code . $gross_amount . $server_key);

    if ($my_signature_key === $signature_key_midtrans) {
        
        // 5. Ekstrak ID Booking Anda
        // Di pembayaran.php, Anda membuat order_id dengan format: GOKART-{id_booking}-{waktu}
        // Kita perlu mengambil angka {id_booking} yang ada di tengah
        $parts = explode('-', $order_id);
        $booking_id = $parts[1]; 

        // 6. Update Status di Database sesuai respon Midtrans
        if ($transaction_status == 'capture' || $transaction_status == 'settlement') {
            // Jika sukses / lunas -> ubah status booking jadi 'selesai'
            mysqli_query($koneksi, "UPDATE booking SET status = 'selesai' WHERE id = '$booking_id'");
            
        } else if ($transaction_status == 'cancel' || $transaction_status == 'deny' || $transaction_status == 'expire') {
            // Jika gagal / kedaluwarsa -> ubah status booking jadi 'dibatalkan'
            mysqli_query($koneksi, "UPDATE booking SET status = 'dibatalkan' WHERE id = '$booking_id'");
        }
        
        // Wajib memberikan status HTTP 200 OK ke Midtrans
        http_response_code(200);
        echo "Notifikasi berhasil diproses";
        
    } else {
        http_response_code(403);
        echo "Signature Key tidak valid!";
    }
} else {
    http_response_code(400);
    echo "Tidak ada data yang diterima";
}
?>