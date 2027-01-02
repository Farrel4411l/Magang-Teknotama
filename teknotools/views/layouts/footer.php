<?php
/**
 * TeknoTools — Shared Footer Layout, Search Modal, Toast, & Deferred Scripts
 * PHP 8.3-strict
 */

declare(strict_types=1);

$lang = $seo['lang'] ?? TKT_DEFAULT_LANG;
$t    = $tktI18n[$lang];
?>
    </main>

    <!-- ================= FOOTER ================= -->
    <footer class="mt-16 bg-tech-dark text-slate-300 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Brand -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <a href="/"
                           class="inline-flex items-center rounded-lg overflow-hidden ring-1 ring-white/15 shadow-sm hover:opacity-90 transition-opacity flex-shrink-0"
                           title="<?php echo tkt_e($t['nav_brand_teknotama_title']); ?>"
                           aria-label="<?php echo tkt_e($t['nav_brand_teknotama_aria']); ?>">
                            <img src="/img/teknotama_logo.jpeg" alt="PT Teknotama Prakarsa Mulia" width="112" height="32" class="w-28 h-auto block object-cover brightness-[0.94] contrast-[1.04]" loading="lazy" decoding="async">
                        </a>
                        <span aria-hidden="true" class="h-5 w-px bg-slate-700/80 flex-shrink-0"></span>
                        <a href="<?php echo tkt_e(tkt_url($lang)); ?>"
                           class="inline-flex items-center gap-1.5 rounded-lg px-1.5 py-1 text-white hover:bg-slate-800/80 transition-colors group"
                           title="<?php echo tkt_e($t['nav_brand_tools_title']); ?>"
                           aria-label="<?php echo tkt_e($t['nav_brand_tools_aria']); ?>">
                            <?php echo tkt_brand_mark('w-7 h-7 flex-shrink-0'); ?>
                            <span class="text-sm font-extrabold tracking-tight leading-none whitespace-nowrap">
                                Tekno<span class="text-brand-400">Tools</span>
                            </span>
                        </a>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-400">
                        <?php echo tkt_e($t['footer_desc']); ?>
                    </p>
                </div>

                <!-- Popular Tools -->
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-white mb-3.5"><?php echo tkt_e($t['footer_tools']); ?></h2>
                    <ul class="space-y-2 text-xs">
                        <?php foreach ($tktActiveTools as $fTool): ?>
                        <li>
                            <a href="<?php echo tkt_e(tkt_tool_url($lang, $fTool)); ?>" class="hover:text-white transition-colors">
                                <?php echo tkt_e($fTool['card'][$lang]['name']); ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Trust & Policies (AdSense Mandatory Pages) -->
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-white mb-3.5"><?php echo tkt_e($t['footer_company']); ?></h2>
                    <ul class="space-y-2 text-xs">
                        <li><a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'about'))); ?>" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_about']); ?></a></li>
                        <li><a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'))); ?>" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_privacy']); ?></a></li>
                        <li><a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'terms'))); ?>" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_terms']); ?></a></li>
                        <li><a href="<?php echo tkt_e(tkt_url($lang, tkt_trust_slug($lang, 'contact'))); ?>" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_contact']); ?></a></li>
                        <li><a href="<?php echo tkt_e(tkt_url($lang, tkt_auth_slug($lang, 'pricing'))); ?>" class="hover:text-white transition-colors"><?php echo tkt_e($t['nav_pricing']); ?></a></li>
                        <li><a href="<?php echo tkt_e(tkt_url($lang, 'request-tool')); ?>" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_request']); ?></a></li>
                    </ul>
                </div>

                <!-- Teknotama Ecosystem -->
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-white mb-3.5"><?php echo tkt_e($t['footer_portal']); ?></h2>
                    <ul class="space-y-2 text-xs">
                        <li><a href="/" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_corp']); ?></a></li>
                        <li><a href="/kalkulator-boq-it.html" class="hover:text-white transition-colors"><?php echo tkt_e($t['footer_boq']); ?></a></li>
                        <li><a href="/kontak.html" class="hover:text-white transition-colors">Site Survey IT</a></li>
                        <li><a href="mailto:<?php echo tkt_e(TKT_CONTACT_EMAIL); ?>" class="hover:text-white transition-colors"><?php echo tkt_e(TKT_CONTACT_EMAIL); ?></a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <p>&copy; <?php echo date('Y'); ?> <?php echo tkt_e($t['footer_copyright']); ?></p>
                <div class="flex items-center gap-4">
                    <a href="<?php echo tkt_e($seo['alternates']['id']); ?>" class="<?php echo $lang === 'id' ? 'text-white font-bold' : 'hover:text-white'; ?>">Bahasa Indonesia</a>
                    <span aria-hidden="true">&bull;</span>
                    <a href="<?php echo tkt_e($seo['alternates']['en']); ?>" class="<?php echo $lang === 'en' ? 'text-white font-bold' : 'hover:text-white'; ?>">English</a>
                </div>
            </div>
        </div>
    </footer>

    <?php require TKT_TOOLS_ROOT . '/views/partials/search_modal.php'; ?>
    <?php require TKT_TOOLS_ROOT . '/views/partials/auth_gate_modal.php'; ?>

    <!-- Toast Notification -->
    <div id="tkt-toast" role="status" aria-live="polite" class="hidden opacity-0 fixed bottom-5 left-1/2 -translate-x-1/2 z-[70] rounded-full bg-slate-900 dark:bg-slate-800 border border-brand-500/60 text-white text-xs font-semibold px-4 py-2.5 shadow-2xl transition-opacity duration-200 max-w-[90vw] text-center"></div>

    <!-- Embedded Runtime Context & Lazy-Loaded Scripts -->
    <script>
    window.__TKT_CTX__ = <?php echo tkt_json_encode_safe($pageDataLayerContext); ?>;
    window.__TKT_I18N__ = <?php echo tkt_json_encode_safe([
        'lang'         => $lang,
        'copied'       => $t['copied'],
        'pin_add'      => $t['pin_add'],
        'pin_remove'   => $t['pin_remove'],
        'pinned_label' => $t['pinned_label'],
        'open_tool'    => $t['open_tool'],
        'search_empty' => $t['search_empty'],
        'badge_client'     => $t['badge_client_short'],
        'badge_server'     => $t['badge_server_short'],
        'badge_server_app' => $t['badge_server_app_short'],
        'gate_title'       => $t['gate_title'],
        'gate_desc'        => $t['gate_desc'],
        'wl_title'         => $t['wl_title'],
        'wl_desc'          => $t['wl_desc'],
        'wl_ok'            => $t['wl_ok'],
        'auth_btn_login'   => $t['auth_btn_login'],
        'auth_btn_register'=> $t['auth_btn_register'],
        'auth_ok_login'    => $t['auth_ok_login'],
        'auth_ok_register' => $t['auth_ok_register'],
        'auth_err_generic' => $t['auth_err_generic'],
    ]); ?>;
    window.__TKT_TOOLS__ = <?php echo tkt_json_encode_safe($searchIndex); ?>;
    </script>
    <script src="<?php echo tkt_e(tkt_asset('assets/js/core.js')); ?>" defer></script>
<?php foreach ($seo['vendor_scripts'] ?? [] as $vendorPath): ?>
    <script src="<?php echo tkt_e(tkt_asset($vendorPath)); ?>" defer></script>
<?php endforeach; ?>
<?php foreach ($seo['page_scripts'] ?? [] as $scriptPath): ?>
    <script src="<?php echo tkt_e(tkt_asset($scriptPath)); ?>" defer></script>
<?php endforeach; ?>
    <script src="/assets/tas/tas-client.js?v=20270102" defer></script>
</body>
</html>
