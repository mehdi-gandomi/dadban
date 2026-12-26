<x-filament-panels::page>
    <form wire:submit="create" class="dadban-card dadban-rtl" style="max-width:720px">
        <p>{{ __('ui.muchat.wizard_q') }}</p>
        <label>{{ __('ui.muchat.wizard_url') }}<input class="dadban-input" dir="ltr" wire:model="url" placeholder="https://example.com"></label>
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" wire:model="noSite"> {{ __('ui.muchat.wizard_no_site') }}</label>
        <label>{{ __('ui.muchat.wizard_name') }}<input class="dadban-input" wire:model="name" required></label>
        <label>{{ __('ui.muchat.wizard_tone') }}<input class="dadban-input" wire:model="tone"></label>
        <label>{{ __('ui.muchat.wizard_industry') }}<input class="dadban-input" wire:model="industry"></label>
        <label>{{ __('ui.muchat.wizard_audience') }}<input class="dadban-input" wire:model="audience"></label>
        <label>{{ __('ui.muchat.wizard_org') }}<input class="dadban-input" wire:model="org"></label>
        <label>{{ __('ui.muchat.wizard_org_desc') }}<textarea class="dadban-input" wire:model="orgDesc" rows="3"></textarea></label>
        <label>{{ __('ui.muchat.wizard_color') }}<input class="dadban-input" type="color" wire:model="color"></label>
        <button class="dadban-btn" type="submit">{{ __('ui.muchat.wizard_create') }}</button>
    </form>
</x-filament-panels::page>
