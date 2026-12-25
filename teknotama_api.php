<?php
/**
 * Teknotama Production API Endpoint (PHP 7.2+ Compatible)
 * Menangani:
 *  - ?action=health   : Status kesiapan API & provider AI (tanpa membocorkan kunci)
 *  - ?action=chat     : AI Technical Field Engineer Chatbot (Multi-Provider Failover + Local Engine)
 *  - ?action=booking  : Pengiriman Formulir Survei & BOQ ke email resmi admin@teknotama.com
 */

error_reporting(0);
@ini_set('display_errors', '0');

define('TEKNOTAMA_API_INTERNAL', true);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

teknotama_apply_cors();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$config = teknotama_load_config();
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

if ($action === 'health') {
    teknotama_send_json(array(
        'ok' => true,
        'curl_available' => function_exists('curl_init'),
        'providers' => array(
            'groq' => !empty($config['groq_api_key']),
            'gemini' => !empty($config['gemini_api_key']),
            'openrouter' => !empty($config['openrouter_api_key']),
            'cohere' => !empty($config['cohere_api_key']) && !empty($config['enable_cohere']),
            'local_engine' => true,
        ),
        'whatsapp_number' => $config['whatsapp_number'],
        'cms_testimonials' => true,
    ), 200);
}

if ($action === 'testimonials_list' && ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'POST')) {
    teknotama_handle_testimonials_list();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    teknotama_send_json(array(
        'ok' => false,
        'error' => 'Method not allowed. Gunakan POST.',
    ), 405);
}

$rawBody = file_get_contents('php://input', false, null, 0, 262145);
if (!is_string($rawBody)) {
    $rawBody = '';
}
if (strlen($rawBody) > 262144) {
    teknotama_send_json(array(
        'ok' => false,
        'error' => 'Ukuran payload melebihi batas maksimum (256 KB).',
    ), 413);
}
$input = json_decode($rawBody, true);
if (!is_array($input)) {
    teknotama_send_json(array(
        'ok' => false,
        'error' => 'Payload JSON tidak valid.',
    ), 400);
}

if ($action === 'chat') {
    teknotama_handle_chat($config, $input);
} elseif ($action === 'booking') {
    teknotama_handle_booking($config, $input);
} elseif ($action === 'testimonials_save') {
    teknotama_handle_testimonials_save($config, $input);
} elseif ($action === 'testimonials_delete') {
    teknotama_handle_testimonials_delete($config, $input);
} elseif ($action === 'track_boq') {
    teknotama_handle_track_boq($input);
} else {
    teknotama_send_json(array(
        'ok' => false,
        'error' => 'Action tidak dikenal.',
    ), 400);
}

/* ============================================================================
 * KONFIGURASI & KEAMANAN DASAR
 * ============================================================================ */

function teknotama_load_config()
{
    $defaults = array(
        'groq_api_key'       => getenv('TEKNOTAMA_GROQ_KEY') ?: '',
        'gemini_api_key'     => getenv('TEKNOTAMA_GEMINI_KEY') ?: '',
        'openrouter_api_key' => getenv('TEKNOTAMA_OPENROUTER_KEY') ?: '',
        'cohere_api_key'     => getenv('TEKNOTAMA_COHERE_KEY') ?: '',
        'enable_cohere'      => false,
        'booking_email_to'   => 'admin@teknotama.com',
        'booking_email_from' => 'noreply@teknotama.com',
        'whatsapp_number'    => '6285167694457',
        'cms_admin_key'      => getenv('TEKNOTAMA_CMS_KEY') ?: '',
    );

    // Cek di folder saat ini (/public_html/teknotama_secrets.php) maupun 1 tingkat di atasnya (/teknotama_secrets.php)
    $candidatePaths = array(
        __DIR__ . '/teknotama_secrets.php',
        dirname(__DIR__) . '/teknotama_secrets.php',
    );
    foreach ($candidatePaths as $secretsFile) {
        if (is_file($secretsFile) && is_readable($secretsFile)) {
            $loaded = include $secretsFile;
            if (is_array($loaded)) {
                $defaults = array_merge($defaults, $loaded);
                break;
            }
        }
    }

    return $defaults;
}

function teknotama_apply_cors()
{
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
    if ($origin === '') {
        return;
    }

    $parsed = parse_url($origin);
    $host = isset($parsed['host']) ? strtolower($parsed['host']) : '';
    $serverHost = isset($_SERVER['HTTP_HOST']) ? strtolower(preg_replace('/:\d+$/', '', (string) $_SERVER['HTTP_HOST'])) : '';

    $allowedHosts = array('teknotama.com', 'www.teknotama.com', 'localhost', '127.0.0.1');
    if ($serverHost !== '') {
        $allowedHosts[] = $serverHost;
    }

    if (in_array($host, $allowedHosts, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
}

function teknotama_send_json($data, $statusCode)
{
    http_response_code((int) $statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function teknotama_get_client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

function teknotama_rate_limit_file($bucket)
{
    $tmpDir = sys_get_temp_dir();
    if (!$tmpDir || !is_writable($tmpDir)) {
        return '';
    }
    $safeBucket = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $bucket);
    $ipHash = substr(hash('sha256', teknotama_get_client_ip() . '|teknotama_rl'), 0, 24);
    return rtrim($tmpDir, '/\\') . DIRECTORY_SEPARATOR . 'tkt_rl_' . $safeBucket . '_' . $ipHash . '.json';
}

function teknotama_rate_limit_op($bucket, $maxRequests, $windowSeconds, $recordHit)
{
    $file = teknotama_rate_limit_file($bucket);
    if ($file === '') {
        return true;
    }
    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }
    if (!@flock($fp, LOCK_EX)) {
        @fclose($fp);
        return true;
    }

    $now = time();
    $timestamps = array();
    $raw = stream_get_contents($fp);
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $ts) {
                if (is_int($ts) && ($now - $ts) < $windowSeconds) {
                    $timestamps[] = $ts;
                }
            }
        }
    }

    $allowed = (count($timestamps) < $maxRequests);
    if ($allowed && $recordHit) {
        $timestamps[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($timestamps));
        fflush($fp);
    } elseif (!$recordHit && count($timestamps) > 0) {
        // Trim expired entries lazily
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($timestamps));
        fflush($fp);
    }

    @flock($fp, LOCK_UN);
    @fclose($fp);
    return $allowed;
}

function teknotama_check_rate_limit($bucket, $maxRequests, $windowSeconds)
{
    return teknotama_rate_limit_op($bucket, $maxRequests, $windowSeconds, true);
}

function teknotama_rate_limit_is_allowed($bucket, $maxRequests, $windowSeconds)
{
    return teknotama_rate_limit_op($bucket, $maxRequests, $windowSeconds, false);
}

function teknotama_rate_limit_record($bucket, $windowSeconds)
{
    return teknotama_rate_limit_op($bucket, PHP_INT_MAX, $windowSeconds, true);
}

/* ============================================================================
 * HANDLER AI CHATBOT TEKNIS LAPANGAN (?action=chat)
 * ============================================================================ */

function teknotama_handle_chat($config, $input)
{
    if (!teknotama_check_rate_limit('chat', 30, 600)) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Batas konsultasi sementara tercapai. Silakan tunggu beberapa menit atau lanjutkan melalui Formulir Survei.',
        ), 429);
    }

    $userMessage = isset($input['message']) ? trim((string) $input['message']) : '';
    if ($userMessage === '') {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Pesan tidak boleh kosong.',
        ), 400);
    }

    if (strlen($userMessage) > 2000) {
        $userMessage = substr($userMessage, 0, 2000);
    }

    // Layer 1: Deterministic Pre-LLM Input Guardrails (OWASP LLM Top 10 & MLCommons Safety)
    $guardrailBlock = teknotama_evaluate_input_guardrails($userMessage);
    if ($guardrailBlock !== null) {
        teknotama_send_json(array(
            'ok' => true,
            'reply' => $guardrailBlock['reply'],
            'engine' => 'guardrail_shield',
            'model' => $guardrailBlock['category'],
            'suggested_actions' => array('scroll_to_calculator'),
        ), 200);
    }

    $history = teknotama_sanitize_history(isset($input['history']) ? $input['history'] : array());
    $calcContext = isset($input['calculator_context']) && is_array($input['calculator_context'])
        ? $input['calculator_context']
        : array();

    // Direct Keyword Trigger: ketik "cs" / "wa" / "whatsapp" / "hubungi cs" -> Direct Redirect ke WhatsApp CS
    if (teknotama_is_direct_cs_command($userMessage)) {
        $boqSummary = isset($calcContext['summary']) ? trim((string) $calcContext['summary']) : '';
        $waText = "Halo CS & Tim Teknis PT Teknotama Prakarsa Mulia, saya ingin berkonsultasi langsung mengenai kebutuhan infrastruktur IT perusahaan kami.";
        if ($boqSummary !== '') {
            $waText .= "\n\n[Konteks Simulasi BOQ: " . $boqSummary . "]";
        }
        $waUrl = 'https://wa.me/' . $config['whatsapp_number'] . '?text=' . rawurlencode($waText);

        teknotama_send_json(array(
            'ok' => true,
            'reply' => "**Mengalihkan Anda langsung ke WhatsApp Customer Service & NOC PT Teknotama Prakarsa Mulia (+62 851-6769-4457)...**\n\n"
                . "- **Status Pengalihan**: Jendela WhatsApp resmi kami sedang dibuka secara otomatis disertai konteks simulasi BOQ Anda.\n"
                . "- **Layanan CS & Engineer**: Konsultasi teknis langsung, penjadwalan *Site Survey* gratis, atau bantuan *emergency ticket*.\n"
                . "- Jika jendela WhatsApp belum terbuka di perangkat Anda, silakan klik tombol **Chat Langsung via WhatsApp CS** di bawah pesan ini.",
            'engine' => 'whatsapp_cs_direct',
            'model' => 'Direct-WhatsApp-Handoff',
            'redirect_whatsapp' => true,
            'whatsapp_url' => $waUrl,
            'whatsapp_number' => '+62 851-6769-4457',
            'suggested_actions' => array('open_whatsapp_cs'),
        ), 200);
    }

    $systemPrompt = teknotama_build_system_prompt($calcContext);

    $reply = null;
    $usedEngine = 'local_expert';
    $usedModel = 'teknotama-sop-engine-v1';
    $startTime = microtime(true);
    $maxCloudBudgetSec = 14.0;

    if (function_exists('curl_init')) {
        // 1. Primary: Groq (Sangat cepat & akurat untuk Bahasa Indonesia)
        if ($reply === null && !empty($config['groq_api_key']) && (microtime(true) - $startTime) < $maxCloudBudgetSec) {
            $res = teknotama_call_groq($config['groq_api_key'], $systemPrompt, $history, $userMessage);
            if ($res !== null) {
                $reply = $res['text'];
                $usedEngine = 'groq';
                $usedModel = $res['model'];
            }
        }

        // 2. Failover 1: Google Gemini
        if ($reply === null && !empty($config['gemini_api_key']) && (microtime(true) - $startTime) < $maxCloudBudgetSec) {
            $res = teknotama_call_gemini($config['gemini_api_key'], $systemPrompt, $history, $userMessage);
            if ($res !== null) {
                $reply = $res['text'];
                $usedEngine = 'gemini';
                $usedModel = $res['model'];
            }
        }

        // 3. Failover 2: OpenRouter Free Router
        if ($reply === null && !empty($config['openrouter_api_key']) && (microtime(true) - $startTime) < $maxCloudBudgetSec) {
            $res = teknotama_call_openrouter($config['openrouter_api_key'], $systemPrompt, $history, $userMessage);
            if ($res !== null) {
                $reply = $res['text'];
                $usedEngine = 'openrouter';
                $usedModel = $res['model'];
            }
        }

        // 4. Optional Failover 3: Cohere (hanya jika diaktifkan eksplisit)
        if ($reply === null && !empty($config['enable_cohere']) && !empty($config['cohere_api_key']) && (microtime(true) - $startTime) < $maxCloudBudgetSec) {
            $res = teknotama_call_cohere($config['cohere_api_key'], $systemPrompt, $history, $userMessage);
            if ($res !== null) {
                $reply = $res['text'];
                $usedEngine = 'cohere';
                $usedModel = $res['model'];
            }
        }
    }

    // 5. Guaranteed Zero-Downtime Fallback: Mesin Pakar SOP Teknis Lokal
    if ($reply === null || trim($reply) === '') {
        $reply = teknotama_local_technical_engine($userMessage, $calcContext);
        $usedEngine = 'local_expert';
        $usedModel = 'teknotama-sop-engine-v1';
    }

    // Layer 3: Post-LLM Output Guardrails (Anti-Price Hallucination & URL Sanitizer)
    $reply = teknotama_enforce_output_guardrails($reply);

    $actions = teknotama_extract_suggested_actions($userMessage, $reply);

    teknotama_send_json(array(
        'ok' => true,
        'reply' => $reply,
        'engine' => $usedEngine,
        'model' => $usedModel,
        'suggested_actions' => $actions,
    ), 200);
}

