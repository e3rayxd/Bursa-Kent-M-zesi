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
            <tbody id="rapor-govde">
                <?php foreach ($rapor as $satir): ?>
                    <tr>
                        <td><?= $satir["ad"] ?></td>
                        <td><strong><?= $satir["ziyaretci"] ?> Kişi</strong></td>
                        <td><strong><?= number_format($satir["ciro"], 0, ",", ".") ?> TL</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="genel-toplam" id="genel-toplam-satir">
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
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody id="gecmis-govde">
                <?php if (empty($islenen_satislar)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; color:#64748b; padding:20px;">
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
                            <td>
   								 <form method="POST" style="display:inline;" onsubmit="return confirm('Bu bileti iptal etmek istiyor musunuz?');">
       							 <input type="hidden" name="silinecek_id" value="<?= htmlspecialchars($islem['id']) ?>">
        						 <button type="submit" name="bilet_sil" class="btn-satir-sil" title="Sil" aria-label="Sil">🗑️</button>
   								 </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>
    <script>
let mevcutVersiyon = null;

function tlFormat(sayi) {
    return Number(sayi).toLocaleString("tr-TR") + " TL";
}

function escapeHtml(metin) {
    return String(metin)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

async function canliGuncelle() {
    try {
        const cevap = await fetch("../gorev-kodcu(eray)/canli_veri.php?t=" + Date.now(), {
            cache: "no-store"
        });
        if (!cevap.ok) return;

        const veri = await cevap.json();

        // İlk açılışta sadece versiyonu kaydet
        if (mevcutVersiyon === null) {
            mevcutVersiyon = veri.versiyon;
            return;
        }

        // Değişiklik yoksa ekrana dokunma
        if (veri.versiyon === mevcutVersiyon) return;
        mevcutVersiyon = veri.versiyon;

        // 1. Gün sonu raporunu güncelle
        const raporGovde = document.getElementById("rapor-govde");
        raporGovde.innerHTML = veri.rapor.map(satir => `
            <tr>
                <td>${escapeHtml(satir.ad)}</td>
                <td><strong>${satir.ziyaretci} Kişi</strong></td>
                <td><strong>${tlFormat(satir.ciro)}</strong></td>
            </tr>
        `).join("");

        document.getElementById("genel-toplam-satir").innerHTML = `
            <td>GENEL TOPLAM</td>
            <td>${veri.genel_toplam_ziyaretci} Ziyaretçi</td>
            <td>${tlFormat(veri.genel_toplam_ciro)}</td>
        `;

        // 2. Bilet geçmişini güncelle
        const gecmisGovde = document.getElementById("gecmis-govde");
        if (veri.islenen_satislar.length === 0) {
            gecmisGovde.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align:center; color:#64748b; padding:20px;">
                        Henüz bilet kesilmedi. Yukarıdaki panelden yeni bilet satışı yapabilirsiniz.
                    </td>
                </tr>
            `;
        } else {
            gecmisGovde.innerHTML = veri.islenen_satislar.map(islem => `
                <tr>
                    <td>${escapeHtml(islem.saat)}</td>
                    <td>${escapeHtml(islem.tur_adi)}</td>
                    <td>
                        <strong>${islem.adet} Kişi</strong>
                        ${islem.grup_mu ? '<span class="etiket-grup">%20 Grup İndirimi</span>' : ''}
                    </td>
                    <td>${tlFormat(islem.ham_tutar)}</td>
                    <td>
                        ${islem.indirim > 0 ? `<span class="indirim-yazi">-${tlFormat(islem.indirim)}</span>` : '—'}
                    </td>
                    <td><strong>${tlFormat(islem.odenecek)}</strong></td>
                    <td>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Bu bileti iptal etmek istiyor musunuz?');">
                            <input type="hidden" name="silinecek_id" value="${escapeHtml(islem.id)}">
                            <button type="submit" name="bilet_sil" class="btn-satir-sil" title="Sil" aria-label="Sil">🗑️</button>
                        </form>
                    </td>
                </tr>
            `).join("");
        }
    } catch (hata) {
        // Geçici ağ kopmalarında sessizce sonraki kontrolde tekrar dener
    }
}

async function dongu() {
    await canliGuncelle();
    setTimeout(dongu, 400);
}
dongu();
</script>
</body>
</html>