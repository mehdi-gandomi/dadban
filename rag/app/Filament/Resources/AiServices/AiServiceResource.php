<?php

namespace App\Filament\Resources\AiServices;

use App\Filament\Resources\AiServices\Pages\ManageAiServices;
use App\Models\AiService;
use App\Services\LlmAdminService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AiServiceResource extends Resource
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static ?string $model = AiService::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.services');
    }

    public static function getModelLabel(): string
    {
        return __('ui.nav.services_model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.nav.services_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('ui.ai_services_ai_service_resource.s1'))->required()->maxLength(80),
            Select::make('type')->label(__('ui.ai_services_ai_service_resource.s2'))->required()->options([
                'avalai' => 'AvalAI', 'openai' => 'OpenAI', 'openwebui' => 'Open WebUI',
                'ollama' => 'Ollama', 'custom' => __('ui.bot.custom_service'), 'dify' => 'Dify',
            ])->default('custom')->live(),
            TextInput::make('base_url')->label(__('ui.ai_services_ai_service_resource.base_url'))->url()->maxLength(500)
                ->helperText(__('ui.ai_services_ai_service_resource.s3')),
            TextInput::make('api_key')->label(__('ui.ai_services_ai_service_resource.s4'))->password()->revealable(false)->dehydrated(fn ($state) => filled($state))
                ->helperText(__('ui.ai_services_ai_service_resource.s5')),
            Select::make('knowledge_collection_id')
                ->label(__('ui.ai_services_ai_service_resource.knowledge_collection'))
                ->helperText(__('ui.ai_services_ai_service_resource.knowledge_collection_help'))
                ->placeholder(__('ui.ai_services_ai_service_resource.knowledge_collection_placeholder'))
                ->options(fn (?AiService $record) => $record ? app(LlmAdminService::class)->knowledgeCollections($record) : [])
                ->searchable()->nullable()
                ->visible(fn ($get) => $get('type') === 'openwebui'),
            Toggle::make('enabled')->label(__('ui.ai_services_ai_service_resource.s6'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('ui.ai_services_ai_service_resource.s7'))->searchable(),
            TextColumn::make('type')->label(__('ui.ai_services_ai_service_resource.s2')),
            TextColumn::make('base_url')->label(__('ui.ai_services_ai_service_resource.base_url'))->placeholder(__('ui.ai_services_ai_service_resource.s8')),
            TextColumn::make('key_status')->label(__('ui.ai_services_ai_service_resource.s9'))->state(fn (AiService $r) => $r->api_key ? __('ui.ai_services_ai_service_resource.s10') : __('ui.ai_services_ai_service_resource.s11')),
            IconColumn::make('enabled')->label(__('ui.ai_services_ai_service_resource.s6'))->boolean(),
        ])->recordActions([
            EditAction::make()->label(__('ui.ai_services_ai_service_resource.s12'))->icon(Heroicon::OutlinedPencilSquare),
            Action::make('test')->label(__('ui.ai_services_ai_service_resource.s13'))->icon(Heroicon::OutlinedBolt)->action(function (AiService $record) {
                $result = app(LlmAdminService::class)->modelsForService($record, true);
                Notification::make()->title($result['message'])->body($result['detail'] ?? implode(__('ui.ai_services_ai_service_resource.s14'), array_slice($result['models'], 0, 10)))
                    ->{$result['ok'] ? 'success' : 'danger'}()->send();
            }),
            Action::make('clear_key')->label(__('ui.ai_services_ai_service_resource.s15'))->icon(Heroicon::OutlinedKey)->color('danger')->requiresConfirmation()
                ->action(fn (AiService $record) => $record->update(['api_key' => null])),
            DeleteAction::make()->label(__('ui.ai_services_ai_service_resource.s16'))->icon(Heroicon::OutlinedTrash),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAiServices::route('/')];
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
