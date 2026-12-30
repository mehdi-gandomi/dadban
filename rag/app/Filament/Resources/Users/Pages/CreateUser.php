<?php
namespace App\Filament\Resources\Users\Pages;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;
    protected ?string $role = null;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->role = $data['role'] ?? 'operator';
        unset($data['role']);
        $data['email'] = strtolower(trim($data['email']));
        return $data;
    }
    protected function afterCreate(): void
    {
        $this->record->forceFill(['legal_admin' => true])->save();
        $org = auth()->user()->ensureOrganization();
        $org->members()->syncWithoutDetaching([$this->record->id => ['role' => $this->role]]);
        
    }
    protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); }
}
