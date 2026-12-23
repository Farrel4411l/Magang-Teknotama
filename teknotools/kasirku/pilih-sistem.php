<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — Store Branch & Cashier System Selector
 */

require_once __DIR__ . '/bootstrap.php';

kasirkuSendSecurityHeaders(false);
kasirkuInitSession();
$authUser = kasirkuRequireAuthPage();
$posMode = kasirkuCurrentMode();

$stores = [];
$activeStore = null;
try {
    $pdo = kasirkuGetDb();
    $isMysql = kasirkuIsMysql();
    $stores = apiEnsureUserHasStore($pdo, $isMysql, $authUser);
    $activeStore = apiResolveActiveStore($pdo, $isMysql, $authUser);
} catch (Throwable $e) {
    error_log('[KasirKu][pilih-sistem.php] ' . $e->getMessage());
}

$displayName = (string) ($authUser['displayName'] ?: ($authUser['username'] ?? 'Kasir'));
$avatarChar = kasirkuInitialChar($displayName, 'K');
$effectiveRole = (string) ($activeStore['role'] ?? ($authUser['role'] ?? 'cashier'));
if ($effectiveRole === 'owner') {
    $roleLabel = 'Pemilik Toko';
} elseif ($effectiveRole === 'admin') {
    $roleLabel = 'Admin Toko';
} else {
    $roleLabel = 'Kasir Aktif';
}

$bootPayload = [
    'csrfToken' => kasirkuCsrfToken(),
    'hasUsers' => true,
    'user' => $authUser,
    'stores' => $stores,
    'activeStoreId' => $activeStore ? $activeStore['id'] : null,
    'activeStore' => $activeStore,
    'posMode' => $posMode,
    'flash' => null,
];

