<?php

namespace Database\Seeders;

use App\Models\DispositionAction;
use App\Models\LetterCategory;
use App\Models\Position;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OfficeSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['Umum', 'Akademik', 'Keuangan', 'Kepegawaian', 'Kemahasiswaan', 'Kerja sama'] as $index => $name) {
            LetterCategory::firstOrCreate(['name' => $name], ['sort' => $index]);
        }
        $base = ['letters.create', 'letters.send', 'letters.forward', 'letters.reply', 'letters.view_own', 'letters.archive_own', 'dispositions.respond'];
        $officer = ['officer.register', 'officer.distribute', 'officer.view_register', 'reports.view_unit'];
        $leadership = ['dispositions.create', 'dispositions.delegate', 'dispositions.review'];
        foreach ([...$base, ...$officer, ...$leadership, 'masters.manage', 'audit.view'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        foreach (['User' => $base, 'Officer' => [...$base, ...$officer], 'Pimpinan' => [...$base, ...$leadership], 'Administrator' => [...$base, 'masters.manage', 'audit.view']] as $name => $permissions) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }
        $unit = Unit::firstOrCreate(['code' => 'FH'], ['name' => 'Fakultas Hukum']);
        foreach (['Dekan', 'Wakil Dekan I', 'Wakil Dekan II', 'Wakil Dekan III', 'Wakil Dekan IV', 'Ketua Program Studi S1', 'Ketua Program Studi S2', 'Ketua Program Studi M.Kn.', 'Ketua Program Studi S3'] as $name) {
            Position::firstOrCreate(['unit_id' => $unit->id, 'name' => $name]);
        }
        foreach (['Ditindaklanjuti', 'Diproses', 'Dikoordinasikan', 'Dipelajari', 'Disiapkan Bahan/Jawaban', 'Dilaporkan Kembali', 'Diarsipkan', 'Segera Dilaksanakan', 'Lainnya'] as $index => $name) {
            DispositionAction::firstOrCreate(['code' => 'DSP-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)], ['name' => $name, 'sort' => $index + 1]);
        }
    }
}
