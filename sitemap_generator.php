<?php
include 'koneksi.php';

$base_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$pages = [
    'index.php',
    'login.php',
    'dashboard.php',
    'scan_wajah.php'
];

$xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>');

foreach ($pages as $page) {
    if (file_exists($page)) {
        $url = $xml->addChild('url');
        $url->addChild('loc', $base_url . '/' . $page);
        $url->addChild('lastmod', date('Y-m-d', filemtime($page)));
        $url->addChild('changefreq', 'monthly');
        $url->addChild('priority', '0.8');
    }
}

$dom = new DOMDocument("1.0");
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;
$dom->loadXML($xml->asXML());

$file = 'sitemap.xml';
if ($dom->save($file)) {
    echo "Sitemap generated successfully! <a href='$file'>View Sitemap</a>";
} else {
    echo "Error generating sitemap.";
}
?>