<?php
session_start();
include 'koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['login'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {

    if ($_GET['action'] == 'get_jenis_pelanggaran' && isset($_GET['kategori_id'])) {
        $kategori_id = (int) $_GET['kategori_id'];

        $stmt = mysqli_prepare($conn, "SELECT id, nama_pelanggaran, sanksi FROM jenis_pelanggaran WHERE kategori_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $kategori_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }

        echo json_encode(['status' => 'success', 'data' => $data]);
        exit;
    }

    if ($_GET['action'] == 'get_sanksi' && isset($_GET['jenis_id'])) {
        $jenis_id = (int) $_GET['jenis_id'];

        $stmt = mysqli_prepare($conn, "SELECT sanksi FROM jenis_pelanggaran WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $jenis_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            echo json_encode(['status' => 'success', 'sanksi' => $row['sanksi']]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Sanksi tidak ditemukan']);
        }
        exit;
    }
}
echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
?>