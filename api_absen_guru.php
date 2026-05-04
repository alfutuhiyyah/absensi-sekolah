<?php
session_start();
include 'koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'guru') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$start_time = microtime(true);

$guru_id = $_SESSION['user_id'] ?? 0; // Assuming user_id is stored in session, need to verify
// Check login.php, it stores: $_SESSION['login'] = true; $_SESSION['role'] = ...; $_SESSION['username'] = ...;
// It does NOT store user ID. I need to fetch it or modify login.php. 
// For now, I will fetch ID from username.
$username = $_SESSION['username'];
$q_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
$u = mysqli_fetch_assoc($q_user);
$guru_id = $u['id'];

$q_setting = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
$setting = mysqli_fetch_assoc($q_setting);

$lat_sekolah = $setting['latitude_sekolah'];
$long_sekolah = $setting['longitude_sekolah'];
$radius_sekolah = $setting['radius_absen'] ?? 100;

if (empty($lat_sekolah) || empty($long_sekolah)) {
    echo json_encode(['status' => 'error', 'message' => 'Lokasi sekolah belum diatur oleh Admin.']);
    exit;
}

$lat_user = $_POST['latitude'];
$long_user = $_POST['longitude'];
$tipe = $_POST['tipe']; // 'masuk' or 'pulang'
$keterangan = isset($_POST['keterangan']) ? mysqli_real_escape_string($conn, $_POST['keterangan']) : '';

// Haversine Formula
function getDistance($lat1, $lon1, $lat2, $lon2)
{
    if (($lat1 == $lat2) && ($lon1 == $lon2)) {
        return 0;
    } else {
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        $unit = "K"; // Kilometers
        return ($miles * 1.609344) * 1000; // Convert to meters
    }
}

$distance = getDistance($lat_sekolah, $long_sekolah, $lat_user, $long_user);

if ($distance > $radius_sekolah) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Anda berada di luar jangkauan absensi! Jarak: ' . round($distance) . ' meter.'
    ]);
    exit;
}

$tgl_hari_ini = date('Y-m-d');
$jam_sekarang = date('H:i:s');
$timestamp = date('Y-m-d H:i:s');

// Check existing
$q_check = mysqli_query($conn, "SELECT * FROM absensi_guru WHERE guru_id = '$guru_id' AND tanggal = '$tgl_hari_ini'");
$existing = mysqli_fetch_assoc($q_check);

if ($tipe == 'masuk') {
    if ($existing) {
        echo json_encode(['status' => 'warning', 'message' => 'Anda sudah absen masuk hari ini.']);
    } else {
        $status_hadir = ($jam_sekarang > $setting['jam_masuk']) ? 'Telat' : 'Hadir';
        $sql = "INSERT INTO absensi_guru (guru_id, tanggal, waktu_hadir, lat_hadir, long_hadir, status_hadir, status_izin) 
                VALUES ('$guru_id', '$tgl_hari_ini', '$timestamp', '$lat_user', '$long_user', '$status_hadir', 'Hadir')";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Absen Masuk Berhasil!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
        }
    }
} elseif ($tipe == 'pulang') {
    if (!$existing) {
        echo json_encode(['status' => 'error', 'message' => 'Anda belum absen masuk!']);
    } else {
        if ($existing['waktu_pulang'] != NULL) {
            echo json_encode(['status' => 'warning', 'message' => 'Anda sudah absen pulang hari ini.']);
        } else {
            if ($jam_sekarang < $setting['jam_pulang_min']) {
                echo json_encode(['status' => 'error', 'message' => 'Belum waktunya pulang!']);
            } else {
                $sql = "UPDATE absensi_guru SET waktu_pulang = '$timestamp', lat_pulang = '$lat_user', long_pulang = '$long_user' 
                        WHERE id = '" . $existing['id'] . "'";
                if (mysqli_query($conn, $sql)) {
                    echo json_encode(['status' => 'success', 'message' => 'Absen Pulang Berhasil!']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)]);
                }
            }
        }
    }
}
?>