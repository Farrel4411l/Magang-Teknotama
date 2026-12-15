<?php
declare(strict_types=1);

$isId = ($lang ?? 'id') === 'id';
$t = $isId ? [
    'reg_title'    => 'Ambil Nomor Antrean Pasien',
    'name_label'   => 'Nama Pasien',
    'poli_label'   => 'Pilih Poliklinik',
    'reg_btn'      => 'Ambil Tiket Antrean',
    'disp_title'   => 'Layar Pemanggilan & Loket Poli',
    'wait_title'   => 'Daftar Tunggu Pasien',
    'call_btn'     => 'Panggil Berikutnya',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Data demo antrean poliklinik dikirim ke /teknotools/api/hospital-queue.php tanpa rekam medis.',
    'privacy_link' => 'Kebijakan Privasi',
] : [
    'reg_title'    => 'Get Patient Queue Ticket',
    'name_label'   => 'Patient Name',
    'poli_label'   => 'Select Polyclinic',
    'reg_btn'      => 'Issue Queue Ticket',
    'disp_title'   => 'Polyclinic Counter Display',
    'wait_title'   => 'Waiting Patients',
    'call_btn'     => 'Call Next',
    'notice_title' => 'Live API Notice:',
    'notice_body'  => 'Demo polyclinic queue entries are sent to /teknotools/api/hospital-queue.php with no medical records.',
    'privacy_link' => 'Privacy Policy',
];
?>
<div id="tkt-hosp-queue-tool" data-lang="<?php echo tkt_e($lang ?? 'id'); ?>" class="space-y-6">
    <div id="hosp-alert" role="alert" class="hidden rounded-xl border px-4 py-3 text-xs sm:text-sm font-semibold"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['reg_title']); ?></h2>
            <form id="hosp-reg-form" class="space-y-4">
                <div>
                    <label for="hosp-patient-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['name_label']); ?></label>
                    <input id="hosp-patient-name" type="text" maxlength="45" required placeholder="<?php echo tkt_e($isId ? 'Contoh: Delfin' : 'e.g. Delfin'); ?>" class="tkt-input min-h-[44px]">
                </div>
                <div>
                    <label for="hosp-poli-select" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5"><?php echo tkt_e($t['poli_label']); ?></label>
                    <select id="hosp-poli-select" class="tkt-input min-h-[44px]">
                        <option value="umum"><?php echo tkt_e($isId ? 'Poli Umum (A)' : 'General Clinic (A)'); ?></option>
                        <option value="gigi"><?php echo tkt_e($isId ? 'Poli Gigi (B)' : 'Dental Clinic (B)'); ?></option>
                        <option value="anak"><?php echo tkt_e($isId ? 'Poli Anak (C)' : 'Pediatric Clinic (C)'); ?></option>
                    </select>
                </div>
                <button type="submit" id="hosp-reg-btn" class="tkt-btn-primary w-full"><?php echo tkt_e($t['reg_btn']); ?></button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-tech-dark/70 p-5 space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white"><?php echo tkt_e($t['disp_title']); ?></h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <?php foreach (['umum' => 'Poli Umum (A)', 'gigi' => 'Poli Gigi (B)', 'anak' => 'Poli Anak (C)'] as $pKey => $pLabel): ?>
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-tech-card p-3 space-y-2">
                    <div class="text-xs font-bold text-slate-500 dark:text-slate-400"><?php echo tkt_e($pLabel); ?></div>
                    <div id="hosp-serving-<?php echo tkt_e($pKey); ?>" class="text-xl font-extrabold font-mono text-slate-900 dark:text-white">-</div>
                    <button type="button" data-hosp-call="<?php echo tkt_e($pKey); ?>" class="w-full py-1.5 px-2 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold hover:opacity-90"><?php echo tkt_e($t['call_btn']); ?></button>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2"><?php echo tkt_e($t['wait_title']); ?></h3>
                <ul id="hosp-waiting-list" class="space-y-1.5 text-xs"></ul>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-amber-500/30 bg-amber-50/70 dark:bg-amber-950/20 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
        <strong><?php echo tkt_e($t['notice_title']); ?></strong>
        <?php echo tkt_e($t['notice_body']); ?>
        <a href="<?php echo tkt_e(tkt_url($lang ?? 'id', tkt_trust_slug($lang ?? 'id', 'privacy-policy'))); ?>" class="font-bold underline ml-1"><?php echo tkt_e($t['privacy_link']); ?></a>
    </div>
</div>
