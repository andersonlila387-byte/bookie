<?php
/* Bookie marketing page. Every product picture is a real screenshot (assets/images/app-*.png). */
require __DIR__ . '/includes/bootstrap.php';
if (tenant_host_slug() !== null) { require __DIR__ . '/booking/store.php'; exit; }
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/catalog.php';
require __DIR__ . '/includes/bachs.php';

$country = isset(bookie_countries()[get('country')]) ? get('country') : 'NG';
[$countryName, $cur, $symbol] = bookie_countries()[$country];
$billCur = bachs_supports($cur) ? $cur : 'USD';   // show the currency the plan is charged in
$plans = rows('SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY sort_order');
$industries = bookie_industries();
$trial = BOOKIE_TRIAL_DAYS;

$h2 = 'text-balance text-[2rem] font-medium leading-[1.12] tracking-tight md:text-[2.75rem]';
$eyebrow = fn(string $t) => '<p class="mb-3 flex items-center justify-center gap-2 text-xs font-semibold text-brand-700"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>' . $t . '</p>';
$head = fn(string $kicker, string $title, string $sub = '') => '<div class="mx-auto max-w-2xl text-center">' . $eyebrow($kicker) . '<h2 class="' . $h2 . '">' . $title . '</h2>' . ($sub ? '<p class="mx-auto mt-4 max-w-md text-sm leading-6 text-slate-500">' . $sub . '</p>' : '') . '</div>';
$grad = 'bg-gradient-to-br from-brand-800 to-brand-500';
$chip = fn(string $i) => '<span class="mx-1 inline-grid h-9 w-9 place-items-center rounded-[10px] align-[-2px] text-white shadow-lg md:h-12 md:w-12 md:align-[-4px] ' . $grad . '">' . icon($i, 'h-5 w-5 md:h-7 md:w-7') . '</span>';
$tile = fn(string $i) => '<span class="grid h-10 w-10 place-items-center rounded-xl text-white shadow-lg shadow-brand-700/20 ' . $grad . '">' . icon($i) . '</span>';
$primary = 'inline-block rounded-full bg-gradient-to-b from-brand-600 to-brand-800 px-6 py-3 text-center text-sm font-semibold text-white shadow-lg shadow-brand-700/30 transition hover:-translate-y-0.5';
$secondary = 'inline-block rounded-full border border-slate-200 bg-white px-6 py-3 text-center text-sm font-semibold shadow-sm transition hover:-translate-y-0.5';
$shot = fn(string $name, string $alt, string $class = '') => '<img src="' . asset("assets/images/$name.png") . '" alt="' . e($alt) . '" loading="lazy" class="w-full ' . $class . '">';
/** a screenshot inside a gradient panel, cropped from the top */
$panel = fn(string $name, string $alt, string $h = 'h-56') => '<div class="overflow-hidden rounded-xl px-4 pt-4 ' . $grad . '"><div class="overflow-hidden rounded-t-lg bg-white shadow-xl ' . $h . '">' . $shot($name, $alt, $name === 'app-booking' ? 'h-full object-cover object-top' : 'ml-[-31%] !w-[150%] max-w-none') . '</div></div>';
$menu = ['#features' => 'Features', '#how' => 'How it works', '#templates' => 'Templates', '#pricing' => 'Pricing', '#faq' => 'FAQ'];

html_head('Bookie · Booking software for your business', 'bg-white font-sans text-slate-900 antialiased');
?>
<style>html{scroll-behavior:smooth;scroll-padding-top:6rem} @keyframes tick{to{transform:translateX(-50%)}} @media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}html{scroll-behavior:auto}} summary::-webkit-details-marker{display:none}</style>

<header class="fixed inset-x-0 top-4 z-30 px-3">
  <div class="relative mx-auto max-w-4xl">
    <div class="flex items-center gap-3 rounded-full bg-slate-900 py-2 pl-3 pr-2 text-white shadow-2xl">
      <a href="<?= url() ?>" class="mr-auto flex items-center gap-2"><?= bookie_logo(true, 'h-8 w-8') ?></a>
      <nav class="mr-auto hidden gap-6 text-xs text-white/70 lg:flex"><?php foreach ($menu as $href => $label) echo '<a class="hover:text-white" href="' . $href . '">' . $label . '</a>'; ?></nav>
      <a class="hidden px-2 text-xs font-semibold lg:block" href="<?= url('login.php') ?>">Log in</a>
      <a class="rounded-full bg-gradient-to-b from-brand-500 to-brand-700 px-4 py-2.5 text-xs font-semibold" href="<?= url('signup.php') ?>">Start free trial</a>
      <button type="button" class="grid h-9 w-9 place-items-center rounded-full bg-white/10 lg:hidden" data-toggle="#site-menu" aria-controls="site-menu" aria-expanded="false" aria-label="Menu"><?= icon('list') ?></button>
    </div>
    <nav id="site-menu" class="mt-2 hidden rounded-2xl bg-slate-900 p-3 text-sm text-white shadow-2xl lg:!hidden" aria-label="Mobile">
      <?php foreach ($menu as $href => $label) echo '<a class="block rounded-lg px-3 py-3 hover:bg-white/10" href="' . $href . '">' . $label . '</a>'; ?>
      <a class="mt-1 block rounded-lg border-t border-white/10 px-3 py-3 font-semibold hover:bg-white/10" href="<?= url('login.php') ?>">Log in</a>
    </nav>
  </div>
