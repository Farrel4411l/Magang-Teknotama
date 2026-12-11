<?php
/**
 * TeknoResearch — Public Header & Responsive Navigation (1:1 Parity Desktop & Mobile)
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var string $navActive */
/** @var string $switchPath */

$otherLang = $lang === 'id' ? 'en' : 'id';
$switchUrl = tr_lang_url($otherLang, $switchPath);

$navItems = [
    ['key' => 'home',     'label' => $t['nav_home'],     'url' => tr_lang_url($lang, '')],
    ['key' => 'papers',   'label' => $t['nav_papers'],   'url' => tr_lang_url($lang, 'papers')],
    ['key' => 'entities', 'label' => $t['nav_entities'], 'url' => tr_lang_url($lang, 'entities')],
    ['key' => 'about',    'label' => $t['nav_about'],    'url' => tr_lang_url($lang, 'about')],
];
?>
<header class="sticky top-0 z-40 border-b border-stone-200 bg-alabaster/95 backdrop-blur-sm">
  <div class="tr-container flex h-16 items-center justify-between gap-3">
    <a href="<?php echo tr_e(tr_lang_url($lang, '')); ?>" class="flex min-w-0 items-center gap-2.5 text-ink hover:opacity-90">
      <img src="<?php echo tr_e(tr_asset('assets/img/brand-mark.svg')); ?>" alt="" width="32" height="32" class="h-8 w-8 shrink-0 rounded-lg">
      <span class="flex min-w-0 flex-col leading-tight">
        <span class="truncate font-serif text-lg font-bold tracking-tight text-ink">TeknoResearch</span>
        <span class="hidden truncate text-[11px] font-medium tracking-wide text-muted sm:block">PT Teknotama Prakarsa Mulia</span>
      </span>
    </a>

    <nav aria-label="Primary Navigation" class="hidden items-center gap-1 md:flex">
      <?php foreach ($navItems as $item):
          $isActive = ($navActive === $item['key']);
          $linkClass = $isActive
              ? 'rounded-lg bg-navy-50 px-3 py-2 text-sm font-semibold text-navy-900'
              : 'rounded-lg px-3 py-2 text-sm font-medium text-slateink transition-colors hover:bg-sand hover:text-ink';
      ?>
        <a href="<?php echo tr_e($item['url']); ?>" class="<?php echo $linkClass; ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>>
          <?php echo tr_e($item['label']); ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="flex shrink-0 items-center gap-2">
      <a href="<?php echo tr_e($switchUrl); ?>"
         aria-label="<?php echo tr_e($t['switch_to_aria']); ?>"
         class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-ink transition-colors hover:bg-sand">
        <?php echo tr_icon('globe', 'h-3.5 w-3.5 text-navy-900'); ?>
        <span><?php echo tr_e(strtoupper($lang)); ?></span>
        <span class="text-stone-400">/</span>
        <span class="text-muted"><?php echo tr_e($t['switch_to_label']); ?></span>
      </a>

      <a href="<?php echo tr_e(TR_PARENT_URL); ?>"
         target="_blank"
         rel="noopener noreferrer"
         class="hidden min-h-[36px] items-center gap-1 rounded-lg border border-stone-200 bg-sand px-2.5 py-1.5 text-xs font-semibold text-slateink transition-colors hover:border-stone-300 hover:text-ink md:inline-flex">
        <span><?php echo tr_e($t['nav_parent_site']); ?></span>
        <?php echo tr_icon('arrow-up-right', 'h-3.5 w-3.5'); ?>
      </a>

      <button type="button"
              id="tr-mobile-toggle"
              aria-expanded="false"
              aria-controls="tr-mobile-menu"
              aria-label="<?php echo tr_e($t['menu_open']); ?>"
              class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-stone-300 bg-white text-ink hover:bg-sand md:hidden">
        <span id="tr-menu-icon-open"><?php echo tr_icon('menu', 'h-5 w-5'); ?></span>
        <span id="tr-menu-icon-close" class="hidden"><?php echo tr_icon('x', 'h-5 w-5'); ?></span>
      </button>
    </div>
  </div>

  <div id="tr-mobile-menu" hidden class="border-t border-stone-200 bg-white md:hidden">
    <div class="tr-container flex flex-col gap-1 py-3">
      <?php foreach ($navItems as $item):
          $isActive = ($navActive === $item['key']);
          $mobileCls = $isActive
              ? 'flex min-h-[44px] items-center rounded-lg bg-navy-50 px-3 py-2.5 text-sm font-semibold text-navy-900'
              : 'flex min-h-[44px] items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slateink hover:bg-sand';
      ?>
        <a href="<?php echo tr_e($item['url']); ?>" class="<?php echo $mobileCls; ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>>
          <?php echo tr_e($item['label']); ?>
        </a>
      <?php endforeach; ?>
      <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-stone-200 pt-3">
        <a href="<?php echo tr_e(TR_PARENT_URL); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-stone-200 bg-sand px-3 py-2 text-xs font-semibold text-ink">
          <span><?php echo tr_e($t['nav_parent_site']); ?></span>
          <?php echo tr_icon('arrow-up-right', 'h-3.5 w-3.5'); ?>
        </a>
        <a href="<?php echo tr_e(tr_url('admin/')); ?>"
           rel="nofollow"
           class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-stone-200 px-3 py-2 text-xs font-semibold text-muted hover:text-ink">
          <?php echo tr_icon('lock', 'h-3.5 w-3.5'); ?>
          <span><?php echo tr_e($t['nav_studio']); ?></span>
        </a>
      </div>
    </div>
  </div>
</header>