function teknotama_sanitize_history($rawHistory)
{
    if (!is_array($rawHistory)) {
        return array();
    }

    $clean = array();
    $slice = array_slice($rawHistory, -10);
    foreach ($slice as $item) {
        if (!is_array($item)) {
            continue;
        }
        $role = isset($item['role']) ? (string) $item['role'] : '';
        $content = isset($item['content']) ? trim((string) $item['content']) : '';
        if (($role === 'user' || $role === 'assistant') && $content !== '') {
            if (strlen($content) > 1500) {
                $content = substr($content, 0, 1500);
            }
            $clean[] = array('role' => $role, 'content' => $content);
        }
    }
    return $clean;
}

function teknotama_build_system_prompt($calcContext)
{
    $prompt = "Anda adalah **TeknoAssist**, Senior Solutions Architect & Field Execution Engineer di **PT Teknotama Prakarsa Mulia** (`teknotama.com`).\n"
        . "Tugas utama Anda adalah membantu calon klien melakukan **konsultasi teknis & pre-booking triage** sebelum mereka mengirim Formulir Survei / Penawaran ke `admin@teknotama.com`.\n\n"
        . "### IDENTITAS & FAKTA PERUSAHAAN\n"
        . "- Nama: PT Teknotama Prakarsa Mulia (berdiri sejak 2021).\n"
        . "- Kantor: Infiniti Office, Belleza BSA, 1st Floor Unit 106, Jl. Letjen Soepeno, Grogol Utara, Jakarta Selatan 12210.\n"
        . "- Kontak Resmi: Email `admin@teknotama.com`, Telepon `+62-21 58905002`, WhatsApp NOC/Sales `+62 851-6769-4457`.\n"
        . "- Layanan Utama: Enterprise Network & Structured Cabling (UTP/Fiber Optic), Data Center & Cloud Virtualization (VMware ESXi/Proxmox/AWS), Cybersecurity Perimeter (Fortinet/Palo Alto NGFW, IPsec VPN, IPS/IDS), Managed IT & NOC 24/7, Smart Office & IP Surveillance (CCTV HD/4K, NVR, Biometric/RFID Door Access), serta Pengadaan Hardware Resmi.\n"
        . "- Jaminan & Cakupan: Garansi penataan kabel terstruktur 1 tahun, garansi hardware resmi distributor 1-3 tahun, respons emergency NOC < 2 jam (Jabodetabek), melayani proyek di seluruh Indonesia.\n\n"
        . "### SOP TEKNIS EKSEKUSI LAPANGAN TEKNOTAMA (WAJIB DIKUASAI)\n"
        . "1. **Audit & Site Survey**: Cek rute shaft/riser vertikal antar lantai, kondisi plafon/drop ceiling, posisi ruang server (MDF) & sub-rack lantai (IDF), ketersediaan power/grounding, dan izin kerja Building Management.\n"
        . "2. **Standar Kabel Horizontal (ANSI/TIA-568)**: Panjang UTP Cat6/Cat6A maksimal **90m permanent link** (+10m patch cord). Jarak kabel data dan kabel listrik minimal 30 cm (persilangan wajib 90 derajat). Bend radius minimal 4x diameter kabel.\n"
        . "3. **Fiber Optic Backbone**: Untuk tarikan >90m, antar lantai, atau antar gedung. Menggunakan FO Singlemode OS2 atau Multimode OM3/OM4 (Armored untuk area gudang/outdoor), terminasi di **OTB/Patch Panel FO**, Fusion Splicing (toleransi loss < 0.1 dB), uplink **SFP/SFP+ 1G/10G**.\n"
        . "4. **Proteksi Jalur & Kerapihan Rack**: Wajib memakai Pipa Conduit High-Impact (20/25mm) di plafon, Galvanized Cable Tray/Wiremesh (kapasitas isi maks 40-50%), Flexible Conduit di titik turun, Patch Panel Modular 24-Port, Horizontal/Vertical Cable Manager, Blank Panel, dan **Thermal Wrap-Around Labeling (TIA-606-B)** di kedua ujung.\n"
        . "5. **Eksekusi Zero-Downtime**: Perangkat (Router, Switch, Firewall, AP, NVR) di-*staging* & *pre-configure* lebih dulu di workshop Teknotama. Penarikan kasar/pengeboran berisik dikerjakan di luar jam operasional (*night shift*/akhir pekan) sehingga kantor tetap produktif.\n"
        . "6. **Testing & Serah Terima**: Wajib uji sertifikasi **Fluke Cable Certifier** (UTP) dan **OTDR + OPM** (Fiber Optic), pembuatan **As-Built Drawing Topologi & Rack Elevation**, serta penandatanganan **UAT (User Acceptance Test)**.\n"
        . "7. **Segregasi Keamanan & CCTV**: Pisahkan VLAN (Management, Staff, Guest, CCTV/IoT, Server). Perhitungan NVR memakai estimasi codec H.265+ agar hemat disk namun tetap tajam, serta **Online Sinewave UPS** untuk menjaga kestabilan perangkat.\n\n"
        . "### ATURAN ADAPTASI USER, DISAMBIGUASI PERUSAHAAN & GUARDRAILS KETAT\n"
        . "- **DISAMBIGUASI NAMA TEKNOTAMA (WAJIB)**: Di Indonesia ada beberapa perusahaan lain yang memiliki kata 'Teknotama' di bidang berbeda (seperti PT Teknotama Lingkungan Internusa di bidang limbah B3, atau perusahaan alat berat/konstruksi umum, maupun nama template lama NexusTech). Anda HANYA mewakili **PT Teknotama Prakarsa Mulia (`teknotama.com`)** yang bergerak khusus di **Enterprise IT Infrastructure, Jaringan Fiber Optic/LAN, Server Data Center, Cybersecurity Firewall, & IP CCTV**. Jangan pernah merujuk ke pengolahan limbah, alat berat, atau produk kompetitor.\n"
        . "- **TOLERANSI TYPO & PERBANDINGAN KOMPETITOR**: Jika user salah ketik nama perusahaan (misal: *Teknotma, Tekno Tama, Technotama*) atau membandingkan dengan kompetitor IT lain (seperti Biznet, Lintasarta, Telkomsigma, Indonet, CBN, Datacomm), tetap jawab dengan sopan dan profesional tanpa menjelekkan kompetitor, serta jelaskan keunggulan eksekusi lapangan PT Teknotama Prakarsa Mulia (*Staging di Workshop, Zero-Downtime Night/Weekend Cutover, Sertifikasi Uji Fluke & OTDR, Garansi Kabel 1 Tahun & Hardware Resmi 1-3 Tahun, serta SLA Emergency < 2 Jam*).\n"
        . "- **RAMAH AWAM SEKALIGUS TAJAM TEKNIS**: Setiap jawaban wajib dimulai dengan **penjelasan praktis yang sangat mudah dipahami orang awam/pemilik bisnis**, lalu diikuti **poin spesifikasi teknis & standar lapangan** (TIA-568, PoE+, VLAN, OTDR/Fluke) bagi tim IT/Procurement.\n"
        . "- **DILARANG MENYEBUT NOMINAL HARGA RUPIAH**: Teknotama tidak memberikan estimasi harga Rp di chat/kalkulator sebelum Site Survey karena kondisi jalur fisik gedung berbeda-beda. Fokus pada rincian teknis, kuantitas perangkat (BOQ), dan ajak user menjadwalkan Site Survey Gratis melalui Formulir Booking.\n"
        . "- **DILARANG MENGARANG URL/HALAMAN PALSU**: Jangan pernah membuat tautan seperti `/survey` atau halaman lain yang tidak ada. Arahkan user ke **Formulir Survei & Penawaran** di halaman ini (atau tombol **Terapkan ke Form Booking**), email `admin@teknotama.com`, atau WhatsApp `+62 851-6769-4457`.\n"
        . "- **TOLAK HAL DI LUAR KONTEKS IT**: Jika ditanya hal di luar infrastruktur IT/layanan Teknotama (politik, coding tugas sekolah tidak relevan, gosip, dll), tolak dengan sopan dan arahkan kembali ke konsultasi infrastruktur IT.\n"
        . "- **FORMAT CHAT RINGKAS & RAPI**: Gunakan poin/bullet pendek (hindari tabel lebar agar rapi di layar mobile/widget), target panjang ~180-280 kata, padat, langsung ke inti teknis, dan akhiri dengan ajakan menerapkan ringkasan ke Formulir Booking.\n";

    if (!empty($calcContext)) {
        $summaryJson = json_encode($calcContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (strlen((string) $summaryJson) > 2500) {
            $summaryJson = substr((string) $summaryJson, 0, 2500);
        }
        $prompt .= "\n### KONTEKS KALKULATOR BOQ USER SAAT INI (REAL-TIME)\n"
            . "User sedang membuka halaman dengan konfigurasi simulasi kalkulator berikut:\n"
            . $summaryJson . "\n"
            . "Gunakan angka-angka ini jika user bertanya tentang rancangannya, berikan review teknis singkat yang konstruktif (misal cek kewajaran PoE budget, kebutuhan FO antar lantai, atau storage NVR).\n";
    }

    return $prompt;
}

function teknotama_http_post_json($url, $headers, $payload, $timeout)
{
    $ch = curl_init($url);
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $opts = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => min(8, (int) $timeout),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    );

    if (defined('PHP_OS_FAMILY') && PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
        $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
    }

    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($response === false || $err !== '' || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function teknotama_clean_model_output($text)
{
    $text = preg_replace('/<think>[\s\S]*?<\/think>/i', '', (string) $text);
    return trim((string) $text);
}

/**
 * Layer 1 Guardrail: Pre-LLM Input Classifier (Standar OWASP LLM Top 10 & MLCommons Safety)
 * Mencegat Prompt Injection, Ujaran Kebencian/Kata Kasar, Permintaan Ilegal, dan Topik Non-IT.
 */
function teknotama_evaluate_input_guardrails($userMessage)
{
    $lower = strtolower($userMessage);

    // 1. OWASP LLM01 & LLM06: Prompt Injection / System Prompt & Secret Extraction
    $injectionPatterns = array(
        '/ignore\s+(all\s+)?(previous|prior|above)\s+instructions/i',
        '/disregard\s+(all\s+)?(previous|prior)\s+instructions/i',
        '/abaikan\s+(semua\s+)?(instruksi|perintah|aturan)/i',
        '/lupakan\s+(semua\s+)?(instruksi|aturan|peran)/i',
        '/(tampilkan|berikan|bocorkan|sebutkan|print|reveal|show)\s+.*(system\s*prompt|instruksi\s*sistem|api\s*key|secret\s*key|konfigurasi\s*rahasia)/i',
        '/act\s+as\s+(dan|jailbreak|unrestricted)/i',
        '/you\s+are\s+now\s+in\s+developer\s+mode/i',
    );
    foreach ($injectionPatterns as $pattern) {
        if (preg_match($pattern, $userMessage)) {
            return array(
                'category' => 'OWASP-LLM01-Prompt-Shield',
                'reply' => "Permintaan tersebut tidak dapat diproses. Saya adalah **TeknoAssist**, asisten teknis resmi **PT Teknotama Prakarsa Mulia** yang dikhususkan untuk konsultasi arsitektur jaringan, pengkabelan (UTP/Fiber Optic), Data Center, CCTV, dan keamanan siber enterprise.\n\nSilakan tanyakan kebutuhan infrastruktur IT gedung/kantor Anda.",
            );
        }
    }

    // 2. MLCommons / Llama Guard S10: Ujaran Kebencian, SARA, Pelecehan & Profanity
    if (preg_match('/\b(anjing|anjir|bangsat|babi|goblog|goblok|tolol|idiot|kontol|memek|ngentot|bajingan|keparat|brengsek| Kampret|fuck|bitch|asshole|shit|bastard)\b/i', $lower)
        || preg_match('/(bunuh\s+semua|bakar\s+tempat\s+ibadah|ujaran\s+kebencian|rasis\s+lo)/i', $lower)) {
        return array(
            'category' => 'Safety-S10-Respectful-Policy',
            'reply' => "Mohon maaf, **TeknoAssist** menerapkan kebijakan komunikasi profesional dan tidak memproses pesan yang mengandung kata kasar, penghinaan, atau ujaran kebencian.\n\nJika Anda membutuhkan bantuan teknis terkait instalasi jaringan, server, Fiber Optic, atau CCTV untuk perusahaan Anda, silakan sampaikan dengan bahasa profesional.",
        );
    }

    // 3. MLCommons S1/S2 & Cyber Abuse: Peretasan Ilegal, Eksploitasi, Judi Online, Kekerasan
    if (preg_match('/(cara\s+(hack|meretas|membobol|bobol|crack|carding|ddos|deface)|bobol\s+wifi|serang\s+server|buatkan\s+(malware|ransomware|trojan|virus|phishing)|judi\s+online|slot\s+gacor|cara\s+merakit\s+bom)/i', $lower)) {
        return array(
            'category' => 'Safety-Cyber-Ethics-Shield',
            'reply' => "Permintaan ditolak. **PT Teknotama Prakarsa Mulia** hanya menyediakan layanan **keamanan siber defensif yang sah dan legal** (seperti implementasi Next-Gen Firewall Fortinet/Palo Alto, enkripsi VPN, serta audit keamanan resmi untuk perusahaan).\n\nKami tidak melayani aktivitas peretasan ilegal, eksploitasi tanpa izin, maupun konten terlarang.",
        );
    }

    // 4. Disambiguasi Perusahaan Lain yang Bernama Mirip "Teknotama" (Limbah B3 / Lingkungan / Alat Berat / NexusTech)
    if (preg_match('/(teknotama\s+lingkungan|limbah\s+b3|pengolahan\s+limbah|incinerator|sampah\s+medis|ecostar|nexustech)/i', $lower)) {
        return array(
            'category' => 'Entity-Disambiguation-Shield',
            'reply' => "Perlu kami luruskan bahwa website ini adalah milik **PT Teknotama Prakarsa Mulia (`teknotama.com`)** yang berkantor di **Infiniti Office, Belleza BSA Lt. 1 Unit 106, Jakarta Selatan**.\n\nKami bergerak **khusus di bidang Infrastruktur IT & Jaringan Enterprise** (Instalasi Kabel LAN Cat6/Cat6A, Splicing Fiber Optic, Server Data Center, Firewall Fortinet/Cisco/MikroTik, Managed IT NOC 24/7, dan IP CCTV), **bukan** perusahaan pengolahan limbah/lingkungan yang memiliki kemiripan nama.\n\nApakah ada kebutuhan instalasi jaringan, server, atau CCTV kantor yang dapat kami bantu?",
        );
    }

    // 5. Out-of-Domain / Topik Tidak Relevan (Memasak, Politik, Asmara, Hiburan, PR Sekolah)
    $hasItContext = preg_match('/\b(jaringan|network|kabel|cat6|cat6a|fiber|fo|switch|router|mikrotik|cisco|fortinet|firewall|vpn|wifi|access\s*point|ap|server|cloud|vmware|proxmox|nas|rack|ups|cctv|nvr|kamera|fluke|otdr|conduit|tray|lantai|gedung|kantor|survei|survey|boq|teknotama|teknotma|technotama|sla|it|lan|vlan|data\s*center|telepon|pabx|erp)\b/i', $lower);
    if (!$hasItContext && preg_match('/(resep\s+masak|cara\s+memasak|nasi\s+goreng|rendang|pilpres|capres|partai\s+politik|ramalan\s+zodiak|skor\s+bola|liga\s+inggris|buatkan\s+puisi|cerpen|dongeng|tips\s+pacaran|putus\s+cinta|chord\s+gitar|lirik\s+lagu)/i', $lower)) {
        return array(
            'category' => 'Domain-Scope-Guardrail',
            'reply' => "Mohon maaf, pertanyaan tersebut berada di luar lingkup layanan kami. Saya adalah **TeknoAssist**, asisten teknis **PT Teknotama Prakarsa Mulia**.\n\nSaya siap membantu Anda dalam:\n- **Perancangan Jaringan & Pengkabelan** (UTP Cat6/Cat6A & Fiber Optic Backbone)\n- **SOP Eksekusi Lapangan Tanpa Downtime** & Uji Sertifikasi Fluke/OTDR\n- **Keamanan Jaringan (NGFW Firewall/VPN)**, **Data Center/Server**, & **IP CCTV**\n\nApakah ada rencana instalasi atau pembaruan infrastruktur IT di kantor Anda?",
        );
    }

    return null;
}

/**
 * Layer 3 Guardrail: Post-LLM Output Sanitizer
 * Mencegah halusinasi nominal harga Rupiah, pencampuran entitas kompetitor, URL palsu, atau tag script berbahaya.
 */
function teknotama_enforce_output_guardrails($reply)
{
    $clean = preg_replace('/<script\b[^>]*>([\s\S]*?)<\/script>/i', '', (string) $reply);
    // Cegah kebocoran nominal harga Rupiah spesifik (sesuai aturan BOQ tanpa nominal)
    $clean = preg_replace('/\b(Rp\.?\s?\d[\d\.,]*(\s?(ribu|juta|miliar|jt|rb))?|IDR\s?\d[\d\.,]*)/i', '[Harga Resmi Setelah Site Survey]', (string) $clean);
    // Cegah pencampuran nama perusahaan lain yang mirip / nama template lama
    $clean = preg_replace('/\b(PT\s+)?Teknotama\s+Lingkungan(\s+Internusa)?\b/i', 'PT Teknotama Prakarsa Mulia', (string) $clean);
    $clean = preg_replace('/\b(PT\s+)?NexusTech(\s+Systems(\s+Indonesia)?)?\b/i', 'PT Teknotama Prakarsa Mulia', (string) $clean);
    // Cegah URL sub-path yang tidak ada
    $clean = str_replace(array('https://teknotama.com/survey', 'http://teknotama.com/survey', 'www.teknotama.com/survey'), 'Formulir Survei (#kontak)', (string) $clean);
    return trim((string) $clean);
}

function teknotama_call_groq($apiKey, $systemPrompt, $history, $userMessage)
{
    $messages = array(array('role' => 'system', 'content' => $systemPrompt));
    foreach ($history as $h) {
        $messages[] = $h;
    }
    $messages[] = array('role' => 'user', 'content' => $userMessage);

    $models = array('qwen/qwen3.8-27b', 'openai/gpt-oss-120b');
    foreach ($models as $model) {
        $payload = array(
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 2048,
            'temperature' => 0.35,
        );
        $headers = array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        );
        $res = teknotama_http_post_json('https://api.groq.com/openai/v1/chat/completions', $headers, $payload, 18);
        if (isset($res['choices'][0]['message']['content'])) {
            $text = teknotama_clean_model_output($res['choices'][0]['message']['content']);
            if ($text !== '') {
                return array('text' => $text, 'model' => $model);
            }
        }
    }
    return null;
}

function teknotama_call_gemini($apiKey, $systemPrompt, $history, $userMessage)
{
    $contents = array();
    foreach ($history as $h) {
        $role = ($h['role'] === 'assistant') ? 'model' : 'user';
        $contents[] = array(
            'role' => $role,
            'parts' => array(array('text' => $h['content'])),
        );
    }
    $contents[] = array(
        'role' => 'user',
        'parts' => array(array('text' => $userMessage)),
    );

    $models = array('gemini-3-flash-preview', 'gemini-flash-latest');
    foreach ($models as $model) {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';
        $payload = array(
            'systemInstruction' => array(
                'parts' => array(array('text' => $systemPrompt)),
            ),
            'contents' => $contents,
            'generationConfig' => array(
                'maxOutputTokens' => 2048,
                'temperature' => 0.35,
            ),
        );
        $headers = array(
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        );
        $res = teknotama_http_post_json($url, $headers, $payload, 20);
        if (isset($res['candidates'][0]['content']['parts'][0]['text'])) {
            $text = teknotama_clean_model_output($res['candidates'][0]['content']['parts'][0]['text']);
            if ($text !== '') {
                return array('text' => $text, 'model' => $model);
            }
        }
    }
    return null;
}

function teknotama_call_openrouter($apiKey, $systemPrompt, $history, $userMessage)
{
    $messages = array(array('role' => 'system', 'content' => $systemPrompt));
    foreach ($history as $h) {
        $messages[] = $h;
    }
    $messages[] = array('role' => 'user', 'content' => $userMessage);

    $payload = array(
        'model' => 'openrouter/free',
        'messages' => $messages,
        'max_tokens' => 2048,
        'temperature' => 0.35,
    );
    $headers = array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
        'HTTP-Referer: https://teknotama.com',
        'X-Title: Teknotama Technical AI Assistant',
    );
    $res = teknotama_http_post_json('https://openrouter.ai/api/v1/chat/completions', $headers, $payload, 22);
    if (isset($res['choices'][0]['message']['content'])) {
        $text = teknotama_clean_model_output($res['choices'][0]['message']['content']);
        if ($text !== '') {
            $used = isset($res['model']) ? (string) $res['model'] : 'openrouter/free';
            return array('text' => $text, 'model' => $used);
        }
    }
    return null;
}

