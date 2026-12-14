<?php
/* Shared page shells: signed-in app (owner, staff, admin) and the centred auth pages. */

function icon(string $name, string $class = 'h-5 w-5'): string
{
    static $p = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'home' => '<path d="M3 11l9-8 9 8v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0114 0M16 4a4 4 0 010 8M22 21a7 7 0 00-5-6.7"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>',
        'list' => '<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>',
        'link' => '<path d="M10 14a4 4 0 006 0l3-3a4 4 0 00-6-6l-1 1M14 10a4 4 0 00-6 0l-3 3a4 4 0 006 6l1-1"/>',
        'file' => '<path d="M6 3h9l5 5v13H6zM14 3v6h6M9 13h8M9 17h8"/>',
        'card' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 11h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
        'cog' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'logout' => '<path d="M9 4H5v16h4M14 8l5 4-5 4M19 12H9"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0112 0v5l2 2H4zM10 21h4"/>',
        'cup' => '<path d="M5 9h12v7a4 4 0 01-4 4H9a4 4 0 01-4-4zM17 11h1a3 3 0 010 6h-1M8 3v3M12 3v3"/>',
        'chart' => '<path d="M5 20V11M12 20V4M19 20v-7"/>',
        'building' => '<path d="M4 21V5l8-2v18M12 9h8v12H2M7 8v1M7 12v1M7 16v1M16 13v1M16 17v1"/>',
        'scissors' => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.5 8L20 19M8.5 16L20 5"/>',
        'sparkles' => '<path d="M10 4l2 6 6 2-6 2-2 6-2-6-6-2 6-2zM19 3v4M17 5h4"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'heart' => '<path d="M12 20S3 14.5 3 8.8A4.8 4.8 0 0112 6a4.8 4.8 0 019 2.8C21 14.5 12 20 12 20z"/>',
        'cpu' => '<rect x="6" y="6" width="12" height="12" rx="2"/><rect x="10" y="10" width="4" height="4"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
        'camera' => '<path d="M3 8h4l2-3h6l2 3h4v12H3z"/><circle cx="12" cy="13" r="4"/>',
        'stethoscope' => '<path d="M6 3v6a5 5 0 0010 0V3M11 14v2a5 5 0 0010 0v-2"/><circle cx="21" cy="11" r="2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'wallet' => '<path d="M4 7a2 2 0 012-2h11v3M4 7v10a2 2 0 002 2h13a1 1 0 001-1v-9a1 1 0 00-1-1H6a2 2 0 01-2-2z"/><path d="M16 13.5h.01"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'book' => '<path d="M4 5a2 2 0 012-2h14v16H6a2 2 0 00-2 2zM4 21V5"/>',
    ];
    return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/** Brand mark plus name. $dark = on a dark background. */
function bookie_logo(bool $dark = false, string $size = 'h-9 w-9'): string
{
    return '<img src="' . asset('assets/images/logo.svg') . '" alt="" class="' . $size . '"><span class="font-brand text-xl font-bold tracking-tight ' . ($dark ? 'text-white' : 'text-slate-900') . '">Bookie</span>';
}

function html_head(string $title, string $bodyClass = ''): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title><link rel="icon" type="image/svg+xml" href="' . asset('assets/images/logo.svg') . '"><link rel="stylesheet" href="' . asset('assets/css/fonts.css') . '"><link rel="stylesheet" href="' . asset('assets/css/app.css') . '">'
        . '<script defer src="' . asset('assets/js/app.js') . '"></script></head><body class="' . e($bodyClass) . '">';
}

function flash_html(): string
{
    $out = '';
    foreach (take_flashes() as [$type, $msg]) {
        $c = $type === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700';
        $out .= '<div role="status" class="mb-4 rounded-md border px-4 py-3 text-sm ' . $c . '">' . e($msg) . '</div>';
    }
    if (!empty($_SESSION['dev_link'])) {
        $out .= '<div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">Email sending is not set up yet. On this computer only, you can <a class="font-bold underline" href="' . e($_SESSION['dev_link']) . '">open the emailed link here</a>.</div>';
        unset($_SESSION['dev_link']);
    }
    return $out;
}

