<?php
$canli_istek = true;
require __DIR__ . "/veri_ve_hesaplama.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

echo json_encode([
    "versiyon" => $veri_versiyonu,
    "rapor" => array_values($rapor),
    "genel_toplam_ziyaretci" => $genel_toplam_ziyaretci,
    "genel_toplam_ciro" => $genel_toplam_ciro,
    "islenen_satislar" => $islenen_satislar
], JSON_UNESCAPED_UNICODE);