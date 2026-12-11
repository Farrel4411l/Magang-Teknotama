<?php
/**
 * TeknoResearch — Custom 404 Page (noindex, nofollow)
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
?>
<section class="tr-container py-16 sm:py-24">
  <div class="tr-card mx-auto max-w-xl p-8 text-center sm:p-10">
    <p class="font-mono text-sm font-bold tracking-widest text-navy-700">HTTP 404</p>
    <h1 class="mt-3 font-serif text-3xl font-bold text-ink"><?php echo tr_e($t['not_found_title']); ?></h1>
    <p class="mt-3 text-sm leading-6 text-slateink"><?php echo tr_e($t['not_found_desc']); ?></p>
    <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
      <a href="<?php echo tr_e(tr_lang_url($lang, '')); ?>" class="tr-btn-primary"><?php echo tr_e($t['not_found_home']); ?></a>
      <a href="<?php echo tr_e(tr_lang_url($lang, 'papers')); ?>" class="tr-btn-secondary"><?php echo tr_e($t['not_found_catalog']); ?></a>
    </div>
  </div>
</section>
