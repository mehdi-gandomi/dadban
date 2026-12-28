<?php

namespace App\Filament\Resources\LegalSettings\Pages;

use App\Filament\Resources\LegalSettings\LegalSettingResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageLegalSettings extends ManageRecords
{
    protected static string $resource = LegalSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('wizard')->label(__('ui.muchat.wizard'))->icon(Heroicon::OutlinedSparkles)->color('info')->url(url('/admin/bot-wizard')),
            CreateAction::make()->mutateDataUsing(fn (array $data): array => array_merge($data, [
                'organization_id' => auth()->user()->ensureOrganization()->id,
            ]))->icon(Heroicon::OutlinedPlus),
        ];
    }
}