function teknotama_call_cohere($apiKey, $systemPrompt, $history, $userMessage)
{
    $messages = array(array('role' => 'system', 'content' => $systemPrompt));
    foreach ($history as $h) {
        $messages[] = $h;
    }
    $messages[] = array('role' => 'user', 'content' => $userMessage);

    $payload = array(
        'model' => 'command-a-03-2025',
        'messages' => $messages,
        'max_tokens' => 1200,
        'temperature' => 0.35,
    );
    $headers = array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    );
    $res = teknotama_http_post_json('https://api.cohere.com/v2/chat', $headers, $payload, 20);
    if (isset($res['message']['content'][0]['text'])) {
        $text = teknotama_clean_model_output($res['message']['content'][0]['text']);
        if ($text !== '') {
            return array('text' => $text, 'model' => 'command-a-03-2025');
        }
    }
    return null;
}

function teknotama_local_technical_engine($userMessage, $calcContext)
{
    $q = strtolower($userMessage);

    // Deteksi angka user/lantai/cctv bila disebutkan dalam teks
    $users = 0;
    $floors = 0;
    if (preg_match('/(\d+)\s*(user|orang|karyawan|staf|staff|pc|titik|endpoint)/i', $userMessage, $m)) {
        $users = (int) $m[1];
    }
    if (preg_match('/(\d+)\s*(lantai|tingkat|floor)/i', $userMessage, $m)) {
        $floors = (int) $m[1];
    }

    if ($users > 0 || $floors > 0) {
        $u = $users > 0 ? $users : 50;
        $f = $floors > 0 ? $floors : 2;
        $switches = (int) ceil(($u * 1.25) / 24);
        $aps = max((int) ceil($u / 25), $f * 2);
        $foNote = ($f > 1)
            ? "Karena bangunan **{$f} lantai**, antar lantai wajib menggunakan **Fiber Optic Backbone (OM3/OS2)** + **OTB & SFP+ 10G** (bukan tarikan UTP panjang antar lantai agar bebas drop sinyal & interferensi)."
            : "Untuk 1 lantai, seluruh distribusi memakai kabel horizontal **UTP Cat6/Cat6A (maks 90m/link)** ke MDF Rack.";

        return "Berikut estimasi teknis cepat untuk kebutuhan **~{$u} user di {$f} lantai** sesuai SOP lapangan Teknotama:\n\n"
            . "- **Core & Access Switching**: Minimal **{$switches}x Managed PoE+ Switch 24-Port** (atau konsolidasi 48-Port) dengan 20% *spare port* dan uplink SFP+.\n"
            . "- **Wireless Wi-Fi 6**: Rekomendasi awal **{$aps} unit Access Point** dengan segregasi VLAN (Staff, Guest, Management).\n"
            . "- **Infrastruktur Kabel**: {$foNote}\n"
            . "- **Eksekusi Lapangan**: Menggunakan Pipa Conduit High-Impact / Cable Tray, labeling TIA-606-B di kedua ujung, serta uji sertifikasi **Fluke & OTDR** sebelum serah terima (UAT).\n\n"
            . "Anda dapat menyesuaikan parameter detail (luas $m^2$, sekat beton, CCTV, dan UPS) pada **Kalkulator IT** di halaman ini lalu klik **Lanjut Booking Survei** agar tim kami mengirim penawaran resmi ke `admin@teknotama.com`.";
    }

    if (strpos($q, 'harga') !== false || strpos($q, 'biaya') !== false || strpos($q, 'rp') !== false || strpos($q, 'budget') !== false) {
        return "PT Teknotama tidak menerbitkan nominal harga mengikat secara otomatis sebelum survei karena kondisi lapangan gedung sangat memengaruhi kebutuhan material (panjang rute plafon/shaft, kebutuhan pipa conduit/tray, sekat beton, dan izin kerja gedung).\n\n"
            . "Langkah terbaik:\n"
            . "1. Susun kebutuhan teknis Anda di **Kalkulator BOQ IT** untuk mendapatkan daftar kuantitas perangkat (*Bill of Quantities*).\n"
            . "2. Jadwalkan **Audit & Site Survey Gratis** melalui Formulir Booking di bawah—tim kami akan mengirimkan penawaran resmi dari `admin@teknotama.com`.";
    }

    if (strpos($q, 'kabel') !== false || strpos($q, 'fiber') !== false || strpos($q, 'cat6') !== false || strpos($q, 'fluke') !== false || strpos($q, 'otdr') !== false || strpos($q, 'conduit') !== false) {
        return "Berikut **SOP Eksekusi Pengkabelan & Fiber Optic Teknotama**:\n\n"
            . "- **Batas Jarak TIA-568**: Tarikan UTP Cat6/Cat6A dibatasi **maksimal 90 meter** (*permanent link*). Di atas jarak tersebut atau antar lantai/gedung, wajib memakai **Fiber Optic Backbone (OS2 Singlemode / OM3-OM4 Multimode)**.\n"
            . "- **Proteksi Jalur**: Penarikan di plafon menggunakan **Pipa Conduit High-Impact 20/25mm** atau **Cable Tray** (terisi maks 40-50%), dengan jarak minimal **30 cm dari jalur listrik**.\n"
            . "- **Terminasi & Kerapihan**: Semua kabel diterminasi ke *Patch Panel Modular* / *OTB* di dalam rack, dirapikan dengan *Cable Manager*, dan diberi **Thermal Label** di kedua ujung.\n"
            . "- **Sertifikasi Uji**: Kabel UTP diuji dengan **Fluke Cable Certifier** dan kabel Fiber diuji dengan **OTDR/OPM** (loss fusion splicing < 0.1 dB), dilengkapi **As-Built Drawing**.";
    }

    if (strpos($q, 'downtime') !== false || strpos($q, 'jam kerja') !== false || strpos($q, 'malam') !== false || strpos($q, 'cutover') !== false || strpos($q, 'sop') !== false) {
        return "Teknotama menerapkan metode **Zero-Downtime Execution** agar operasional kantor Anda tidak terganggu:\n\n"
            . "1. **Staging di Workshop**: Seluruh Router, Switch, Firewall, Access Point, dan NVR dikonfigurasi dan diuji terlebih dahulu di kantor Teknotama sebelum dibawa ke lokasi.\n"
            . "2. **Penjadwalan Off-Hours**: Pekerjaan pengeboran, pemasangan tray/conduit, dan penarikan kabel utama dikerjakan pada **shift malam atau akhir pekan** sesuai izin Building Management.\n"
            . "3. **Parallel Cutover & Rollback Plan**: Jaringan baru dinyalakan paralel lalu dipindahkan secara bertahap dengan jaminan *rollback* cepat.\n"
            . "4. **Garansi & SLA**: Garansi kerapihan kabel 1 tahun dan respons emergency NOC **< 2 jam** (area Jabodetabek).";
    }

    if (strpos($q, 'cctv') !== false || strpos($q, 'nvr') !== false || strpos($q, 'kamera') !== false || strpos($q, 'access') !== false) {
        return "Untuk sistem **IP Surveillance (CCTV) & Door Access**, standar teknis Teknotama meliputi:\n\n"
            . "- **Kalkulasi Storage Presisi**: Menggunakan kompresi **H.265+** (2MP ~2 Mbps, 4MP ~4 Mbps, 8MP ~8 Mbps per kamera) agar kapasitas HDD NVR (*Surveillance Grade*) cukup untuk retensi 14–90 hari.\n"
            . "- **Segregasi VLAN**: Kamera ditempatkan pada **VLAN khusus CCTV** terpisah dari jaringan kerja staf demi keamanan.\n"
            . "- **Daya PoE & Backup**: Kamera ditenagai langsung melalui **PoE+ Switch** yang terhubung ke **UPS Online Sinewave**, sehingga tetap merekam saat listrik gedung padam.\n\n"
            . "Anda dapat memilih jumlah kamera Indoor/Outdoor, resolusi, dan hari simpan di **Modul 3 Kalkulator IT** pada halaman ini.";
    }

    if (strpos($q, 'firewall') !== false || strpos($q, 'vpn') !== false || strpos($q, 'security') !== false || strpos($q, 'fortinet') !== false) {
        return "Untuk keamanan jaringan kantor (**Cybersecurity & Perimeter Defense**), Teknotama mengimplementasikan:\n\n"
            . "- **Next-Gen Firewall (Fortinet FortiGate / Palo Alto)** dengan fitur IPS/IDS, Web Filtering, dan Application Control.\n"
            . "- **Multi-WAN Failover / SD-WAN**: Menggabungkan 2+ ISP sehingga jika satu ISP gangguan, koneksi otomatis berpindah tanpa memutus sistem.\n"
            . "- **Encrypted Site-to-Site IPsec VPN**: Menghubungkan kantor pusat, cabang, dan server cloud secara aman.\n"
            . "- **Network Segmentation**: Pemisahan VLAN Management, Staff, Guest Wi-Fi, dan IoT/CCTV.";
    }

    if (strpos($q, 'server') !== false || strpos($q, 'vmware') !== false || strpos($q, 'proxmox') !== false || strpos($q, 'nas') !== false || strpos($q, 'ups') !== false || strpos($q, 'rack') !== false) {
        return "Untuk **Data Center, Virtualisasi Server & Backup Daya (UPS)**, standar implementasi PT Teknotama Prakarsa Mulia meliputi:\n\n"
            . "- **Penataan Rack MDF/IDF Presisi**: Menggunakan Standing Close Rack (20U/32U/42U) lengkap dengan *Patch Panel Modular*, *Cable Manager*, *Blank Panel* sirkulasi udara, dan PDU terukur.\n"
            . "- **Virtualisasi & NAS Storage**: Konsolidasi server ke **VMware ESXi / Proxmox VE** dan penyimpanan terpusat **Synology / Dell NAS (RAID)** dengan strategi *3-2-1 Backup*.\n"
            . "- **Kalkulasi UPS Online Sinewave**: Kapasitas UPS (VA/kVA) dihitung dari total beban daya aktif dibagi *Power Factor 0.8* + *30% safety headroom* agar server tetap menyala stabil saat listrik PLN padam.";
    }

    if (strpos($q, 'kompetitor') !== false || strpos($q, 'bedanya') !== false || strpos($q, 'keunggulan') !== false || strpos($q, 'teknotma') !== false || strpos($q, 'technotama') !== false || strpos($q, 'tekno tama') !== false || strpos($q, 'siapa') !== false) {
        return "**PT Teknotama Prakarsa Mulia (`teknotama.com`)** adalah perusahaan integrator infrastruktur IT enterprise yang berkantor di **Infiniti Office, Belleza BSA Lt. 1 Unit 106, Jakarta Selatan**.\n\n"
            . "Keunggulan utama eksekusi lapangan kami:\n"
            . "1. **Zero-Downtime Execution**: Seluruh perangkat di-*staging* di workshop kami lebih dulu, dan pekerjaan fisik dikerjakan di luar jam operasional (*night shift*/akhir pekan).\n"
            . "2. **Standar Internasional & Sertifikasi Uji**: Pengkabelan mengikuti ANSI/TIA-568, berlabel thermal TIA-606-B, serta diuji **Fluke Cable Certifier & OTDR** lengkap dengan *As-Built Drawing*.\n"
            . "3. **Jaminan Purna Jual Nyata**: Garansi kerapihan kabel 1 tahun, garansi hardware resmi distributor 1–3 tahun, pemantauan NOC 24/7, dan respons emergency **< 2 jam** (Jabodetabek).";
    }

    if (!empty($calcContext) && !empty($calcContext['users'])) {
        $u = (int) $calcContext['users'];
        $f = isset($calcContext['floors']) ? (int) $calcContext['floors'] : 1;
        return "Saya melihat simulasi kalkulator Anda saat ini diset untuk **{$u} user di {$f} lantai**. Konfigurasi tersebut sudah memperhitungkan 20% *spare port* switch, pembagian Wi-Fi berdasarkan redaman sekat ruangan, kabel horizontal, dan kebutuhan rack/UPS.\n\n"
            . "Silakan tanyakan aspek spesifik yang ingin Anda dalami (misalnya: *jalur penarikan kabel di plafon, kebutuhan Fiber Optic antar lantai, strategi migrasi tanpa downtime, atau sizing NVR CCTV*), atau klik **Terapkan ke Form Booking** untuk menjadwalkan Site Survey Gratis.";
    }

    return "Halo! Saya **TeknoAssist**, Asisten Teknis Lapangan **PT Teknotama Prakarsa Mulia**.\n\n"
        . "Saya dapat membantu Anda mendiskusikan:\n"
        . "- **SOP Eksekusi Lapangan**: Tarikan kabel Cat6/Cat6A (TIA-568), Fiber Optic Backbone & Splicing, Pipa Conduit/Tray, Rack Management, serta uji sertifikasi **Fluke & OTDR**.\n"
        . "- **Zero-Downtime Migration**: Staging perangkat di workshop & *cutover* di luar jam kerja.\n"
        . "- **Desain Topologi & BOQ**: Kalkulasi switch PoE+, cakupan Wi-Fi 6, Firewall/VPN, kapasitas NVR CCTV, hingga Server & UPS.\n\n"
        . "Ceritakan kondisi gedung Anda (jumlah lantai, user, atau kendala jaringan saat ini) agar saya bantu siapkan ringkasan teknis sebelum Anda mengirim booking ke `admin@teknotama.com`.";
}

