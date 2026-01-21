<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT username, phone, email, photo FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = $_POST['username'];
    $phone    = $_POST['phone'];
    $email    = $_POST['email'];

    $photoPath = $user['photo'];

    // 🔥 SIMPAN HASIL CROP (BASE64)
    if (!empty($_POST['cropped_image'])) {
        $data = $_POST['cropped_image'];
        $data = str_replace('data:image/jpeg;base64,', '', $data);
        $data = base64_decode($data);

        $filename = time() . '.jpg';
        $photoPath = 'assets/images/profile/' . $filename;

        file_put_contents($photoPath, $data);
    }

    $stmt = $conn->prepare("
        UPDATE users
        SET username=?, phone=?, email=?, photo=?
        WHERE id=?
    ");
    $stmt->bind_param(
        "ssssi",
        $username,
        $phone,
        $email,
        $photoPath,
        $_SESSION['user_id']
    );
    $stmt->execute();

    // ✅ UPDATE SESSION AGAR NAVBAR JUGA BERUBAH
    $_SESSION['username'] = $username;

    header("Location: profile.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Profil</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css  " rel="stylesheet">
    <link href="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.css  " rel="stylesheet">

    <style>
        #preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #EE4D2D;
        }
    </style>
</head>
<body>

<div class="container mt-5">
<h3>Edit Profil</h3>

<form method="POST" class="card p-4">

    <!-- FOTO PREVIEW + CROP -->
    <label>Foto Profil</label>
    <div class="text-center mb-3">
        <img id="preview"
             src="<?= $user['photo'] ?: 'assets/images/profile/default.png' ?>">
    </div>

    <input type="file" id="photoInput" class="form-control mb-3" accept="image/*">
    <input type="hidden" name="cropped_image" id="croppedImage">

    <label>Username</label>
    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" class="form-control mb-3">

    <label>No Telepon</label>
    <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" class="form-control mb-3">

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" class="form-control mb-3">

    <button class="btn btn-success">Simpan</button>
</form>
</div>

<script src="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.js  "></script>

<script>
let cropper;
const input = document.getElementById('photoInput');
const preview = document.getElementById('preview');
const croppedInput = document.getElementById('croppedImage');

input.addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function () {
        preview.src = reader.result;

        if (cropper) cropper.destroy();

        cropper = new Cropper(preview, {
            aspectRatio: 1,
            viewMode: 1,
            dragMode: 'move',
            movable: true,
            zoomable: true,
            background: false,
            guides: false,
            cropBoxMovable: false,
            cropBoxResizable: false
        });
    };
    reader.readAsDataURL(file);
});

document.querySelector('form').addEventListener('submit', function () {
    if (cropper) {
        const canvas = cropper.getCroppedCanvas({
            width: 400,
            height: 400
        });
        croppedInput.value = canvas.toDataURL('image/jpeg', 0.9);
    }
});
</script>

</body>
</html>