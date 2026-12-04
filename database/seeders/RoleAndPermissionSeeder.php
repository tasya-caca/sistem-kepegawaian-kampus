<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'kelola_akun',
            'lihat_audit_log',
            'kelola_pengaturan',
            'backup_database',
            'kelola_pegawai',
            'kelola_unit_kerja',
            'kelola_jabatan',
            'kelola_cuti_master',
            'kelola_pengumuman',
            'kelola_komponen_gaji',
            'proses_penggajian',
            'lihat_semua_gaji',
            'setujui_cuti_bawahan',
            'verifikasi_sks_bawahan',
            'lihat_presensi_bawahan',
            'lihat_dashboard_pimpinan',
            'lihat_laporan_eksekutif',
            'presensi_mandiri',
            'ajukan_cuti',
            'input_sks',
            'lihat_slip_pribadi',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roleMap = [
            'super_admin' => [
                'kelola_akun',
                'lihat_audit_log',
                'kelola_pengaturan',
                'backup_database',
                'presensi_mandiri',
                'ajukan_cuti',
                'lihat_slip_pribadi',
            ],
            'admin_sdm' => [
                'kelola_pegawai',
                'kelola_unit_kerja',
                'kelola_jabatan',
                'kelola_cuti_master',
                'kelola_akun',
                'kelola_pengumuman',
                'setujui_cuti_bawahan',
                'verifikasi_sks_bawahan',
                'lihat_presensi_bawahan',
                'presensi_mandiri',
                'ajukan_cuti',
                'lihat_slip_pribadi',
            ],
            'admin_payroll' => [
                'kelola_komponen_gaji',
                'proses_penggajian',
                'lihat_semua_gaji',
                'presensi_mandiri',
                'ajukan_cuti',
                'lihat_slip_pribadi',
            ],
            'atasan' => [
                'setujui_cuti_bawahan',
                'verifikasi_sks_bawahan',
                'lihat_presensi_bawahan',
                'presensi_mandiri',
                'ajukan_cuti',
                'input_sks',
                'lihat_slip_pribadi',
            ],
            'pimpinan' => [
                'lihat_dashboard_pimpinan',
                'lihat_laporan_eksekutif',
                'lihat_semua_gaji',
                'setujui_cuti_bawahan',
                'lihat_presensi_bawahan',
                'presensi_mandiri',
                'ajukan_cuti',
                'input_sks',
                'lihat_slip_pribadi',
            ],
            'pegawai' => [
                'presensi_mandiri',
                'ajukan_cuti',
                'input_sks',
                'lihat_slip_pribadi',
            ],
        ];

        foreach ($roleMap as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }
    }
}
