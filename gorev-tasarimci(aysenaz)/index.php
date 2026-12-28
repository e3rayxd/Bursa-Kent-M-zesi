<?php
require "../gorev-kodcu(eray)/veri_ve_hesaplama.php";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Bursa Kent Müzesi - Canlı Gişe ve Rapor Sistemi</title>
    <link rel="stylesheet" href="../gorev-tasarimci(ali)/style.css">
</head>
<body>

<div class="konteyner">
<header class="ust-bilgi">
        <div>
            <h1>Bursa Kent Müzesi</h1>
            <p>Canlı Gişe Bilet Satış ve Gün Sonu Rapor Sistemi</p>
        </div>
        <div class="ust-sag">
            <span class="yetkili-rozet">Müze Müdür Yrd. Elif Hanım</span>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Tüm günlük bilet kayıtları ve ciro sıfırlanacak. Emin misiniz?');">
                <button type="submit" name="sifirla" class="btn-sifirla">Günü Sıfırla</button>
            </form>
        </div>
    </header>

    <?php if (isset($bildirim_mesaji)): ?>
        <div class="bildirim-kutusu">
            <?= $bildirim_mesaji ?>
        </div>
    <?php endif; ?>

    <section class="bolum gise-panel">
        <h2>Yeni Bilet Kes</h2>
        <form method="POST" class="satis-formu">
            <div class="form-grup">
                <label for="bilet_turu">Bilet Türü Seçiniz:</label>
                <select name="bilet_turu" id="bilet_turu" required>
                    <?php foreach ($bilet_turleri as $kod => $bilgi): ?>
                        <option value="<?= $kod ?>">
                            <?= $bilgi["ad"] ?> (<?= $bilgi["fiyat"] == 0 ? "Ücretsiz" : $bilgi["fiyat"] . " TL" ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label for="kisi_sayisi">Kişi Sayısı:</label>
                <input type="number" name="kisi_sayisi" id="kisi_sayisi" min="1" max="200" value="1" required>
            </div>

            <div class="form-grup form-buton">
                <button type="submit" name="bilet_kes" class="btn-kes">Bilet Kes ve Kaydet</button>
            </div>
        </form>
    </section>

    <section class="bolum rapor-alani">
        <h2>Gün Sonu Ziyaretçi ve Ciro Raporu <small>(Canlı Güncellenir)</small></h2>
        <table>
            <thead>
                <tr>
                    <th>Bilet Kategorisi</th>
                    <th>Toplam Ziyaretçi Sayısı</th>
                    <th>Toplam Ciro</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rapor as $satir): ?>
                    <tr>
                        <td><?= $satir["ad"] ?></td>
                        <td><strong><?= $satir["ziyaretci"] ?> Kişi</strong></td>
                        <td><strong><?= number_format($satir["ciro"], 0, ",", ".") ?> TL</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="genel-toplam">
                    <td>GENEL TOPLAM</td>
                    <td><?= $genel_toplam_ziyaretci ?> Ziyaretçi</td>
                    <td><?= number_format($genel_toplam_ciro, 0, ",", ".") ?> TL</td>
                </tr>
            </tfoot>
        </table>
    </section>

    <section class="bolum">
        <h2>Gün İçi Kesilen Bilet Geçmişi</h2>
        <table>
            <thead>
                <tr>
                    <th>Saat</th>
                    <th>Bilet Türü</th>
                    <th>Kişi Sayısı</th>
                    <th>Ham Tutar</th>
                    <th>Grup İndirimi (%20)</th>
                    <th>Tahsil Edilen</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($islenen_satislar)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:#64748b; padding:20px;">
                            Henüz bilet kesilmedi. Yukarıdaki panelden yeni bilet satışı yapabilirsiniz.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($islenen_satislar as $islem): ?>
                        <tr>
                            <td><?= $islem["saat"] ?></td>
                            <td><?= $islem["tur_adi"] ?></td>
                            <td>
                                <strong><?= $islem["adet"] ?> Kişi</strong>
                                <?php if ($islem["grup_mu"]): ?>
                                    <span class="etiket-grup">%20 Grup İndirimi</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($islem["ham_tutar"], 0, ",", ".") ?> TL</td>
                            <td>
                                <?php if ($islem["indirim"] > 0): ?>
                                    <span class="indirim-yazi">-<?= number_format($islem["indirim"], 0, ",", ".") ?> TL</span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><strong><?= number_format($islem["odenecek"], 0, ",", ".") ?> TL</strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>