<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("location: login.php");
    exit;
}

function compressAndResize($source, $destination, $quality)
{
    $info = getimagesize($source);

    if ($info['mime'] == 'image/jpeg')
        $image = imagecreatefromjpeg($source);
    elseif ($info['mime'] == 'image/gif')
        $image = imagecreatefromgif($source);
    elseif ($info['mime'] == 'image/png')
        $image = imagecreatefrompng($source);
    else
        return false;

    list($width, $height) = $info;
    $max_dim = 500;
    if ($width > $max_dim || $height > $max_dim) {
        $ratio = $width / $height;
        if ($ratio > 1) {
            $new_width = $max_dim;
            $new_height = $max_dim / $ratio;
        } else {
            $new_width = $max_dim * $ratio;
            $new_height = $max_dim;
        }
        $target = imagecreatetruecolor($new_width, $new_height);

        imagealphablending($target, false);
        imagesavealpha($target, true);

        imagecopyresampled($target, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        $image = $target;
    }

    return imagejpeg($image, $destination, $quality);
}

if (isset($_POST['tambah'])) {
    $nis = mysqli_real_escape_string($conn, $_POST['nis']);
    $rfid = mysqli_real_escape_string($conn, $_POST['rfid_uid']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $hp = mysqli_real_escape_string($conn, $_POST['hp']);
    $tg_id = isset($_POST['telegram_id']) ? mysqli_real_escape_string($conn, $_POST['telegram_id']) : '';
    $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';

    $foto_name = "default.jpg";
    if (!empty($_FILES['foto']['name'])) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_name = "siswa_" . $nis . "_" . time() . ".jpg";
        $target_path = "img/siswa/" . $foto_name;

        $upload = compressAndResize($_FILES['foto']['tmp_name'], $target_path, 75);

        if (!$upload) {
            header("location: data_siswa.php?status=error_img");
            exit;
        }
    }

    $sql = "INSERT INTO siswa (nis, rfid_uid, nama, kelas, no_hp_ortu, telegram_chat_id, email, foto) 
            VALUES ('$nis', '$rfid', '$nama', '$kelas', '$hp', '$tg_id', '$email', '$foto_name')";

    if (mysqli_query($conn, $sql)) {
        header("location: data_siswa.php?status=success");
        exit;
    } else {
        header("location: data_siswa.php?status=error_db");
        exit;
    }
}