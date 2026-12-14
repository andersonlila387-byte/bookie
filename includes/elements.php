<?php
/*
 * The page builder's elements: what exists, which settings each has, how a tree of them is cleaned and drawn.
 *
 * A page is a list of elements: ['id' => 'k3f9a1', 't' => 'heading', 's' => [settings], 'c' => [children]].
 * Only containers have children. A setting that differs on smaller screens is stored as name_tablet / name_mobile.
 */

/** Our own line icons, drawn on a 24 x 24 grid. Used by the builder's screen and the Icon elements. */
function element_icons(): array
{
    return [
        'container' => '<rect x="3" y="4" width="18" height="16" rx="1.5"/><path d="M12 4v16"/>',
        'heading' => '<path d="M6 5v14M18 5v14M6 12h12"/>', 'text' => '<path d="M4 6h16M4 10h16M4 14h16M4 18h10"/>',
        'image' => '<rect x="3" y="5" width="18" height="14" rx="1.5"/><circle cx="9" cy="10" r="1.6"/><path d="m21 15-5-4-8 8"/>',
        'button' => '<rect x="3" y="8" width="18" height="8" rx="4"/><path d="M8 12h8"/>', 'video' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3z"/>',
        'divider' => '<path d="M3 12h18M8 7h8M8 17h8"/>', 'spacer' => '<path d="M4 4h16M4 20h16M12 8v8m-3-5 3-3 3 3m-6 2 3 3 3-3"/>',
        'star' => '<path d="m12 4 2.4 5 5.6.7-4.1 3.8 1.1 5.5-5-2.8-5 2.8 1.1-5.5L4 9.7 9.6 9z"/>',
        'iconbox' => '<circle cx="12" cy="7" r="3.5"/><path d="M5 15h14M7 19h10"/>', 'imagebox' => '<rect x="5" y="3" width="14" height="10" rx="1"/><path d="M5 17h14M8 21h8"/>',
        'list' => '<path d="m4 7 1.5 1.5L8 6M4 13l1.5 1.5L8 12M11 7h9M11 13h9M4 19h16"/>', 'counter' => '<path d="M5 8l3-2v12M13 7h5l-3 4a3.5 3.5 0 1 1-2 6"/>',
        'quote' => '<path d="M9 7c-3 1-4 3-4 6h4v4H4v-5c0-4 2-6 5-7zm10 0c-3 1-4 3-4 6h4v4h-5v-5c0-4 2-6 5-7z"/>',
        'accordion' => '<rect x="3" y="4" width="18" height="6" rx="1"/><rect x="3" y="14" width="18" height="6" rx="1"/><path d="m15 6 2 2 2-2"/>',
        'tabs' => '<path d="M3 9h18M3 9V6h6v3m0-3h6v3"/><rect x="3" y="9" width="18" height="10"/>',
        'gallery' => '<rect x="3" y="4" width="8" height="7"/><rect x="13" y="4" width="8" height="7"/><rect x="3" y="13" width="8" height="7"/><rect x="13" y="13" width="8" height="7"/>',
        'social' => '<circle cx="6" cy="12" r="2.5"/><circle cx="17" cy="6" r="2.5"/><circle cx="17" cy="18" r="2.5"/><path d="m8.3 11 6.4-3.6M8.3 13l6.4 3.6"/>',
        'map' => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'points' => '<rect x="3" y="6" width="5" height="12"/><rect x="10" y="6" width="5" height="12"/><rect x="17" y="6" width="4" height="12"/>',
        'services' => '<path d="M4 7h11M18 7h2M4 12h11M18 12h2M4 17h11M18 17h2"/>', 'booking' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M9 3v4m6-4v4m-7 8 3 3 5-5"/>',
        'team' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-4 3-6 6-6s6 2 6 6M16 5a3 3 0 0 1 0 6m2 3c2 1 3 3 3 6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'name' => '<path d="M5 19 12 5l7 14M8 14h8"/>', 'check' => '<path d="m5 12 4.5 4.5L19 7"/>', 'heart' => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
        'scissors' => '<circle cx="6" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><path d="M8 8l12 10M8 16 20 6"/>', 'sparkles' => '<path d="M12 4l1.8 5.2L19 11l-5.2 1.8L12 18l-1.8-5.2L5 11l5.2-1.8zM19 16v4m-2-2h4"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M9 3v4m6-4v4"/>', 'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'leaf' => '<path d="M5 19C5 10 11 5 20 5c0 9-5 15-14 14zm0 0 8-8"/>', 'shield' => '<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/>', 'bolt' => '<path d="M13 3 5 13h6l-1 8 8-10h-6z"/>',
    ];
}
function element_svg(string $name): string
{
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (element_icons()[$name] ?? element_icons()['star']) . '</svg>';
}

/* ---------- controls ---------- */

