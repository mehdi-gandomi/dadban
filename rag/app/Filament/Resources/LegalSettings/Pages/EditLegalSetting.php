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
            Action::make('settings')->label('تنظیمات')->url(url('/admin/legal-settings/'.$id.'/edit')),
            Action::make('sources')->label('منابع دانش این ربات')->url(url('/admin/knowledge-management?bot='.$id)),
            Action::make('inbox')->label('صندوق گفتگو')->url(url('/admin/workspace?bot='.$id.'&tab=inbox')),
            Action::make('embed')->label('نصب و آزمایش')->url(url('/admin/workspace?bot='.$id.'&tab=embed')),
            Action::make('usage')->label('گزارش مصرف این ربات')->url(url('/admin/usage-report?bot='.$id)),
            Action::make('errors')->label('لاگ خطاها')->url(url('/admin/error-log-management')),
        ];
    }
}
