<?php
/* Business websites: templates, pages made of sections, and the page renderer. */
require_once __DIR__ . '/layout.php';

require_once __DIR__ . '/business_types.php';

/** Installed templates: every folder in templates/ that has a template.php. Drop a new folder in and it appears. */
function site_templates(): array
{
    static $all = null;
    if ($all !== null) return $all;
    $all = [];
    foreach (glob(__DIR__ . '/../templates/*/template.php') as $file) {
        $key = basename(dirname($file));
        $t = require $file;
        if (!preg_match('/^[a-z0-9-]+$/', $key) || !is_array($t) || !isset($t['name'], $t['home'])) continue;
        $all[$key] = $t + ['about' => '', 'accent' => '#0f766e', 'button' => 'Book now', 'hero' => 'split', 'order' => 100];
        $all[$key]['label'] = $t['name'];
    }
    uasort($all, fn ($a, $b) => $a['order'] <=> $b['order']);
    return $all;
}
const DEFAULT_TEMPLATE = 'ember';
function template_key(string $key): string { return isset(site_templates()[$key]) ? $key : DEFAULT_TEMPLATE; }

/** The template's picture, shown where one is chosen. */
function template_preview_image(string $key): string
{
    return is_file(__DIR__ . "/../templates/$key/preview.jpg") ? asset("templates/$key/preview.jpg") . '?v=' . filemtime(__DIR__ . "/../templates/$key/preview.jpg") : '';
}

/** Section kinds the editor offers. Field kinds: line, area, image, images. */
function section_types(): array
{
    return [
        'hero'     => ['Header banner', ['kicker' => ['Small line above', 'line'], 'title' => ['Heading', 'line'], 'text' => ['Short text', 'area'], 'button' => ['Button text', 'line'], 'image' => ['Photo', 'image'], 'inset' => ['Second photo (some templates)', 'image']]],
        'features' => ['Three points', ['title' => ['Heading', 'line'], 'items' => ['One per line: Point | Short text', 'area']]],
        'stats'    => ['Figures from your account', ['title' => ['Heading', 'line']]],
        'text'     => ['Text and photo', ['title' => ['Heading', 'line'], 'text' => ['Text', 'area'], 'image' => ['Photo', 'image']]],
        'services' => ['Services and prices', ['title' => ['Heading', 'line'], 'text' => ['Short text', 'area']]],
        'team'     => ['Team', ['title' => ['Heading', 'line']]],
        'gallery'  => ['Photo gallery', ['title' => ['Heading', 'line'], 'images' => ['Photos', 'images']]],
        'reviews'  => ['Client reviews', ['title' => ['Heading', 'line']]],
        'faq'      => ['Questions and answers', ['title' => ['Heading', 'line'], 'items' => ['One per line: Question | Answer', 'area']]],
        'hours'    => ['Opening hours', ['title' => ['Heading', 'line']]],
        'contact'  => ['Contact details', ['title' => ['Heading', 'line'], 'text' => ['Short text', 'area']]],
        'cta'      => ['Booking call to action', ['title' => ['Heading', 'line'], 'text' => ['Short text', 'area'], 'button' => ['Button text', 'line']]],
        'booking'  => ['Booking form', ['title' => ['Heading', 'line']]],
    ];
}

/** Page addresses that would clash with the platform's own. */
const RESERVED_PAGES = ['s', 'manage', 'booking', 'api', 'assets', 'uploads', 'owner', 'staff', 'onboarding', 'integrations', 'webhook', 'includes',
    'themes', 'tests', 'database', 'cron', 'vendor', 'storage', 'node_modules', 'index', 'gate', 'login', 'logout', 'signup', 'forgot', 'reset',
    'verify', 'invite', 'check-email', 'notifications', 'terms', 'privacy', 'config', 'db', 'sitemap'];

function section(string $type, array $data = []): array { return ['type' => $type, 'data' => $data]; }