function nav_items(string $area): array
{
    // a plain string starts a new group in the sidebar
    return match ($area) {
        'owner' => ['Main', ['owner/', 'Dashboard', 'grid'], ['owner/appointments.php', 'Appointments', 'calendar'], ['owner/staff.php', 'Staff', 'users'], ['owner/clients.php', 'Clients', 'user'],
            'Business', ['owner/services.php', 'Services', 'list'], ['owner/discounts.php', 'Discounts', 'sparkles'], ['owner/reviews.php', 'Reviews', 'activity'], ['owner/websites.php', 'Websites', 'globe'], ['owner/editor.php', 'Website editor', 'sparkles'], ['owner/booking_page.php', 'Booking page', 'link'], ['owner/forms.php', 'Intake forms', 'file'],
            'Account', ['owner/billing.php', 'Billing', 'card'], ['owner/payouts.php', 'Payouts', 'wallet'], ['owner/activity.php', 'Activity', 'clock'], ['owner/settings.php', 'Settings', 'cog']],
        'staff' => ['Main', ['staff/', 'Dashboard', 'home'], ['staff/appointments.php', 'Appointments', 'calendar'], ['staff/availability.php', 'Availability', 'clock'], ['staff/timeoff.php', 'Time Off', 'cup'],
            'Account', ['staff/profile.php', 'My Profile', 'user'], ['staff/settings.php', 'Account Settings', 'cog']],
        default => [['admin/', 'Dashboard', 'grid'], ['admin/subscriptions.php', 'Subscriptions', 'activity'], ['admin/tenants.php', 'Tenants', 'building'], ['admin/users.php', 'Users', 'users'],
            ['admin/plans.php', 'Plans & Pricing', 'sparkles'], ['admin/payments.php', 'Billing & Invoices', 'card'], ['admin/incoming.php', 'Payments', 'chart'], ['admin/payouts.php', 'Payouts', 'wallet'],
            'System', ['admin/payment_api.php', 'Payment API', 'lock'], ['admin/email.php', 'Email (SMTP)', 'mail'], ['admin/logs.php', 'System Logs', 'file']],
    };
}

