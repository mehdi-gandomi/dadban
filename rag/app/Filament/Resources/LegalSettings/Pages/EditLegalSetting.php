<?php
namespace App\Filament\Resources\LegalSettings\Pages;
use App\Filament\Resources\LegalSettings\LegalSettingResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
class EditLegalSetting extends EditRecord {
    protected static string $resource = LegalSettingResource::class;
    protected function getHeaderActions(): array {
        $id = $this->record->id;
        return [
            Action::make('settings')->label(__('ui.legal_settings_edit_legal_setting.s1'))->url(url('/admin/legal-settings/'.$id.'/edit')),
            Action::make('sources')->label(__('ui.legal_settings_edit_legal_setting.s2'))->url(url('/admin/knowledge-management?bot='.$id)),
            Action::make('inbox')->label(__('ui.legal_settings_edit_legal_setting.s3'))->url(url('/admin/workspace?bot='.$id.'&tab=inbox')),
            Action::make('embed')->label(__('ui.legal_settings_edit_legal_setting.s4'))->url(url('/admin/workspace?bot='.$id.'&tab=embed')),
            Action::make('usage')->label(__('ui.legal_settings_edit_legal_setting.s5'))->url(url('/admin/usage-report?bot='.$id)),
            Action::make('errors')->label(__('ui.legal_settings_edit_legal_setting.s6'))->url(url('/admin/error-log-management')),
        ];
    }
}