/** The pages a template installs, with starter words and pictures for this kind of business. */
function template_pages(string $key, array $sf): array
{
    $tpl = site_templates()[template_key($key)];
    $name = $sf['name'];
    $label = (string)val('SELECT industry_label FROM tenants WHERE id = ?', [$sf['tenant_id']]);
    $w = business_words((string)($sf['industry'] ?? 'general'), $name, $label);
    $photo = business_photos((string)($sf['industry'] ?? 'general'));
    $faq = "How do I book? | Choose a service, pick a time and leave your details. You get a confirmation straight away.\nCan I change my booking? | Yes. Use the link in your confirmation email to move or cancel it.\nDo I need an account? | No.";

    $make = [
        'hero' => section('hero', ['kicker' => $w['kicker'], 'title' => $w['headline'], 'text' => $w['intro'], 'button' => $tpl['button'], 'image' => $photo['hero'], 'inset' => $photo['about']]),
        'text' => section('text', ['title' => $w['about_title'], 'text' => $w['about'], 'image' => $photo['about']]),
        'features' => section('features', ['title' => 'What you can expect', 'items' => $w['points']]),
        'stats' => section('stats', ['title' => '']),
        'services' => section('services', ['title' => 'Services and prices', 'text' => 'Choose a service to book it.']),
        'gallery' => section('gallery', ['title' => 'Our work', 'images' => $photo['work']]),
        'team' => section('team', ['title' => 'Meet the team']),
        'reviews' => section('reviews', ['title' => 'What clients say']),
        'hours' => section('hours', ['title' => 'Opening hours']),
        'contact' => section('contact', ['title' => 'Find us', 'text' => 'Questions? Reach us here.']),
        'cta' => section('cta', ['title' => 'Ready when you are', 'text' => 'Booking takes under a minute.', 'button' => $tpl['button']]),
    ];
    $page = fn (string $slug, string $title, array $sections, bool $nav = true) => compact('slug', 'title', 'sections', 'nav');
    return [
        $page('home', 'Home', array_values(array_filter(array_map(fn ($s) => $make[$s] ?? null, $tpl['home'])))),
        $page('about', 'About', [$make['text'], $make['features'], $make['stats'], $make['cta']]),
        $page('services', 'Services', [$make['services'], section('faq', ['title' => 'Good to know', 'items' => $faq]), $make['cta']]),
        $page('gallery', 'Gallery', [section('gallery', ['title' => 'Our work', 'images' => [...$photo['work'], $photo['hero'], $photo['about']]]), $make['cta']]),
        $page('team', 'Team', [$make['team'], $make['reviews'], $make['cta']]),
        $page('contact', 'Contact', [$make['contact'], $make['hours']]),
        $page('book', 'Book', [section('booking', ['title' => 'Book an appointment'])], false),
    ];
}

/**
 * Installs a template on one website as a draft. Nothing the public sees changes until it is published:
 * a page with the same address keeps its published version, and a new page stays hidden.
 */
function install_template(array $sf, string $key): void
{
    $key = template_key($key);
    $own = db()->inTransaction();
    if (!$own) db()->beginTransaction();
    $have = array_column(rows('SELECT id, slug FROM site_pages WHERE storefront_id = ? AND tenant_id = ?', [$sf['id'], $sf['tenant_id']]), 'id', 'slug');
    $pages = template_pages($key, $sf);
    foreach ($pages as $i => $p) {
        $data = ['title' => $p['title'], 'is_home' => $i === 0 ? 1 : 0, 'in_nav' => $p['nav'] ? 1 : 0, 'sort_order' => $i, 'draft' => json_encode($p['sections']), 'updated_at' => now_utc()];
        if (isset($have[$p['slug']])) {
            q('UPDATE site_pages SET title = ?, is_home = ?, in_nav = ?, sort_order = ?, draft = ?, updated_at = ? WHERE id = ?', [...array_values($data), $have[$p['slug']]]);
        } else insert('site_pages', ['tenant_id' => $sf['tenant_id'], 'storefront_id' => $sf['id'], 'slug' => $p['slug']] + $data);
    }
    // pages the new template does not have stay, but only one home page
    $slugs = array_column($pages, 'slug');
    q('UPDATE site_pages SET is_home = 0 WHERE storefront_id = ? AND slug NOT IN (' . implode(',', array_fill(0, count($slugs), '?')) . ')', [$sf['id'], ...$slugs]);
    q('UPDATE storefronts SET draft_theme = ? WHERE id = ? AND tenant_id = ?', [$key, $sf['id'], $sf['tenant_id']]);
    if (!$own) db()->commit();
}