</header>

<main id="top">

<!-- hero -->
<section class="relative px-5 pb-12 pt-32 text-center md:pt-40">
  <svg class="pointer-events-none absolute inset-0 h-full w-full text-slate-100" viewBox="0 0 1200 500" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M90 0v150l70 70v150l-70 70v60M1110 0v150l-70 70v150l70 70v60M230 0v90l60 60v200l-60 60v90M970 0v90l-60 60v200l60 60v90"/></svg>
  <div class="relative">
    <p class="mx-auto mb-6 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 text-xs font-medium shadow-sm"><span class="grid h-5 w-5 place-items-center rounded-full bg-brand-700 text-white"><?= icon('calendar', 'h-3 w-3') ?></span>Booking software for service businesses</p>
    <h1 class="mx-auto max-w-4xl text-[2.6rem] font-medium leading-[1.1] tracking-tight md:text-[4.25rem]">Your <?= $chip('calendar') ?> Appointments,<br>Your Rules <?= $chip('clock') ?></h1>
    <p class="mx-auto mt-5 max-w-lg text-[15px] leading-7 text-slate-500">Take bookings, organise your staff and collect payments from a single dashboard, with a booking page that carries your own name.</p>
    <div class="mt-7 flex flex-wrap justify-center gap-3"><a class="<?= $primary ?>" href="<?= url('signup.php') ?>">Start free trial</a><a class="<?= $secondary ?>" href="#how">How Bookie works</a></div>
    <p class="mt-5 flex items-center justify-center gap-2 text-xs text-slate-500"><span class="text-brand-600">✓</span><?= $trial ?> days free. No card needed to start.</p>
  </div>
</section>

<!-- dashboard screenshot -->
<section class="px-3 md:px-6">
  <div class="mx-auto max-w-6xl overflow-hidden rounded-3xl px-3 pt-6 md:px-12 md:pt-14 <?= $grad ?>">
    <div class="overflow-hidden rounded-t-xl bg-white shadow-2xl md:rounded-t-2xl"><img src="<?= asset('assets/images/app-dashboard.png') ?>" alt="The Bookie owner dashboard" width="1440" height="900" class="block h-auto w-full"></div>
  </div>
</section>

<!-- trades strip -->
<section aria-label="Businesses we serve" class="overflow-hidden whitespace-nowrap py-9 text-base font-bold text-slate-300">
  <div class="inline-block animate-[tick_45s_linear_infinite]"><?php for ($k = 0; $k < 2; $k++) foreach ($industries as $i) echo '<span class="mx-7 inline-flex items-center gap-2 align-middle">' . icon($i['icon']) . e($i['label']) . '</span>'; ?></div>
</section>

<!-- problem -->
<section class="mx-auto max-w-5xl px-5 py-20">
  <?= $head('The problem', "Your Diary Shouldn't Run Your Whole Day.", 'Plenty of shops still book through chat threads, a paper book and a good memory. That holds up until it gets busy.') ?>
  <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"><?php foreach ([
      ['bell', 'Messages all day', 'You stop mid-service to answer “what time are you free?” again and again.'],
      ['calendar', 'Clashing slots', 'The same hour gets promised twice, and one client has to wait or leave.'],
      ['chart', 'Guesswork', 'Without records you cannot tell which days earn and which sit empty.'],
      ['card', 'Lost income', 'A client forgets, never calls, and the chair stays empty with nothing paid.'],
  ] as [$i, $t, $p]) echo '<article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_8px_30px_rgb(15,23,42,.06)]">' . $tile($i) . '<h3 class="mt-8 font-semibold">' . $t . '</h3><p class="mt-2 text-xs leading-5 text-slate-500">' . $p . '</p></article>'; ?></div>
</section>

