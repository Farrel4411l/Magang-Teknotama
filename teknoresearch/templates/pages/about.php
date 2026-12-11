<?php
/**
 * TeknoResearch — About & Editorial Standards Page
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array{label: string, url: ?string}> $breadcrumbs */
?>
<section class="tr-container pt-8 sm:pt-10">
  <?php echo $app->renderPartial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>

  <div class="max-w-3xl">
    <h1 class="font-serif text-3xl font-bold tracking-tight text-ink sm:text-4xl">
      <?php echo tr_e($t['about_title']); ?>
    </h1>
    <p class="mt-3 text-base leading-7 text-slateink sm:text-lg">
      <?php echo tr_e($t['about_sub']); ?>
    </p>
  </div>

  <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
    <div class="min-w-0 space-y-6 lg:col-span-8">
      <div class="tr-card p-6 sm:p-8">
        <h2 class="font-serif text-2xl font-bold text-ink"><?php echo tr_e($t['about_mission_title']); ?></h2>
        <p class="mt-4 text-base leading-7 text-slateink"><?php echo tr_e($t['about_mission_p1']); ?></p>
        <p class="mt-4 text-base leading-7 text-slateink"><?php echo tr_e($t['about_mission_p2']); ?></p>
      </div>

      <div class="tr-card p-6 sm:p-8">
        <h2 class="font-serif text-2xl font-bold text-ink"><?php echo tr_e($t['about_standards_title']); ?></h2>
        <div class="mt-5 space-y-5">
          <div class="border-l-2 border-navy-900 pl-4">
            <h3 class="text-base font-bold text-ink"><?php echo tr_e($t['about_std_1_title']); ?></h3>
            <p class="mt-1 text-sm leading-6 text-slateink"><?php echo tr_e($t['about_std_1_desc']); ?></p>
          </div>
          <div class="border-l-2 border-navy-900 pl-4">
            <h3 class="text-base font-bold text-ink"><?php echo tr_e($t['about_std_2_title']); ?></h3>
            <p class="mt-1 text-sm leading-6 text-slateink"><?php echo tr_e($t['about_std_2_desc']); ?></p>
          </div>
          <div class="border-l-2 border-navy-900 pl-4">
            <h3 class="text-base font-bold text-ink"><?php echo tr_e($t['about_std_3_title']); ?></h3>
            <p class="mt-1 text-sm leading-6 text-slateink"><?php echo tr_e($t['about_std_3_desc']); ?></p>
          </div>
        </div>
      </div>
    </div>

    <aside class="min-w-0 space-y-6 lg:col-span-4">
      <div class="tr-card p-6">
        <h2 class="font-serif text-xl font-bold text-ink"><?php echo tr_e($t['about_contact_title']); ?></h2>
        <p class="mt-2 text-sm leading-6 text-slateink"><?php echo tr_e($t['about_contact_desc']); ?></p>
        <a href="mailto:<?php echo tr_e(TR_CONTACT_EMAIL); ?>" class="mt-4 inline-flex items-center gap-2 font-mono text-sm font-semibold text-navy-900 hover:underline break-all">
          <?php echo tr_e(TR_CONTACT_EMAIL); ?>
        </a>
        <div class="mt-5 border-t border-stone-100 pt-4">
          <a href="<?php echo tr_e(TR_PARENT_URL); ?>" target="_blank" rel="noopener noreferrer" class="tr-btn-secondary w-full">
            <span><?php echo tr_e(TR_ORG_NAME); ?></span>
            <?php echo tr_icon('arrow-up-right', 'h-4 w-4'); ?>
          </a>
        </div>
      </div>

      <div class="rounded-xl border border-stone-200 bg-sand p-6">
        <h2 class="text-sm font-bold uppercase tracking-wider text-ink"><?php echo tr_e($t['home_studio_cta_title']); ?></h2>
        <p class="mt-2 text-xs leading-5 text-slateink"><?php echo tr_e($t['home_studio_cta_desc']); ?></p>
        <a href="<?php echo tr_e(tr_url('admin/')); ?>" rel="nofollow" class="tr-btn-primary mt-4 w-full text-xs">
          <?php echo tr_icon('lock', 'h-4 w-4'); ?>
          <span><?php echo tr_e($t['home_studio_cta_btn']); ?></span>
        </a>
      </div>
    </aside>
  </div>
</section>
