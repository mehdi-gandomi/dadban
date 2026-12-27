<?php

test('widget sources are collapsed by default and each source expands separately', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));

    expect($widget)
        ->toContain("node('details','',a)")
        ->toContain("wrap.className='cites'")
        ->toContain('cite_sources_count')
        ->toContain("list.className='cite-list'")
        ->toContain("node('details','',list)")
        ->toContain("item.className='cite-item'")
        ->toContain('cite_open')
        ->toContain('cite_chunk')
        ->toContain('showModal')
        ->not->toContain('wrap.open')
        ->not->toContain('item.open')
        ->and(__('ui.muchat.cite_sources_count', ['count' => '۲']))->toBe('منابع (۲)');
});

test('widget sources collapse stays behind the show sources toggle', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));

    expect($widget)->toContain('show_sources ?? true');
});
