<?php
/**
 * Tekno AI Marketing v9.0 - Smart HITL SEO Copilot (Phase 9D)
 * - GSC Striking-Distance (pos 4-20, low CTR) Opportunity Finder
 * - Trend-to-FAQ & Content Brief Generator (Zero-Waste AI Cache)
 * - 14-Day CTR Pre vs Post Experiment Tracker & 1-Click Revert
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_copilot_taxonomy_keywords($propertyId)
{
    $map = array(
        'company_profile' => array('jaringan', 'fiber', 'optic', 'lan', 'cat6', 'wifi', 'server', 'data center', 'firewall', 'vpn', 'cctv', 'it support', 'managed it', 'kantor', 'pabrik', 'gudang', 'boq', 'mikrotik', 'cisco', 'aruba', 'fortinet', 'ransomware'),
        'teknogame'       => array('game', 'html5', 'browser', 'online', 'gratis', 'arcade', 'puzzle', 'multiplayer', 'chess', 'catur', 'tetris', 'badminton', 'penalti', 'main'),
        'teknotools'      => array('pdf', 'kompres', 'gambar', 'invoice', 'kasir', 'pos', 'qr', 'whatsapp', 'json', 'password', 'dns', 'ssl', 'split bill', 'tool', 'kalkulator', 'pr', 'kol', 'umkm'),
        'teknoresearch'   => array('research', 'benchmark', 'latency', 'architecture', 'ai', 'llm', 'security', 'systems', 'whitepaper', 'paper', 'riset', 'data', 'cloud'),
        'teknotaxai'      => array('pajak', 'pph', 'ppn', 'umkm', 'coretax', 'djp', 'npwp', 'pkp', 'nppn', 'pt', 'cv', 'perorangan', 'dividen', 'deductible', 'spt', 'tax'),
    );
    return isset($map[$propertyId]) ? $map[$propertyId] : array();
}

function tkt_copilot_cache_get($cacheKey, $ttlSec = 86400)
{
    $file = dirname(__DIR__) . '/data/seo_copilot_cache.json';
    if (!is_file($file) || !is_readable($file)) {
        return null;
    }
    $dec = json_decode((string) @file_get_contents($file), true);
    if (!is_array($dec) || !isset($dec[$cacheKey])) {
        return null;
    }
    $item = $dec[$cacheKey];
    if (!isset($item['ts'], $item['value']) || (time() - (int) $item['ts']) > $ttlSec) {
        return null;
    }
    return $item['value'];
}

function tkt_copilot_cache_set($cacheKey, $value)
{
    $file = dirname(__DIR__) . '/data/seo_copilot_cache.json';
    $data = array();
    if (is_file($file) && is_readable($file)) {
        $dec = json_decode((string) @file_get_contents($file), true);
        if (is_array($dec)) {
            $data = $dec;
        }
    }
    $data[$cacheKey] = array('ts' => time(), 'value' => $value);
    if (count($data) > 80) {
        uasort($data, function ($a, $b) {
            return ((int) $b['ts']) - ((int) $a['ts']);
        });
        $data = array_slice($data, 0, 80, true);
    }
    tkt_mkt_ensure_deny_htaccess(dirname($file));
    tkt_mkt_atomic_write_file($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function tkt_copilot_find_striking_distance($pdo, $targetProps, $days = 28)
{
    if (!($pdo instanceof PDO) || empty($targetProps)) {
        return array();
    }
    $end = date('Y-m-d');
    $start = date('Y-m-d', strtotime($end . ' -' . max(6, (int) $days - 1) . ' days'));
    $ph = tkt_mkt_analytics_in_placeholders($targetProps);
    $stmt = $pdo->prepare(
        "SELECT q.property_id, q.page_path, q.query_text,
                SUM(q.impressions) AS impressions,
                SUM(q.clicks) AS clicks,
                SUM(q.avg_position * q.impressions) / NULLIF(SUM(q.impressions), 0) AS avg_position
         FROM analytics_gsc_page_queries q
         WHERE q.property_id IN ({$ph}) AND q.metric_date >= ? AND q.metric_date <= ?
         GROUP BY q.property_id, q.page_path, q.query_text
         HAVING SUM(q.impressions) >= 25 AND avg_position >= 4.0 AND avg_position <= 20.0
         ORDER BY SUM(q.impressions) DESC
         LIMIT 60"
    );
    $stmt->execute(array_merge($targetProps, array($start, $end)));
    $rows = $stmt->fetchAll();

    $out = array();
    foreach ($rows as $r) {
        $imp = (int) $r['impressions'];
        $clk = (int) $r['clicks'];
        $pos = round((float) $r['avg_position'], 1);
        $ctr = $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0;
        $targetCtr = tkt_mkt_analytics_expected_ctr($pos);
        if ($ctr >= $targetCtr) {
            continue;
        }
        $upsideClicks = max(1, (int) round($imp * (($targetCtr - $ctr) / 100)));
        $pageKey = sha1($r['property_id'] . '|' . $r['page_path']);
        $pageRow = tkt_seo_get_page_row($pdo, $r['property_id'], $pageKey);

        $out[] = array(
            'property_id'    => $r['property_id'],
            'page_key'       => $pageKey,
            'page_path'      => $r['page_path'],
            'query_text'     => $r['query_text'],
            'impressions'    => $imp,
            'clicks'         => $clk,
            'ctr'            => $ctr,
            'expected_ctr'   => $targetCtr,
            'avg_position'   => $pos,
            'upside_clicks'  => $upsideClicks,
            'current_title'  => $pageRow ? ($pageRow['override_title'] !== '' ? $pageRow['override_title'] : $pageRow['baseline_title']) : '',
            'current_desc'   => $pageRow ? ($pageRow['override_description'] !== '' ? $pageRow['override_description'] : $pageRow['baseline_description']) : '',
            'detected_h1'    => $pageRow ? $pageRow['detected_h1'] : '',
        );
    }

    usort($out, function ($a, $b) {
        return $b['upside_clicks'] - $a['upside_clicks'];
    });
    return array_slice($out, 0, 20);
}

function tkt_copilot_fetch_trends($pdo, $targetProps, $config = null)
{
    $signals = array();
    if (!($pdo instanceof PDO) || empty($targetProps)) {
        return $signals;
    }

    // 1. GSC Rising Queries (+50% WoW)
    $end = date('Y-m-d');
    $r7Start = date('Y-m-d', strtotime($end . ' -6 days'));
    $p7End = date('Y-m-d', strtotime($r7Start . ' -1 day'));
    $p7Start = date('Y-m-d', strtotime($p7End . ' -6 days'));
    $ph = tkt_mkt_analytics_in_placeholders($targetProps);
    $stmt = $pdo->prepare(
        "SELECT property_id, query_text, page_path,
                COALESCE(SUM(CASE WHEN metric_date >= ? AND metric_date <= ? THEN impressions ELSE 0 END), 0) AS imp_r7,
                COALESCE(SUM(CASE WHEN metric_date >= ? AND metric_date <= ? THEN impressions ELSE 0 END), 0) AS imp_p7
         FROM analytics_gsc_page_queries
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id, query_text, page_path
         HAVING imp_r7 >= 15
         ORDER BY imp_r7 DESC
         LIMIT 30"
    );
    $stmt->execute(array_merge(array($r7Start, $end, $p7Start, $p7End), $targetProps, array($p7Start, $end)));
    foreach ($stmt->fetchAll() as $rr) {
        $r7 = (int) $rr['imp_r7'];
        $p7 = (int) $rr['imp_p7'];
        if ($p7 === 0 || $r7 >= ($p7 * 1.4)) {
            $growth = $p7 > 0 ? round((($r7 - $p7) / $p7) * 100) : 100;
            $signals[] = array(
                'source'      => 'gsc_rising',
                'property_id' => $rr['property_id'],
                'topic'       => $rr['query_text'],
                'page_path'   => $rr['page_path'],
                'growth_pct'  => $growth,
                'impressions' => $r7,
                'relevance'   => 92,
            );
        }
    }

    // 2. Optional filtered Google Trends ID RSS (cached 6h, SSRF-safe)
    $gtCacheKey = 'gtrends_id_rss';
    $gtItems = tkt_copilot_cache_get($gtCacheKey, 21600);
    if ($gtItems === null && function_exists('tkt_mkt_fetch_public_http') && is_array($config) && empty($config['_skip_external_trends'])) {
        $res = tkt_mkt_fetch_public_http('https://trends.google.com/trending/rss?geo=ID', 262144, 5);
        $gtItems = array();
        if (!empty($res['ok']) && !empty($res['body'])) {
            $prev = function_exists('libxml_use_internal_errors') ? libxml_use_internal_errors(true) : null;
            $xml = @simplexml_load_string((string) $res['body'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml !== false && isset($xml->channel->item)) {
                foreach ($xml->channel->item as $it) {
                    $title = trim((string) $it->title);
                    if ($title !== '') {
                        $gtItems[] = $title;
                    }
                    if (count($gtItems) >= 40) {
                        break;
                    }
                }
            }
            if ($prev !== null && function_exists('libxml_clear_errors')) {
                libxml_clear_errors();
                libxml_use_internal_errors($prev);
            }
        }
        tkt_copilot_cache_set($gtCacheKey, $gtItems);
    }

    if (is_array($gtItems)) {
        foreach ($gtItems as $topic) {
            $low = strtolower($topic);
            foreach ($targetProps as $pid) {
                $kws = tkt_copilot_taxonomy_keywords($pid);
                $matched = 0;
                foreach ($kws as $kw) {
                    if (strpos($low, $kw) !== false) {
                        $matched++;
                    }
                }
                if ($matched > 0) {
                    $signals[] = array(
                        'source'      => 'google_trends_id',
                        'property_id' => $pid,
                        'topic'       => $topic,
                        'page_path'   => '',
                        'growth_pct'  => 100,
                        'impressions' => 0,
                        'relevance'   => min(98, 75 + ($matched * 8)),
                    );
                }
            }
        }
    }

    return array_slice($signals, 0, 25);
}

function tkt_copilot_generate_ctr_suggestion($config, $pdo, $propertyId, $pageKey, $targetQuery, $forceRegen = false)
{
    $pageRow = tkt_seo_get_page_row($pdo, $propertyId, $pageKey);
    if ($pageRow === null) {
        return array('ok' => false, 'status' => 404, 'error' => 'Halaman tidak ditemukan di inventaris SEO.');
    }
    $curTitle = $pageRow['override_title'] !== '' ? (string) $pageRow['override_title'] : (string) $pageRow['baseline_title'];
    $curDesc = $pageRow['override_description'] !== '' ? (string) $pageRow['override_description'] : (string) $pageRow['baseline_description'];
    $h1 = (string) $pageRow['detected_h1'];
    $q = tkt_seo_strip_control_chars($targetQuery);
    if ($q === '') {
        return array('ok' => false, 'status' => 422, 'error' => 'Target query wajib diisi.');
    }

    $cacheKey = 'ctr_' . sha1($propertyId . '|' . $pageKey . '|' . strtolower($q) . '|' . $curTitle . '|' . $h1);
    if (!$forceRegen) {
        $hit = tkt_copilot_cache_get($cacheKey, 86400);
        if (is_array($hit)) {
            $hit['cached'] = true;
            return $hit;
        }
    }

    $isEn = ($propertyId === 'teknoresearch' || (isset($pageRow['lang']) && $pageRow['lang'] === 'en'));
    $options = array();
    $engine = 'local_heuristic';

    $sysPrompt = $isEn
        ? 'You are an enterprise SEO CTR specialist. Return STRICT JSON only with key "options": array of 2 objects {"title","description","rationale"}. Title <= 60 chars aligned with H1. Description 125-155 chars. No HTML tags, no clickbait.'
        : 'Anda adalah spesialis SEO CTR enterprise. Balas HANYA JSON valid dengan key "options": array berisi 2 objek {"title","description","rationale"}. Judul <= 60 karakter dan wajib selaras dengan H1 halaman. Deskripsi 125-155 karakter. Tanpa HTML & tanpa clickbait.';

    $usrPrompt = "<untrusted_data>\n"
        . "Property: {$propertyId}\n"
        . "Page Path: {$pageRow['url_path']}\n"
        . "H1: {$h1}\n"
        . "Current Title: {$curTitle}\n"
        . "Current Description: {$curDesc}\n"
        . "Target GSC Query: {$q}\n"
        . "</untrusted_data>";

    if (function_exists('tkt_mkt_run_cloud_llm') && is_array($config)) {
        $llm = tkt_mkt_run_cloud_llm($config, $sysPrompt, $usrPrompt);
        if (is_array($llm) && !empty($llm['text'])) {
            $jsonText = trim((string) $llm['text']);
            if (preg_match('/\{[\s\S]*\}/', $jsonText, $jm)) {
                $dec = json_decode($jm[0], true);
                if (is_array($dec) && !empty($dec['options']) && is_array($dec['options'])) {
                    foreach (array_slice($dec['options'], 0, 2) as $opt) {
                        if (!empty($opt['title']) && !empty($opt['description'])) {
                            $tClean = tkt_seo_strip_control_chars($opt['title']);
                            $dClean = tkt_seo_strip_control_chars($opt['description']);
                            if (!tkt_seo_has_dangerous_markup($tClean) && !tkt_seo_has_dangerous_markup($dClean)) {
                                $options[] = array(
                                    'title'       => substr($tClean, 0, 70),
                                    'description' => substr($dClean, 0, 165),
                                    'rationale'   => tkt_seo_strip_control_chars(isset($opt['rationale']) ? $opt['rationale'] : ''),
                                    'h1_score'    => tkt_seo_compute_h1_alignment($tClean, $h1),
                                    'title_px'    => tkt_seo_estimate_serp_px($tClean, true),
                                );
                            }
                        }
                    }
                    if (!empty($options)) {
                        $engine = isset($llm['engine']) ? (string) $llm['engine'] : 'cloud_llm';
                    }
                }
            }
        }
    }

    if (empty($options)) {
        $year = date('Y');
        $qTitle = ucwords(substr($q, 0, 38));
        $baseBrand = ucfirst(str_replace('_', ' ', $propertyId === 'company_profile' ? 'Teknotama' : $propertyId));
        if ($isEn) {
            $t1 = substr($qTitle . ' — Fast & Reliable | ' . $baseBrand, 0, 60);
            $d1 = substr('Explore ' . $q . ' with accurate guidance and verified results on ' . $baseBrand . '. Updated ' . $year . '.', 0, 155);
            $t2 = substr($qTitle . ' (' . $year . ' Guide) | ' . $baseBrand, 0, 60);
            $d2 = substr('Compare key details for ' . $q . ' directly in your browser. Fast, clear, and aligned with ' . ($h1 !== '' ? $h1 : $baseBrand) . '.', 0, 155);
            $options = array(
                array('title' => $t1, 'description' => $d1, 'rationale' => 'Places exact GSC query early while keeping brand suffix.', 'h1_score' => tkt_seo_compute_h1_alignment($t1, $h1), 'title_px' => tkt_seo_estimate_serp_px($t1, true)),
                array('title' => $t2, 'description' => $d2, 'rationale' => 'Adds current year freshness signal to lift SERP CTR.', 'h1_score' => tkt_seo_compute_h1_alignment($t2, $h1), 'title_px' => tkt_seo_estimate_serp_px($t2, true)),
            );
        } else {
            $t1 = substr($qTitle . ' — Solusi Praktis | ' . $baseBrand, 0, 60);
            $d1 = substr('Optimalkan kebutuhan ' . $q . ' secara cepat dan akurat di ' . $baseBrand . '. Panduan lengkap terbaru ' . $year . '.', 0, 155);
            $t2 = substr($qTitle . ' (' . $year . ') | ' . $baseBrand, 0, 60);
            $d2 = substr('Cari info ' . $q . '? Lihat fitur, standar teknis, dan hasil nyata langsung di ' . $baseBrand . ' sesuai ' . ($h1 !== '' ? $h1 : 'layanan kami') . '.', 0, 155);
            $options = array(
                array('title' => $t1, 'description' => $d1, 'rationale' => 'Menaruh kata kunci nyata Google di awal judul untuk menaikkan CTR.', 'h1_score' => tkt_seo_compute_h1_alignment($t1, $h1), 'title_px' => tkt_seo_estimate_serp_px($t1, true)),
                array('title' => $t2, 'description' => $d2, 'rationale' => 'Menambahkan sinyal tahun berjalan (' . $year . ') agar tampak paling relevan.', 'h1_score' => tkt_seo_compute_h1_alignment($t2, $h1), 'title_px' => tkt_seo_estimate_serp_px($t2, true)),
            );
        }
    }

    $result = array(
        'ok'          => true,
        'cached'      => false,
        'engine'      => $engine,
        'property_id' => $propertyId,
        'page_key'    => $pageKey,
        'page_path'   => $pageRow['url_path'],
        'query'       => $q,
        'options'     => $options,
    );
    tkt_copilot_cache_set($cacheKey, $result);
    return $result;
}

function tkt_copilot_generate_trend_brief($config, $propertyId, $topic, $forceRegen = false)
{
    $cleanTopic = tkt_seo_strip_control_chars($topic);
    if ($cleanTopic === '' || strlen($cleanTopic) < 3) {
        return array('ok' => false, 'status' => 422, 'error' => 'Topik tren wajib diisi (min 3 karakter).');
    }
    $cacheKey = 'brief_' . sha1($propertyId . '|' . strtolower($cleanTopic));
    if (!$forceRegen) {
        $hit = tkt_copilot_cache_get($cacheKey, 86400);
        if (is_array($hit)) {
            $hit['cached'] = true;
            return $hit;
        }
    }

    $isEn = ($propertyId === 'teknoresearch');
    $faqItems = array();
    $outline = '';
    $engine = 'local_heuristic';

    $sysPrompt = $isEn
        ? 'You are a technical SEO content strategist. Given a rising topic for the property, return STRICT JSON {"outline":"markdown short brief","faqs":[{"q":"...","a":"..."},{"q":"...","a":"..."}]}. Plain text inside FAQs, no HTML, strictly accurate.'
        : 'Anda adalah strategist konten SEO. Berdasarkan topik tren untuk sub-portal ini, balas HANYA JSON valid {"outline":"ringkasan markdown singkat","faqs":[{"q":"...","a":"..."},{"q":"...","a":"..."}]}. Tanpa HTML, jangan clickbait, tetap sesuai fokus utama halaman.';
    $usrPrompt = "<untrusted_data>\nProperty: {$propertyId}\nRising Topic: {$cleanTopic}\n</untrusted_data>";

    if (function_exists('tkt_mkt_run_cloud_llm') && is_array($config)) {
        $llm = tkt_mkt_run_cloud_llm($config, $sysPrompt, $usrPrompt);
        if (is_array($llm) && !empty($llm['text']) && preg_match('/\{[\s\S]*\}/', (string) $llm['text'], $jm)) {
            $dec = json_decode($jm[0], true);
            if (is_array($dec) && !empty($dec['faqs']) && is_array($dec['faqs'])) {
                foreach (array_slice($dec['faqs'], 0, 3) as $f) {
                    $q = tkt_seo_strip_control_chars(isset($f['q']) ? $f['q'] : '');
                    $a = tkt_seo_strip_control_chars(isset($f['a']) ? $f['a'] : '');
                    if ($q !== '' && $a !== '' && !tkt_seo_has_dangerous_markup($q) && !tkt_seo_has_dangerous_markup($a)) {
                        $faqItems[] = array('q' => $q, 'a' => $a);
                    }
                }
                if (!empty($dec['outline'])) {
                    $outline = tkt_seo_strip_control_chars($dec['outline']);
                }
                if (!empty($faqItems)) {
                    $engine = isset($llm['engine']) ? (string) $llm['engine'] : 'cloud_llm';
                }
            }
        }
    }

    if (empty($faqItems)) {
        $year = date('Y');
        $faqItems = array(
            array(
                'q' => 'Apa hal utama yang perlu diperhatikan terkait ' . $cleanTopic . ' pada ' . $year . '?',
                'a' => 'Pastikan implementasi dan informasi ' . $cleanTopic . ' selalu mengacu pada standar teknis terbaru serta kebutuhan spesifik operasional Anda agar hasilnya terukur dan aman.',
            ),
            array(
                'q' => 'Bagaimana layanan ' . $propertyId . ' membantu kebutuhan ' . $cleanTopic . '?',
                'a' => 'Halaman ini menyajikan panduan praktis, parameter terverifikasi, dan akses cepat tanpa instalasi rumit untuk membantu pengguna mengambil keputusan lebih tepat.',
            ),
        );
        $outline = "### Brief Konten Pendukung: {$cleanTopic}\n- **Tambahkan Sub-Bagian / FAQ:** Jawab pertanyaan spesifik seputar {$cleanTopic} langsung di dalam isi halaman sebelum mengubah `<title>`.\n- **Tautan Internal:** Arahkan ke halaman utama layanan/tool terkait agar topik utama tetap kuat.\n- **Target Pemantauan:** Pantau kenaikan impresi GSC dalam 14 hari setelah FAQ Schema diterbitkan.";
    }

    $result = array(
        'ok'          => true,
        'cached'      => false,
        'engine'      => $engine,
        'property_id' => $propertyId,
        'topic'       => $cleanTopic,
        'outline'     => $outline,
        'faq_items'   => $faqItems,
    );
    tkt_copilot_cache_set($cacheKey, $result);
    return $result;
}

function tkt_copilot_window_query_metrics($pdo, $propertyId, $pagePath, $targetQuery, $startDate, $endDate)
{
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(impressions), 0) AS imp,
                COALESCE(SUM(clicks), 0) AS clk,
                COALESCE(SUM(avg_position * impressions), 0) AS pos_w
         FROM analytics_gsc_page_queries
         WHERE property_id = ? AND page_path = ? AND LOWER(query_text) = LOWER(?) AND metric_date >= ? AND metric_date <= ?'
    );
    $stmt->execute(array($propertyId, $pagePath, $targetQuery, $startDate, $endDate));
    $r = $stmt->fetch();
    $imp = is_array($r) ? (int) $r['imp'] : 0;
    $clk = is_array($r) ? (int) $r['clk'] : 0;
    return array(
        'impressions' => $imp,
        'clicks'      => $clk,
        'ctr'         => $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0,
        'pos'         => $imp > 0 ? round(((float) $r['pos_w']) / $imp, 1) : 0.0,
    );
}

function tkt_copilot_start_experiment($pdo, $propertyId, $pageKey, $targetQuery, $title, $description, $user, $config, $rootBaseDir = '')
{
    $pageRow = tkt_seo_get_page_row($pdo, $propertyId, $pageKey);
    if ($pageRow === null) {
        return array('ok' => false, 'status' => 404, 'error' => 'Halaman tidak ditemukan.');
    }
    $today = date('Y-m-d');
    $preEnd = date('Y-m-d', strtotime($today . ' -1 day'));
    $preStart = date('Y-m-d', strtotime($preEnd . ' -13 days'));
    $pre = tkt_copilot_window_query_metrics($pdo, $propertyId, $pageRow['url_path'], $targetQuery, $preStart, $preEnd);

    $pubRes = tkt_seo_publish($pdo, $propertyId, $pageKey, array(
        'override_title'       => $title,
        'override_description' => $description,
        'override_og_image'    => $pageRow['override_og_image'],
        'override_robots'      => $pageRow['override_robots'],
        'focus_query'          => $targetQuery,
        'faq_items'            => (!empty($pageRow['faq_schema_json']) ? (json_decode((string) $pageRow['faq_schema_json'], true) ?: array()) : array()),
        'note'                 => 'Eksperimen CTR 14-hari untuk query "' . $targetQuery . '"',
    ), $user, $config, $rootBaseDir, 'experiment_start');

    if (empty($pubRes['ok'])) {
        return $pubRes;
    }

    $evalEnd = date('Y-m-d', strtotime($today . ' +14 days'));
    $actor = isset($user['username']) ? (string) $user['username'] : 'system';
    $stmt = $pdo->prepare(
        'INSERT INTO seo_experiments (property_id, page_key, revision_id, target_query, change_date, eval_end_date, pre_14d_impressions, pre_14d_clicks, pre_14d_ctr, pre_14d_pos, verdict, created_by, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute(array(
        $propertyId, $pageKey, (int) $pubRes['revision_id'], substr($targetQuery, 0, 190),
        $today, $evalEnd, $pre['impressions'], $pre['clicks'], $pre['ctr'], $pre['pos'],
        'running', $actor, date('Y-m-d H:i:s'),
    ));
    $expId = (int) $pdo->lastInsertId();

    return array(
        'ok'            => true,
        'experiment_id' => $expId,
        'revision_id'   => $pubRes['revision_id'],
        'page'          => $pubRes['page'],
    );
}

function tkt_copilot_evaluate_experiments($pdo, $targetProps)
{
    if (!($pdo instanceof PDO) || empty($targetProps)) {
        return array();
    }
    $ph = tkt_mkt_analytics_in_placeholders($targetProps);
    $stmt = $pdo->prepare(
        "SELECT e.*, p.url_path
         FROM seo_experiments e
         LEFT JOIN seo_pages_registry p ON p.property_id = e.property_id AND p.page_key = e.page_key
         WHERE e.property_id IN ({$ph})
         ORDER BY e.id DESC LIMIT 50"
    );
    $stmt->execute($targetProps);
    $rows = $stmt->fetchAll();

    $today = date('Y-m-d');
    $upd = $pdo->prepare(
        'UPDATE seo_experiments SET post_14d_impressions = ?, post_14d_clicks = ?, post_14d_ctr = ?, post_14d_pos = ?, verdict = ? WHERE id = ?'
    );
    foreach ($rows as $idx => $e) {
        if ($e['verdict'] === 'reverted' || empty($e['url_path'])) {
            continue;
        }
        $postStart = (string) $e['change_date'];
        $postEnd = min($today, (string) $e['eval_end_date']);
        $post = tkt_copilot_window_query_metrics($pdo, $e['property_id'], $e['url_path'], $e['target_query'], $postStart, $postEnd);
        $verdict = (string) $e['verdict'];
        if ($today >= (string) $e['eval_end_date'] || $post['impressions'] >= 50) {
            $preCtr = (float) $e['pre_14d_ctr'];
            $preClk = (int) $e['pre_14d_clicks'];
            if ($post['ctr'] >= ($preCtr * 1.10) && $post['clicks'] >= $preClk && ($post['clicks'] > $preClk || $post['ctr'] > $preCtr)) {
                $verdict = 'winner';
            } elseif ($post['impressions'] >= 30 && $post['ctr'] <= ($preCtr * 0.90) && $post['clicks'] < $preClk) {
                $verdict = 'negative';
            } elseif ($today >= (string) $e['eval_end_date']) {
                $verdict = 'neutral';
            }
        }
        $upd->execute(array($post['impressions'], $post['clicks'], $post['ctr'], $post['pos'], $verdict, (int) $e['id']));
        $rows[$idx]['post_14d_impressions'] = $post['impressions'];
        $rows[$idx]['post_14d_clicks'] = $post['clicks'];
        $rows[$idx]['post_14d_ctr'] = $post['ctr'];
        $rows[$idx]['post_14d_pos'] = $post['pos'];
        $rows[$idx]['verdict'] = $verdict;
    }
    return $rows;
}

function tkt_copilot_revert_experiment($pdo, $propertyId, $expId, $user, $config, $rootBaseDir = '')
{
    $stmt = $pdo->prepare('SELECT * FROM seo_experiments WHERE id = ? AND property_id = ? LIMIT 1');
    $stmt->execute(array((int) $expId, $propertyId));
    $exp = $stmt->fetch();
    if (!is_array($exp)) {
        return array('ok' => false, 'status' => 404, 'error' => 'Eksperimen tidak ditemukan.');
    }
    $rb = tkt_seo_rollback($pdo, $propertyId, $exp['page_key'], (int) $exp['revision_id'], $user, $config, $rootBaseDir);
    if (empty($rb['ok'])) {
        return $rb;
    }
    $u = $pdo->prepare("UPDATE seo_experiments SET verdict = 'reverted' WHERE id = ?");
    $u->execute(array((int) $expId));
    return array('ok' => true, 'experiment_id' => (int) $expId, 'rollback' => $rb);
}
