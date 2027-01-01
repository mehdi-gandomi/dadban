<x-filament-panels::page>
  @php $h = $this->health(); $lic = $this->licenseStatus(); @endphp
  <div class="space-y-4">
    <div>{{ __('selfhosted.mode') }}: <b>{{ $h['mode'] }}</b> | {{ __('selfhosted.version') }}: <b>{{ $h['version'] }}</b>
      | {{ $h['healthy'] ? __('selfhosted.healthy') : __('selfhosted.unhealthy') }}</div>
    <h3>{{ __('selfhosted.health') }}</h3>
    <ul>
      @foreach($h['checks'] as $c)
        <li>{{ $c['ok'] ? '✓' : '✗' }} {{ __('selfhosted.check_'.$c['code']) }}</li>
      @endforeach
    </ul>
    <h3>{{ __('selfhosted.license') }}</h3>
    <p>{{ __('selfhosted.license_'.$lic['state']) }} — {{ __('selfhosted.data_access') }}</p>
    <div>
      <input type="text" wire:model="licenseKey" placeholder="{{ __('selfhosted.license_key') }}" dir="ltr">
      <button wire:click="activate">{{ __('selfhosted.activate') }}</button>
    </div>
    <h3>{{ __('selfhosted.pricing') }}</h3>
    <ul>@foreach($this->pricing() as $k => $v)<li>{{ $k }}: {{ $v ?? __('selfhosted.not_set') }}</li>@endforeach</ul>
    <h3>{{ __('selfhosted.sla') }}</h3>
    <ul>@foreach($this->sla() as $k => $v)<li>{{ $k }}: {{ $v ?? __('selfhosted.not_set') }}</li>@endforeach</ul>
  </div>
</x-filament-panels::page>