/** $area: owner | staff | admin. $heading replaces the page title shown above the content. */
function app_start(string $area, string $title, string $subtitle = '', string $actions = '', ?string $heading = null): void
{
    $who = $area === 'admin' ? current_admin() : current_user();
    html_head("$title · Bookie", "app-$area bg-slate-50 text-slate-800 font-sans");
    $here = basename($_SERVER['SCRIPT_NAME']);

    // sidebar: always shown on large screens, a drawer opened by the menu button on small ones
    echo '<aside id="app-menu" class="fixed inset-y-0 left-0 z-40 flex hidden w-60 flex-col overflow-y-auto border-r border-slate-100 bg-white p-4 shadow-[0_0_0_100vmax_rgb(15_23_42/.45)] lg:!flex lg:shadow-none">';
    echo '<div class="flex items-center gap-2"><a href="' . url($area . '/') . '" class="mr-auto flex items-center gap-2">' . bookie_logo(false, 'h-8 w-8') . '</a>'
        . '<button type="button" class="p-1 text-2xl leading-none text-slate-400 lg:hidden" data-toggle="#app-menu" aria-label="Close menu">×</button></div>';
    if ($area === 'admin') echo '<p class="mt-1 pl-10 text-[11px] text-slate-400">Platform admin</p>';
    else {
    $place = $who['tenant_name'];
    $role = $area === 'owner' ? 'Owner workspace' : 'Staff workspace';
    echo '<div class="mt-5 flex items-center gap-2.5 rounded-xl border border-slate-100 p-2.5"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-accent text-sm font-bold text-white">' . e(strtoupper(mb_substr($place, 0, 1))) . '</span>'
        . '<span class="min-w-0"><b class="block truncate text-sm text-slate-900">' . e($place) . '</b><span class="text-[11px] text-slate-400">' . $role . '</span></span></div>';
    $others = empty($_SESSION['impersonator']) ? array_filter(memberships((int)$who['account_id']), fn ($m) => (int)$m['id'] !== (int)$who['id'] && can_use($m)) : [];
    if ($others) {
        echo '<details class="mt-1.5 text-sm"><summary class="cursor-pointer px-2 py-1 text-xs font-semibold text-accent">Switch business</summary><form method="post" action="' . url('switch.php') . '">' . csrf_field();
        foreach ($others as $m) {
            echo '<button name="membership" value="' . (int)$m['id'] . '" class="block w-full rounded-lg px-2.5 py-1.5 text-left text-slate-600 hover:bg-slate-50"><span class="block truncate">' . e($m['tenant_name']) . '</span><span class="text-[11px] text-slate-400">' . ($m['role'] === 'owner' ? 'Owner' : 'Staff') . '</span></button>';
        }
        echo '</form></details>';
    }
    }
    echo '<nav class="flex-1 text-sm' . ($area === 'admin' ? ' mt-6' : '') . '">';
    foreach (nav_items($area) as $item) {
        if (is_string($item)) { echo '<p class="mb-1 mt-5 px-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">' . $item . '</p>'; continue; }
        [$path, $label, $ic] = $item;
        $file = str_ends_with($path, '/') ? 'index.php' : basename($path);
        $on = $file === $here;
        echo '<a href="' . url($path) . '"' . ($on ? ' aria-current="page"' : '') . ' class="mb-0.5 flex items-center gap-2.5 rounded-lg px-2.5 py-2 ' . ($on ? 'bg-accent/10 font-semibold text-accent' : 'text-slate-600 hover:bg-slate-50') . '">'
            . icon($ic, 'h-4 w-4') . e($label) . '</a>';
    }
    echo '</nav>';
    if ($area === 'admin') echo '<a href="' . url('admin/security.php') . '"' . ($here === 'security.php' ? ' aria-current="page"' : '') . ' class="mt-4 flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm ' . ($here === 'security.php' ? 'bg-accent/10 font-semibold text-accent' : 'text-slate-600 hover:bg-slate-50') . '">' . icon('shield', 'h-4 w-4') . 'Security</a>';
    echo '<form method="post" action="' . url($area === 'admin' ? 'admin/logout.php' : 'logout.php') . '" class="' . ($area === 'admin' ? 'mt-1' : 'mt-4 border-t border-slate-100 pt-3') . '">' . csrf_field()
        . '<button class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-slate-500 hover:bg-slate-50">' . icon('logout', 'h-4 w-4') . 'Sign out</button></form></aside>';

    echo '<div class="lg:pl-60">';
    if (!empty($_SESSION['impersonator']) && $area !== 'admin') {
        echo '<form method="post" action="' . url('admin/return.php') . '" class="flex flex-wrap items-center justify-center gap-3 bg-rose-600 px-4 py-2 text-xs text-white">' . csrf_field()
            . 'You are signed in as ' . e($who['name']) . ' (support access).<button class="font-bold underline">Return to admin</button></form>';
    }
    echo '<header class="sticky top-0 z-30 flex items-center gap-2 border-b border-slate-100 bg-white px-4 py-3 md:px-8">';
    echo '<button type="button" class="rounded-lg border border-slate-200 p-2 text-slate-600 lg:hidden" data-toggle="#app-menu" aria-controls="app-menu" aria-label="Menu">' . icon('list', 'h-4 w-4') . '</button>';
    echo '<span class="mr-auto flex items-center gap-2 lg:hidden"><img src="' . asset('assets/images/logo.svg') . '" alt="Bookie" class="h-8 w-8"></span>';
    if ($area === 'owner') {
        echo '<form action="' . url('owner/appointments.php') . '" class="mr-auto hidden w-full max-w-xs md:block"><input class="input !rounded-lg" type="search" name="q" placeholder="Search bookings…" aria-label="Search bookings"></form>';
    } elseif ($area === 'admin') {
        echo '<form action="' . url('admin/tenants.php') . '" class="mr-auto hidden w-full max-w-sm sm:block"><input class="input !rounded-full !px-4" type="search" name="q" placeholder="Search tenants…" aria-label="Search tenants"></form>';
        $failed = (int)val("SELECT COUNT(*) FROM email_outbox WHERE status = 'failed' AND created_at > ?", [gmdate('Y-m-d H:i:s', time() - 86400)]);
        echo '<a href="' . url('admin/logs.php') . '" class="rounded-full border border-slate-200 p-2.5 text-slate-500" aria-label="System logs">' . icon('file', 'h-4 w-4') . '</a>';
        echo '<a href="' . url('admin/logs.php?view=outbox') . '" class="relative rounded-full border border-slate-200 p-2.5 text-slate-500" aria-label="Failed messages">' . icon('bell', 'h-4 w-4') . ($failed ? '<span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 text-[10px] font-bold text-white">' . $failed . '</span>' : '') . '</a>';
    } else echo '<span class="mr-auto hidden lg:block"></span>';
    if ($area !== 'admin') {
        $unread = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$who['id']]);
        echo '<a href="' . url('notifications.php') . '" class="relative rounded-lg border border-slate-200 p-2 text-slate-500" aria-label="Notifications">' . icon('bell', 'h-4 w-4')
            . ($unread ? '<span class="absolute -right-1 -top-1 rounded-full bg-rose-500 px-1.5 text-[10px] font-bold text-white">' . $unread . '</span>' : '') . '</a>';
    }
    if ($area === 'owner') echo '<a class="btn-primary !rounded-lg" href="' . url('owner/appointment.php') . '">+ <span class="hidden sm:inline">New booking</span></a>';
    echo '<div class="flex items-center gap-2" title="' . e($who['email']) . '">';
    echo !empty($who['avatar_url']) ? '<img src="' . asset($who['avatar_url']) . '" alt="" class="h-9 w-9 rounded-full object-cover">'
        : '<span class="grid h-9 w-9 place-items-center rounded-full bg-accent/15 text-sm font-bold text-accent">' . e(strtoupper(mb_substr($who['name'], 0, 1))) . '</span>';
    echo '<span class="hidden text-xs xl:block"><b class="block text-slate-900">' . e($who['name']) . '</b><span class="text-slate-500">' . e($who['email']) . '</span></span></div></header>';

    echo '<main class="mx-auto p-4 ' . ($area === 'admin' ? 'max-w-7xl md:p-6' : 'max-w-6xl md:p-8') . '">';
    // admin pages carry their own headings
    if ($area !== 'admin') echo '<div class="mb-5 flex flex-wrap items-center gap-3"><div class="mr-auto"><h1 class="text-xl font-bold text-slate-900">' . e($heading ?? $title) . '</h1>'
        . ($subtitle ? '<p class="text-sm text-slate-500">' . e($subtitle) . '</p>' : '') . '</div>' . $actions . '</div>';
    echo flash_html();
}