<!-- solution -->
<section id="features" class="bg-slate-50 px-5 py-20"><div class="mx-auto max-w-5xl">
  <?= $head('The Bookie solution', 'One Screen. The Whole Shop on It.', 'Your page, services, staff, payments and clients sit in one place and stay in step.') ?>
  <div class="mt-12 grid gap-4 md:grid-cols-3"><?php foreach ([
      ['app-appointments', 'Appointments', 'Bookings by time, staff member and service, with only free slots on offer.'],
      ['app-staff', 'Team', 'Invite staff by email. Everyone gets a sign-in, their own hours and their own time off.'],
      ['app-booking', 'Online booking', 'Clients pick a service, a person and a time, and can pay as they book.'],
  ] as [$img, $t, $p]) echo '<article class="rounded-2xl border border-slate-100 bg-white p-3">' . $panel($img, "$t screen in Bookie") . '<div class="p-2 pt-4"><h3 class="font-semibold">' . $t . '</h3><p class="mt-2 text-xs leading-5 text-slate-500">' . $p . '</p></div></article>'; ?></div>

  <div id="ways" class="mt-20"><?= $head('Meet your way', 'Three Ways to Meet', 'Choose per service how it happens. Offer one, or let the client decide.') ?></div>
  <div class="mt-10 grid gap-4 md:grid-cols-3"><?php foreach ([['building', 'At your place', 'Clients come to your shop, chair, room or desk for the visit.'], ['bell', 'Over the phone', 'You ring the client at the agreed time.'], ['globe', 'Online', 'Connect Google Calendar or Zoom and a meeting link is made for you.']] as [$i, $t, $p]) echo '<div class="rounded-2xl border border-slate-100 bg-white p-6 text-center"><div class="flex justify-center">' . $tile($i) . '</div><h3 class="mt-4 text-sm font-semibold">' . $t . '</h3><p class="mx-auto mt-2 max-w-[15rem] text-xs leading-5 text-slate-500">' . $p . '</p></div>'; ?></div>
</div></section>

<!-- steps -->
<section id="how" class="mx-auto grid max-w-5xl gap-10 px-5 py-20 md:grid-cols-2">
  <div class="self-start md:sticky md:top-28"><p class="mb-3 flex items-center gap-2 text-xs font-semibold text-brand-700"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>How it works</p><h2 class="<?= $h2 ?>">Open for Bookings in Four Short Steps.</h2><p class="mt-4 max-w-sm text-sm leading-6 text-slate-500">Name your shop, list what you sell, add your people and share one link. There is nothing to install and no code to write.</p><a class="<?= $primary ?> mt-7" href="<?= url('signup.php') ?>">Start free trial</a></div>
  <ol class="divide-y divide-slate-200 border-y border-slate-200"><?php foreach ([
      ['Create your booking page', 'Pick your country and currency, choose one of ten designs, and add your name and photos.'],
      ['List your services', 'Start from a ready menu for your trade, then change prices and lengths or remove what you do not sell.'],
      ['Add your team and hours', 'Invite staff by email and set when each person works, including days off and leave.'],
      ['Share your link', 'Send it to clients or place a Book button on the website you already have. Bookings land in your dashboard.'],
  ] as $n => [$t, $p]) echo '<li class="py-6"><h3 class="text-sm font-semibold"><span class="mr-2 text-brand-700">0' . ($n + 1) . '</span>' . $t . '</h3><p class="mt-2 text-xs leading-5 text-slate-500">' . $p . '</p></li>'; ?></ol>
</section>

<!-- built for -->
<section id="built" class="bg-slate-50 px-5 py-20"><div class="mx-auto max-w-5xl">
  <?= $head('Everything a booking business needs', 'Made for the Way Your Shop Really Works') ?>
  <div class="mt-12 grid gap-4 md:grid-cols-2"><?php foreach ([
      ['app-services', 'Services and prices', 'Set each service with its price, length and who performs it.'],
      ['app-hours', 'Hours and time off', 'Set the week once and block leave when you need it.'],
      ['app-forms', 'Intake forms', 'Ask your own questions while the client books.'],
      ['app-websites', 'Your own booking pages', 'Publish a page under your name and share one link.'],
  ] as [$img, $t, $p]) echo '<article class="rounded-2xl border border-slate-100 bg-white p-3">' . $panel($img, "$t screen in Bookie", 'h-48 sm:h-64') . '<div class="p-2 pt-4"><h3 class="text-sm font-semibold">' . $t . '</h3><p class="mt-1 text-xs text-slate-500">' . $p . '</p></div></article>'; ?></div>
</div></section>

