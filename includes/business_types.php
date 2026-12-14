<?php
/* The words each kind of business starts with. A type the owner typed in gets the general set, with their own label. */

function business_words(string $industry, string $name, string $label = ''): array
{
    // kicker, headline, intro, about title, about, three points
    $w = [
        'barber' => ['Sharp cuts, on time', "Look sharp. Feel like yourself.", 'Fades, beard work and classic cuts. Pick your chair and time online.', 'A chair worth coming back to',
            "At $name we take our time and get the line right. Tell us the look, sit back, and leave with a cut that holds its shape.", ['Your time is kept|Book a slot and walk straight to the chair.', 'Clean tools|Blades and clippers are cleaned between every client.', 'Your style|We listen first, then cut.']],
        'hair_salon' => ['Colour, braids and care', 'Hair that feels like you.', 'Cuts, colour, braids and locs, booked at a time that suits you.', 'Healthy hair comes first',
            "$name is a place to sit down, talk it through and be looked after. We choose the style around your hair, not the other way round.", ['Honest advice|We tell you what your hair can take.', 'Unhurried|Each visit gets the time it needs.', 'Aftercare|You leave knowing how to keep it.']],
        'nails' => ['Manicure, pedicure, art', 'Little details, done beautifully.', 'Gel, acrylic and nail art. Choose your set and your time online.', 'Neat hands, happy day',
            "At $name every set is shaped, finished and checked before you go. Bring a picture or let us suggest one.", ['Hygiene first|Tools are sanitised for every client.', 'Lasting finish|Careful prep so your set stays put.', 'Your design|Simple or detailed, you choose.']],
        'gym' => ['Train with purpose', 'Stronger, one session at a time.', 'Personal training and assessments. Reserve your session online.', 'Coaching that fits you',
            "$name starts where you are. We look at how you move, set a plan you can keep, and train it with you.", ['A plan for you|Built around your goal and your week.', 'Good form|We coach every movement.', 'Steady progress|We track it and adjust.']],
        'wellness' => ['Rest, restore, breathe', 'Make room to feel well.', 'Massage, facials and quiet time, booked in a minute.', 'A calmer hour',
            "$name is somewhere to slow down. Tell us how you have been, and we shape the session around it.", ['Quiet rooms|Your session is yours, start to finish.', 'Trained hands|Pressure and pace set to you.', 'No rush|We leave space between visits.']],
        'tech' => ['Support and consulting', 'Technology that simply works.', 'Remote support, device setup and reviews. Book a call online.', 'Plain answers, real fixes',
            "$name explains what is wrong in words you can use, fixes it, and shows you how to stop it happening again.", ['Clear scope|You know what each session covers.', 'Secure by habit|Your data is handled with care.', 'Follow-up|Notes after every call.']],
        'photo' => ['Portraits, brands, events', 'Pictures worth keeping.', 'Book a portrait or brand session at a time that suits you.', 'Made to look like you',
            "At $name we plan the light and the mood with you before the camera comes out, so the pictures feel true.", ['Planned shoot|We agree the look first.', 'Relaxed direction|No stiff posing.', 'Edited with care|Natural colour and skin.']],
        'clinic' => ['Care close to you', 'Your health, seen on time.', 'Consultations, follow-ups and therapy. Book your appointment online.', 'Care that listens',
            "At $name you have time to explain, ask and understand. We keep your appointment and your details private.", ['On time|A booked slot, not a long queue.', 'Private|Your information stays with your care team.', 'Follow-up|We tell you the next step.']],
        'beauty' => ['Makeup, lashes, brows', 'Ready for your moment.', 'Makeup, lashes and brows, booked around your day.', 'Beauty your way',
            "$name works with your face and your plans, from a quiet everyday look to the big occasion.", ['Skin-kind products|We ask about sensitivities first.', 'On time|So your day stays on track.', 'Your look|Bring a picture or an idea.']],
        'tutoring' => ['Lessons and exam prep', 'Learning that finally clicks.', 'One-to-one lessons and mentoring. Reserve your session online.', 'Taught at your pace',
            "$name finds the gap first, then closes it step by step, with practice you can manage between lessons.", ['One to one|The whole lesson is yours.', 'Clear goals|We agree what to improve.', 'Practice|Short tasks between sessions.']],
    ];
    $general = ['Book online', "$name, at a time that suits you.", ($label !== '' ? "$label by appointment." : 'Appointments made easy.') . ' Choose a service and a time online.', 'Why book with us',
        "$name keeps things simple: choose what you need, pick a time, and we will be ready for you.", ['Easy booking|A free time in a few taps.', 'Reminders|So you do not forget.', 'Change freely|Move or cancel from your link.']];
    [$kicker, $headline, $intro, $aboutTitle, $about, $points] = $w[$industry] ?? $general;
    return ['kicker' => $label !== '' && !isset($w[$industry]) ? $label : $kicker, 'headline' => $headline, 'intro' => $intro,
        'about_title' => $aboutTitle, 'about' => $about, 'points' => implode("\n", $points)];
}

/** Starter pictures for a kind of business. */
function business_photos(string $industry): array
{
    $group = is_dir(__DIR__ . "/../assets/photos/" . preg_replace('/[^a-z_]/', '', $industry)) && $industry !== '' ? preg_replace('/[^a-z_]/', '', $industry) : 'general';
    $p = fn (string $n) => "assets/photos/$group/$n.jpg";
    return ['hero' => $p('hero'), 'about' => $p('about'), 'work' => [$p('work-1'), $p('work-2'), $p('work-3')]];
}