/** One setting. $css is ['selector' => 'rule with {v}'], where & is the element itself. */
function ctl(string $id, string $type, string $label, array $more = []): array { return ['id' => $id, 'type' => $type, 'label' => $label] + $more; }
function sec(string $title, array $controls): array { return ['title' => $title, 'controls' => $controls]; }
function css(string $selector, string $rule): array { return [$selector => $rule]; }
function typography(string $prefix, string $selector): array
{
    return [
        ctl($prefix . 'font', 'select', 'Font family', ['options' => ['' => 'Default', "var(--head)" => 'Heading font', "var(--body)" => 'Body font', "'Outfit',sans-serif" => 'Outfit', "'Inter',sans-serif" => 'Inter', "'Cormorant Garamond',serif" => 'Cormorant Garamond', 'Georgia,serif' => 'Georgia', 'Arial,sans-serif' => 'Arial', "'Courier New',monospace" => 'Courier'], 'css' => css($selector, 'font-family:{v}')]),
        ctl($prefix . 'size', 'size', 'Size', ['r' => true, 'units' => ['px', 'rem', 'em', 'vw'], 'max' => 120, 'css' => css($selector, 'font-size:{v}')]),
        ctl($prefix . 'weight', 'select', 'Weight', ['options' => ['' => 'Default', '300' => 'Light', '400' => 'Normal', '500' => 'Medium', '600' => 'Semi bold', '700' => 'Bold', '800' => 'Extra bold'], 'css' => css($selector, 'font-weight:{v}')]),
        ctl($prefix . 'transform', 'select', 'Transform', ['options' => ['' => 'Default', 'uppercase' => 'UPPERCASE', 'lowercase' => 'lowercase', 'capitalize' => 'Capitalize', 'none' => 'Normal'], 'css' => css($selector, 'text-transform:{v}')]),
        ctl($prefix . 'style', 'select', 'Style', ['options' => ['' => 'Default', 'normal' => 'Normal', 'italic' => 'Italic'], 'css' => css($selector, 'font-style:{v}')]),
        ctl($prefix . 'height', 'size', 'Line height', ['r' => true, 'units' => ['em', 'px'], 'max' => 80, 'css' => css($selector, 'line-height:{v}')]),
        ctl($prefix . 'spacing', 'size', 'Letter spacing', ['r' => true, 'units' => ['px', 'em'], 'min' => -5, 'max' => 20, 'css' => css($selector, 'letter-spacing:{v}')]),
    ];
}
function align_control(string $selector, string $id = 'align'): array
{
    return ctl($id, 'choose', 'Alignment', ['r' => true, 'options' => ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right', 'justify' => 'Justified'], 'css' => css($selector, 'text-align:{v}')]);
}
function box_controls(string $selector, string $prefix = ''): array
{
    return [
        ctl($prefix . 'border_style', 'select', 'Border type', ['options' => ['' => 'Default', 'none' => 'None', 'solid' => 'Solid', 'dashed' => 'Dashed', 'dotted' => 'Dotted', 'double' => 'Double'], 'css' => css($selector, 'border-style:{v}')]),
        ctl($prefix . 'border_width', 'dims', 'Border width', ['r' => true, 'css' => css($selector, 'border-width:{v}')]),
        ctl($prefix . 'border_color', 'color', 'Border colour', ['css' => css($selector, 'border-color:{v}')]),
        ctl($prefix . 'radius', 'dims', 'Corner radius', ['r' => true, 'corners' => true, 'css' => css($selector, 'border-radius:{v}')]),
        ctl($prefix . 'shadow', 'select', 'Box shadow', ['options' => ['' => 'None', '0 2px 8px rgba(0,0,0,.08)' => 'Soft', '0 10px 30px rgba(0,0,0,.14)' => 'Medium', '0 24px 60px rgba(0,0,0,.24)' => 'Strong'], 'css' => css($selector, 'box-shadow:{v}')]),
    ];
}
/** The settings every element has. */
function advanced_controls(): array
{
    return [
        sec('Layout', [
            ctl('margin', 'dims', 'Margin', ['r' => true, 'css' => css('&', 'margin:{v}')]),
            ctl('padding', 'dims', 'Padding', ['r' => true, 'css' => css('&', 'padding:{v}')]),
            ctl('width', 'size', 'Width', ['r' => true, 'units' => ['%', 'px', 'vw'], 'max' => 1200, 'css' => css('&', 'width:{v};flex:0 0 auto')]),
            ctl('self', 'choose', 'Align self', ['r' => true, 'options' => ['flex-start' => 'Start', 'center' => 'Centre', 'flex-end' => 'End', 'stretch' => 'Stretch'], 'css' => css('&', 'align-self:{v}')]),
            ctl('position', 'select', 'Position', ['options' => ['' => 'Default', 'relative' => 'Relative', 'absolute' => 'Absolute', 'fixed' => 'Fixed'], 'css' => css('&', 'position:{v}')]),
            ctl('top', 'size', 'Offset from top', ['r' => true, 'units' => ['px', '%', 'vh'], 'min' => -500, 'max' => 500, 'css' => css('&', 'top:{v}')]),
            ctl('left', 'size', 'Offset from left', ['r' => true, 'units' => ['px', '%', 'vw'], 'min' => -500, 'max' => 500, 'css' => css('&', 'left:{v}')]),
            ctl('z', 'number', 'Z-index', ['css' => css('&', 'position:relative;z-index:{v}')]),
            ctl('css_id', 'ident', 'CSS ID'), ctl('cls', 'ident', 'CSS classes'),
        ]),
        sec('Motion', [ctl('animate', 'select', 'Entrance animation', ['options' => ['' => 'None', 'fade' => 'Fade in', 'up' => 'Fade up', 'left' => 'Fade from left', 'right' => 'Fade from right', 'zoom' => 'Zoom in']])]),
        sec('Background', [
            ctl('bg_color', 'color', 'Colour', ['css' => css('&', 'background-color:{v}')]),
            ctl('bg_image', 'media', 'Image', ['css' => css('&', 'background-image:url("{v}")')]),
            ctl('bg_size', 'select', 'Image size', ['options' => ['' => 'Default', 'cover' => 'Cover', 'contain' => 'Contain', 'auto' => 'Auto'], 'css' => css('&', 'background-size:{v}')]),
            ctl('bg_position', 'select', 'Image position', ['options' => ['' => 'Default', 'center center' => 'Centre', 'center top' => 'Top', 'center bottom' => 'Bottom', 'left center' => 'Left', 'right center' => 'Right'], 'css' => css('&', 'background-position:{v}')]),
            ctl('bg_overlay', 'color', 'Darken or tint over the image', ['alpha' => true, 'css' => css('&', 'box-shadow:inset 0 0 0 2000px {v}')]),
        ]),
        sec('Border', box_controls('&')),
        sec('Responsive', [ctl('hide_desktop', 'switch', 'Hide on computer'), ctl('hide_tablet', 'switch', 'Hide on tablet'), ctl('hide_mobile', 'switch', 'Hide on phone')]),
        sec('Custom', [ctl('opacity', 'number', 'Opacity (0 to 1)', ['step' => 0.05, 'css' => css('&', 'opacity:{v}')])]),
    ];
}

/** Every element: title, icon, panel group, its Content and Style sections, and what a new one starts with. */
function element_types(): array
{
    static $all = null;
    if ($all !== null) return $all;
    $icons = array_combine(array_keys(element_icons()), array_map('ucfirst', array_keys(element_icons())));
    $tags = ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => 'Paragraph', 'div' => 'Plain'];
    $colour = fn (string $id, string $label, string $selector, string $prop = 'color') => ctl($id, 'color', $label, ['css' => css($selector, "$prop:{v}")]);
    $def = fn (string $title, string $icon, string $group, array $content, array $style = [], array $start = []) => compact('title', 'icon', 'group', 'content', 'style', 'start');

    return $all = [
        'container' => $def('Container', 'container', 'Layout', [sec('Container', [
                ctl('boxed', 'select', 'Content width', ['options' => ['' => 'Full width', '1' => 'Boxed']]),
                ctl('tag', 'select', 'HTML tag', ['options' => ['' => 'div', 'section' => 'section', 'article' => 'article', 'aside' => 'aside']]),
                ctl('min_height', 'size', 'Minimum height', ['r' => true, 'units' => ['px', 'vh'], 'max' => 1000, 'css' => css('&', 'min-height:{v}')]),
            ]), sec('Items', [
                ctl('display', 'select', 'Layout', ['options' => ['' => 'Default', 'flex' => 'Flexbox', 'grid' => 'Grid'], 'r' => true, 'css' => css('& > .in', 'display:{v}')]),
                ctl('columns', 'number', 'Grid columns', ['r' => true, 'css' => css('& > .in', 'grid-template-columns:repeat({v},minmax(0,1fr))')]),
                ctl('direction', 'choose', 'Direction', ['r' => true, 'options' => ['row' => 'Row', 'column' => 'Column', 'row-reverse' => 'Row reversed', 'column-reverse' => 'Column reversed'], 'css' => css('& > .in', 'display:flex;flex-direction:{v}')]),
                ctl('justify', 'select', 'Justify content', ['r' => true, 'options' => ['' => 'Default', 'flex-start' => 'Start', 'center' => 'Centre', 'flex-end' => 'End', 'space-between' => 'Space between', 'space-around' => 'Space around', 'space-evenly' => 'Space evenly'], 'css' => css('& > .in', 'justify-content:{v}')]),
                ctl('items', 'choose', 'Align items', ['r' => true, 'options' => ['flex-start' => 'Start', 'center' => 'Centre', 'flex-end' => 'End', 'stretch' => 'Stretch'], 'css' => css('& > .in', 'align-items:{v}')]),
                ctl('gap', 'size', 'Gap', ['r' => true, 'units' => ['px', 'rem', '%'], 'max' => 100, 'css' => css('& > .in', 'gap:{v}')]),
                ctl('wrap', 'select', 'Wrap', ['options' => ['' => 'Default', 'nowrap' => 'No wrap', 'wrap' => 'Wrap'], 'r' => true, 'css' => css('& > .in', 'flex-wrap:{v}')]),
            ])], [sec('Text', [$colour('color', 'Text colour', '&'), align_control('&')])]),

        'heading' => $def('Heading', 'heading', 'Basic', [sec('Title', [ctl('title', 'textarea', 'Title', ['inline' => true]), ctl('tag', 'select', 'HTML tag', ['options' => $tags]), ctl('link', 'url', 'Link'), align_control('&')])],
            [sec('Title', [$colour('color', 'Text colour', '& .h'), ...typography('', '& .h'), ctl('text_shadow', 'select', 'Text shadow', ['options' => ['' => 'None', '0 1px 3px rgba(0,0,0,.35)' => 'Soft', '0 4px 14px rgba(0,0,0,.45)' => 'Strong'], 'css' => css('& .h', 'text-shadow:{v}')])])],
            ['title' => 'Add your heading here', 'tag' => 'h2']),

        'text' => $def('Text Editor', 'text', 'Basic', [sec('Text', [ctl('html', 'rich', 'Text', ['inline' => true]), align_control('&')])],
            [sec('Text', [$colour('color', 'Text colour', '&'), ...typography('', '&'), ctl('cols', 'number', 'Columns', ['r' => true, 'css' => css('&', 'column-count:{v}')])])],
            ['html' => '<p>Write something here. Click to edit, and use the panel to style it.</p>']),

        'image' => $def('Image', 'image', 'Basic', [sec('Image', [ctl('image', 'media', 'Choose image'), ctl('alt', 'text', 'Description'), ctl('link', 'url', 'Link'), ctl('caption', 'text', 'Caption'), align_control('&')])],
            [sec('Image', [
                ctl('img_width', 'size', 'Width', ['r' => true, 'units' => ['%', 'px', 'vw'], 'max' => 1200, 'css' => css('& img', 'width:{v}')]),
                ctl('img_height', 'size', 'Height', ['r' => true, 'units' => ['px', 'vh'], 'max' => 900, 'css' => css('& img', 'height:{v}')]),
                ctl('fit', 'select', 'Object fit', ['options' => ['' => 'Default', 'cover' => 'Cover', 'contain' => 'Contain', 'fill' => 'Fill'], 'css' => css('& img', 'object-fit:{v}')]),
                ctl('img_opacity', 'number', 'Opacity (0 to 1)', ['step' => 0.05, 'css' => css('& img', 'opacity:{v}')]),
                ...box_controls('& img', 'img_'),
            ])]),

        'button' => $def('Button', 'button', 'Basic', [sec('Button', [ctl('text', 'text', 'Text', ['inline' => true]), ctl('link', 'url', 'Link', ['placeholder' => 'Empty opens booking']), ctl('icon', 'select', 'Icon', ['options' => ['' => 'None'] + $icons]), align_control('&')])],
            [sec('Button', [...typography('', '& .btn'),
                $colour('color', 'Text colour', '& .btn'), $colour('bg', 'Background', '& .btn', 'background'), $colour('color_hover', 'Text colour on hover', '& .btn:hover'), $colour('bg_hover', 'Background on hover', '& .btn:hover', 'background'),
                ctl('btn_padding', 'dims', 'Padding', ['r' => true, 'css' => css('& .btn', 'padding:{v}')]), ...box_controls('& .btn', 'btn_')])],
            ['text' => 'Book now']),

        'video' => $def('Video', 'video', 'Basic', [sec('Video', [ctl('src', 'text', 'YouTube link'), ctl('ratio', 'select', 'Shape', ['options' => ['16/9' => '16:9', '4/3' => '4:3', '1/1' => 'Square', '9/16' => 'Portrait'], 'css' => css('& .frame', 'aspect-ratio:{v}')])])], [sec('Video', box_controls('& .frame'))], ['ratio' => '16/9']),

        'divider' => $def('Divider', 'divider', 'Basic', [sec('Divider', [
                ctl('line', 'select', 'Style', ['options' => ['solid' => 'Solid', 'dashed' => 'Dashed', 'dotted' => 'Dotted', 'double' => 'Double'], 'css' => css('& hr', 'border-top-style:{v}')]),
                ctl('line_width', 'size', 'Width', ['r' => true, 'units' => ['%', 'px'], 'max' => 1000, 'css' => css('& hr', 'width:{v}')]),
                ctl('line_align', 'choose', 'Alignment', ['options' => ['0 auto 0 0' => 'Left', '0 auto' => 'Centre', '0 0 0 auto' => 'Right'], 'css' => css('& hr', 'margin:{v}')])])],
            [sec('Divider', [$colour('color', 'Colour', '& hr', 'border-top-color'), ctl('weight', 'size', 'Weight', ['units' => ['px'], 'max' => 12, 'css' => css('& hr', 'border-top-width:{v}')]), ctl('space', 'size', 'Gap above and below', ['units' => ['px'], 'max' => 100, 'css' => css('&', 'padding-top:{v};padding-bottom:{v}')])])]),

        'spacer' => $def('Spacer', 'spacer', 'Basic', [sec('Spacer', [ctl('height', 'size', 'Space', ['r' => true, 'units' => ['px', 'vh', 'rem'], 'max' => 400, 'css' => css('&', 'height:{v}')])])], [], ['height' => '50px']),

        'icon' => $def('Icon', 'star', 'General', [sec('Icon', [ctl('icon', 'select', 'Icon', ['options' => $icons]), ctl('link', 'url', 'Link'), align_control('&')])],
            [sec('Icon', [$colour('color', 'Colour', '& .ico'), ctl('size', 'size', 'Size', ['r' => true, 'units' => ['px', 'rem'], 'max' => 200, 'css' => css('& .ico svg', 'width:{v};height:{v}')])])], ['icon' => 'star']),

        'icon-box' => $def('Icon Box', 'iconbox', 'General', [sec('Icon box', [ctl('icon', 'select', 'Icon', ['options' => $icons]), ctl('title', 'text', 'Title', ['inline' => true]), ctl('text', 'textarea', 'Description', ['inline' => true]), ctl('link', 'url', 'Link'), align_control('&')])],
            [sec('Icon', [$colour('color', 'Colour', '& .ico'), ctl('size', 'size', 'Size', ['units' => ['px'], 'max' => 120, 'css' => css('& .ico svg', 'width:{v};height:{v}')])]), sec('Content', [$colour('title_color', 'Title colour', '& h3'), ...typography('title_', '& h3'), $colour('text_color', 'Text colour', '& p')])],
            ['icon' => 'sparkles', 'title' => 'This is the heading', 'text' => 'Say in a line or two why this matters to your clients.']),

        'image-box' => $def('Image Box', 'imagebox', 'General', [sec('Image box', [ctl('image', 'media', 'Choose image'), ctl('title', 'text', 'Title', ['inline' => true]), ctl('text', 'textarea', 'Description', ['inline' => true]), ctl('link', 'url', 'Link'), align_control('&')])],
            [sec('Image', [ctl('img_height', 'size', 'Height', ['r' => true, 'units' => ['px'], 'max' => 600, 'css' => css('& img', 'height:{v};object-fit:cover')]), ...box_controls('& img', 'img_')]), sec('Content', [$colour('title_color', 'Title colour', '& h3'), ...typography('title_', '& h3'), $colour('text_color', 'Text colour', '& p')])],
            ['title' => 'This is the heading', 'text' => 'Describe it in a line or two.']),

        'icon-list' => $def('Icon List', 'list', 'General', [sec('Items', [ctl('list', 'repeater', 'Items', ['fields' => [ctl('text', 'text', 'Text'), ctl('icon', 'select', 'Icon', ['options' => $icons]), ctl('link', 'url', 'Link')]])])],
            [sec('List', [$colour('icon_color', 'Icon colour', '& .ico'), $colour('color', 'Text colour', '& li'), ctl('gap', 'size', 'Space between', ['units' => ['px'], 'max' => 60, 'css' => css('& ul', 'gap:{v}')]), ...typography('', '& li')])],
            ['list' => [['text' => 'First item', 'icon' => 'check'], ['text' => 'Second item', 'icon' => 'check'], ['text' => 'Third item', 'icon' => 'check']]]),

        'counter' => $def('Counter', 'counter', 'General', [sec('Counter', [ctl('number', 'number', 'Number'), ctl('prefix', 'text', 'Before the number'), ctl('suffix', 'text', 'After the number'), ctl('title', 'text', 'Title'), align_control('&')])],
            [sec('Counter', [$colour('color', 'Number colour', '& b'), ...typography('', '& b'), $colour('title_color', 'Title colour', '& span')])], ['number' => '100', 'suffix' => '+', 'title' => 'Happy clients']),

        'star-rating' => $def('Star Rating', 'star', 'General', [sec('Rating', [ctl('rating', 'number', 'Rating out of 5', ['step' => 0.5]), ctl('title', 'text', 'Title'), align_control('&')])],
            [sec('Stars', [$colour('color', 'Star colour', '& .stars'), ctl('size', 'size', 'Size', ['units' => ['px'], 'max' => 60, 'css' => css('& .stars', 'font-size:{v}')])])], ['rating' => '5']),

        'testimonial' => $def('Testimonial', 'quote', 'General', [sec('Testimonial', [ctl('quote', 'textarea', 'What they said', ['inline' => true]), ctl('image', 'media', 'Photo'), ctl('name', 'text', 'Name', ['inline' => true]), ctl('role', 'text', 'Who they are'), align_control('& blockquote')])],
            [sec('Quote', [$colour('color', 'Text colour', '& blockquote p'), ...typography('', '& blockquote p'), $colour('name_color', 'Name colour', '& cite')])], ['quote' => 'Put something a client really told you here.', 'name' => 'Client name']),

        'accordion' => $def('Accordion', 'accordion', 'General', [sec('Items', [ctl('list', 'repeater', 'Items', ['fields' => [ctl('title', 'text', 'Title'), ctl('text', 'textarea', 'Content')]])])],
            [sec('Accordion', [$colour('title_color', 'Title colour', '& summary'), ...typography('title_', '& summary'), $colour('color', 'Text colour', '& details p'), $colour('bg', 'Background', '& details', 'background'), $colour('line', 'Border colour', '& details', 'border-color')])],
            ['list' => [['title' => 'First question', 'text' => 'The answer to it.'], ['title' => 'Second question', 'text' => 'The answer to it.']]]),

        'tabs' => $def('Tabs', 'tabs', 'General', [sec('Tabs', [ctl('list', 'repeater', 'Tabs', ['fields' => [ctl('title', 'text', 'Title'), ctl('text', 'textarea', 'Content')]])])],
            [sec('Tabs', [$colour('title_color', 'Tab colour', '& [role=tab]'), $colour('active_color', 'Open tab colour', '& [role=tab][aria-selected=true]'), $colour('color', 'Text colour', '& [role=tabpanel]'), ...typography('', '& [role=tabpanel]')])],
            ['list' => [['title' => 'Tab one', 'text' => 'What the first tab says.'], ['title' => 'Tab two', 'text' => 'What the second tab says.']]]),

        'gallery' => $def('Basic Gallery', 'gallery', 'General', [sec('Gallery', [ctl('images', 'gallery', 'Add images'), ctl('gallery_columns', 'number', 'Columns', ['r' => true, 'css' => css('& .gallery', 'grid-template-columns:repeat({v},minmax(0,1fr))')])])],
            [sec('Images', [ctl('gap', 'size', 'Gap', ['units' => ['px'], 'max' => 60, 'css' => css('& .gallery', 'gap:{v}')]), ctl('ratio', 'select', 'Shape', ['options' => ['' => 'Default', '1/1' => 'Square', '4/3' => 'Landscape', '3/4' => 'Portrait'], 'css' => css('& .gallery img', 'aspect-ratio:{v};grid-column:auto')]), ...box_controls('& .gallery img', 'img_')])]),

        'social' => $def('Social Icons', 'social', 'General', [sec('Links', [ctl('list', 'repeater', 'Networks', ['fields' => [ctl('network', 'select', 'Network', ['options' => ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'x' => 'X', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'linkedin' => 'LinkedIn']]), ctl('url', 'url', 'Link')]]), align_control('&')])],
            [sec('Icons', [$colour('color', 'Text colour', '& a'), $colour('bg', 'Background', '& a', 'background')])], ['list' => [['network' => 'instagram', 'url' => ''], ['network' => 'facebook', 'url' => '']]]),

        'map' => $def('Google Maps', 'map', 'General', [sec('Map', [ctl('address', 'text', 'Address', ['placeholder' => 'Your business address']), ctl('height', 'size', 'Height', ['r' => true, 'units' => ['px', 'vh'], 'max' => 800, 'css' => css('& iframe', 'height:{v}')])])], [sec('Map', box_controls('& iframe'))]),

        'points' => $def('Feature Cards', 'points', 'Business', [sec('Cards', [ctl('list', 'repeater', 'Cards', ['fields' => [ctl('title', 'text', 'Title'), ctl('text', 'textarea', 'Text')]])])],
            [sec('Cards', [$colour('bg', 'Card background', '& article', 'background'), $colour('number_color', 'Number colour', '& i'), $colour('title_color', 'Title colour', '& h3'), $colour('color', 'Text colour', '& p'), ...box_controls('& article')])],
            ['list' => [['title' => 'First point', 'text' => 'One line about it.'], ['title' => 'Second point', 'text' => 'One line about it.'], ['title' => 'Third point', 'text' => 'One line about it.']]]),

        'services' => $def('Services & Prices', 'services', 'Business', [sec('Services', [ctl('note', 'note', 'Your services come from your account. Change them under Services.')])],
            [sec('Services', [$colour('title_color', 'Name colour', '& .service b'), ...typography('title_', '& .service b'), $colour('price_color', 'Price colour', '& .service strong'), $colour('line', 'Line colour', '& .service', 'border-color'), $colour('head_color', 'Group heading colour', '& h3')])]),
        'booking' => $def('Booking Form', 'booking', 'Business', [sec('Booking', [ctl('note', 'note', 'The live booking form for this website.')])], [sec('Form', box_controls('& iframe'))]),
        'team' => $def('Team', 'team', 'Business', [sec('Team', [ctl('note', 'note', 'Your team comes from your account. Change it under Staff.')])],
            [sec('Cards', [$colour('bg', 'Card background', '& figure', 'background'), $colour('color', 'Text colour', '& figure'), ...box_controls('& figure')])]),
        'reviews' => $def('Client Reviews', 'quote', 'Business', [sec('Reviews', [ctl('note', 'note', 'Real reviews from your clients. They appear after completed visits.')])],
            [sec('Cards', [$colour('bg', 'Card background', '& blockquote', 'background'), $colour('color', 'Text colour', '& blockquote'), $colour('star_color', 'Star colour', '& .stars'), ...box_controls('& blockquote')])]),
        'hours' => $def('Opening Hours', 'clock', 'Business', [sec('Hours', [ctl('note', 'note', 'Taken from your team’s working hours.')])], [sec('List', [$colour('color', 'Text colour', '& li'), ...typography('', '& li'), $colour('line', 'Line colour', '& li', 'border-color')])]),
        'contact' => $def('Contact Details', 'phone', 'Business', [sec('Contact', [ctl('note', 'note', 'Phone, email and address come from Settings.')])], [sec('List', [$colour('color', 'Text colour', '& li'), ...typography('', '& li'), $colour('line', 'Line colour', '& li', 'border-color')])]),
        'figures' => $def('Business Figures', 'counter', 'Business', [sec('Figures', [ctl('note', 'note', 'Counted from your account, so they are always true.')])], [sec('Figures', [$colour('color', 'Number colour', '& b'), ...typography('', '& b'), $colour('title_color', 'Label colour', '& span')])]),
        'site-name' => $def('Business Name', 'name', 'Business', [sec('Name', [ctl('note', 'note', 'Your website’s name. Rename it under Websites.'), align_control('&')])], [sec('Text', [$colour('color', 'Colour', '& .h'), ...typography('', '& .h')])]),
    ];
}