/** Makes the draft public. */
function publish_site(array $sf): void
{
    q('UPDATE site_pages SET published = draft WHERE storefront_id = ? AND tenant_id = ?', [$sf['id'], $sf['tenant_id']]);
    $settings = site_settings((array)row('SELECT settings FROM storefronts WHERE id = ? AND tenant_id = ?', [$sf['id'], $sf['tenant_id']]));
    foreach ((array)($settings['design_draft'] ?? []) as $k => $v) { if ($v === '') unset($settings[$k]); else $settings[$k] = $v; }
    unset($settings['design_draft']);
    q('UPDATE storefronts SET theme = COALESCE(draft_theme, theme), draft_theme = NULL, settings = ? WHERE id = ? AND tenant_id = ?', [json_encode($settings), $sf['id'], $sf['tenant_id']]);
}
/** Hides the website from the public; the draft is kept. */
function unpublish_site(array $sf): void
{
    q('UPDATE storefronts SET draft_theme = COALESCE(draft_theme, theme) WHERE id = ? AND tenant_id = ?', [$sf['id'], $sf['tenant_id']]);
    q('UPDATE site_pages SET published = NULL WHERE storefront_id = ? AND tenant_id = ?', [$sf['id'], $sf['tenant_id']]);
}
function site_is_live(int $storefrontId): bool { return (bool)val('SELECT 1 FROM site_pages WHERE storefront_id = ? AND published IS NOT NULL LIMIT 1', [$storefrontId]); }

/** A website with no pages yet gets them as a draft the first time they are needed. */
function ensure_pages(array $sf): void
{
    if (!val('SELECT 1 FROM site_pages WHERE storefront_id = ?', [$sf['id']])) install_template($sf, $sf['theme']);
}

function site_settings(array $sf): array { return json_decode((string)($sf['settings'] ?? ''), true) ?: []; }
function page_sections(?string $json): array { return json_decode((string)$json, true) ?: []; }

const SITE_FONTS = ['' => 'Template font', 'Outfit' => 'Outfit (rounded, modern)', 'Inter' => 'Inter (plain, clear)', 'Cormorant Garamond' => 'Cormorant (elegant serif)'];

/** Colours and font: what is public, or with the draft on top. */
function site_design(array $settings, bool $draft): array
{
    $out = array_intersect_key($settings, array_flip(['accent', 'dark', 'bg', 'font']));
    if ($draft) $out = array_merge($out, (array)($settings['design_draft'] ?? []));
    return array_filter($out, fn ($v) => is_string($v) && $v !== '');
}

/** Black or white, whichever reads on this colour. */
function readable_on(string $hex): string
{
    [$r, $g, $b] = sscanf($hex, '#%2x%2x%2x');
    return ($r * 299 + $g * 587 + $b * 114) / 1000 > 150 ? '#171512' : '#ffffff';
}

/** Style rules that put the owner's choices over the template's own. */
function design_css(array $design, string $templateAccent): string
{
    $hex = fn (string $k) => preg_match('/^#[0-9a-f]{6}$/i', $design[$k] ?? '') ? $design[$k] : '';
    $vars = '--accent:' . ($hex('accent') ?: $templateAccent) . ';';
    if ($c = $hex('accent')) $vars .= '--on-accent:' . readable_on($c) . ';';
    if ($c = $hex('dark')) $vars .= "--deep:$c;--on-deep:" . readable_on($c) . ';';
    if ($c = $hex('bg')) {
        $ink = readable_on($c);
        $vars .= "--bg:$c;--ink:$ink;--card:color-mix(in srgb,$c 94%,$ink);--line:color-mix(in srgb,$ink 15%,transparent);";
    }
    if (isset(SITE_FONTS[$design['font'] ?? '']) && ($design['font'] ?? '') !== '') $vars .= "--head:'{$design['font']}',system-ui,sans-serif;";
    return "body{{$vars}}";
}

/** Only images Bookie saved itself are ever shown. */
function site_image(string $path): string { return preg_match('~^(uploads/[a-f0-9]+\.(jpg|png|webp)|assets/photos/[a-z_]+/[a-z0-9-]+\.jpg)$~', $path) ? asset($path) : ''; }

