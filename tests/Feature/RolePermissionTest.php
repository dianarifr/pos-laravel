<?php

namespace Tests\Feature;

use App\Enums\StatusPenjualan;
use App\Filament\Resources\BarangResource;
use App\Filament\Resources\KategoriResource;
use App\Filament\Resources\PermissionResource;
use App\Filament\Resources\PermissionResource\Pages\CreatePermission;
use App\Filament\Resources\RoleResource;
use App\Filament\Resources\StokOpnameResource;
use App\Models\Barang;
use App\Models\JenisPengeluaran;
use App\Models\Penjualan;
use App\Models\StokOpname;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function userWithRole(string $roleName, array $permissions): User
    {
        $role = Role::findOrCreate($roleName, 'web');

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role->givePermissionTo($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user->fresh();
    }

    public function test_seeder_memberi_permission_default_owner_dan_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $owner = Role::findByName('Owner', 'web');
        $admin = Role::findByName('Admin', 'web');

        $this->assertCount(count(RolePermissionSeeder::INITIAL_PERMISSIONS), $owner->permissions);
        $this->assertEqualsCanonicalizing(
            RolePermissionSeeder::ADMIN_DEFAULT_PERMISSIONS,
            $admin->permissions->pluck('name')->all()
        );
        $this->assertDatabaseHas('permissions', ['name' => 'permission.manage', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'role.manage', 'guard_name' => 'web']);
    }

    public function test_role_baru_dari_database_menentukan_menu_dan_akses_panel(): void
    {
        $user = $this->userWithRole('Manajer Gudang', [
            'panel.access',
            'barang.viewAny',
            'barang.view',
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue(Access::can('barang.viewAny'));
        $this->assertTrue(BarangResource::canViewAny());
        $this->assertTrue(BarangResource::canView(new Barang));
        $this->assertFalse(BarangResource::canCreate());
        $this->assertFalse(KategoriResource::canViewAny());
        $this->assertFalse(RoleResource::canViewAny());
        $this->assertFalse(PermissionResource::canViewAny());
    }

    public function test_role_tanpa_panel_access_tidak_bisa_masuk_panel(): void
    {
        $user = $this->userWithRole('Operator Kasir', ['kasir.access']);

        $this->assertFalse($user->checkPermissionTo('panel.access'));
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_permission_baru_dari_database_langsung_dikenali_tanpa_perubahan_kode(): void
    {
        $user = $this->userWithRole('Manajer Gudang', [
            'panel.access',
            'barang.restore',
            'barang.download',
        ]);

        Permission::create(['name' => 'laporan.export_pdf', 'guard_name' => 'web']);
        $user->roles->first()->givePermissionTo('laporan.export_pdf');
        $user->givePermissionTo('laporan.export_pdf');

        $this->actingAs($user->fresh());

        $this->assertTrue(Access::can('barang.restore'));
        $this->assertTrue(Access::can('barang.download'));
        $this->assertTrue(Access::can('laporan.export_pdf'));
        $this->assertTrue(BarangResource::canRestore(new Barang));

        $options = RoleResource::permissionOptions();
        $this->assertArrayHasKey('barang.download', $options);
        $this->assertArrayHasKey('laporan.export_pdf', $options);

        $this->assertSame('jenis-pengeluaran', Access::prefixFor(JenisPengeluaran::class));
        $this->assertSame('stok-opname', Access::prefixFor(StokOpname::class));
    }

    public function test_permission_custom_penjualan_dan_pembelian_berbasis_role(): void
    {
        $user = $this->userWithRole('Auditor', [
            'panel.access',
            'penjualan.viewAny',
            'penjualan.view',
            'penjualan.pelunasan',
            'penjualan.export',
            'pembelian.export',
        ]);

        $this->actingAs($user);

        $this->assertTrue(Access::can('penjualan.pelunasan'));
        $this->assertTrue(Access::can('penjualan.export'));
        $this->assertTrue(Access::can('pembelian.export'));
        $this->assertFalse(Access::can('penjualan.void'));
        $this->assertFalse(Access::can('penjualan.cetak'));
        $this->assertFalse(Access::can('pembelian.void'));

        Permission::findOrCreate('penjualan.void', 'web');
        $user->givePermissionTo('penjualan.void');
        $this->actingAs($user->fresh());

        $this->assertTrue(Access::can('penjualan.void'));
    }

    public function test_stok_opname_mengikuti_permission_dan_status_draft(): void
    {
        $user = $this->userWithRole('Petugas Inventori', [
            'stok-opname.viewAny',
            'stok-opname.update',
            'stok-opname.delete',
            'stok-opname.validate',
            'stok-opname.rollback',
        ]);

        $this->actingAs($user);

        $draft = new StokOpname(['status' => StokOpname::STATUS_DRAFT]);
        $validated = new StokOpname(['status' => StokOpname::STATUS_VALIDATED]);

        $this->assertTrue(StokOpnameResource::canViewAny());
        $this->assertTrue(StokOpnameResource::canEdit($draft));
        $this->assertFalse(StokOpnameResource::canEdit($validated));
        $this->assertTrue(StokOpnameResource::canDelete($draft));
        $this->assertFalse(StokOpnameResource::canDelete($validated));
        $this->assertTrue(Access::can('stok-opname.validate'));
        $this->assertTrue(Access::can('stok-opname.rollback'));
    }

    public function test_route_kasir_dilindungi_permission_kasir_access(): void
    {
        $noAccess = $this->userWithRole('Tanpa Kasir', ['panel.access']);
        $this->actingAs($noAccess)
            ->get('/kasir')
            ->assertForbidden();

        $withAccess = $this->userWithRole('Boleh Kasir', ['panel.access', 'kasir.access']);
        $this->actingAs($withAccess)
            ->get('/kasir')
            ->assertOk();
    }

    public function test_route_cetak_penjualan_dilindungi_permission_penjualan_cetak(): void
    {
        $kasir = $this->userWithRole('Tanpa Cetak', ['panel.access']);
        $penjualan = Penjualan::create([
            'user_id' => $kasir->id,
            'no_faktur' => 'TEST-PRINT-001',
            'total_harga' => 10000,
            'nominal_bayar' => 10000,
            'sisa_bayar' => 0,
            'status' => StatusPenjualan::Lunas,
            'tanggal' => now(),
        ]);

        $this->actingAs($kasir)
            ->get(route('penjualan.print', $penjualan))
            ->assertForbidden();

        $withPrint = $this->userWithRole('Boleh Cetak', ['panel.access', 'penjualan.cetak']);
        $this->actingAs($withPrint)
            ->get(route('penjualan.print', $penjualan))
            ->assertOk();
    }

    public function test_role_resource_hanya_bisa_diakses_pemilik_permission_role_manage(): void
    {
        $biasa = $this->userWithRole('User Biasa', ['panel.access', 'user.viewAny']);
        $manager = $this->userWithRole('Pengelola Role', ['panel.access', 'role.manage']);

        $this->actingAs($biasa);
        $this->assertFalse(RoleResource::canViewAny());

        $this->actingAs($manager);
        $this->assertTrue(RoleResource::canViewAny());
    }

    public function test_permission_resource_hanya_bisa_diakses_pemilik_permission_permission_manage(): void
    {
        $biasa = $this->userWithRole('User Biasa', ['panel.access', 'role.manage']);
        $manager = $this->userWithRole('Pengelola Permission', ['panel.access', 'permission.manage']);

        $this->actingAs($biasa);
        $this->assertFalse(PermissionResource::canViewAny());

        $this->actingAs($manager);
        $this->assertTrue(PermissionResource::canViewAny());
    }

    public function test_halaman_permission_dapat_membuat_permission_baru(): void
    {
        $manager = $this->userWithRole('Pengelola Permission', ['panel.access', 'permission.manage']);

        $this->actingAs($manager);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreatePermission::class)
            ->fillForm(['name' => 'barang.download'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('permissions', [
            'name' => 'barang.download',
            'guard_name' => 'web',
        ]);
    }
}
