<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Safe server-side Markdown for panel views (inbox). Raw HTML is stripped. */
class MarkdownRenderer
{
    public static function render(?string $markdown): string
    {
        return Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ], [
            'extensions' => [new \League\CommonMark\Extension\Table\TableExtension],
        ]);
    }
}
