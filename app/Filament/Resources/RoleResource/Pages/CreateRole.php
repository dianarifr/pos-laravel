<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $permissions = $data['permission_names'] ?? [];
        unset($data['permission_names']);
        $data['guard_name'] = 'web';

        $record = parent::handleRecordCreation($data);
        $record->syncPermissions($permissions);

        return $record;
    }
}
