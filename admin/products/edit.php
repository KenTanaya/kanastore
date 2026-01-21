<?php
require_once __DIR__ . '/../init.php';

$id = $_GET['id'] ?? 0;
if (!$id) {
    die('Produk tidak ditemukan');
}

/* === AMBIL DATA PRODUK === */
$stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    die('Produk tidak ditemukan');
}

/* === AMBIL SEMUA KATEGORI === */
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");

/* === AMBIL GAMBAR === */
$images = $conn->query(
    "SELECT * FROM product_images WHERE product_id=$id ORDER BY is_main DESC, id ASC"
);

/* === UPDATE PRODUK === */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = (float)$_POST['price'];
    $stock       = (int)$_POST['stock'];
    $category_id = (int)$_POST['category_id']; // Tambahkan ini
    $mainImage   = $_POST['main_image'] ?? null;

    if ($name === '') {
        $error = 'Nama produk wajib diisi.';
    } elseif ($price < 0) {
        $error = 'Harga tidak boleh negatif.';
    } elseif ($stock < 0) {
        $error = 'Stok tidak boleh negatif.';
    } else {
        $stmt = $conn->prepare(
            "UPDATE products SET name=?, description=?, price=?, stock=?, category_id=? WHERE id=?"
        );
        $stmt->bind_param("ssdiii", $name, $description, $price, $stock, $category_id, $id);
        $stmt->execute();

        /* === SET GAMBAR UTAMA === */
        if ($mainImage) {
            $conn->query("UPDATE product_images SET is_main=0 WHERE product_id=$id");
            $stmt = $conn->prepare("UPDATE product_images SET is_main=1 WHERE id=?");
            $stmt->bind_param("i", $mainImage);
            $stmt->execute();
        }

        /* === TAMBAH GAMBAR BARU === */
        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['name'] as $i => $filename) {
                if ($_FILES['images']['error'][$i] === 0) {
                    $newName = time() . '_' . basename($filename);
                    $relativePath = "assets/images/products/" . $newName;
                    $uploadPath   = __DIR__ . "/../../" . $relativePath;

                    move_uploaded_file($_FILES['images']['tmp_name'][$i], $uploadPath);

                    $stmt = $conn->prepare(
                        "INSERT INTO product_images (product_id, image_url, is_main)
                         VALUES (?, ?, 0)"
                    );
                    $stmt->bind_param("is", $id, $relativePath);
                    $stmt->execute();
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
    <title>Edit Produk - KanaStore</title>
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

        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .img-preview {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border: 2px solid #ddd;
            border-radius: 8px;
            margin: 10px;
            display: inline-block;
            position: relative;
        }
        .img-preview img {
            width: 100%;
            height: 100%;
            border-radius: 6px;
        }
        .img-preview .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.4);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.2s;
            border-radius: 6px;
        }
        .img-preview:hover .overlay {
            opacity: 1;
        }
        .img-preview .overlay a {
            color: white;
            text-decoration: none;
        }
        .img-preview .overlay i {
            font-size: 1.2rem;
        }

        .form-label {
            font-weight: 600;
        }
    </style>
</head>
<body>

<?php include_once __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mt-4">

    <h2><i class="fas fa-edit me-2"></i> Edit Produk</h2>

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
                <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
            </div>

            <!-- Kategori -->
            <div class="mb-3">
                <label for="category_id" class="form-label">Kategori</label>
                <select name="category_id" id="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Deskripsi -->
            <div class="mb-3">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea name="description" id="description" class="form-control" rows="4" required><?= htmlspecialchars($product['description']) ?></textarea>
            </div>

            <!-- Harga -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="price" class="form-label">Harga (Rp)</label>
                    <input type="number" name="price" id="price" class="form-control" min="0" step="1000" value="<?= $product['price'] ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="stock" class="form-label">Stok</label>
                    <input type="number" name="stock" id="stock" class="form-control" min="0" value="<?= $product['stock'] ?>" required>
                </div>
            </div>

            <!-- Gambar Utama -->
            <div class="mb-4">
                <h5><i class="fas fa-image me-2"></i> Gambar Produk</h5>
                <div class="d-flex flex-wrap">
                    <?php while ($img = $images->fetch_assoc()): ?>
                        <div class="img-preview">
                            <img src="../../<?= htmlspecialchars($img['image_url']) ?>" alt="Gambar Produk">
                            <div class="overlay">
                                <div>
                                    <label class="d-block">
                                        <input type="radio" name="main_image" value="<?= $img['id'] ?>" <?= $img['is_main'] ? 'checked' : '' ?>>
                                        <small>Utama</small>
                                    </label>
                                    <a href="delete_image.php?id=<?= $img['id'] ?>&product=<?= $id ?>" onclick="return confirm('Hapus gambar ini?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Tambah Gambar Baru -->
            <div class="mb-4">
                <label for="images" class="form-label">Tambah Gambar Baru</label>
                <input type="file" name="images[]" id="images" class="form-control" multiple accept="image/*">
                <small class="form-text text-muted">Anda bisa upload lebih dari satu gambar.</small>
            </div>

            <!-- Submit -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> Simpan Perubahan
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