<?php
require_once __DIR__ . '/../init.php';

// Ambil semua kategori
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = (float)$_POST['price'];
    $stock       = (int)$_POST['stock'];
    $category_id = (int)$_POST['category_id']; // Ambil dari form

    if ($name === '') {
        $error = 'Nama produk wajib diisi.';
    } elseif ($price < 0) {
        $error = 'Harga tidak boleh negatif.';
    } elseif ($stock < 0) {
        $error = 'Stok tidak boleh negatif.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO products (name, description, price, stock, category_id)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssdii", $name, $description, $price, $stock, $category_id);
        $stmt->execute();

        $productId = $conn->insert_id;

        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['name'] as $i => $filename) {
                if ($_FILES['images']['error'][$i] === 0) {

                    $newName = time() . '_' . basename($filename);
                    $relativePath = "assets/images/products/" . $newName;
                    $uploadPath   = __DIR__ . "/../../" . $relativePath;

                    move_uploaded_file($_FILES['images']['tmp_name'][$i], $uploadPath);

                    $isMain = ($i === 0) ? 1 : 0;

                    $stmtImg = $conn->prepare(
                        "INSERT INTO product_images (product_id, image_url, is_main)
                         VALUES (?, ?, ?)"
                    );
                    $stmtImg->bind_param("isi", $productId, $relativePath, $isMain);
                    $stmtImg->execute();
                }
            }
        }

        header("Location: index.php?success=1");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Produk - KanaStore</title>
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

        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 30px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary:hover {
            background-color: #e0553b;
            border-color: #e0553b;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }

        .form-label {
            font-weight: 600;
        }
    </style>
</head>
<body>

<?php include_once __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mt-4">

    <h2><i class="fas fa-plus-circle me-2"></i> Tambah Produk Baru</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" enctype="multipart/form-data">
            
            <!-- Nama -->
            <div class="mb-3">
                <label for="name" class="form-label">Nama Produk</label>
                <input type="text" name="name" id="name" class="form-control" placeholder="Nama Produk" required>
            </div>

            <!-- Kategori -->
            <div class="mb-3">
                <label for="category_id" class="form-label">Kategori</label>
                <select name="category_id" id="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Deskripsi -->
            <div class="mb-3">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea name="description" id="description" class="form-control" rows="4" placeholder="Deskripsikan " required></textarea>
            </div>

            <!-- Harga & Stok -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="price" class="form-label">Harga (Rp)</label>
                    <input type="number" name="price" id="price" class="form-control" min="0" step="1000" placeholder="Harga Produk" required>
                </div>
                <div class="col-md-6">
                    <label for="stock" class="form-label">Stok</label>
                    <input type="number" name="stock" id="stock" class="form-control" min="0" placeholder="Stok Produk" required>
                </div>
            </div>

            <!-- Gambar Produk -->
            <div class="mb-4">
                <label for="images" class="form-label">Gambar Produk</label>
                <input type="file" name="images[]" id="images" class="form-control" multiple accept="image/*" required>
                <small class="form-text text-muted">Upload minimal 1 gambar. Gambar pertama akan menjadi gambar utama.</small>
            </div>

            <!-- Submit & Kembali -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> Simpan Produk
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>

        </form>
    </div>

</div>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>