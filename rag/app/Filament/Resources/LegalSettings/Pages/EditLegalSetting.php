<?php
namespace App\Filament\Resources\LegalSettings\Pages;
use App\Filament\Resources\LegalSettings\LegalSettingResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
class EditLegalSetting extends EditRecord {
    protected static string $resource = LegalSettingResource::class;
    public function getTitle(): string { return __('ui.legal_settings_edit_legal_setting.edit_title', ['name' => $this->record->name]); }
    public function getBreadcrumb(): string { return __('ui.legal_settings_edit_legal_setting.edit_breadcrumb'); }
    protected function getHeaderActions(): array {
        $id = $this->record->id;
        return [
            Action::make('sources')->label(__('ui.legal_settings_edit_legal_setting.s2'))->icon(Heroicon::OutlinedBookOpen)->color('info')->url(url('/admin/knowledge-management?bot='.$id)),
            Action::make('inbox')->label(__('ui.legal_settings_edit_legal_setting.s3'))->icon(Heroicon::OutlinedInbox)->color('success')->url(url('/admin/inbox-management?bot='.$id)),
            Action::make('embed')->label(__('ui.legal_settings_edit_legal_setting.s4'))->icon(Heroicon::OutlinedCodeBracket)->color('warning')->url(url('/admin/embed-management?bot='.$id)),
            ActionGroup::make([
                Action::make('usage')->label(__('ui.legal_settings_edit_legal_setting.s5'))->icon(Heroicon::OutlinedChartBar)->url(url('/admin/usage-report?bot='.$id)),
                Action::make('errors')->label(__('ui.legal_settings_edit_legal_setting.s6'))->icon(Heroicon::OutlinedExclamationTriangle)->url(url('/admin/error-log-management')),
            ])->label(__('ui.legal_settings_edit_legal_setting.more'))->icon(Heroicon::OutlinedEllipsisHorizontal)->color('gray')->button(),
        ];
    }
}
