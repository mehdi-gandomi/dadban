<?php
namespace App\Filament\Resources\Users\Pages;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Schema;
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;
    protected ?string $role = null;
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label(__('users.delete'))->visible(fn (): bool => $this->record->id !== auth()->id())];
    }
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role'] = $this->record->roleIn(auth()->user()->ensureOrganization()) ?? 'operator';
        return $data;
    }
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->role = $data['role'] ?? null;
        unset($data['role']);
        if (empty($data['password'])) { unset($data['password']); }
        $data['email'] = strtolower(trim($data['email']));
        return $data;
    }
    protected function afterSave(): void
    {
        if ($this->role) {
            $org = auth()->user()->ensureOrganization();
            if ($org->members()->whereKey($this->record->id)->exists()) {
                $org->members()->updateExistingPivot($this->record->id, ['role' => $this->role]);
            } else {
                $org->members()->attach($this->record->id, ['role' => $this->role]);
            }
            
        }
    }
    protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); }
}
