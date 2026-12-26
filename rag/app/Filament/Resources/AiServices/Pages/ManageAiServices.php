<?php
namespace App\Filament\Resources\AiServices\Pages;
use App\Filament\Resources\AiServices\AiServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
class ManageAiServices extends ManageRecords {
    protected static string $resource = AiServiceResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()->label(__('ui.ai_services_manage_ai_services.s1'))]; }
}