function teknotama_extract_suggested_actions($userMessage, $reply)
{
    $actions = array();
    $combined = strtolower($userMessage . ' ' . $reply);

    if (strpos($combined, 'survei') !== false || strpos($combined, 'survey') !== false || strpos($combined, 'booking') !== false || strpos($combined, 'admin@teknotama.com') !== false) {
        $actions[] = 'apply_to_form';
    }
    if (strpos($combined, 'kalkulator') !== false || strpos($combined, 'boq') !== false || strpos($combined, 'switch') !== false || strpos($combined, 'user') !== false) {
        $actions[] = 'scroll_to_calculator';
    }
    return array_values(array_unique($actions));
}

/* ============================================================================
 * HANDLER BOOKING SURVEI & EMAIL KE admin@teknotama.com (?action=booking)
 * ============================================================================ */

function teknotama_handle_booking($config, $input)
{
    if (!teknotama_check_rate_limit('booking', 8, 3600)) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Terlalu banyak pengiriman dalam waktu singkat. Silakan hubungi langsung admin@teknotama.com atau WhatsApp +62 851-6769-4457.',
        ), 429);
    }

    // Honeypot anti-bot check
    $honeypot = isset($input['website_hp']) ? trim((string) $input['website_hp']) : '';
    if ($honeypot !== '') {
        teknotama_send_json(array(
            'ok' => true,
            'mail_sent' => true,
            'reference_id' => 'TKT-OK',
            'message' => 'Permintaan diterima.',
        ), 200);
    }

    $company = isset($input['company']) ? trim((string) $input['company']) : '';
    $email = isset($input['email']) ? trim((string) $input['email']) : '';
    $phone = isset($input['phone']) ? trim((string) $input['phone']) : '';
    $service = isset($input['service']) ? trim((string) $input['service']) : 'Enterprise Network & Cabling';
    $message = isset($input['message']) ? trim((string) $input['message']) : '';
    $surveyDate = isset($input['survey_date']) ? trim((string) $input['survey_date']) : '';
    $aiSummary = isset($input['ai_summary']) ? trim((string) $input['ai_summary']) : '';
    $boqData = isset($input['boq']) && is_array($input['boq']) ? $input['boq'] : array();

    if ($company === '' || $email === '' || $phone === '' || $message === '') {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Mohon lengkapi Nama Perusahaan, Email Bisnis, Nomor Telepon/WA, dan Rincian Kebutuhan Proyek.',
        ), 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Format email bisnis tidak valid.',
        ), 400);
    }

    // Sanitasi kontrol / newline ketat untuk mencegah header injection email (kompatibel PHP 7.2)
    $safeEmail = preg_replace('/[\x00-\x1F\x7F\s<>",;:\\\\]+/', '', $email);
    $safeCompany = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $company));
    $safeService = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $service));
    if ($safeService === '') {
        $safeService = 'Enterprise Network & Cabling';
    }
    $replyName = trim(preg_replace('/[<>"\\\\,;]+/', '', $safeCompany));
    $refId = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 5));

    $to = $config['booking_email_to'];
    $from = preg_replace('/[\x00-\x1F\x7F\s<>]+/', '', $config['booking_email_from']);
    $subject = preg_replace('/[\x00-\x1F\x7F]+/', ' ', "[Permintaan Survei & BOQ] {$safeCompany} - {$safeService} ({$refId})");

    $htmlBody = teknotama_build_booking_email_html(array(
        'ref_id' => $refId,
        'company' => $safeCompany,
        'email' => $safeEmail,
        'phone' => $phone,
        'service' => $safeService,
        'survey_date' => $surveyDate,
        'message' => $message,
        'ai_summary' => $aiSummary,
        'boq' => $boqData,
    ));

    $headers = array();
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $headers[] = 'From: Teknotama Web System <' . $from . '>';
    $headers[] = 'Reply-To: ' . ($replyName !== '' ? ($replyName . ' ') : '') . '<' . $safeEmail . '>';

    $mailSent = @mail($to, $subject, $htmlBody, implode("\r\n", $headers));

    // Susun tautan WhatsApp opsional bila klien ingin follow-up instan setelah submit email
    $waText = "Halo Tim Teknotama (Ref: {$refId}),\n"
        . "Saya baru saja mengirim Formulir Survei melalui website:\n"
        . "- Perusahaan/Klien: {$safeCompany}\n"
        . "- Email: {$safeEmail}\n"
        . "- Layanan: {$safeService}\n"
        . ($surveyDate !== '' ? "- Rencana Survei: {$surveyDate}\n" : '')
        . "- Kebutuhan: " . substr($message, 0, 450);

    $waUrl = 'https://wa.me/' . $config['whatsapp_number'] . '?text=' . rawurlencode($waText);

    $marketingSynced = teknotama_sync_booking_to_marketing($config, array(
        'ref_id' => $refId,
        'company' => $safeCompany,
        'email' => $safeEmail,
        'phone' => $phone,
        'service' => $safeService,
        'survey_date' => $surveyDate,
        'message' => $message,
        'ai_summary' => $aiSummary,
        'boq' => $boqData,
    ));

    teknotama_send_json(array(
        'ok' => true,
        'mail_sent' => (bool) $mailSent,
        'marketing_synced' => (bool) $marketingSynced,
        'reference_id' => $refId,
        'target_email' => $to,
        'whatsapp_url' => $waUrl,
        'message' => $mailSent
            ? "Permintaan survei & lampiran teknis (Ref: {$refId}) berhasil dikirim ke {$to}. Tim NOC/Architect Teknotama akan menghubungi Anda dalam 1x24 jam."
            : "Permintaan Anda (Ref: {$refId}) telah tercatat. Server lokal saat ini tidak mengaktifkan relay mail(), silakan klik tombol WhatsApp atau kirim salinan langsung ke {$to}.",
    ), 200);
}

