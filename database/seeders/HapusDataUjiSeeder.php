<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Menghapus HANYA data uji (akun penari-uji-xxxx@contoh.test dan turunannya). Data asli tidak disentuh.
class HapusDataUjiSeeder extends Seeder {
    public function run(): void {
        $ids = DB::table('users')->where('email', 'like', 'penari-uji-%@contoh.test')->pluck('id');
        if ($ids->isEmpty()) {
            $this->command->info('Tidak ada data uji.');
            return;
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids->chunk(500) as $potong) {
                DB::table('penari')->whereIn('user_id', $potong->all())->delete();
                DB::table('kode_penari')->whereIn('dipakai_oleh', $potong->all())->delete();
                DB::table('users')->whereIn('id', $potong->all())->delete();
            }
            DB::table('kelompok_luar')->where('kode_singkat', 'UJI')->delete();
        });
        Storage::disk('public')->deleteDirectory('foto-penari/uji-beban');

        $this->command->info($ids->count() . ' akun uji dan datanya dihapus.');
    }
}