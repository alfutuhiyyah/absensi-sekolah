<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'verifikasi_pelanggaran') {
    $pelanggaran_id = (int) $_POST['pelanggaran_id'];
    $status = $_POST['status']; // 'verified' or 'rejected'
    $catatan_verifikator = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');

    if (!in_array($status, ['verified', 'rejected'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid status']);
        exit;
    }

    if (isset($_SESSION['id'])) {
        $verifikator_id = $_SESSION['id'];
    } else {
        $username = $_SESSION['username'];
        $q = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
        if ($u = mysqli_fetch_assoc($q)) {
            $verifikator_id = $u['id'];
        } else {
            die(json_encode(['status' => 'error', 'message' => 'User ID not found!']));
        }
    }

    $waktu_verifikasi = date('Y-m-d H:i:s');

    $stmt = mysqli_prepare($conn, "UPDATE pelanggaran_siswa SET status = ?, catatan_verifikator = ?, diverifikasi_oleh = ?, waktu_verifikasi = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssisi", $status, $catatan_verifikator, $verifikator_id, $waktu_verifikasi, $pelanggaran_id);

    if (mysqli_stmt_execute($stmt)) {
        if ($status == 'verified') {
            // Get student info, violation details, and parent phone
            $q_detail = mysqli_query($conn, "
                SELECT s.nama, s.no_hp_ortu, j.nama_pelanggaran, j.sanksi, p.waktu_pelanggaran
                FROM pelanggaran_siswa p
                JOIN siswa s ON p.nis = s.nis
                JOIN jenis_pelanggaran j ON p.jenis_pelanggaran_id = j.id
                WHERE p.id = $pelanggaran_id
            ");
            
            if ($detail = mysqli_fetch_assoc($q_detail)) {
                $hp = $detail['no_hp_ortu'];
                
                if (!empty($hp)) {
                    // Check if process_kirim_wa function exists, if not, create simplified version or include
                    // Since it's in proses_absen.php, it's better to redefine a lightweight sender here or fetch settings
                    $q_setting = mysqli_query($conn, "SELECT wa_mode, wa_api_url, wa_token FROM pengaturan WHERE id=1");
                    $p = mysqli_fetch_assoc($q_setting);
                    
                    $tgl_indo = date('d-m-Y H:i', strtotime($detail['waktu_pelanggaran']));
                    
                    $pesan = "Assalamualaikum warahmatullahi wabarakatuh.\n\n"
                           . "Bapak/Ibu Wali Murid dari *{$detail['nama']}*,\n\n"
                           . "Kami memberitahukan bahwa ananda telah tercatat melakukan pelanggaran kedisiplinan (e-TILANG) pada tanggal $tgl_indo.\n\n"
                           . "*Detail Pelanggaran:*\n"
                           . "- Pelanggaran: {$detail['nama_pelanggaran']}\n"
                           . "- Sanksi Diberikan: {$detail['sanksi']}\n\n"
                           . "Kami mohon kerja sama Bapak/Ibu untuk membimbing ananda di rumah.\n\n"
                           . "Terima kasih atas perhatiannya.\n(Pesan otomatis dari Sistem Kedisiplinan Sekolah)";
                           
                    $pesan_db = mysqli_real_escape_string($conn, $pesan);
                    
                    // Fetch nis for queue
                    $q_nis = mysqli_query($conn, "SELECT nis FROM pelanggaran_siswa WHERE id = $pelanggaran_id");
                    $n = mysqli_fetch_assoc($q_nis);
                    $nis = $n['nis'];
                    
                    if ($p['wa_mode'] == 1) {
                        mysqli_query($conn, "INSERT INTO wa_queue (nis, target, message) VALUES ('$nis', '$hp', '$pesan_db')");
                    } else {
                        // Direct send if using fonnte/etc (Optional, but using curl to avoid breaking API response time)
                        $curl = curl_init();
                        curl_setopt_array($curl, array(
                            CURLOPT_URL => $p['wa_api_url'],
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_CUSTOMREQUEST => 'POST',
                            CURLOPT_POSTFIELDS => array(
                                'target' => $hp,
                                'message' => $pesan
                            ),
                            CURLOPT_HTTPHEADER => array(
                                "Authorization: " . $p['wa_token']
                            ),
                        ));
                        curl_exec($curl);
                        curl_close($curl);
                    }
                }
            }
        }
        echo json_encode(['status' => 'success', 'message' => 'Pelanggaran berhasil di-' . ($status == 'verified' ? 'verifikasi dan Notifikasi WA telah dikirim ke Wali Murid' : 'tolak') . '.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengupdate database: ' . mysqli_error($conn)]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
?>