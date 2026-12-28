<?php
date_default_timezone_set("Europe/Istanbul");

$bilet_turleri = [
    "tam" => ["ad" => "Tam Bilet", "fiyat" => 100],
    "ogrenci" => ["ad" => "Öğrenci Bileti", "fiyat" => 40],
    "ogretmen" => ["ad" => "Öğretmen Bileti", "fiyat" => 50],
    "ucretsiz" => ["ad" => "65 Yaş Üstü / 6 Yaş Altı", "fiyat" => 0]
];

$json_dosyasi = __DIR__ . "/satislar.json";

// JSON dosyasını paylaşımlı kilitle güvenli oku
function json_oku($dosya) {
    if (!file_exists($dosya)) {
        @file_put_contents($dosya, "[]", LOCK_EX);
        return [];
    }

    $fp = @fopen($dosya, "r");
    if (!$fp) {
        return [];
    }

    flock($fp, LOCK_SH);
    $icerik = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $veri = json_decode($icerik, true);
    return is_array($veri) ? $veri : [];
}

// JSON dosyasını özel kilit altında oku-değiştir-kaydet
function json_guncelle($dosya, $islem_fonksiyonu) {
    $fp = @fopen($dosya, "c+");
    if (!$fp) {
        return false;
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return false;
    }

    $icerik = stream_get_contents($fp);
    $mevcut = json_decode($icerik, true);
    if (!is_array($mevcut)) {
        $mevcut = [];
    }

    $yeni = $islem_fonksiyonu($mevcut);

    // Değişiklik yoksa dosyaya yeniden yazmadan çık
    if ($yeni === null) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return true;
    }

    $json = json_encode(array_values($yeni), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    ftruncate($fp, 0);
    rewind($fp);
    $yazilan = fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return $yazilan !== false && $yazilan === strlen($json);
}

$bildirim_mesaji = null;
$bildirim_tipi = "basari";

// canli_veri.php çağrılarında session başlatma ve POST işleme yapma
if (empty($canli_istek)) {
    session_start();

    function bildirim_ayarla($mesaj, $tip = "basari") {
        $_SESSION["bildirim_mesaji"] = $mesaj;
        $_SESSION["bildirim_tipi"] = $tip;
    }

    // Günü sıfırla
    if (isset($_POST["sifirla"])) {
        $basarili = json_guncelle($json_dosyasi, function () {
            return [];
        });

        if ($basarili) {
            bildirim_ayarla("Gişe kayıtları sıfırlandı.");
        } else {
            bildirim_ayarla("Kayıtlar sıfırlanamadı. Dosya yazma iznini kontrol edin.", "hata");
        }

        header("Location: index.php");
        exit;
    }

    // Tek bilet sil (iptal)
    if (isset($_POST["bilet_sil"])) {
        $silinecek_id = $_POST["silinecek_id"] ?? "";

        if ($silinecek_id !== "") {
            $bulundu = false;
            $basarili = json_guncelle($json_dosyasi, function ($satislar) use ($silinecek_id, &$bulundu) {
                $yeni = array_filter($satislar, function ($satis) use ($silinecek_id) {
                    return ($satis["id"] ?? "") !== $silinecek_id;
                });

                if (count($yeni) < count($satislar)) {
                    $bulundu = true;
                    return $yeni;
                }

                return null;
            });

            if (!$basarili) {
                bildirim_ayarla("Bilet iptal edilemedi. Dosya yazma iznini kontrol edin.", "hata");
            } elseif ($bulundu) {
                bildirim_ayarla("Seçilen bilet kaydı iptal edildi.");
            } else {
                bildirim_ayarla("İptal edilmek istenen bilet zaten silinmiş veya bulunamadı.", "hata");
            }
        }

        header("Location: index.php");
        exit;
    }

    // Yeni bilet kes
    if (isset($_POST["bilet_kes"])) {
        $secilen_tur = $_POST["bilet_turu"] ?? "";
        $girilen_adet = (int) ($_POST["kisi_sayisi"] ?? 0);

        if (!isset($bilet_turleri[$secilen_tur]) || $girilen_adet < 1 || $girilen_adet > 200) {
            bildirim_ayarla("Geçerli bir bilet türü ve 1 ile 200 arasında kişi sayısı giriniz.", "hata");
        } else {
            $yeni_satis = [
                "id" => "bilet_" . bin2hex(random_bytes(4)),
                "saat" => date("H:i"),
                "tur" => $secilen_tur,
                "kisi_sayisi" => $girilen_adet
            ];

            $basarili = json_guncelle($json_dosyasi, function ($satislar) use ($yeni_satis) {
                $satislar[] = $yeni_satis;
                return $satislar;
            });

            if ($basarili) {
                bildirim_ayarla($girilen_adet . " kişilik " . $bilet_turleri[$secilen_tur]["ad"] . " satışı başarıyla kesildi!");
            } else {
                bildirim_ayarla("Bilet kaydedilemedi. Dosya yazma iznini kontrol edin.", "hata");
            }
        }

        header("Location: index.php");
        exit;
    }

    // Tek seferlik bildirim mesajını al ve temizle
    if (isset($_SESSION["bildirim_mesaji"])) {
        $bildirim_mesaji = $_SESSION["bildirim_mesaji"];
        $bildirim_tipi = $_SESSION["bildirim_tipi"] ?? "basari";
        unset($_SESSION["bildirim_mesaji"], $_SESSION["bildirim_tipi"]);
    }
}

$gunluk_satislar = json_oku($json_dosyasi);

$rapor = [];
foreach ($bilet_turleri as $anahtar => $bilgi) {
    $rapor[$anahtar] = ["ad" => $bilgi["ad"], "ziyaretci" => 0, "ciro" => 0];
}

$genel_toplam_ziyaretci = 0;
$genel_toplam_ciro = 0;
$islenen_satislar = [];

foreach ($gunluk_satislar as $satis) {
    if (!is_array($satis)) {
        continue;
    }

    $tur_kodu = $satis["tur"] ?? "";
    $adet = (int) ($satis["kisi_sayisi"] ?? 0);

    if (!isset($bilet_turleri[$tur_kodu]) || $adet <= 0) {
        continue;
    }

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
        "id" => $satis["id"] ?? "",
        "saat" => $satis["saat"] ?? "--:--",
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
$veri_versiyonu = md5(json_encode($islenen_satislar, JSON_UNESCAPED_UNICODE));