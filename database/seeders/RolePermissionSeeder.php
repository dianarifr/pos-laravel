<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const INITIAL_PERMISSIONS = [
        'panel.access',
        'dashboard.view',
        'dashboard.filter',
        'kasir.access',
        'barang.viewAny',
        'barang.view',
        'barang.create',
        'barang.update',
        'barang.delete',
        'barang.restore',
        'kategori.viewAny',
        'kategori.view',
        'kategori.create',
        'kategori.update',
        'kategori.delete',
        'unit.viewAny',
        'unit.view',
        'unit.create',
        'unit.update',
        'unit.delete',
        'customer.viewAny',
        'customer.view',
        'customer.create',
        'customer.update',
        'customer.delete',
        'customer.restore',
        'supplier.viewAny',
        'supplier.view',
        'supplier.create',
        'supplier.update',
        'supplier.delete',
        'supplier.restore',
        'jenis-pengeluaran.viewAny',
        'jenis-pengeluaran.view',
        'jenis-pengeluaran.create',
        'jenis-pengeluaran.update',
        'jenis-pengeluaran.delete',
        'pembelian.viewAny',
        'pembelian.view',
        'pembelian.create',
        'pembelian.void',
        'pembelian.export',
        'penjualan.viewAny',
        'penjualan.view',
        'penjualan.cetak',
        'penjualan.export',
        'penjualan.pelunasan',
        'penjualan.void',
        'pengeluaran.viewAny',
        'pengeluaran.view',
        'pengeluaran.create',
        'pengeluaran.update',
        'pengeluaran.delete',
        'pengeluaran.export',
        'stok-opname.viewAny',
        'stok-opname.view',
        'stok-opname.create',
        'stok-opname.update',
        'stok-opname.delete',
        'stok-opname.validate',
        'stok-opname.rollback',
        'stok-log.viewAny',
        'user.viewAny',
        'user.view',
        'user.create',
        'user.update',
        'user.delete',
        'user.restore',
        'user.forceDelete',
        'role.manage',
        'permission.manage',
        'settings.manage',
    ];

    public const ADMIN_DEFAULT_PERMISSIONS = [
        'panel.access',
        'kasir.access',
        'penjualan.viewAny',
        'penjualan.view',
        'penjualan.cetak',
        'penjualan.export',
        'penjualan.pelunasan',
        'pengeluaran.viewAny',
        'pengeluaran.view',
        'pengeluaran.create',
        'pengeluaran.update',
        'pengeluaran.delete',
        'pengeluaran.export',
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $guard = 'web';

        foreach (self::INITIAL_PERMISSIONS as $name) {
            Permission::findOrCreate($name, $guard);
        }

        $ownerRole = Role::findOrCreate('Owner', $guard);
        $adminRole = Role::findOrCreate('Admin', $guard);

        if (! $ownerRole->permissions()->exists()) {
            $ownerRole->givePermissionTo(
                Permission::query()->where('guard_name', $guard)->get()
            );
        }

        if (! $adminRole->permissions()->exists()) {
            $adminRole->givePermissionTo(
                Permission::query()
                    ->where('guard_name', $guard)
                    ->whereIn('name', self::ADMIN_DEFAULT_PERMISSIONS)
                    ->get()
            );
        }

        $registrar->forgetCachedPermissions();
    }
}
