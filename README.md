### Installation

1. Open in cmd or terminal app and navigate to this folder
2. Run following commands

```bash
composer install
```

```bash
npm install && npm run build
```

```bash
cp .env.example .env
```

```bash
APP_NAME='POS'
APP_ENV=[env(local/dev/production)]
APP_DEBUG=[true/false]
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost

DB_CONNECTION=
DB_HOST=
DB_PORT=
DB_DATABASE=
DB_USERNAME=[username_database]
DB_PASSWORD=[password_database]
```

```bash
php artisan key:generate
```

```bash
php artisan migrate --seed
```

```bash
php artisan storage:link
```

### Menambah Menu / Fitur Baru

Semua permission disimpan di tabel `permissions` (Spatie) dan dibaca langsung dari database. **Jangan membuat policy baru atau katalog permission hardcode.** Cek permission di kode cukup memakai:

```php
use App\Support\Access;

Access::can('barang.viewAny');
```

#### 1. Menambah menu Resource CRUD baru (paling umum)

1. Buat model/migrasi (jika butuh tabel baru) dan resource Filament di `app/Filament/Resources/`.
2. Resource **wajib** extends `App\Filament\Resources\BaseResource`, bukan `Filament\Resources\Resource`.

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LaporanHarianResource\Pages;
use App\Models\LaporanHarian;
use Filament\Forms\Form;
use Filament\Tables\Table;

class LaporanHarianResource extends BaseResource
{
    protected static ?string $model = LaporanHarian::class;
    protected static ?string $navigationGroup = 'Laporan';
    protected static ?string $navigationLabel = 'Laporan Harian';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form { /* ... */ }
    public static function table(Table $table): Table { /* ... */ }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLaporanHarians::route('/'),
            'create' => Pages\CreateLaporanHarian::route('/create'),
            'edit' => Pages\EditLaporanHarian::route('/{record}/edit'),
        ];
    }
}
```

3. Prefix permission dihitung otomatis dari nama model dengan `Str::kebab(class_basename($model))`.
   - `Barang` -> `barang`
   - `JenisPengeluaran` -> `jenis-pengeluaran`
   - `LaporanHarian` -> `laporan-harian`

4. `BaseResource` otomatis mengecek permission standar berikut:

| Menu / Aksi | Permission yang dicek |
|---|---|
| Menu tampil & halaman list | `{prefix}.viewAny` |
| Lihat detail/detail modal | `{prefix}.view` |
| Tambah | `{prefix}.create` |
| Ubah | `{prefix}.update` |
| Hapus | `{prefix}.delete` |
| Pulihkan data terhapus | `{prefix}.restore` |
| Hapus permanen | `{prefix}.forceDelete` |

5. Buat permission yang dibutuhkan lewat menu **Manajemen -> Permission** (butuh permission `permission.manage`) dengan format `prefix.aksi`, misalnya:
   - `laporan-harian.viewAny`
   - `laporan-harian.view`
   - `laporan-harian.create`
   - `laporan-harian.update`
   - `laporan-harian.delete`

   Minimal `{prefix}.viewAny` harus ada dan dicentang agar menu resource muncul di sidebar.

6. Centang permission tersebut di role yang berhak lewat menu **Manajemen -> Role** (butuh `role.manage`). User juga tetap membutuhkan `panel.access` agar bisa masuk panel. Permission user adalah gabungan (union) dari semua role-nya.

7. Jika ingin permission ikut terbuat saat fresh install/seeder, tambahkan namanya di `RolePermissionSeeder::INITIAL_PERMISSIONS`. Setelah itu jalankan:

```bash
php artisan db:seed --class=RolePermissionSeeder --force
php artisan permission:cache-reset
```

> `permission:cache-reset` hanya wajib jika permission diubah lewat SQL mentah. Perubahan lewat UI/Eloquent sudah otomatis mereset cache Spatie.

#### 2. Menambah halaman menu custom (bukan Resource)

1. Buat halaman Filament di `app/Filament/Pages/`, lalu implementasikan `canAccess()` memakai `Access::can()`:

```php
public static function canAccess(): bool
{
    return Access::can('laporan.view');
}
```

2. Set `$navigationGroup`, `$navigationLabel`, `$navigationIcon`, `$navigationSort`, dan `$view` seperti halaman Filament biasa.
3. Tambahkan permission `laporan.view` lewat menu **Manajemen -> Permission**, lalu assign ke role. Menu halaman hanya muncul jika `canAccess()` bernilai `true`.

#### 3. Menambah tombol/aksi custom di menu yang sudah ada

Tombol/aksi custom tidak otomatis mendapat cek permission dari `BaseResource`. Tambahkan pengecekan eksplisit di aksinya memakai prefix model:

```php
use App\Support\Access;

Tables\Actions\Action::make('download')
    ->label('Download')
    ->visible(fn (): bool => Access::can('barang.download'))
    ->authorize(fn (): bool => Access::can('barang.download'))
    ->action(function ($record) {
        // Untuk aksi berisiko, cek ulang juga di server:
        abort_unless(Access::can('barang.download'), 403);

        // ...
    });
```

Lalu:
1. Buat permission `barang.download` lewat **Manajemen -> Permission** (tidak perlu edit policy/katalog/method `canDownload`).
2. Assign permission tersebut ke role lewat **Manajemen -> Role**.
3. Selama nama permission di kode dan di database sama persis, aksi langsung mengikuti role.

#### 4. Menambah route/controller custom

Lindungi route dengan middleware permission:

```php
Route::get('/laporan/cetak', LaporanController::class)
    ->middleware(['auth', 'can:laporan.cetak'])
    ->name('laporan.cetak');
```

Atau cek di controller/component:

```php
abort_unless(Access::can('laporan.cetak'), 403);
```

Jangan lupa buat permission `laporan.cetak` lewat menu **Manajemen -> Permission** dan assign ke role.

#### 5. Jika butuh grup menu baru

Jika resource/halaman memakai `$navigationGroup` yang belum pernah ada, daftarkan urutannya di `navigationGroups()` pada `app/Providers/Filament/AdminPanelProvider.php`.

### Copyright

(c)dianarifr 2026