/* ---------- cleaning ---------- */

const SIZE_RE = '/^-?\d{1,4}(\.\d{1,3})?(px|%|em|rem|vw|vh)$/';

function clean_url(string $v): string
{
    $v = trim($v);
    return preg_match('~^(https?://|mailto:|tel:|#|/)[^\s"\'<>]*$~i', $v) || preg_match('~^[a-z0-9-]{1,60}$~', $v) ? mb_substr($v, 0, 500) : '';
}

/** Keeps only simple formatting in the text editor. */
function clean_rich(string $html): string
{
    $html = mb_substr($html, 0, 8000);
    if (trim($html) === '') return '';
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="r">' . $html . '</div>', LIBXML_NONET);
    libxml_clear_errors();
    $keep = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'a', 'ul', 'ol', 'li', 'h3', 'h4', 'blockquote', 'div', 'span'];
    $walk = function (DOMNode $node) use (&$walk, $keep): string {
        if ($node instanceof DOMText) return e($node->textContent);
        if (!$node instanceof DOMElement) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'template'], true)) return '';
        $inner = '';
        foreach ($node->childNodes as $child) $inner .= $walk($child);
        if (!in_array($tag, $keep, true)) return $inner;
        if ($tag === 'br') return '<br>';
        $attr = $tag === 'a' && ($href = clean_url($node->getAttribute('href'))) !== '' ? ' href="' . e($href) . '" rel="noopener"' : '';
        return "<$tag$attr>$inner</$tag>";
    };
    $root = $doc->getElementsByTagName('div')->item(0);
    $out = '';
    if ($root) foreach ($root->childNodes as $child) $out .= $walk($child);
    return $out;
}

