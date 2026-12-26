<?php
namespace App\Filament\Resources\AiServices;
use App\Filament\Resources\AiServices\Pages\ManageAiServices;
use App\Models\AiService;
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
class AiServiceResource extends Resource {
    protected static ?string $model = AiService::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;
    protected static ?string $navigationLabel = 'سرویس‌ها';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'سرویس';
    protected static ?string $pluralModelLabel = 'سرویس‌ها';
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('name')->label('نام سرویس')->required()->maxLength(80),
            Select::make('type')->label('نوع')->required()->options([
                'avalai' => 'AvalAI', 'openai' => 'OpenAI', 'openwebui' => 'Open WebUI',
                'ollama' => 'Ollama', 'custom' => 'OpenAI-compatible', 'dify' => 'Dify',
            ])->default('custom'),
            TextInput::make('base_url')->label('Base URL')->url()->maxLength(500)
                ->helperText('خالی یعنی آدرس پیش‌فرض همین نوع؛ برای Open WebUI داکری: http://host.docker.internal:3090/api'),
            TextInput::make('api_key')->label('کلید جدید API')->password()->revealable(false)->dehydrated(fn ($state) => filled($state))
                ->helperText('مقدار فعلی هرگز نمایش داده نمی‌شود؛ خالی یعنی کلید قبلی بماند، پر کردن یعنی جایگزین شود. رمزنگاری‌شده ذخیره می‌شود.'),
            Toggle::make('enabled')->label('فعال')->default(true),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('name')->label('نام')->searchable(),
            TextColumn::make('type')->label('نوع'),
            TextColumn::make('base_url')->label('Base URL')->placeholder('پیش‌فرض'),
            TextColumn::make('key_status')->label('کلید')->state(fn (AiService $r) => $r->api_key ? 'تنظیم شده' : 'تنظیم نشده'),
            IconColumn::make('enabled')->label('فعال')->boolean(),
        ])->recordActions([
            EditAction::make()->label('ویرایش'),
            Action::make('test')->label('تست اتصال و مدل‌ها')->action(function (AiService $record) {
                $result = app(\App\Services\LlmAdminService::class)->modelsForService($record, true);
                Notification::make()->title($result['message'])->body($result['detail'] ?? implode('، ', array_slice($result['models'], 0, 10)))
                    ->{$result['ok'] ? 'success' : 'danger'}()->send();
            }),
            Action::make('clear_key')->label('حذف کلید')->color('danger')->requiresConfirmation()
                ->action(fn (AiService $record) => $record->update(['api_key' => null])),
            DeleteAction::make()->label('حذف'),
        ]);
    }
    public static function getPages(): array { return ['index' => ManageAiServices::route('/')]; }
}