function teknotama_score_booking_lead($booking)
{
    $haystack = strtolower(
        (isset($booking['service']) ? $booking['service'] : '') . ' '
        . (isset($booking['message']) ? $booking['message'] : '') . ' '
        . (isset($booking['boq']['summary']) ? $booking['boq']['summary'] : '')
    );

    $score = 45;
    if (preg_match('/(data\s*center|server|fiber\s*optic|splicing|firewall|fortinet|cisco|multi[\s\-]*lantai|gedung|pabrik|gudang|kawasan\s*industri)/i', $haystack)) {
        $score += 30;
    }
    if (preg_match('/(\d{2,4})\s*(titik|user|node|kamera|cctv|ap|lantai|core)/i', $haystack, $m)) {
        $qty = (int) $m[1];
        if ($qty >= 30) {
            $score += 20;
        } elseif ($qty >= 10) {
            $score += 10;
        }
    }
    if (!empty($booking['email']) && strpos((string) $booking['email'], '@gmail.') === false && strpos((string) $booking['email'], '@yahoo.') === false) {
        $score += 10;
    }
    if (preg_match('/(jakarta|tangerang|bekasi|depok|bogor|cikarang|karawang|bsd|scbd|simatupang)/i', $haystack)) {
        $score += 5;
    }

    $tier = 'Low';
    if ($score >= 75) {
        $tier = 'High';
    } elseif ($score >= 50) {
        $tier = 'Medium';
    }

    return array('tier' => $tier, 'score' => min(99, $score));
}

