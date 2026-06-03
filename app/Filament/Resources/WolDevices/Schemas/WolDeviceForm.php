<?php

namespace App\Filament\Resources\WolDevices\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WolDeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('设备名称')
                    ->required(),
                TextInput::make('mac_address')->label('MAC地址')
                    ->required(),
                TextInput::make('broadcast_address')->label('广播地址')
                    ->required(),
                Toggle::make('status')->label('状态')
                    ->required(),
                TextInput::make('bemfa_topic')->label('巴法云Topic')
                    ->required(),
            ]);
    }
}
