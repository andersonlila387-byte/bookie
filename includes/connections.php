<?php
/* "Connect Google / Zoom" card used by owner settings and staff account settings. */
require_once __DIR__ . '/integrations.php';

function connections_card(int $userId): string
{
    $out = '<section class="card"><div class="card-head"><h3 class="card-title">Calendar &amp; meetings</h3></div>';
    foreach (oauth_providers() as $key => $p) {
        $connected = (bool)val('SELECT 1 FROM integration_accounts WHERE user_id = ? AND provider = ?', [$userId, $key]);
        $out .= '<div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 text-sm"><span class="mr-auto font-medium">' . e($p['label']) . '</span>';
        if (!oauth_configured($key)) {
            $out .= '<span class="text-xs text-slate-400">Not set up on this server (add the client ID in config.php)</span>';
        } else {
            $out .= '<form method="post" action="' . url('integrations/connect.php') . '">' . csrf_field() . '<input type="hidden" name="provider" value="' . $key . '">'
                . ($connected ? '<span class="badge-green mr-2">connected</span><button name="action" value="disconnect" class="btn-danger btn-sm">Disconnect</button>' : '<button name="action" value="connect" class="btn-ghost btn-sm">Connect</button>') . '</form>';
        }
        $out .= '</div>';
    }
    return $out . '</section>';
}
