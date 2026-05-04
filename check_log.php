<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'koneksi.php';

echo "<!DOCTYPE html>
<html lang='id'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
</head>
<body style='margin:0; overflow:hidden; font-family:sans-serif; display:flex; justify-content:center; align-items:center; height:100vh;''>
<div>";

echo "<h2>Testing Koneksi Database</h2>";
if ($conn) {
    echo "<b>✓ Koneksi database BERHASIL</b><br>";

    $query = mysqli_query($conn, "SELECT nis, nama FROM siswa LIMIT 5");
    if ($query) {
        echo "<b>✓ Query berhasil</b><br>";
        echo "<h3>Data siswa (5 pertama):</h3>";
        echo "<table border='1' cellpadding='8' cellspacing='0'>
                <tr><th>NIS</th><th>Nama</th></tr>";
        while ($row = mysqli_fetch_assoc($query)) {
            echo "<tr><td>{$row['nis']}</td><td>{$row['nama']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<b>✗ Query gagal: " . mysqli_error($conn) . "</b>";
    }
} else {
    echo "<b>✗ Koneksi database GAGAL</b>";
}

echo "<h2>Testing proses_absen.php</h2>";
$testData = http_build_query(['nis' => '123']);
$options = [
    'http' => [
        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
        'method' => 'POST',
        'content' => $testData,
    ],
];
$context = stream_context_create($options);
$result = @file_get_contents('http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/proses_absen.php', false, $context);

if ($result === FALSE) {
    echo "<b>✗ Tidak bisa mengakses proses_absen.php</b><br>";
    echo "Error: " . (error_get_last() ? error_get_last()['message'] : 'Unknown Error');
} else {
    echo "<b>✓ proses_absen.php bisa diakses</b><br>";
    echo "<pre>" . htmlspecialchars($result) . "</pre>";
}

echo "</div>
</body>
</html>";
?>