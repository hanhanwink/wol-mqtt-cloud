<?php

namespace App\Filament\Resources\WolDevices\Pages;

use App\Filament\Resources\WolDevices\WolDeviceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWolDevices extends ListRecords
{
    protected static string $resource = WolDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