<!-- why -->
<section class="mx-auto grid max-w-5xl items-center gap-10 px-5 py-20 md:grid-cols-2">
  <div><p class="mb-3 flex items-center gap-2 text-xs font-semibold text-brand-700"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>Why shops choose Bookie</p><h2 class="<?= $h2 ?>">More Than a Calendar. A Front Desk That Never Closes.</h2><p class="mt-4 max-w-md text-sm leading-6 text-slate-500">A plain calendar only records what you type into it. Bookie lets clients book themselves and connects to Bachs, Google Calendar, Meet, Zoom, email and SMS.</p>
    <div class="mt-7 grid gap-3 sm:grid-cols-2"><?php foreach ([['card', 'Money comes to you', 'Payments go to your own Bachs account.'], ['users', 'Your clients stay yours', 'Each business sees only its own records.']] as [$i, $t, $p]) echo '<div class="rounded-2xl border border-slate-100 p-4 shadow-sm">' . $tile($i) . '<h3 class="mt-4 text-sm font-semibold">' . $t . '</h3><p class="mt-1 text-xs leading-5 text-slate-500">' . $p . '</p></div>'; ?></div></div>
  <div class="overflow-hidden rounded-2xl p-5 md:p-8 <?= $grad ?>"><img src="<?= asset('assets/images/app-payments.png') ?>" alt="Payment and calendar connections in Bookie settings" loading="lazy" class="block h-auto w-full rounded-xl shadow-2xl"></div>
</section>

<!-- templates -->
<section id="templates" class="bg-slate-50 px-5 py-20"><div class="mx-auto max-w-5xl text-center">
  <?= $eyebrow('Website templates') ?><h2 class="<?= $h2 ?> mx-auto max-w-lg">Pick a Look, Then Make It Yours</h2>
  <div class="mt-12 grid grid-cols-2 gap-4 text-left md:grid-cols-4 lg:grid-cols-5"><?php foreach (glob(__DIR__ . '/templates/*/template.php') as $file) {
      $key = basename(dirname($file)); $t = require $file;
      echo '<article class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-[0_8px_30px_rgb(15,23,42,.06)]"><img src="' . asset("templates/$key/preview.jpg") . '" alt="' . e($t['name']) . ' website template" loading="lazy" class="block h-auto w-full"><h3 class="p-3 text-sm font-semibold">' . e($t['name']) . '</h3></article>';
  } ?></div>
</div></section>

<!-- pricing -->
<section id="pricing" class="px-5 py-20"><div class="mx-auto max-w-5xl">
  <div class="flex flex-col items-center text-center"><?= $eyebrow('Pricing') ?><h2 class="<?= $h2 ?>">Simple Monthly Plans</h2><p class="mt-3 text-sm text-slate-500">Every plan begins with <?= $trial ?> days free.<?= $billCur !== $cur ? ' Plans for ' . e($countryName) . ' are charged in US dollars.' : '' ?></p></div>
  <form class="mt-8 flex flex-wrap items-center justify-center gap-3 text-sm" action="#pricing"><label class="flex items-center gap-2 text-slate-500">Prices for <select class="rounded-full border border-slate-200 bg-white py-2 pl-4 pr-8 text-sm font-semibold text-slate-900" name="country" onchange="this.form.action='?#pricing';this.form.submit()"><?= options_html(array_map(fn($c) => $c[0], bookie_countries()), $country) ?></select></label><noscript><button class="<?= $secondary ?>">Update</button></noscript></form>
  <div class="mt-10 grid gap-4 md:grid-cols-3"><?php foreach ($plans as $p): $pop = $p['is_popular']; ?>
    <article class="relative flex flex-col rounded-2xl border p-7 <?= $pop ? 'border-transparent bg-slate-900 text-white shadow-2xl' : 'border-slate-100 shadow-[0_8px_30px_rgb(15,23,42,.06)]' ?>"><?php if ($pop) echo '<span class="absolute right-4 top-4 rounded-full bg-brand-600 px-3 py-1 text-[10px] font-semibold">Popular</span>'; ?>
      <h3 class="font-semibold"><?= e($p['name']) ?></h3><p class="mt-5 text-4xl font-medium tracking-tight"><?= money(plan_price((float)$p['price_ngn'], $billCur), $billCur, 0) ?><span class="text-sm opacity-60"> / month</span></p>
      <ul class="mb-7 mt-6 flex-1 space-y-3 text-sm"><?php foreach (explode(',', $p['features']) as $f) echo '<li class="flex gap-2"><span class="text-brand-500">✓</span>' . e(ucfirst(str_replace('_', ' ', $f))) . '</li>'; ?><li class="flex gap-2"><span class="text-brand-500">✓</span><?= $p['staff_limit'] ? "Up to {$p['staff_limit']} staff" : 'Unlimited staff' ?></li></ul>
      <a class="<?= $pop ? $primary : $secondary ?> text-center" href="<?= url('signup.php') ?>">Start free trial</a></article>
  <?php endforeach ?></div>
