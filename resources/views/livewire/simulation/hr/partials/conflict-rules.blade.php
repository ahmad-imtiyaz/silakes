{{-- Penjelasan kode benturan jadwal (rancangan 13, Aturan perhitungan › Jadwal dan shift; B-5 rancangan 19). --}}
<details class="group mt-6 rounded-2xl border border-line bg-white">
    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-5 text-sm font-semibold text-primary-800">
        <flux:icon.chevron-right variant="micro" class="transition group-open:rotate-90" />
        Arti kode benturan
    </summary>
    <div class="border-t border-line px-5 py-4">
        <ul class="grid gap-2 text-sm sm:grid-cols-2">
            @foreach ([
                'B-1' => 'Waktu bertumpuk: pegawai punya penugasan lain yang jamnya tumpang tindih (juga di unit lain).',
                'B-2' => 'Sedang cuti: pegawai punya cuti disetujui pada tanggal itu.',
                'B-3' => 'Tidak aktif: pegawai berstatus tidak aktif.',
                'B-4' => 'Kompetensi/izin: profesi tidak sesuai kebutuhan shift, kompetensi wajib belum dimiliki, atau SIP tidak berlaku pada tanggal itu.',
                'B-5' => 'Kredensial: tenaga kesehatan belum punya SPK (Surat Penugasan Klinis) yang berlaku pada tanggal itu.',
            ] as $code => $text)
                <li class="flex items-start gap-2"><x-ui.chip tone="danger">{{ $code }}</x-ui.chip><span class="text-ink-2">{{ $text }}</span></li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-muted">Penugasan baru yang berbenturan ditolak. Benturan yang muncul kemudian (cuti disetujui, dokumen kedaluwarsa, atau data paket) ditandai di sini dan slotnya masuk daftar kekosongan sampai diganti. Jadwal yang sudah lewat tidak diubah karena menjadi dasar pencocokan kehadiran.</p>
    </div>
</details>
