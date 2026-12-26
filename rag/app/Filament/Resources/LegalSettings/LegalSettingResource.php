<?php

namespace App\Filament\Resources\LegalSettings;

use App\Filament\Resources\LegalSettings\Pages\EditLegalSetting;
use App\Filament\Resources\LegalSettings\Pages\ManageLegalSettings;
use App\Filament\Resources\LegalSettings\RelationManagers\SourcesRelationManager;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LegalSettingResource extends Resource
{
    protected static ?string $model = LegalSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 0;

    protected static ?string $modelLabel = 'ربات';

    protected static ?string $pluralModelLabel = 'ربات‌ها';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام ربات')->required()->maxLength(60),
            ColorPicker::make('color')->label('رنگ ویجت')->default('#18564c')->required()->rules(['regex:/^#[a-f0-9]{6}$/iD']),
            TextInput::make('welcome')->label('پیام خوشامد')->default('سلام، من ربات پاسخگوی دادبان هستم. سؤالتان را بپرسید.')->helperText('متنی که هنگام باز شدن ویجت به کاربر نشان داده می‌شود؛ برای هر ربات جداگانه قابل تنظیم است.')->required()->maxLength(250)->columnSpanFull(),
            Select::make('chat_service_id')->label('سرویس چت (از منوی سرویس‌ها)')->options(fn () => \App\Models\AiService::where('enabled', true)->pluck('name', 'id'))->searchable()->live()->helperText('اگر سرویس انتخاب شود، مدل‌ها از همان سرویس خوانده می‌شوند.'),
            Select::make('provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => 'OpenAI Compatible', 'openwebui' => 'Open WebUI', 'dify' => 'Dify', 'ollama' => 'Ollama محلی'])->label('ارائه‌دهنده')->default('avalai')->required()->live(),
            self::modelSelect('model', 'provider', 'مدل چت', 'مدل چت را از فهرست API انتخاب کنید؛ اگر در فهرست نبود با «افزودن» دستی وارد کنید.'),
            Textarea::make('instructions')->label('دستور پاسخ‌گویی')->maxLength(3000)->columnSpanFull(),
            Toggle::make('stream')->label('پاسخ تدریجی (Stream)')->default(false),
            Select::make('embedding_service_id')->label('سرویس بردارسازی (از منوی سرویس‌ها)')->options(fn () => \App\Models\AiService::where('enabled', true)->pluck('name', 'id'))->searchable()->live(),
            Select::make('embedding_provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => 'OpenAI Compatible', 'ollama' => 'Ollama محلی'])->label('سرویس بردارسازی')->default('avalai')->required()->live(),
            self::modelSelect('embedding_model', 'embedding_provider', 'مدل بردارسازی (embedding)', '⚠ اگر مدل embedding انتخاب نشود جست‌وجوی برداری خاموش است و منابع embed نمی‌شوند. مدل‌های دارای embed در نامشان مشخص شده‌اند؛ اگر مدلتان در فهرست نبود با «افزودن» دستی وارد کنید.'),
            Toggle::make('enabled')->label('فعال')->default(true),
            Toggle::make('dadras')->label('جست‌وجوی حقوقی دادرس')->default(false),
        ]);
    }

    /** Searchable model picker fed live from the provider API, with manual entry kept. */
    private static function modelSelect(string $field, string $providerField, string $label, string $help): Select
    {
        return Select::make($field)->label($label)->searchable()->native(false)
            ->placeholder('از فهرست مدل‌های API انتخاب کنید')
            ->options(function (Get $get) use ($field, $providerField): array {
                $serviceId = $get(str_replace('_provider', '_service_id', $providerField) === $providerField ? 'chat_service_id' : str_replace('_provider', '_service_id', $providerField));
                $service = $serviceId ? \App\Models\AiService::find($serviceId) : null;
                $result = $service ? app(LlmAdminService::class)->modelsForService($service) : app(LlmAdminService::class)->models((string) ($get($providerField) ?: 'avalai'));
                $options = collect($result['models'])->mapWithKeys(fn (string $id) => [$id => str_contains(strtolower($id), 'embed') ? $id.' (embedding)' : $id])->all();
                $current = $get($field);
                if (is_string($current) && $current !== '' && ! isset($options[$current])) {
                    $options = [$current => $current] + $options;
                }

                return $options;
            })
            ->helperText(function (Get $get) use ($providerField, $help): string {
                $result = app(LlmAdminService::class)->models((string) ($get($providerField) ?: 'avalai'));

                return $result['ok'] ? $help.' ('.$result['message'].')' : $help.' '.$result['message'].($result['detail'] ? ' جزئیات فنی: '.$result['detail'] : '');
            })
            ->createOptionForm([TextInput::make('name')->label('نام مدل (دستی)')->required()->maxLength(120)])
            ->createOptionUsing(fn (array $data): string => trim((string) $data['name']));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('ربات')->searchable(),
            TextColumn::make('provider')->label('سرویس'),
            TextColumn::make('model')->label('مدل')->placeholder('جست‌وجو'),
            IconColumn::make('enabled')->label('فعال')->boolean(),
        ])->recordActions([
            EditAction::make()->label('ویرایش'),
            ...collect(['inbox' => 'گفتگوها', 'settings' => 'تنظیمات', 'embed' => 'نصب'])->map(fn ($label, $tab) => Action::make($tab)->label($label)->url(fn (LegalSetting $record) => url('/admin/workspace').'?bot='.$record->id.'&tab='.$tab))->values()->all(),
            Action::make('sources')->label('منابع')->url(fn (LegalSetting $record) => url('/admin/knowledge-management').'?bot='.$record->id),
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
}
