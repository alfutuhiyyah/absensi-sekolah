<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$siswa_id = isset($_GET['siswa_id']) ? (int) $_GET['siswa_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int) $_GET['mapel_id'] : 0;

if ($siswa_id === 0 || $mapel_id === 0) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT id, judul_tugas, nilai, semester, tahun_ajaran, 
        DATE_FORMAT(tgl_input, '%d %b %Y %H:%i') as created_at 
        FROM nilai_tugas 
        WHERE siswa_id = '$siswa_id' AND mapel_id = '$mapel_id' 
        ORDER BY tgl_input DESC";

$query = mysqli_query($conn, $sql);
$data = [];

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $data[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($data);
?>