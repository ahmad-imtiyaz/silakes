<?php

namespace App\Console\Commands;

use App\Enums\AppRole;
use App\Models\User;
use Database\Seeders\DemoReadySeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Memasang atau memperbarui SILAKES di server dengan satu perintah (docs/hosting.md):
 * periksa server → migrasi → data dasar (+ demo) → siapkan sesi demo → cache rute & tampilan.
 * Konfigurasi tidak di-cache agar perubahan .env langsung terbaca.
 * Aman dijalankan ulang setiap kali kode diperbarui.
 */
class InstallSilakes extends Command
{
    protected $signature = 'silakes:install
        {--check : Hanya memeriksa kesiapan server, tanpa mengubah apa pun}
        {--no-optimize : Lewati penyimpanan cache rute, tampilan, dan event}';

    protected $description = 'Pasang atau perbarui SILAKES di server: periksa server, migrasi, isi data, lalu optimasi';

    private const MIN_PHP = '8.4.1';

    /**
     * Ekstensi PHP yang dipakai aplikasi (gd: foto & gambar, zip/xml: impor Excel).
     *
     * @var list<string>
     */
    private const EXTENSIONS = ['ctype', 'dom', 'fileinfo', 'gd', 'mbstring', 'openssl', 'pdo', 'tokenizer', 'xml', 'xmlreader', 'zip'];

    private int $problems = 0;

    public function handle(): int
    {
        if ($this->laravel->configurationIsCached() && ! $this->option('check')) {
            $this->call('config:clear');
            $this->components->warn('Cache konfigurasi lama sudah dibersihkan agar isi .env terbaru terbaca. Jalankan perintah ini sekali lagi.');

            return self::FAILURE;
        }

        $this->components->info('Memeriksa kesiapan server');
        $this->checkServer();

        if ($this->problems > 0) {
            $this->components->error("Ada {$this->problems} hal yang wajib dibereskan dulu (lihat tanda GAGAL di atas, dan docs/hosting.md bagian \"Kalau ada kendala\").");

            return self::FAILURE;
        }

        if ($this->option('check')) {
            $this->components->info('Server siap. Jalankan tanpa --check untuk memasang.');

            return self::SUCCESS;
        }

        $this->components->info('Menyiapkan basis data');
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--force' => true]);

        if (DemoSeeder::shouldRun()) {
            $this->components->task('Menyiapkan sesi demo (Modul Cara Pakai, Lampiran B)', function (): void {
                $this->callSilently('db:seed', ['--class' => DemoReadySeeder::class, '--force' => true]);
            });
        }

        // Konfigurasi sengaja tidak di-cache: perubahan .env langsung berlaku tanpa perintah tambahan.
        if (! $this->option('no-optimize') && ! $this->laravel->environment(['local', 'testing'])) {
            $this->components->info('Mengoptimalkan aplikasi');
            foreach (['route:cache', 'view:cache', 'event:cache'] as $command) {
                $this->callSilently($command);
                $this->components->twoColumnDetail($command, '<fg=green;options=bold>OK</>');
            }
        }

        $this->summary();

        return self::SUCCESS;
    }

    private function checkServer(): void
    {
        $this->check(
            'PHP '.PHP_VERSION.' (minimal '.self::MIN_PHP.')',
            version_compare(PHP_VERSION, self::MIN_PHP, '>='),
            'Pilih PHP 8.4 atau lebih baru di panel hosting (mis. menu "Select PHP Version" / "MultiPHP Manager").',
        );

        $driver = (string) config('database.connections.'.config('database.default').'.driver');
        $extensions = [...self::EXTENSIONS, match ($driver) {
            'mysql', 'mariadb' => 'pdo_mysql',
            'sqlite' => 'pdo_sqlite',
            'pgsql' => 'pdo_pgsql',
            default => 'pdo',
        }];
        $missing = array_values(array_filter($extensions, fn (string $extension): bool => ! extension_loaded($extension)));
        $this->check(
            'Ekstensi PHP lengkap',
            $missing === [],
            'Aktifkan ekstensi berikut di panel hosting: '.implode(', ', $missing).'.',
        );

        $this->warnUnless(
            extension_loaded('pdo_sqlite'),
            'Ekstensi pdo_sqlite tidak aktif: aplikasi tetap jalan, tetapi uji pemulihan cadangan (menu Cadangan & Pemulihan) tidak bisa dijalankan. Aktifkan di panel hosting bila tersedia.',
        );

        $this->check(
            'File .env ada',
            is_file($this->laravel->environmentFilePath()),
            'Salin .env.production.example menjadi .env, lalu isi alamat web dan data basis data.',
        );

        foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/app/private', 'bootstrap/cache'] as $directory) {
            $path = base_path($directory);
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
        }
        $notWritable = array_values(array_filter(
            ['storage', 'storage/framework', 'storage/logs', 'storage/app', 'bootstrap/cache'],
            fn (string $directory): bool => ! is_writable(base_path($directory)),
        ));
        $this->check(
            'Folder storage dan bootstrap/cache bisa ditulis',
            $notWritable === [],
            'Ubah izin folder menjadi 775 lewat File Manager: '.implode(', ', $notWritable).'.',
        );

