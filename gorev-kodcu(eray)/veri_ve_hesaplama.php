<?php
session_start();

$bilet_turleri = [
    "tam" => [
        "ad" => "Tam Bilet",
        "fiyat" => 100
    ],
    "ogrenci" => [
        "ad" => "Öğrenci Bileti",
        "fiyat" => 40
    ],
    "ogretmen" => [
        "ad" => "Öğretmen Bileti",
        "fiyat" => 50
    ],
    "ucretsiz" => [
        "ad" => "65 Yaş Üstü / 6 Yaş Altı",
        "fiyat" => 0
    ]
];

if (!isset($_SESSION["gunluk_satislar"])) {
    $_SESSION["gunluk_satislar"] = [];
}

if (isset($_POST["sifirla"])) {
    $_SESSION["gunluk_satislar"] = [];
    $_SESSION["bildirim_mesaji"] = "Gişe kayıtları sıfırlandı.";
    header("Location: index.php");
    exit;
}

if (isset($_POST["bilet_kes"])) {
    $secilen_tur = $_POST["bilet_turu"];
    $girilen_adet = (int) $_POST["kisi_sayisi"];

    if (isset($bilet_turleri[$secilen_tur]) && $girilen_adet > 0) {
        date_default_timezone_set("Europe/Istanbul");
        $su_an = date("H:i");

        $_SESSION["gunluk_satislar"][] = [
            "saat" => $su_an,
            "tur" => $secilen_tur,
            "kisi_sayisi" => $girilen_adet
        ];

        $_SESSION["bildirim_mesaji"] = $girilen_adet . " kişilik " . $bilet_turleri[$secilen_tur]["ad"] . " satışı başarıyla kesildi!";
    }

    header("Location: index.php");
    exit;
}

if (isset($_SESSION["bildirim_mesaji"])) {
    $bildirim_mesaji = $_SESSION["bildirim_mesaji"];
    unset($_SESSION["bildirim_mesaji"]);
}

$gunluk_satislar = $_SESSION["gunluk_satislar"];

$rapor = [];
foreach ($bilet_turleri as $anahtar => $bilgi) {
    $rapor[$anahtar] = [
        "ad" => $bilgi["ad"],
        "ziyaretci" => 0,
        "ciro" => 0
    ];
}

$genel_toplam_ziyaretci = 0;
$genel_toplam_ciro = 0;
$islenen_satislar = [];

foreach ($gunluk_satislar as $satis) {
    $tur_kodu = $satis["tur"];
    $adet = $satis["kisi_sayisi"];
    $birim_fiyat = $bilet_turleri[$tur_kodu]["fiyat"];

    $ham_tutar = $birim_fiyat * $adet;
    $indirim_tutari = 0;
    $grup_indirimi_var_mi = false;

    if ($adet > 10 && $birim_fiyat > 0) {
        $grup_indirimi_var_mi = true;
        $indirim_tutari = $ham_tutar * 0.20;
    }

    $odenecek_tutar = $ham_tutar - $indirim_tutari;

    $rapor[$tur_kodu]["ziyaretci"] += $adet;
    $rapor[$tur_kodu]["ciro"] += $odenecek_tutar;

    $genel_toplam_ziyaretci += $adet;
    $genel_toplam_ciro += $odenecek_tutar;

    $islenen_satislar[] = [
        "saat" => $satis["saat"],
        "tur_adi" => $bilet_turleri[$tur_kodu]["ad"],
        "adet" => $adet,
        "birim_fiyat" => $birim_fiyat,
        "ham_tutar" => $ham_tutar,
        "indirim" => $indirim_tutari,
        "odenecek" => $odenecek_tutar,
        "grup_mu" => $grup_indirimi_var_mi
    ];
}

$islenen_satislar = array_reverse($islenen_satislar);
?>