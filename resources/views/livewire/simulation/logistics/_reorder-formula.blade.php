{{-- Rumus titik pesan ulang (U-05C pengembangan, rancangan 18 bagian B). Dipakai di tab Pemesanan ulang dan detail usulan RPU-. --}}
<h2 class="mb-2 text-base font-extrabold text-primary-900">Rumus titik pesan ulang</h2>
<p class="text-sm text-ink-2"><strong>Titik pesan ulang = stok minimum + ⌈pemakaian 30 hari × waktu tunggu pemasok ÷ 30⌉</strong>. Barang diusulkan bila <strong>stok layak + dalam proses ≤ titik pesan ulang</strong>, dengan jumlah <strong>stok maksimum − (stok layak + dalam proses)</strong>.</p>
<ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-muted">
    <li><strong>Stok layak</strong>: stok di semua gudang dan unit, tanpa Area Karantina dan bets kedaluwarsa.</li>
    <li><strong>Dalam proses</strong>: sisa pesanan yang belum datang + jumlah di rencana/usulan yang sudah diajukan atau disetujui tetapi belum dipesan. Gunanya agar barang tidak dipesan dua kali.</li>
    <li><strong>Pemakaian 30 hari</strong>: pemakaian di semua unit selama 30 hari terakhir. <strong>Waktu tunggu</strong>: isian pemasok utama barang (menu Data Barang &amp; Pemasok).</li>
    <li>Barang tanpa stok maksimum tidak dihitung.</li>
</ul>
