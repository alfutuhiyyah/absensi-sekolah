<?php
function getOrUpdateToken($conn)
{
    date_default_timezone_set('Asia/Jakarta');

    $query = mysqli_query($conn, "SELECT * FROM kiosk_tokens WHERE id = 1");
    $data = mysqli_fetch_assoc($query);

    $now = date('Y-m-d H:i:s');

    if (!$data || $now > $data['expires_at']) {

        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $newToken = substr(str_shuffle($chars), 0, 6);

        $newExpired = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        if (!$data) {
            $sql = "INSERT INTO kiosk_tokens (id, token, updated_at, expires_at) VALUES (1, '$newToken', '$now', '$newExpired')";
        } else {
            $sql = "UPDATE kiosk_tokens SET 
                   token = '$newToken', 
                   updated_at = '$now', 
                   expires_at = '$newExpired' 
                   WHERE id = 1";
        }

        mysqli_query($conn, $sql);

        return [
            'token' => $newToken,
            'expires_at' => $newExpired,
            'status' => 'new'
        ];

    } else {
        return [
            'token' => $data['token'],
            'expires_at' => $data['expires_at'],
            'status' => 'active'
        ];
    }
}
?>