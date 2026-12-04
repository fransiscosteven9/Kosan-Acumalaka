<?php
require 'inc/config.php';
need('pemilik');
$th = (int)($_GET['tahun'] ?? date('Y')); if ($th < 2000 || $th > 2100) $th = (int)date('Y');
$q = $pdo->prepare("SELECT RIGHT(bulan_tahun,2) m,SUM(jumlah_bayar) total,COUNT(*) n FROM tagihan WHERE status_bayar='lunas' AND LEFT(bulan_tahun,4)=? GROUP BY m");
$q->execute([$th]); $d = [];
foreach ($q->fetchAll() as $r) $d[(int)$r['m']] = $r;
$nama = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$total = array_sum(array_column($d, 'total')); $maks = max(array_merge([1], array_map('floatval', array_column($d, 'total'))));
$judul = 'Laporan pendapatan'; require 'inc/header.php'; ?>
<h2>Laporan pendapatan <?= $th ?></h2>
<form class="filter" method="get"><label>Tahun <input type="number" name="tahun" value="<?= $th ?>" min="2000" max="2100"></label><button class="btn dark">Tampilkan</button>
  <button type="button" class="btn alt" onclick="print()">Cetak</button></form>
<div class="stats"><div class="stat"><b><?= rp($total) ?></b>Total pendapatan (tagihan lunas)</div><div class="stat"><b><?= array_sum(array_column($d, 'n')) ?></b>Pembayaran lunas</div></div>
<div class="bars card pad">
  <?php foreach ($nama as $i => $n): $v = (float)($d[$i]['total'] ?? 0); ?>
    <div class="bar-row"><span><?= $n ?></span><div class="track"><div class="fill" style="width:<?= round($v / $maks * 100) ?>%"></div></div><span><strong><?= rp($v) ?></strong></span></div>
  <?php endforeach; ?>
</div>
<p class="muted">Hanya tagihan berstatus lunas yang dihitung.</p>
<?php require 'inc/footer.php';
