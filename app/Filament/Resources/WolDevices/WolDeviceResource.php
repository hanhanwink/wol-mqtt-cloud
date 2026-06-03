<?php

namespace App\Filament\Resources\WolDevices;

use App\Filament\Resources\WolDevices\Pages\CreateWolDevice;
use App\Filament\Resources\WolDevices\Pages\EditWolDevice;
use App\Filament\Resources\WolDevices\Pages\ListWolDevices;
use App\Filament\Resources\WolDevices\Schemas\WolDeviceForm;
use App\Filament\Resources\WolDevices\Tables\WolDevicesTable;
use App\Models\WolDevice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WolDeviceResource extends Resource
{
    protected static ?string $model = WolDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Wol Device';

    public static function form(Schema $schema): Schema
    {
        return WolDeviceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WolDevicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWolDevices::route('/'),
            'create' => CreateWolDevice::route('/create'),
            'edit' => EditWolDevice::route('/{record}/edit'),
        ];
    }
}
