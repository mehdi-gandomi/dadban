<?php

namespace App\Filament\Resources\LegalSettings;

use App\Filament\Resources\LegalSettings\Pages\ManageLegalSettings;
use App\Models\LegalSetting;
use App\Services\LlmAdminService;
use Filament\Schemas\Components\Utilities\Get;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LegalSettingResource extends Resource
{
    protected static ?string $model = LegalSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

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
            Select::make('provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => 'OpenAI Compatible', 'openwebui' => 'Open WebUI', 'dify' => 'Dify', 'ollama' => 'Ollama محلی'])->label('ارائه‌دهنده')->default('avalai')->required(),
            Select::make('model')->label('مدل چت')->searchable()->options(fn (Get $get) => collect(app(LlmAdminService::class)->models($get('provider') ?: 'avalai')['models'])->mapWithKeys(fn ($m) => [$m => $m])->all())->helperText('فهرست مدل‌ها خودکار از API ارائه‌دهنده خوانده می‌شود؛ اگر خالی بود در تنظیمات ربات نام مدل را دستی وارد کنید.'),
            Textarea::make('instructions')->label('دستور پاسخ‌گویی')->maxLength(3000)->columnSpanFull(),
            Toggle::make('stream')->label('پاسخ تدریجی (Stream)')->default(false),
            Select::make('embedding_provider')->options(['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => 'OpenAI Compatible', 'ollama' => 'Ollama محلی'])->label('سرویس بردارسازی')->default('avalai')->required(),
            Select::make('embedding_model')->label('مدل بردارسازی (embedding)')->searchable()->options(fn (Get $get) => collect(app(LlmAdminService::class)->models($get('embedding_provider') ?: 'avalai')['models'])->mapWithKeys(fn ($m) => [$m => $m])->all())->helperText('⚠ اگر مدل embedding انتخاب نشود جست‌وجوی برداری خاموش است و منابع embed نمی‌شوند. فهرست از API خوانده می‌شود؛ ورود دستی در تنظیمات ربات ممکن است.'),
            Toggle::make('enabled')->label('فعال')->default(true),
            Toggle::make('dadras')->label('جست‌وجوی حقوقی دادرس')->default(false),
        ]);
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
            ...collect(['inbox' => 'گفتگوها', 'sources' => 'منابع', 'settings' => 'تنظیمات', 'embed' => 'نصب'])->map(fn ($label, $tab) => Action::make($tab)->label($label)->url(fn (LegalSetting $record) => url('/admin/workspace').'?bot='.$record->id.'&tab='.$tab))->values()->all(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLegalSettings::route('/'),
        ];
    }
}