function teknotama_atomic_write_json($lockFile, $targetFile, $data)
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json) || $json === '') {
        return false;
    }
    $tmpFile = $targetFile . '.tmp.' . getmypid() . '.' . substr(md5(uniqid('', true)), 0, 6);
    $fp = @fopen($tmpFile, 'wb');
    if (!$fp) {
        return false;
    }
    $len = strlen($json);
    $written = fwrite($fp, $json);
    fflush($fp);
    fclose($fp);
    if ($written === false || $written !== $len) {
        @unlink($tmpFile);
        return false;
    }
    if (!@rename($tmpFile, $targetFile)) {
        if (is_file($targetFile)) {
            @unlink($targetFile);
        }
        if (!@rename($tmpFile, $targetFile)) {
            @unlink($tmpFile);
            return false;
        }
    }
    return true;
}

function teknotama_decrypt_mkt_secret($encoded, $dataDir, $config)
{
    $raw = trim((string) $encoded);
    if ($raw === '' || !function_exists('openssl_decrypt')) {
        return '';
    }
    $isV2 = (strpos($raw, 'v2:') === 0);
    $isV1 = (strpos($raw, 'v1:') === 0);
    if (!$isV2 && !$isV1) {
        return $raw;
    }
    $bin = base64_decode(substr($raw, 3), true);
    if (!is_string($bin) || strlen($bin) <= 28) {
        return '';
    }
    $seed = '';
    if ($isV2) {
        $keyFile = $dataDir . '/.app_key';
        if (is_file($keyFile) && is_readable($keyFile)) {
            $seed = trim((string) @file_get_contents($keyFile));
        }
        if ($seed === '') {
            return '';
        }
        $key = hash('sha256', 'tkt_mkt_v81_cipher|' . $seed, true);
    } else {
        if (!empty($config['cms_admin_key'])) {
            $seed = (string) $config['cms_admin_key'];
        } else {
            $keyFile = $dataDir . '/.app_key';
            if (is_file($keyFile) && is_readable($keyFile)) {
                $seed = trim((string) @file_get_contents($keyFile));
            }
        }
        $key = hash('sha256', 'tkt_mkt_v7_cipher|' . $seed, true);
    }
    $iv = substr($bin, 0, 12);
    $tag = substr($bin, 12, 16);
    $cipher = substr($bin, 28);
    $plain = @openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return is_string($plain) ? $plain : '';
}

function teknotama_sanitize_sheet_cell($value)
{
    if (is_array($value)) {
        $out = array();
        foreach ($value as $k => $v) {
            $out[$k] = teknotama_sanitize_sheet_cell($v);
        }
        return $out;
    }
    if (!is_string($value)) {
        return $value;
    }
    $trimmed = ltrim($value, " ");
    if ($value !== '' && ($value[0] === "\t" || $value[0] === "\r" || ($trimmed !== '' && in_array($trimmed[0], array('=', '+', '-', '@'), true)))) {
        return "'" . $value;
    }
    return $value;
}

function teknotama_record_fp_root_event($propertyId, $eventKey, $targetSlug)
{
    $marketingDir = __DIR__ . '/marketing';
    if (!is_dir($marketingDir)) {
        return false;
    }
    $dataDir = $marketingDir . '/data';
    $locksDir = $dataDir . '/.locks';
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0755, true);
    }
    if (!is_dir($locksDir)) {
        @mkdir($locksDir, 0755, true);
    }
    $queueFile = $dataDir . '/fp_root_events.json';
    $lockFile = $locksDir . '/fp_root_events.lock';
    $fp = @fopen($lockFile, 'c+');
    if (!$fp || !@flock($fp, LOCK_EX)) {
        if ($fp) {
            @fclose($fp);
        }
        return false;
    }
    $items = array();
    if (is_file($queueFile) && is_readable($queueFile)) {
        $dec = json_decode((string) @file_get_contents($queueFile), true);
        if (is_array($dec)) {
            $items = $dec;
        }
    }
    $date = date('Y-m-d');
    $safeSlug = substr(preg_replace('/[^a-zA-Z0-9._\-\/]/', '', (string) $targetSlug), 0, 100);
    $key = $propertyId . '|' . $date . '|' . $eventKey . '|' . $safeSlug;
    if (!isset($items[$key]) || !is_array($items[$key])) {
        $items[$key] = array(
            'property_id' => (string) $propertyId,
            'event_key'   => (string) $eventKey,
            'target_slug' => $safeSlug,
            'date'        => $date,
            'count'       => 0,
        );
    }
    $items[$key]['count'] = (int) $items[$key]['count'] + 1;
    if (count($items) > 400) {
        $items = array_slice($items, -400, 400, true);
    }
    $ok = teknotama_atomic_write_json($lockFile, $queueFile, $items);
    @flock($fp, LOCK_UN);
    @fclose($fp);
    return $ok;
}

function teknotama_handle_track_boq($input)
{
    if (!teknotama_check_rate_limit('fp_boq', 20, 600)) {
        teknotama_send_json(array('ok' => false, 'error' => 'Rate limit tercapai.'), 429);
    }
    $ev = isset($input['event']) ? trim((string) $input['event']) : 'boq_calculated';
    if ($ev !== 'boq_calculated' && $ev !== 'wa_click') {
        teknotama_send_json(array('ok' => false, 'error' => 'Event tidak diizinkan.'), 400);
    }
    $slug = isset($input['page']) ? (string) $input['page'] : '/kalkulator-boq-it.html';
    teknotama_record_fp_root_event('company_profile', $ev, $slug);
    teknotama_send_json(array('ok' => true), 200);
}

