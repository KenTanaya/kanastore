<?php
// AKTIFKAN DISPLAY ERROR (hanya untuk dev)
error_reporting(E_ALL & ~E_WARNING);
ini_set('display_errors', 1);

// checkout.php
require_once 'config.php';
require_once 'functions.php';

// Load Midtrans Library
require_once dirname(__FILE__) . '/vendor/autoload.php';

require_once __DIR__ . '/config/midtrans.php';


// Pastikan user login
if (!is_logged_in()) {
    header("Location: login.php");
    exit();
}

$userId = get_current_user_id();
$cartItems = [];
$totalPrice = 0;
$message = '';
$messageType = '';
$snapToken = null; // akan diisi bila createTransaction sukses
$paymentMethod = null;

// Ambil item keranjang & hitung total
$stmt = $conn->prepare("
    SELECT 
        p.id, 
        p.name, 
        p.price, 
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) AS image_url, 
        crt.quantity, 
        p.stock 
    FROM cart crt
    JOIN products p ON crt.product_id = p.id
    WHERE crt.user_id = ?
");

if (!$stmt) {
    die("SQL ERROR DI KERANJANG: " . $conn->error);
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if ($row['quantity'] > $row['stock']) {
            $message = "Maaf, stok produk '" . htmlspecialchars($row['name']) . "' tidak mencukupi. Silakan sesuaikan jumlah di keranjang.";
            $messageType = 'warning';
            $cartItems = [];
            break;
        }
        $cartItems[] = $row;
        // pastikan price dan quantity numeric
        $totalPrice += ((float)$row['price']) * ((int)$row['quantity']);
    }
}
$stmt->close();

if (empty($cartItems)) {
    if (!$message) {
        $message = "Keranjang Anda kosong, tidak dapat melanjutkan ke checkout.";
        $messageType = 'info';
    }
}

// Data pengguna untuk pre-fill formulir
$user = get_user_by_id($conn, $userId);
$currentUsername = get_current_username();


