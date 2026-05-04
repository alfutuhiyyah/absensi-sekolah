<?php
$token = "ISI_DENGAN_API_TELEGRAM";
$url_webhook = "DOMAIN_ANDA/bot_proses.php";

$url = "https://api.telegram.org/bot$token/setWebhook?url=$url_webhook";

$response = file_get_contents($url);
echo "Hasil Pendaftaran Webhook: " . $response;