/** "A | B" per line. */
function pipe_lines(string $text): array
{
    $out = [];
    foreach (preg_split('/\R/', $text) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') $out[] = $parts;
    }
    return $out;
}

/** Figures taken from the account itself, so a website never claims anything untrue. */
function site_figures(array $d): array
{
    $out = [];
    if (count($d['services']) > 1) $out[] = [(string)count($d['services']), 'services to choose from'];
    if (count($d['team']) > 1) $out[] = [(string)count($d['team']), 'people on the team'];
    if (count($d['reviews']) > 2) $out[] = [number_format(array_sum(array_column($d['reviews'], 'rating')) / count($d['reviews']), 1) . '★', 'from client reviews'];
    if ($d['hours']) $out[] = [(string)count($d['hours']), 'days a week open'];
    return array_slice($out, 0, 4);
}

/** Everything the sections of one website can show. */
function site_data(array $tenant, array $sf): array
{
    $tid = (int)$tenant['id'];
    $hours = [];
    foreach (rows('SELECT day_of_week d, MIN(start_time) a, MAX(end_time) b FROM availability WHERE tenant_id = ? GROUP BY day_of_week ORDER BY day_of_week', [$tid]) as $h) {
        $hours[['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$h['d']]] = date('g:i A', strtotime($h['a'])) . ' to ' . date('g:i A', strtotime($h['b']));
    }
    return [
        'tenant' => $tenant, 'sf' => $sf, 'settings' => site_settings($sf), 'hours' => $hours,
        'services' => public_services($tid, (int)$sf['id']),
        'team' => rows('SELECT name, position, avatar_url FROM users WHERE tenant_id = ? AND is_active = 1 AND is_provider = 1 AND account_id IS NOT NULL ORDER BY name LIMIT 12', [$tid]),
        'reviews' => rows('SELECT name, rating, comment FROM reviews WHERE tenant_id = ? AND is_visible = 1 ORDER BY id DESC LIMIT 9', [$tid]),
    ];
}

function render_section(array $s, array $d, bool $preview): void
{
    $type = $s['type'];
    $v = $s['data'] ?? [];
    $title = e($v['title'] ?? '');
    $text = nl2br(e($v['text'] ?? ''));
    $edit = !empty($d['edit']);   // the editor's page: everything written is marked so it can be changed in place
    $mark = fn (string $key, string $hint = '') => $edit ? ' data-edit="' . $key . '"' . ($hint !== '' ? ' data-hint="' . e($hint) . '"' : '') : '';
    $head = ($title !== '' || $edit ? '<h2' . $mark('title', 'Heading') . ">$title</h2>" : '') . (($text !== '' || ($edit && $type === 'cta')) && $type !== 'text' ? '<p class="lead"' . $mark('text', 'Short text') . ">$text</p>" : '');
    $book = fn (string $label) => $edit ? '<span class="btn"' . $mark('button', 'Button') . '>' . e($label ?: 'Book now') . '</span>' : '<button type="button" class="btn" data-book="">' . e($label ?: 'Book now') . '</button>';
    $empty = fn (string $hint) => $preview ? '<p class="empty">' . $hint . '</p>' : '';
    $t = $d['tenant'];

    if ($type === 'hero') {
        $img = site_image((string)($v['image'] ?? ''));
        $inset = site_image((string)($v['inset'] ?? ''));
        $facts = '';
        foreach (site_figures($d) as [$figure, $label]) $facts .= '<li><b>' . e($figure) . '</b><span>' . e($label) . '</span></li>';
        echo '<section class="hero hero-' . e($d['hero']) . ($img ? ' has-image' : '') . '"' . ($img ? ' style="--hero-image:url(\'' . e($img) . '\')"' : '') . '>'
            . '<div class="hero-media">' . ($img ? '<img src="' . e($img) . '" alt=""' . ($edit ? ' data-img="image"' : '') . '>' : '') . '</div><div class="wrap"><div class="hero-copy">'
            . (($v['kicker'] ?? '') !== '' || $edit ? '<p class="kicker"' . $mark('kicker', 'Small line') . '>' . e($v['kicker'] ?? '') . '</p>' : '') . '<h1' . $mark('title', 'Heading') . ">$title</h1>" . ($text !== '' || $edit ? '<p class="intro"' . $mark('text', 'Short text') . ">$text</p>" : '') . $book((string)($v['button'] ?? '')) . '</div>'
            . '<div class="hero-side">' . ($inset ? '<img class="hero-inset" src="' . e($inset) . '" alt=""' . ($edit ? ' data-img="inset"' : '') . '>' : '') . ($facts !== '' ? "<ul class=\"hero-facts\">$facts</ul>" : '') . '</div></div>'
            . '<span class="hero-word" aria-hidden="true">' . e($d['sf']['name']) . '</span></section>';
        return;
    }
    $body = '';
    if ($type === 'text') {
        $img = site_image((string)($v['image'] ?? ''));
        $body = '<div class="split' . ($img ? '' : ' single') . '"><div>' . ($title !== '' || $edit ? '<h2' . $mark('title', 'Heading') . ">$title</h2>" : '') . '<p' . $mark('text', 'Write something') . ($edit ? ' data-multi' : '') . ">$text</p></div>" . ($img ? '<img src="' . e($img) . '" alt=""' . ($edit ? ' data-img="image"' : '') . '>' : '') . '</div>';
        $head = '';
    } elseif ($type === 'features') {
        $n = 0;
        foreach (pipe_lines((string)($v['items'] ?? '')) as [$point, $more]) $body .= '<article' . ($edit ? ' data-item' : '') . '><i>' . sprintf('%02d', ++$n) . '</i><h3' . ($edit ? ' data-part="0"' : '') . '>' . e($point) . '</h3><p' . ($edit ? ' data-part="1"' : '') . '>' . e($more) . '</p></article>';
        $body = $body !== '' ? "<div class=\"features\">$body</div>" : $empty('One point per line: Point | Short text.');
    } elseif ($type === 'stats') {
        foreach (site_figures($d) as [$figure, $label]) $body .= '<li><b>' . e($figure) . '</b><span>' . e($label) . '</span></li>';
        if ($body === '') return;
        $body = "<ul class=\"stats\">$body</ul>";
    } elseif ($type === 'services') {
        $category = '';
        foreach ($d['services'] as $x) {
            if ($x['category'] !== $category) $body .= ($category !== '' ? '</div>' : '') . '<h3>' . e($category = $x['category']) . '</h3><div class="services">';
            $price = (float)$x['price'] > 0 ? money((float)$x['price'], $t['currency']) : 'Free';
            $body .= '<button type="button" class="service" data-book="' . e($x['slug']) . '"><span><b>' . e($x['name']) . '</b><small>' . (int)$x['duration_minutes'] . ' min</small></span><strong>' . e($price) . '</strong></button>';
        }
        $body = $category !== '' ? "$body</div>" : $empty('Your services appear here. Add them under Services.');
    } elseif ($type === 'team') {
        foreach ($d['team'] as $m) {
            $body .= '<figure>' . ($m['avatar_url'] ? '<img src="' . asset($m['avatar_url']) . '" alt="">' : '<span class="initial">' . e(strtoupper(mb_substr($m['name'], 0, 1))) . '</span>')
                . '<figcaption><b>' . e($m['name']) . '</b><small>' . e($m['position']) . '</small></figcaption></figure>';
        }
        $body = $body !== '' ? "<div class=\"team\">$body</div>" : $empty('Your team appears here.');
    } elseif ($type === 'gallery') {
        foreach ((array)($v['images'] ?? []) as $k => $p) if ($src = site_image((string)$p)) $body .= '<img src="' . e($src) . '" alt=""' . ($edit ? " data-img=\"images\" data-k=\"$k\"" : ' loading="lazy"') . '>';
        if ($body === '' && !$preview) return;
        $body = $body !== '' ? "<div class=\"gallery\">$body</div>" : $empty('Add photos in the editor. This part stays hidden until you do.');
    } elseif ($type === 'reviews') {
        foreach ($d['reviews'] as $r) {
            $body .= '<blockquote><span class="stars">' . str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) . '</span><p>' . e($r['comment']) . '</p><cite>' . e($r['name']) . '</cite></blockquote>';
        }
        if ($body === '' && !$preview) return;
        $body = $body !== '' ? "<div class=\"cards\">$body</div>" : $empty('Reviews from your clients appear here after their visits.');
    } elseif ($type === 'faq') {
        foreach (pipe_lines((string)($v['items'] ?? '')) as [$question, $answer]) $body .= $edit ? '<details open data-item><summary><span data-part="0">' . e($question) . '</span></summary><p data-part="1">' . e($answer) . '</p></details>' : '<details><summary>' . e($question) . '</summary><p>' . e($answer) . '</p></details>';
    } elseif ($type === 'hours') {
        foreach ($d['hours'] as $day => $h) $body .= '<li><span>' . $day . '</span><span>' . $h . '</span></li>';
        $body = $body !== '' ? "<ul class=\"hours\">$body</ul>" : $empty('Your opening hours appear here.');
    } elseif ($type === 'contact') {
        foreach (['Phone' => [$t['phone'], 'tel:'], 'Email' => [$t['email'], 'mailto:'], 'Address' => [$t['address'], '']] as $label => [$value, $scheme]) {
            if (!$value) continue;
            $body .= '<li><b>' . $label . '</b>' . ($scheme ? '<a href="' . $scheme . e($value) . '">' . e($value) . '</a>' : '<span>' . e($value) . '</span>') . '</li>';
        }
        $body = $body !== '' ? "<ul class=\"contact\">$body</ul>" : $empty('Add a phone, email or address under Settings.');
    } elseif ($type === 'cta') {
        echo '<section class="cta"><div class="wrap">' . $head . $book((string)($v['button'] ?? '')) . '</div></section>';
        return;
    } elseif ($type === 'booking') {
        $body = '<iframe class="booking-frame" title="Book an appointment" src="' . e($d['widget']) . '"></iframe>';
    } else return;
    echo '<section class="block block-' . $type . '"><div class="wrap">' . $head . $body . '</div></section>';
}

/**
 * A whole website page. $pages are the site's visible pages, $link turns a page into its address,
 * $deep opens the booking pop-up on a service.
 */
function render_site(array $tenant, array $sf, array $pages, array $page, array $sections, callable $link, bool $preview = false, string $deep = '', string $banner = '', bool $edit = false): void
{
    $d = site_data($tenant, $sf);
    $set = $d['settings'];
    // a preview shows the template being tried; the public sees the published one
    $key = template_key((string)($preview ? ($sf['draft_theme'] ?? '') ?: $sf['theme'] : $sf['theme']));
    $d['hero'] = site_templates()[$key]['hero'];
    $design = site_design($set, $preview);
    $d['edit'] = $edit;
    $d['widget'] = url('booking/widget_embed.php?tenant=' . $tenant['slug'] . '&storefront=' . $sf['slug']);
    $title = ($page['is_home'] ? $sf['name'] : $page['title'] . ' · ' . $sf['name']);
    $about = $set['meta_description'] ?? ($sf['hero_subtitle'] ?: "Book {$sf['name']} online.");
    $logo = $tenant['logo_url'] ? '<img src="' . asset($tenant['logo_url']) . '" alt="' . e($sf['name']) . '">' : '<span class="initial">' . e(strtoupper(mb_substr($sf['name'], 0, 1))) . '</span>';
    // a wide logo already spells the name, so the written name steps aside
    $shape = $tenant['logo_url'] ? @getimagesize(__DIR__ . '/../' . $tenant['logo_url']) : false;
    $brandClass = 'brand' . ($shape && $shape[0] > $shape[1] * 1.8 ? ' wide' : '') . (!empty($set['logo_plate']) && $tenant['logo_url'] ? ' plate' : '');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title><meta name="description" content="' . e($about) . '">'
        . '<meta property="og:title" content="' . e($title) . '"><meta property="og:description" content="' . e($about) . '"><meta property="og:type" content="website">'
        . ($preview ? '<meta name="robots" content="noindex">' : '<link rel="canonical" href="' . e($link($page)) . '">')
        . '<link rel="icon" href="' . asset($tenant['logo_url'] ?: 'assets/images/logo.svg') . '"><link rel="stylesheet" href="' . asset('assets/css/fonts.css') . '">'
        . '<link rel="stylesheet" href="' . asset('assets/css/site.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/site.css') . '">'
        . '<link rel="stylesheet" href="' . asset("templates/$key/style.css") . '?v=' . (int)@filemtime(__DIR__ . "/../templates/$key/style.css") . '"><style>' . design_css($design, site_templates()[$key]['accent']) . '</style>'
        . ($edit ? '<link rel="stylesheet" href="' . asset('assets/css/canvas.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/canvas.css') . '"><script defer src="' . asset('assets/js/canvas.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/canvas.js') . '"></script>' : '')
        . '<script defer src="' . asset('assets/js/site.js') . '"></script></head>'
        . '<body class="tpl-' . $key . ' page-' . e($page['is_home'] ? 'home' : $page['slug']) . '" data-widget="' . e($d['widget']) . '" data-deep="' . e($deep) . '">';

    echo $banner . '<header><div class="wrap"><a class="' . $brandClass . '" href="' . e($link($pages[0] ?? $page)) . '">' . $logo . '<b>' . e($sf['name']) . '</b></a>'
        . '<button type="button" class="menu" aria-label="Menu" data-menu>☰</button><nav>';
    foreach ($pages as $p) if ($p['in_nav']) echo '<a href="' . e($link($p)) . '"' . ((int)$p['id'] === (int)$page['id'] ? ' aria-current="page"' : '') . '>' . e($p['title']) . '</a>';
    echo '<button type="button" class="btn small" data-book="">Book now</button></nav></div></header><main>';
    // inner pages open with their name
    if (!$page['is_home'] && !in_array('hero', array_column($sections, 'type'), true)) echo '<section class="page-head"><div class="wrap"><h1' . ($edit ? ' data-page="title"' : '') . '>' . e($page['title']) . '</h1></div></section>';
    $manage = ['services' => 'owner/services.php', 'team' => 'owner/staff.php', 'hours' => 'owner/staff.php', 'contact' => 'owner/settings.php', 'reviews' => 'owner/reviews.php'];
    foreach ($sections as $i => $s) {
        if (!$edit) { render_section($s, $d, $preview); continue; }
        ob_start();
        render_section($s, $d, $preview);
        $photos = array_intersect(['image', 'images'], array_keys(section_types()[$s['type']][1] ?? []));
        $tag = '<section data-sec="' . $i . '" data-label="' . e(section_types()[$s['type']][0] ?? '') . '" data-photos="' . implode(',', $photos) . '"'
            . (in_array($s['type'], ['features', 'faq'], true) ? ' data-items="1"' : '') . (isset($manage[$s['type']]) ? ' data-auto="' . e(url($manage[$s['type']])) . '"' : '') . ' ';
        echo preg_replace('/^<section /', $tag, (string)ob_get_clean(), 1);
    }
    if (!$sections) echo '<section class="block"><div class="wrap"><p class="empty">This page is empty.</p></div></section>';
    echo '</main><footer><div class="wrap"><div><b>' . e($sf['name']) . '</b><p' . ($edit ? ' data-setting="footer" data-hint="Add a line about your business"' : '') . '>' . e($set['footer'] ?? ($tenant['description'] ?: '')) . '</p></div><div class="links">';
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $k => $label) {
        if (preg_match('~^https://~i', $set[$k] ?? '')) echo '<a href="' . e($set[$k]) . '" rel="noopener" target="_blank">' . $label . '</a>';
    }
    foreach ([$tenant['phone'], $tenant['email']] as $value) if ($value) echo '<span>' . e($value) . '</span>';
    echo '</div></div><p class="wrap fine">© ' . gmdate('Y') . ' ' . e($tenant['name']) . ' · Booking by Bookie</p></footer>';
    $wa = preg_replace('/\D/', '', $set['whatsapp'] ?? '');
    if (strlen($wa) >= 7) echo '<a class="whatsapp" href="https://wa.me/' . $wa . '" target="_blank" rel="noopener">WhatsApp us</a>';
    echo '<dialog id="bookmodal"><form method="dialog"><button aria-label="Close">✕</button></form><iframe title="Book"></iframe></dialog></body></html>';
}