kasirkuRenderHeadMeta('Pilih Sistem Kasir — KasirKu POS', 'auth.css');
?>
<body>
  <section id="systemSelectScreen" class="gate-screen" aria-label="Pilih Sistem Kasir">
    <header class="gate-topbar">
      <div class="gate-brand">
        <?= kasirkuRenderBrandIcon() ?>
        <div class="brand-text">
          <h1>KasirKu POS</h1>
          <span>Point of Sale</span>
        </div>
      </div>

      <div class="gate-topbar-actions">
        <div id="sysUserPill" class="user-session-badge">
          <span id="sysUserAvatar" class="user-session-avatar"><?= e($avatarChar) ?></span>
          <div class="user-session-meta">
            <strong id="sysUserName"><?= e($displayName) ?></strong>
            <small id="sysUserRole"><?= e($roleLabel) ?></small>
          </div>
        </div>

        <?= kasirkuRenderLangSwitch('sysLangSwitch') ?>
        <?= kasirkuRenderThemeButton('sysThemeBtn', 'sysThemeIconSun', 'sysThemeIconMoon') ?>

        <button id="sysLogoutBtn" class="btn-icon-ghost danger" type="button" title="Keluar / Logout" data-i18n-title="auth.logoutTitle" aria-label="Logout">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
        </button>
      </div>
    </header>

    <main class="gate-center gate-center-wide">
      <div class="system-select-wrap">
        <div class="system-select-header">
          <span id="sysGreetingBadge" class="badge-pill-soft">Halo, <?= e($displayName) ?></span>
          <h2 data-i18n="sys.title">Pilih Sistem Kasir</h2>
          <p class="section-sub" data-i18n="sys.sub">Pilih toko aktif dan jenis usaha yang ingin dibuka untuk masuk ke dashboard kasir.</p>
        </div>

        <div id="storeSwitchBar" class="store-switch-bar<?= count($stores) === 0 ? ' hidden' : '' ?>">
          <div class="store-switch-group">
            <label for="storeSelectDropdown" data-i18n="sys.storeLabel">Toko / Cabang Aktif</label>
            <select id="storeSelectDropdown" class="store-select" aria-label="Pilih Toko Aktif">
              <?php foreach ($stores as $st): ?>
                <option value="<?= e((string) $st['id']) ?>"<?= ($activeStore && $activeStore['id'] === $st['id']) ? ' selected' : '' ?>>
                  <?= e((string) $st['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button id="createStoreBtn" class="btn btn-outline<?= $effectiveRole === 'owner' ? '' : ' hidden' ?>" type="button" data-i18n="sys.createStoreBtn">+ Cabang Baru</button>
        </div>

        <div class="system-grid">
          <button id="selectModeCafe" class="system-card<?= $posMode === 'cafe' ? ' active' : '' ?>" type="button" data-pos-mode="cafe" aria-pressed="<?= $posMode === 'cafe' ? 'true' : 'false' ?>">
            <div class="sys-card-top">
              <div class="sys-card-icon tone-cafe" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
                  <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
                  <line x1="6" y1="1" x2="6" y2="4"></line>
                  <line x1="10" y1="1" x2="10" y2="4"></line>
                  <line x1="14" y1="1" x2="14" y2="4"></line>
                </svg>
              </div>
              <span class="sys-card-badge" data-i18n="sys.cafe.badge">Makanan &amp; Minuman</span>
            </div>

            <div class="sys-card-body">
              <h3 class="sys-card-title" data-i18n="sys.cafe.title">Kasir Makanan</h3>
              <p class="sys-card-desc" data-i18n="sys.cafe.desc">Untuk kafe, resto &amp; warung dengan katalog makanan, minuman, kategori, stok, dan nama pelanggan.</p>
              <div class="sys-feature-list">
                <span class="sys-feature-tag" data-i18n="sys.cafe.f1">Menu Makanan &amp; Minuman</span>
                <span class="sys-feature-tag" data-i18n="sys.cafe.f2">Nama Pelanggan</span>
                <span class="sys-feature-tag" data-i18n="sys.cafe.f3">Kontrol Stok</span>
              </div>
            </div>

            <div class="sys-card-footer">
              <span class="sys-card-cta" data-i18n="sys.openCafe">Buka Kasir Makanan</span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </div>
          </button>

          <button id="selectModeRetail" class="system-card<?= $posMode === 'retail' ? ' active' : '' ?>" type="button" data-pos-mode="retail" aria-pressed="<?= $posMode === 'retail' ? 'true' : 'false' ?>">
            <div class="sys-card-top">
              <div class="sys-card-icon tone-retail" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                  <line x1="3" y1="6" x2="21" y2="6"></line>
                  <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
              </div>
              <span class="sys-card-badge" data-i18n="sys.retail.badge">Minimarket &amp; Ritel</span>
            </div>

            <div class="sys-card-body">
              <h3 class="sys-card-title" data-i18n="sys.retail.title">Kasir Barang</h3>
              <p class="sys-card-desc" data-i18n="sys.retail.desc">Untuk minimarket &amp; toko barang harian dengan stok ritel cepat tanpa input nama pelanggan.</p>
              <div class="sys-feature-list">
                <span class="sys-feature-tag" data-i18n="sys.retail.f1">Barang Ritel &amp; SKU</span>
                <span class="sys-feature-tag" data-i18n="sys.retail.f2">Tanpa Nama Pelanggan</span>
                <span class="sys-feature-tag" data-i18n="sys.retail.f3">Stok Barang Ritel</span>
              </div>
            </div>

            <div class="sys-card-footer">
              <span class="sys-card-cta" data-i18n="sys.openRetail">Buka Kasir Barang</span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </div>
          </button>
        </div>
      </div>
    </main>
  </section>

  <!-- Modal Buat Cabang Toko Baru -->
  <div id="createStoreModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="createStoreTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="createStoreTitle" data-i18n="sys.createStoreTitle">Buat Cabang Toko Baru</h3>
        <button id="createStoreCloseBtn" class="modal-close" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="createStoreForm">
        <div class="modal-body">
          <div id="createStoreError" class="auth-error hidden" role="alert"></div>
          <div class="form-group">
            <label for="newStoreNameInput" data-i18n="sys.newStoreName">Nama Toko / Cabang</label>
            <input id="newStoreNameInput" type="text" required minlength="2" maxlength="60" placeholder="Contoh: Cabang Sudirman" data-i18n-placeholder="sys.newStorePlaceholder" />
          </div>
        </div>
        <div class="modal-footer">
          <button id="createStoreCancelBtn" class="btn btn-outline" type="button" data-i18n="common.cancel">Batal</button>
          <button id="createStoreSubmitBtn" class="btn btn-primary" type="submit" data-i18n="sys.createStoreSubmit">Buat Toko</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Konfirmasi Logout -->
  <div id="sysConfirmModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="sysConfirmTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="sysConfirmTitle" data-i18n="auth.logoutConfirmTitle">Keluar dari Akun</h3>
        <button id="sysConfirmCloseBtn" class="modal-close" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body">
        <p id="sysConfirmMessage" class="confirm-text" data-i18n="auth.logoutConfirmMsg">Yakin ingin keluar ke halaman login?</p>
      </div>
      <div class="modal-footer">
        <button id="sysConfirmCancelBtn" class="btn btn-outline" type="button" data-i18n="common.cancel">Batal</button>
        <button id="sysConfirmOkBtn" class="btn btn-danger" type="button" data-i18n="auth.logoutBtnOk">Ya, Keluar</button>
      </div>
    </div>
  </div>

  <?php kasirkuRenderBootScript($bootPayload); ?>
  <script src="shared.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="pilih-sistem.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
</body>
</html>
