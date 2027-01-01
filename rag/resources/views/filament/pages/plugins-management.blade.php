<x-filament-panels::page>
 <div class="space-y-3">
 @foreach($this->plugins() as $plugin)
  <div class="flex items-center justify-between rounded-xl border p-4">
   <div><div class="font-bold">{{ __($plugin['name']) }}</div>
   <div class="text-sm opacity-70">{{ $plugin['version'] }} · {{ $plugin['health'] }} · {{ $plugin['cost_factor'] }}</div></div>
   <x-filament::button wire:click="toggle('{{ $plugin['key'] }}')" :color="$plugin['enabled'] ? 'success' : 'gray'">
    {{ $plugin['enabled'] ? 'روشن' : 'خاموش' }}</x-filament::button>
  </div>
 @endforeach
 </div>
</x-filament-panels::page>
