<?php
declare(strict_types=1);

/**
 * KasirKu POS v2.0 — POS Workspace & Initial Store Profile Setup Gate
 */

require_once __DIR__ . '/bootstrap.php';

kasirkuSendSecurityHeaders(false);
kasirkuInitSession();
$authUser = kasirkuRequireAuthPage();
$posMode = kasirkuRequireModeOrRedirect();

$stores = [];
$activeStore = null;
try {
    $pdo = kasirkuGetDb();
    $isMysql = kasirkuIsMysql();
    $stores = apiEnsureUserHasStore($pdo, $isMysql, $authUser);
    $activeStore = apiResolveActiveStore($pdo, $isMysql, $authUser);
} catch (Throwable $e) {
    error_log('[KasirKu][kasir.php] ' . $e->getMessage());
}

$bootPayload = [
    'csrfToken' => kasirkuCsrfToken(),
    'hasUsers' => true,
    'user' => $authUser,
    'stores' => $stores,
    'activeStoreId' => $activeStore ? $activeStore['id'] : null,
    'activeStore' => $activeStore,
    'storeRole' => $activeStore ? (string) $activeStore['role'] : 'cashier',
    'posMode' => $posMode,
    'flash' => null,
];

kasirkuRenderHeadMeta('KasirKu POS — Sistem Kasir PHP', 'style.css');
?>
<body>

  <!-- ================= SCREEN: SETUP PROFIL TOKO AWAL ================= -->
  <section id="profileSetupScreen" class="profile-setup-screen hidden" aria-label="Pengisian Profil Toko Awal">
    <header class="setup-gate-topbar">
      <div class="setup-gate-brand">
        <?= kasirkuRenderBrandIcon() ?>
        <div>
          <div class="topbar-title-row">
            <strong>KasirKu POS</strong>
            <span id="setupModeBadge" class="mode-badge-pill" data-pos-mode="cafe">Makanan</span>
          </div>
          <span class="setup-gate-sub" data-i18n="profileSetup.title">Profil Toko &amp; Format Struk</span>
        </div>
      </div>

      <div class="topbar-actions">
        <?= kasirkuRenderLangSwitch('setupLangSwitch') ?>
        <?= kasirkuRenderThemeButton('setupThemeToggleBtn', 'setupThemeIconSun', 'setupThemeIconMoon') ?>
        <button id="setupLogoutBtn" class="btn-icon-ghost danger" type="button" title="Keluar / Logout" aria-label="Logout" data-i18n-title="auth.logoutTitle">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
        </button>
      </div>
    </header>

    <div class="setup-gate-main">
      <div class="card setup-profile-card">
        <div class="card-header">
          <div>
            <h3 id="profileSetupTitle" data-i18n="set.profileTitle">Profil Toko &amp; Format Struk</h3>
            <p class="section-sub" data-i18n="profileSetup.sub">Isi identitas toko, nama kasir, dan format struk terlebih dahulu sebelum masuk ke kasir.</p>
          </div>
        </div>
        <div id="cashierSetupNotice" class="info-banner setup-notice hidden" data-i18n="profileSetup.cashierNotice">Profil toko untuk unit usaha ini belum dilengkapi oleh Pemilik / Admin Toko. Silakan hubungi pemilik toko untuk melengkapinya.</div>
        <form id="profileSetupForm" class="form-stack">
          <div class="form-group">
            <label for="setupStoreName" data-i18n="set.storeName">Nama Toko</label>
            <input id="setupStoreName" type="text" required maxlength="60" placeholder="Masukkan nama toko" data-i18n-placeholder="set.storeNamePlaceholder" />
          </div>
          <div class="form-group">
            <label for="setupStoreAddress" data-i18n="set.storeAddress">Alamat Toko</label>
            <input id="setupStoreAddress" type="text" maxlength="120" placeholder="Masukkan alamat toko" data-i18n-placeholder="set.storeAddressPlaceholder" />
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="setupStorePhone" data-i18n="set.storePhone">No. Telepon / WA</label>
              <input id="setupStorePhone" type="text" maxlength="30" placeholder="Masukkan no. telepon / WA" data-i18n-placeholder="set.storePhonePlaceholder" />
            </div>
            <div class="form-group">
              <label for="setupCashierName" data-i18n="set.cashierName">Nama Kasir Default Struk</label>
              <input id="setupCashierName" type="text" required maxlength="40" placeholder="Masukkan nama kasir" data-i18n-placeholder="set.cashierNamePlaceholder" />
            </div>
          </div>
          <div class="form-group">
            <label for="setupReceiptFooter" data-i18n="set.receiptFooter">Pesan Footer Struk</label>
            <textarea id="setupReceiptFooter" rows="2" maxlength="160" placeholder="Masukkan pesan footer struk (opsional)" data-i18n-placeholder="set.receiptFooterPlaceholder"></textarea>
          </div>
          <div id="setupShowCustomerBox" class="settings-toggle-box">
            <label class="checkbox-label" for="setupShowCustomerOnReceipt">
              <input id="setupShowCustomerOnReceipt" type="checkbox" checked />
              <span data-i18n="set.showCustomerOnReceipt">Tampilkan nama pembeli di struk</span>
            </label>
          </div>
          <div class="setup-form-actions">
            <button id="setupSwitchSystemBtn" class="btn btn-outline" type="button" title="Kembali ke pemilihan sistem kasir" data-i18n-title="topbar.switchSystemTitle">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
              </svg>
              <span data-i18n="topbar.switchSystem">Kembali</span>
            </button>
            <button id="saveProfileSetupBtn" class="btn btn-primary" type="submit" data-i18n="profileSetup.saveBtn">Simpan &amp; Masuk Kasir</button>
          </div>
        </form>
      </div>
    </div>
  </section>

  <div id="appShell" class="app-shell hidden">
    <!-- Mobile Sidebar Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay" aria-hidden="true"></div>

    <!-- Sidebar Navigation -->
    <aside id="sidebar" class="sidebar" aria-label="Navigasi Utama">
      <div class="sidebar-brand">
        <?= kasirkuRenderBrandIcon() ?>
        <div class="brand-text">
          <h1 id="sidebarStoreName">KasirKu POS</h1>
          <span id="sidebarModeLabel">Point of Sale</span>
        </div>
      </div>

      <nav class="sidebar-nav">
        <button class="nav-btn active" data-view="pos" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="9" cy="21" r="1"></circle>
            <circle cx="20" cy="21" r="1"></circle>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
          </svg>
          <span data-i18n="nav.pos">Kasir</span>
        </button>

        <button id="navProductsBtn" class="nav-btn" data-view="products" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
            <line x1="12" y1="22.08" x2="12" y2="12"></line>
          </svg>
          <span data-i18n="nav.products">Produk &amp; Stok</span>
          <span id="lowStockBadge" class="nav-badge hidden" title="Produk stok menipis" data-i18n-title="nav.lowStockTitle">0</span>
        </button>

        <button class="nav-btn" data-view="history" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
          </svg>
          <span data-i18n="nav.history">Riwayat</span>
        </button>

        <button id="navReportsBtn" class="nav-btn manager-only" data-view="reports" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="20" x2="18" y2="10"></line>
            <line x1="12" y1="20" x2="12" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="14"></line>
          </svg>
          <span data-i18n="nav.reports">Laporan</span>
        </button>

        <button id="navSettingsBtn" class="nav-btn manager-only" data-view="settings" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
          </svg>
          <span data-i18n="nav.settings">Pengaturan</span>
        </button>
      </nav>

      <div class="sidebar-footer">
        <div class="cashier-pill">
          <div class="cashier-avatar" id="cashierAvatar">K</div>
          <div class="cashier-meta">
            <small id="activeRoleLabel" data-i18n="sidebar.activeCashier">Kasir Aktif</small>
            <strong id="activeCashierLabel">-</strong>
          </div>
        </div>
        <div class="sidebar-footer-actions">
          <?= kasirkuRenderThemeButton('themeToggleBtn', 'themeIconSun', 'themeIconMoon') ?>
          <button id="logoutBtn" class="btn-icon-ghost danger" type="button" title="Keluar / Logout" data-i18n-title="auth.logoutTitle" aria-label="Logout">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Workspace -->
    <div class="main-wrapper">
      <header class="topbar">
        <div class="topbar-left">
          <button id="mobileMenuBtn" class="btn-icon-ghost mobile-only" type="button" aria-label="Buka Menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div>
            <div class="topbar-title-row">
              <h2 id="pageTitle">Kasir Penjualan</h2>
              <span id="activeModeBadge" class="mode-badge-pill" data-pos-mode="cafe">Makanan</span>
            </div>
            <p id="liveClock" class="live-clock">Memuat waktu...</p>
          </div>
        </div>

        <div class="topbar-actions">
          <?= kasirkuRenderLangSwitch('langSwitch') ?>

          <button id="switchSystemBtn" class="btn btn-outline btn-sm" type="button" title="Kembali ke pemilihan sistem kasir" data-i18n-title="topbar.switchSystemTitle">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span class="hide-xs" data-i18n="topbar.switchSystem">Kembali</span>
          </button>

          <button id="heldOrdersBtn" class="btn btn-outline btn-sm" type="button" title="Lihat transaksi yang ditahan" data-i18n-title="topbar.heldTitle">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="6" y="4" width="4" height="16"></rect>
              <rect x="14" y="4" width="4" height="16"></rect>
            </svg>
            <span class="hide-xs" data-i18n="topbar.held">Ditahan</span>
            <span id="heldCountBadge" class="pill-count">0</span>
          </button>

          <button id="mobileCartBtn" class="btn btn-primary btn-sm tablet-only" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="9" cy="21" r="1"></circle>
              <circle cx="20" cy="21" r="1"></circle>
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <span data-i18n="topbar.cart">Keranjang</span>
            <span id="mobileCartBadge" class="pill-count inverted">0</span>
          </button>
        </div>
      </header>

      <main class="main-content">
        <!-- ================= VIEW 1: POS / KASIR ================= -->
        <section id="view-pos" class="view active">
          <div class="pos-layout">
            <!-- Left: Product Catalog -->
            <div class="pos-catalog">
              <div class="catalog-toolbar">
                <div class="search-box">
                  <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                  <input
                    id="posSearchInput"
                    type="text"
                    placeholder="Cari produk"
                    data-i18n-placeholder="pos.searchPlaceholder"
                    autocomplete="off"
                  />
                  <button id="posSearchClear" class="search-clear hidden" type="button" aria-label="Hapus pencarian">&times;</button>
                </div>
              </div>

              <div id="categoryTabs" class="category-tabs" role="tablist" aria-label="Filter Kategori"></div>

              <div id="productGrid" class="product-grid"></div>

              <div id="catalogEmpty" class="empty-state hidden">
                <div class="empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                </div>
                <h3 data-i18n="pos.notFoundTitle">Produk tidak ditemukan</h3>
                <p data-i18n="pos.notFoundSub">Coba kata kunci lain atau tambahkan produk baru di menu Produk &amp; Stok.</p>
              </div>
            </div>

            <!-- Right: Shopping Cart -->
            <aside id="cartPanel" class="pos-cart" aria-label="Keranjang Belanja">
              <div class="cart-header">
                <div class="cart-title-group">
                  <h3 data-i18n="cart.title">Keranjang</h3>
                  <span id="cartItemCount" class="badge-soft">0 item</span>
                </div>
                <div class="cart-header-actions">
                  <button id="clearCartBtn" class="btn-text-danger" type="button" title="Kosongkan keranjang" data-i18n="cart.clear" data-i18n-title="cart.clearTitle">Kosongkan</button>
                  <button id="closeCartBtn" class="btn-icon-ghost tablet-only" type="button" aria-label="Tutup keranjang" title="Tutup keranjang">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <line x1="5" y1="12" x2="19" y2="12"></line>
                      <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                  </button>
                </div>
              </div>

              <div id="cartCustomerBox" class="cart-customer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <input
                  id="customerNameInput"
                  type="text"
                  placeholder="Nama pelanggan (default: Pelanggan Umum)"
                  data-i18n-placeholder="cart.customerPlaceholder"
                  maxlength="60"
                />
              </div>

              <div id="cartItemsList" class="cart-items"></div>

              <div class="cart-footer">
                <div class="cart-adjustments">
                  <div class="adj-row">
                    <label for="discountValueInput" data-i18n="cart.discount">Diskon</label>
                    <div class="discount-input-group">
                      <select id="discountTypeSelect" aria-label="Tipe diskon">
                        <option value="amount">Rp</option>
                        <option value="percent">%</option>
                      </select>
                      <input
                        id="discountValueInput"
                        type="number"
                        min="0"
                        step="any"
                        placeholder="0"
                        aria-label="Nilai diskon"
                      />
                    </div>
                  </div>
                  <div class="adj-row">
                    <label data-i18n="cart.extraFees">Biaya Tambahan</label>
                    <button id="addExtraFeeBtn" class="btn-text btn-add-fee" type="button" data-i18n="cart.addFee">+ Tambah Biaya</button>
                  </div>
                  <div id="cartExtraFeesList" class="cart-fees-list hidden"></div>
                  <div class="adj-row">
                    <label class="checkbox-label" for="taxToggle">
                      <input id="taxToggle" type="checkbox" />
                      <span id="taxRateLabel">Pajak PPN (11%)</span>
                    </label>
                    <span id="summaryTaxInline" class="mono muted">Rp 0</span>
                  </div>
                </div>

                <div class="cart-summary">
                  <div class="summary-row">
                    <span data-i18n="cart.subtotal">Subtotal</span>
                    <span id="summarySubtotal" class="mono">Rp 0</span>
                  </div>
                  <div id="summaryDiscountRow" class="summary-row discount hidden">
                    <span data-i18n="cart.discount">Diskon</span>
                    <span id="summaryDiscount" class="mono">-Rp 0</span>
                  </div>
                  <div id="summaryExtraFeesContainer"></div>
                  <div id="summaryTaxRow" class="summary-row hidden">
                    <span id="summaryTaxName">PPN (11%)</span>
                    <span id="summaryTax" class="mono">Rp 0</span>
                  </div>
                  <div class="summary-row total">
                    <span data-i18n="cart.totalPay">Total Bayar</span>
                    <span id="summaryTotal" class="mono">Rp 0</span>
                  </div>
                </div>

                <div class="cart-actions">
                  <button id="holdOrderBtn" class="btn btn-outline" type="button" title="Tahan transaksi sementara" data-i18n="cart.hold" data-i18n-title="cart.holdTitle">
                    Tahan
                  </button>
                  <button id="checkoutBtn" class="btn btn-primary btn-checkout" type="button" disabled>
                    <span data-i18n="cart.checkout">Bayar Sekarang</span>
                  </button>
                </div>
              </div>
            </aside>
          </div>
        </section>

        <!-- ================= VIEW 2: PRODUK & STOK ================= -->
        <section id="view-products" class="view">
          <div class="section-toolbar">
            <div class="toolbar-filters">
              <div class="search-box compact">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input id="prodSearchInput" type="text" placeholder="Cari SKU atau nama produk..." data-i18n-placeholder="prod.searchPlaceholder" />
              </div>

              <select id="prodCategoryFilter" class="select-control" aria-label="Filter kategori produk">
                <option value="all" data-i18n="prod.allCategories">Semua Kategori</option>
              </select>
            </div>

            <div class="toolbar-actions-group">
              <button id="viewStockMovementsBtn" class="btn btn-outline manager-only" type="button">
                <span data-i18n="prod.movementsBtn">Riwayat Stok</span>
              </button>
              <button id="manageCategoriesBtn" class="btn btn-outline manager-only" type="button">
                <span data-i18n="prod.manageCat">Kelola Kategori</span>
              </button>
              <button id="addProductBtn" class="btn btn-primary manager-only" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="12" y1="5" x2="12" y2="19"></line>
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span data-i18n="prod.addBtn">Tambah Produk</span>
              </button>
            </div>
          </div>

          <div class="card table-card">
            <div class="table-responsive">
              <table class="data-table has-mobile-sort">
                <thead>
                  <tr>
                    <th data-i18n="prod.col.sku">SKU</th>
                    <th data-i18n="prod.col.product">Produk</th>
                    <th data-i18n="prod.col.category">Kategori</th>
                    <th class="text-right manager-only" data-i18n="prod.col.cost">Harga Modal</th>
                    <th class="text-right" data-i18n="prod.col.price">Harga Jual</th>
                    <th id="prodStockSortHeaderCell" class="text-center th-sort-col" data-mobile-sort-label="Urutkan Stok">
                      <button
                        id="prodStockSortBtn"
                        type="button"
                        class="th-sort-btn"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        title="Klik untuk mengurutkan stok"
                      >
                        <span id="prodStockSortLabel">Stok</span>
                        <span id="prodStockSortIcon" class="th-sort-icon" aria-hidden="true">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                          </svg>
                        </span>
                      </button>
                    </th>
                    <th class="text-right manager-only" data-i18n="prod.col.actions">Aksi</th>
                  </tr>
                </thead>
                <tbody id="productsTableBody"></tbody>
              </table>
            </div>
            <div id="productsPagination" class="table-pagination hidden"></div>
          </div>

          <div id="prodStockSortMenu" class="table-sort-menu hidden" role="menu" aria-label="Urutkan stok">
            <button type="button" class="sort-menu-item active" data-stock-sort="none" role="menuitemradio" aria-checked="true">
              <span data-i18n="prod.sort.default">Urutan Normal</span>
              <svg class="sort-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </button>
            <button type="button" class="sort-menu-item" data-stock-sort="asc" role="menuitemradio" aria-checked="false">
              <span data-i18n="prod.sort.asc">Dari Terdikit</span>
              <svg class="sort-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </button>
            <button type="button" class="sort-menu-item" data-stock-sort="desc" role="menuitemradio" aria-checked="false">
              <span data-i18n="prod.sort.desc">Dari Terbanyak</span>
              <svg class="sort-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </button>
          </div>
        </section>

        <!-- ================= VIEW 3: RIWAYAT TRANSAKSI ================= -->
        <section id="view-history" class="view">
          <div class="section-toolbar">
            <div class="toolbar-filters">
              <div class="search-box compact">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input id="histSearchInput" type="text" placeholder="Cari no. invoice atau pelanggan..." data-i18n-placeholder="hist.searchPlaceholder" />
              </div>

              <select id="histPeriodFilter" class="select-control" aria-label="Filter periode transaksi">
                <option value="today" data-i18n="period.today">Hari Ini</option>
                <option value="7days" data-i18n="period.7days">7 Hari Terakhir</option>
                <option value="month" data-i18n="period.month">Bulan Ini</option>
                <option value="all" selected data-i18n="period.all">Semua Waktu</option>
              </select>

              <select id="histPaymentFilter" class="select-control" aria-label="Filter metode pembayaran">
                <option value="all" data-i18n="method.all">Semua Metode</option>
                <option value="Tunai" data-i18n="method.cash">Tunai</option>
                <option value="QRIS">QRIS</option>
                <option value="Transfer">Transfer</option>
                <option value="Kartu" data-i18n="method.card">Kartu</option>
              </select>
            </div>

            <button id="exportCsvBtn" class="btn btn-outline" type="button">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
              </svg>
              <span data-i18n="hist.exportCsv">Export CSV</span>
            </button>
          </div>

          <div id="histSummaryBar" class="mini-stats-grid"></div>

          <div class="card table-card">
            <div class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th data-i18n="hist.col.invoice">No. Invoice</th>
                    <th data-i18n="hist.col.time">Waktu</th>
                    <th id="histCustomerTh" data-i18n="hist.col.customer">Pelanggan</th>
                    <th class="text-center" data-i18n="hist.col.items">Item</th>
                    <th data-i18n="hist.col.payment">Pembayaran</th>
                    <th class="text-right" data-i18n="hist.col.total">Total</th>
                    <th class="text-center" data-i18n="hist.col.status">Status</th>
                    <th class="text-right" data-i18n="prod.col.actions">Aksi</th>
                  </tr>
                </thead>
                <tbody id="historyTableBody"></tbody>
              </table>
            </div>
            <div id="historyPagination" class="table-pagination hidden"></div>
          </div>
        </section>

        <!-- ================= VIEW 4: LAPORAN ================= -->
        <section id="view-reports" class="view">
          <div class="section-toolbar">
            <div>
              <h3 class="section-heading" data-i18n="rep.title">Ringkasan Performa Penjualan</h3>
              <p class="section-sub" data-i18n="rep.sub">Omzet bersih, HPP, laba kotor, pajak, biaya tambahan, dan rekonsiliasi laci kasir.</p>
            </div>
            <select id="reportPeriodSelect" class="select-control" aria-label="Periode laporan">
              <option value="today" data-i18n="period.today">Hari Ini</option>
              <option value="7days" selected data-i18n="period.7days">7 Hari Terakhir</option>
              <option value="30days" data-i18n="period.30days">30 Hari Terakhir</option>
              <option value="all" data-i18n="period.all">Semua Waktu</option>
            </select>
          </div>

          <div class="kpi-grid">
            <div class="kpi-card">
              <span class="kpi-label" data-i18n="rep.kpi.revenue">Omzet Bersih Produk</span>
              <strong id="kpiRevenue" class="kpi-value mono">Rp 0</strong>
              <span id="kpiRevenueSub" class="kpi-sub">0 transaksi selesai</span>
            </div>
            <div class="kpi-card accent-emerald">
              <span class="kpi-label" data-i18n="rep.kpi.profit">Estimasi Laba Kotor</span>
              <strong id="kpiProfit" class="kpi-value mono">Rp 0</strong>
              <span id="kpiMargin" class="kpi-sub">Margin 0%</span>
            </div>
            <div class="kpi-card accent-blue">
              <span class="kpi-label" data-i18n="rep.kpi.grossCollected">Total Tagihan Masuk</span>
              <strong id="kpiGrossCollected" class="kpi-value mono">Rp 0</strong>
              <span id="kpiAvgBasket" class="kpi-sub">Rata-rata: Rp 0</span>
            </div>
            <div class="kpi-card accent-amber">
              <span class="kpi-label" data-i18n="rep.kpi.itemsSold">Total Item Terjual</span>
              <strong id="kpiItemsSold" class="kpi-value mono">0</strong>
              <span id="kpiVoidCount" class="kpi-sub">0 transaksi dibatalkan</span>
            </div>
          </div>

          <div id="repAccountingStrip" class="mini-stats-grid">
            <div class="mini-stat"><span data-i18n="rep.acc.grossSales">Penjualan Kotor</span><strong id="repAccGrossSales" class="mono">Rp 0</strong></div>
            <div class="mini-stat"><span data-i18n="rep.acc.discount">Total Diskon</span><strong id="repAccDiscount" class="mono">Rp 0</strong></div>
            <div class="mini-stat"><span data-i18n="rep.acc.cogs">Total HPP / Modal</span><strong id="repAccCogs" class="mono">Rp 0</strong></div>
            <div class="mini-stat"><span data-i18n="rep.acc.extraFees">Biaya Tambahan</span><strong id="repAccExtraFees" class="mono">Rp 0</strong></div>
            <div class="mini-stat"><span data-i18n="rep.acc.tax">Pajak PPN Terkumpul</span><strong id="repAccTax" class="mono">Rp 0</strong></div>
          </div>

          <div class="card cash-drawer-card">
            <div class="card-header">
              <div>
                <h4 data-i18n="rep.cash.title">Kas &amp; Modal Awal Harian</h4>
                <p class="section-sub" data-i18n="rep.cash.sub">Pantau modal awal kembalian, refund lintas hari, dan uang sisa di laci kasir.</p>
              </div>
              <button id="reportSetCapitalBtn" class="btn btn-primary btn-sm" type="button" data-i18n="rep.cash.setToday">Atur Modal Hari Ini</button>
            </div>
            <div class="cash-summary-grid">
              <div class="cash-stat">
                <span data-i18n="rep.cash.todayCapital">Modal Awal Hari Ini</span>
                <strong id="repTodayCapital" class="mono">Rp 0</strong>
                <small id="repTodayCapitalNote" class="muted">Belum diatur</small>
              </div>
              <div class="cash-stat">
                <span data-i18n="rep.cash.todayCashSales">Penjualan Tunai (Hari Ini)</span>
                <strong id="repTodayCashSales" class="mono">Rp 0</strong>
                <small id="repTodayAdjSub" class="muted">Masuk laci kasir</small>
              </div>
              <div class="cash-stat highlight">
                <span data-i18n="rep.cash.remainingToday">Uang Sisa (Hari Ini)</span>
                <strong id="repTodayDrawerTotal" class="mono">Rp 0</strong>
                <small class="muted" data-i18n="rep.cash.remainingSub">Modal Awal + Tunai + Penyesuaian</small>
              </div>
              <div class="cash-stat">
                <span id="repPeriodCapitalLabel">Total Modal (Periode)</span>
                <strong id="repPeriodCapitalTotal" class="mono">Rp 0</strong>
                <small id="repPeriodCashVsNonCash" class="muted">Tunai: Rp 0 &bull; Non-Tunai: Rp 0</small>
              </div>
            </div>
          </div>

          <div class="reports-grid">
            <div class="card report-card wide">
              <div class="card-header">
                <h4 data-i18n="rep.dailyRecap">Rekap Kas &amp; Modal Per Hari</h4>
              </div>
              <div class="table-responsive">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th data-i18n="cap.col.date">Tanggal</th>
                      <th class="text-right" data-i18n="cap.col.capital">Modal Awal</th>
                      <th class="text-right" data-i18n="cap.col.cashSales">Penjualan Tunai</th>
                      <th class="text-right" data-i18n="cap.col.adj">Refund / Adj</th>
                      <th class="text-right" data-i18n="cap.col.nonCash">Non-Tunai</th>
                      <th class="text-right" data-i18n="cap.col.remaining">Uang Sisa</th>
                      <th data-i18n="cap.col.note">Catatan</th>
                      <th class="text-right" data-i18n="prod.col.actions">Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="dailyCapitalTableBody"></tbody>
                </table>
              </div>
            </div>

            <div class="card report-card wide">
              <div class="card-header">
                <h4 id="salesChartTitle">Grafik Omzet Bersih 7 Hari Terakhir</h4>
              </div>
              <div id="salesChartContainer" class="bar-chart"></div>
            </div>

            <div class="card report-card wide">
              <div class="card-header">
                <div>
                  <h4 data-i18n="rep.topProducts">Produk Terlaris</h4>
                  <p class="section-sub" data-i18n="rep.topProductsSub">Sudah memperhitungkan diskon proporsional sehingga total cocok dengan Omzet Bersih.</p>
                </div>
              </div>
              <div class="table-responsive">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th data-i18n="prod.col.product">Produk</th>
                      <th class="text-center" data-i18n="rep.col.sold">Terjual</th>
                      <th class="text-right" data-i18n="rep.col.sellPrice">Harga Jual</th>
                      <th class="text-right" data-i18n="rep.col.totalCost">Total HPP</th>
                      <th class="text-right" data-i18n="rep.col.netRevenue">Omzet Bersih</th>
                      <th class="text-right" data-i18n="rep.col.profit">Laba Kotor</th>
                    </tr>
                  </thead>
                  <tbody id="topProductsTableBody"></tbody>
                </table>
              </div>
            </div>

            <div class="card report-card wide">
              <div class="card-header">
                <div>
                  <h4 data-i18n="rep.soldToday">Laporan Produk Terjual Hari Ini</h4>
                  <p class="section-sub" data-i18n="rep.soldTodaySub">Daftar produk terjual hari ini beserta HPP, omzet bersih, dan laba kotornya.</p>
                </div>
                <span id="soldTodaySummary" class="badge-soft">0 item terjual</span>
              </div>
              <div class="table-responsive">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th data-i18n="prod.col.product">Produk</th>
                      <th class="text-center" data-i18n="rep.col.qtySold">Qty Terjual</th>
                      <th class="text-right" data-i18n="rep.col.sellPrice">Harga Jual</th>
                      <th class="text-right" data-i18n="rep.col.totalCost">Total HPP</th>
                      <th class="text-right" data-i18n="rep.col.netRevenue">Omzet Bersih</th>
                      <th class="text-right" data-i18n="rep.col.profit">Laba Kotor</th>
                    </tr>
                  </thead>
                  <tbody id="soldTodayTableBody"></tbody>
                </table>
              </div>
            </div>

            <div class="card report-card wide">
              <div class="card-header">
                <h4 data-i18n="rep.payMethods">Metode Pembayaran</h4>
              </div>
              <div id="paymentBreakdownList" class="breakdown-list"></div>
            </div>
          </div>
        </section>

        <!-- ================= VIEW 5: PENGATURAN ================= -->
        <section id="view-settings" class="view">
          <div class="settings-grid">
            <div class="settings-col">
              <!-- Section 1: Profil Toko & Struk (Independent Form — AUD-15) -->
              <form id="settingsProfileForm" class="card">
                <div class="card-header">
                  <div>
                    <h4 data-i18n="set.profileTitle">Profil Toko &amp; Format Struk</h4>
                    <p class="section-sub" data-i18n="set.profileSub">Identitas toko, nama kasir default, dan tampilan struk.</p>
                  </div>
                </div>
                <div class="form-stack">
                  <div class="form-group">
                    <label for="setStoreName" data-i18n="set.storeName">Nama Toko</label>
                    <input id="setStoreName" type="text" required maxlength="60" placeholder="Masukkan nama toko" data-i18n-placeholder="set.storeNamePlaceholder" />
                  </div>

                  <div class="form-group">
                    <label for="setStoreAddress" data-i18n="set.storeAddress">Alamat Toko</label>
                    <input id="setStoreAddress" type="text" maxlength="120" placeholder="Masukkan alamat toko" data-i18n-placeholder="set.storeAddressPlaceholder" />
                  </div>

                  <div class="form-row">
                    <div class="form-group">
                      <label for="setStorePhone" data-i18n="set.storePhone">No. Telepon / WA</label>
                      <input id="setStorePhone" type="text" maxlength="30" placeholder="Masukkan no. telepon / WA" data-i18n-placeholder="set.storePhonePlaceholder" />
                    </div>
                    <div class="form-group">
                      <label for="setCashierName" data-i18n="set.cashierName">Nama Kasir Default Struk</label>
                      <input id="setCashierName" type="text" required maxlength="40" placeholder="Masukkan nama kasir" data-i18n-placeholder="set.cashierNamePlaceholder" />
                    </div>
                  </div>

                  <div class="form-group">
                    <label for="setReceiptFooter" data-i18n="set.receiptFooter">Pesan Footer Struk</label>
                    <textarea id="setReceiptFooter" rows="2" maxlength="160" placeholder="Masukkan pesan footer struk (opsional)" data-i18n-placeholder="set.receiptFooterPlaceholder"></textarea>
                  </div>

                  <div id="setShowCustomerBox" class="settings-toggle-box">
                    <label class="checkbox-label" for="setShowCustomerOnReceipt">
                      <input id="setShowCustomerOnReceipt" type="checkbox" checked />
                      <span data-i18n="set.showCustomerOnReceipt">Tampilkan nama pembeli di struk</span>
                    </label>
                  </div>

                  <div class="settings-toggle-box">
                    <label class="checkbox-label" for="setSyncGlobalStoreName">
                      <input id="setSyncGlobalStoreName" type="checkbox" />
                      <span data-i18n="set.syncGlobalName">Jadikan nama ini sebagai nama cabang toko utama</span>
                    </label>
                  </div>

                  <div class="form-actions">
                    <button id="saveProfileSettingsBtn" class="btn btn-primary" type="submit" data-i18n="fee.saveBtn">Simpan Perubahan</button>
                  </div>
                </div>
              </form>
            </div>

            <div class="settings-col">
              <!-- Section 2: Pengaturan PPN (Independent Form — AUD-15) -->
              <form id="settingsTaxForm" class="card">
                <div class="card-header">
                  <div>
                    <h4 data-i18n="set.taxTitle">Pengaturan PPN</h4>
                    <p class="section-sub" data-i18n="set.taxSub">Atur persentase pajak PPN dan pengaktifan otomatis di kasir.</p>
                  </div>
                </div>
                <div class="form-stack">
                  <div class="form-row">
                    <div class="form-group">
                      <label for="setTaxRate" data-i18n="set.taxRate">Tarif PPN (%)</label>
                      <input id="setTaxRate" type="number" min="0" max="50" step="0.01" />
                    </div>
                    <div class="form-group checkbox-group-align">
                      <label class="checkbox-label" for="setTaxDefaultEnabled">
                        <input id="setTaxDefaultEnabled" type="checkbox" />
                        <span data-i18n="set.taxAuto">Aktifkan PPN otomatis di kasir</span>
                      </label>
                    </div>
                  </div>

                  <div class="form-actions">
                    <button id="saveTaxSettingsBtn" class="btn btn-primary" type="submit" data-i18n="fee.saveBtn">Simpan Perubahan</button>
                  </div>
                </div>
              </form>

              <!-- Section 3: Pengaturan Modal Harian (Independent Form — AUD-15) -->
              <form id="settingsCapitalForm" class="card">
                <div class="card-header">
                  <div>
                    <h4 data-i18n="set.capitalTitle">Pengaturan Modal Harian</h4>
                    <p class="section-sub" data-i18n="set.capitalSub">Atur modal awal otomatis tiap hari atau ubah modal hari ini.</p>
                  </div>
                </div>
                <div class="form-stack">
                  <div class="form-group">
                    <label for="setDefaultDailyCapital" data-i18n="set.defaultCap">Default Modal Harian Otomatis (Rp, opsional)</label>
                    <input id="setDefaultDailyCapital" type="number" min="0" step="1" placeholder="0 (diisi manual tiap hari)" data-i18n-placeholder="set.defaultCapPlaceholder" />
                  </div>

                  <div class="form-actions split">
                    <button id="settingsOpenCapitalBtn" class="btn btn-outline" type="button" data-i18n="rep.cash.setToday">Atur Modal Hari Ini</button>
                    <button id="saveCapitalSettingsBtn" class="btn btn-primary" type="submit" data-i18n="fee.saveBtn">Simpan Perubahan</button>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <!-- Section 4: Pengaturan Metode Pembayaran -->
          <div id="paymentMethodsSettingsCard" class="card pm-settings-card">
            <div class="card-header">
              <div>
                <h4 data-i18n="set.payMethodsTitle">Metode Pembayaran</h4>
                <p class="section-sub" data-i18n="set.payMethodsSub">Tambah atau atur metode pembayaran kasir, unggah foto QRIS, serta simpan nomor rekening bank.</p>
              </div>
              <button id="addPaymentMethodBtn" class="btn btn-primary btn-sm" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="12" y1="5" x2="12" y2="19"></line>
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span data-i18n="set.addPayMethodBtn">Tambah Metode</span>
              </button>
            </div>
            <div id="settingsPaymentMethodList" class="pm-list"></div>
          </div>

          <!-- Section 5: Manajemen Akun Kasir & Staf (AUD-06) -->
          <div id="staffSettingsCard" class="card pm-settings-card manager-only">
            <div class="card-header">
              <div>
                <h4 data-i18n="staff.title">Manajemen Akun Kasir &amp; Staf</h4>
                <p class="section-sub" data-i18n="staff.sub">Tambahkan akun kasir atau admin baru yang langsung terhubung ke toko ini.</p>
              </div>
              <button id="addStaffBtn" class="btn btn-primary btn-sm" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="12" y1="5" x2="12" y2="19"></line>
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span data-i18n="staff.addBtn">Tambah Staf</span>
              </button>
            </div>
            <div id="settingsStaffList" class="pm-list"></div>
          </div>
        </section>
      </main>
    </div>
  </div>

  <!-- ================= MODAL: PEMBAYARAN ================= -->
  <div id="paymentModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="paymentModalTitle">
    <div class="modal modal-md">
      <div class="modal-header">
        <h3 id="paymentModalTitle" data-i18n="pay.title">Pembayaran</h3>
        <button class="modal-close" data-close-modal="paymentModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body">
        <div class="pay-total-banner">
          <span data-i18n="pay.totalDue">Total Tagihan</span>
          <strong id="payModalTotal" class="mono">Rp 0</strong>
        </div>

        <label class="field-label" data-i18n="pay.method">Metode Pembayaran</label>
        <div class="pay-methods" id="payMethodGrid"></div>

        <!-- Cash Payment Panel -->
        <div id="cashPaymentSection" class="pay-section">
          <div class="form-group">
            <label for="cashReceivedInput" data-i18n="pay.cashReceived">Uang Diterima (Rp)</label>
            <input
              id="cashReceivedInput"
              type="number"
              min="0"
              step="1"
              class="input-lg mono"
              placeholder="0"
            />
          </div>

          <div id="quickCashButtons" class="quick-cash-grid"></div>

          <div id="cashChangeBox" class="change-box">
            <span data-i18n="pay.change">Kembalian</span>
            <strong id="cashChangeDisplay" class="mono">Rp 0</strong>
          </div>
        </div>

        <!-- Non-Cash Payment Panel -->
        <div id="nonCashSection" class="pay-section hidden">
          <div id="qrisPreviewBox" class="qris-box hidden">
            <div id="qrisMethodBadge" class="qris-badge" data-i18n="pay.qrisScan">QRIS — Scan untuk Bayar</div>
            <img id="qrisPreviewImg" class="qris-photo-img hidden" alt="Foto QRIS Toko" title="Klik untuk perbesar QRIS" data-i18n-title="pay.qrisZoom" />
            <button id="qrisZoomBtn" class="btn btn-outline btn-sm qris-zoom-btn hidden" type="button" data-i18n="pay.qrisZoom">Perbesar QRIS (Layar Penuh)</button>
            <svg id="qrisPlaceholderSvg" class="qris-svg" viewBox="0 0 100 100" aria-hidden="true">
              <rect width="100" height="100" fill="#ffffff"></rect>
              <rect x="6" y="6" width="24" height="24" fill="none" stroke="#111827" stroke-width="5"></rect>
              <rect x="13" y="13" width="10" height="10" fill="#111827"></rect>
              <rect x="70" y="6" width="24" height="24" fill="none" stroke="#111827" stroke-width="5"></rect>
              <rect x="77" y="13" width="10" height="10" fill="#111827"></rect>
              <rect x="6" y="70" width="24" height="24" fill="none" stroke="#111827" stroke-width="5"></rect>
              <rect x="13" y="77" width="10" height="10" fill="#111827"></rect>
              <path d="M38 10h6v6h-6zm12 0h6v12h-6zm10 6h4v6h-4zM38 22h8v6h-8zm16 6h10v6H54zM10 38h10v6H10zm16 0h6v12h-6zm12 4h14v6H38zm20-4h6v12h-6zm12 4h12v6H70zm16 0h8v10h-8zM10 50h12v6H10zm28 4h8v8h-8zm14-4h10v6H52zm16 6h8v10h-8zm14 4h12v6H82zM38 68h6v10h-6zm12-4h12v6H50zm0 12h8v8h-8zm14 2h10v6H64zm16-6h6v12h-6zm-42 14h16v6H38zm22 0h10v6H60zm16 0h16v6H76z" fill="#111827"></path>
            </svg>
            <p class="qris-note">
              <span data-i18n="pay.qrisConfirmPre">Pastikan pelanggan telah menyelesaikan pembayaran sejumlah</span>
              <strong id="qrisAmountText">Rp 0</strong>.
            </p>
            <p id="qrisMethodHint" class="qris-hint hidden"></p>
          </div>

          <div id="transferInfoBox" class="transfer-info-box hidden">
            <div class="transfer-box-top">
              <span id="transferMethodBadge" class="qris-badge">Transfer Bank</span>
              <strong id="transferBankName" class="transfer-bank-name"></strong>
            </div>
            <div id="transferAcctRow" class="transfer-acct-row">
              <div>
                <small class="muted" data-i18n="pay.accountNumber">Nomor Rekening / Tujuan</small>
                <div id="transferAccountNumber" class="transfer-acct-num mono">-</div>
                <div id="transferAccountHolder" class="transfer-acct-holder"></div>
              </div>
              <button id="copyAccountBtn" class="btn btn-outline btn-sm" type="button" data-i18n="pay.copyAccount">Salin No. Rek</button>
            </div>
            <p id="transferEmptyHint" class="qris-hint hidden"></p>
            <p class="qris-note">
              <span data-i18n="pay.transferConfirmPre">Pastikan nominal transfer sesuai tagihan</span>
              <strong id="transferAmountText">Rp 0</strong>.
            </p>
          </div>

          <div id="payVerifyBox" class="pay-verify-box">
            <div class="pay-verify-head">
              <span class="pay-verify-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                  <polyline points="9 12 11 14 15 10"></polyline>
                </svg>
              </span>
              <div>
                <strong data-i18n="pay.verifyTitle">Verifikasi Pembayaran oleh Kasir</strong>
                <p class="pay-verify-sub" data-i18n="pay.verifySub">Cek notifikasi / mutasi rekening / aplikasi pembayaran toko sebelum menyelesaikan transaksi.</p>
              </div>
            </div>
            <label class="checkbox-label pay-verify-check" for="payVerifyCheck">
              <input id="payVerifyCheck" type="checkbox" />
              <span>
                <span data-i18n="pay.verifyCheckPre">Saya sudah memastikan dana sebesar</span>
                <strong id="payVerifyAmount" class="mono">Rp 0</strong>
                <span data-i18n="pay.verifyCheckPost">sudah masuk ke rekening / QRIS toko.</span>
              </span>
            </label>
            <p id="payVerifyStatus" class="pay-verify-status pending" data-i18n="pay.verifyPending">Menunggu verifikasi kasir — tombol konfirmasi masih terkunci.</p>
          </div>

          <div class="form-group">
            <label for="payReferenceInput" data-i18n="pay.refLabel">No. Referensi / Catatan (Opsional)</label>
            <input id="payReferenceInput" type="text" placeholder="Contoh: REF-8821 / BCA / EDC" data-i18n-placeholder="pay.refPlaceholder" maxlength="50" />
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button id="cancelPaymentBtn" class="btn btn-outline" data-close-modal="paymentModal" type="button" data-i18n="common.cancel">Batal</button>
        <button id="confirmPaymentBtn" class="btn btn-primary" type="button" data-i18n="pay.confirmBtn">Konfirmasi Pembayaran</button>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: STRUK THERMAL ================= -->
  <div id="receiptModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="receiptModalTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="receiptModalTitle" data-i18n="rcpt.title">Struk Pembayaran</h3>
        <button class="modal-close" data-close-modal="receiptModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body receipt-modal-body">
        <div id="receiptPaper" class="receipt-paper"></div>
      </div>
      <div class="modal-footer">
        <button id="receiptDoneBtn" class="btn btn-outline" type="button" data-i18n="common.done">Selesai</button>
        <button id="printReceiptBtn" class="btn btn-primary" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
          </svg>
          <span data-i18n="rcpt.print">Cetak Struk</span>
        </button>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: BATALKAN (VOID) TRANSAKSI ================= -->
  <div id="voidTxModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="voidTxModalTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="voidTxModalTitle" data-i18n="hist.voidTitle">Batalkan (Void) Transaksi</h3>
        <button class="modal-close" data-close-modal="voidTxModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="voidTxForm">
        <div class="modal-body form-stack">
          <input id="voidTxIdInput" type="hidden" />
          <p id="voidTxSummaryText" class="confirm-text"></p>
          <div class="form-group">
            <label for="voidTxReasonInput" data-i18n="hist.voidReasonLabel">Alasan Pembatalan (Opsional)</label>
            <input id="voidTxReasonInput" type="text" maxlength="160" placeholder="Contoh: Salah input item" data-i18n-placeholder="hist.voidReasonPlaceholder" />
          </div>
          <div id="voidCrossDayBox" class="settings-toggle-box hidden">
            <label class="checkbox-label" for="voidRefundTodayCheck">
              <input id="voidRefundTodayCheck" type="checkbox" checked />
              <span data-i18n="hist.voidRefundToday">Catat pengembalian uang di laci kas hari ini (saldo kemarin tetap utuh)</span>
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="voidTxModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="voidTxSubmitBtn" class="btn btn-danger" type="submit" data-i18n="hist.voidOkBtn">Ya, Batalkan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: TAMBAH / EDIT PRODUK ================= -->
  <div id="productModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="productModalTitle">
    <div class="modal modal-md">
      <div class="modal-header">
        <h3 id="productModalTitle" data-i18n="prod.modalAdd">Tambah Produk</h3>
        <button class="modal-close" data-close-modal="productModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="productForm">
        <div class="modal-body form-stack">
          <input id="prodIdInput" type="hidden" />

          <div class="form-group">
            <label id="prodNameLabel" for="prodNameInput" data-i18n="prod.name">Nama Produk</label>
            <input id="prodNameInput" type="text" required maxlength="60" placeholder="Contoh: Kopi Susu Gula Aren" data-i18n-placeholder="prod.namePlaceholder" />
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="prodSkuInput" data-i18n="prod.sku">Kode SKU / Barcode</label>
              <input id="prodSkuInput" type="text" required maxlength="24" placeholder="Contoh: PRD-001" data-i18n-placeholder="prod.skuPlaceholder" />
            </div>

            <div class="form-group">
              <div class="label-with-action">
                <label for="prodCategorySelect" data-i18n="prod.col.category">Kategori</label>
                <button id="productModalManageCatBtn" type="button" class="btn-link-inline" data-i18n="prod.manageCatShort">Kelola / Hapus</button>
              </div>
              <select id="prodCategorySelect" required>
                <option value="" data-i18n="prod.chooseCat">-- Pilih Kategori --</option>
              </select>
              <div id="prodCategoryManualWrap" class="manual-category-wrap hidden">
                <input
                  id="prodCategoryInput"
                  type="text"
                  maxlength="30"
                  placeholder="Ketik nama kategori baru..."
                  data-i18n-placeholder="prod.manualCatPlaceholder"
                />
              </div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="prodCostInput" data-i18n="prod.costLabel">Harga Modal (Rp)</label>
              <input id="prodCostInput" type="number" min="0" step="1" required placeholder="0" />
            </div>
            <div class="form-group">
              <label for="prodPriceInput" data-i18n="prod.priceLabel">Harga Jual (Rp)</label>
              <input id="prodPriceInput" type="number" min="0" step="1" required placeholder="0" />
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="prodStockInput" data-i18n="prod.initialStock">Stok Awal</label>
              <input id="prodStockInput" type="number" min="0" max="10000000" step="1" required placeholder="0" />
            </div>
            <div class="form-group">
              <label for="prodUnitInput" data-i18n="prod.unitLabel">Satuan</label>
              <input id="prodUnitInput" type="text" maxlength="16" placeholder="pcs / cup / porsi" data-i18n-placeholder="prod.unitPlaceholder" value="pcs" />
            </div>
          </div>

          <div class="form-group">
            <label for="prodPhotoInput" data-i18n="prod.photoLabel">Foto Produk (Opsional)</label>
            <div class="photo-upload-row">
              <div id="prodPhotoPreviewBox" class="photo-preview-box" role="button" tabindex="0" title="Klik untuk memilih foto produk" data-i18n-title="prod.photoPreviewTitle">
                <img id="prodPhotoPreviewImg" class="hidden" alt="Preview foto produk" />
                <svg id="prodPhotoPlaceholder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                  <circle cx="8.5" cy="8.5" r="1.5"></circle>
                  <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
              </div>
              <div class="photo-upload-actions">
                <input id="prodPhotoInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" />
                <input id="prodCameraInput" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="hidden" />
                <div class="photo-btn-group">
                  <button id="prodPhotoChooseBtn" class="btn btn-outline btn-sm" type="button" data-i18n="prod.choosePhoto">Pilih Foto</button>
                  <button id="prodCameraBtn" class="btn btn-outline btn-sm" type="button" title="Ambil langsung dari kamera HP" data-i18n="prod.camera" data-i18n-title="prod.cameraTitle">Kamera</button>
                  <button id="prodPhotoRemoveBtn" class="btn btn-danger-outline btn-sm hidden" type="button" data-i18n="prod.removePhoto">Hapus Foto</button>
                </div>
                <small class="muted" data-i18n="prod.photoHint">Format JPG, PNG, atau WebP (maks 2 MB). Otomatis dioptimasi server.</small>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="productModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="saveProductBtn" class="btn btn-primary" type="submit" data-i18n="prod.saveBtn">Simpan Produk</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: RESTOCK CEPAT ================= -->
  <div id="restockModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="restockModalTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="restockModalTitle" data-i18n="restock.title">Tambah Stok Produk</h3>
        <button class="modal-close" data-close-modal="restockModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="restockForm">
        <div class="modal-body form-stack">
          <input id="restockProdId" type="hidden" />
          <div id="restockProdInfo" class="info-banner"></div>
          <div class="form-group">
            <label for="restockQtyInput" data-i18n="restock.qtyLabel">Jumlah Stok Masuk (+)</label>
            <input id="restockQtyInput" type="number" min="1" max="1000000" step="1" required value="1" placeholder="1" class="input-lg mono" />
          </div>
          <div class="form-group">
            <label for="restockNoteInput" data-i18n="restock.noteLabel">Catatan (Opsional)</label>
            <input id="restockNoteInput" type="text" maxlength="120" placeholder="Contoh: Restock supplier" data-i18n-placeholder="restock.notePlaceholder" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="restockModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="restockSubmitBtn" class="btn btn-primary" type="submit" data-i18n="restock.saveBtn">Simpan Stok</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: RIWAYAT MUTASI STOK ================= -->
  <div id="stockMovementsModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="stockMovementsModalTitle">
    <div class="modal modal-lg">
      <div class="modal-header">
        <h3 id="stockMovementsModalTitle" data-i18n="prod.movementsTitle">Riwayat Mutasi Stok</h3>
        <button class="modal-close" data-close-modal="stockMovementsModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body">
        <div id="stockMovementsList" class="movements-list"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline" data-close-modal="stockMovementsModal" type="button" data-i18n="common.close">Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: TRANSAKSI DITAHAN ================= -->
  <div id="heldModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="heldModalTitle">
    <div class="modal modal-md">
      <div class="modal-header">
        <h3 id="heldModalTitle" data-i18n="held.title">Transaksi Ditahan (Parkir)</h3>
        <button class="modal-close" data-close-modal="heldModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body">
        <div id="heldList" class="held-list"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline" data-close-modal="heldModal" type="button" data-i18n="common.close">Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: BIAYA TAMBAHAN ================= -->
  <div id="extraFeeModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="extraFeeModalTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="extraFeeModalTitle" data-i18n="fee.modalAdd">Tambah Biaya Tambahan</h3>
        <button class="modal-close" data-close-modal="extraFeeModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="extraFeeForm">
        <div class="modal-body form-stack">
          <input id="feeIdInput" type="hidden" />

          <div>
            <span class="field-label" style="margin-bottom: 6px;" data-i18n="fee.quickLabel">Pilihan Cepat</span>
            <div id="feePresetGrid" class="fee-presets-grid">
              <button type="button" class="quick-cash-btn" data-fee-name="Biaya Servis" data-fee-name-i18n="fee.val.service" data-fee-type="amount" data-fee-val="" data-i18n="fee.preset.service">Biaya Servis</button>
              <button type="button" class="quick-cash-btn" data-fee-name="Biaya Servis" data-fee-name-i18n="fee.val.service" data-fee-type="percent" data-fee-val="5" data-i18n="fee.preset.service5">Servis 5%</button>
              <button type="button" class="quick-cash-btn" data-fee-name="Biaya Servis" data-fee-name-i18n="fee.val.service" data-fee-type="percent" data-fee-val="10" data-i18n="fee.preset.service10">Servis 10%</button>
              <button type="button" class="quick-cash-btn" data-fee-name="Biaya Kemasan" data-fee-name-i18n="fee.val.packaging" data-fee-type="amount" data-fee-val="2000" data-i18n="fee.preset.pack2k">Kemasan 2rb</button>
              <button type="button" class="quick-cash-btn" data-fee-name="Ongkos Kirim" data-fee-name-i18n="fee.val.delivery" data-fee-type="amount" data-fee-val="" data-i18n="fee.preset.delivery">Ongkos Kirim</button>
              <button type="button" class="quick-cash-btn" data-fee-name="Biaya Admin" data-fee-name-i18n="fee.val.admin" data-fee-type="amount" data-fee-val="" data-i18n="fee.preset.admin">Biaya Admin</button>
            </div>
          </div>

          <div class="form-group">
            <label for="feeNameInput" data-i18n="fee.name">Nama Biaya</label>
            <input id="feeNameInput" type="text" required maxlength="40" placeholder="Contoh: Biaya Servis, Kemasan, Ongkir..." data-i18n-placeholder="fee.namePlaceholder" />
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="feeTypeSelect" data-i18n="fee.type">Tipe</label>
              <select id="feeTypeSelect">
                <option value="amount" data-i18n="fee.typeAmount">Nominal (Rp)</option>
                <option value="percent" data-i18n="fee.typePercent">Persentase (%)</option>
              </select>
            </div>
            <div class="form-group">
              <label for="feeValueInput" data-i18n="fee.amount">Jumlah</label>
              <input id="feeValueInput" type="number" min="0" step="any" required placeholder="0" class="mono" />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="extraFeeModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="saveExtraFeeBtn" class="btn btn-primary" type="submit" data-i18n="fee.addBtn">Tambahkan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: MODAL AWAL HARIAN ================= -->
  <div id="dailyCapitalModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="dailyCapitalModalTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="dailyCapitalModalTitle" data-i18n="cap.modalTitle">Modal Awal Kasir Harian</h3>
        <button class="modal-close" data-close-modal="dailyCapitalModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="dailyCapitalForm">
        <div class="modal-body form-stack">
          <div class="form-group">
            <label for="capitalDateInput" data-i18n="cap.col.date">Tanggal</label>
            <input id="capitalDateInput" type="date" required />
          </div>

          <div class="form-group">
            <label for="capitalAmountInput" data-i18n="cap.amountLabel">Modal Awal Tunai / Kembalian (Rp)</label>
            <input id="capitalAmountInput" type="number" min="0" step="1" required class="input-lg mono" placeholder="0" />
          </div>

          <div id="quickCapitalButtons" class="quick-cash-grid" style="margin: 0;">
            <button type="button" class="quick-cash-btn mono" data-cap="0">Rp 0</button>
            <button type="button" class="quick-cash-btn mono" data-cap="100000" data-i18n="quick.100k">100rb</button>
            <button type="button" class="quick-cash-btn mono" data-cap="200000" data-i18n="quick.200k">200rb</button>
            <button type="button" class="quick-cash-btn mono" data-cap="300000" data-i18n="quick.300k">300rb</button>
            <button type="button" class="quick-cash-btn mono" data-cap="500000" data-i18n="quick.500k">500rb</button>
            <button type="button" class="quick-cash-btn mono" data-cap="1000000" data-i18n="quick.1m">1jt</button>
          </div>

          <div class="form-group">
            <label for="capitalNoteInput" data-i18n="cap.noteLabel">Catatan (Opsional)</label>
            <input id="capitalNoteInput" type="text" maxlength="80" placeholder="Contoh: Uang pecahan 5rb &amp; 10rb" data-i18n-placeholder="cap.notePlaceholder" />
          </div>

          <div class="drawer-preview-box">
            <div class="drawer-preview-row">
              <span data-i18n="cap.col.capital">Modal Awal</span>
              <span id="capPrevModal" class="mono">Rp 0</span>
            </div>
            <div class="drawer-preview-row">
              <span data-i18n="cap.prevCash">Penjualan Tunai (tgl tsb)</span>
              <span id="capPrevCashSales" class="mono">+Rp 0</span>
            </div>
            <div class="drawer-preview-row total">
              <span data-i18n="cap.col.remaining">Uang Sisa</span>
              <strong id="capPrevDrawerTotal" class="mono">Rp 0</strong>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="dailyCapitalModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="saveCapitalModalBtn" class="btn btn-primary" type="submit" data-i18n="cap.saveBtn">Simpan Modal</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: KELOLA KATEGORI ================= -->
  <div id="categoryModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="categoryModalTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="categoryModalTitle" data-i18n="cat.modalTitle">Kelola Kategori</h3>
        <button class="modal-close" data-close-modal="categoryModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body form-stack">
        <form id="categoryAddForm" class="input-with-btn">
          <input id="newCategoryInput" type="text" maxlength="30" required placeholder="Tambah kategori baru..." data-i18n-placeholder="cat.newPlaceholder" />
          <button id="addCategorySubmitBtn" class="btn btn-primary btn-sm" type="submit" data-i18n="cat.addBtn">Tambah</button>
        </form>
        <div id="categoryManageList" class="category-manage-list"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline" data-close-modal="categoryModal" type="button" data-i18n="common.close">Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: TAMBAH / EDIT METODE PEMBAYARAN ================= -->
  <div id="paymentMethodModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="paymentMethodModalTitle">
    <div class="modal modal-md">
      <div class="modal-header">
        <h3 id="paymentMethodModalTitle" data-i18n="pm.modalAdd">Tambah Metode Pembayaran</h3>
        <button class="modal-close" data-close-modal="paymentMethodModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="paymentMethodForm">
        <div class="modal-body form-stack">
          <input id="pmIdInput" type="hidden" />

          <div class="form-row">
            <div class="form-group">
              <label for="pmNameInput" data-i18n="pm.nameLabel">Nama Metode</label>
              <input id="pmNameInput" type="text" required maxlength="30" placeholder="Masukkan nama metode (mis. Transfer BCA)" data-i18n-placeholder="pm.namePlaceholder" />
            </div>

            <div class="form-group">
              <label for="pmTypeSelect" data-i18n="pm.typeLabel">Jenis Metode</label>
              <select id="pmTypeSelect" required>
                <option value="qris" data-i18n="pm.typeQris">QRIS (Foto QRIS)</option>
                <option value="transfer" data-i18n="pm.typeTransfer">Transfer / Rekening Bank (No. Rekening)</option>
                <option value="card" data-i18n="pm.typeCard">Kartu / Non-Tunai Lainnya</option>
              </select>
            </div>
          </div>

          <div id="pmQrisFields" class="form-group hidden">
            <label for="pmQrisPhotoInput" data-i18n="pm.qrisPhotoLabel">Foto QRIS Pembayaran</label>
            <div class="photo-upload-row">
              <div id="pmQrisPreviewBox" class="photo-preview-box" role="button" tabindex="0" title="Klik untuk memilih foto QRIS" data-i18n-title="pm.qrisPreviewTitle">
                <img id="pmQrisPreviewImg" class="hidden" alt="Preview foto QRIS" />
                <svg id="pmQrisPlaceholder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                  <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                  <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                  <path d="M14 14h3v3h-3zM17 17h4v4M14 20h3"></path>
                </svg>
              </div>
              <div class="photo-upload-actions">
                <input id="pmQrisPhotoInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" />
                <input id="pmQrisCameraInput" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="hidden" />
                <div class="photo-btn-group">
                  <button id="pmQrisChooseBtn" class="btn btn-outline btn-sm" type="button" data-i18n="pm.chooseQrisBtn">Upload Foto QRIS</button>
                  <button id="pmQrisCameraBtn" class="btn btn-outline btn-sm" type="button" title="Ambil foto QRIS dari kamera" data-i18n="prod.camera" data-i18n-title="pm.qrisCameraTitle">Kamera</button>
                  <button id="pmQrisRemoveBtn" class="btn btn-danger-outline btn-sm hidden" type="button" data-i18n="prod.removePhoto">Hapus Foto</button>
                </div>
                <small class="muted" data-i18n="pm.qrisHint">Foto QRIS JPG/PNG/WebP (maks 2 MB), tampil langsung saat pembayaran.</small>
              </div>
            </div>
          </div>

          <div id="pmTransferFields" class="form-stack-compact hidden">
            <div class="form-row">
              <div class="form-group">
                <label for="pmBankNameInput" data-i18n="pm.bankLabel">Nama Bank / E-Wallet</label>
                <input id="pmBankNameInput" type="text" maxlength="40" placeholder="Contoh: BCA / Mandiri / DANA" data-i18n-placeholder="pm.bankPlaceholder" />
              </div>
              <div class="form-group">
                <label for="pmAccountNumberInput" data-i18n="pm.acctLabel">Nomor Rekening / Tujuan</label>
                <input id="pmAccountNumberInput" type="text" maxlength="40" class="mono" placeholder="Masukkan nomor rekening" data-i18n-placeholder="pm.acctPlaceholder" />
              </div>
            </div>
            <div class="form-group">
              <label for="pmAccountHolderInput" data-i18n="pm.holderLabel">Atas Nama Pemilik Rekening (Opsional)</label>
              <input id="pmAccountHolderInput" type="text" maxlength="60" placeholder="Masukkan nama pemilik rekening" data-i18n-placeholder="pm.holderPlaceholder" />
            </div>
          </div>

          <div class="form-group">
            <label for="pmNoteInput" data-i18n="pm.noteLabel">Catatan / Keterangan (Opsional)</label>
            <input id="pmNoteInput" type="text" maxlength="80" placeholder="Catatan singkat untuk kasir" data-i18n-placeholder="pm.notePlaceholder" />
          </div>

          <div class="settings-toggle-box">
            <label class="checkbox-label" for="pmEnabledInput">
              <input id="pmEnabledInput" type="checkbox" checked />
              <span data-i18n="pm.enabledLabel">Tampilkan sebagai pilihan di Kasir</span>
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="paymentMethodModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="savePaymentMethodBtn" class="btn btn-primary" type="submit" data-i18n="pm.saveBtn">Simpan Metode</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: TAMBAH / EDIT STAF KASIR ================= -->
  <div id="staffModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="staffModalTitle">
    <div class="modal modal-md">
      <div class="modal-header">
        <h3 id="staffModalTitle" data-i18n="staff.modalAdd">Tambah Akun Staf</h3>
        <button class="modal-close" data-close-modal="staffModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <form id="staffForm">
        <div class="modal-body form-stack">
          <input id="staffUserIdInput" type="hidden" />
          <div class="form-row">
            <div class="form-group">
              <label for="staffDisplayNameInput" data-i18n="reg.fullNameLabel">Nama Lengkap</label>
              <input id="staffDisplayNameInput" type="text" required minlength="2" maxlength="50" placeholder="Nama staf" data-i18n-placeholder="staff.namePlaceholder" />
            </div>
            <div class="form-group">
              <label for="staffUsernameInput" data-i18n="reg.usernameLabel">Username</label>
              <input id="staffUsernameInput" type="text" required maxlength="30" placeholder="kasir_pagi" data-i18n-placeholder="staff.usernamePlaceholder" />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="staffRoleSelect" data-i18n="staff.roleLabel">Peran Akses</label>
              <select id="staffRoleSelect" required>
                <option value="cashier" data-i18n="staff.roleCashier">Kasir (Transaksi &amp; Riwayat)</option>
                <option value="admin" data-i18n="staff.roleAdmin">Admin (Kelola Produk, Void &amp; Laporan)</option>
              </select>
            </div>
            <div class="form-group">
              <label id="staffPasswordLabel" for="staffPasswordInput" data-i18n="reg.passwordLabel">Password</label>
              <input id="staffPasswordInput" type="password" minlength="8" maxlength="72" placeholder="Minimal 8 karakter" data-i18n-placeholder="reg.passwordPlaceholder" autocomplete="new-password" />
            </div>
          </div>
          <div id="staffActiveBox" class="settings-toggle-box hidden">
            <label class="checkbox-label" for="staffActiveInput">
              <input id="staffActiveInput" type="checkbox" checked />
              <span data-i18n="staff.activeLabel">Akun aktif (dapat login ke toko ini)</span>
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline" data-close-modal="staffModal" type="button" data-i18n="common.cancel">Batal</button>
          <button id="saveStaffBtn" class="btn btn-primary" type="submit" data-i18n="staff.saveBtn">Simpan Staf</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL: PERBESAR QRIS (LAYAR PENUH) ================= -->
  <div id="qrisZoomModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="qrisZoomTitle">
    <div class="modal qris-zoom-modal">
      <div class="modal-header">
        <h3 id="qrisZoomTitle" data-i18n="pay.qrisZoomTitle">Scan QRIS Pembayaran</h3>
        <button class="modal-close" data-close-modal="qrisZoomModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body qris-zoom-body">
        <div id="qrisZoomAmount" class="qris-zoom-amount mono">Rp 0</div>
        <img id="qrisZoomImg" class="qris-zoom-img" alt="Foto QRIS Layar Penuh" />
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" data-close-modal="qrisZoomModal" type="button" data-i18n="common.close">Tutup</button>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: KONFIRMASI ================= -->
  <div id="confirmModal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 id="confirmTitle">Konfirmasi</h3>
        <button class="modal-close" data-close-modal="confirmModal" type="button" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body">
        <p id="confirmMessage" class="confirm-text"></p>
      </div>
      <div class="modal-footer">
        <button id="confirmCancelBtn" class="btn btn-outline" type="button" data-i18n="common.cancel">Batal</button>
        <button id="confirmOkBtn" class="btn btn-danger" type="button">Ya, Lanjutkan</button>
      </div>
    </div>
  </div>

  <!-- Print-only Receipt Area -->
  <div id="printArea" class="print-only"></div>

  <!-- Toast Notifications -->
  <div id="toastContainer" class="toast-container" aria-live="polite"></div>

  <?php kasirkuRenderBootScript($bootPayload); ?>
  <script src="shared.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/i18n.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/modals.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/state.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/receipt.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/pos.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/products.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/history.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/reports.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/settings.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
  <script src="js/app.js?v=<?= KASIRKU_ASSET_VER ?>"></script>
</body>
</html>
