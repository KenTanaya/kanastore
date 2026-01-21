<?php
require '../init.php';
require '../auth.php';
include '../partials/navbar.php';

$slides = $conn->query("SELECT * FROM slideshow ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slide Iklan - KanaStore</title>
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

        .slide-img {
            width: 200px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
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

        .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background-color: #e0a800;
            border-color: #d39e00;
        }

        .no-slides {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .no-slides i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-images me-2"></i> Daftar Slide Iklan</h2>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Slide
        </a>
    </div>

    <div class="table-container">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Gambar</th>
                    <th>Caption</th>
                    <th width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>

            <?php if ($slides->num_rows === 0): ?>
                <tr>
                    <td colspan="3">
                        <div class="no-slides">
                            <i class="fas fa-image"></i>
                            <h5>Belum ada slide</h5>
                            <p class="mb-0">Tambahkan slide pertama kamu untuk memulai.</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>

            <?php while($s = $slides->fetch_assoc()): ?>
            <tr>
                <td>
                    <img src="../../<?= htmlspecialchars($s['image_url']) ?>" class="slide-img" alt="Slide">
                </td>
                <td><?= htmlspecialchars($s['caption']) ?></td>
                <td>
                    <!-- Tombol Edit (jika kamu punya edit.php) -->
                    <a href="edit.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-warning me-1">
                        <i class="fas fa-edit"></i> Edit
                    </a>

                    <!-- Tombol Delete -->
                    <a href="delete.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Hapus slide ini?')">
                        <i class="fas fa-trash"></i> Hapus
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>

</div>

<?php include '../partials/footer.php'; ?>

</body>
</html>