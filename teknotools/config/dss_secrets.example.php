<?php
/**
 * TeknoTools — AI PR & KOL DSS Secret Configuration Template (PHP 8.3-strict)
 *
 * Salin file ini menjadi config/dss_secrets.php pada mesin lokal dan server cPanel
 * (/public_html/teknotools/config/dss_secrets.php). Jangan pernah meng-commit
 * file config/dss_secrets.php yang berisi kredensial produksi ke Git.
 */

declare(strict_types=1);

define('TKT_DSS_BACKEND_URL', 'https://your-cloud-run-backend.a.run.app');
define('TKT_DSS_BACKEND_KEY', 'CHANGE_ME_WITH_DSS_BACKEND_API_KEY');
