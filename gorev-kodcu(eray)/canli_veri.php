<?php
require __DIR__ . "/veri_ve_hesaplama.php";
session_write_close();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

// Değişiklik olup olmadığını anlamak için özet anahtar
$versiyon = md5(json_encode($islenen_satislar));

echo json_encode([
    "versiyon" => $versiyon,
    "rapor" => array_values($rapor),
    "genel_toplam_ziyaretci" => $genel_toplam_ziyaretci,
    "genel_toplam_ciro" => $genel_toplam_ciro,
    "islenen_satislar" => $islenen_satislar
], JSON_UNESCAPED_UNICODE);
?>