<?php
namespace App\Filament\Resources\Users;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;
    protected static ?int $navigationSort = 90;
    protected static ?string $slug = 'users';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user?->hasWorkspaceRole('owner') ?? false;
    }
    public static function getNavigationLabel(): string { return __('users.users'); }
    public static function getModelLabel(): string { return __('users.user'); }
    public static function getPluralModelLabel(): string { return __('users.users'); }
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery(); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('users.account'))->schema([
                TextInput::make('name')->label(__('users.name'))->required()->maxLength(120),
                TextInput::make('email')->label(__('users.email'))->email()->required()->maxLength(254)->unique(ignoreRecord: true),
                TextInput::make('password')->label(__('users.password'))->password()->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->minLength(12)->dehydrated(fn ($state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('users.password_keep') : null),
                Select::make('role')->label(__('users.role'))->required()->default('operator')
                    ->options(['owner' => __('users.owner'), 'operator' => __('users.operator'), 'supervisor' => __('users.supervisor'), 'knowledge_admin' => __('users.knowledge_admin')]),
            ])->columns(2),
            Section::make(__('users.profile'))->schema([
                TextInput::make('display_name')->label(__('users.display_name'))->maxLength(120),
                FileUpload::make('avatar_path')->label(__('users.avatar'))->image()->disk('public')->directory('operators')->maxSize(2048),
                Select::make('operator_status')->label(__('users.status'))->default('offline')->options([
                    'online' => __('users.online'), 'offline' => __('users.offline'), 'busy' => __('users.busy'),
                ]),
                TextInput::make('working_hours')->label(__('users.working_hours'))->maxLength(120),
                TextInput::make('working_days')->label(__('users.working_days'))->maxLength(120),
                Textarea::make('operator_welcome')->label(__('users.operator_welcome'))->maxLength(300)->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('avatar_path')->label(__('users.avatar'))->disk('public')->circular()->defaultImageUrl(fn (User $r): string => 'https://ui-avatars.com/api/?name='.urlencode($r->name)),
            TextColumn::make('name')->label(__('users.name'))->searchable()->sortable(),
            TextColumn::make('display_name')->label(__('users.display_name'))->searchable()->placeholder('—'),
            TextColumn::make('email')->label(__('users.email'))->searchable()->sortable()->copyable(),
            TextColumn::make('role_label')->label(__('users.role'))->badge()
                ->state(fn (User $r): string => __('users.'.($r->roleIn(auth()->user()->ensureOrganization()) ?? 'operator'))),
            TextColumn::make('operator_status')->label(__('users.status'))->badge()
                ->formatStateUsing(fn (?string $state): string => __('users.'.($state ?: 'offline')))
                ->color(fn (?string $state): string => match ($state) { 'online' => 'success', 'busy' => 'warning', default => 'gray' }),
            TextColumn::make('created_at')->label(__('users.created_at'))->dateTime('Y/m/d H:i')->sortable(),
        ])->defaultSort('name')->recordActions([
            EditAction::make()->label(__('users.edit')),
            DeleteAction::make()->label(__('users.delete'))->visible(fn (User $r): bool => $r->id !== auth()->id()),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
