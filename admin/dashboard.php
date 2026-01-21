<?php
require_once __DIR__ . '/init.php';
include __DIR__ . '/partials/navbar.php';

// Ambil statistik pesanan (dengan net revenue)
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN o.status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN o.status = 'processing' THEN 1 ELSE 0 END) AS processing,
        SUM(CASE WHEN o.status = 'shipped' THEN 1 ELSE 0 END) AS shipped,
        SUM(CASE WHEN o.status = 'completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
        SUM(o.total_price) - COALESCE(SUM(r.amount), 0) AS net_revenue
    FROM orders o
    LEFT JOIN refunds r ON o.id = r.order_id
");
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Ambil semua pesanan (untuk ditampilkan dan difilter oleh JS)
$stmt = $conn->prepare("
    SELECT o.*, u.username AS user_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
");
$stmt->execute();
$all_orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle update status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];

    if (in_array($new_status, ['pending', 'processing', 'shipped', 'completed', 'cancelled'])) {

        // Jika status berubah jadi 'cancelled'
        if ($new_status === 'cancelled') {
            // Ambil item pesanan
            $stmt_items = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $stmt_items->bind_param("i", $order_id);
            $stmt_items->execute();
            $items = $stmt_items->get_result();

            while ($item = $items->fetch_assoc()) {
                // Kembalikan stok
                $stmt_update = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                $stmt_update->bind_param("ii", $item['quantity'], $item['product_id']);
                $stmt_update->execute();
            }

            // Ambil total harga dari order
            $stmt_order = $conn->prepare("SELECT total_price FROM orders WHERE id = ?");
            $stmt_order->bind_param("i", $order_id);
            $stmt_order->execute();
            $order_info = $stmt_order->get_result()->fetch_assoc();
            $total_price = $order_info['total_price'];

            // Simpan ke tabel refunds
            $stmt_refund = $conn->prepare("
                INSERT INTO refunds (order_id, refund_id, amount, reason, status, created_at)
                VALUES (?, ?, ?, ?, 'pending', NOW())
            ");
            $refund_id = 'REFUND_' . time(); // Contoh ID refund
            $reason = 'Dibatalkan oleh admin';
            $stmt_refund->bind_param("isds", $order_id, $refund_id, $total_price, $reason);
            $stmt_refund->execute();

            // Update status pesanan jadi cancelled
            $stmt_update_order = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
            $stmt_update_order->bind_param("i", $order_id);
            $stmt_update_order->execute();

            // Optional: Kurangi total_revenue (jika kamu ingin menghitung net revenue)
            // Ini opsional, karena biasanya revenue tetap tercatat, dan refund dicatat sebagai pengurangan
        }

        // Update status pesanan
        $stmt_update = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt_update->bind_param("si", $new_status, $order_id);
        $stmt_update->execute();
        header('Location: dashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff6347;
            --secondary-color: #343a40;
            --light-gray: #f8f9fa;
        }

        body {
            background-color: var(--light-gray);
            /* padding-top: 70px; */ /* Dihapus agar tidak ada jarak */
        }

        .stat-card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            border-left: 4px solid;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-card .icon {
            font-size: 2rem;
            opacity: 0.3;
            position: absolute;
            right: 15px;
            top: 15px;
        }
        .stat-card h5 {
            font-weight: 600;
            margin-bottom: 10px;
        }
        .stat-card .value {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .stat-pending { border-left-color: #FF6B6B; }
        .stat-waiting { border-left-color: #FF9F43; }
        .stat-processing { border-left-color: #4ECDC4; }
        .stat-shipped { border-left-color: #FFD700; }
        .stat-completed { border-left-color: #4CAF50; }
        .stat-revenue { border-left-color: #2196F3; }

        .order-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .order-status {
            font-size: 0.85rem;
            padding: 4px 8px;
        }

        .btn.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
    </style>
</head>
<body>

    <div class="container mt-4">

        <h1><i class="fas fa-tachometer-alt me-2"></i> Dashboard Admin</h1>
        <p>Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>!</p>

        <!-- Statistik Pesanan -->
        <h4><i class="fas fa-chart-line me-2"></i> Data Pesanan</h4>
        <div class="row mb-4">
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="stat-card stat-pending">
                    <h5>BELUM DIBAYAR</h5>
                    <div class="value"><?= $stats['pending'] ?></div>
                    <i class="fas fa-dollar-sign icon"></i>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="stat-card stat-waiting">
                    <h5>MENUNGGU KONFIRMASI</h5>
                    <div class="value"><?= $stats['pending'] ?></div>
                    <i class="fas fa-clock icon"></i>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="stat-card stat-processing">
                    <h5>DIPROSES</h5>
                    <div class="value"><?= $stats['processing'] ?></div>
                    <i class="fas fa-cog icon"></i>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="stat-card stat-shipped">
                    <h5>DIKIRIM</h5>
                    <div class="value"><?= $stats['shipped'] ?></div>
                    <i class="fas fa-truck icon"></i>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="stat-card stat-completed">
                    <h5>SELESAI</h5>
                    <div class="value"><?= $stats['completed'] ?></div>
                    <i class="fas fa-check-circle icon"></i>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="stat-card stat-revenue">
                    <h5>HASIL PENJUALAN</h5>
                    <div class="value">Rp <?= number_format($stats['net_revenue'] ?? 0, 0, ',', '.') ?></div>
                    <i class="fas fa-money-bill-wave icon"></i>
                </div>
            </div>
        </div>

        <!-- Filter Pesanan -->
        <h4><i class="fas fa-box-open me-2"></i> Daftar Pesanan</h4>

        <div class="mb-4">
            <button class="btn btn-sm btn-outline-secondary active" data-filter="all">Semua</button>
            <button class="btn btn-sm btn-outline-info" data-filter="pending">Menunggu Konfirmasi</button>
            <button class="btn btn-sm btn-outline-warning" data-filter="processing">Diproses</button>
            <button class="btn btn-sm btn-outline-primary" data-filter="shipped">Dikirim</button>
            <button class="btn btn-sm btn-outline-success" data-filter="completed">Selesai</button>
            <button class="btn btn-sm btn-outline-danger" data-filter="cancelled">Dibatalkan</button>
        </div>

        <!-- Daftar Pesanan -->
        <div id="orders-list">
            <?php foreach ($all_orders as $order): ?>
                <div class="order-card" data-status="<?= $order['status'] ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5>Order #<?= $order['id'] ?></h5>
                            <small class="text-muted">Pelanggan: <?= htmlspecialchars($order['user_name']) ?></small><br>
                            <small class="text-muted">Dibuat: <?= date('d M Y H:i', strtotime($order['created_at'])) ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge order-status 
                                <?= $order['status'] == 'completed' ? 'bg-success' : 
                                   ($order['status'] == 'shipped' ? 'bg-info' : 
                                   ($order['status'] == 'processing' ? 'bg-warning' : 
                                   ($order['status'] == 'cancelled' ? 'bg-danger' : 'bg-secondary'))) ?>">
                                <?= ucfirst(htmlspecialchars($order['status'])) ?>
                            </span><br>
                            <strong>Rp <?= number_format($order['total_price'], 0, ',', '.') ?></strong>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="orders.php?order_id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye me-1"></i> Lihat Detail
                        </a>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <select name="new_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">-- Ubah Status --</option>
                                <option value="processing">Processing</option>
                                <option value="shipped">Shipped</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        

    </div>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <script>
        document.querySelectorAll('[data-filter]').forEach(button => {
            button.addEventListener('click', function () {
                const filter = this.getAttribute('data-filter');

                // Update active button
                document.querySelectorAll('[data-filter]').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');

                // Show/hide orders
                document.querySelectorAll('.order-card').forEach(card => {
                    if (filter === 'all' || card.getAttribute('data-status') === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Default: Tampilkan semua
        document.querySelector('[data-filter="all"]').click();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>