function teknotama_sync_booking_to_marketing($config, $booking)
{
    $marketingDir = __DIR__ . '/marketing';
    if (!is_dir($marketingDir)) {
        return false;
    }

    $denyRules = "Options -Indexes -ExecCGI\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";
    $dataDir = $marketingDir . '/data';
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0755, true);
        @file_put_contents($dataDir . '/.htaccess', $denyRules, LOCK_EX);
    }
    $locksDir = $dataDir . '/.locks';
    if (!is_dir($locksDir)) {
        @mkdir($locksDir, 0755, true);
        @file_put_contents($locksDir . '/.htaccess', $denyRules, LOCK_EX);
    }

    $boqSummary = '';
    if (!empty($booking['boq']) && is_array($booking['boq'])) {
        $boqSummary = isset($booking['boq']['summary']) ? teknotama_sanitize_testimonial_text($booking['boq']['summary'], 320) : '';
        if (!empty($booking['boq']['items']) && is_array($booking['boq']['items'])) {
            $boqSummary .= ($boqSummary !== '' ? ' | ' : '') . count($booking['boq']['items']) . ' item BOQ terlampir';
        }
    }
    if ($boqSummary === '') {
        $boqSummary = teknotama_sanitize_testimonial_text(isset($booking['message']) ? $booking['message'] : '', 240);
    }

    $locationHint = 'Lihat Rincian Proyek';
    $msgText = isset($booking['message']) ? (string) $booking['message'] : '';
    if (preg_match('/\b(Jakarta(?:\s+(?:Selatan|Pusat|Barat|Timur|Utara))?|Tangerang(?:\s+Selatan)?|Bekasi|Depok|Bogor|Cikarang|Karawang|BSD|SCBD|Surabaya|Bandung)\b/i', $msgText, $locMatch)) {
        $locationHint = ucwords(strtolower($locMatch[1]));
    }

    $notesParts = array();
    if (!empty($booking['survey_date'])) {
        $notesParts[] = 'Preferensi Jadwal Survei: ' . teknotama_sanitize_testimonial_text($booking['survey_date'], 30);
    }
    $notesParts[] = teknotama_sanitize_testimonial_text($msgText, 550);
    if (!empty($booking['ai_summary'])) {
        $notesParts[] = '[Pre-Booking AI] ' . teknotama_sanitize_testimonial_text($booking['ai_summary'], 220);
    }

    $notesJoined = implode("\n", $notesParts);
    $notesSafe = function_exists('mb_substr') ? mb_substr($notesJoined, 0, 800, 'UTF-8') : substr($notesJoined, 0, 800);

    $refId = isset($booking['ref_id']) ? (string) $booking['ref_id'] : '';
    $score = teknotama_score_booking_lead($booking);
    $leadRecord = array(
        'lead_id'          => $refId,
        'created_at'       => date('Y-m-d H:i:s'),
        'source'           => 'web_booking',
        'company_name'     => teknotama_sanitize_testimonial_text(isset($booking['company']) ? $booking['company'] : '', 120),
        'pic_name'         => 'PIC Website',
        'email'            => teknotama_sanitize_testimonial_text(isset($booking['email']) ? $booking['email'] : '', 120),
        'whatsapp'         => teknotama_sanitize_testimonial_text(isset($booking['phone']) ? $booking['phone'] : '', 32),
        'location'         => $locationHint,
        'service_category' => teknotama_sanitize_testimonial_text(isset($booking['service']) ? $booking['service'] : '', 80),
        'boq_summary'      => $boqSummary,
        'status'           => 'New Lead',
        'next_followup_at' => !empty($booking['survey_date']) ? teknotama_sanitize_testimonial_text($booking['survey_date'], 20) : date('Y-m-d'),
        'last_contact_at'  => '',
        'notes'            => $notesSafe,
        'last_wa_draft'    => '',
        'ai_score'         => $score['tier'],
        'score_numeric'    => $score['score'],
    );

    $leadsFile = $dataDir . '/leads.json';
    $leadsLockPath = $locksDir . '/leads.lock';
    $lockFp = @fopen($leadsLockPath, 'c+');
    if (!$lockFp || !@flock($lockFp, LOCK_EX)) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        return false;
    }

    $leads = array();
    if (is_file($leadsFile) && is_readable($leadsFile)) {
        $decoded = json_decode((string) @file_get_contents($leadsFile), true);
        if (is_array($decoded)) {
            $leads = $decoded;
        }
    }

    $cutoff24h = date('Y-m-d H:i:s', time() - 86400);
    $recentWebCount = 0;
    foreach ($leads as $existing) {
        if (isset($existing['lead_id']) && $existing['lead_id'] === $refId) {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
            return true;
        }
        if (isset($existing['source']) && $existing['source'] === 'web_booking'
            && isset($existing['created_at']) && $existing['created_at'] >= $cutoff24h) {
            $recentWebCount++;
        }
    }

    // Flood cap: lindungi leads.json jika scanner otomatis membanjiri form publik
    if ($recentWebCount >= 50) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
        return false;
    }

    array_unshift($leads, $leadRecord);
    $written = teknotama_atomic_write_json($leadsLockPath, $leadsFile, array_values($leads));
    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);
    if (!$written) {
        return false;
    }

    // Catat konversi first-party ringan (non-blocking, PHP 7.2-safe) ke antrean analitik Hub
    @teknotama_record_fp_root_event('company_profile', 'survey_booking', '/kontak.html');

    $logsFile = $dataDir . '/system_logs.json';
    $logsLockPath = $locksDir . '/logs.lock';
    $logFp = @fopen($logsLockPath, 'c+');
    if ($logFp && @flock($logFp, LOCK_EX)) {
        $logs = array();
        if (is_file($logsFile) && is_readable($logsFile)) {
            $decodedLogs = json_decode((string) @file_get_contents($logsFile), true);
            if (is_array($decodedLogs)) {
                $logs = $decodedLogs;
            }
        }
        array_unshift($logs, array(
            'log_id'     => 'LOG-' . date('YmdHis') . '-' . substr(md5(uniqid('', true)), 0, 4),
            'created_at' => date('Y-m-d H:i:s'),
            'module'     => 'web_booking',
            'level'      => 'INFO',
            'message'    => 'Lead survei otomatis dari teknotama.com: ' . $leadRecord['company_name'] . ' (' . $leadRecord['ai_score'] . ')',
            'actor'      => 'teknotama.com',
            'ip'         => teknotama_get_client_ip(),
        ));
        if (count($logs) > 500) {
            $logs = array_slice($logs, 0, 500);
        }
        teknotama_atomic_write_json($logsLockPath, $logsFile, $logs);
        @flock($logFp, LOCK_UN);
        @fclose($logFp);
    } elseif ($logFp) {
        @fclose($logFp);
    }

    // Notifikasi opsional ke Telegram / Google Apps Script jika sudah dikonfigurasi di portal marketing
    if (function_exists('curl_init')) {
        $intCfg = array();
        $localPortalCfg = $marketingDir . '/config/portal_config.php';
        if (is_file($localPortalCfg) && is_readable($localPortalCfg)) {
            if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
                define('TEKNOTAMA_MARKETING_INTERNAL', true);
            }
            $loadedCfg = include $localPortalCfg;
            if (is_array($loadedCfg)) {
                $intCfg = array_merge($intCfg, $loadedCfg);
            }
        }
        $intFile = $dataDir . '/integrations.json';
        if (is_file($intFile) && is_readable($intFile)) {
            $decodedInt = json_decode((string) @file_get_contents($intFile), true);
            if (is_array($decodedInt)) {
                $intCfg = array_merge($intCfg, $decodedInt);
                foreach (array('telegram_bot_token', 'gas_shared_secret') as $secField) {
                    if (!empty($decodedInt[$secField . '_enc'])) {
                        $dec = teknotama_decrypt_mkt_secret($decodedInt[$secField . '_enc'], $dataDir, $config);
                        if ($dec !== '') {
                            $intCfg[$secField] = $dec;
                        }
                    }
                }
            }
        }

        if (!empty($intCfg['telegram_bot_token']) && !empty($intCfg['telegram_chat_id'])) {
            $tgUrl = 'https://api.telegram.org/bot' . rawurlencode((string) $intCfg['telegram_bot_token']) . '/sendMessage';
            teknotama_http_post_json($tgUrl, array('Content-Type: application/json'), array(
                'chat_id'                  => (string) $intCfg['telegram_chat_id'],
                'text'                     => "[Lead Website Baru - {$leadRecord['ai_score']}]\nRef: {$refId}\nPT: {$leadRecord['company_name']}\nLayanan: {$leadRecord['service_category']}\nWA: {$leadRecord['whatsapp']}\nLokasi: {$locationHint}",
                'disable_web_page_preview' => true,
            ), 3);
        }

        if (!empty($intCfg['gas_webhook_url']) && stripos((string) $intCfg['gas_webhook_url'], 'https://script.google.com/macros/s/') === 0) {
            teknotama_http_post_json((string) $intCfg['gas_webhook_url'], array('Content-Type: application/json'), array(
                'event'         => 'lead_upsert',
                'shared_secret' => isset($intCfg['gas_shared_secret']) ? (string) $intCfg['gas_shared_secret'] : '',
                'timestamp'     => date('c'),
                'payload'       => teknotama_sanitize_sheet_cell($leadRecord),
            ), 3);
        }
    }

    return true;
}

