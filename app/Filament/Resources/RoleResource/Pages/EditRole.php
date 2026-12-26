<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['permission_names'] = $this->record->permissions()->pluck('name')->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $permissions = $data['permission_names'] ?? [];
        unset($data['permission_names']);

        $record = parent::handleRecordUpdate($record, $data);
        $record->syncPermissions($permissions);

        return $record;
    }
}
