<div>
    @include('livewire.public._page-hero', [
        'eyebrow' => 'TATA TERTIB',
        'title' => 'Tata tertib, keselamatan, dan etika lab',
        'lead' => 'Berlaku untuk mahasiswa, dosen, dan pengelola selama memakai laboratorium simulasi Administrasi Kesehatan.',
        'image' => 'tata-tertib',
        'imageAlt' => 'Ilustrasi sarana keselamatan lab: APAR, kotak P3K, rambu evakuasi, dan daftar tata tertib',
    ])

    <div class="mx-auto grid max-w-6xl gap-8 px-5 pt-10 pb-20 lg:grid-cols-[220px_1fr]">
        {{-- data-scrollspy: tautan bagian yang sedang dibaca ditandai saat menggulir (motion.js). --}}
        <nav class="hidden lg:block" aria-label="Isi halaman" data-scrollspy>
            <ul class="hero-in sticky top-24 space-y-1 text-sm" style="--d: 300ms">
                @foreach (['umum' => 'Aturan umum', 'siklus' => 'Alur kegiatan praktik', 'darurat' => 'Keadaan darurat', 'keselamatan' => 'Sarana keselamatan', 'etika' => 'Etika & data', 'batas' => 'Batas kegiatan klinis'] as $id => $label)
                    <li><a href="#{{ $id }}" class="block rounded-lg px-3 py-2 text-ink-2 hover:bg-primary-50 hover:text-primary-700">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="space-y-12">
            <section id="umum" class="scroll-mt-24">
                <h2 data-reveal class="font-display text-2xl font-extrabold text-primary-900">Aturan umum</h2>
                <ol class="mt-5 grid gap-3 sm:grid-cols-2" data-reveal-stagger="70">
                    @foreach ([
                        ['clock', 'Datang tepat waktu dan isi presensi dengan kode dari dosen di awal sesi.'],
                        ['identification', 'Masuk dengan akun sendiri. Jangan meminjamkan akun atau kata sandi.'],
                        ['no-symbol', 'Dilarang makan dan minum di dekat komputer, perangkat, dan berkas.'],
                        ['bolt', 'Jangan menambah stopkontak sendiri. Laporkan kabel atau perangkat yang panas.'],
                        ['arrows-pointing-out', 'Jaga jalur jalan dan jalur evakuasi tetap bebas dari tas, kursi, dan kabel.'],
                        ['wrench-screwdriver', 'Pakai alat sesuai petunjuk. Laporkan alat rusak lewat menu Lapor Kerusakan.'],
                        ['arrow-uturn-left', 'Kembalikan alat yang dipinjam tepat waktu dan dalam kondisi baik.'],
                        ['sparkles', 'Rapikan meja, matikan perangkat, dan keluar dari akun sebelum meninggalkan ruang.'],
                    ] as $i => [$icon, $text])
                        <li data-reveal class="group flex items-start gap-3 rounded-2xl bg-white p-4 ring-1 ring-line hover:-translate-y-0.5 hover:shadow-card motion-reduce:hover:translate-y-0">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary transition duration-300 group-hover:bg-primary group-hover:text-white"><flux:icon :name="$icon" variant="mini" /></span>
                            <span class="text-sm text-ink"><span class="font-bold text-primary">{{ $i + 1 }}.</span> {{ $text }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section id="siklus" class="scroll-mt-24">
                <div data-reveal>
                    <h2 class="font-display text-2xl font-extrabold text-primary-900">Alur kegiatan praktik</h2>
                    <p class="mt-2 text-ink-2">Setiap praktikum melewati lima tahap. Bukti tiap tahap dicatat di {{ config('app.name') }}.</p>
                </div>
                {{-- Garis waktu: terisi mengikuti scroll, tahap menyala saat garis baca sampai (data-scrub="track"). --}}
                <div class="relative mt-5" data-scrub="track">
                    <div class="pointer-events-none absolute top-5 bottom-5 left-5 w-1 -translate-x-1/2 overflow-hidden rounded-full bg-primary-100" aria-hidden="true">
                        <div data-scrub-line="y" class="h-full w-full rounded-full bg-linear-to-b from-primary-300 via-primary to-warning"></div>
                    </div>
                <ol class="relative space-y-3">
                    @foreach ([
                        ['Perencanaan', 'Dosen memetakan CPMK, skenario, alat, kelompok, dan jadwal.', 'Skenario & jadwal sesi'],
                        ['Persiapan', 'Laboran memeriksa ruang, perangkat, dokumen simulasi, dan keselamatan.', 'Checklist kesiapan'],
                        ['Pelaksanaan', 'Briefing, praktik di ruang simulasi, supervisi dosen, lalu refleksi.', 'Presensi & jejak aktivitas'],
                        ['Penutupan', 'Alat dikembalikan, data diamankan, ruang dibersihkan, kegiatan dilaporkan.', 'Checklist penutupan & logbook'],
                        ['Evaluasi', 'Dosen menilai hasil kerja dengan rubrik dan memberi umpan balik.', 'Rubrik & rekap nilai'],
                    ] as $i => [$stage, $text, $proof])
                        <li data-step-at class="relative flex items-start gap-4">
                            @if ($loop->last)
                                {{-- Tutup sisa garis di bawah lingkaran terakhir. --}}
                                <span class="absolute top-[52px] -bottom-1 left-0 w-10 bg-white" aria-hidden="true"></span>
                            @endif
                            <span class="step-icon relative mt-3 grid size-10 shrink-0 place-items-center rounded-full bg-white shadow-lg shadow-primary/25 ring-4 ring-white">
                                <span class="step-fill absolute inset-0 rounded-full bg-linear-to-br from-primary-500 to-primary" aria-hidden="true"></span>
                                <span class="step-num relative font-display font-extrabold text-white">{{ $i + 1 }}</span>
                            </span>
                            <span class="step-text flex flex-1 items-start gap-4 rounded-2xl bg-white p-4 ring-1 ring-line">
                                <span class="flex-1">
                                    <span class="block font-bold text-ink">{{ $stage }}</span>
                                    <span class="block text-sm text-ink-2">{{ $text }}</span>
                                </span>
                                <span class="hidden shrink-0 sm:block"><x-ui.chip tone="info">{{ $proof }}</x-ui.chip></span>
                            </span>
                        </li>
                    @endforeach
                </ol>
                </div>
            </section>

            <section id="darurat" class="scroll-mt-24">
                <div data-reveal="zoom" class="relative overflow-hidden rounded-3xl bg-danger-bg p-6 ring-1 ring-danger/20 sm:p-8">
                    <div class="pointer-events-none absolute -top-10 -right-10 size-40 rounded-full bg-danger/10" aria-hidden="true"></div>
                    <h2 class="flex items-center gap-2 font-display text-2xl font-extrabold text-danger-text"><flux:icon.exclamation-triangle /> Keadaan darurat</h2>
                    <ol class="relative mt-5 space-y-2 text-sm text-ink">
                        <li><strong>1. Tetap tenang.</strong> Hentikan kegiatan dan beri tahu dosen atau laboran yang bertugas.</li>
                        <li><strong>2. Kebakaran kecil:</strong> padamkan dengan APAR bila aman dan sudah terlatih. Bila api membesar, tinggalkan ruang.</li>
                        <li><strong>3. Cedera ringan:</strong> gunakan kotak P3K, lalu catat kejadiannya.</li>
                        <li><strong>4. Evakuasi:</strong> ikuti rambu jalur evakuasi menuju titik kumpul. Jangan kembali mengambil barang.</li>
                        <li><strong>5. Laporkan</strong> setiap insiden kepada laboran agar dicatat dan ditindaklanjuti.</li>
                    </ol>
                    <div class="relative mt-6 grid gap-3 sm:grid-cols-4" data-reveal-stagger="90">
                        @foreach ([['112', 'Panggilan darurat'], ['113', 'Pemadam kebakaran'], ['119', 'Ambulans (SPGDT)'], ['110', 'Polisi']] as [$number, $label])
                            <a href="tel:{{ $number }}" data-reveal="zoom" class="rounded-2xl bg-white p-4 text-center ring-1 ring-danger/20 hover:-translate-y-0.5 hover:shadow-card motion-reduce:hover:translate-y-0">
                                <span class="block font-display text-3xl font-extrabold text-danger-text">{{ $number }}</span>
                                <span class="block text-xs text-ink-2">{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                    <p class="relative mt-4 text-xs text-ink-2">Lokasi APAR, kotak P3K, jalur evakuasi, dan titik kumpul ditandai dengan rambu di dalam dan di depan ruang lab. Tanyakan kepada laboran pada kunjungan pertama.</p>
                </div>
            </section>

            <section id="keselamatan" class="scroll-mt-24">
                <h2 data-reveal class="font-display text-2xl font-extrabold text-primary-900">Sarana keselamatan</h2>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-reveal-stagger="90">
                    @foreach ([
                        ['fire', 'APAR', 'Alat pemadam api ringan sesuai penilaian risiko ruang.', 'bg-danger-bg text-danger-text'],
                        ['plus-circle', 'Kotak P3K', 'Terpelihara, isinya diperiksa, mudah dijangkau.', 'bg-teal-bg text-teal'],
                        ['arrow-right-start-on-rectangle', 'Rambu & jalur evakuasi', 'Rambu keselamatan dan informasi titik kumpul.', 'bg-success-bg text-success-text'],
                        ['trash', 'Sampah terpilah', 'Tempat sampah sesuai jenis sampah nonmedis.', 'bg-warning-bg text-warning-text'],
                        ['bolt', 'Instalasi listrik aman', 'Kabel, stopkontak, dan perangkat diperiksa berkala.', 'bg-sky-bg text-sky'],
                        ['phone', 'Nomor darurat', 'Daftar nomor darurat dan prosedur pelaporan insiden.', 'bg-primary-50 text-primary'],
                    ] as [$icon, $title, $text, $tone])
                        <div data-reveal class="flex">
                            <div data-tilt="6" class="relative w-full overflow-hidden rounded-2xl bg-white p-5 ring-1 ring-line">
                                <span class="tilt-glare pointer-events-none absolute inset-0 rounded-2xl" aria-hidden="true"></span>
                                <span class="grid size-11 place-items-center rounded-xl {{ $tone }}"><flux:icon :name="$icon" variant="mini" /></span>
                                <h3 class="mt-3 font-bold text-ink">{{ $title }}</h3>
                                <p class="mt-1 text-sm text-ink-2">{{ $text }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p data-reveal="fade" class="mt-4 text-sm text-muted">Pemeriksaan sarana keselamatan dicatat laboran tiap bulan lewat checklist K3.</p>
            </section>

            <section id="etika" class="scroll-mt-24">
                <h2 data-reveal class="font-display text-2xl font-extrabold text-primary-900">Etika dan perlindungan data</h2>
                <div data-reveal="zoom" class="mt-5 rounded-2xl bg-warning-bg px-5 py-4 text-center font-bold tracking-wide text-warning-text ring-1 ring-warning/30">DATA SIMULASI – BUKAN DATA PASIEN NYATA</div>
                <ul class="mt-5 space-y-3 text-sm text-ink" data-reveal-stagger="80">
                    @foreach ([
                        'Semua latihan memakai data pasien fiktif. Pasien, pegawai, dan fasilitas di aplikasi praktik dibuat oleh sistem.',
                        'Dilarang memasukkan identitas pasien nyata (nama, NIK, nomor kartu JKN, alamat) ke aplikasi praktik.',
                        'Setiap layar, dokumen cetak, dan ekspor simulasi memuat label data simulasi di atas.',
                        'Jaga kerahasiaan informasi yang diperoleh selama kegiatan, termasuk isi rekam medis latihan.',
                        'Foto atau rekaman kegiatan tidak boleh menampilkan data pribadi atau layar berisi informasi rahasia.',
                    ] as $text)
                        <li data-reveal class="flex items-start gap-3"><flux:icon.shield-check variant="mini" class="mt-0.5 shrink-0 text-primary" /> <span>{{ $text }}</span></li>
                    @endforeach
                </ul>
            </section>

            <section id="batas" class="scroll-mt-24">
                <h2 data-reveal class="font-display text-2xl font-extrabold text-primary-900">Batas kegiatan klinis</h2>
                <div data-reveal class="mt-5 flex items-start gap-4 rounded-2xl bg-surface p-5 ring-1 ring-line">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white text-primary ring-1 ring-line"><flux:icon.hand-raised variant="mini" /></span>
                    <p class="text-sm leading-relaxed text-ink-2">
                        Laboratorium ini <strong class="text-ink">bukan klinik</strong>. Tempat tidur pasien, manekin, tensimeter, stetoskop, dan alat
                        demonstrasi lain hanya dipakai untuk mengenal lingkungan dan alur administrasi. Tidak ada pelayanan, diagnosis, atau tindakan medis.
                        Isi klinis dan kode diagnosis di aplikasi adalah teks latihan yang disiapkan dosen.
                    </p>
                </div>
            </section>
        </div>
    </div>
</div>
