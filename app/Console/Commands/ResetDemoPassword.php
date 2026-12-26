<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Menyamakan kata sandi semua akun demo (@silakes.test) dengan DEMO_PASSWORD di .env.
 * Dipakai bila kata sandi demo diganti atau ada akun demo yang lupa kata sandinya.
 */
class ResetDemoPassword extends Command
{
    protected $signature = 'silakes:demo-password';

    protected $description = 'Samakan kata sandi semua akun demo dengan DEMO_PASSWORD di .env';

    public function handle(): int
    {
        if (! DemoSeeder::shouldRun()) {
            $this->components->error('Data demo tidak aktif (SILAKES_DEMO=false), jadi tidak ada akun demo yang diubah.');

            return self::FAILURE;
        }

        try {
            $password = DemoSeeder::password();
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $count = User::query()->where('email', 'like', '%@silakes.test')
            ->update(['password' => Hash::make($password), 'remember_token' => null]);

        $this->components->info("Kata sandi {$count} akun demo sudah disamakan dengan DEMO_PASSWORD.");

        return self::SUCCESS;
    }
}