        if (blank(config('app.key')) && ! $this->option('check') && is_file($this->laravel->environmentFilePath())) {
            $this->call('key:generate', ['--force' => true]);
        }
        $this->check('Kunci aplikasi (APP_KEY) terisi', filled(config('app.key')), 'Jalankan: php artisan key:generate');

        try {
            DB::connection()->getPdo();
            $this->check('Terhubung ke basis data '.config('database.connections.'.config('database.default').'.database'), true);
        } catch (Throwable $e) {
            $this->check('Terhubung ke basis data', false, 'Periksa DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env. Pesan server: '.$e->getMessage());
        }

        if (DemoSeeder::shouldRun()) {
            try {
                DemoSeeder::password();
                $this->check($this->laravel->environment(['local', 'testing'])
                    ? 'Data demo aktif (lokal: kata sandi password)'
                    : 'Data demo aktif dengan kata sandi dari DEMO_PASSWORD', true);
            } catch (RuntimeException $e) {
                $this->check('Kata sandi data demo', false, $e->getMessage());
            }
        }

        $this->warnUnless($this->bytes((string) ini_get('upload_max_filesize')) >= 6 * 1024 * 1024
            && $this->bytes((string) ini_get('post_max_size')) >= 8 * 1024 * 1024,
            'Batas unggah PHP kecil (upload_max_filesize '.ini_get('upload_max_filesize').', post_max_size '.ini_get('post_max_size').'). Dokumen alat bisa sampai 5 MB: naikkan ke 16M/24M (public/.user.ini sudah menyetelnya bila hosting mengizinkan).');
        $memory = (string) ini_get('memory_limit');
        $this->warnUnless($memory === '-1' || $this->bytes($memory) >= 256 * 1024 * 1024, "memory_limit PHP {$memory}; disarankan 256M agar impor Excel lancar.");

        if ($this->laravel->isProduction()) {
            $this->warnUnless(! config('app.debug'), 'APP_DEBUG=true di server: ubah menjadi false agar pesan galat tidak terlihat pengunjung.');
            $url = (string) config('app.url');
            $this->warnUnless(! str_contains($url, 'localhost') && ! str_contains($url, '127.0.0.1'), "APP_URL masih {$url}: isi dengan alamat web sebenarnya, mis. https://silakes.contoh.id");
            $this->warnUnless(str_starts_with($url, 'https://'), 'APP_URL belum https://. Aktifkan SSL di hosting (biasanya gratis) agar login dan passkey aman.');
        }
    }

    private function check(string $label, bool $ok, string $hint = ''): void
    {
        $this->components->twoColumnDetail($label, $ok ? '<fg=green;options=bold>OK</>' : '<fg=red;options=bold>GAGAL</>');

        if (! $ok) {
            $this->problems++;
            if ($hint !== '') {
                $this->components->bulletList([$hint]);
            }
        }
    }

    private function warnUnless(bool $ok, string $message): void
    {
        if (! $ok) {
            $this->components->warn($message);
        }
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function summary(): void
    {
        $this->newLine();
        $this->components->info('SILAKES siap dibuka di '.config('app.url'));

        if (! DemoSeeder::shouldRun() && ! User::query()->role(AppRole::KepalaLab->value)->exists()) {
            $this->components->warn('Belum ada akun Kepala Lab. Buat dulu dengan: php artisan silakes:admin');
        }

        if (DemoSeeder::shouldRun()) {
            $this->table(['Peran', 'Masuk dengan'], [
                ['Kepala Lab (juga dosen)', 'kepala.lab@silakes.test'],
                ['Dosen', 'dosen1@silakes.test s.d. dosen3@silakes.test (NIDN 9900000001–3)'],
                ['Laboran', 'laboran@silakes.test'],
                ['Mahasiswa', 'NIM 9926010001–9926010040 (contoh Tahap 1: 9926010003, 9926010021; Tahap 2: 9926010001, 9926010022; U-04 Mutu: 9926010023)'],
            ]);
            $this->components->bulletList([
                $this->laravel->environment(['local', 'testing'])
                    ? 'Kata sandi semua akun demo: password (hanya di komputer lokal).'
                    : 'Kata sandi semua akun demo = nilai DEMO_PASSWORD di .env. Bagikan hanya kepada dosen pemeriksa.',
                'Ganti kata sandi demo kapan saja: ubah DEMO_PASSWORD, lalu jalankan php artisan silakes:demo-password',
            ]);
        }
    }
}
