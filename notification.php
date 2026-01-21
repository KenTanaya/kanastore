<?php
// notification.php
// File ini menerima POST request dari server Midtrans (Webhook/Callback)

// 1. Muat (Load) Library Midtrans & Konfigurasi
// Sesuaikan path ini jika Anda tidak menggunakan Composer
require_once dirname(__FILE__) . '/vendor/autoload.php'; 
require_once 'config.php'; // Anggap file ini berisi koneksi database ($conn)

require_once __DIR__ . '/config/midtrans.php';


// Konfigurasi Midtrans
\Midtrans\Config::$serverKey = $SERVER_KEY;
\Midtrans\Config::$isProduction = $IS_PRODUCTION;
;

// 2. Ambil Data Notifikasi
try {
    // Objek Notification akan otomatis mengambil dan mem-parsing data POST dari Midtrans
    $notif = new \Midtrans\Notification();
} catch (\Exception $e) {
    // Log atau tangani jika ada masalah saat mengambil data notifikasi
    http_response_code(500); // Beri tahu Midtrans ada masalah server
    die($e->getMessage());
}

// 3. Ambil Status Penting
$transaction_status = $notif->transaction_status;
$fraud_status = $notif->fraud_status;
$order_id = $notif->order_id; // ID pesanan yang Anda kirimkan dari checkout.php
$payment_type = $notif->payment_type;
$gross_amount = $notif->gross_amount; // Jumlah pembayaran

// 4. Logika Pemrosesan Status Pembayaran
// Selalu gunakan switch case untuk status transaksi
if ($transaction_status == 'capture') {
    // Status 'capture' hanya terjadi untuk Kartu Kredit yang pembayarannya sukses.
    if ($fraud_status == 'challenge') {
        // Kartu Kredit: Perlu dicek manual, simpan status: 'challenge'
        $newStatus = 'challenge';
    } else if ($fraud_status == 'accept') {
        // Kartu Kredit: Pembayaran sukses, simpan status: 'settlement'
        $newStatus = 'settlement';
    }
} else if ($transaction_status == 'settlement') {
    // Status 'settlement' terjadi untuk semua metode pembayaran lain (VA, QRIS, e-wallet) yang SUKSES
    $newStatus = 'settlement';
    
} else if ($transaction_status == 'pending') {
    // User memilih metode (misal VA/QRIS) tapi belum membayar
    $newStatus = 'pending';
    
} else if ($transaction_status == 'deny' || $transaction_status == 'expire' || $transaction_status == 'cancel') {
    // Transaksi ditolak (kartu), kadaluarsa (VA/QRIS), atau dibatalkan
    $newStatus = 'failed';
    
} else if ($transaction_status == 'refund' || $transaction_status == 'partial_refund') {
    // Ada pengembalian dana
    $newStatus = 'refund';
    
} else {
    // Status lainnya
    $newStatus = 'unknown';
}

// 5. Update Database (Logika Utama)
// Logika ini harus dijalankan HANYA JIKA status baru berbeda dengan status lama di database
if (isset($newStatus) && $newStatus != 'unknown') {
    $conn->begin_transaction();

    try {
        // 5.1. Ambil status pesanan saat ini
        $stmt_check = $conn->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt_check->bind_param("i", $order_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        $currentOrder = $result->fetch_assoc();
        $stmt_check->close();
        
        $currentStatus = $currentOrder['status'] ?? 'initial';
        
        // 5.2. Lakukan update status ke database
        $stmt_update = $conn->prepare("UPDATE orders SET status = ?, payment_type = ?, transaction_data = ? WHERE id = ?");
        // transaction_data bisa menyimpan seluruh JSON notifikasi Midtrans untuk audit
        $json_notif = json_encode($notif); 
        $stmt_update->bind_param("sssi", $newStatus, $payment_type, $json_notif, $order_id);
        $stmt_update->execute();
        $stmt_update->close();

        // 5.3. LOGIKA KRUSIAL: PENGURANGAN STOK & PENGOSONGAN KERANJANG
        // Logika ini hanya dijalankan JIKA status berubah menjadi SETTLEMENT (Pembayaran Lunas/Sukses)
        // DAN status sebelumnya BUKAN settlement/processing (untuk menghindari double processing)
        if ($newStatus === 'settlement' && $currentStatus !== 'settlement' && $currentStatus !== 'processing') {
            
            // Ambil item pesanan
            $stmt_items = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $stmt_items->bind_param("i", $order_id);
            $stmt_items->execute();
            $result_items = $stmt_items->get_result();
            
            $stmt_stock_update = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            
            while ($item = $result_items->fetch_assoc()) {
                // Kurangi stok produk
                $stmt_stock_update->bind_param("ii", $item['quantity'], $item['product_id']);
                $stmt_stock_update->execute();
            }
            
            $stmt_items->close();
            $stmt_stock_update->close();

            // Kosongkan keranjang user (setelah status lunas)
            // Asumsi user_id bisa didapatkan dari tabel orders
            $stmt_user = $conn->prepare("SELECT user_id FROM orders WHERE id = ?");
            $stmt_user->bind_param("i", $order_id);
            $stmt_user->execute();
            $userId = $stmt_user->get_result()->fetch_assoc()['user_id'];
            $stmt_user->close();
            
            if ($userId) {
                $stmt_clear_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt_clear_cart->bind_param("i", $userId);
                $stmt_clear_cart->execute();
                $stmt_clear_cart->close();
            }
        }
        
        $conn->commit();
        http_response_code(200); // Beri tahu Midtrans: Sukses menerima notifikasi
        
    } catch (\Exception $e) {
        $conn->rollback();
        // Log error ke file atau database
        error_log("Gagal memproses notifikasi Midtrans untuk Order ID " . $order_id . ": " . $e->getMessage());
        http_response_code(500); // Beri tahu Midtrans ada masalah database
    }
} else {
    // Jika tidak ada status yang valid atau status tidak perlu diupdate
    http_response_code(200);
}