/** A value for one control, or null to drop it. */
function clean_value(array $control, $v)
{
    if ($control['type'] === 'repeater') {
        $out = [];
        foreach (array_slice(is_array($v) ? array_values($v) : [], 0, 30) as $item) {
            $row = [];
            foreach ($control['fields'] as $field) if (($x = clean_value($field, $item[$field['id']] ?? '')) !== null) $row[$field['id']] = $x;
            $out[] = $row;
        }
        return $out;
    }
    if ($control['type'] === 'gallery') return array_values(array_filter(array_slice(is_array($v) ? array_values($v) : [], 0, 40), fn ($p) => is_string($p) && site_image($p) !== ''));
    if (!is_scalar($v)) return null;
    $v = (string)$v;
    if ($v === '') return null;
    switch ($control['type']) {
        case 'text': return mb_substr($v, 0, 300);
        case 'textarea': return mb_substr(str_replace("\r", '', $v), 0, 5000);
        case 'rich': return clean_rich($v);
        case 'size': return preg_match(SIZE_RE, $v) ? $v : null;
        case 'dims': $parts = preg_split('/\s+/', trim($v)); return count($parts) === 4 && !array_filter($parts, fn ($p) => $p !== '0' && $p !== 'auto' && !preg_match(SIZE_RE, $p)) ? implode(' ', $parts) : null;
        case 'color': return preg_match('/^(#[0-9a-f]{3,8}|rgba?\([0-9.,\s%]+\)|var\(--(accent|deep|bg|ink|on-accent|on-deep|card)\)|transparent)$/i', $v) ? $v : null;
        case 'select': case 'choose': return isset($control['options'][$v]) ? $v : null;
        case 'media': return site_image($v) !== '' ? $v : null;
        case 'url': return clean_url($v) ?: null;
        case 'number': return is_numeric($v) && abs((float)$v) <= 1000000 ? $v : null;
        case 'switch': return $v === '1' ? '1' : null;
        case 'ident': return trim(preg_replace('/[^A-Za-z0-9_ -]/', '', mb_substr($v, 0, 200))) ?: null;
        default: return null;
    }
}

