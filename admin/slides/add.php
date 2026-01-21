<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../auth.php';
include_once __DIR__ . '/../partials/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $caption = trim($_POST['caption']);

    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Silakan pilih gambar terlebih dahulu.';
    } else {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $error = 'Format gambar tidak didukung. Gunakan JPG, PNG, atau WEBP.';
        } else {
            $filename = time() . '.' . $ext;

            // PATH SESUAI STRUKTUR ASSET
            $relativePath = 'assets/images/products/slides/' . $filename;
            $uploadDir = __DIR__ . '/../../assets/images/products/slides/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            move_uploaded_file(
                $_FILES['image']['tmp_name'],
                $uploadDir . $filename
            );

            $stmt = $conn->prepare(
                "INSERT INTO slideshow (image_url, caption) VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $relativePath, $caption);
            $stmt->execute();

            header("Location: index.php?success=1");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Slide - KanaStore</title>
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

        .preview-container {
            margin-top: 15px;
        }

        .preview-img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 1px solid #ddd;
            display: none;
        }

        .form-label {
            font-weight: 600;
        }
    </style>
</head>
<body>

<?php include_once __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mt-4">

    <h2><i class="fas fa-plus-circle me-2"></i> Tambah Slide Baru</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" enctype="multipart/form-data">
            
            <!-- Upload Gambar -->
            <div class="mb-3">
                <label for="image" class="form-label">Upload Gambar Slide</label>
                <input type="file" name="image" id="image" class="form-control" accept="image/*" required>
                <small class="form-text text-muted">Format: JPG, PNG, WEBP. Disarankan ukuran 1920x600 px.</small>
            </div>

            <!-- Preview Gambar -->
            <div class="preview-container">
                <img id="preview" class="preview-img" alt="Preview Gambar">
            </div>

            <!-- Caption -->
            <div class="mb-4">
                <label for="caption" class="form-label">Caption (Opsional)</label>
                <input type="text" name="caption" id="caption" class="form-control" placeholder="Contoh: Diskon Spesial Akhir Tahun!" value="<?= htmlspecialchars($_POST['caption'] ?? '') ?>">
                <small class="form-text text-muted">Caption akan ditampilkan di atas atau bawah slide.</small>
            </div>

            <!-- Submit & Kembali -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload me-1"></i> Upload Slide
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>

        </form>
    </div>

</div>

<script>
// Preview gambar sebelum upload
document.getElementById('image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('preview');

    if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
            preview.src = event.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});
</script>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>