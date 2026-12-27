<?php
namespace App\Filament\Resources\AiServices\Pages;
use App\Filament\Resources\AiServices\AiServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
class ManageAiServices extends ManageRecords {
    protected static string $resource = AiServiceResource::class;
    protected function getHeaderActions(): array { return [
        \Filament\Actions\Action::make('llm_providers')->label(__('ui.nav.llm'))->icon(\Filament\Support\Icons\Heroicon::OutlinedCpuChip)->color('info')->url(url('/admin/llm-management')),
        CreateAction::make()->label(__('ui.ai_services_manage_ai_services.s1'))->icon(\Filament\Support\Icons\Heroicon::OutlinedPlus),
    ]; }
}