/** All controls of one element, keyed by setting name. */
function element_controls(string $type): array
{
    static $cache = [];
    if (isset($cache[$type])) return $cache[$type];
    $def = element_types()[$type];
    $out = [];
    foreach ([...$def['content'], ...$def['style'], ...advanced_controls()] as $section) foreach ($section['controls'] as $c) $out[$c['id']] = $c;
    return $cache[$type] = $out;
}

/** The tree as it may be stored: known elements and settings only, limited size and depth. */
function clean_tree($list, int $depth = 0, ?array &$seen = null): array
{
    $seen ??= ['ids' => [], 'count' => 0];
    $out = [];
    foreach (is_array($list) ? $list : [] as $el) {
        $type = is_array($el) ? (string)($el['t'] ?? '') : '';
        if (!isset(element_types()[$type]) || ++$seen['count'] > 600) continue;
        $id = preg_match('/^[a-z0-9]{4,12}$/', (string)($el['id'] ?? '')) && !isset($seen['ids'][$el['id']]) ? $el['id'] : bin2hex(random_bytes(4));
        $seen['ids'][$id] = true;
        $settings = [];
        $controls = element_controls($type);
        foreach ((array)($el['s'] ?? []) as $name => $value) {
            $base = preg_replace('/_(tablet|mobile)$/', '', (string)$name);
            $control = $controls[$name] ?? (!empty($controls[$base]['r']) ? $controls[$base] : null);
            if ($control && ($x = clean_value($control, $value)) !== null) $settings[$name] = $x;
            elseif (in_array($name, ['inner_class', '_hide_empty', '_label'], true) && is_scalar($value)) $settings[$name] = preg_replace('/[^A-Za-z0-9_ &-]/', '', mb_substr((string)$value, 0, 80));
        }
        $node = ['id' => $id, 't' => $type, 's' => $settings];
        if ($type === 'container') $node['c'] = $depth < 8 ? clean_tree($el['c'] ?? [], $depth + 1, $seen) : [];
        $out[] = $node;
    }
    return $out;
}

