<?php
/**
 * Kop laporan resmi — Balai Besar Penerapan Modernisasi Pertanian Gorontalo.
 * Mengikuti contoh resmi: logo Kementerian Pertanian di kiri, teks biru
 * (#0070c0) berfont Arial/Helvetica, garis ganda tiga lapis, dan tagline
 * anti-gratifikasi tebal di bawahnya.
 * Dipakai template cetak PDF (Dompdf) dan dapat dipakai halaman cetak lain.
 * Logo disematkan sebagai data URI agar tidak bergantung path/berkas luar.
 */
if (!function_exists('agro_kop_logo_uri')) {
    function agro_kop_logo_uri()
    {
        static $uri = null;
        if ($uri === null) {
            $file = FCPATH . 'assets/images/logo/logo-kementan.png';
            $uri = is_file($file) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($file)) : '';
        }
        return $uri;
    }
}
$kop_logo = agro_kop_logo_uri();
?>
<style>
    .kop { position: relative; width: 100%; margin: 0; padding: 0; font-family: Helvetica, Arial, sans-serif; color: #0070c0; }
    .kop .kop-logo { position: absolute; left: 5.2pt; top: 0; width: 110pt; height: 110pt; margin: 0; padding: 0; border: 0; }
    .kop .kop-text { text-align: center; padding: 6pt 19.9pt 0 0; margin: 0; }
    .kop .kop-k1,
    .kop .kop-k2 { font-size: 15.6pt; line-height: 17.9pt; font-weight: normal; letter-spacing: 0; }
    .kop .kop-k3 { font-size: 15.6pt; line-height: 17.9pt; font-weight: bold; letter-spacing: 0; }
    .kop .kop-k4 { font-size: 12.85pt; line-height: 15pt; font-weight: normal; letter-spacing: 0; }
    .kop-rule { width: 100%; margin: 5.5pt 0 0; padding: 0; font-size: 0; line-height: 0; }
    .kop-rule__thin { height: 1.3pt; background-color: #0070c0; font-size: 0; line-height: 0; }
    .kop-rule__thick { height: 2.9pt; background-color: #0070c0; margin: 1pt 0; font-size: 0; line-height: 0; }
</style>
<div class="kop">
    <?php if ($kop_logo !== ''): ?><img class="kop-logo" src="<?php echo $kop_logo; ?>" alt="Logo Kementerian Pertanian"><?php endif; ?>
    <div class="kop-text">
        <div class="kop-k1">KEMENTERIAN PERTANIAN</div>
        <div class="kop-k2">BADAN PERAKITAN DAN MODERNISASI PERTANIAN</div>
        <div class="kop-k3">BALAI BESAR PENERAPAN MODERNISASI PERTANIAN GORONTALO</div>
        <div class="kop-k4">Jln. Moh Van Gobel No. 270 Kec. Tilong Kabila Kab. Bone Bolango Gorontalo 96583</div>
        <div class="kop-k4">Telepon (0435) 827627, Faximile (0435) 827627</div>
        <div class="kop-k4">Website: http://gorontalo.brmp.pertanian.go.id/</div>
        <div class="kop-k4">Email :brmp.gorontalo@pertanian.go.id</div>
    </div>
</div>
<div class="kop-rule">
    <div class="kop-rule__thin"></div>
    <div class="kop-rule__thick"></div>
    <div class="kop-rule__thin"></div>
</div>