function app_end(): void { echo '</main></div></body></html>'; }

function auth_start(string $title, string $heading, string $sub = '', bool $dark = false, string $icon = '', bool $split = false): void
{
    $GLOBALS['auth_split'] = $split;
    if ($split) { auth_split_start($title, $heading, $sub, $icon); return; }
    html_head("$title · Bookie", ($dark ? 'app-admin bg-gradient-to-br from-zinc-900 to-black text-slate-200' : 'bg-slate-50 text-slate-800') . ' min-h-screen font-sans');
    if (!$dark) echo auth_backdrop();
    echo '<main class="relative mx-auto flex min-h-screen max-w-md flex-col justify-center py-8 sm:px-4 sm:py-10">';
    if (!$dark) echo '<a href="' . url() . '" class="mb-6 flex items-center justify-center gap-2.5">' . bookie_logo(false, 'h-11 w-11') . '</a>';
    echo '<div class="' . ($dark ? 'border-t-4 border-accent bg-black p-8 shadow-2xl' : 'card px-5 py-7 max-sm:rounded-none max-sm:border-x-0 sm:p-8') . '">';
    if ($icon) echo '<span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-700/25">' . icon($icon, 'h-7 w-7') . '</span>';
    echo '<h1 class="text-center text-2xl font-bold ' . ($dark ? 'text-white' : 'text-slate-900') . '">' . e($heading) . '</h1>';
    if ($sub) echo '<p class="mt-1 text-center text-sm text-slate-500">' . e($sub) . '</p>';
    echo '<div class="mt-6">' . flash_html();
}
/** The landing hero's line pattern, pinned to both edges, with a soft brand glow at the top. */
function auth_backdrop(): string
{
    $side = fn (string $pos) => '<svg class="absolute inset-y-0 h-full w-1/2 text-slate-200 ' . $pos . '" viewBox="0 0 300 500" preserveAspectRatio="xMinYMid slice" fill="none" stroke="currentColor" stroke-width="1.2">'
        . '<path d="M30 0v150l70 70v150l-70 70v60M170 0v90l60 60v200l-60 60v90"/></svg>';
    return '<div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">'
        . '<div class="absolute -top-56 left-1/2 h-[28rem] w-[44rem] -translate-x-1/2 rounded-full bg-brand-200/50 blur-3xl"></div>'
        . $side('left-0') . $side('right-0 -scale-x-100') . '</div>';
}
/** Two columns for the account pages: brand panel on large screens, the form beside it (alone on phones). */
function auth_split_start(string $title, string $heading, string $sub, string $icon): void
{
    html_head("$title · Bookie", 'min-h-screen bg-white font-sans text-slate-800');
    echo '<main class="auth-screen grid lg:grid-cols-2">'
        . '<aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 p-10 text-white lg:flex lg:flex-col xl:p-14">'
        . '<svg class="pointer-events-none absolute inset-0 h-full w-full text-white/10" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M60 0v230l70 70v200l-70 70v230M540 0v230l-70 70v200l70 70v230M180 0v130l60 60M420 0v130l-60 60M180 800V670l60-60M420 800V670l-60-60"/></svg>'
        . '<a href="' . url() . '" class="relative flex items-center gap-2.5 self-start">' . bookie_logo(true, 'h-10 w-10') . '</a>'
        . '<div class="relative my-auto max-w-md"><h2 class="text-4xl font-bold leading-tight">Your appointments,<br>your rules.</h2>'
        . '<p class="mt-4 text-brand-100">Bookings, staff and payments in one place.</p></div></aside>';
    echo '<section class="flex flex-col overflow-y-auto px-5 py-4 sm:px-10"><div class="m-auto w-full max-w-sm">';
    echo '<a href="' . url() . '" class="mb-8 flex items-center gap-2.5 lg:hidden">' . bookie_logo(false, 'h-10 w-10') . '</a>';
    if ($icon) echo '<span class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-700/25">' . icon($icon, 'h-6 w-6') . '</span>';
    echo '<h1 class="text-2xl font-bold text-slate-900">' . e($heading) . '</h1>';
    if ($sub) echo '<p class="mt-1 break-words text-sm text-slate-500">' . e($sub) . '</p>';
    echo '<div class="mt-7">' . flash_html();
}
function auth_end(): void { echo empty($GLOBALS['auth_split']) ? '</div></div></main></body></html>' : '</div></div></section></main></body></html>'; }