/* ---------- drawing ---------- */

/** The style rules of one element, for every screen size. */
function element_css(array $el): string
{
    $controls = element_controls($el['t']);
    $s = $el['s'];
    $out = ['' => [], 'tablet' => [], 'mobile' => []];
    foreach ($s as $name => $value) {
        $device = preg_match('/_(tablet|mobile)$/', (string)$name, $m) ? $m[1] : '';
        $control = $controls[$device ? substr($name, 0, -strlen($device) - 1) : $name] ?? null;
        if (!$control || empty($control['css']) || !is_scalar($value)) continue;
        $value = $control['type'] === 'media' ? site_image((string)$value) : (string)$value;
        foreach ($control['css'] as $selector => $rule) {
            $full = implode(',', array_map(fn ($part) => str_replace('&', ".e-{$el['id']}.e", trim($part)), explode(',', $selector)));
            $out[$device][$full][] = str_replace('{v}', $value, $rule);
        }
    }
    $css = '';
    foreach ($out as $device => $rules) {
        $block = '';
        foreach ($rules as $selector => $list) $block .= "$selector{" . implode(';', $list) . '}';
        if ($block !== '') $css .= $device === '' ? $block : '@media (max-width:' . ($device === 'tablet' ? 1024 : 767) . "px){{$block}}";
    }
    if (!empty($s['hide_desktop'])) $css .= "@media (min-width:1025px){.e-{$el['id']}.e{display:none}}";
    if (!empty($s['hide_tablet'])) $css .= "@media (min-width:768px) and (max-width:1024px){.e-{$el['id']}.e{display:none}}";
    if (!empty($s['hide_mobile'])) $css .= "@media (max-width:767px){.e-{$el['id']}.e{display:none}}";
    return $css;
}

/**
 * Draws a tree. $d is site_data() plus 'edit' (inside the builder) and 'widget' (booking address).
 * Style rules are added to $css. An element that has nothing to show returns ''.
 */
function render_tree(array $tree, array $d, string &$css, int $depth = 0): string
{
    $out = '';
    foreach ($tree as $el) $out .= render_element($el, $d, $css, $depth);
    return $out;
}

function render_element(array $el, array $d, string &$css, int $depth = 0): string
{
    $s = $el['s'] ?? [];
    $edit = !empty($d['edit']);
    $type = $el['t'];
    $inner = $type === 'container' ? render_tree($el['c'] ?? [], $d, $css, $depth + 1) : element_html($el, $d);
    if (!$edit && $inner === '' && $type !== 'container' && $type !== 'spacer') return '';
    // a ready-made part that depends on account data hides whole while there is nothing to put in it
    if (!$edit && !empty($s['_hide_empty']) && !preg_match('/<(img|ul|div class="(cards|team)")/', $inner)) return '';
    $css .= element_css($el);
    $classes = "e e-{$el['id']} e-$type" . (!empty($s['cls']) ? " {$s['cls']}" : '') . (!empty($s['animate']) && !$edit ? " anim anim-{$s['animate']}" : '');
    $tag = $type === 'container' ? (($s['tag'] ?? '') ?: ($depth === 0 ? 'section' : 'div')) : 'div';
    $attrs = ' class="' . e($classes) . '"' . (!empty($s['css_id']) ? ' id="' . e($s['css_id']) . '"' : '') . ($edit ? ' data-id="' . e($el['id']) . '" data-t="' . e($type) . '"' : '');
    if ($type === 'container') {
        $classes = !empty($s['boxed']) ? 'in wrap' : 'in';
        $inner = "<div class=\"$classes\">$inner</div>";
    } elseif ($edit && $inner === '') {
        $inner = '<p class="empty">' . e(element_types()[$type]['title']) . ': nothing to show yet.</p>';
    }
    return "<$tag$attrs>$inner</$tag>";
}

