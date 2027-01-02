<?php
/**
 * TeknoResearch — Public Editorial Layout Shell (PHP 8.3-strict)
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var array<string, mixed> $seo */
/** @var string $pageContent */
/** @var App $app */
/** @var string $navActive */
/** @var string $switchPath */
?>
<!DOCTYPE html>
<html lang="<?php echo tr_e($lang); ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>window.dataLayer=window.dataLayer||[];</script>
  <!-- Google Tag Manager (Public Container GTM-K8MSKHH7) -->
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo tr_e(TR_GTM_ID); ?>');</script>

  <?php echo SeoBuilder::renderHeadTags($seo); ?>

  <meta name="theme-color" content="#0F2A5F">
  <link rel="icon" type="image/svg+xml" href="<?php echo tr_e(tr_asset('assets/img/brand-mark.svg')); ?>">
  <link rel="alternate" type="application/atom+xml" title="<?php echo tr_e(TR_SITE_NAME); ?> Atom Feed" href="<?php echo tr_e(tr_url('feed.xml', true)); ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;0,6..72,700;1,6..72,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo tr_e(tr_asset('assets/css/app.min.css')); ?>">
</head>
<body class="flex min-h-screen flex-col bg-alabaster font-sans text-ink antialiased">
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo tr_e(TR_GTM_ID); ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-navy-900 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
    <?php echo tr_e($t['skip_to_content']); ?>
  </a>

  <?php echo $app->renderPartial('header', ['lang' => $lang, 't' => $t, 'navActive' => $navActive ?? '', 'switchPath' => $switchPath ?? '']); ?>

  <main id="main-content" class="flex-1">
    <?php echo $pageContent; ?>
  </main>

  <?php echo $app->renderPartial('footer', ['lang' => $lang, 't' => $t]); ?>

  <script defer src="<?php echo tr_e(tr_asset('assets/js/app.js')); ?>"></script>
  <script defer src="/assets/tas/tas-client.js?v=20270102"></script>
</body>
</html>
