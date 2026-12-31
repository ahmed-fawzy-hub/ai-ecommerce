<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * is_admin is not fillable (so the website's sign-up form can never set it), so it is saved here explicitly.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $isAdmin = (bool) Arr::pull($data, 'is_admin', false);

        $record = static::getModel()::create($data);
        $record->forceFill(['is_admin' => $isAdmin])->save();

        return $record;
    }
}
