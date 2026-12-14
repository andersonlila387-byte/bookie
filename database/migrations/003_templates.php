<?php
/* Template packages: a business type the owner typed, a template being tried as a draft, and the new template names. */
return function (): void {
    $db = db();
    $db->exec('ALTER TABLE tenants ADD industry_label VARCHAR(80) NULL AFTER industry');
    $db->exec("ALTER TABLE storefronts ADD draft_theme VARCHAR(30) NULL AFTER theme, MODIFY theme VARCHAR(30) NOT NULL DEFAULT 'ember'");
    foreach (['local' => 'ember', 'studio' => 'frame', 'tech' => 'meridian', 'wellness' => 'lotus'] as $old => $new) {
        q('UPDATE storefronts SET theme = ? WHERE theme = ?', [$new, $old]);
    }
};
