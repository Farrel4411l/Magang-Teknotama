<?php
/**
 * TeknoResearch — Internal Research Studio Layout (Strictly noindex, nofollow, noarchive; 0 GTM)
 */

declare(strict_types=1);

/** @var string $pageTitle */
/** @var string $csrfToken */
/** @var string $pageContent */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <meta name="tr-csrf" content="<?php echo tr_e($csrfToken); ?>">
  <title><?php echo tr_e($pageTitle); ?></title>
  <link rel="icon" type="image/svg+xml" href="<?php echo tr_e(tr_asset('assets/img/brand-mark.svg')); ?>">
  <link rel="stylesheet" href="<?php echo tr_e(tr_asset('assets/css/app.min.css')); ?>">
</head>
<body class="min-h-screen bg-alabaster font-sans text-ink antialiased">
  <?php echo $pageContent; ?>
  <div id="tr-toast" hidden role="status" aria-live="polite" class="fixed bottom-4 right-4 z-50 max-w-sm rounded-lg border border-stone-300 bg-ink px-4 py-3 text-sm font-medium text-white shadow-lg"></div>
  <script defer src="<?php echo tr_e(tr_asset('assets/js/admin.js')); ?>"></script>
</body>
</html>
