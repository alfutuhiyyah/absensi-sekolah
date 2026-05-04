<?php
include 'koneksi.php';
if (isset($_POST['id']) && isset($_POST['descriptor'])) {
    $id = $_POST['id'];
    $descriptor = mysqli_real_escape_string($conn, $_POST['descriptor']);

    $update = mysqli_query($conn, "UPDATE siswa SET face_descriptor = '$descriptor' WHERE id = '$id'");
    if ($update)
        echo "success";
    else
        echo "error";
}
?>