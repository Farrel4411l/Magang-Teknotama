<?php
/**
 * TeknoResearch — Public Footer
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
?>
<footer class="mt-16 border-t border-stone-200 bg-white">
  <div class="tr-container py-10">
    <div class="grid grid-cols-1 gap-8 md:grid-cols-12">
      <div class="min-w-0 md:col-span-5">
        <a href="<?php echo tr_e(tr_lang_url($lang, '')); ?>" class="inline-flex items-center gap-2.5 text-ink">
          <img src="<?php echo tr_e(tr_asset('assets/img/brand-mark.svg')); ?>" alt="" width="28" height="28" class="h-7 w-7 rounded-md">
          <span class="font-serif text-lg font-bold">TeknoResearch</span>
        </a>
        <p class="mt-3 max-w-sm text-sm leading-6 text-muted">
          <?php echo tr_e($t['footer_tagline']); ?>
        </p>
        <p class="mt-2 text-xs text-muted">
          <?php echo tr_e(TR_CONTACT_EMAIL); ?>
        </p>
      </div>

      <div class="min-w-0 md:col-span-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-ink"><?php echo tr_e($t['footer_col_explore']); ?></h2>
        <ul class="mt-3 space-y-2 text-sm text-slateink">
          <li><a href="<?php echo tr_e(tr_lang_url($lang, '')); ?>" class="hover:text-navy-700"><?php echo tr_e($t['nav_home']); ?></a></li>
          <li><a href="<?php echo tr_e(tr_lang_url($lang, 'papers')); ?>" class="hover:text-navy-700"><?php echo tr_e($t['nav_papers']); ?></a></li>
          <li><a href="<?php echo tr_e(tr_lang_url($lang, 'entities')); ?>" class="hover:text-navy-700"><?php echo tr_e($t['nav_entities']); ?></a></li>
          <li><a href="<?php echo tr_e(tr_lang_url($lang, 'about')); ?>" class="hover:text-navy-700"><?php echo tr_e($t['nav_about']); ?></a></li>
        </ul>
      </div>

      <div class="min-w-0 md:col-span-2">
        <h2 class="text-xs font-bold uppercase tracking-wider text-ink"><?php echo tr_e($t['footer_col_standards']); ?></h2>
        <ul class="mt-3 space-y-2 text-sm text-slateink">
          <li><a href="<?php echo tr_e(tr_url('sitemap.xml')); ?>" class="hover:text-navy-700"><?php echo tr_e($t['footer_sitemap']); ?></a></li>
          <li>
            <a href="<?php echo tr_e(tr_url('feed.xml')); ?>" class="inline-flex items-center gap-1.5 hover:text-navy-700">
              <?php echo tr_icon('rss', 'h-3.5 w-3.5 text-navy-700'); ?>
              <span><?php echo tr_e($t['footer_rss']); ?></span>
            </a>
          </li>
        </ul>
      </div>

      <div class="min-w-0 md:col-span-2">
        <h2 class="text-xs font-bold uppercase tracking-wider text-ink"><?php echo tr_e($t['footer_col_group']); ?></h2>
        <ul class="mt-3 space-y-2 text-sm text-slateink">
          <li>
            <a href="<?php echo tr_e(TR_PARENT_URL); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 hover:text-navy-700">
              <span>teknotama.com</span>
              <?php echo tr_icon('arrow-up-right', 'h-3.5 w-3.5'); ?>
            </a>
          </li>
          <li>
            <a href="<?php echo tr_e(tr_url('admin/')); ?>" rel="nofollow" class="inline-flex items-center gap-1.5 text-muted hover:text-navy-700">
              <?php echo tr_icon('lock', 'h-3.5 w-3.5'); ?>
              <span><?php echo tr_e($t['nav_studio']); ?></span>
            </a>
          </li>
        </ul>
      </div>
    </div>

    <div class="mt-8 flex flex-col items-start justify-between gap-3 border-t border-stone-200 pt-6 text-xs text-muted sm:flex-row sm:items-center">
      <p>&copy; <?php echo date('Y'); ?> <?php echo tr_e(TR_ORG_NAME); ?>. <?php echo tr_e($t['footer_rights']); ?></p>
      <p class="font-mono text-[11px]">TeknoResearch v<?php echo tr_e(TR_APP_VERSION); ?></p>
    </div>
  </div>
</footer>
