<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>{{ __('ui.mcp_management.s19') }} <code>rag/.env</code> {{ __('ui.mcp_management.s20') }}</p>

        <form wire:submit="add" class="dadban-card space-y-4">
            <label>{{ __('ui.mcp_management.s4') }} <input wire:model="name" class="dadban-input" placeholder="{{ __('ui.mcp_management.s18') }}"></label>
            <label>{{ __('ui.mcp_management.s21') }} <input wire:model="url" dir="ltr" class="dadban-input" placeholder="https://example.com/mcp"></label>
            <label>{{ __('ui.mcp_management.s22') }} <input wire:model="command" dir="ltr" class="dadban-input" placeholder="npx -y @scope/server"></label>
            <label>{{ __('ui.mcp_management.s7') }}
                <select wire:model="botId" class="dadban-input">
                    <option value="">{{ __('ui.mcp_management.s23') }}</option>
                    @foreach ($this->getBots() as $bot)
                        <option value="{{ $bot->id }}">{{ $bot->name }}</option>
                    @endforeach
                </select>
            </label>
            @error('name') <p class="dadban-error">{{ $message }}</p> @enderror
            @error('url') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn">{{ __('ui.mcp_management.s24') }}</button>
        </form>

        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.mcp_management.s4') }}</th><th>{{ __('ui.mcp_management.s25') }}</th><th>{{ __('ui.mcp_management.s7') }}</th><th>{{ __('ui.mcp_management.s17') }}</th><th>{{ __('ui.mcp_management.s26') }}</th><th>{{ __('ui.mcp_management.s27') }}</th><th>{{ __('ui.mcp_management.s28') }}</th><th>{{ __('ui.mcp_management.s29') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getServers() as $server)
                <tr>
                    <td>{{ $server->name }}</td>
                    <td dir="ltr">{{ $server->url ?: $server->command }}</td>
                    <td>{{ $server->bot?->name ?: __('ui.mcp_management.s10') }}</td>
                    <td>{{ $server->enabled ? __('ui.mcp_management.s11') : __('ui.mcp_management.s12') }}</td>
                    <td dir="ltr">{{ $this->keyStatus($server) }}</td>
                    <td>{{ $server->last_status ? ($server->last_status === 'ok' ? __('ui.mcp_management.s13') : __('ui.mcp_management.s14')) : __('ui.mcp_management.s15') }}</td>
                    <td dir="ltr">{{ collect($server->tools ?? [])->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="test({{ $server->id }})"><x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4" /> {{ __('ui.mcp_management.s30') }}</button>
                        <button type="button" wire:click="toggle({{ $server->id }})"><x-filament::icon icon="heroicon-o-power" class="h-4 w-4" /> {{ $server->enabled ? __('ui.mcp_management.s16') : __('ui.mcp_management.s17') }}</button>
                        <button type="button" wire:click="deleteServer({{ $server->id }})" wire:confirm="{{ __('ui.mcp_management.confirm_delete') }}"><x-filament::icon icon="heroicon-o-trash" class="h-4 w-4" /> {{ __('ui.mcp_management.s31') }}</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">{{ __('ui.mcp_management.s32') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
