<?php
require "../gorev-kodcu(eray)/veri_ve_hesaplama.php";
$css_dosya = __DIR__ . "/../gorev-tasarimci(ali)/style.css";
$css_versiyon = file_exists($css_dosya) ? filemtime($css_dosya) : time();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bursa Kent Müzesi - Canlı Gişe ve Rapor Sistemi</title>
    <link rel="stylesheet" href="../gorev-tasarimci(ali)/style.css?v=<?= $css_versiyon ?>">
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
            <form method="POST" style="display:inline;" onsubmit="return onayliGonder(this, 'Tüm günlük bilet kayıtları ve ciro sıfırlanacak. Emin misiniz?');">
                <button type="submit" name="sifirla" class="btn-sifirla">Günü Sıfırla</button>
            </form>
        </div>
    </header>

    <?php if (!empty($bildirim_mesaji)): ?>
        <div class="bildirim-kutusu <?= $bildirim_tipi === 'hata' ? 'bildirim-hata' : '' ?>">
            <?= htmlspecialchars($bildirim_mesaji, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <section class="bolum gise-panel">
        <h2>Yeni Bilet Kes</h2>
        <form method="POST" class="satis-formu" onsubmit="return tekSeferGonder(this);">
            <div class="form-grup">
                <label for="bilet_turu">Bilet Türü Seçiniz:</label>
                <select name="bilet_turu" id="bilet_turu" required>
                    <?php foreach ($bilet_turleri as $kod => $bilgi): ?>
                        <option value="<?= htmlspecialchars($kod, ENT_QUOTES, "UTF-8") ?>">
                            <?= htmlspecialchars($bilgi["ad"], ENT_QUOTES, "UTF-8") ?> (<?= $bilgi["fiyat"] == 0 ? "Ücretsiz" : $bilgi["fiyat"] . " TL" ?>)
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
        <div class="tablo-kapsayici">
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
                            <td><?= htmlspecialchars($satir["ad"], ENT_QUOTES, "UTF-8") ?></td>
                            <td><strong><?= (int) $satir["ziyaretci"] ?> Kişi</strong></td>
                            <td class="tutar-hucre"><strong><?= number_format($satir["ciro"], 0, ",", ".") ?> TL</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="genel-toplam" id="genel-toplam-satir">
                        <td>GENEL TOPLAM</td>
                        <td><?= (int) $genel_toplam_ziyaretci ?> Ziyaretçi</td>
                        <td class="tutar-hucre"><?= number_format($genel_toplam_ciro, 0, ",", ".") ?> TL</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="bolum">
        <h2>Gün İçi Kesilen Bilet Geçmişi</h2>
        <div class="tablo-kapsayici">
            <table class="gecmis-tablo">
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
                                <td><?= htmlspecialchars($islem["saat"], ENT_QUOTES, "UTF-8") ?></td>
                                <td><?= htmlspecialchars($islem["tur_adi"], ENT_QUOTES, "UTF-8") ?></td>
                                <td>
                                    <strong><?= (int) $islem["adet"] ?> Kişi</strong>
                                    <?php if ($islem["grup_mu"]): ?>
                                        <span class="etiket-grup">%20 Grup İndirimi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="tutar-hucre"><?= number_format($islem["ham_tutar"], 0, ",", ".") ?> TL</td>
                                <td class="tutar-hucre">
                                    <?php if ($islem["indirim"] > 0): ?>
                                        <span class="indirim-yazi">-<?= number_format($islem["indirim"], 0, ",", ".") ?> TL</span>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td class="tutar-hucre"><strong><?= number_format($islem["odenecek"], 0, ",", ".") ?> TL</strong></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return onayliGonder(this, 'Bu bileti iptal etmek istiyor musunuz?');">
                                        <input type="hidden" name="silinecek_id" value="<?= htmlspecialchars($islem["id"], ENT_QUOTES, "UTF-8") ?>">
                                        <button type="submit" name="bilet_sil" class="btn-satir-sil" title="Sil" aria-label="Sil">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
let mevcutVersiyon = <?= json_encode($veri_versiyonu) ?>;
let istekSuruyor = false;

function tekSeferGonder(form) {
    if (form.dataset.gonderildi === "1") {
        return false;
    }
    form.dataset.gonderildi = "1";
    return true;
}

function onayliGonder(form, mesaj) {
    if (!confirm(mesaj)) {
        return false;
    }
    return tekSeferGonder(form);
}

window.addEventListener("pageshow", () => {
    document.querySelectorAll("form[data-gonderildi]").forEach(form => {
        delete form.dataset.gonderildi;
    });
});

function tlFormat(sayi) {
    return Number(sayi).toLocaleString("tr-TR") + " TL";
}

function escapeHtml(metin) {
    return String(metin)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

async function canliGuncelle() {
    if (document.hidden || istekSuruyor) {
        return;
    }

    istekSuruyor = true;
    try {
        const cevap = await fetch("../gorev-kodcu(eray)/canli_veri.php?t=" + Date.now(), {
            cache: "no-store"
        });
        if (!cevap.ok) return;

        const icerikTipi = cevap.headers.get("content-type") || "";
        if (!icerikTipi.includes("application/json")) return;

        const veri = await cevap.json();
        if (!veri || !Array.isArray(veri.rapor) || !Array.isArray(veri.islenen_satislar)) return;

        if (veri.versiyon === mevcutVersiyon) return;
        mevcutVersiyon = veri.versiyon;

        const raporGovde = document.getElementById("rapor-govde");
        raporGovde.innerHTML = veri.rapor.map(satir => `
            <tr>
                <td>${escapeHtml(satir.ad)}</td>
                <td><strong>${Number(satir.ziyaretci)} Kişi</strong></td>
                <td class="tutar-hucre"><strong>${tlFormat(satir.ciro)}</strong></td>
            </tr>
        `).join("");

        document.getElementById("genel-toplam-satir").innerHTML = `
            <td>GENEL TOPLAM</td>
            <td>${Number(veri.genel_toplam_ziyaretci)} Ziyaretçi</td>
            <td class="tutar-hucre">${tlFormat(veri.genel_toplam_ciro)}</td>
        `;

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
                        <strong>${Number(islem.adet)} Kişi</strong>
                        ${islem.grup_mu ? '<span class="etiket-grup">%20 Grup İndirimi</span>' : ''}
                    </td>
                    <td class="tutar-hucre">${tlFormat(islem.ham_tutar)}</td>
                    <td class="tutar-hucre">
                        ${Number(islem.indirim) > 0 ? `<span class="indirim-yazi">-${tlFormat(islem.indirim)}</span>` : '—'}
                    </td>
                    <td class="tutar-hucre"><strong>${tlFormat(islem.odenecek)}</strong></td>
                    <td>
                        <form method="POST" style="display:inline;" onsubmit="return onayliGonder(this, 'Bu bileti iptal etmek istiyor musunuz?');">
                            <input type="hidden" name="silinecek_id" value="${escapeHtml(islem.id)}">
                            <button type="submit" name="bilet_sil" class="btn-satir-sil" title="Sil" aria-label="Sil">🗑️</button>
                        </form>
                    </td>
                </tr>
            `).join("");
        }
    } catch (hata) {
        // Geçici ağ kopmalarında sonraki kontrolde sessizce tekrar dener
    } finally {
        istekSuruyor = false;
    }
}

document.addEventListener("visibilitychange", () => {
    if (!document.hidden) {
        canliGuncelle();
    }
});

async function dongu() {
    await canliGuncelle();
    setTimeout(dongu, 1000);
}
dongu();
</script>
</body>
</html>