</div></section>

<!-- faq -->
<section id="faq" class="mx-auto grid max-w-5xl gap-10 px-5 py-20 md:grid-cols-5">
  <div class="md:col-span-2"><p class="mb-3 flex items-center gap-2 text-xs font-semibold text-brand-700"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>FAQ</p><h2 class="<?= $h2 ?>">Questions, Answered.</h2><p class="mt-4 max-w-xs text-sm leading-6 text-slate-500">What shop owners usually ask before they sign up.</p></div>
  <div class="divide-y divide-slate-200 border-y border-slate-200 md:col-span-3"><?php foreach ([
      ['Do my clients need an account?', 'No. They pick a time and give their name and email, then receive a private link to reschedule or cancel.'],
      ['Can clients pay when they book?', 'Yes. Add your Bachs keys in Settings and the money goes to your own Bachs account. Bachs collects US dollars, naira and several other African currencies.'],
      ['How are double bookings prevented?', 'A chosen time is held while the client fills in their details and is checked again before it is saved.'],
      ['Can staff keep different hours?', 'Yes. Each person has their own hours, time off and list of services.'],
      ['Which tools does it connect to?', 'Bachs for payments, Google Calendar and Meet, Zoom, email, and SMS through Africa\'s Talking.'],
      ['How long is the free trial?', "$trial days, and no card is needed to start."],
  ] as [$q, $a]) echo '<details class="group py-4"><summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold">' . $q . '<span class="text-xl leading-none text-brand-700 transition group-open:rotate-45">+</span></summary><p class="mt-2 text-xs leading-6 text-slate-500">' . $a . '</p></details>'; ?></div>
</section>

<!-- closing banner -->
<section class="px-3 pb-10 md:px-6"><div class="relative mx-auto max-w-5xl overflow-hidden rounded-3xl bg-gradient-to-br from-brand-900 via-brand-700 to-brand-500 px-6 py-16 text-center text-white">
  <div class="absolute -right-10 -top-24 h-72 w-72 rounded-full border border-white/20"></div><div class="absolute -right-24 -top-10 h-72 w-72 rounded-full border border-white/20"></div><div class="absolute -bottom-32 -left-16 h-72 w-72 rounded-full border border-white/20"></div>
  <div class="relative"><h2 class="<?= $h2 ?> mx-auto max-w-md">Put Your Business on the Calendar Today</h2><p class="mx-auto mt-4 max-w-sm text-sm text-white/80">Set up your page this afternoon and take your next booking while you are busy with a client.</p>
    <div class="mt-7 flex flex-wrap justify-center gap-3"><a class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-brand-800" href="<?= url('signup.php') ?>">Start free trial</a><a class="rounded-full border border-white/40 px-6 py-3 text-sm font-semibold" href="<?= url('login.php') ?>">Log in</a></div></div>
</div></section>
</main>

<footer class="mx-3 mb-3 overflow-hidden rounded-3xl bg-slate-900 text-white/50 md:mx-6"><div class="mx-auto grid max-w-5xl gap-8 px-6 py-14 text-xs md:grid-cols-5">
  <div class="md:col-span-2"><div class="flex items-center gap-2"><?= bookie_logo(true, 'h-8 w-8') ?></div><p class="mt-3 max-w-xs leading-5">Booking software for people who sell appointments.</p></div>
  <?php foreach (['Product' => ['Features' => '#features', 'How it works' => '#how', 'Templates' => '#templates', 'Pricing' => '#pricing'], 'Support' => ['FAQ' => '#faq', 'Ways to meet' => '#ways'], 'Account' => ['Log in' => url('login.php'), 'Sign up' => url('signup.php')]] as $head => $links) { echo '<nav><p class="mb-4 font-semibold text-white">' . $head . '</p>'; foreach ($links as $l => $h) echo '<a class="mb-3 block hover:text-white" href="' . e($h) . '">' . $l . '</a>'; echo '</nav>'; } ?>
</div><p class="bg-gradient-to-r from-brand-800 to-brand-500 px-6 py-3 text-center text-xs text-white">© <?= gmdate('Y') ?> Bookie. All rights reserved. <a class="underline" href="<?= url('terms.php') ?>">Terms</a> · <a class="underline" href="<?= url('privacy.php') ?>">Privacy</a></p></footer>
</body></html>
