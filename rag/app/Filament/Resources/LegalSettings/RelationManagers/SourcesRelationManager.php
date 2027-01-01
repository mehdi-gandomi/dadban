<?php
namespace App\Filament\Resources\LegalSettings\RelationManagers;
use App\Jobs\IndexSource;
use App\Models\LegalSource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class SourcesRelationManager extends RelationManager {
    protected static string $relationship = 'sources';
    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string { return __('ui.nav.bot_sources'); }
    protected static function getModelLabel(): ?string { return __('ui.nav.source_model'); }
    protected static function getPluralModelLabel(): ?string { return __('ui.nav.sources_plural'); }
    public function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('title')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s1'))->required()->maxLength(200),
            TextInput::make('url')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s2'))->url()->maxLength(2000),
            Textarea::make('body')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s3'))->required()->rows(8)->columnSpanFull(),
            Toggle::make('active')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s4'))->default(true),
        ]);
    }
    public function table(Table $table): Table {
        return $table->poll('3s')->columns([
            TextColumn::make('title')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s1'))->searchable()->wrap(),
            TextColumn::make('index_state')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s5'))->badge()
                ->formatStateUsing(fn (?string $state) => ['pending' => __('ui.legal_settings_relation_managers_sources_relation_manager.s6'), 'chunking' => __('ui.legal_settings_relation_managers_sources_relation_manager.s7'), 'embedding' => __('ui.legal_settings_relation_managers_sources_relation_manager.s8'), 'ready' => __('ui.legal_settings_relation_managers_sources_relation_manager.s9'), 'off' => __('ui.legal_settings_relation_managers_sources_relation_manager.s10'), 'failed' => __('ui.legal_settings_relation_managers_sources_relation_manager.s11')][$state] ?? $state)
                ->color(fn (?string $state) => match ($state) { 'ready' => 'success', 'failed' => 'danger', 'pending', 'chunking', 'embedding' => 'warning', default => 'gray' }),
            TextColumn::make('index_progress')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s23'))->html()
                ->state(function (LegalSource $record): string {
                    $readyChunks = $record->readyChunkCount();
                    $progress = $record->indexProgress($readyChunks);
                    $color = $record->index_state === 'failed' ? '#dc2626' : '#059669';
                    return '<div style="min-width:140px"><div style="background:#e5e7eb;border-radius:999px;height:8px"><div style="background:'.$color.';border-radius:999px;height:8px;width:'.$progress.'%"></div></div>'
                        .'<small>'.$progress.__('ui.knowledge_management.s76').' '.number_format($readyChunks).' '.__('ui.knowledge_management.s77').' '.number_format($record->totalChunkEstimate($readyChunks)).' '.__('ui.knowledge_management.s91').'</small></div>';
                }),
            TextColumn::make('extraction_reason')->label(__('engines.extraction_report'))->wrap()->placeholder('—')->toggleable(),
            TextColumn::make('index_error')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s12'))->wrap()->placeholder('—')->toggleable(),
            IconColumn::make('active')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s4'))->boolean(),
            TextColumn::make('updated_at')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s13'))->dateTime(),
        ])->headerActions([
            // Same source-type cards as the knowledge page; no duplicate plain form here.
            Action::make('add_source')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s14'))
                ->icon('heroicon-o-plus')->color('primary')
                ->url(fn () => url('/admin/knowledge-management').'?bot='.$this->getOwnerRecord()->id),
            Action::make('retry_failed')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s15'))->color('danger')
                ->visible(fn () => $this->getOwnerRecord()->sources()->where('index_state', 'failed')->exists())
                ->action(function () {
                    $sources = $this->getOwnerRecord()->sources()->where('index_state', 'failed')->get();
                    foreach ($sources as $source) { IndexSource::schedule($source); }
                    Notification::make()->title(__('ui.legal_settings_relation_managers_sources_relation_manager.s16').$sources->count().__('ui.legal_settings_relation_managers_sources_relation_manager.s17'))->success()->send();
                }),
        ])->recordActions([
            Action::make('retry_embedding')->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s18'))->color('danger')
                ->visible(fn (LegalSource $record) => $record->index_state === 'failed')
                ->action(function (LegalSource $record) {
                    IndexSource::schedule($record);
                    Notification::make()->title(__('ui.legal_settings_relation_managers_sources_relation_manager.s19').$record->title.__('ui.legal_settings_relation_managers_sources_relation_manager.s20'))->success()->send();
                }),
            EditAction::make()->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s21')), DeleteAction::make()->label(__('ui.legal_settings_relation_managers_sources_relation_manager.s22')),
        ]);
    }
}
