<?php

namespace App\Filament\Resources\WolDevices\Pages;

use App\Filament\Resources\WolDevices\WolDeviceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWolDevice extends EditRecord
{
    protected static string $resource = WolDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
