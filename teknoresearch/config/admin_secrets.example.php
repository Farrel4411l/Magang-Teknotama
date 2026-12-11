<?php
/**
 * TeknoResearch — Production First-Run Admin Activation Secrets (TEMPLATE)
 *
 * PETUNJUK PRODUKSI (Zero Blast Radius — terisolasi di /teknoresearch/):
 * 1. Salin file ini di server cPanel menjadi: config/admin_secrets.php
 *    (File admin_secrets.php diabaikan oleh .gitignore dan diblokir HTTP 403 oleh .htaccess).
 * 2. Ganti 'setup_secret_key' dengan string acak minimal 32 karakter sebelum membuka /teknoresearch/admin/.
 * 3. JANGAN pernah meng-commit config/admin_secrets.php ke Git atau memasukkannya ke Deployment Manifest!
 */

declare(strict_types=1);

return [
    'setup_secret_key' => 'CHANGE_ME_GENERATE_AT_LEAST_32_RANDOM_CHARACTERS_HERE',
];
