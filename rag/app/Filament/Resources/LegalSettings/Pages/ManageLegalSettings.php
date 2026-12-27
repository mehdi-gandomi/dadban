<?php

namespace App\Filament\Resources\LegalSettings\Pages;

use App\Filament\Resources\LegalSettings\LegalSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLegalSettings extends ManageRecords
{
    protected static string $resource = LegalSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('wizard')->label(__('ui.muchat.wizard'))->icon(\Filament\Support\Icons\Heroicon::OutlinedSparkles)->color('info')->url(url('/admin/bot-wizard')),
            CreateAction::make()->icon(\Filament\Support\Icons\Heroicon::OutlinedPlus),
        ];
    }
}
