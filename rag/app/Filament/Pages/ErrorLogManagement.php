<?php
namespace App\Filament\Pages;
use App\Models\ErrorLog;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
class ErrorLogManagement extends Page {
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;
    protected static ?string $navigationLabel = 'لاگ خطاها';
    protected static ?string $title = 'لاگ خطاها';
    protected static ?int $navigationSort = 6;
    protected string $view = 'filament.pages.error-log-management';
    public string $search = '';
    public string $area = '';
    public function getLogs() {
        return ErrorLog::with('bot')->when($this->area, fn ($q) => $q->where('area', $this->area))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('message', 'like', "%{$this->search}%")->orWhere('detail', 'like', "%{$this->search}%")))
            ->latest()->limit(200)->get();
    }
}
