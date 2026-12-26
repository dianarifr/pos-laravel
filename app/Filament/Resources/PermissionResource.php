<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PermissionResource\Pages;
use App\Support\Access;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;

class PermissionResource extends BaseResource
{
    protected static ?string $model = Permission::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Manajemen';

    protected static ?string $navigationLabel = 'Permission';

    protected static ?string $modelLabel = 'Permission';

    protected static ?string $pluralModelLabel = 'Permission';

    protected static ?string $slug = 'permission';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return Access::can('permission.manage');
    }

    public static function canView(Model $record): bool
    {
        return Access::can('permission.manage');
    }

    public static function canCreate(): bool
    {
        return Access::can('permission.manage');
    }

    public static function canEdit(Model $record): bool
    {
        return Access::can('permission.manage');
    }

    public static function canDelete(Model $record): bool
    {
        return Access::can('permission.manage');
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guard_name', 'web');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Hidden::make('guard_name')
                ->default('web')
                ->required(),

            Forms\Components\TextInput::make('name')
                ->label('Nama Permission')
                ->required()
                ->maxLength(255)
                ->regex('/^[a-z0-9_]+(?:\.[A-Za-z0-9_]+)+$/')
                ->validationMessages([
                    'regex' => 'Format permission harus prefix.aksi, contoh: barang.export atau barang.viewAny.',
                ])
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn ($rule) => $rule->where('guard_name', 'web'),
                )
                ->helperText('Contoh: barang.export, laporan.view, penjualan.cetak_pdf'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Permission')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('group')
                    ->label('Grup')
                    ->getStateUsing(fn (Permission $record): string => str($record->name)->before('.')->toString())
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('roles_count')
                    ->label('Jumlah Role')
                    ->counts('roles')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(
                        fn (Permission $record): bool => $record->roles()->doesntExist()
                            && $record->users()->doesntExist()
                    ),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPermissions::route('/'),
            'create' => Pages\CreatePermission::route('/create'),
            'edit' => Pages\EditPermission::route('/{record}/edit'),
        ];
    }
}
