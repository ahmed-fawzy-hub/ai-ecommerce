<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (Model $record) => $record->is(auth()->user())),
        ];
    }

    /**
     * is_admin is not fillable, so it is saved here explicitly. An admin cannot change it on their own account.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $isAdmin = Arr::pull($data, 'is_admin');

        if ($record->is(auth()->user())) {
            unset($data['status']);
        }

        $record->update($data);

        if ($isAdmin !== null && ! $record->is(auth()->user())) {
            $record->forceFill(['is_admin' => (bool) $isAdmin])->save();
        }

        return $record;
    }
}