/** The inside of one widget. */
function element_html(array $el, array $d): string
{
    $s = $el['s'] ?? [];
    $edit = !empty($d['edit']);
    $extra = !empty($s['inner_class']) ? $s['inner_class'] : '';
    $mark = fn (string $key) => $edit ? ' data-edit="' . $key . '"' : '';
    $href = fn (string $url) => e(preg_match('~^[a-z0-9-]+$~', $url) ? '#' : $url);
    $link = fn (string $html) => !empty($s['link']) && !$edit ? '<a href="' . $href($s['link']) . '">' . $html . '</a>' : $html;
    $lines = fn (string $t) => $edit ? e($t) : nl2br(e($t));
    $image = fn (string $path, string $alt, string $class = '') => ($src = site_image($path)) !== '' ? '<img src="' . e($src) . '" alt="' . e($alt) . '"' . ($class !== '' ? ' class="' . e($class) . '"' : '') . ($edit ? '' : ' loading="lazy"') . '>' : '';
    $icon = fn (string $name) => $name !== '' ? '<span class="ico">' . element_svg($name) . '</span>' : '';
    $t = $d['tenant'];
    $body = '';

    switch ($el['t']) {
        case 'heading':
            $tag = $s['tag'] ?? 'h2';
            $text = (string)($s['title'] ?? '');
            if ($text === '' && !$edit) return '';
            return $link("<$tag class=\"h\"" . $mark('title') . '>' . $lines($text) . "</$tag>");
        case 'text':
            $html = (string)($s['html'] ?? '');
            if ($html === '' && !$edit) return '';
            return '<div class="rich"' . $mark('html') . ">$html</div>";
        case 'image':
            $img = $image((string)($s['image'] ?? ''), (string)($s['alt'] ?? ''), $extra);
            if ($img === '') return $edit ? '<div class="placeholder">' . element_svg('image') . '</div>' : '';
            return $link($img) . (!empty($s['caption']) ? '<p class="caption">' . e($s['caption']) . '</p>' : '');
        case 'button':
            $text = e((string)($s['text'] ?? 'Book now'));
            $inside = $icon($s['icon'] ?? '') . '<span' . $mark('text') . ">$text</span>";
            if ($edit) return '<span class="btn">' . $inside . '</span>';
            $to = (string)($s['link'] ?? '');
            if ($to === '' || preg_match('~^[a-z0-9-]+$~', $to)) return '<button type="button" class="btn" data-book="' . e($to) . '">' . $inside . '</button>';
            return '<a class="btn" href="' . e($to) . '">' . $inside . '</a>';
        case 'video':
            if (!preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', (string)($s['src'] ?? ''), $m)) return $edit ? '<div class="frame placeholder">' . element_svg('video') . '<span>Paste a YouTube link</span></div>' : '';
            return '<div class="frame"><iframe src="https://www.youtube-nocookie.com/embed/' . $m[1] . '" title="Video" allow="encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>';
        case 'divider': return '<hr>';
        case 'spacer': return $edit ? '<span class="gap"></span>' : ' ';
        case 'icon': return $link($icon((string)($s['icon'] ?? 'star')));
        case 'icon-box':
            return $link('<div class="box">' . $icon((string)($s['icon'] ?? '')) . '<h3' . $mark('title') . '>' . e($s['title'] ?? '') . '</h3><p' . $mark('text') . '>' . $lines((string)($s['text'] ?? '')) . '</p></div>');
        case 'image-box':
            return $link('<div class="box">' . $image((string)($s['image'] ?? ''), (string)($s['title'] ?? '')) . '<h3' . $mark('title') . '>' . e($s['title'] ?? '') . '</h3><p' . $mark('text') . '>' . $lines((string)($s['text'] ?? '')) . '</p></div>');
        case 'icon-list':
            foreach ((array)($s['list'] ?? []) as $i) {
                $text = e($i['text'] ?? '');
                if (!empty($i['link']) && !$edit) $text = '<a href="' . $href($i['link']) . '">' . $text . '</a>';
                $body .= '<li>' . $icon($i['icon'] ?? '') . "<span>$text</span></li>";
            }
            return $body !== '' ? "<ul class=\"icons\">$body</ul>" : '';
        case 'counter':
            $n = (string)($s['number'] ?? '0');
            return '<div class="count"><b>' . e($s['prefix'] ?? '') . '<span' . ($edit ? '' : ' data-count="' . e($n) . '"') . '>' . e($n) . '</span>' . e($s['suffix'] ?? '') . '</b><span>' . e($s['title'] ?? '') . '</span></div>';
        case 'star-rating':
            $r = max(0, min(5, (float)($s['rating'] ?? 5)));
            return (!empty($s['title']) ? '<span>' . e($s['title']) . ' </span>' : '') . '<span class="stars" role="img" aria-label="' . $r . ' out of 5" style="--r:' . ($r * 20) . '%">★★★★★</span>';
        case 'testimonial':
            return '<blockquote><p' . $mark('quote') . '>' . $lines((string)($s['quote'] ?? '')) . '</p>' . $image((string)($s['image'] ?? ''), (string)($s['name'] ?? ''), 'face')
                . '<cite><span' . $mark('name') . '>' . e($s['name'] ?? '') . '</span>' . (!empty($s['role']) ? '<small>' . e($s['role']) . '</small>' : '') . '</cite></blockquote>';
        case 'accordion':
            foreach ((array)($s['list'] ?? []) as $i) $body .= '<details' . ($edit ? ' open' : '') . '><summary>' . e($i['title'] ?? '') . '</summary><p>' . nl2br(e($i['text'] ?? '')) . '</p></details>';
            return $body;
        case 'tabs':
            $panels = '';
            foreach (array_values((array)($s['list'] ?? [])) as $k => $i) {
                $body .= '<button type="button" role="tab" id="' . $el['id'] . "-t$k\" aria-controls=\"{$el['id']}-p$k\" aria-selected=\"" . ($k ? 'false' : 'true') . '">' . e($i['title'] ?? '') . '</button>';
                $panels .= '<div role="tabpanel" id="' . $el['id'] . "-p$k\" aria-labelledby=\"{$el['id']}-t$k\"" . ($k ? ' hidden' : '') . '>' . nl2br(e($i['text'] ?? '')) . '</div>';
            }
            return $body !== '' ? "<div class=\"tabset\"><div role=\"tablist\">$body</div>$panels</div>" : '';
        case 'gallery':
            foreach ((array)($s['images'] ?? []) as $p) $body .= $image((string)$p, $d['sf']['name'] . ' photo');
            return $body !== '' ? "<div class=\"gallery\">$body</div>" : '';
        case 'social':
            foreach ((array)($s['list'] ?? []) as $i) {
                $net = (string)($i['network'] ?? '');
                if ($net === '' || (empty($i['url']) && !$edit)) continue;
                $body .= '<a href="' . ($edit ? '#' : $href((string)($i['url'] ?? ''))) . '" rel="noopener" target="_blank">' . e(['x' => 'X', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'linkedin' => 'LinkedIn'][$net] ?? ucfirst($net)) . '</a>';
            }
            return $body !== '' ? "<div class=\"socials\">$body</div>" : '';
        case 'map':
            $address = (string)($s['address'] ?? '') ?: (string)$t['address'];
            if ($address === '') return '';
            return '<iframe title="Map showing ' . e($address) . '" loading="lazy" src="https://www.google.com/maps?q=' . rawurlencode($address) . '&amp;output=embed"></iframe>';
        case 'points':
            $n = 0;
            foreach ((array)($s['list'] ?? []) as $i) $body .= '<article><i>' . sprintf('%02d', ++$n) . '</i><h3>' . e($i['title'] ?? '') . '</h3><p>' . e($i['text'] ?? '') . '</p></article>';
            return $body !== '' ? "<div class=\"features\">$body</div>" : '';
        case 'services':
            $category = '';
            foreach ($d['services'] as $x) {
                if ($x['category'] !== $category) $body .= ($category !== '' ? '</div>' : '') . '<h3>' . e($category = $x['category']) . '</h3><div class="services">';
                $price = (float)$x['price'] > 0 ? money((float)$x['price'], $t['currency']) : 'Free';
                $body .= '<button type="button" class="service" data-book="' . e($x['slug']) . '"><span><b>' . e($x['name']) . '</b><small>' . (int)$x['duration_minutes'] . ' min</small></span><strong>' . e($price) . '</strong></button>';
            }
            return $category !== '' ? "$body</div>" : '';
        case 'booking': return '<iframe class="booking-frame" title="Book an appointment" src="' . e($d['widget']) . '"></iframe>';
        case 'team':
            foreach ($d['team'] as $m) $body .= '<figure>' . ($m['avatar_url'] ? '<img src="' . asset($m['avatar_url']) . '" alt="">' : '<span class="initial">' . e(strtoupper(mb_substr($m['name'], 0, 1))) . '</span>')
                . '<figcaption><b>' . e($m['name']) . '</b><small>' . e($m['position']) . '</small></figcaption></figure>';
            return $body !== '' ? "<div class=\"team\">$body</div>" : '';
        case 'reviews':
            foreach ($d['reviews'] as $r) $body .= '<blockquote><span class="stars-row">' . str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) . '</span><p>' . e($r['comment']) . '</p><cite>' . e($r['name']) . '</cite></blockquote>';
            return $body !== '' ? "<div class=\"cards\">$body</div>" : '';
        case 'hours':
            foreach ($d['hours'] as $day => $h) $body .= '<li><span>' . $day . '</span><span>' . $h . '</span></li>';
            return $body !== '' ? "<ul class=\"hours\">$body</ul>" : '';
        case 'contact':
            foreach (['Phone' => [$t['phone'], 'tel:'], 'Email' => [$t['email'], 'mailto:'], 'Address' => [$t['address'], '']] as $label => [$value, $scheme]) {
                if ($value) $body .= '<li><b>' . $label . '</b>' . ($scheme ? '<a href="' . $scheme . e($value) . '">' . e($value) . '</a>' : '<span>' . e($value) . '</span>') . '</li>';
            }
            return $body !== '' ? "<ul class=\"contact\">$body</ul>" : '';
        case 'figures':
            foreach (site_figures($d) as [$figure, $label]) $body .= '<li><b>' . e($figure) . '</b><span>' . e($label) . '</span></li>';
            return $body !== '' ? '<ul class="' . e($extra ?: 'stats') . "\">$body</ul>" : '';
        case 'site-name': return '<span class="h ' . e($extra) . '">' . e($d['sf']['name']) . '</span>';
    }
    return '';
}

