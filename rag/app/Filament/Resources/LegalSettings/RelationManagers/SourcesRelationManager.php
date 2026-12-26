<?php
namespace App\Filament\Resources\LegalSettings\RelationManagers;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class SourcesRelationManager extends RelationManager {
    protected static string $relationship = 'sources';
    protected static ?string $title = 'منابع دانش این ربات';
    public function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('title')->label('عنوان')->required()->maxLength(200),
            TextInput::make('url')->label('پیوند منبع')->url()->maxLength(2000),
            Textarea::make('body')->label('متن')->required()->rows(8)->columnSpanFull(),
            Toggle::make('active')->label('فعال')->default(true),
        ]);
    }
    public function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('title')->label('عنوان')->searchable(),
            TextColumn::make('index_state')->label('وضعیت بردارسازی'),
            IconColumn::make('active')->label('فعال')->boolean(),
            TextColumn::make('updated_at')->label('آخرین تغییر')->dateTime(),
        ])->headerActions([CreateAction::make()->label('افزودن منبع')])
          ->recordActions([EditAction::make()->label('ویرایش'), DeleteAction::make()->label('حذف')]);
    }
}
