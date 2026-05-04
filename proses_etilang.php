<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'submit_pelanggaran') {
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $jenis_pelanggaran_id = (int) $_POST['jenis_pelanggaran_id'];
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');

    // Check if user has id in session, else fallback to extracting from db using username
    if (isset($_SESSION['id'])) {
        $pelapor_id = $_SESSION['id'];
    } else {
        $username = $_SESSION['username'];
        $q = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
        if ($u = mysqli_fetch_assoc($q)) {
            $pelapor_id = $u['id'];
        } else {
            die(json_encode(['status' => 'error', 'message' => 'User ID not found!']));
        }
    }

    // 1. VALIDASI WAJIB BUKTI MEDIA
    if (!isset($_FILES['bukti_media']) || $_FILES['bukti_media']['error'] !== UPLOAD_ERR_OK) {
        die(json_encode(['status' => 'error', 'message' => 'Bukti Foto atau Video WAJIB dilampirkan!']));
    }

    $fileTmpPath = $_FILES['bukti_media']['tmp_name'];
    $fileName = $_FILES['bukti_media']['name'];
    $fileSize = $_FILES['bukti_media']['size'];
    $fileType = mime_content_type($fileTmpPath);

    // 2. VALIDASI TIPE MEDIA (Hanya terima gambar dan video MP4)
    $allowedImageTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    $allowedVideoTypes = ['video/mp4', 'video/webm', 'video/ogg'];

    if (in_array($fileType, $allowedImageTypes)) {
        $jenis_media = 'foto';
    } elseif (in_array($fileType, $allowedVideoTypes)) {
        $jenis_media = 'video';
    } else {
        die(json_encode(['status' => 'error', 'message' => 'Format file tidak diizinkan. Hanya JPG, PNG, WEBP atau MP4.']));
    }

    // Limit size to 20MB
    if ($fileSize > 20 * 1024 * 1024) {
        die(json_encode(['status' => 'error', 'message' => 'Maksimal ukuran file adalah 20MB.']));
    }

    // 3. UPLOAD FILE
    $uploadDir = 'uploads/e_tilang/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $newFileName = time() . '_' . $nis . '_' . uniqid() . '.' . $fileExtension;
    $uploadPath = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmpPath, $uploadPath)) {
        // 4. SIMPAN KE DATABASE
        $stmt = mysqli_prepare($conn, "INSERT INTO pelanggaran_siswa (nis, jenis_pelanggaran_id, dilaporkan_oleh, bukti_media, tipe_media, catatan_pelapor, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, "siisss", $nis, $jenis_pelanggaran_id, $pelapor_id, $newFileName, $jenis_media, $catatan);

        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['status' => 'success', 'message' => 'Pelanggaran berhasil dilaporkan dan menunggu verifikasi BK/Wali Kelas.']);
        } else {
            unlink($uploadPath);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan ke database: ' . mysqli_error($conn)]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengupload file.']);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
?>