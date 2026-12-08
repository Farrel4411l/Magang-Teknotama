<?php
/**
 * Tool #3 UI: QR Code & WhatsApp Link Generator (PHP 8.3-strict)
 */
declare(strict_types=1);

$isId = ($lang === 'id');
?>
<div id="tkt-qr-tool" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left Inputs -->
    <div class="lg:col-span-7 space-y-5">
        <div class="inline-flex flex-wrap rounded-xl bg-slate-100 dark:bg-tech-dark border border-slate-200 dark:border-slate-700 p-1 gap-1" role="tablist">
            <button type="button" role="tab" aria-selected="true" data-qr-tab="wa" class="px-3.5 py-2 rounded-lg text-xs font-bold bg-white dark:bg-tech-card text-brand-600 dark:text-brand-400 shadow-sm">
                WhatsApp (wa.me)
            </button>
            <button type="button" role="tab" aria-selected="false" data-qr-tab="url" class="px-3.5 py-2 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300">
                <?php echo tkt_e($isId ? 'URL / Teks' : 'URL / Text'); ?>
            </button>
            <button type="button" role="tab" aria-selected="false" data-qr-tab="wifi" class="px-3.5 py-2 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300">
                Wi-Fi QR
            </button>
        </div>

        <!-- WhatsApp Panel -->
        <div id="qr-panel-wa" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="qr-wa-cc" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Kode Negara' : 'Country Code'); ?>
                    </label>
                    <input id="qr-wa-cc" type="text" value="62" class="tkt-input font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label for="qr-wa-phone" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Nomor WhatsApp (mis. 081234567890)' : 'WhatsApp Number (e.g. 081234567890)'); ?>
                    </label>
                    <input id="qr-wa-phone" type="tel" value="081234567890" class="tkt-input font-mono">
                </div>
            </div>
            <div>
                <label for="qr-wa-msg" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Pesan Otomatis (Opsional)' : 'Pre-filled Message (Optional)'); ?>
                </label>
                <textarea id="qr-wa-msg" rows="3" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Halo, saya ingin bertanya tentang produk Anda...' : 'Hi, I would like to ask about your service...'); ?>"><?php echo tkt_e($isId ? 'Halo, saya tertarik dengan penawaran Anda.' : 'Hello, I would like more information.'); ?></textarea>
            </div>
            <div class="rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/60 dark:bg-emerald-950/30 p-3.5 space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                    <?php echo tkt_e($isId ? 'Tautan wa.me Siap Pakai' : 'Generated wa.me Link'); ?>
                </p>
                <p id="qr-wa-link-preview" class="text-xs font-mono text-slate-800 dark:text-slate-100 break-all"></p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <button type="button" id="qr-wa-copy-btn" class="tkt-btn-secondary text-xs min-h-[36px] py-1.5">
                        <?php echo tkt_icon('copy', 'w-3.5 h-3.5'); ?>
                        <span><?php echo tkt_e($isId ? 'Salin Link WA' : 'Copy WA Link'); ?></span>
                    </button>
                    <a id="qr-wa-test-link" href="#" target="_blank" rel="noopener noreferrer" class="tkt-btn-secondary text-xs min-h-[36px] py-1.5">
                        <?php echo tkt_icon('external-link', 'w-3.5 h-3.5'); ?>
                        <span><?php echo tkt_e($isId ? 'Uji Buka Chat' : 'Test Link'); ?></span>
                    </a>
                </div>
            </div>
        </div>

        <!-- URL / Text Panel -->
        <div id="qr-panel-url" class="hidden space-y-3">
            <label for="qr-url-text" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                <?php echo tkt_e($isId ? 'Masukkan URL Website atau Teks Bebas' : 'Enter Website URL or Plain Text'); ?>
            </label>
            <textarea id="qr-url-text" rows="4" class="tkt-input" placeholder="https://teknotama.com">https://teknotama.com/teknotools/</textarea>
        </div>

        <!-- Wi-Fi Panel -->
        <div id="qr-panel-wifi" class="hidden space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="qr-wifi-ssid" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Nama Wi-Fi (SSID)' : 'Wi-Fi Name (SSID)'); ?>
                    </label>
                    <input id="qr-wifi-ssid" type="text" value="Office-Guest-WiFi" class="tkt-input">
                </div>
                <div>
                    <label for="qr-wifi-enc" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                        <?php echo tkt_e($isId ? 'Enkripsi' : 'Encryption'); ?>
                    </label>
                    <select id="qr-wifi-enc" class="tkt-input">
                        <option value="WPA" selected>WPA / WPA2 / WPA3</option>
                        <option value="WEP">WEP</option>
                        <option value="nopass"><?php echo tkt_e($isId ? 'Tanpa Password' : 'Open (No Password)'); ?></option>
                    </select>
                </div>
            </div>
            <div>
                <label for="qr-wifi-pass" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Kata Sandi Wi-Fi' : 'Wi-Fi Password'); ?>
                </label>
                <input id="qr-wifi-pass" type="text" value="GuestPass2026" class="tkt-input font-mono">
            </div>
        </div>

        <!-- Styling Controls -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
            <div>
                <label for="qr-fg-color" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Warna QR' : 'Foreground'); ?>
                </label>
                <input id="qr-fg-color" type="color" value="#090d16" class="w-full h-10 rounded-xl border border-slate-300 dark:border-slate-700 cursor-pointer p-1 bg-white">
            </div>
            <div>
                <label for="qr-bg-color" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Latar Belakang' : 'Background'); ?>
                </label>
                <input id="qr-bg-color" type="color" value="#ffffff" class="w-full h-10 rounded-xl border border-slate-300 dark:border-slate-700 cursor-pointer p-1 bg-white">
            </div>
            <div>
                <label for="qr-ecc" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    Error Correction
                </label>
                <select id="qr-ecc" class="tkt-input">
                    <option value="M" selected>M (15%)</option>
                    <option value="Q">Q (25%)</option>
                    <option value="H">H (30%)</option>
                    <option value="L">L (7%)</option>
                </select>
            </div>
            <div>
                <label for="qr-size" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">
                    <?php echo tkt_e($isId ? 'Resolusi PNG' : 'PNG Size'); ?>
                </label>
                <select id="qr-size" class="tkt-input">
                    <option value="360">360 px</option>
                    <option value="512" selected>512 px</option>
                    <option value="1024">1024 px</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Right Preview & Export -->
    <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-tech-dark/50 p-6 flex flex-col items-center gap-5">
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
            <canvas id="qr-canvas" width="240" height="240" class="w-56 h-56 block"></canvas>
        </div>

        <div class="w-full grid grid-cols-2 gap-3">
            <button type="button" id="qr-dl-png" class="tkt-btn-primary w-full">
                <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                <span>PNG</span>
            </button>
            <button type="button" id="qr-dl-svg" class="tkt-btn-secondary w-full">
                <?php echo tkt_icon('download', 'w-4 h-4'); ?>
                <span>SVG</span>
            </button>
        </div>
    </div>
</div>
