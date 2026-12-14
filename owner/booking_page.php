<?php
require __DIR__ . '/../includes/owner.php';
if (is_post()) {
    $problem = change_tenant_slug($tid, post('slug'));
    flash($problem ?? 'Web address saved. The old one now redirects to it.', $problem ? 'error' : 'success');
    redirect('owner/booking_page.php');
}

$public = bookie_public_url($u['tenant_slug']);
$embed = fn(string $src) => '<div id="bookie-embed" data-url="' . $src . "\"></div>\n<script src=\"" . url('embed.js') . '"></script>';
app_start('owner', 'Booking page', 'Share your booking link or embed the scheduler', '<a class="btn-primary" target="_blank" href="' . e($public) . '">Open public page</a>');
?>
<form method="post" class="card mb-5 p-6" data-confirm="Change your web address? Links you already shared will redirect to the new one."><?= csrf_field() ?>
  <h2 class="mb-1 font-bold">Your web address</h2><p class="mb-3 text-sm text-slate-500">Only people you give this link to will know where to book.</p>
  <div class="flex flex-wrap items-center gap-2"><input class="input !w-56" name="slug" value="<?= e($u['tenant_slug']) ?>" required minlength="3" maxlength="63" autocapitalize="none" spellcheck="false">
    <?php if (root_domain() !== '') echo '<span class="text-sm text-slate-500">.' . e(root_domain() . base_parts()[1]) . '</span>'; ?><button class="btn-dark">Save address</button></div>
</form>
<div class="mb-5 grid gap-5 lg:grid-cols-2">
  <section class="card p-6"><h2 class="mb-3 font-bold">Direct booking link</h2><p class="mb-6 text-sm text-slate-500">Share this link by email, SMS or social media. Anyone with it can book your active providers.</p>
    <p class="label">Your public link</p><div class="flex gap-2"><input class="input" readonly id="pub" value="<?= e($public) ?>"><button class="btn-ghost" data-copy="#pub">Copy</button></div>
    <p class="mt-4 flex flex-wrap gap-2"><a class="btn-ghost btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Book with ' . $u['tenant_name'] . ': ' . $public) ?>">Share on WhatsApp</a>
      <a class="btn-ghost btn-sm" href="mailto:?subject=<?= rawurlencode('Book with ' . $u['tenant_name']) ?>&amp;body=<?= rawurlencode($public) ?>">Share by email</a></p></section>
  <section class="card bg-accent/5 p-6"><h2 class="mb-3 font-bold">Website embed</h2><p class="mb-4 text-sm text-slate-500">Add your storefront directory to your own website. It resizes to fit the page.</p>
    <p class="label">Embed code</p><textarea class="input mb-3 font-mono !text-xs" rows="4" readonly id="em1"><?= e($embed($public)) ?></textarea><button class="btn-primary w-full" data-copy="#em1">Copy embed code</button></section>
</div>
<section class="card p-6"><h2 class="mb-3 font-bold">Booking widget embed</h2><p class="mb-4 text-sm text-slate-500">Just the booking steps, inline. It is the same widget that opens from the "Book" button on your storefronts.</p>
  <p class="label">Embed code</p><textarea class="input mb-3 font-mono !text-xs" rows="3" readonly id="em2"><?= e($embed(url('booking/widget_embed.php?tenant=' . $u['tenant_slug']))) ?></textarea><button class="btn-ghost" data-copy="#em2">Copy embed code</button></section>
<?php app_end();
