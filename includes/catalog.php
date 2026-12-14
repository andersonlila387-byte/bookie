<?php
/* Industry menus plus the helpers that create a business, its storefronts and services.
   Menu rows are [service name, minutes, price in naira]. */

function bookie_industries(): array
{
    $mk = fn($label, $blurb, $theme, $icon, $menu) => compact('label', 'blurb', 'theme', 'icon', 'menu');
    return [
        'hair_salon' => $mk('Hair salon', 'Cuts, colour, braids, locs, wash & finish', 'bloom', 'scissors', [
            'Braids' => [['Knotless Braids', 180, 15000], ['Cornrows', 60, 5000]], 'Colour' => [['Full Colour', 90, 12000]], 'Care' => [['Wash & Finish', 45, 4000], ['Loc Retwist', 90, 8000]]]),
        'barber' => $mk('Barber', 'Fades, beard, hot towel, kids cuts', 'ember', 'scissors', [
            'Combo' => [['Cut & Beard Combo', 50, 3000]], 'Cuts' => [['Classic Haircut', 30, 1500], ['Kids Cut', 25, 1000], ['Skin Fade', 45, 2500]], 'Grooming' => [['Beard Trim', 20, 1000], ['Hot Towel Shave', 30, 1800]]]),
        'nails' => $mk('Nails', 'Mani, pedi, gel, acrylic, nail art', 'classic', 'sparkles', [
            'Hands' => [['Manicure', 45, 4000], ['Gel Polish', 45, 6000], ['Acrylic Set', 90, 12000]], 'Feet' => [['Pedicure', 60, 5000]], 'Art' => [['Nail Art', 30, 3000]]]),
        'gym' => $mk('Gym & fitness', 'PT, assessments, intro sessions', 'stride', 'activity', [
            'Training' => [['Personal Training', 60, 8000], ['Intro Session', 30, 0]], 'Assessment' => [['Fitness Assessment', 45, 5000]]]),
        'wellness' => $mk('Wellness & spa', 'Massage, facial, breath & reset', 'lotus', 'heart', [
            'Massage' => [['Swedish Massage', 60, 15000], ['Deep Tissue', 75, 20000]], 'Skin' => [['Signature Facial', 50, 12000]], 'Reset' => [['Breathwork', 30, 6000]]]),
        'tech' => $mk('Tech & IT', 'Support, cloud, security consults', 'meridian', 'cpu', [
            'Support' => [['Remote Support', 30, 10000], ['Device Setup', 60, 15000]], 'Consulting' => [['Cloud Consultation', 60, 25000], ['Security Review', 90, 40000]]]),
        'photo' => $mk('Photo studio', 'Portrait, brand, event sessions', 'marquee', 'camera', [
            'Sessions' => [['Portrait Session', 60, 20000], ['Brand Shoot', 120, 60000], ['Event Consultation', 30, 0]]]),
        'clinic' => $mk('Clinic & health', 'Consults, follow-ups, therapy slots', 'orchard', 'stethoscope', [
            'Consults' => [['General Consultation', 30, 5000], ['Follow-up', 15, 2000]], 'Therapy' => [['Therapy Session', 60, 10000]]]),
        'beauty' => $mk('Beauty', 'Makeup, lashes, brows', 'bloom', 'sparkles', [
            'Face' => [['Makeup Session', 60, 15000], ['Brow Shaping', 20, 2500]], 'Lashes' => [['Lash Extensions', 90, 12000]]]),
        'tutoring' => $mk('Tutoring', 'Lessons, exam prep, mentoring', 'orchard', 'book', [
            'Lessons' => [['1-on-1 Lesson', 60, 5000], ['Exam Prep', 90, 8000]], 'Mentoring' => [['Mentoring Call', 30, 3000]]]),
        'general' => $mk('General', 'Consultations and appointments', 'frame', 'calendar', [
            'Appointments' => [['Consultation', 30, 5000], ['Extended Session', 60, 9000]]]),
    ];
}

/** New business with a 14 day trial on the first plan. */
function create_tenant(string $name, string $country): int
{
    $c = bookie_countries()[$country] ?? bookie_countries()['NG'];
    $tid = insert('tenants', ['name' => $name, 'slug' => new_tenant_slug($name), 'country' => $country,
        'currency' => $c[1], 'timezone' => $c[3], 'created_at' => now_utc()]);
    insert('subscriptions', ['tenant_id' => $tid, 'plan_id' => val('SELECT id FROM subscription_plans WHERE is_active = 1 ORDER BY sort_order LIMIT 1') ?: null,
        'status' => 'trial', 'current_period_end' => gmdate('Y-m-d H:i:s', strtotime('+' . BOOKIE_TRIAL_DAYS . ' days'))]);
    return $tid;
}

function create_storefront(int $tenantId, string $name, string $industry, string $theme): int
{
    $info = bookie_industries()[$industry] ?? bookie_industries()['general'];
    return insert('storefronts', ['tenant_id' => $tenantId, 'name' => $name, 'slug' => unique_slug('storefronts', $name, $tenantId),
        'industry' => $industry, 'theme' => $theme, 'hero_title' => "$name, booked online",
        'hero_subtitle' => $info['blurb'] . '. Pick a time that suits you and get instant confirmation.',
        'about_title' => "Why book with $name", 'about_text' => 'Real-time availability, no queues and no double booking. Choose your service, your provider and your time.']);
}

/** $menu: [category => [[name, minutes, nairaPrice], ...]] */
function import_menu(int $tenantId, int $storefrontId, array $menu, string $currency, array $providerIds): int
{
    $count = 0; $sort = 0;
    foreach ($menu as $category => $services) {
        $cid = insert('service_categories', ['tenant_id' => $tenantId, 'storefront_id' => $storefrontId, 'name' => $category, 'sort_order' => ++$sort]);
        foreach ($services as [$name, $minutes, $price]) {
            if ($currency !== 'NGN') $price = round($price / 1550 * (bookie_currencies()[$currency][1] ?? 1), 0);
            $sid = insert('services', ['tenant_id' => $tenantId, 'category_id' => $cid, 'name' => $name,
                'slug' => unique_slug('services', $name, $tenantId), 'duration_minutes' => $minutes, 'price' => $price]);
            foreach ($providerIds as $pid) q('INSERT IGNORE INTO provider_services (provider_id, service_id) VALUES (?,?)', [$pid, $sid]);
            $count++;
        }
    }
    return $count;
}
