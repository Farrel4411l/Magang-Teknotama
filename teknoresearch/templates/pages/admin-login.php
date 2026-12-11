<?php
/**
 * TeknoResearch — Studio Sign In & Safe First-Run Setup View
 */

declare(strict_types=1);

/** @var string $setupStatus */
/** @var string $csrfToken */
/** @var ?array{type: string, message: string} $flash */
?>
<div class="tr-container flex min-h-screen flex-col items-center justify-center py-12">
  <div class="w-full max-w-md">
    <div class="mb-6 text-center">
      <a href="<?php echo tr_e(tr_lang_url('id', '')); ?>" class="inline-flex items-center gap-2.5 text-ink">
        <img src="<?php echo tr_e(tr_asset('assets/img/brand-mark.svg')); ?>" alt="" width="36" height="36" class="h-9 w-9 rounded-lg">
        <span class="font-serif text-2xl font-bold">TeknoResearch Studio</span>
      </a>
      <p class="mt-2 text-xs text-muted">Portal Internal Publikasi Riset &amp; Entitas PT Teknotama Prakarsa Mulia</p>
    </div>

    <?php if ($flash !== null): ?>
      <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <?php echo tr_e($flash['message']); ?>
      </div>
    <?php endif; ?>

    <?php if ($setupStatus === 'blocked_missing_secret'): ?>
      <div class="tr-card p-6 sm:p-8">
        <h1 class="font-serif text-2xl font-bold text-ink">Aktivasi Produksi Diperlukan</h1>
        <p class="mt-3 text-sm leading-6 text-slateink">
          Demi keamanan, aktivasi akun Admin pertama di server produksi membutuhkan berkas kunci lokal.
        </p>
        <ol class="mt-4 list-decimal space-y-2 pl-5 text-xs leading-5 text-slateink">
          <li>Salin <code class="rounded bg-sand px-1 py-0.5 font-mono">config/admin_secrets.example.php</code> menjadi <code class="rounded bg-sand px-1 py-0.5 font-mono">config/admin_secrets.php</code> di server.</li>
          <li>Isi <code class="rounded bg-sand px-1 py-0.5 font-mono">setup_secret_key</code> minimal 32 karakter acak.</li>
          <li>Muat ulang halaman ini untuk mengaktifkan akun Managing Editor pertama.</li>
        </ol>
      </div>
    <?php elseif ($setupStatus === 'needs_setup_with_key' || $setupStatus === 'needs_setup_local'): ?>
      <div class="tr-card p-6 sm:p-8">
        <span class="tr-badge-navy">First-Run Setup</span>
        <h1 class="mt-3 font-serif text-2xl font-bold text-ink">Aktivasi Akun Admin Pertama</h1>
        <p class="mt-2 text-xs leading-5 text-muted">
          Buat akun Managing Editor untuk mengunggah PDF riset, mengelola peneliti, dan menambahkan anak perusahaan.
        </p>

        <form action="<?php echo tr_e(tr_url('admin/setup')); ?>" method="post" class="mt-5 space-y-4">
          <input type="hidden" name="_csrf" value="<?php echo tr_e($csrfToken); ?>">
          <?php if ($setupStatus === 'needs_setup_with_key'): ?>
            <div>
              <label for="setup-key" class="mb-1 block text-xs font-semibold text-ink">Setup Secret Key</label>
              <input id="setup-key" name="setup_key" type="password" required class="tr-input" autocomplete="off">
            </div>
          <?php else: ?>
            <input type="hidden" name="setup_key" value="">
            <div class="rounded-lg border border-navy-200 bg-navy-50 px-3 py-2 text-xs text-navy-900">
              Mode pengembangan lokal terdeteksi: aktivasi langsung diizinkan.
            </div>
          <?php endif; ?>

          <div>
            <label for="setup-username" class="mb-1 block text-xs font-semibold text-ink">Username</label>
            <input id="setup-username" name="username" type="text" required minlength="3" maxlength="32" placeholder="mis. editor.teknotama" class="tr-input">
          </div>
          <div>
            <label for="setup-fullname" class="mb-1 block text-xs font-semibold text-ink">Nama Lengkap</label>
            <input id="setup-fullname" name="full_name" type="text" required maxlength="80" placeholder="Nama Managing Editor" class="tr-input">
          </div>
          <div>
            <label for="setup-password" class="mb-1 block text-xs font-semibold text-ink">Password (min. 8 karakter)</label>
            <input id="setup-password" name="password" type="password" required minlength="8" class="tr-input">
          </div>
          <button type="submit" class="tr-btn-primary w-full">Aktifkan Akun &amp; Masuk Studio</button>
        </form>
      </div>
    <?php else: ?>
      <div class="tr-card p-6 sm:p-8">
        <h1 class="font-serif text-2xl font-bold text-ink">Masuk Research Studio</h1>
        <p class="mt-1.5 text-xs text-muted">Sesi aktif 8 jam di penyimpanan server terisolasi.</p>

        <form action="<?php echo tr_e(tr_url('admin/login')); ?>" method="post" class="mt-5 space-y-4">
          <input type="hidden" name="_csrf" value="<?php echo tr_e($csrfToken); ?>">
          <div>
            <label for="login-user" class="mb-1 block text-xs font-semibold text-ink">Username</label>
            <input id="login-user" name="username" type="text" required autocomplete="username" class="tr-input">
          </div>
          <div>
            <label for="login-pass" class="mb-1 block text-xs font-semibold text-ink">Password</label>
            <input id="login-pass" name="password" type="password" required autocomplete="current-password" class="tr-input">
          </div>
          <button type="submit" class="tr-btn-primary w-full">Masuk ke Studio</button>
        </form>
      </div>
    <?php endif; ?>

    <div class="mt-6 text-center">
      <a href="<?php echo tr_e(tr_lang_url('id', '')); ?>" class="text-xs font-medium text-muted hover:text-navy-700 hover:underline">
        &larr; Kembali ke Portal Publik TeknoResearch
      </a>
    </div>
  </div>
</div>