// Proses form POST (non-AJAX)
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($cartItems)) {
    $shippingName = sanitize_input($_POST['shipping_name']);
    $shippingAddress = sanitize_input($_POST['shipping_address']);
    $shippingPhone = sanitize_input($_POST['shipping_phone']);
    $paymentMethod = sanitize_input($_POST['payment_method']);

    // siapkan item_details & pastikan tipe aman
    $item_details = [];
    foreach ($cartItems as $item) {
        $price = (int)$item['price'];   // Pastikan integer untuk Midtrans
        $quantity = (int)$item['quantity'];
        if ($price > 0 && $quantity > 0) {
            $item_details[] = [
                'id' => $item['id'],
                'price' => $price,
                'quantity' => $quantity,
                'name' => $item['name'],
            ];
        }
    }

    if ($paymentMethod === 'Midtrans') {
        // Mulai transaksi DB (INSERT order + order_items)
        $conn->begin_transaction();
        try {
            // Insert order (status pending) — sesuai struktur tabel orders
            $stmt_order = $conn->prepare("
                INSERT INTO orders (
                    user_id,
                    total_price,
                    shipping_address,
                    payment_method,
                    status
                ) VALUES (?, ?, ?, ?, 'pending')
            ");

            if (!$stmt_order) {
                throw new Exception("Prepare orders failed: " . $conn->error);
            }

            // bind: i = int, d = double, s = string, s = string
            if (!$stmt_order->bind_param("idss", $userId, $totalPrice, $shippingAddress, $paymentMethod)) {
                throw new Exception("Bind param orders failed: " . $stmt_order->error);
            }

            if (!$stmt_order->execute()) {
                throw new Exception("Execute orders failed: " . $stmt_order->error);
            }

            $orderId = $conn->insert_id;
            $stmt_order->close();

            // Insert order_items — <== IMPORTANT: gunakan kolom 'quantity' (sesuai DB)
$stmt_order_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
if (!$stmt_order_item) {
    throw new Exception("Prepare order_items failed: " . $conn->error);
}

foreach ($cartItems as $item) {
    $p_id = (int)$item['id'];
    $p_qty = (int)$item['quantity'];
    $p_price = (float)$item['price']; // price_at_order (decimal/double)
    if (!$stmt_order_item->bind_param("iiid", $orderId, $p_id, $p_qty, $p_price)) {
        throw new Exception("Bind param order_items failed for product_id {$p_id}: " . $stmt_order_item->error);
    }
    if (!$stmt_order_item->execute()) {
        throw new Exception("Execute order_items failed for product_id {$p_id}: " . $stmt_order_item->error);
    }
}
$stmt_order_item->close();

// ✅ TAMBAHKAN: Kurangi stok produk saat checkout Midtrans
$stmt_stock_update = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
if (!$stmt_stock_update) {
    throw new Exception("Prepare stock update failed: " . $conn->error);
}

foreach ($cartItems as $item) {
    $p_id = (int)$item['id'];
    $p_qty = (int)$item['quantity'];

    if (!$stmt_stock_update->bind_param("ii", $p_qty, $p_id)) {
        throw new Exception("Bind stock update failed for product_id {$p_id}: " . $stmt_stock_update->error);
    }
    if (!$stmt_stock_update->execute()) {
        throw new Exception("Execute stock update failed for product_id {$p_id}: " . $stmt_stock_update->error);
    }
}
$stmt_stock_update->close();

// ✅ TAMBAHKAN: Kosongkan keranjang saat checkout Midtrans
$stmt_clear_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
if (!$stmt_clear_cart) {
    throw new Exception("Prepare clear cart failed: " . $conn->error);
}
if (!$stmt_clear_cart->bind_param("i", $userId)) {
    throw new Exception("Bind clear cart failed: " . $stmt_clear_cart->error);
}
if (!$stmt_clear_cart->execute()) {
    throw new Exception("Execute clear cart failed: " . $stmt_clear_cart->error);
}
$stmt_clear_cart->close();

// Commit DB
$conn->commit();

            // Siapkan params Midtrans (pastikan gross_amount integer)
            $params = [
                'transaction_details' => [
                    'order_id' => (string)$orderId,
                    'gross_amount' => (int)$totalPrice,
                ],
                'customer_details' => [
                    'first_name' => $shippingName,
                    'last_name'  => "",
                    'email'      => isset($user['email']) && filter_var($user['email'], FILTER_VALIDATE_EMAIL) ? $user['email'] : 'testing@kanastore.com',
                    'phone'      => $shippingPhone ?: '081000000000',
                    'billing_address' => [
                        'first_name' => $shippingName,
                        'phone'      => $shippingPhone,
                        'address'    => $shippingAddress,
                    ],
                    'shipping_address' => [
                        'first_name' => $shippingName,
                        'phone'      => $shippingPhone,
                        'address'    => $shippingAddress,
                    ],
                ],
                'item_details' => $item_details,
                // NOTE: remove callbacks or set to valid reachable URLs if needed
            ];

            // Create Snap Token (MIDTRANS) — bisa melempar exception, tangkap untuk debug
            try {
                $snapToken = \Midtrans\Snap::createTransaction($params)->token;
            } catch (Exception $e_mid) {
                // jika Midtrans gagal, kita log dan informasikan user (tetap tidak merusak DB karena sudah commit)
                error_log("Midtrans createTransaction error: " . $e_mid->getMessage());
                // tampilkan debug message ke halaman untuk saat ini
                $message = "Midtrans error: " . htmlspecialchars($e_mid->getMessage());
                $messageType = 'danger';
                $snapToken = null;
            }

            // (Opsional) Simpan snap token ke orders.payment_id jika ingin
            if ($snapToken) {
                $stmt_save_token = $conn->prepare("UPDATE orders SET payment_id = ? WHERE id = ?");
                if ($stmt_save_token) {
                    $stmt_save_token->bind_param("si", $snapToken, $orderId);
                    $stmt_save_token->execute();
                    $stmt_save_token->close();
                } else {
                    error_log("Couldn't prepare update payment_id: " . $conn->error);
                }
            }
        } catch (Exception $e) {
            // Rollback jika error
            $conn->rollback();
            error_log("MIDTRANS/DB ERROR: " . $e->getMessage());
            // Tampilkan debug message (untuk development). Ubah jadi user-friendly di production.
            $message = "Gagal memproses pesanan (debug): " . htmlspecialchars($e->getMessage());
            $messageType = 'danger';
            $snapToken = null;
        }

    } elseif ($paymentMethod === 'COD') {
        // LOGIKA COD (langsung simpan & kurangi stok, kemudian redirect)
        $conn->begin_transaction();

        try {
            // Insert order (status processing)
            $stmt_order = $conn->prepare("
                INSERT INTO orders (user_id, total_price, shipping_address, payment_method, status)
                VALUES (?, ?, ?, ?, 'processing')
            ");
            if (!$stmt_order) {
                throw new Exception("Prepare orders (COD) failed: " . $conn->error);
            }
            if (!$stmt_order->bind_param("idss", $userId, $totalPrice, $shippingAddress, $paymentMethod)) {
                throw new Exception("Bind orders (COD) failed: " . $stmt_order->error);
            }
            if (!$stmt_order->execute()) {
                throw new Exception("Execute orders (COD) failed: " . $stmt_order->error);
            }
            $orderId = $conn->insert_id;
            $stmt_order->close();

            // Insert order_items (gunakan kolom 'quantity')
            $stmt_order_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)");
            if (!$stmt_order_item) {
                throw new Exception("Prepare order_items (COD) failed: " . $conn->error);
            }

            $stmt_stock_update = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            if (!$stmt_stock_update) {
                throw new Exception("Prepare stock update failed: " . $conn->error);
            }

            foreach ($cartItems as $item) {
                $p_id = (int)$item['id'];
                $p_qty = (int)$item['quantity'];
                $p_price = (float)$item['price'];
                if (!$stmt_order_item->bind_param("iiid", $orderId, $p_id, $p_qty, $p_price)) {
                    throw new Exception("Bind order_items (COD) failed for product_id {$p_id}: " . $stmt_order_item->error);
                }
                if (!$stmt_order_item->execute()) {
                    throw new Exception("Execute order_items (COD) failed for product_id {$p_id}: " . $stmt_order_item->error);
                }

                if (!$stmt_stock_update->bind_param("ii", $p_qty, $p_id)) {
                    throw new Exception("Bind stock update failed for product_id {$p_id}: " . $stmt_stock_update->error);
                }
                if (!$stmt_stock_update->execute()) {
                    throw new Exception("Execute stock update failed for product_id {$p_id}: " . $stmt_stock_update->error);
                }
            }
            $stmt_order_item->close();
            $stmt_stock_update->close();

            // Kosongkan keranjang
            $stmt_clear_cart = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            if (!$stmt_clear_cart) {
                throw new Exception("Prepare clear cart failed: " . $conn->error);
            }
            if (!$stmt_clear_cart->bind_param("i", $userId)) {
                throw new Exception("Bind clear cart failed: " . $stmt_clear_cart->error);
            }
            if (!$stmt_clear_cart->execute()) {
                throw new Exception("Execute clear cart failed: " . $stmt_clear_cart->error);
            }
            $stmt_clear_cart->close();

            $conn->commit();
            // Redirect ke success page untuk COD
            header("Location: payment_status.php?order_id=$orderId&total=$totalPrice&method=COD&status=success");
            exit();


        } catch (Exception $e) {
            $conn->rollback();
            error_log("Checkout COD Error: " . $e->getMessage());
            $message = "Gagal memproses pesanan (debug): " . htmlspecialchars($e->getMessage());
            $messageType = 'danger';
        }
    }

}


$profilePhoto = 'assets/images/profile/default.png'; // default avatar

if ($loggedIn) {
    $stmtUser = $conn->prepare("SELECT photo FROM users WHERE id = ?");
    $uid = get_current_user_id();
    $stmtUser->bind_param("i", $uid);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result()->fetch_assoc();

    if (!empty($resUser['photo']) && file_exists($resUser['photo'])) {
        $profilePhoto = $resUser['photo'];
    }
}
?>
<!-- (HTML bagian bawah tidak diubah) -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="icon" href="assets/favicon/favicon.ico" type="image/x-icon">
    <!-- Snap JS (SANDBOX) -->
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?= htmlspecialchars($CLIENT_KEY) ?>"></script>
    <style>
        /* ... (CSS Styling Anda) ... */
        :root {
            --primary-color: #ff6347;
            --secondary-color: #343a40;
            --light-gray: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--secondary-color);
        }

        .navbar {
            background-color: var(--primary-color);
        }
        .navbar .nav-link, .navbar-brand {
            color: white !important;
            font-weight: bold;
        }
        .navbar .nav-link:hover {
            color: rgba(255, 255, 255, 0.75) !important;
        }
        .navbar-brand {
            font-size: 1.5rem;
        }
        .profile-link {
            text-decoration: none;
            color: white !important;
        }
        .profile-link:hover {
            color: rgba(255, 255, 255, 0.75) !important;
        }
        .btn-primary-custom {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        .btn-primary-custom:hover {
            background-color: #e55338;
            border-color: #e55338;
        }
        .checkout-container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        .order-summary-item {
            display: flex;
            align-items: center;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .order-summary-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .order-summary-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 15px;
        }
        .order-summary-item .item-details {
            flex-grow: 1;
        }
        .order-summary-item .item-price {
            font-weight: bold;
            color: var(--primary-color);
            white-space: nowrap;
        }
        .total-price-final {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="nav-link me-3" href="javascript:history.back()">
                <i class="fas fa-arrow-left me-1"></i>
            </a>
            <a class="navbar-brand" href="index.php">
                KanaStore
            </a>
            <div class="ms-auto d-flex align-items-center">
                <a class="nav-link me-3" href="index.php">
                    <i class="fas fa-home me-1"></i> Beranda
                </a>
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($currentUsername) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="profile.php">Profil Saya</a></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?> text-center" role="alert">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cartItems)): ?>
            <div class="checkout-container">
                <div class="row">
                    <div class="col-md-7">
                        <h4 class="mb-4">Informasi Pengiriman</h4>
                        <form id="checkoutForm" action="checkout.php" method="POST">
                            <div class="mb-3">
                                <label for="shippingName" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="shippingName" name="shipping_name" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="shippingAddress" class="form-label">Alamat Lengkap</label>
                                <textarea class="form-control" id="shippingAddress" name="shipping_address" rows="4" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
    <label for="shippingPhone" class="form-label">Nomor Telepon</label>
    <input 
        type="tel" 
        class="form-control" 
        id="shippingPhone" 
        name="shipping_phone" 
        value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
        placeholder="Contoh: 081234567890"
        required 
        pattern="[0-9]{8,15}" 
        title="Nomor telepon harus berupa angka, minimal 8 digit dan maksimal 15 digit."
        inputmode="numeric" 
        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15);"
    >
    <div class="form-text">Masukkan nomor telepon yang aktif (8-15 digit angka).</div>
</div>

                            <h4 class="mt-5 mb-4">Metode Pembayaran</h4>
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payment_midtrans" value="Midtrans" required <?= (isset($paymentMethod) && $paymentMethod === 'Midtrans') ? 'checked' : 'checked' ?>>
                                    <label class="form-check-label" for="payment_midtrans">
                                        <i class="fas fa-credit-card me-2"></i> Pembayaran Online (QRIS, VA Bank, E-Wallet, dll.)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payment_cod" value="COD" required <?= (isset($paymentMethod) && $paymentMethod === 'COD') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="payment_cod">
                                        <i class="fas fa-truck me-2"></i> Cash On Delivery (COD)
                                    </label>
                                </div>
                            </div>
                            <button type="submit" id="submitPaymentButton" class="btn btn-primary-custom btn-lg w-100 mt-4">Bayar Sekarang</button>
                        </form>
                    </div>
                    <div class="col-md-5">
                        <h4 class="mb-4">Ringkasan Pesanan</h4>
                        <?php foreach ($cartItems as $item): ?>
                            <div class="order-summary-item mb-3">
                                <img src="<?= htmlspecialchars($item['image_url'] ?? 'assets/images/products/product_placeholder.jpg') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <div class="item-details">
                                    <div><?= htmlspecialchars($item['name']) ?></div>
                                    <small class="text-muted"><?= $item['quantity'] ?> x IDR <?= number_format($item['price'], 0, ',', '.') ?></small>
                                </div>
                                <div class="item-price">IDR <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?></div>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between mt-3">
                            <h5>Total Harga</h5>
                            <h5 class="total-price-final">IDR <?= number_format($totalPrice, 0, ',', '.') ?></h5>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                Keranjang Anda kosong. <a href="index.php">Mulai belanja sekarang!</a>
            </div>
        <?php endif; ?>
    </div>

    <footer class="bg-secondary text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; <?= date('Y') ?> KanaStore. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script type="text/javascript">
        // Non-AJAX: submit form normally, but show spinner/button state while submitting
        const submitButton = document.getElementById('submitPaymentButton');
        const checkoutForm = document.getElementById('checkoutForm');

        checkoutForm.addEventListener('submit', function (e) {
            // Validate form first (HTML5)
            if (!checkoutForm.checkValidity()) {
                // Let browser show validation messages
                return;
            }

            // Show spinner to indicate processing (visual only)
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Mempersiapkan Pembayaran...';
            // allow form to submit normally (no fetch)
        });
    </script>

    <script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="<?= htmlspecialchars($_ENV['MIDTRANS_CLIENT_KEY']) ?>">
</script>


    <?php if (!empty($snapToken)): ?>
    <script type="text/javascript">
        // Jika server berhasil membuat snapToken, panggil snap.pay otomatis
        (function(){
            var token = <?= json_encode($snapToken) ?>;
            // Pastikan snap JS sudah termuat
            if (typeof snap !== 'undefined' && token) {
                snap.pay(token, {
                    onSuccess: function(result){
                        window.location.href = 'payment_status.php?order_id=' + result.order_id + '&total=' + result.gross_amount + '&status=success' + '&method=' + result.payment_type;
                    },
                    onPending: function(result){
                        window.location.href = 'payment_status.php?order_idr=' + result.order_id + '&total=' + result.gross_amount + '&status=pending' + '&method=' + result.payment_type;
                    },
                    onError: function(result){
                        window.location.href = 'payment_status.php?order_id=' + result.order_id + '&total=' + result.gross_amount + '&status=error' + '&method=' + result.payment_type;
                    },
                    onClose: function(){
                        alert('Anda menutup jendela pembayaran.');
                        // don't change page; user can try again
                    }
                });
            } else {
                console.error('Midtrans snap object not available or token missing.');
            }
        })();
    </script>
    <?php endif; ?>

</body>
</html>


<?php 
// Elemen Tersembunyi untuk Snap Token
if ($snapToken) {
    echo '<input type="hidden" id="midtrans-snap-token" value="' . htmlspecialchars($snapToken) . '">';
}
?>