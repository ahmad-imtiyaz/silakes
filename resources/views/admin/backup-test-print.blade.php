<x-print.document title="Catatan Uji Pemulihan Cadangan" :subtitle="config('app.name').' · Cadangan & Pemulihan · '.$backup->file_name">
    <p class="mb-4 rounded-lg border border-warning bg-warning-bg px-3 py-2 text-center text-xs font-bold tracking-wide text-warning-text">DATA SIMULASI – BUKAN DATA PASIEN NYATA</p>

    <table class="mb-6 w-full text-sm">
        <tbody>
            <tr><td class="w-48 py-1 text-muted">Berkas cadangan</td><td class="py-1 font-semibold">{{ $backup->file_name }} ({{ $backup->sizeLabel() }})</td></tr>
            <tr><td class="py-1 text-muted">Dibuat</td><td class="py-1">{{ $backup->created_at->translatedFormat('d M Y H:i') }} · {{ $backup->kind->label() }} · {{ $backup->creatorLabel() }}</td></tr>
            <tr><td class="py-1 text-muted">Isi</td><td class="py-1">{{ $backup->tables_count }} tabel · {{ angka($backup->rows_count, 0) }} baris · {{ $backup->files_count }} dokumen</td></tr>
            <tr><td class="py-1 text-muted">Ruang uji</td><td class="py-1">Basis data SQLite terpisah (dihapus setelah uji)</td></tr>
            <tr><td class="py-1 text-muted">Waktu uji</td><td class="py-1">{{ $test->created_at->translatedFormat('d M Y H:i') }} · {{ angka($test->duration_ms / 1000, 1) }} detik</td></tr>
            <tr><td class="py-1 text-muted">Penguji</td><td class="py-1">{{ $test->tester?->name ?? 'Terminal (silakes:backup:test)' }}</td></tr>
            <tr><td class="py-1 text-muted">Hasil</td><td class="py-1 font-bold {{ $test->passed() ? 'text-success-text' : 'text-danger-text' }}">{{ $test->status->label() }}</td></tr>
            @if ($test->notes)
                <tr><td class="py-1 text-muted">Catatan</td><td class="py-1">{{ $test->notes }}</td></tr>
            @endif
        </tbody>
    </table>

    <h2 class="mb-2 font-display text-base font-bold text-primary-900">Pemeriksaan</h2>
    <table class="mb-6 w-full border-collapse text-sm">
        <thead>
            <tr class="bg-surface text-left text-xs font-semibold">
                <th class="border border-line px-2 py-1.5">Kode</th>
                <th class="border border-line px-2 py-1.5">Pemeriksaan</th>
                <th class="border border-line px-2 py-1.5">Hasil</th>
                <th class="border border-line px-2 py-1.5">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($test->checks as $code => $check)
                <tr class="align-top">
                    <td class="border border-line px-2 py-1.5 font-semibold">{{ $code }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $check['label'] }}</td>
                    <td class="border border-line px-2 py-1.5 font-semibold {{ $check['passed'] ? 'text-success-text' : 'text-danger-text' }}">{{ $check['passed'] ? 'Lulus' : 'Gagal' }}</td>
                    <td class="border border-line px-2 py-1.5">
                        {{ $check['detail'] }}
                        @if (! empty($check['items']))
                            <ul class="mt-1 list-disc pl-4 text-xs text-ink-2">
                                @foreach ($check['items'] as $item)
                                    <li class="break-all">{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="mb-2 font-display text-base font-bold text-primary-900">Jumlah baris per tabel</h2>
    <table class="w-full border-collapse text-xs">
        <thead>
            <tr class="bg-surface text-left font-semibold">
                <th class="border border-line px-2 py-1">Tabel</th>
                <th class="border border-line px-2 py-1 text-right">Di cadangan</th>
                <th class="border border-line px-2 py-1 text-right">Di ruang uji</th>
                <th class="border border-line px-2 py-1">Hasil</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($test->tables as $table => $info)
                @php($ok = ! ($info['missing'] ?? false) && (int) $info['expected'] === (int) $info['restored'])
                <tr>
                    <td class="border border-line px-2 py-1 font-mono">{{ $table }}</td>
                    <td class="border border-line px-2 py-1 text-right">{{ angka((int) $info['expected'], 0) }}</td>
                    <td class="border border-line px-2 py-1 text-right">{{ angka((int) $info['restored'], 0) }}</td>
                    <td class="border border-line px-2 py-1 {{ $ok ? 'text-success-text' : 'text-danger-text' }}">{{ $ok ? 'Cocok' : (($info['missing'] ?? false) ? 'Tabel tidak ada' : 'Tidak cocok') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-10 flex justify-end text-sm">
        <div class="w-56 text-center">
            <div>Kepala Laboratorium,</div>
            <div class="mt-16 border-t border-ink pt-1 font-semibold">{{ $test->tester?->name ?? '..............................' }}</div>
        </div>
    </div>
</x-print.document>
