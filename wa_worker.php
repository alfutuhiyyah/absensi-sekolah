<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'libs/PHPMailer/src/Exception.php';
require 'libs/PHPMailer/src/PHPMailer.php';
require 'libs/PHPMailer/src/SMTP.php';
include 'koneksi.php';

$q_set = mysqli_query($conn, "SELECT * FROM pengaturan WHERE id=1");
$p = mysqli_fetch_assoc($q_set);

$query = mysqli_query($conn, "SELECT q.*, s.email, s.nama, s.telegram_chat_id 
                             FROM wa_queue q 
                             JOIN siswa s ON q.nis = s.nis 
                             WHERE q.status = 'pending' 
                             ORDER BY q.id ASC LIMIT 5");

while ($row = mysqli_fetch_assoc($query)) {
    $id = $row['id'];
    $pesan_fix = $row['message'];
    $no_hp = $row['target'];
    $chat_id = $row['telegram_chat_id'];
    $target_email = $row['email'];

    mysqli_query($conn, "UPDATE wa_queue SET status = 'sent' WHERE id = $id");

    if (!empty($no_hp) && !empty($p['wa_token'])) {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $p['wa_api_url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => array('target' => $no_hp, 'message' => $pesan_fix),
            CURLOPT_HTTPHEADER => array("Authorization: " . $p['wa_token']),
        ));
        curl_exec($curl);
        curl_close($curl);
    }

    if (!empty($chat_id) && !empty($p['tg_bot_token'])) {
        $url_tg = "https://api.telegram.org/bot" . $p['tg_bot_token'] . "/sendMessage?chat_id=" . $chat_id . "&text=" . urlencode($pesan_fix);
        @file_get_contents($url_tg);
    }

    if (!empty($target_email) && !empty($p['smtp_user'])) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $p['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $p['smtp_user'];
            $mail->Password = $p['smtp_pass'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $p['smtp_port'];

            $mail->setFrom($p['smtp_user'], $p['nama_sekolah']);
            $mail->addAddress($target_email);
            $mail->isHTML(true);
            $mail->Subject = "Laporan Presensi: " . $row['nama'];
            $mail->Body = "<div style='font-family:sans-serif; padding:20px; border:1px solid #eee;'>
                                <h3>Notifikasi Kehadiran</h3>
                                <p>$pesan_fix</p>
                                <hr><small>Sistem Absensi Otomatis</small>
                              </div>";
            $mail->send();
        } catch (Exception $e) {
        }
    }

    sleep(2);
}
?>