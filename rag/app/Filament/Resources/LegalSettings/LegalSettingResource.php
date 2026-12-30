<?php

namespace App\Filament\Resources\LegalSettings;

use App\Filament\Resources\LegalSettings\Pages\EditLegalSetting;
use App\Filament\Resources\LegalSettings\Pages\ManageLegalSettings;
use App\Filament\Resources\LegalSettings\RelationManagers\SourcesRelationManager;
use App\Models\AiService;
use App\Models\LegalSetting;
use App\Services\LlmAdminService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LegalSettingResource extends Resource
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    protected static ?string $model = LegalSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 0;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function getModelLabel(): string
    {
        return __('ui.nav.bots_model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.nav.bots_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('ui.legal_settings_legal_setting_resource.s1'))->required()->maxLength(60),
            ColorPicker::make('color')->label(__('ui.legal_settings_legal_setting_resource.s2'))->default('#18564c')->required()->rules(['regex:/^#[a-f0-9]{6}$/iD']),
            TextInput::make('welcome')->label(__('ui.legal_settings_legal_setting_resource.s3'))->default(__('ui.legal_settings_legal_setting_resource.s4'))->helperText(__('ui.legal_settings_legal_setting_resource.s5'))->required()->maxLength(250)->columnSpanFull(),
            Select::make('provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => __('ui.bot.custom_service'), 'openwebui' => 'Open WebUI', 'dify' => 'Dify', 'ollama' => __('ui.legal_settings_legal_setting_resource.s8')])->label(__('ui.legal_settings_legal_setting_resource.s9'))->default('avalai')->required()->live()
                ->afterStateUpdated(fn (Set $set, $state) => $state === 'custom' ? null : $set('chat_service_id', null)),
            Select::make('chat_service_id')->label(__('ui.legal_settings_legal_setting_resource.s6'))->options(fn () => AiService::where('enabled', true)->pluck('name', 'id'))->searchable()->live()
                ->visible(fn (Get $get): bool => $get('provider') === 'custom')
                ->helperText(__('ui.legal_settings_legal_setting_resource.s7')),
            self::modelSelect('model', 'provider', __('ui.legal_settings_legal_setting_resource.s10'), __('ui.legal_settings_legal_setting_resource.s11')),
            Textarea::make('instructions')->label(__('ui.legal_settings_legal_setting_resource.s12'))->helperText(__('ui.legal_settings_legal_setting_resource.s33'))->placeholder(__('ui.legal_settings_legal_setting_resource.s34'))->rows(4)->maxLength(3000)->columnSpanFull(),
            Toggle::make('show_sources')->label(__('ui.muchat.show_sources'))->helperText(__('ui.muchat.show_sources_help'))->default(true),
            Toggle::make('external_search')->label(__('ui.muchat.external_search'))->helperText(__('ui.muchat.external_search_help'))->default(true),
            Toggle::make('stream')->label(__('ui.legal_settings_legal_setting_resource.s13'))->default(false),
            Select::make('embedding_provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => __('ui.bot.custom_service'), 'ollama' => __('ui.legal_settings_legal_setting_resource.s8')])->label(__('ui.legal_settings_legal_setting_resource.s15'))->default('avalai')->required()->live()
                ->afterStateUpdated(fn (Set $set, $state) => $state === 'custom' ? null : $set('embedding_service_id', null)),
            Select::make('embedding_service_id')->label(__('ui.legal_settings_legal_setting_resource.s14'))->options(fn () => AiService::where('enabled', true)->pluck('name', 'id'))->searchable()->live()
                ->visible(fn (Get $get): bool => $get('embedding_provider') === 'custom'),
            self::modelSelect('embedding_model', 'embedding_provider', __('ui.legal_settings_legal_setting_resource.s16'), __('ui.legal_settings_legal_setting_resource.s17')),
            Select::make('vision_provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => __('ui.bot.custom_service'), 'openwebui' => 'Open WebUI', 'ollama' => __('ui.legal_settings_legal_setting_resource.s8')])->label(__('media.vision_provider'))->default('avalai')->live()
                ->afterStateUpdated(fn (Set $set, $state) => $state === 'custom' ? null : $set('vision_service_id', null)),
            Select::make('vision_service_id')->label(__('ui.legal_settings_legal_setting_resource.s6'))->options(fn () => AiService::where('enabled', true)->pluck('name', 'id'))->searchable()->live()
                ->visible(fn (Get $get): bool => $get('vision_provider') === 'custom'),
            self::modelSelect('vision_model', 'vision_provider', __('media.vision_model'), __('media.vision_model_help').' '.__('media.preset_note').' '.__('media.vision_local_warn')),
            TextInput::make('business_name')->label(__('media.business_name'))->maxLength(120),
            TextInput::make('support_phone')->label(__('media.support_phone'))->maxLength(60),
            Toggle::make('access_qa')->label(__('media.access_qa'))->helperText(__('media.access_help'))->default(false),
            Toggle::make('access_articles')->label(__('media.access_articles'))->default(false),
            Toggle::make('access_tutorials')->label(__('media.access_tutorials'))->default(false),
            Toggle::make('access_knowledge')->label(__('media.access_knowledge'))->default(true),
            TextInput::make('access_categories')->label(__('media.access_categories'))->maxLength(500)->columnSpanFull(),
            Textarea::make('origins')->label(__('ui.desk.s39'))->helperText(__('ui.desk.s40'))->placeholder('https://example.com')->rows(2)->maxLength(2000)->columnSpanFull(),
            Toggle::make('enabled')->label(__('ui.legal_settings_legal_setting_resource.s18'))->default(true),
            Toggle::make('dadras')->label(__('ui.legal_settings_legal_setting_resource.s19'))->default(false),
        ]);
    }

    /** Searchable model picker fed live from the provider API, with manual entry kept. */
    private static function modelSelect(string $field, string $providerField, string $label, string $help): Select
    {
        return Select::make($field)->label($label)->searchable()->native(false)
            ->placeholder(__('ui.legal_settings_legal_setting_resource.s20'))
            ->options(function (Get $get) use ($field, $providerField): array {
                $serviceId = $get(str_replace('_provider', '_service_id', $providerField) === $providerField ? 'chat_service_id' : str_replace('_provider', '_service_id', $providerField));
                $service = ($serviceId && $get($providerField) === 'custom') ? AiService::find($serviceId) : null;
                $result = $service ? app(LlmAdminService::class)->modelsForService($service) : app(LlmAdminService::class)->models((string) ($get($providerField) ?: 'avalai'));
                $isEmbeddingField = $field === 'embedding_model';
                $models = collect($result['models'])->filter(fn (string $id) => LlmAdminService::isEmbeddingModel($id) === $isEmbeddingField);
                if ($models->isEmpty()) {
                    $models = collect($result['models']);
                }
                $options = $models->mapWithKeys(fn (string $id) => [$id => LlmAdminService::isEmbeddingModel($id) ? $id.' (embedding)' : $id])->all();
                $current = $get($field);
                if (is_string($current) && $current !== '' && ! isset($options[$current])) {
                    $options = [$current => $current] + $options;
                }

                return $options;
            })
            ->helperText(function (Get $get) use ($field, $providerField, $help): string {
                $result = app(LlmAdminService::class)->models((string) ($get($providerField) ?: 'avalai'));
                $current = (string) ($get($field) ?? '');
                $warning = ($field === 'embedding_model' && $current !== '' && ! LlmAdminService::isEmbeddingModel($current))
                    ? ' '.__('ui.legal_settings_legal_setting_resource.s32') : '';

                return ($result['ok'] ? $help.' ('.$result['message'].')' : $help.' '.$result['message'].($result['detail'] ? __('ui.legal_settings_legal_setting_resource.s21').$result['detail'] : '')).$warning;
            })
            ->createOptionForm([TextInput::make('name')->label(__('ui.legal_settings_legal_setting_resource.s22'))->required()->maxLength(120)])
            ->createOptionUsing(fn (array $data): string => trim((string) $data['name']));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('ui.legal_settings_legal_setting_resource.s23'))->searchable(),
            TextColumn::make('provider')->label(__('ui.legal_settings_legal_setting_resource.s24')),
            TextColumn::make('model')->label(__('ui.legal_settings_legal_setting_resource.s25'))->placeholder(__('ui.legal_settings_legal_setting_resource.s26')),
            IconColumn::make('enabled')->label(__('ui.legal_settings_legal_setting_resource.s18'))->boolean(),
        ])->recordActions([
            EditAction::make()->label(__('ui.legal_settings_legal_setting_resource.s27'))->icon(Heroicon::OutlinedPencilSquare),
            Action::make('inbox')->label(__('ui.legal_settings_legal_setting_resource.s28'))->icon(Heroicon::OutlinedInbox)->color('success')->url(fn (LegalSetting $record) => url('/admin/inbox-management').'?bot='.$record->id),
            Action::make('embed')->label(__('ui.legal_settings_legal_setting_resource.s30'))->icon(Heroicon::OutlinedCodeBracket)->color('warning')->url(fn (LegalSetting $record) => url('/admin/embed-management').'?bot='.$record->id),
            Action::make('sources')->label(__('ui.legal_settings_legal_setting_resource.s31'))->icon(Heroicon::OutlinedBookOpen)->color('info')->url(fn (LegalSetting $record) => url('/admin/knowledge-management').'?bot='.$record->id),
        ]);
    }

    public static function getRelations(): array
    {
        return [SourcesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLegalSettings::route('/'),
            'edit' => EditLegalSetting::route('/{record}/edit'),
        ];
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }
}
