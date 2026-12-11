<?php
/**
 * TeknoResearch — Breadcrumb Trail Partial
 */

declare(strict_types=1);

/** @var list<array{label: string, url: ?string}> $breadcrumbs */
if (empty($breadcrumbs)) {
    return;
}
?>
<nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-1.5 text-xs text-muted">
  <?php foreach ($breadcrumbs as $idx => $crumb): ?>
    <?php if ($idx > 0): ?>
      <?php echo tr_icon('chevron-right', 'h-3.5 w-3.5 shrink-0 text-stone-400'); ?>
    <?php endif; ?>
    <?php if (!empty($crumb['url'])): ?>
      <a href="<?php echo tr_e($crumb['url']); ?>" class="hover:text-navy-700 hover:underline"><?php echo tr_e($crumb['label']); ?></a>
    <?php else: ?>
      <span class="font-medium text-ink break-words" aria-current="page"><?php echo tr_e($crumb['label']); ?></span>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
