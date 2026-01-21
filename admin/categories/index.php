<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../auth.php';
include_once __DIR__ . '/../partials/navbar.php';

$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kategori - KanaStore Admin</title>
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
        }

        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: #e0553b;
            border-color: #e0553b;
        }

        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .no-categories {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .no-categories i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-tags me-2"></i> Daftar Kategori</h2>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Kategori
        </a>
    </div>

    <div class="table-container">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($categories->num_rows === 0): ?>
                <tr>
                    <td colspan="2">
                        <div class="no-categories">
                            <i class="fas fa-folder-open"></i>
                            <h5>Belum ada kategori</h5>
                            <p class="mb-0">Tambahkan kategori pertama kamu untuk memulai.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while($cat = $categories->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($cat['name']) ?></td>
                <td>
                    <a href="edit.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-warning me-1">
                        <i class="fas fa-edit"></i> Edit
                    </a>

                    <a href="delete.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Hapus kategori ini?')">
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