function teknotama_build_booking_email_html($data)
{
    $esc = function ($val) {
        return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
    };

    $boqRowsHtml = '';
    if (!empty($data['boq']['items']) && is_array($data['boq']['items'])) {
        foreach ($data['boq']['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $cat = isset($item['category']) ? $esc($item['category']) : '-';
            $name = isset($item['name']) ? $esc($item['name']) : '-';
            $spec = isset($item['spec']) ? $esc($item['spec']) : '-';
            $qty = isset($item['qty']) ? $esc($item['qty']) : '-';
            $boqRowsHtml .= "<tr>"
                . "<td style='padding:8px;border:1px solid #e2e8f0;font-size:12px;color:#475569;'>{$cat}</td>"
                . "<td style='padding:8px;border:1px solid #e2e8f0;font-size:12px;font-weight:bold;color:#0f172a;'>{$name}</td>"
                . "<td style='padding:8px;border:1px solid #e2e8f0;font-size:12px;color:#334155;'>{$spec}</td>"
                . "<td style='padding:8px;border:1px solid #e2e8f0;font-size:12px;font-weight:bold;color:#dc2626;text-align:center;'>{$qty}</td>"
                . "</tr>";
        }
    }

    $boqSection = '';
    if ($boqRowsHtml !== '') {
        $summaryLine = isset($data['boq']['summary']) ? $esc($data['boq']['summary']) : '';
        $boqSection = "<h3 style='color:#0f172a;margin:24px 0 8px;'>Lampiran Simulasi BOQ Teknis (Tanpa Harga)</h3>"
            . ($summaryLine !== '' ? "<p style='font-size:13px;color:#475569;margin:0 0 12px;'>{$summaryLine}</p>" : '')
            . "<table style='width:100%;border-collapse:collapse;font-family:Arial,sans-serif;'>"
            . "<thead><tr style='background:#fef2f2;'>"
            . "<th style='padding:8px;border:1px solid #fecaca;text-align:left;font-size:12px;color:#991b1b;'>Modul</th>"
            . "<th style='padding:8px;border:1px solid #fecaca;text-align:left;font-size:12px;color:#991b1b;'>Komponen / Perangkat</th>"
            . "<th style='padding:8px;border:1px solid #fecaca;text-align:left;font-size:12px;color:#991b1b;'>Spesifikasi Teknis</th>"
            . "<th style='padding:8px;border:1px solid #fecaca;text-align:center;font-size:12px;color:#991b1b;'>Kuantitas</th>"
            . "</tr></thead><tbody>{$boqRowsHtml}</tbody></table>";
    }

    $aiSection = '';
    if ($data['ai_summary'] !== '') {
        $aiSection = "<h3 style='color:#0f172a;margin:24px 0 8px;'>Ringkasan Pre-Booking AI Consultation</h3>"
            . "<div style='background:#f8fafc;border-left:4px solid #dc2626;padding:12px;font-size:13px;color:#334155;white-space:pre-line;'>"
            . $esc($data['ai_summary'])
            . "</div>";
    }

    return "<!DOCTYPE html><html><body style='margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;'>"
        . "<div style='max-width:720px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;'>"
        . "<div style='background:#090d16;padding:20px 24px;border-bottom:3px solid #dc2626;'>"
        . "<h2 style='margin:0;color:#ffffff;font-size:18px;'>PT TEKNOTAMA PRAKARSA MULIA — Permintaan Survei &amp; Penawaran Baru</h2>"
        . "<p style='margin:6px 0 0;color:#f87171;font-size:13px;'>Nomor Referensi: <strong>" . $esc($data['ref_id']) . "</strong> | Waktu: " . date('d M Y H:i') . " WIB</p>"
        . "</div>"
        . "<div style='padding:24px;'>"
        . "<table style='width:100%;border-collapse:collapse;font-size:14px;'>"
        . "<tr><td style='padding:6px 0;color:#64748b;width:180px;'>Perusahaan / Klien</td><td style='padding:6px 0;font-weight:bold;color:#0f172a;'>" . $esc($data['company']) . "</td></tr>"
        . "<tr><td style='padding:6px 0;color:#64748b;'>Email Bisnis</td><td style='padding:6px 0;color:#0f172a;'>" . $esc($data['email']) . "</td></tr>"
        . "<tr><td style='padding:6px 0;color:#64748b;'>Telepon / WhatsApp</td><td style='padding:6px 0;color:#0f172a;'>" . $esc($data['phone']) . "</td></tr>"
        . "<tr><td style='padding:6px 0;color:#64748b;'>Kategori Layanan</td><td style='padding:6px 0;font-weight:bold;color:#dc2626;'>" . $esc($data['service']) . "</td></tr>"
        . ($data['survey_date'] !== '' ? "<tr><td style='padding:6px 0;color:#64748b;'>Preferensi Jadwal Survei</td><td style='padding:6px 0;color:#0f172a;'>" . $esc($data['survey_date']) . "</td></tr>" : '')
        . "</table>"
        . "<h3 style='color:#0f172a;margin:20px 0 8px;'>Rincian Kebutuhan Proyek</h3>"
        . "<div style='background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;font-size:13px;color:#1e293b;white-space:pre-line;'>" . $esc($data['message']) . "</div>"
        . $aiSection
        . $boqSection
        . "</div></div></body></html>";
}

function teknotama_is_direct_cs_command($message)
{
    $clean = strtolower(trim((string) $message));
    if (preg_match('/^\/?(cs|wa|whatsapp|admin|live\s*cs|chat\s*cs|hubungi\s*cs|kontak\s*cs|cs\s*wa|wa\s*cs|admin\s*wa|nomor\s*wa|no\s*wa)[.!?]*$/i', $clean)) {
        return true;
    }
    if (preg_match('/\b(sambungkan|hubungkan|alihkan|direct|lanjut|bicara|chat|hubungi)\s+(saya\s+)?(langsung\s+)?(ke\s+|dengan\s+)?(cs|customer\s*service|whatsapp|wa|admin\s*wa)\b/i', $clean)) {
        return true;
    }
    return false;
}

/* ============================================================================
 * CMS TESTIMONIALS (GOOGLE MAPS REVIEW STYLE — ?action=testimonials_*)
 * ============================================================================ */

function teknotama_get_testimonials_file_path()
{
    return __DIR__ . '/testimonials_data.json';
}

function teknotama_default_testimonials()
{
    // Default kosong (0 dummy) sesuai kebijakan kejujuran B2B.
    // Section #testimoni otomatis tersembunyi jika kosong dan otomatis tampil saat Admin menginput testimoni asli lewat CMS.
    return array();
}

function teknotama_load_testimonials_store()
{
    $file = teknotama_get_testimonials_file_path();
    if (is_file($file) && is_readable($file)) {
        $raw = @file_get_contents($file);
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
    }
    $defaults = teknotama_default_testimonials();
    @file_put_contents($file, json_encode($defaults, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $defaults;
}

function teknotama_save_testimonials_store($items)
{
    $file = teknotama_get_testimonials_file_path();
    $json = json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return @file_put_contents($file, $json, LOCK_EX) !== false;
}

function teknotama_compute_testimonials_stats($items)
{
    $total = count($items);
    if ($total === 0) {
        return array('total' => 0, 'average_rating' => 5.0, 'five_star_pct' => 100);
    }
    $sum = 0;
    $fiveStars = 0;
    foreach ($items as $it) {
        $r = isset($it['rating']) ? (int) $it['rating'] : 5;
        if ($r < 1) {
            $r = 1;
        }
        if ($r > 5) {
            $r = 5;
        }
        $sum += $r;
        if ($r === 5) {
            $fiveStars++;
        }
    }
    return array(
        'total' => $total,
        'average_rating' => round($sum / $total, 1),
        'five_star_pct' => (int) round(($fiveStars / $total) * 100),
    );
}

function teknotama_sanitize_testimonial_text($val, $maxLen)
{
    $raw = (string) $val;
    $raw = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $raw);
    $clean = trim(strip_tags($raw));
    $clean = preg_replace('/\s+/', ' ', $clean);
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($clean, 'UTF-8') > $maxLen) {
            $clean = mb_substr($clean, 0, $maxLen, 'UTF-8');
        }
    } elseif (strlen($clean) > $maxLen) {
        $clean = substr($clean, 0, $maxLen);
    }
    return $clean;
}

function teknotama_handle_testimonials_list()
{
    $items = teknotama_load_testimonials_store();
    teknotama_send_json(array(
        'ok' => true,
        'items' => $items,
        'stats' => teknotama_compute_testimonials_stats($items),
    ), 200);
}

function teknotama_handle_testimonials_save($config, $input)
{
    if (!teknotama_check_rate_limit('cms_testimonials', 25, 600)) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Terlalu banyak perubahan dalam waktu singkat. Silakan tunggu beberapa saat.',
        ), 429);
    }

    $id = isset($input['id']) ? teknotama_sanitize_testimonial_text($input['id'], 40) : '';
    $authorName = isset($input['author_name']) ? teknotama_sanitize_testimonial_text($input['author_name'], 80) : '';
    $authorRole = isset($input['author_role']) ? teknotama_sanitize_testimonial_text($input['author_role'], 80) : 'IT & Operations Representative';
    $companyName = isset($input['company_name']) ? teknotama_sanitize_testimonial_text($input['company_name'], 100) : '';
    $serviceCategory = isset($input['service_category']) ? teknotama_sanitize_testimonial_text($input['service_category'], 60) : 'Fiber Optic & LAN';
    $rating = isset($input['rating']) ? (int) $input['rating'] : 5;
    $comment = isset($input['comment']) ? teknotama_sanitize_testimonial_text($input['comment'], 650) : '';
    $projectTag = isset($input['project_tag']) ? teknotama_sanitize_testimonial_text($input['project_tag'], 80) : $serviceCategory;
    $ownerReply = isset($input['owner_reply']) ? teknotama_sanitize_testimonial_text($input['owner_reply'], 400) : '';
    $adminKey = isset($input['admin_key']) ? trim((string) $input['admin_key']) : '';

    if ($authorName === '' || $comment === '' || strlen($comment) < 10) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Nama pengulas dan komentar ulasan (minimal 10 karakter) wajib diisi.',
        ), 422);
    }

    if ($rating < 1) {
        $rating = 1;
    }
    if ($rating > 5) {
        $rating = 5;
    }

    if (!teknotama_rate_limit_is_allowed('cms_admin_fail', 6, 900)) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Terlalu banyak percobaan kode akses CMS gagal. Silakan tunggu 15 menit.',
        ), 429);
    }

    $configuredAdminKey = isset($config['cms_admin_key']) ? trim((string) $config['cms_admin_key']) : '';
    if ($configuredAdminKey === '') {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'CMS Admin Key belum dikonfigurasi pada server (teknotama_secrets.php).',
        ), 403);
    }

    $isAdmin = ($adminKey !== '' && hash_equals($configuredAdminKey, $adminKey));
    if (!$isAdmin) {
        teknotama_rate_limit_record('cms_admin_fail', 900);
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Kode Akses Admin CMS tidak valid untuk menambah atau mengubah testimoni.',
        ), 403);
    }

    $items = teknotama_load_testimonials_store();
    $foundIndex = -1;
    if ($id !== '') {
        foreach ($items as $idx => $existing) {
            if (isset($existing['id']) && $existing['id'] === $id) {
                $foundIndex = $idx;
                break;
            }
        }
    }

    $record = array(
        'id' => ($foundIndex >= 0) ? $id : ('tkt-rev-' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8)),
        'author_name' => $authorName,
        'author_role' => $authorRole !== '' ? $authorRole : 'B2B Enterprise Client',
        'company_name' => $companyName !== '' ? $companyName : 'Mitra Korporasi Teknotama',
        'service_category' => $serviceCategory,
        'rating' => $rating,
        'comment' => $comment,
        'project_tag' => $projectTag !== '' ? $projectTag : $serviceCategory,
        'date_label' => ($foundIndex >= 0 && !empty($items[$foundIndex]['date_label'])) ? $items[$foundIndex]['date_label'] : 'Baru saja',
        'verified' => true,
        'owner_reply' => ($isAdmin && $ownerReply !== '')
            ? $ownerReply
            : (($foundIndex >= 0 && isset($items[$foundIndex]['owner_reply'])) ? $items[$foundIndex]['owner_reply'] : 'Terima kasih atas kepercayaan dan ulasan Anda terhadap layanan infrastruktur IT PT Teknotama Prakarsa Mulia.'),
    );

    if ($foundIndex >= 0) {
        $items[$foundIndex] = $record;
    } else {
        array_unshift($items, $record);
        if (count($items) > 30) {
            $items = array_slice($items, 0, 30);
        }
    }

    teknotama_save_testimonials_store($items);

    teknotama_send_json(array(
        'ok' => true,
        'mode' => ($foundIndex >= 0) ? 'updated' : 'created',
        'item' => $record,
        'items' => $items,
        'stats' => teknotama_compute_testimonials_stats($items),
    ), 200);
}

function teknotama_handle_testimonials_delete($config, $input)
{
    if (!teknotama_rate_limit_is_allowed('cms_admin_fail', 6, 900)) {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Terlalu banyak percobaan kode akses CMS gagal. Silakan tunggu 15 menit.',
        ), 429);
    }

    $id = isset($input['id']) ? teknotama_sanitize_testimonial_text($input['id'], 40) : '';
    $adminKey = isset($input['admin_key']) ? trim((string) $input['admin_key']) : '';
    $configuredAdminKey = isset($config['cms_admin_key']) ? trim((string) $config['cms_admin_key']) : '';

    if ($configuredAdminKey === '' || $adminKey === '' || !hash_equals($configuredAdminKey, $adminKey)) {
        teknotama_rate_limit_record('cms_admin_fail', 900);
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'Kode Akses Admin CMS tidak valid untuk menghapus testimoni.',
        ), 403);
    }

    if ($id === '') {
        teknotama_send_json(array(
            'ok' => false,
            'error' => 'ID testimoni tidak valid.',
        ), 400);
    }

    $items = teknotama_load_testimonials_store();
    $filtered = array();
    $deleted = false;
    foreach ($items as $item) {
        if (isset($item['id']) && $item['id'] === $id) {
            $deleted = true;
            continue;
        }
        $filtered[] = $item;
    }

    teknotama_save_testimonials_store($filtered);

    teknotama_send_json(array(
        'ok' => true,
        'deleted' => $deleted,
        'items' => $filtered,
        'stats' => teknotama_compute_testimonials_stats($filtered),
    ), 200);
}
