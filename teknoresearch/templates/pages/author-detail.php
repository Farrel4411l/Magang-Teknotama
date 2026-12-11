<?php
/**
 * TeknoResearch — Researcher / Author Profile Page
 */

declare(strict_types=1);

/** @var string $lang */
/** @var array<string, string> $t */
/** @var App $app */
/** @var list<array{label: string, url: ?string}> $breadcrumbs */
/** @var array<string, mixed> $author */
/** @var ?array<string, mixed> $entity */
/** @var list<array<string, mixed>> $papers */

$avatarFile = trim((string) ($author['avatar'] ?? ''));
$links = is_array($author['links'] ?? null) ? $author['links'] : [];
$linkLabels = [
    'google_scholar' => 'Google Scholar',
    'orcid'          => 'ORCID',
    'linkedin'       => 'LinkedIn',
    'github'         => 'GitHub',
];
?>
<section class="tr-container pt-8 sm:pt-10">
  <?php echo $app->renderPartial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>

  <div class="tr-card p-6 sm:p-8">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
      <?php if ($avatarFile !== ''): ?>
        <img src="<?php echo tr_e(tr_url('media/' . $avatarFile)); ?>" alt="" class="h-20 w-20 shrink-0 rounded-2xl border border-stone-200 object-cover bg-white">
      <?php else: ?>
        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-navy-200 bg-navy-50 text-navy-900">
          <?php echo tr_icon('user', 'h-9 w-9'); ?>
        </div>
      <?php endif; ?>

      <div class="min-w-0 flex-1">
        <h1 class="font-serif text-3xl font-bold tracking-tight text-ink sm:text-4xl break-words">
          <?php echo tr_e((string) $author['name']); ?>
        </h1>
        <p class="mt-1 text-base font-medium text-navy-900 break-words">
          <?php echo tr_e((string) ($author['role'][$lang] ?? $author['role']['en'] ?? '')); ?>
        </p>

        <?php if ($entity !== null): ?>
          <p class="mt-1.5 text-sm text-muted">
            <?php echo tr_e($t['author_affiliation']); ?>:
            <a href="<?php echo tr_e(tr_lang_url($lang, 'entities/' . (string) $entity['slug'])); ?>" class="font-semibold text-ink hover:text-navy-700 hover:underline">
              <?php echo tr_e((string) $entity['name']); ?>
            </a>
          </p>
        <?php endif; ?>

        <p class="mt-4 max-w-3xl text-sm leading-6 text-slateink break-words">
          <?php echo tr_e((string) ($author['bio'][$lang] ?? $author['bio']['en'] ?? '')); ?>
        </p>

        <?php
        $validLinks = [];
        foreach ($linkLabels as $k => $lbl) {
            $url = tr_valid_http_url((string) ($links[$k] ?? ''));
            if ($url !== '') {
                $validLinks[$lbl] = $url;
            }
        }
        ?>
        <?php if (count($validLinks) > 0): ?>
          <div class="mt-5 flex flex-wrap items-center gap-2">
            <?php foreach ($validLinks as $lbl => $url): ?>
              <a href="<?php echo tr_e($url); ?>" target="_blank" rel="noopener noreferrer" class="tr-btn-secondary min-h-[36px] px-3 py-1.5 text-xs">
                <span><?php echo tr_e($lbl); ?></span>
                <?php echo tr_icon('arrow-up-right', 'h-3.5 w-3.5'); ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="mt-10">
    <h2 class="font-serif text-2xl font-bold text-ink"><?php echo tr_e($t['author_papers_title']); ?> (<?php echo count($papers); ?>)</h2>
    <?php if (count($papers) === 0): ?>
      <p class="mt-3 text-sm text-muted"><?php echo tr_e($t['author_no_papers']); ?></p>
    <?php else: ?>
      <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($papers as $paper): ?>
          <?php echo $app->renderPartial('paper-card', ['paper' => $paper, 'lang' => $lang, 't' => $t]); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