/* ---------- ready-made parts ---------- */

/** A new element with its starting settings. */
function el(string $type, array $settings = [], array $children = []): array
{
    $node = ['id' => bin2hex(random_bytes(4)), 't' => $type, 's' => $settings + element_types()[$type]['start']];
    if ($type === 'container') $node['c'] = $children;
    return $node;
}

/**
 * Turns one ready-made section (what the templates are written in) into containers and widgets,
 * keeping the class names the template styles look for.
 */
function section_element(array $section, string $heroStyle): ?array
{
    $v = $section['data'] ?? [];
    $title = (string)($v['title'] ?? '');
    $text = (string)($v['text'] ?? '');
    $rich = fn (string $t) => '<p>' . nl2br(e($t), false) . '</p>';
    $head = array_values(array_filter([
        $title !== '' ? el('heading', ['title' => $title, 'tag' => 'h2']) : null,
        $text !== '' ? el('text', ['html' => $rich($text), 'cls' => 'lead']) : null,
    ]));
    $block = fn (string $name, array $kids, array $more = []) => el('container', ['cls' => "block block-$name", 'boxed' => '1', '_label' => section_types()[$name][0] ?? ucfirst($name)] + $more, $kids);
    $list = fn (string $lines, string $a, string $b) => array_map(fn ($p) => [$a => $p[0], $b => $p[1]], pipe_lines($lines));

    switch ($section['type']) {
        case 'hero':
            $image = (string)($v['image'] ?? '');
            $copy = [
                el('heading', ['title' => (string)($v['kicker'] ?? ''), 'tag' => 'p', 'cls' => 'kicker']),
                el('heading', ['title' => $title, 'tag' => 'h1']),
                el('text', ['html' => $rich($text), 'cls' => 'intro']),
                el('button', ['text' => (string)(($v['button'] ?? '') ?: 'Book now')]),
            ];
            $side = [el('image', ['image' => (string)($v['inset'] ?? ''), 'inner_class' => 'hero-inset']), el('figures', ['inner_class' => 'hero-facts'])];
            return el('container', ['cls' => "hero hero-$heroStyle" . ($image !== '' ? ' has-image' : ''), '_label' => 'Header banner'], [
                el('container', ['cls' => 'hero-media', '_label' => 'Banner photo'], [el('image', ['image' => $image])]),
                el('container', ['cls' => 'wrap', '_label' => 'Banner content'], [
                    el('container', ['cls' => 'hero-copy', '_label' => 'Words'], $copy),
                    el('container', ['cls' => 'hero-side', '_label' => 'Side'], $side),
                ]),
                el('site-name', ['inner_class' => 'hero-word', 'cls' => 'hero-word-box']),
            ]);
        case 'text':
            $kids = [el('container', ['_label' => 'Words'], array_values(array_filter([
                $title !== '' ? el('heading', ['title' => $title, 'tag' => 'h2']) : null,
                el('text', ['html' => $rich($text)]),
            ])))];
            if (($v['image'] ?? '') !== '') $kids[] = el('image', ['image' => $v['image']]);
            return $block('text', [el('container', ['cls' => 'split' . (count($kids) === 1 ? ' single' : ''), '_label' => 'Columns'], $kids)]);
        case 'features': return $block('features', [...$head, el('points', ['list' => $list((string)($v['items'] ?? ''), 'title', 'text')])]);
        case 'faq': return $block('faq', [...$head, el('accordion', ['list' => $list((string)($v['items'] ?? ''), 'title', 'text')])]);
        case 'stats': return $block('stats', [...$head, el('figures')], ['_hide_empty' => '1']);
        case 'services': return $block('services', [...$head, el('services')]);
        case 'gallery': return $block('gallery', [...$head, el('gallery', ['images' => array_values((array)($v['images'] ?? []))])], ['_hide_empty' => '1']);
        case 'team': return $block('team', [...$head, el('team')]);
        case 'reviews': return $block('reviews', [...$head, el('reviews')], ['_hide_empty' => '1']);
        case 'hours': return $block('hours', [...$head, el('hours')]);
        case 'contact': return $block('contact', [...$head, el('contact')]);
        case 'booking': return $block('booking', [...$head, el('booking')]);
        case 'cta':
            return el('container', ['cls' => 'cta', 'boxed' => '1', '_label' => 'Booking call to action'], [...$head, el('button', ['text' => (string)(($v['button'] ?? '') ?: 'Book now')])]);
    }
    return null;
}

/** A page's stored JSON as an element tree, whether it was saved as elements or as ready-made sections. */
function page_tree(?string $json, array $page, string $heroStyle): array
{
    $list = json_decode((string)$json, true) ?: [];
    if (!$list || isset($list[0]['t'])) return $list;
    $out = [];
    // inner pages open with their name
    if (empty($page['is_home']) && !in_array('hero', array_column($list, 'type'), true)) {
        $out[] = el('container', ['cls' => 'page-head', 'boxed' => '1', '_label' => 'Page title'], [el('heading', ['title' => (string)($page['title'] ?? ''), 'tag' => 'h1'])]);
    }
    foreach ($list as $section) if ($node = section_element($section, $heroStyle)) $out[] = $node;
    return $out;
}
