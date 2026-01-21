<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../auth.php';
include_once __DIR__ . '/../partials/navbar.php';

$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin - Daftar Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff6347; /* Tomato */
            --secondary-color: #343a40; /* Dark gray */
            --light-gray: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--secondary-color);
        }

        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .table th {
            background-color: #f1f3f5;
            font-weight: 600;
            color: #495057;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(255, 99, 71, 0.05);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: #e0553b;
            border-color: #e0553b;
        }

        .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background-color: #e0a800;
            border-color: #d39e00;
        }

        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .no-products {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .no-products i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-boxes me-2"></i>Daftar Produk</h2>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Produk
        </a>
    </div>

    <div class="table-container">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th width="200">Aksi</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($products->num_rows === 0): ?>
                <tr>
                    <td colspan="4">
                        <div class="no-products">
                            <i class="fas fa-box-open"></i>
                            <h5>Belum ada produk</h5>
                            <p class="mb-0">Tambahkan produk pertama kamu untuk memulai.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($p = $products->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td>Rp <?= number_format($p['price'], 0, ',', '.') ?></td>
                    <td>
                        <?php if ($p['stock'] <= 0): ?>
                            <span class="badge bg-danger">Habis</span>
                        <?php elseif ($p['stock'] <= 5): ?>
                            <span class="badge bg-warning text-dark">Stok Rendah</span>
                        <?php else: ?>
                            <span class="badge bg-success"><?= (int)$p['stock'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning me-1">
                            <i class="fas fa-edit"></i> Edit
                        </a>

                        <a href="delete.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Hapus produk ini beserta semua gambarnya?')">
                            <i class="fas fa-trash"></i> Hapus
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>