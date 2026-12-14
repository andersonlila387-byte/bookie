<?php
/* Layout for the Terms and Privacy pages. */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/layout.php';

/** $sections: [heading => paragraph or list of paragraphs] */
function legal_page(string $title, array $sections): void
{
    html_head("$title · Bookie", 'bg-white font-sans text-slate-700');
    echo '<main class="mx-auto max-w-3xl px-5 py-10"><a class="mb-8 flex items-center gap-2.5" href="' . url() . '">' . bookie_logo() . '</a>'
        . '<h1 class="text-3xl font-bold text-slate-900">' . e($title) . '</h1><p class="mt-1 text-sm text-slate-400">Last updated 14 December 2026</p>';
    foreach ($sections as $heading => $text) {
        echo '<h2 class="mb-2 mt-7 text-lg font-bold text-slate-900">' . e($heading) . '</h2>';
        foreach ((array)$text as $p) echo '<p class="mb-2 text-sm leading-7">' . e($p) . '</p>';
    }
    echo '<p class="mt-10 border-t border-slate-100 pt-4 text-sm"><a class="font-semibold text-brand-700" href="' . url('terms.php') . '">Terms</a> · <a class="font-semibold text-brand-700" href="' . url('privacy.php') . '">Privacy</a></p></main></body></html>';
}
