<?php

namespace App\Support;

use Illuminate\Support\Str;

class SafeHtml
{
    public static function math(?string $value): string
    {
        return nl2br(e((string) $value), false);
    }

    public static function markdown(?string $value): string
    {
        $value = (string) $value;

        // AI responses sometimes leave spaces just inside bold markers, which
        // CommonMark correctly treats as literal asterisks rather than bold.
        $value = preg_replace('/\*\*[ \t]+(.+?)[ \t]+\*\*/u', '**$1**', $value) ?? $value;

        return Str::markdown($value, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }
}