function field(string $label, string $name, string $type = 'text', string $value = '', string $attrs = '', string $icon = ''): string
{
    $secret = $icon && $type === 'password';
    $input = '<input class="input' . ($icon ? ' !py-3 pl-11' : '') . ($secret ? ' pr-12' : '') . '" type="' . $type . '" name="' . $name . '" value="' . e($value) . '" ' . $attrs . '>';
    if ($icon) {
        $input = '<span class="relative block">' . icon($icon, 'pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400') . $input
            . ($secret ? '<button type="button" class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-md p-2 text-slate-400 hover:text-brand-700" data-reveal="[name=' . $name . ']" aria-label="Show or hide ' . e(strtolower($label)) . '">' . icon('eye') . '</button>' : '')
            . '</span>';
    }
    return '<label class="mb-4 block"><span class="label">' . e($label) . '</span>' . $input . '</label>';
}
/** $options: value => label */
function options_html(array $options, string $selected): string
{
    $out = '';
    foreach ($options as $v => $label) $out .= '<option value="' . e($v) . '"' . ((string)$v === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    return $out;
}
function status_badge(string $status): string
{
    $map = ['confirmed' => 'green', 'completed' => 'blue', 'pending' => 'amber', 'canceled' => 'red', 'no_show' => 'gray', 'paid' => 'green', 'unpaid' => 'amber',
        'refunded' => 'gray', 'not_required' => 'gray', 'active' => 'green', 'suspended' => 'red', 'trial' => 'amber', 'expired' => 'red', 'info' => 'blue', 'warning' => 'amber',
        'error' => 'red', 'security' => 'red', 'sent' => 'green', 'failed' => 'red', 'logged' => 'gray', 'queued' => 'amber', 'success' => 'green', 'initialized' => 'amber'];
    $label = $status === 'not_required' ? 'free' : str_replace('_', ' ', $status);
    return '<span class="badge-' . ($map[$status] ?? 'gray') . '">' . e($label) . '</span>';
}
function stat_card(string $label, $value, string $note = '', string $valueClass = ''): string
{
    return '<div class="card-pad"><p class="stat-label">' . e($label) . '</p><p class="stat-value ' . $valueClass . '">' . e($value) . '</p>' . ($note ? '<p class="mt-1 text-xs text-slate-400">' . e($note) . '</p>' : '') . '</div>';
}
function csv_download(string $filename, array $header, array $lines): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $header);
    // neutralise spreadsheet formulas
    foreach ($lines as $line) fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@\t]/', (string)$v) ? "'" . $v : $v, $line));
    exit;
}
