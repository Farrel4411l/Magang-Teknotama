<?php
/**
 * Tool #12 View: Digital Wedding Invitation Studio Builder (PHP 8.3-strict)
 * Note: Strictly zero <details> tags inside so audit-seo.php FAQ count matches JSON-LD 1:1.
 */
declare(strict_types=1);

$isId = ($lang === 'id');
$privacyUrl = tkt_url($lang, tkt_trust_slug($lang, 'privacy-policy'));
$pricingUrl = tkt_url($lang, tkt_auth_slug($lang, 'pricing'));
$isLoggedIn = is_array($tktCurrentUser);
$isPro = $isLoggedIn && !empty($tktCurrentUser['is_pro']);
?>
<div id="tkt-wedding-studio" data-lang="<?php echo tkt_e($lang); ?>" class="space-y-5">
    <!-- Top Status & Action Bar -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-900/60 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                    <?php echo tkt_icon('heart', 'w-3 h-3'); ?>
                    <span id="wed-plan-badge">
                        <?php echo tkt_e($isPro ? ($isId ? 'Pro Aktif: 10 Undangan • 24 Galeri • 40 Kamera' : 'Pro Active: 10 Invites • 24 Gallery • 40 Camera') : ($isId ? 'Gratis: 1 Undangan Aktif • 6 Galeri • 10 Kamera Tamu' : 'Free: 1 Active Invite • 6 Gallery • 10 Guest Camera')); ?>
                    </span>
                </span>
                <span id="wed-draft-status" class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    <?php echo tkt_e($isId ? 'Draf tersimpan lokal otomatis' : 'Draft auto-saved locally'); ?>
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <label for="wed-slug-input" class="text-xs font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">URL:</label>
                <div class="inline-flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-tech-dark overflow-hidden max-w-full">
                    <span class="px-2.5 py-1.5 text-[11px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-r border-slate-200 dark:border-slate-700 whitespace-nowrap">/teknotools/u/</span>
                    <input id="wed-slug-input" type="text" maxlength="48" class="px-2.5 py-1.5 text-xs font-mono bg-transparent text-slate-900 dark:text-white focus:outline-none w-40 sm:w-48" placeholder="raka-nadia" value="raka-nadia">
                </div>
                <select id="wed-owned-select" class="hidden tkt-input py-1.5 px-2.5 text-xs w-auto min-h-[34px]" aria-label="<?php echo tkt_e($isId ? 'Pilih undangan tersimpan' : 'Select saved invitation'); ?>"></select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
            <button type="button" id="wed-load-sample-btn" class="tkt-btn-secondary min-h-[40px] px-3.5 text-xs whitespace-nowrap">
                <?php echo tkt_icon('sparkles', 'w-3.5 h-3.5'); ?>
                <span><?php echo tkt_e($isId ? 'Muat Contoh' : 'Load Sample'); ?></span>
            </button>
            <button type="button" id="wed-publish-btn" class="tkt-btn-primary min-h-[40px] px-4 text-xs whitespace-nowrap">
                <?php echo tkt_icon('upload', 'w-3.5 h-3.5'); ?>
                <span><?php echo tkt_e($isId ? 'Terbitkan Undangan' : 'Publish Invitation'); ?></span>
            </button>
        </div>
    </div>

    <div id="wed-studio-alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold" role="status"></div>

    <!-- Main 2-Column Studio Grid: Editor + Sticky 360px Mobile Preview -->
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
        <!-- LEFT: 5-Tab Studio Editor -->
        <div class="space-y-4 min-w-0">
            <div class="flex flex-wrap gap-1.5 border-b border-slate-200 dark:border-slate-800 pb-3" role="tablist">
                <button type="button" role="tab" aria-selected="true" data-wed-tab="design" class="px-3 py-2 rounded-xl text-xs font-bold bg-brand-600 text-white whitespace-nowrap"><?php echo tkt_e($isId ? 'Tema & Desain' : 'Theme & Design'); ?></button>
                <button type="button" role="tab" aria-selected="false" data-wed-tab="couple" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 whitespace-nowrap"><?php echo tkt_e($isId ? 'Mempelai & Cerita' : 'Couple & Story'); ?></button>
                <button type="button" role="tab" aria-selected="false" data-wed-tab="event" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 whitespace-nowrap"><?php echo tkt_e($isId ? 'Acara & Amplop' : 'Events & Gift'); ?></button>
                <button type="button" role="tab" aria-selected="false" data-wed-tab="media" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 whitespace-nowrap"><?php echo tkt_e($isId ? 'Galeri & Musik' : 'Gallery & Music'); ?></button>
                <button type="button" role="tab" aria-selected="false" data-wed-tab="share" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 whitespace-nowrap"><?php echo tkt_e($isId ? 'Bagikan & Tamu' : 'Share & Guests'); ?></button>
            </div>

            <!-- TAB 1: THEME & DESIGN -->
            <div data-wed-panel="design" class="space-y-4">
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Pilih Tema Dasar (5 Kurasi Elegan)' : 'Choose Base Theme (5 Curated Styles)'); ?></p>
                    <div id="wed-theme-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5"></div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Warna Latar' : 'Background'); ?></span>
                        <input id="wed-bg-color" type="color" value="#f8f1e5" class="w-full h-10 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer bg-white dark:bg-tech-dark p-1">
                    </label>
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Warna Kartu' : 'Surface'); ?></span>
                        <input id="wed-surface-color" type="color" value="#fffaf1" class="w-full h-10 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer bg-white dark:bg-tech-dark p-1">
                    </label>
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Aksen Utama' : 'Accent'); ?></span>
                        <input id="wed-accent-color" type="color" value="#8c5823" class="w-full h-10 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer bg-white dark:bg-tech-dark p-1">
                    </label>
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Ornamen Emas' : 'Highlight'); ?></span>
                        <input id="wed-accent2-color" type="color" value="#c89a4b" class="w-full h-10 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer bg-white dark:bg-tech-dark p-1">
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Pasangan Font' : 'Font Pairing'); ?></span>
                        <select id="wed-font-pair" class="tkt-input">
                            <option value="classic-serif">Classic Serif (Cormorant Garamond)</option>
                            <option value="romantic-serif">Romantic Editorial (Playfair Display)</option>
                            <option value="modern-sans">Modern Minimal (Plus Jakarta Sans)</option>
                        </select>
                    </label>
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Judul Kecil Cover' : 'Cover Header Label'); ?></span>
                        <input id="wed-title" type="text" maxlength="60" class="tkt-input" placeholder="The Wedding Of">
                    </label>
                </div>

                <label class="block space-y-1">
                    <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Subjudul Cover' : 'Cover Subtitle'); ?></span>
                    <input id="wed-cover-subtitle" type="text" maxlength="140" class="tkt-input">
                </label>

                <div class="space-y-2 pt-1">
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Aktif / Nonaktifkan Bagian Undangan' : 'Toggle Invitation Sections'); ?></p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 cursor-pointer"><input id="wed-sec-story" type="checkbox" checked><span><?php echo tkt_e($isId ? 'Kisah Cinta' : 'Love Story'); ?></span></label>
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 cursor-pointer"><input id="wed-sec-gallery" type="checkbox" checked><span><?php echo tkt_e($isId ? 'Galeri Foto' : 'Gallery'); ?></span></label>
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 cursor-pointer"><input id="wed-sec-gift" type="checkbox" checked><span><?php echo tkt_e($isId ? 'Tanda Kasih' : 'Digital Gift'); ?></span></label>
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 cursor-pointer"><input id="wed-sec-rsvp" type="checkbox" checked><span>RSVP &amp; <?php echo tkt_e($isId ? 'Ucapan' : 'Wishes'); ?></span></label>
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 cursor-pointer"><input id="wed-sec-camera" type="checkbox" checked><span><?php echo tkt_e($isId ? 'Kamera Tamu' : 'Guest Camera'); ?></span></label>
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-2 cursor-pointer <?php echo $isPro ? '' : 'opacity-70'; ?>"><input id="wed-hide-branding" type="checkbox" <?php echo $isPro ? '' : 'disabled'; ?>><span><?php echo tkt_e($isId ? 'Hapus Kredit (Pro)' : 'Hide Brand (Pro)'); ?></span></label>
                    </div>
                </div>
            </div>

            <!-- TAB 2: COUPLE & STORY -->
            <div data-wed-panel="couple" class="hidden space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Mempelai Pria' : 'Groom'); ?></h3>
                        <input id="wed-groom-nick" type="text" maxlength="30" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama panggilan (mis. Raka)' : 'Nickname'); ?>">
                        <input id="wed-groom-full" type="text" maxlength="90" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama lengkap & gelar' : 'Full name'); ?>">
                        <input id="wed-groom-parents" type="text" maxlength="140" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Putra dari Bpk. ... & Ibu ...' : 'Son of Mr. ... & Mrs. ...'); ?>">
                        <input id="wed-groom-ig" type="text" maxlength="40" class="tkt-input" placeholder="Instagram (tanpa @)">
                    </div>
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Mempelai Wanita' : 'Bride'); ?></h3>
                        <input id="wed-bride-nick" type="text" maxlength="30" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama panggilan (mis. Nadia)' : 'Nickname'); ?>">
                        <input id="wed-bride-full" type="text" maxlength="90" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama lengkap & gelar' : 'Full name'); ?>">
                        <input id="wed-bride-parents" type="text" maxlength="140" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Putri dari Bpk. ... & Ibu ...' : 'Daughter of Mr. ... & Mrs. ...'); ?>">
                        <input id="wed-bride-ig" type="text" maxlength="40" class="tkt-input" placeholder="Instagram (tanpa @)">
                    </div>
                </div>

                <label class="block space-y-1">
                    <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Kutipan Pembuka / Doa' : 'Opening Quote'); ?></span>
                    <textarea id="wed-quote" rows="2" maxlength="360" class="tkt-input"></textarea>
                </label>

                <label class="block space-y-1">
                    <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Ucapan Penutup' : 'Closing Note'); ?></span>
                    <textarea id="wed-closing" rows="2" maxlength="320" class="tkt-input"></textarea>
                </label>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Kisah Cinta (Maks 6)' : 'Love Story (Max 6)'); ?></h3>
                        <button type="button" id="wed-add-story" class="tkt-btn-secondary min-h-[34px] px-3 py-1 text-xs">+ <?php echo tkt_e($isId ? 'Tambah Momen' : 'Add Milestone'); ?></button>
                    </div>
                    <div id="wed-story-editor" class="space-y-2.5"></div>
                </div>
            </div>

            <!-- TAB 3: EVENTS & DIGITAL GIFT -->
            <div data-wed-panel="event" class="hidden space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Acara 1 (Akad / Pemberkatan)' : 'Event 1 (Ceremony)'); ?></h3>
                        <input id="wed-akad-label" type="text" maxlength="40" class="tkt-input" placeholder="Akad Nikah">
                        <div class="grid grid-cols-2 gap-2">
                            <input id="wed-akad-date" type="date" class="tkt-input text-xs">
                            <input id="wed-akad-time" type="time" class="tkt-input text-xs">
                        </div>
                        <select id="wed-akad-tz" class="tkt-input text-xs">
                            <option value="WIB">WIB (UTC+7)</option>
                            <option value="WITA">WITA (UTC+8)</option>
                            <option value="WIT">WIT (UTC+9)</option>
                        </select>
                        <input id="wed-akad-venue" type="text" maxlength="120" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama Gedung / Masjid' : 'Venue name'); ?>">
                        <textarea id="wed-akad-addr" rows="2" maxlength="240" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Alamat lengkap' : 'Full address'); ?>"></textarea>
                        <input id="wed-akad-maps" type="url" maxlength="300" class="tkt-input text-xs" placeholder="https://maps.google.com/...">
                    </div>

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Acara 2 (Resepsi)' : 'Event 2 (Reception)'); ?></h3>
                            <label class="text-xs font-semibold flex items-center gap-1.5 cursor-pointer"><input id="wed-res-enabled" type="checkbox" checked><span><?php echo tkt_e($isId ? 'Aktif' : 'On'); ?></span></label>
                        </div>
                        <input id="wed-res-label" type="text" maxlength="40" class="tkt-input" placeholder="Resepsi Pernikahan">
                        <div class="grid grid-cols-2 gap-2">
                            <input id="wed-res-date" type="date" class="tkt-input text-xs">
                            <input id="wed-res-time" type="time" class="tkt-input text-xs">
                        </div>
                        <select id="wed-res-tz" class="tkt-input text-xs">
                            <option value="WIB">WIB (UTC+7)</option>
                            <option value="WITA">WITA (UTC+8)</option>
                            <option value="WIT">WIT (UTC+9)</option>
                        </select>
                        <input id="wed-res-venue" type="text" maxlength="120" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Nama Ballroom / Restoran' : 'Reception venue'); ?>">
                        <textarea id="wed-res-addr" rows="2" maxlength="240" class="tkt-input" placeholder="<?php echo tkt_e($isId ? 'Alamat lengkap' : 'Full address'); ?>"></textarea>
                        <input id="wed-res-maps" type="url" maxlength="300" class="tkt-input text-xs" placeholder="https://maps.google.com/...">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Dress Code (<?php echo tkt_e($isId ? 'Opsional' : 'Optional'); ?>)</span>
                        <input id="wed-dress-code" type="text" maxlength="120" class="tkt-input" placeholder="Earth Tone / Batik Formal">
                    </label>
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Live Streaming URL (HTTPS)</span>
                        <input id="wed-live-url" type="url" maxlength="300" class="tkt-input" placeholder="https://youtube.com/live/...">
                    </label>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Amplop Digital / Rekening (Maks 4)' : 'Digital Gift Accounts (Max 4)'); ?></h3>
                        <button type="button" id="wed-add-gift" class="tkt-btn-secondary min-h-[34px] px-3 py-1 text-xs">+ <?php echo tkt_e($isId ? 'Tambah Rekening' : 'Add Account'); ?></button>
                    </div>
                    <div id="wed-gift-editor" class="space-y-2.5"></div>
                </div>
            </div>

            <!-- TAB 4: GALLERY & MUSIC -->
            <div data-wed-panel="media" class="hidden space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'Musik Latar Bawaan (Web Audio)' : 'Built-in Romantic Music'); ?></span>
                        <select id="wed-music-preset" class="tkt-input">
                            <option value="soft-piano">Soft Piano Arpeggio</option>
                            <option value="music-box">Vintage Music Box</option>
                            <option value="warm-strings">Warm Strings Pad</option>
                            <option value="none"><?php echo tkt_e($isId ? 'Tanpa Musik' : 'No Music'); ?></option>
                        </select>
                    </label>
                    <label class="space-y-1">
                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-300"><?php echo tkt_e($isId ? 'URL MP3 Kustom HTTPS (Opsional)' : 'Custom HTTPS MP3 URL (Optional)'); ?></span>
                        <input id="wed-music-url" type="url" maxlength="300" class="tkt-input text-xs" placeholder="https://example.com/song.mp3">
                    </label>
                </div>

                <div class="rounded-2xl border border-amber-200 dark:border-amber-900 bg-amber-50/70 dark:bg-amber-950/30 p-3.5 text-xs text-amber-900 dark:text-amber-200">
                    <?php echo tkt_e($isId ? 'Tip: Terbitkan undangan terlebih dahulu (tombol Terbitkan Undangan di atas) agar fitur unggah foto sampul, mempelai, dan galeri WebP aktif.' : 'Tip: Publish your invitation first to enable GD-sanitized WebP uploads for cover, couple portraits, and gallery.'); ?>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-4 text-center space-y-1.5 cursor-pointer hover:border-brand-400">
                        <span class="block text-xs font-bold"><?php echo tkt_e($isId ? 'Foto Cover' : 'Cover Photo'); ?></span>
                        <input type="file" accept="image/jpeg,image/png,image/webp" data-wed-upload="cover" class="hidden">
                        <span class="inline-block text-[11px] font-semibold text-brand-600 dark:text-brand-400"><?php echo tkt_e($isId ? 'Pilih JPG/PNG/WebP' : 'Upload Image'); ?></span>
                    </label>
                    <label class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-4 text-center space-y-1.5 cursor-pointer hover:border-brand-400">
                        <span class="block text-xs font-bold"><?php echo tkt_e($isId ? 'Foto Mempelai Pria' : 'Groom Portrait'); ?></span>
                        <input type="file" accept="image/jpeg,image/png,image/webp" data-wed-upload="groom" class="hidden">
                        <span class="inline-block text-[11px] font-semibold text-brand-600 dark:text-brand-400"><?php echo tkt_e($isId ? 'Pilih JPG/PNG/WebP' : 'Upload Image'); ?></span>
                    </label>
                    <label class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-4 text-center space-y-1.5 cursor-pointer hover:border-brand-400">
                        <span class="block text-xs font-bold"><?php echo tkt_e($isId ? 'Foto Mempelai Wanita' : 'Bride Portrait'); ?></span>
                        <input type="file" accept="image/jpeg,image/png,image/webp" data-wed-upload="bride" class="hidden">
                        <span class="inline-block text-[11px] font-semibold text-brand-600 dark:text-brand-400"><?php echo tkt_e($isId ? 'Pilih JPG/PNG/WebP' : 'Upload Image'); ?></span>
                    </label>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Galeri Foto' : 'Photo Gallery'); ?> (<span id="wed-gallery-count">0</span> / <span id="wed-gallery-cap"><?php echo $isPro ? '24' : '6'; ?></span>)</h3>
                        <label class="tkt-btn-secondary min-h-[36px] px-3 py-1 text-xs cursor-pointer">
                            <?php echo tkt_icon('upload', 'w-3.5 h-3.5'); ?>
                            <span><?php echo tkt_e($isId ? 'Tambah Foto' : 'Add Photo'); ?></span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" data-wed-upload="gallery" class="hidden">
                        </label>
                    </div>
                    <div id="wed-gallery-thumbs" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5"></div>
                </div>
            </div>

            <!-- TAB 5: SHARE, QR, WHATSAPP & MODERATION -->
            <div data-wed-panel="share" class="hidden space-y-5">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Tautan Undangan Live & QR Meja Resepsi' : 'Live Invitation Link & Reception QR'); ?></h3>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input id="wed-live-link-out" type="text" readonly class="tkt-input font-mono text-xs flex-1" value="">
                        <button type="button" id="wed-copy-live-btn" class="tkt-btn-secondary min-h-[40px] px-4 text-xs whitespace-nowrap"><?php echo tkt_icon('copy', 'w-3.5 h-3.5'); ?><span><?php echo tkt_e($isId ? 'Salin Link' : 'Copy Link'); ?></span></button>
                        <a id="wed-open-live-btn" href="#" target="_blank" rel="noopener noreferrer" class="tkt-btn-primary min-h-[40px] px-4 text-xs whitespace-nowrap"><?php echo tkt_icon('external-link', 'w-3.5 h-3.5'); ?><span><?php echo tkt_e($isId ? 'Buka Live' : 'Open Live'); ?></span></a>
                    </div>
                    <div class="flex flex-col sm:flex-row items-center gap-4 pt-2">
                        <canvas id="wed-qr-canvas" width="140" height="140" class="rounded-xl border border-slate-200 bg-white p-1.5 flex-shrink-0"></canvas>
                        <div class="space-y-2 text-xs text-slate-600 dark:text-slate-300">
                            <p><?php echo tkt_e($isId ? 'Cetak QR Code ini untuk kartu souvenir atau meja penerima tamu agar tamu dapat membuka undangan & Kamera Disposable dengan sekali pindai.' : 'Print this QR code for reception tables so guests can scan straight into the invitation and Disposable Camera.'); ?></p>
                            <button type="button" id="wed-dl-qr-btn" class="tkt-btn-secondary min-h-[38px] px-3.5 text-xs"><?php echo tkt_icon('download', 'w-3.5 h-3.5'); ?><span><?php echo tkt_e($isId ? 'Unduh QR PNG' : 'Download QR PNG'); ?></span></button>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Generator Daftar Tamu WhatsApp Massal' : 'Bulk WhatsApp Guest Link Generator'); ?></h3>
                    <textarea id="wed-guest-names" rows="3" class="tkt-input text-xs" placeholder="<?php echo tkt_e($isId ? "Tulis 1 nama tamu per baris:\nPak Bram\nBudi & Partner\nKeluarga Andi" : "One guest name per line:\nMr. Bram\nJohn & Partner"); ?>"></textarea>
                    <button type="button" id="wed-gen-guests-btn" class="tkt-btn-secondary min-h-[38px] px-4 text-xs"><?php echo tkt_e($isId ? 'Buat Tautan Personal (?to=)' : 'Generate Personal Links'); ?></button>
                    <div id="wed-guest-links-out" class="space-y-2 max-h-56 overflow-y-auto"></div>
                </div>

                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($isId ? 'Moderasi RSVP & Kamera Tamu' : 'RSVP & Guest Camera Moderation'); ?></h3>
                        <button type="button" id="wed-refresh-manage-btn" class="tkt-btn-secondary min-h-[34px] px-3 py-1 text-xs"><?php echo tkt_icon('refresh', 'w-3.5 h-3.5'); ?><span><?php echo tkt_e($isId ? 'Muat Ulang' : 'Refresh'); ?></span></button>
                    </div>
                    <div id="wed-manage-stats" class="grid grid-cols-3 gap-2 text-center text-xs"></div>
                    <div id="wed-manage-rsvps" class="space-y-2 max-h-48 overflow-y-auto"></div>
                    <div id="wed-manage-photos" class="grid grid-cols-3 sm:grid-cols-4 gap-2"></div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-200 dark:border-red-900/70 bg-red-50/60 dark:bg-red-950/30 p-4">
                    <p class="text-xs text-red-900 dark:text-red-200"><?php echo tkt_e($isId ? 'Ingin menghapus tautan undangan & seluruh fotonya dari server?' : 'Need to permanently remove this invitation and its photos?'); ?></p>
                    <button type="button" id="wed-delete-inv-btn" class="inline-flex items-center justify-center gap-1.5 min-h-[38px] px-3.5 rounded-xl border border-red-300 dark:border-red-800 bg-white dark:bg-slate-900 text-xs font-bold text-red-700 dark:text-red-300 hover:bg-red-100 dark:hover:bg-red-950"><?php echo tkt_icon('trash', 'w-3.5 h-3.5'); ?><span><?php echo tkt_e($isId ? 'Hapus Undangan' : 'Delete Invitation'); ?></span></button>
                </div>
            </div>
        </div>

        <!-- RIGHT: Sticky 360px Live Mobile Preview Frame -->
        <aside class="lg:sticky lg:top-20 space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"><?php echo tkt_e($isId ? 'Pratinjau Ponsel Live' : 'Live Mobile Preview'); ?></span>
                <a href="<?php echo tkt_e($pricingUrl); ?>" class="text-[11px] font-bold text-brand-600 dark:text-brand-400 hover:underline"><?php echo tkt_e($isId ? 'Upgrade Pro ->' : 'Upgrade Pro ->'); ?></a>
            </div>
            <div class="rounded-[2rem] border-[6px] border-slate-900 dark:border-slate-700 bg-slate-900 p-1 shadow-xl max-w-[360px] mx-auto w-full">
                <div id="wed-live-preview" class="rounded-[1.5rem] overflow-y-auto max-h-[540px] p-5 text-center space-y-4 transition-colors duration-200" style="background:#f8f1e5;color:#331e12">
                    <div id="prev-monogram" class="w-14 h-14 mx-auto rounded-full border-2 flex items-center justify-center font-serif text-lg font-bold" style="border-color:#c89a4b;color:#8c5823">R &amp; N</div>
                    <div class="space-y-1">
                        <p id="prev-title" class="text-[10px] font-bold uppercase tracking-[0.2em]" style="color:#8c5823">The Wedding Of</p>
                        <h3 id="prev-couple" class="text-3xl font-serif font-bold leading-tight">Raka &amp; Nadia</h3>
                        <p id="prev-sub" class="text-xs opacity-75"></p>
                    </div>
                    <div id="prev-cover-wrap" class="hidden w-40 h-48 mx-auto rounded-t-full rounded-b-2xl overflow-hidden border-2" style="border-color:#c89a4b">
                        <img id="prev-cover-img" src="" alt="Preview Cover" class="w-full h-full object-cover">
                    </div>
                    <div id="prev-event-card" class="rounded-2xl p-4 text-center space-y-1 border" style="background:#fffaf1;border-color:#e3d0b2">
                        <p id="prev-ev-label" class="text-[10px] font-bold uppercase tracking-widest" style="color:#8c5823">Akad Nikah</p>
                        <p id="prev-ev-date" class="text-sm font-bold"></p>
                        <p id="prev-ev-time" class="text-xs font-semibold" style="color:#8c5823"></p>
                        <p id="prev-ev-venue" class="text-xs font-semibold pt-1"></p>
                        <p id="prev-ev-addr" class="text-[11px] opacity-75"></p>
                    </div>
                    <blockquote id="prev-quote" class="text-xs italic opacity-80 px-2"></blockquote>
                    <div id="prev-badges" class="flex flex-wrap justify-center gap-1.5 text-[10px] font-bold"></div>
                    <div id="prev-gift-card" class="rounded-2xl p-3 border text-xs space-y-0.5" style="background:#fffaf1;border-color:#e3d0b2">
                        <p class="font-bold uppercase tracking-wider text-[10px]" style="color:#8c5823"><?php echo tkt_e($isId ? 'Tanda Kasih' : 'Digital Gift'); ?></p>
                        <p id="prev-gift-text" class="font-mono font-bold text-[11px]"></p>
                    </div>
                    <p id="prev-brand" class="text-[10px] opacity-60 pt-2">Dibuat dengan TeknoTools</p>
                </div>
            </div>
        </aside>
    </div>

    <!-- Server App Privacy Disclosure -->
    <div class="rounded-2xl border border-sky-200 dark:border-sky-900/80 bg-sky-50/70 dark:bg-sky-950/30 p-4 flex items-start gap-3">
        <span class="text-sky-700 dark:text-sky-300 flex-shrink-0 mt-0.5">
            <?php echo tkt_icon('info', 'w-4 h-4'); ?>
        </span>
        <p class="text-xs sm:text-sm text-sky-950 dark:text-sky-100 leading-relaxed">
            <strong><?php echo tkt_e($isId ? 'Privasi Undangan Digital:' : 'Wedding Invitation Privacy:'); ?></strong>
            <?php if ($isId): ?>
                Draf suntingan tersimpan lokal di browser. Saat diterbitkan, undangan &amp; foto WebP disimpan di <code class="font-mono text-xs">/teknotools/u/&lt;slug&gt;/</code> dengan header <code class="font-mono text-xs">noindex, nofollow</code> dan <strong>bebas iklan AdSense</strong>. Lihat <a href="<?php echo tkt_e($privacyUrl); ?>" class="font-bold underline hover:text-sky-700 dark:hover:text-white">Kebijakan Privasi</a>.
            <?php else: ?>
                Editing drafts stay in your browser. Published invites &amp; WebP photos under <code class="font-mono text-xs">/teknotools/u/&lt;slug&gt;/</code> send <code class="font-mono text-xs">noindex, nofollow</code> headers and load <strong>zero AdSense ads</strong>. See our <a href="<?php echo tkt_e($privacyUrl); ?>" class="font-bold underline hover:text-sky-700 dark:hover:text-white">Privacy Policy</a>.
            <?php endif; ?>
        </p>
    </div>
</div>
