<?php
/**
 * Tekno AI Marketing v10.1 - Product Trend & Catalog-Gap Roadmap Radar
 * Supports TeknoGame (/games/) and TeknoTools (/teknotools/) with strict 2D RBAC scope isolation.
 *
 * 3-Signal Triangulation Engine:
 *  1) External Market & Search Intent Harvester (itch.io HTML5 RSS + Google Autocomplete ID, 12h cache)
 *  2) Live Dynamic Catalog-Gap Classifier (games/play/*.html JSON-LD + teknotools/config/tools.php
 *     + Read-Only Zero-PII TeknoTools Request Board SQLite bridge + SEO Anti-Cannibalization Guard)
 *  3) Internal Audience Appetite Bridge (TeknoAnalyticSystem AAT/QEI + GSC 28d Impressions)
 *
 * Security Controls (SECURITY.md Section 11):
 *  - SEC-V101-01: Strict 2D RBAC property scope (teknogame / teknotools) & editor role guard
 *  - SEC-V101-02: Hardcoded external URL allowlist via SSRF-safe tkt_mkt_fetch_public_http + 12h cache
 *  - SEC-V101-03: SQLITE3_OPEN_READONLY zero-PII read of teknotools.sqlite3 tool_requests
 *  - SEC-V101-04: Untrusted string sanitization, <untrusted_data> LLM prompt isolation, XSS-safe JSON
 *
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

/* ============================================================================
 * 1. SANITIZATION, TOKENIZATION & CACHE HELPERS
 * ============================================================================ */

function tkt_radar_clean_str($val, $maxLen = 140)
{
    $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $val);
    $s = str_replace(array('<', '>'), ' ', (string) $s);
    $s = trim((string) preg_replace('/\s+/', ' ', $s));
    if ($maxLen > 0) {
        if (function_exists('tkt_mkt_utf8_substr')) {
            return tkt_mkt_utf8_substr($s, $maxLen);
        }
        return substr($s, 0, $maxLen);
    }
    return $s;
}

function tkt_radar_norm_lower($text)
{
    $s = strtolower(tkt_radar_clean_str($text, 600));
    $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
    return trim((string) preg_replace('/\s+/', ' ', (string) $s));
}

function tkt_radar_contains_any_phrase($haystackNorm, $phrases)
{
    $matched = array();
    if ($haystackNorm === '' || !is_array($phrases)) {
        return $matched;
    }
    $padded = ' ' . $haystackNorm . ' ';
    foreach ($phrases as $ph) {
        $p = tkt_radar_norm_lower($ph);
        if ($p === '') {
            continue;
        }
        if (strpos($padded, ' ' . $p . ' ') !== false || (strlen($p) >= 5 && strpos($haystackNorm, $p) !== false)) {
            $matched[] = $ph;
        }
    }
    return $matched;
}

function tkt_radar_has_seo_collision($text)
{
    $norm = tkt_radar_norm_lower($text);
    if ($norm === '') {
        return array('collides' => false, 'zone' => '', 'reason' => '');
    }
    $boqTerms = array('kalkulator boq', 'boq jaringan', 'boq fiber', 'boq cctv', 'estimasi lan kantor', 'instalasi server');
    $hitBoq = tkt_radar_contains_any_phrase($norm, $boqTerms);
    if (!empty($hitBoq)) {
        return array(
            'collides' => true,
            'zone'     => 'company_profile',
            'reason'   => 'Topik ini bersinggungan dengan halaman utama B2B /kalkulator-boq-it.html. Sesuai aturan isolasi SEO AGENTS.md, hindari duplikasi kalkulator BOQ infrastruktur IT di TeknoTools.',
        );
    }
    $taxTerms = array('kalkulator pph', 'hitung pph', 'pajak penghasilan', 'coretax', 'faktur pajak', 'ppn 11', 'ppn 12', 'spt tahunan', 'pajak umkm 0 5', 'nppn');
    $hitTax = tkt_radar_contains_any_phrase($norm, $taxTerms);
    if (!empty($hitTax)) {
        return array(
            'collides' => true,
            'zone'     => 'teknotaxai',
            'reason'   => 'Topik perpajakan Indonesia (PPh/PPN/Coretax/SPT) sudah dikhususkan pada sub-portal /teknotaxai/ (TeknoTax AI). Gunakan cross-link ke TeknoTax AI agar tidak terjadi kanibalisasi keyword.',
        );
    }
    return array('collides' => false, 'zone' => '', 'reason' => '');
}

function tkt_radar_cache_path()
{
    return dirname(__DIR__) . '/data/product_radar_cache.json';
}

function tkt_radar_cache_read($cacheKey, $ttlSec = 43200)
{
    $file = tkt_radar_cache_path();
    if (!is_file($file) || !is_readable($file)) {
        return null;
    }
    $dec = json_decode((string) @file_get_contents($file), true);
    if (!is_array($dec) || !isset($dec[$cacheKey]) || !is_array($dec[$cacheKey])) {
        return null;
    }
    $entry = $dec[$cacheKey];
    if (!isset($entry['ts'], $entry['data'])) {
        return null;
    }
    if ($ttlSec > 0 && (time() - (int) $entry['ts']) > $ttlSec) {
        return null;
    }
    return $entry['data'];
}

function tkt_radar_cache_write($cacheKey, $payload)
{
    $file = tkt_radar_cache_path();
    $all = array();
    if (is_file($file) && is_readable($file)) {
        $dec = json_decode((string) @file_get_contents($file), true);
        if (is_array($dec)) {
            $all = $dec;
        }
    }
    $all[$cacheKey] = array(
        'ts'   => time(),
        'data' => $payload,
    );
    if (count($all) > 20) {
        uasort($all, function ($a, $b) {
            return ((int) $b['ts']) - ((int) $a['ts']);
        });
        $all = array_slice($all, 0, 20, true);
    }
    tkt_mkt_ensure_deny_htaccess(dirname($file));
    tkt_mkt_atomic_write_file($file, json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function tkt_radar_load_tools_registry_isolated($toolsPhpPath)
{
    if (!is_file($toolsPhpPath) || !is_readable($toolsPhpPath)) {
        return array();
    }
    try {
        $loaded = (static function ($p) {
            return require $p;
        })($toolsPhpPath);
        return is_array($loaded) ? $loaded : array();
    } catch (Exception $e) {
        return array();
    } catch (Throwable $e) {
        return array();
    }
}

/* ============================================================================
 * 2. LIVE DYNAMIC CATALOG DISCOVERY & READ-ONLY REQUEST BOARD BRIDGE
 * ============================================================================ */

function tkt_radar_discover_live_catalog($propertyId, $rootDir = '')
{
    $baseRoot = ($rootDir !== '' && is_dir($rootDir)) ? rtrim($rootDir, '/\\') : dirname(dirname(__DIR__));
    $items = array();
    $categories = array();
    $userRequests = array();
    $totalVotes = 0;

    if ($propertyId === 'teknogame') {
        $playFiles = @glob($baseRoot . '/games/play/*.html');
        if (is_array($playFiles)) {
            sort($playFiles);
            foreach ($playFiles as $file) {
                $slug = basename($file, '.html');
                if ($slug === '' || $slug === 'index') {
                    continue;
                }
                $raw = (string) @file_get_contents($file, false, null, 0, 36864);
                $name = ucwords(str_replace('-', ' ', $slug));
                $genre = 'Arkade';
                $desc = '';

                if ($raw !== '' && preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $raw, $matches)) {
                    foreach ($matches[1] as $jsonRaw) {
                        $jd = json_decode(trim($jsonRaw), true);
                        if (is_array($jd) && isset($jd['@type']) && $jd['@type'] === 'VideoGame') {
                            if (!empty($jd['name'])) {
                                $name = tkt_radar_clean_str($jd['name'], 100);
                            }
                            if (!empty($jd['genre'])) {
                                $gVal = is_array($jd['genre']) ? implode(', ', $jd['genre']) : (string) $jd['genre'];
                                $genre = tkt_radar_clean_str($gVal, 50);
                            }
                            if (!empty($jd['description'])) {
                                $desc = tkt_radar_clean_str($jd['description'], 240);
                            }
                            break;
                        }
                    }
                }
                if ($desc === '' && $raw !== '' && preg_match('#<meta\s+name=["\']description["\']\s+content=["\']([^"\']+)["\']#i', $raw, $dm)) {
                    $desc = tkt_radar_clean_str(html_entity_decode($dm[1], ENT_QUOTES, 'UTF-8'), 240);
                }

                $catKey = $genre !== '' ? $genre : 'Arkade';
                $categories[$catKey] = (isset($categories[$catKey]) ? (int) $categories[$catKey] : 0) + 1;
                $searchCorpus = tkt_radar_norm_lower($slug . ' ' . $name . ' ' . $genre . ' ' . $desc);

                $items[] = array(
                    'id'        => $slug,
                    'name'      => $name,
                    'category'  => $catKey,
                    'url_path'  => '/games/play/' . $slug,
                    'mode'      => 'html5_canvas',
                    'summary'   => $desc,
                    'norm_text' => $searchCorpus,
                );
            }
        }
    } elseif ($propertyId === 'teknotools') {
        $toolsPath = $baseRoot . '/teknotools/config/tools.php';
        $reg = tkt_radar_load_tools_registry_isolated($toolsPath);
        foreach ($reg as $tid => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $st = isset($meta['status']) ? (string) $meta['status'] : 'active';
            if ($st !== 'active') {
                continue;
            }
            $slugId = isset($meta['slugs']['id']) ? (string) $meta['slugs']['id'] : (string) $tid;
            $slugEn = isset($meta['slugs']['en']) ? (string) $meta['slugs']['en'] : $slugId;
            $nameId = isset($meta['card']['id']['name']) ? tkt_radar_clean_str($meta['card']['id']['name'], 100) : (string) $tid;
            $nameEn = isset($meta['card']['en']['name']) ? tkt_radar_clean_str($meta['card']['en']['name'], 100) : '';
            $tagId = isset($meta['card']['id']['tagline']) ? tkt_radar_clean_str($meta['card']['id']['tagline'], 220) : '';
            $cat = isset($meta['category']) ? tkt_radar_clean_str($meta['category'], 50) : 'utilities';
            $execMode = isset($meta['execution_mode']) ? tkt_radar_clean_str($meta['execution_mode'], 30) : 'client';
            $kws = array();
            if (!empty($meta['card']['id']['keywords']) && is_array($meta['card']['id']['keywords'])) {
                $kws = array_merge($kws, $meta['card']['id']['keywords']);
            }
            if (!empty($meta['card']['en']['keywords']) && is_array($meta['card']['en']['keywords'])) {
                $kws = array_merge($kws, $meta['card']['en']['keywords']);
            }

            $categories[$cat] = (isset($categories[$cat]) ? (int) $categories[$cat] : 0) + 1;
            $corpus = tkt_radar_norm_lower($tid . ' ' . $slugId . ' ' . $slugEn . ' ' . $nameId . ' ' . $nameEn . ' ' . $tagId . ' ' . implode(' ', $kws));

            $items[] = array(
                'id'        => (string) $tid,
                'name'      => $nameId,
                'category'  => $cat,
                'url_path'  => '/teknotools/id/' . $slugId . '/',
                'url_en'    => '/teknotools/en/' . $slugEn . '/',
                'mode'      => $execMode,
                'summary'   => $tagId,
                'norm_text' => $corpus,
            );
        }

        // SEC-V101-03: Strict Read-Only Zero-PII TeknoTools Request Board SQLite Bridge
        $reqDbPath = $baseRoot . '/teknotools/data/teknotools.sqlite3';
        if (function_exists('tkt_mkt_di_open_sqlite_readonly') && is_file($reqDbPath) && is_readable($reqDbPath)) {
            $conn = tkt_mkt_di_open_sqlite_readonly($reqDbPath);
            if ($conn !== null) {
                $rows = tkt_mkt_di_sqlite_query_all(
                    $conn,
                    "SELECT id, title, description, category, status, votes_count
                     FROM tool_requests
                     WHERE status != 'hidden'
                     ORDER BY votes_count DESC, id DESC
                     LIMIT 25"
                );
                tkt_mkt_di_sqlite_close($conn);

                foreach ($rows as $r) {
                    $rTitle = tkt_radar_clean_str(isset($r['title']) ? $r['title'] : '', 100);
                    if ($rTitle === '') {
                        continue;
                    }
                    $col = tkt_radar_has_seo_collision($rTitle . ' ' . (isset($r['description']) ? $r['description'] : ''));
                    if (!empty($col['collides'])) {
                        continue;
                    }
                    $votes = max(0, (int) (isset($r['votes_count']) ? $r['votes_count'] : 0));
                    $rStatus = tkt_radar_clean_str(isset($r['status']) ? $r['status'] : 'open', 24);
                    $totalVotes += $votes;
                    $userRequests[] = array(
                        'request_id'  => (int) (isset($r['id']) ? $r['id'] : 0),
                        'title'       => $rTitle,
                        'description' => tkt_radar_clean_str(isset($r['description']) ? $r['description'] : '', 200),
                        'category'    => tkt_radar_clean_str(isset($r['category']) ? $r['category'] : 'other', 40),
                        'status'      => $rStatus,
                        'votes_count' => $votes,
                        'norm_text'   => tkt_radar_norm_lower($rTitle . ' ' . (isset($r['description']) ? $r['description'] : '')),
                    );
                }
            }
        }
    }

    arsort($categories);
    return array(
        'property_id'   => $propertyId,
        'total_active'  => count($items),
        'items'         => $items,
        'categories'    => $categories,
        'user_requests' => $userRequests,
        'total_votes'   => $totalVotes,
    );
}

/* ============================================================================
 * 3. EXTERNAL MARKET & SEARCH AUTOCOMPLETE HARVESTER (SEC-V101-02)
 * ============================================================================ */

function tkt_radar_harvest_external_signals($propertyId, $config = null, $forceRefresh = false)
{
    $cacheKey = 'ext_v101_' . $propertyId;
    if (!$forceRefresh) {
        $cached = tkt_radar_cache_read($cacheKey, 43200);
        if (is_array($cached)) {
            $cached['cached'] = true;
            return $cached;
        }
    }

    $skipNet = (is_array($config) && !empty($config['_skip_external_trends'])) || !function_exists('tkt_mkt_fetch_public_http');
    $itchTitles = array();
    $autoQueries = array();
    $sourcesActive = array();

    if (!$skipNet) {
        if ($propertyId === 'teknogame') {
            // Hardcoded allowlisted RSS: itch.io HTML5 Web Games
            $itchRes = tkt_mkt_fetch_public_http('https://itch.io/games/tag-html5.xml', 196608, 4);
            if (!empty($itchRes['ok']) && !empty($itchRes['body'])) {
                $prev = function_exists('libxml_use_internal_errors') ? libxml_use_internal_errors(true) : null;
                $xml = @simplexml_load_string((string) $itchRes['body'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
                if ($xml !== false && isset($xml->channel->item)) {
                    foreach ($xml->channel->item as $it) {
                        $t = tkt_radar_clean_str((string) $it->title, 110);
                        $d = tkt_radar_clean_str(strip_tags((string) $it->description), 140);
                        if ($t !== '') {
                            $itchTitles[] = $t . ($d !== '' ? (' — ' . $d) : '');
                        }
                        if (count($itchTitles) >= 24) {
                            break;
                        }
                    }
                }
                if ($prev !== null && function_exists('libxml_clear_errors')) {
                    libxml_clear_errors();
                    libxml_use_internal_errors($prev);
                }
                if (!empty($itchTitles)) {
                    $sourcesActive[] = 'itch.io HTML5 Feed (' . count($itchTitles) . ')';
                }
            }

            $seeds = array('game online gratis ', 'game browser seru ', 'game mabar online ');
            foreach ($seeds as $sd) {
                $u = 'https://suggestqueries.google.com/complete/search?client=firefox&hl=id&gl=id&q=' . rawurlencode($sd);
                $sRes = tkt_mkt_fetch_public_http($u, 32768, 3);
                if (!empty($sRes['ok']) && !empty($sRes['body'])) {
                    $arr = json_decode((string) $sRes['body'], true);
                    if (is_array($arr) && isset($arr[1]) && is_array($arr[1])) {
                        foreach (array_slice($arr[1], 0, 8) as $sug) {
                            $cleanSug = tkt_radar_clean_str($sug, 90);
                            if ($cleanSug !== '' && !in_array($cleanSug, $autoQueries, true)) {
                                $autoQueries[] = $cleanSug;
                            }
                        }
                    }
                }
            }
            if (!empty($autoQueries)) {
                $sourcesActive[] = 'Google Autocomplete ID (' . count($autoQueries) . ')';
            }
        } elseif ($propertyId === 'teknotools') {
            $seeds = array('kalkulator online ', 'konverter pdf ', 'generator surat ', 'aplikasi web gratis umkm ');
            foreach ($seeds as $sd) {
                $u = 'https://suggestqueries.google.com/complete/search?client=firefox&hl=id&gl=id&q=' . rawurlencode($sd);
                $sRes = tkt_mkt_fetch_public_http($u, 32768, 3);
                if (!empty($sRes['ok']) && !empty($sRes['body'])) {
                    $arr = json_decode((string) $sRes['body'], true);
                    if (is_array($arr) && isset($arr[1]) && is_array($arr[1])) {
                        foreach (array_slice($arr[1], 0, 8) as $sug) {
                            $cleanSug = tkt_radar_clean_str($sug, 90);
                            $col = tkt_radar_has_seo_collision($cleanSug);
                            if ($cleanSug !== '' && empty($col['collides']) && !in_array($cleanSug, $autoQueries, true)) {
                                $autoQueries[] = $cleanSug;
                            }
                        }
                    }
                }
            }
            if (!empty($autoQueries)) {
                $sourcesActive[] = 'Google Autocomplete ID (' . count($autoQueries) . ')';
            }
        }
    }

    $sourcesActive[] = 'Matriks Arketipe 2026/2027 Terkurasi';
    $payload = array(
        'property_id'          => $propertyId,
        'cached'               => false,
        'network_attempted'    => !$skipNet,
        'fetched_at'           => date('Y-m-d H:i:s'),
        'itch_titles'          => $itchTitles,
        'autocomplete_queries' => $autoQueries,
        'sources_active'       => $sourcesActive,
    );
    tkt_radar_cache_write($cacheKey, $payload);
    return $payload;
}

/* ============================================================================
 * 4. INTERNAL FIRST-PARTY AUDIENCE APPETITE (TAS AAT/QEI + GSC 28D)
 * ============================================================================ */

function tkt_radar_compute_internal_appetite($pdo, $propertyId, $catalog)
{
    $out = array(
        'total_tas_views'    => 0,
        'portal_avg_aat_sec' => 0.0,
        'portal_avg_qei'     => 0.0,
        'total_gsc_imp'      => 0,
        'top_category'       => '',
        'top_category_note'  => 'Menunggu akumulasi sinyal perhatian aktif TeknoAnalyticSystem',
        'by_category'        => array(),
        'rising_gsc_queries' => array(),
    );
    if (!($pdo instanceof PDO)) {
        return $out;
    }

    $end = date('Y-m-d');
    $start = date('Y-m-d', strtotime($end . ' -27 days'));

    // Map catalog paths to category/genre
    $pathToCat = array();
    if (!empty($catalog['items']) && is_array($catalog['items'])) {
        foreach ($catalog['items'] as $it) {
            $p = rtrim((string) $it['url_path'], '/');
            $pathToCat[$p] = (string) $it['category'];
            if (!empty($it['url_en'])) {
                $pathToCat[rtrim((string) $it['url_en'], '/')] = (string) $it['category'];
            }
        }
    }

    // 1. TAS Page Daily (AAT & QEI per genre/category using exact tas_page_daily schema)
    $targetAatSec = ($propertyId === 'teknogame') ? 120.0 : 60.0;
    try {
        $stmt = $pdo->prepare(
            'SELECT page_path,
                    COALESCE(SUM(views), 0) AS views,
                    COALESCE(SUM(total_aat_sec), 0) AS aat_sum,
                    COALESCE(MAX(max_scroll_pct), 0) AS max_scroll,
                    COALESCE(SUM(utility_actions), 0) AS actions
             FROM tas_page_daily
             WHERE property_id = ? AND metric_date >= ? AND metric_date <= ?
             GROUP BY page_path'
        );
        $stmt->execute(array($propertyId, $start, $end));
        $totViews = 0;
        $totAat = 0.0;
        $totQeiWeighted = 0.0;
        $catAgg = array();

        foreach ($stmt->fetchAll() as $r) {
            $v = (int) $r['views'];
            if ($v <= 0) {
                continue;
            }
            $pClean = rtrim((string) $r['page_path'], '/');
            $aatSum = (float) $r['aat_sum'];
            $maxScroll = min(100.0, max(0.0, (float) $r['max_scroll']));
            $acts = (int) $r['actions'];
            $avgAatRow = $aatSum / $v;
            $avgActRow = ((float) $acts) / $v;
            $pageQei = (0.45 * min(100.0, ($avgAatRow / $targetAatSec) * 100.0))
                + (0.30 * $maxScroll)
                + (0.25 * min(100.0, 50.0 * $avgActRow));

            $totViews += $v;
            $totAat += $aatSum;
            $totQeiWeighted += ($pageQei * $v);

            $cat = isset($pathToCat[$pClean]) ? $pathToCat[$pClean] : '';
            if ($cat !== '') {
                if (!isset($catAgg[$cat])) {
                    $catAgg[$cat] = array('views' => 0, 'aat_sum' => 0.0, 'qei_weighted' => 0.0, 'actions' => 0);
                }
                $catAgg[$cat]['views'] += $v;
                $catAgg[$cat]['aat_sum'] += $aatSum;
                $catAgg[$cat]['qei_weighted'] += ($pageQei * $v);
                $catAgg[$cat]['actions'] += $acts;
            }
        }

        $out['total_tas_views'] = $totViews;
        $out['portal_avg_aat_sec'] = $totViews > 0 ? round($totAat / $totViews, 1) : 0.0;
        $out['portal_avg_qei'] = $totViews > 0 ? round($totQeiWeighted / $totViews, 1) : 0.0;

        $bestScore = -1.0;
        foreach ($catAgg as $catName => $ag) {
            $avgAat = $ag['views'] > 0 ? round($ag['aat_sum'] / $ag['views'], 1) : 0.0;
            $avgQei = $ag['views'] > 0 ? round($ag['qei_weighted'] / $ag['views'], 1) : 0.0;
            $out['by_category'][$catName] = array(
                'views'   => $ag['views'],
                'avg_aat' => $avgAat,
                'avg_qei' => $avgQei,
                'actions' => $ag['actions'],
            );
            $rankVal = ($avgQei * 0.6) + min(40.0, $ag['views'] * 1.5);
            if ($rankVal > $bestScore) {
                $bestScore = $rankVal;
                $out['top_category'] = $catName;
                $out['top_category_note'] = $catName . ' (QEI ' . round($avgQei) . '/100 • AAT ' . round($avgAat) . 'd • ' . $ag['views'] . ' view)';
            }
        }
    } catch (Exception $e) {
        // Ignore if table not populated yet
    } catch (Throwable $e) {
        // Ignore
    }

    // 2. GSC 28d Queries
    try {
        $gStmt = $pdo->prepare(
            'SELECT query_text, COALESCE(SUM(impressions), 0) AS imp, COALESCE(SUM(clicks), 0) AS clk
             FROM analytics_gsc_page_queries
             WHERE property_id = ? AND metric_date >= ? AND metric_date <= ?
             GROUP BY query_text
             ORDER BY imp DESC
             LIMIT 30'
        );
        $gStmt->execute(array($propertyId, $start, $end));
        $totImp = 0;
        foreach ($gStmt->fetchAll() as $gr) {
            $imp = (int) $gr['imp'];
            $totImp += $imp;
            if ($imp >= 5 && count($out['rising_gsc_queries']) < 15) {
                $out['rising_gsc_queries'][] = array(
                    'query'       => tkt_radar_clean_str($gr['query_text'], 90),
                    'impressions' => $imp,
                    'clicks'      => (int) $gr['clk'],
                );
            }
        }
        $out['total_gsc_imp'] = $totImp;
    } catch (Exception $e) {
        // Ignore
    } catch (Throwable $e) {
        // Ignore
    }

    if ($out['top_category'] === '' && !empty($catalog['categories'])) {
        $catKeys = array_keys($catalog['categories']);
        $topSupply = $catKeys[0];
        $out['top_category'] = $topSupply;
        $out['top_category_note'] = $topSupply . ' (' . $catalog['categories'][$topSupply] . ' produk aktif di katalog)';
    }

    return $out;
}

/* ============================================================================
 * 5. DOMAIN ARCHETYPE MATRICES (TEKNOGAME & TEKNOTOOLS)
 * ============================================================================ */

function tkt_radar_domain_archetypes($propertyId)
{
    if ($propertyId === 'teknogame') {
        return array(
            array(
                'id'               => 'tg-daily-word-nusantara',
                'title'            => 'Tebak Kata Harian Nusantara & Istilah Populer (Gaya Wordle / Katla)',
                'category_label'   => 'Teka-teki & Sosial Harian',
                'adjacent_cat'     => 'Teka-teki',
                'summary'          => 'Tebak 1 kata rahasia 5 huruf setiap hari (Bahasa Indonesia + mode Kuliner/Kota Daerah) dengan fitur salin kotak skor emoji ke WhatsApp/X tanpa spoiler.',
                'why_hot'          => 'Game kata harian memiliki retensi H+7 tertinggi di browser karena memicu FOMO sosial di grup WhatsApp kantor/kampus setiap pagi.',
                'core_tokens'      => array('wordle', 'katla', 'tebak kata', 'susun kata', 'tts', 'silang'),
                'trend_tokens'     => array('word', 'puzzle', 'kata', 'daily', 'quiz', 'tebak'),
                'base_market'      => 93,
                'feasibility'      => 100,
                'effort_badge'     => 'Ringan (3–4 Hari)',
                'tech_badge'       => '100% HTML5/JS + Kamus JSON Statis',
                'mobile_badge'     => 'Touch-First 360px (Keyboard Virtual In-Game)',
                'target_keywords'  => array('game tebak kata harian online', 'main wordle bahasa indonesia gratis', 'game asah otak kata tanpa download'),
            ),
            array(
                'id'               => 'tg-tower-defense-benteng',
                'title'            => 'Tower Defense: Benteng Rempah & Penjaga Jalur Nusantara',
                'category_label'   => 'Strategi',
                'adjacent_cat'     => 'Strategi',
                'summary'          => 'Strategi pertahanan jalur (grid/path Tower Defense) membangun menara panah, meriam bambu, & jebakan rempah menghadang gelombang perompak.',
                'why_hot'          => 'Katalog Strategi saat ini baru memiliki Catur; Tower Defense adalah genre #1 durasi bermain terpanjang (AAT > 6 menit/sesi) di portal HTML5.',
                'core_tokens'      => array('tower defense', 'menara pertahanan', 'turret', 'benteng jalur'),
                'trend_tokens'     => array('tower', 'defense', 'strategy', 'td', 'tactical', 'strategi'),
                'base_market'      => 91,
                'feasibility'      => 96,
                'effort_badge'     => 'Menengah (1–2 Minggu)',
                'tech_badge'       => 'HTML5 2D Canvas + Save Wave LocalStorage',
                'mobile_badge'     => 'Tap-to-Build Responsif Lanskap & Potret',
                'target_keywords'  => array('game tower defense browser gratis', 'main game strategi pertahanan online', 'tower defense html5 ringan'),
            ),
            array(
                'id'               => 'tg-idle-tycoon-minimarket',
                'title'            => 'Idle Tycoon: Simulator Bos Minimarket & Kedai Kopi 24 Jam',
                'category_label'   => 'Simulasi & Idle',
                'adjacent_cat'     => 'Arkade',
                'summary'          => 'Bangun warung kecil hingga jaringan minimarket modern: atur rak, rekrut kasir otomatis, buka cabang baru, dengan progres koin offline berbasis timestamp.',
                'why_hot'          => 'Berbeda dari Kopi Klotok/Pasar Terapung yang serba cepat, genre Idle/Incremental Tycoon membuat pemain kembali membuka situs setiap hari untuk klaim progres.',
                'core_tokens'      => array('idle', 'tycoon', 'clicker', 'minimarket', 'simulator toko'),
                'trend_tokens'     => array('idle', 'tycoon', 'simulator', 'shop', 'management', 'clicker'),
                'base_market'      => 90,
                'feasibility'      => 98,
                'effort_badge'     => 'Menengah (1 Minggu)',
                'tech_badge'       => 'HTML5 Canvas/DOM + Offline Delta Timestamp',
                'mobile_badge'     => '1-Thumb Portrait Friendly (360px)',
                'target_keywords'  => array('game simulator minimarket online', 'idle tycoon browser gratis', 'game jualan toko tanpa install'),
            ),
            array(
                'id'               => 'tg-drawing-guess-party',
                'title'            => 'Tebak Gambar & Coretan Kilat Mabar (Pass-and-Play / Room Ringan)',
                'category_label'   => 'Sosial & Party',
                'adjacent_cat'     => 'Sosial',
                'summary'          => 'Satu pemain menggambar kata acak bertema kocak Indonesia dalam 45 detik di kanvas sentuh, teman-teman menebak secepat mungkin untuk poin tertinggi.',
                'why_hot'          => 'Melengkapi kesuksesan Werewolf & Undercover di kategori Sosial untuk nongkrong/ice-breaking kantor tanpa perlu mengunduh aplikasi.',
                'core_tokens'      => array('tebak gambar', 'gartic', 'skribbl', 'menggambar', 'coretan'),
                'trend_tokens'     => array('draw', 'party', 'mabar', 'multiplayer', 'tebak', 'social'),
                'base_market'      => 89,
                'feasibility'      => 92,
                'effort_badge'     => 'Menengah (1 Minggu)',
                'tech_badge'       => 'HTML5 Touch Canvas Drawing + Pass-and-Play',
                'mobile_badge'     => 'Touch Stylus/Finger Canvas Anti-Scroll',
                'target_keywords'  => array('game tebak gambar mabar online', 'main tebak coretan di browser', 'party game nongkrong hp gratis'),
            ),
            array(
                'id'               => 'tg-2p-billiard-karambol',
                'title'            => 'Biliar 8-Ball & Karambol Klasik Fisika 2D (1P vs AI & 2P Bergantian)',
                'category_label'   => 'Olahraga & Meja',
                'adjacent_cat'     => 'Olahraga',
                'summary'          => 'Adu ketepatan sudut bidik & efek pantulan fisika 2D pada meja Biliar 8-Ball atau papan Karambol kayu khas pos ronda bersama teman di 1 layar.',
                'why_hot'          => 'Kategori Olahraga baru berisi Penalti & Badminton; Biliar dan Karambol memiliki volume pencarian kata kunci abadi (evergreen) sangat tinggi di Indonesia.',
                'core_tokens'      => array('billiard', 'biliar', '8 ball', 'pool', 'karambol', 'carrom'),
                'trend_tokens'     => array('pool', 'billiard', 'sports', 'physics', '2 player', 'olahraga'),
                'base_market'      => 88,
                'feasibility'      => 98,
                'effort_badge'     => 'Ringan–Menengah (5–7 Hari)',
                'tech_badge'       => 'HTML5 2D Rigid-Circle Physics + WebAudio',
                'mobile_badge'     => 'Drag-and-Release Aiming Presisi di Layar HP',
                'target_keywords'  => array('main biliar 8 ball online gratis', 'game karambol browser 2 pemain', 'billiard html5 tanpa download'),
            ),
            array(
                'id'               => 'tg-tile-connect-onet-batik',
                'title'            => 'Onet & Mahjong Tile Connect: Motif Batik, Jajanan & Ikon Nusantara',
                'category_label'   => 'Teka-teki Santai',
                'adjacent_cat'     => 'Teka-teki',
                'summary'          => 'Hubungkan pasangan ubin bergambar jajanan pasar & ikon budaya dengan maksimal 3 garis belokan sebelum waktu habis, dilengkapi tombol Acak & Petunjuk.',
                'why_hot'          => 'Game Onet Klasik adalah salah satu pencarian game kasual kantor terbesar di Indonesia lintas usia, berbeda mekanik dari Memory Flip maupun Block Blast.',
                'core_tokens'      => array('onet', 'mahjong', 'tile connect', 'match tile', 'link puzzle'),
                'trend_tokens'     => array('mahjong', 'tile', 'match', 'connect', 'onet', 'casual'),
                'base_market'      => 88,
                'feasibility'      => 100,
                'effort_badge'     => 'Ringan (3–5 Hari)',
                'tech_badge'       => '100% HTML5 Grid BFS Pathfinding + SVG Icons',
                'mobile_badge'     => 'Grid Responsif Otomatis Potret & Lanskap',
                'target_keywords'  => array('game onet klasik online gratis', 'main tile connect browser hp', 'mahjong connect tanpa install'),
            ),
            array(
                'id'               => 'tg-rhythm-gamelan-tap',
                'title'            => 'Rhythm Tap Nusantara: Ketukan Angklung, Gamelan & Synth Modern',
                'category_label'   => 'Musik & Arkade',
                'adjacent_cat'     => 'Arkade',
                'summary'          => 'Ketuk ubin nada yang meluncur mengikuti ketukan aransemen musik tradisional-modern (WebAudio Synthesizer prosedural ukuran file super kecil < 100 KB).',
                'why_hot'          => 'Belum ada satu pun game kategori Musik/Rhythm di 26 katalog aktif; kontennya sangat unik untuk branding budaya lokal TeknoGame.',
                'core_tokens'      => array('rhythm', 'piano tiles', 'musik', 'gamelan', 'angklung', 'beat'),
                'trend_tokens'     => array('rhythm', 'music', 'beat', 'piano', 'tap'),
                'base_market'      => 83,
                'feasibility'      => 96,
                'effort_badge'     => 'Menengah (5–7 Hari)',
                'tech_badge'       => 'WebAudio API Beat Clock + 60fps Canvas Lanes',
                'mobile_badge'     => 'Multi-Touch 4-Lane Portrait (360px)',
                'target_keywords'  => array('game piano tiles online browser', 'game musik rhythm html5 gratis', 'main musik tradisional online'),
            ),
            array(
                'id'               => 'tg-roguelite-survivor-expansion',
                'title'            => 'Arena Roguelite Bullet-Heaven 360° (Mode Baru / Sekuel Aksi Bertahan)',
                'category_label'   => 'Aksi & Roguelite',
                'adjacent_cat'     => 'Aksi',
                'summary'          => 'Bertahan 10 menit di arena terbuka 360° melawan ribuan kroco dengan serangan otomatis dan kombinasi evolusi senjata acak ala Vampire Survivors.',
                'why_hot'          => 'Genre Bullet-Heaven/Survivors mendominasi chart itch.io HTML5 global; sangat cocok dijadikan mode ekspansi/sekuel dari seri aksi TeknoGame.',
                'core_tokens'      => array('angkringan', 'mech', 'overdrive', 'survivor', 'gelombang'),
                'trend_tokens'     => array('survivor', 'roguelike', 'roguelite', 'bullet', 'arena', 'horde'),
                'base_market'      => 92,
                'feasibility'      => 95,
                'effort_badge'     => 'Menengah (1 Minggu)',
                'tech_badge'       => 'HTML5 Canvas Object-Pooling (1.000+ Sprite 60fps)',
                'mobile_badge'     => '1-Thumb Virtual Joystick Otomatis Menembak',
                'target_keywords'  => array('game survivor roguelite browser', 'main vampire survivors html5 gratis', 'game aksi bertahan hidup online'),
            ),
            array(
                'id'               => 'tg-suika-merge-expansion',
                'title'            => 'Mode Kombo Jajanan Pasar & Tantangan Harian Merge Physics',
                'category_label'   => 'Teka-teki Fisika',
                'adjacent_cat'     => 'Teka-teki',
                'summary'          => 'Ekspansi mekanik Suika Physics Drop dengan tema bertingkat baru (Jajanan Pasar / Kue Lebaran), power-up goyang wadah, & seed tantangan harian yang sama untuk semua pemain.',
                'why_hot'          => 'Meningkatkan replayability pemain setia game Merge yang sudah ada tanpa harus membangun mesin fisika dari nol.',
                'core_tokens'      => array('buah nusantara', 'merge', 'suika'),
                'trend_tokens'     => array('merge', 'suika', 'drop', 'fruit', 'physics'),
                'base_market'      => 86,
                'feasibility'      => 100,
                'effort_badge'     => 'Ringan (2–4 Hari)',
                'tech_badge'       => 'Reuse Engine 2D Physics + Seeded PRNG Harian',
                'mobile_badge'     => '1-Tap Drop Presisi di Layar Potret',
                'target_keywords'  => array('game suika merge indonesia', 'gabung kue jajanan pasar online', 'game merge fisika browser'),
            ),
            array(
                'id'               => 'tg-drift-racing-expansion',
                'title'            => 'Mode Ghost Time-Trial & Sirkuit Malam Antar-Kota (Upgrade Balap/Drift)',
                'category_label'   => 'Arkade & Balap',
                'adjacent_cat'     => 'Arkade',
                'summary'          => 'Tambahkan rekaman bayangan rekor terbaik (Ghost Replay di LocalStorage), cuaca hujan licin, dan pemilihan kendaraan lokal pada lini game balap/drift.',
                'why_hot'          => 'Fitur Ghost Replay memacu pemain mengulang balapan berkali-kali untuk mengalahkan rekor detiknya sendiri.',
                'core_tokens'      => array('becak', 'drift', 'balap'),
                'trend_tokens'     => array('drift', 'racing', 'car', 'drive', 'time trial'),
                'base_market'      => 84,
                'feasibility'      => 98,
                'effort_badge'     => 'Ringan (3–4 Hari)',
                'tech_badge'       => 'HTML5 Canvas + Ghost Coordinate Array',
                'mobile_badge'     => 'Tombol Belok Kiri/Kanan Besar di Jempol',
                'target_keywords'  => array('game drift online gratis browser', 'balap becak drift html5', 'game balapan ringan di hp'),
            ),
        );
    }

    // TeknoTools Archetypes (100% cPanel Shared Hosting Safe & Non-Cannibalizing)
    return array(
        array(
            'id'               => 'tt-pdf-sign-stamp',
            'title'            => 'Tanda Tangan PDF & Stempel Perusahaan Lokal (100% Client-Side)',
            'category_label'   => 'pdf-documents',
            'adjacent_cat'     => 'pdf-documents',
            'summary'          => 'Gambar tanda tangan di layar sentuh/mouse atau tempel PNG stempel transparan langsung ke halaman PDF pilihan tanpa mengunggah dokumen rahasia ke server.',
            'why_hot'          => 'Kebutuhan kerja hybrid & kontrak UMKM sangat tinggi; pustaka pdf-lib.min.js sudah tersedia di TeknoTools sehingga ukuran bundel tambahan nyaris 0 KB!',
            'core_tokens'      => array('tanda tangan pdf', 'sign pdf', 'esign', 'stempel pdf'),
            'trend_tokens'     => array('tanda tangan', 'sign pdf', 'pdf', 'stempel', 'dokumen'),
            'base_market'      => 95,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (3–4 Hari)',
            'tech_badge'       => '100% Client-Side JS (Reuse vendor/pdf-lib.min.js)',
            'mobile_badge'     => 'Kanvas Tanda Tangan Jari + Pinch Preview PDF',
            'target_keywords'  => array('tanda tangan pdf online gratis tanpa upload', 'tambah stempel di pdf browser', 'sign pdf aman privasi'),
        ),
        array(
            'id'               => 'tt-image-to-pdf-converter',
            'title'            => 'Konverter JPG/PNG ke PDF & Ekstrak Halaman PDF ke Gambar HD',
            'category_label'   => 'pdf-documents',
            'adjacent_cat'     => 'pdf-documents',
            'summary'          => 'Susun urutan banyak foto dokumen/KTP/struk menjadi 1 PDF A4 rapi (potret/lanskap, atur margin), atau simpan halaman PDF menjadi gambar PNG tajam.',
            'why_hot'          => 'Merupakan pasangan kata kunci dokumen bervolume tertinggi di Google Indonesia yang langsung menyambung alur Kompres Gambar <-> Gabung PDF.',
            'core_tokens'      => array('jpg ke pdf', 'gambar ke pdf', 'pdf ke jpg', 'image to pdf', 'pdf to image'),
            'trend_tokens'     => array('jpg ke pdf', 'pdf ke jpg', 'konverter pdf', 'convert pdf', 'foto ke pdf'),
            'base_market'      => 94,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (3–5 Hari)',
            'tech_badge'       => '100% Client-Side JS (Canvas + jsPDF / pdf-lib)',
            'mobile_badge'     => 'Ambil Foto Kamera HP Langsung Jadi PDF A4',
            'target_keywords'  => array('ubah jpg ke pdf online gratis', 'gabung foto jadi pdf a4 di hp', 'konversi gambar ke pdf tanpa batas'),
        ),
        array(
            'id'               => 'tt-umkm-hpp-margin-calc',
            'title'            => 'Kalkulator HPP, Margin Keuntungan & Potongan Admin Marketplace UMKM',
            'category_label'   => 'marketing-qr',
            'adjacent_cat'     => 'marketing-qr',
            'summary'          => 'Hitung Harga Pokok Produksi (bahan baku + kemasan + overhead), simulasi potongan biaya layanan marketplace/ojol, titik impas (BEP), & rekomendasi harga jual.',
            'why_hot'          => 'Sangat dicari penjual kuliner/retail online dan menjadi pengumpan akuisisi pengguna alami menuju aplikasi KasirKu POS tanpa bentrok dengan BOQ IT atau Pajak.',
            'core_tokens'      => array('kalkulator hpp', 'harga pokok produksi', 'margin harga jual', 'biaya admin marketplace', 'bep'),
            'trend_tokens'     => array('kalkulator', 'hpp', 'margin', 'harga jual', 'umkm', 'untung'),
            'base_market'      => 92,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (3–4 Hari)',
            'tech_badge'       => '100% Client-Side JS + Ekspor PDF/CSV Rincian HPP',
            'mobile_badge'     => 'Tabel Bahan Dinamis Ramah Layar 360px',
            'target_keywords'  => array('kalkulator hpp online gratis umkm', 'hitung harga jual dan potongan marketplace', 'cara hitung margin keuntungan makanan'),
        ),
        array(
            'id'               => 'tt-kwitansi-surat-jalan-pdf',
            'title'            => 'Generator Kwitansi Pembayaran, Surat Jalan & Tanda Terima Barang PDF',
            'category_label'   => 'marketing-qr',
            'adjacent_cat'     => 'marketing-qr',
            'summary'          => 'Buat Kwitansi bernomor otomatis lengkap dengan ejaan Terbilang Rupiah otomatis ("Satu Juta Lima Ratus Ribu Rupiah") serta Surat Jalan pengiriman A4/setengah halaman.',
            'why_hot'          => 'Melengkapi Pembuat Invoice PDF menjadi paket administrasi bisnis lengkap; fitur ejaan "Terbilang Rupiah Otomatis" sangat disukai staf admin Indonesia.',
            'core_tokens'      => array('kwitansi', 'surat jalan', 'tanda terima', 'delivery order', 'terbilang rupiah'),
            'trend_tokens'     => array('kwitansi', 'surat', 'nota', 'tanda terima', 'terbilang'),
            'base_market'      => 90,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (3–4 Hari)',
            'tech_badge'       => '100% Client-Side JS (Reuse vendor/jspdf.umd.min.js)',
            'mobile_badge'     => 'Form Cepat + Unduh PDF Siap Kirim WhatsApp',
            'target_keywords'  => array('buat kwitansi online pdf gratis', 'generator surat jalan barang a4', 'kwitansi digital terbilang otomatis'),
        ),
        array(
            'id'               => 'tt-pas-foto-crop-background',
            'title'            => 'Editor Ukuran Pas Foto Resmi (2x3, 3x4, 4x6) & Ganti Warna Latar',
            'category_label'   => 'image-media',
            'adjacent_cat'     => 'image-media',
            'summary'          => 'Potong rasio pas foto standar Indonesia (2x3, 3x4, 4x6 cm 300 DPI), sesuaikan warna latar merah (#db1514) / biru (#0b5ed7), & susun lembar siap cetak kertas 4R.',
            'why_hot'          => 'Lonjakan pencarian berulang sepanjang tahun setiap musim pendaftaran sekolah, kuliah, lamaran kerja, dan CPNS/BUMN.',
            'core_tokens'      => array('pas foto', 'ukuran 3x4', 'ukuran 4x6', 'latar merah biru', 'cetak 4r'),
            'trend_tokens'     => array('pas foto', '3x4', '4x6', 'latar', 'background', 'foto'),
            'base_market'      => 91,
            'feasibility'      => 96,
            'effort_badge'     => 'Menengah (5–7 Hari)',
            'tech_badge'       => '100% Client-Side Canvas 300-DPI Layout (0 Server RAM)',
            'mobile_badge'     => 'Panduan Garis Wajah & Bahu di Layar HP',
            'target_keywords'  => array('ubah ukuran pas foto 3x4 4x6 online', 'susun pas foto kertas 4r gratis', 'ganti latar pas foto merah biru'),
        ),
        array(
            'id'               => 'tt-bulk-watermark-product',
            'title'            => 'Bulk Watermark Logo & Frame Rasio 1:1 Foto Katalog Toko Online',
            'category_label'   => 'image-media',
            'adjacent_cat'     => 'image-media',
            'summary'          => 'Tempel watermark teks/logo toko secara massal ke puluhan foto produk sekaligus, seragamkan ukuran kotak 1:1 (1080x1080 WebP/JPG) langsung di browser.',
            'why_hot'          => 'Penjual online membutuhkan proteksi pencurian foto katalog tanpa harus membuka Photoshop satu per satu dan tanpa takut foto produknya bocor ke server luar.',
            'core_tokens'      => array('watermark', 'bulk resize', 'foto produk', 'batch image'),
            'trend_tokens'     => array('watermark', 'resize', 'produk', 'batch', 'gambar'),
            'base_market'      => 86,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (3–5 Hari)',
            'tech_badge'       => '100% Client-Side HTML5 Canvas Batch',
            'mobile_badge'     => 'Preset Posisi Pojok / Diagonal Anti-Miring',
            'target_keywords'  => array('pasang watermark foto online banyak sekaligus', 'resize foto produk 1x1 marketplace', 'watermark logo transparan gratis'),
        ),
        array(
            'id'               => 'tt-regex-cron-diff-tester',
            'title'            => 'Text Diff Checker, Regex Tester & Penerjemah Jadwal Cron Bahasa Indonesia',
            'category_label'   => 'developer-text',
            'adjacent_cat'     => 'developer-text',
            'summary'          => 'Bandingkan selisih 2 teks/kode berdampingan (line & word diff), uji pola Regular Expression real-time, dan terjemahkan ekspresi Cron 5-kolom ke kalimat Indonesia.',
            'why_hot'          => 'Memperkuat kategori Developer & Teks yang saat ini baru berisi 1 tool (JSON Formatter), menarik trafik organik harian dari programmer & sysadmin.',
            'core_tokens'      => array('diff checker', 'bandingkan teks', 'regex tester', 'cron expression'),
            'trend_tokens'     => array('regex', 'diff', 'compare text', 'cron', 'developer'),
            'base_market'      => 85,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (3–4 Hari)',
            'tech_badge'       => '100% Client-Side Vanilla JS (LCS Diff + RegExp)',
            'mobile_badge'     => 'Mode Unified Diff Otomatis di Layar Sempit 360px',
            'target_keywords'  => array('bandingkan perbedaan dua teks online', 'regex tester bahasa indonesia', 'arti jadwal cron job generator'),
        ),
        array(
            'id'               => 'tt-json-csv-jwt-expansion',
            'title'            => 'Ekspansi Developer Workbench: Konverter JSON ↔ CSV ↔ SQL & JWT Inspector',
            'category_label'   => 'developer-text',
            'adjacent_cat'     => 'developer-text',
            'summary'          => 'Tambahkan tab konversi instan JSON ke tabel CSV/Excel & INSERT SQL serta pemeriksa payload header/exp JWT lokal tanpa mengirim token rahasia ke jaringan.',
            'why_hot'          => 'Memperluas kegunaan halaman JSON Formatter yang sudah terindeks di Google agar menangkap long-tail query konversi data & debugging API.',
            'core_tokens'      => array('json formatter', 'json validator', 'json'),
            'trend_tokens'     => array('json to csv', 'jwt', 'json', 'csv', 'converter'),
            'base_market'      => 88,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (2–3 Hari)',
            'tech_badge'       => '100% Client-Side JS (Zero Token Leak)',
            'mobile_badge'     => 'Tab Input/Output Bersusun Rapi di Mobile',
            'target_keywords'  => array('konversi json ke csv excel online', 'jwt token decoder aman lokal', 'json formatter dan converter'),
        ),
        array(
            'id'               => 'tt-qr-vcard-utm-expansion',
            'title'            => 'Ekspansi Kartu Nama Digital (vCard QR), Event Kalender & UTM Link Builder',
            'category_label'   => 'marketing-qr',
            'adjacent_cat'     => 'marketing-qr',
            'summary'          => 'Perkaya QR Code & WhatsApp Generator dengan mode QR Kontak Kartu Nama (simpan nomor sekali scan), QR Jadwal Acara (.ics), dan perakit parameter UTM kampanye.',
            'why_hot'          => 'Menaikkan nilai guna bagi tim marketing dan peserta pameran B2B/UMKM di atas aset halaman QR yang sudah populer.',
            'core_tokens'      => array('qr code', 'link whatsapp', 'wa me'),
            'trend_tokens'     => array('qr vcard', 'utm builder', 'qr code', 'kartu nama digital'),
            'base_market'      => 85,
            'feasibility'      => 100,
            'effort_badge'     => 'Ringan (2–3 Hari)',
            'tech_badge'       => '100% Client-Side JS (Reuse vendor/qrcode.min.js)',
            'mobile_badge'     => 'Pratinjau QR Kontras Tinggi Mudah Dipindai',
            'target_keywords'  => array('buat qr code kartu nama kontak vcard', 'utm campaign link builder gratis', 'qr code jadwal kalender acara'),
        ),
        array(
            'id'               => 'tt-security-headers-expansion',
            'title'            => 'Ekspansi Audit Keamanan HTTP Headers (CSP, HSTS, X-Frame) & Skor Grade A–F',
            'category_label'   => 'security-network',
            'adjacent_cat'     => 'security-network',
            'summary'          => 'Tambahkan pemeriksaan header keamanan HTTP (CSP, HSTS, Permissions-Policy, X-Content-Type-Options) beserta saran perbaikan .htaccess/Nginx di Cek DNS & SSL.',
            'why_hot'          => 'Sangat selaras dengan lini bisnis keamanan jaringan PT Teknotama untuk menghasilkan prospek B2B berkualitas dari kalangan IT admin.',
            'core_tokens'      => array('cek dns', 'cek ssl', 'spf dmarc'),
            'trend_tokens'     => array('security headers', 'csp checker', 'ssl', 'dns', 'hsts'),
            'base_market'      => 84,
            'feasibility'      => 92,
            'effort_badge'     => 'Ringan (2–3 Hari)',
            'tech_badge'       => 'PHP 8.3 Micro-API HEAD Fetch SSRF-Safe + Cache SQLite',
            'mobile_badge'     => 'Kartu Skor A+ s.d. F Ringkas Tanpa Tabel Lebar',
            'target_keywords'  => array('cek http security headers website', 'audit csp dan hsts online', 'cek keamanan ssl dan header domain'),
        ),
    );
}

/* ============================================================================
 * 6. OPPORTUNITY SCORING ENGINE (BOS 0-100) & CATALOG-GAP CLASSIFIER
 * ============================================================================ */

function tkt_radar_match_catalog_overlap($coreTokens, $catalogItems)
{
    $matches = array();
    if (empty($coreTokens) || empty($catalogItems)) {
        return $matches;
    }
    foreach ($catalogItems as $item) {
        $hits = tkt_radar_contains_any_phrase($item['norm_text'], $coreTokens);
        if (!empty($hits)) {
            $matches[] = array(
                'id'       => $item['id'],
                'name'     => $item['name'],
                'url_path' => $item['url_path'],
                'category' => $item['category'],
            );
        }
    }
    return $matches;
}

function tkt_radar_build_opportunities($pdo, $propertyId, $config = null, $forceRefresh = false, $rootDir = '')
{
    if ($propertyId !== 'teknogame' && $propertyId !== 'teknotools') {
        return array('ok' => false, 'status' => 422, 'error' => 'Radar Produk hanya mendukung properti teknogame atau teknotools.');
    }

    $catalog = tkt_radar_discover_live_catalog($propertyId, $rootDir);
    $external = tkt_radar_harvest_external_signals($propertyId, $config, $forceRefresh);
    $appetite = tkt_radar_compute_internal_appetite($pdo, $propertyId, $catalog);
    $archetypes = tkt_radar_domain_archetypes($propertyId);

    $extNormPool = array();
    foreach ($external['itch_titles'] as $it) {
        $extNormPool[] = array('source' => 'itch.io HTML5', 'raw' => $it, 'norm' => tkt_radar_norm_lower($it));
    }
    foreach ($external['autocomplete_queries'] as $aq) {
        $extNormPool[] = array('source' => 'Google Autocomplete ID', 'raw' => $aq, 'norm' => tkt_radar_norm_lower($aq));
    }
    foreach ($appetite['rising_gsc_queries'] as $gq) {
        $extNormPool[] = array('source' => 'GSC Search (' . $gq['impressions'] . ' imp)', 'raw' => $gq['query'], 'norm' => tkt_radar_norm_lower($gq['query']));
    }

    $usedRequestIds = array();
    $opportunities = array();

    foreach ($archetypes as $arc) {
        $overlaps = tkt_radar_match_catalog_overlap($arc['core_tokens'], $catalog['items']);
        $gapType = empty($overlaps) ? 'new_gap' : 'expansion';
        $sGap = ($gapType === 'new_gap') ? 98 : 64;

        // Match external market signals
        $evidenceSignals = array();
        $extBoost = 0;
        foreach ($extNormPool as $ep) {
            $hits = tkt_radar_contains_any_phrase($ep['norm'], $arc['trend_tokens']);
            if (!empty($hits)) {
                $extBoost += 3;
                if (count($evidenceSignals) < 3) {
                    $evidenceSignals[] = $ep['source'] . ': "' . tkt_radar_clean_str($ep['raw'], 68) . '"';
                }
            }
        }

        // Match TeknoTools user request votes strictly on specific core_tokens
        $userVotes = 0;
        $matchedReqTitle = '';
        if ($propertyId === 'teknotools' && !empty($catalog['user_requests'])) {
            foreach ($catalog['user_requests'] as $ur) {
                $rHits = tkt_radar_contains_any_phrase($ur['norm_text'], $arc['core_tokens']);
                if (!empty($rHits)) {
                    $usedRequestIds[$ur['request_id']] = true;
                    $userVotes += (int) $ur['votes_count'];
                    if ($matchedReqTitle === '') {
                        $matchedReqTitle = $ur['title'];
                    }
                }
            }
            if ($matchedReqTitle !== '') {
                array_unshift($evidenceSignals, 'Request Board User: "' . $matchedReqTitle . '" (' . $userVotes . ' vote)');
            }
        }

        $sMarket = min(100, (int) $arc['base_market'] + min(8, $extBoost) + min(12, $userVotes * 3));

        // Internal appetite score from TAS & GSC
        $adjCat = $arc['adjacent_cat'];
        $sAppetite = 68;
        if (!empty($appetite['by_category'][$adjCat])) {
            $catStat = $appetite['by_category'][$adjCat];
            $portalQei = max(1.0, (float) $appetite['portal_avg_qei']);
            $ratio = ((float) $catStat['avg_qei']) / $portalQei;
            $sAppetite = (int) round(min(98, max(55, 70 + (($ratio - 1.0) * 35) + min(14, $catStat['views'] * 0.8))));
            if (count($evidenceSignals) < 4) {
                $evidenceSignals[] = 'TAS Audiens (' . $adjCat . '): QEI ' . round($catStat['avg_qei']) . '/100 • AAT ' . round($catStat['avg_aat']) . 'd';
            }
        } elseif ($appetite['total_tas_views'] > 0) {
            // Unexplored category while portal already has human traffic -> healthy whitespace experiment
            $sAppetite = 74;
        }

        if (empty($evidenceSignals)) {
            $evidenceSignals[] = 'Permintaan Evergreen Browser Indonesia (' . ($propertyId === 'teknogame' ? 'HTML5 Instant-Play' : 'Privasi Lokal Tanpa Install') . ')';
        }

        $sFeas = (int) $arc['feasibility'];
        $bos = (int) round((0.35 * $sMarket) + (0.25 * $sAppetite) + (0.25 * $sGap) + (0.15 * $sFeas));

        $opportunities[] = array(
            'id'              => $arc['id'],
            'property_id'     => $propertyId,
            'title'           => $arc['title'],
            'category_label'  => $arc['category_label'],
            'gap_type'        => $gapType,
            'from_user_board' => ($matchedReqTitle !== '' || $userVotes > 0),
            'user_votes'      => $userVotes,
            'summary'         => $arc['summary'],
            'why_hot'         => $arc['why_hot'],
            'bos_score'       => max(0, min(100, $bos)),
            'sub_scores'      => array(
                'market_trend'      => $sMarket,
                'internal_appetite' => $sAppetite,
                'catalog_gap'       => $sGap,
                'build_feasibility' => $sFeas,
            ),
            'effort_badge'    => $arc['effort_badge'],
            'tech_badge'      => $arc['tech_badge'],
            'mobile_badge'    => $arc['mobile_badge'],
            'overlaps'        => $overlaps,
            'evidence'        => array_slice($evidenceSignals, 0, 3),
            'target_keywords' => $arc['target_keywords'],
        );
    }

    // Promote standalone unmatched open/planned user requests from TeknoTools Request Board!
    if ($propertyId === 'teknotools' && !empty($catalog['user_requests'])) {
        foreach ($catalog['user_requests'] as $ur) {
            if (isset($usedRequestIds[$ur['request_id']])) {
                continue;
            }
            $stLow = strtolower($ur['status']);
            if ($stLow === 'shipped' || $stLow === 'done' || $stLow === 'completed' || $stLow === 'rejected') {
                continue;
            }
            $reqTokens = array_values(array_filter(explode(' ', $ur['norm_text']), function ($w) {
                return strlen($w) >= 4 && !in_array($w, array('tool', 'buat', 'untuk', 'online', 'gratis', 'aplikasi', 'generator'), true);
            }));
            $overlaps = tkt_radar_match_catalog_overlap(array_slice($reqTokens, 0, 4), $catalog['items']);
            $gapType = empty($overlaps) ? 'new_gap' : 'expansion';
            $sGap = ($gapType === 'new_gap') ? 96 : 62;
            $votes = (int) $ur['votes_count'];
            $sMarket = min(99, 76 + min(23, $votes * 4));
            $sAppetite = 78;
            $sFeas = 90;
            $bos = (int) round((0.35 * $sMarket) + (0.25 * $sAppetite) + (0.25 * $sGap) + (0.15 * $sFeas));

            $opportunities[] = array(
                'id'              => 'tt-req-' . $ur['request_id'],
                'property_id'     => 'teknotools',
                'title'           => $ur['title'],
                'category_label'  => $ur['category'] !== '' ? $ur['category'] : 'usulan-komunitas',
                'gap_type'        => $gapType,
                'from_user_board' => true,
                'user_votes'      => $votes,
                'summary'         => $ur['description'] !== '' ? $ur['description'] : ('Usulan langsung pengguna publik dari Papan Request TeknoTools (' . $votes . ' dukungan suara).'),
                'why_hot'         => 'Permintaan organik yang dikirim & didukung langsung oleh pengguna aktif TeknoTools di halaman publik.',
                'bos_score'       => max(0, min(100, $bos)),
                'sub_scores'      => array(
                    'market_trend'      => $sMarket,
                    'internal_appetite' => $sAppetite,
                    'catalog_gap'       => $sGap,
                    'build_feasibility' => $sFeas,
                ),
                'effort_badge'    => 'Evaluasi Tim (3–7 Hari)',
                'tech_badge'      => 'Client-Side JS / PHP 8.3 SQLite (cPanel-Safe)',
                'mobile_badge'    => 'Wajib Uji Responsif 360px–1440px',
                'overlaps'        => $overlaps,
                'evidence'        => array('Request Board TeknoTools: #' . $ur['request_id'] . ' (' . $votes . ' vote • status: ' . $ur['status'] . ')'),
                'target_keywords' => array(strtolower($ur['title']) . ' online gratis'),
            );
        }
    }

    usort($opportunities, function ($a, $b) {
        if ($b['bos_score'] !== $a['bos_score']) {
            return $b['bos_score'] - $a['bos_score'];
        }
        return $b['user_votes'] - $a['user_votes'];
    });

    $gapCount = 0;
    $expCount = 0;
    $userBackedCount = 0;
    foreach ($opportunities as $op) {
        if ($op['gap_type'] === 'new_gap') {
            $gapCount++;
        } else {
            $expCount++;
        }
        if (!empty($op['from_user_board'])) {
            $userBackedCount++;
        }
    }

    return array(
        'ok'            => true,
        'property_id'   => $propertyId,
        'generated_at'  => $external['fetched_at'],
        'cached_ext'    => !empty($external['cached']),
        'summary'       => array(
            'active_catalog_count' => $catalog['total_active'],
            'new_gap_count'        => $gapCount,
            'expansion_count'      => $expCount,
            'user_requests_count'  => count($catalog['user_requests']),
            'user_votes_total'     => $catalog['total_votes'],
            'user_backed_ideas'    => $userBackedCount,
            'external_signals_cnt' => count($external['itch_titles']) + count($external['autocomplete_queries']),
            'top_appetite_note'    => $appetite['top_category_note'],
            'sources_active'       => $external['sources_active'],
        ),
        'catalog_brief' => array(
            'total_active' => $catalog['total_active'],
            'categories'   => $catalog['categories'],
            'sample_names' => array_map(function ($x) {
                return $x['name'];
            }, array_slice($catalog['items'], 0, 14)),
        ),
        'raw_signals'   => array(
            'itch_sample'         => array_slice($external['itch_titles'], 0, 6),
            'autocomplete_sample' => array_slice($external['autocomplete_queries'], 0, 8),
            'gsc_rising_sample'   => array_slice($appetite['rising_gsc_queries'], 0, 6),
        ),
        'opportunities' => $opportunities,
        'formula_note'  => 'BOS (0–100) = round(0.35 * Tren_Pasar + 0.25 * Minat_Audiens_TAS_GSC + 0.25 * Celah_Katalog + 0.15 * Kelayakan_Teknis_cPanel_HTML5). Tim developer wajib melakukan validasi playtest/teknis sebelum sprint dimulai.',
    );
}

/* ============================================================================
 * 7. ZERO-WASTE 24H CACHED MINI-GDD (GAME) & MINI-PRD (TOOL) GENERATOR
 * ============================================================================ */

function tkt_radar_generate_product_spec($config, $propertyId, $ideaTitle, $categoryLabel = '', $forceRegen = false, $rootDir = '', $archetypeId = '')
{
    if ($propertyId !== 'teknogame' && $propertyId !== 'teknotools') {
        return array('ok' => false, 'status' => 422, 'error' => 'Properti harus teknogame atau teknotools.');
    }
    $cleanIdea = tkt_radar_clean_str($ideaTitle, 120);
    $cleanCat = tkt_radar_clean_str($categoryLabel, 60);
    $cleanArcId = tkt_radar_clean_str($archetypeId, 60);
    if ($cleanIdea === '' || strlen($cleanIdea) < 3) {
        return array('ok' => false, 'status' => 422, 'error' => 'Judul atau konsep ide produk minimal 3 karakter.');
    }

    if ($propertyId === 'teknotools') {
        $col = tkt_radar_has_seo_collision($cleanIdea);
        if (!empty($col['collides'])) {
            return array('ok' => false, 'status' => 422, 'error' => $col['reason']);
        }
    }

    $catalog = tkt_radar_discover_live_catalog($propertyId, $rootDir);
    $matchedArc = null;
    foreach (tkt_radar_domain_archetypes($propertyId) as $arcItem) {
        if (($cleanArcId !== '' && $arcItem['id'] === $cleanArcId) || strtolower($arcItem['title']) === strtolower($cleanIdea)) {
            $matchedArc = $arcItem;
            break;
        }
    }

    if ($matchedArc !== null) {
        $overlaps = tkt_radar_match_catalog_overlap($matchedArc['core_tokens'], $catalog['items']);
    } else {
        $ideaNorm = tkt_radar_norm_lower($cleanIdea);
        $stopWords = array(
            'game', 'main', 'online', 'gratis', 'tool', 'buat', 'kalkulator', 'generator',
            'aplikasi', 'nusantara', 'indonesia', 'kata', 'harian', 'populer', 'istilah',
            'gaya', 'mode', 'baru', 'resmi', 'ukuran', 'warna', 'latar', 'foto', 'gambar',
            'dokumen', 'file', 'data', 'teks', 'kode', 'lokal', 'browser', 'sistem', 'cepat'
        );
        $tokens = array_values(array_filter(explode(' ', $ideaNorm), function ($w) use ($stopWords) {
            return strlen($w) >= 4 && !in_array($w, $stopWords, true);
        }));
        $overlaps = tkt_radar_match_catalog_overlap(array_slice($tokens, 0, 5), $catalog['items']);
    }
    $gapType = empty($overlaps) ? 'new_gap' : 'expansion';

    $cacheKey = 'pradar_spec_' . sha1($propertyId . '|' . strtolower($cleanIdea) . '|' . $gapType);
    if (!$forceRegen && function_exists('tkt_copilot_cache_get')) {
        $hit = tkt_copilot_cache_get($cacheKey, 86400);
        if (is_array($hit) && !empty($hit['ok'])) {
            $hit['cached'] = true;
            return $hit;
        }
    }

    $overlapNames = array_map(function ($o) {
        return $o['name'] . ' (' . $o['url_path'] . ')';
    }, array_slice($overlaps, 0, 3));

    $specSections = array();
    $seoKeywords = array();
    $engine = 'deterministic_architect';

    // SEC-V101-04: Strict <untrusted_data> prompt isolation & JSON schema enforcement
    $isGame = ($propertyId === 'teknogame');
    $sysPrompt = $isGame
        ? 'Anda adalah Lead HTML5 Game Designer untuk portal TeknoGame (teknotama.com/games/). Balas HANYA JSON valid {"concept_pitch":"...","core_loop":"...","local_twist":"...","controls_ux":"...","tech_architecture":"...","seo_keywords":["...","...","..."]}. Tanpa tag HTML. Wajib ringan dijalankan di browser HP 360px & PC tanpa server game berat (murni HTML5 Canvas/WebAudio/LocalStorage).'
        : 'Anda adalah Lead Product Architect untuk portal TeknoTools (teknotama.com/teknotools/) di shared hosting cPanel PHP 8.3 + SQLite (tanpa Node/Python/FFmpeg daemon). Balas HANYA JSON valid {"concept_pitch":"...","core_loop":"...","local_twist":"...","controls_ux":"...","tech_architecture":"...","seo_keywords":["...","...","..."]}. Tanpa tag HTML. Jangan berbenturan dengan BOQ IT B2B atau konsultasi Pajak TeknoTax AI.';

    $usrPrompt = "<untrusted_data>\n"
        . "Property: {$propertyId}\n"
        . "Product Idea: {$cleanIdea}\n"
        . "Category/Genre: " . ($cleanCat !== '' ? $cleanCat : ($isGame ? 'HTML5 Browser Game' : 'Browser Utility')) . "\n"
        . "Catalog Status: " . ($gapType === 'new_gap' ? 'Celah Baru (Belum Ada di Katalog)' : ('Beririsan dengan: ' . implode(', ', $overlapNames))) . "\n"
        . "</untrusted_data>";

    if (function_exists('tkt_mkt_run_cloud_llm') && is_array($config)) {
        $llm = tkt_mkt_run_cloud_llm($config, $sysPrompt, $usrPrompt);
        if (is_array($llm) && !empty($llm['text']) && preg_match('/\{[\s\S]*\}/', (string) $llm['text'], $jm)) {
            $dec = json_decode($jm[0], true);
            if (is_array($dec) && !empty($dec['concept_pitch']) && !empty($dec['core_loop']) && !empty($dec['tech_architecture'])) {
                $specSections = array(
                    array('heading' => $isGame ? '1. Konsep Utama & Daya Tarik Pemain' : '1. Masalah Pengguna & Nilai Utama Tool', 'body' => tkt_radar_clean_str($dec['concept_pitch'], 420)),
                    array('heading' => $isGame ? '2. Core Gameplay Loop (30 Detik Pertama)' : '2. Alur Kerja (Input → Proses → Output Instan)', 'body' => tkt_radar_clean_str($dec['core_loop'], 480)),
                    array('heading' => $isGame ? '3. Sentuhan Unik Lokal / Diferensiasi TeknoGame' : '3. Fitur Unggulan Lokal & Slug Bilingual (ID/EN)', 'body' => tkt_radar_clean_str(isset($dec['local_twist']) ? $dec['local_twist'] : '', 420)),
                    array('heading' => $isGame ? '4. Kontrol Layar Sentuh HP (360px) & Keyboard PC' : '4. Ergonomi Layar HP (360px) & Privasi Pengguna', 'body' => tkt_radar_clean_str(isset($dec['controls_ux']) ? $dec['controls_ux'] : '', 420)),
                    array('heading' => '5. Arsitektur Teknis Aman Produksi', 'body' => tkt_radar_clean_str($dec['tech_architecture'], 480)),
                );
                if (!empty($dec['seo_keywords']) && is_array($dec['seo_keywords'])) {
                    foreach (array_slice($dec['seo_keywords'], 0, 4) as $kw) {
                        $ckw = tkt_radar_clean_str($kw, 80);
                        if ($ckw !== '') {
                            $seoKeywords[] = $ckw;
                        }
                    }
                }
                $engine = isset($llm['engine']) ? (string) $llm['engine'] : 'cloud_llm';
            }
        }
    }

    if (empty($specSections)) {
        $slugBase = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($cleanIdea)), '-');
        if (strlen($slugBase) > 36) {
            $slugBase = trim(substr($slugBase, 0, 36), '-');
        }
        if ($isGame) {
            $modeAdvice = ($gapType === 'new_gap')
                ? 'Bangun sebagai judul baru mandiri di repo Teknogames (`/games/play/' . $slugBase . '`) untuk membuka segmen pemain baru yang belum terlayani di ' . $catalog['total_active'] . ' game saat ini.'
                : 'Katalog sudah memiliki ' . implode(', ', $overlapNames) . '. Disarankan membangun ini sebagai Mode Permainan Baru / Sekuel Berfitur Pembeda agar tidak memecah retensi pemain.';
            $specSections = array(
                array(
                    'heading' => '1. Konsep Utama & Posisi di Katalog (' . $catalog['total_active'] . ' Game Aktif)',
                    'body'    => $cleanIdea . ' — dirancang untuk langsung dimainkan dalam < 2 detik di browser tanpa login rumit. ' . $modeAdvice,
                ),
                array(
                    'heading' => '2. Core Gameplay Loop (30 Detik Pertama)',
                    'body'    => 'Detik 0–5: tutorial visual 1-tap tanpa dinding teks panjang → Detik 5–45: aksi inti berirama cepat dengan umpan balik efek partikel & suara WebAudio → Akhir ronde: ringkasan skor tertinggi lokal + tombol Main Lagi instan & Bagikan Skor ke WhatsApp.',
                ),
                array(
                    'heading' => '3. Sentuhan Unik Lokal / Nusantara',
                    'body'    => 'Gunakan palet visual hangat khas suasana Indonesia, nama level/item yang dekat dengan keseharian lokal, serta lencana pencapaian (achievement) bertahap yang disimpan di localStorage perangkat.',
                ),
                array(
                    'heading' => '4. Kontrol Layar Sentuh HP (360px) & Keyboard PC',
                    'body'    => 'Wajib mendukung kedua input: area sentuh jempol >= 44x44px bebas scroll-bounce (`touch-action: none` di area kanvas) untuk layar potret/lanskap HP 360px, serta pintasan WASD / Panah + Spasi di PC.',
                ),
                array(
                    'heading' => '5. Arsitektur HTML5 Ringan & Sinkronisasi CI',
                    'body'    => '100% Client-Side HTML5 2D Canvas + WebAudio API sintetis/kompresi ringan (< 1.5 MB total aset WebP), dilengkapi JSON-LD `VideoGame` & `FAQPage` agar otomatis dioptimasi oleh `.github/scripts/optimize_games_seo.py`.',
                ),
            );
            $seoKeywords = ($matchedArc !== null && !empty($matchedArc['target_keywords']))
                ? $matchedArc['target_keywords']
                : array(
                    'main ' . strtolower(substr($cleanIdea, 0, 42)) . ' online gratis',
                    'game browser html5 tanpa download',
                    'game santai seru di hp dan laptop',
                );
        } else {
            $modeAdvice = ($gapType === 'new_gap')
                ? 'Daftarkan sebagai tool baru di `teknotools/config/tools.php` + konten bilingual `config/content/' . $slugBase . '.php` untuk memperluas ' . $catalog['total_active'] . ' tool aktif saat ini.'
                : 'Katalog sudah memiliki ' . implode(', ', $overlapNames) . '. Disarankan mengintegrasikan fitur ini sebagai Tab/Mode baru di dalam tool tersebut (atau cross-link `workflow_next`) agar otoritas SEO halaman makin kuat.';
            $specSections = array(
                array(
                    'heading' => '1. Masalah Pengguna & Posisi di Katalog (' . $catalog['total_active'] . ' Tool Aktif)',
                    'body'    => $cleanIdea . ' — menyelesaikan pekerjaan praktis pengguna Indonesia dalam 1 halaman bersih tanpa wajib daftar akun. ' . $modeAdvice,
                ),
                array(
                    'heading' => '2. Alur Kerja (Input → Proses → Output Instan)',
                    'body'    => 'ediakan tombol "Muat Contoh Data" 1-klik agar pengunjung baru langsung paham cara pakainya → validasi input real-time dengan pesan jelas → tombol Salin Hasil / Unduh File (PDF/WebP/CSV) instan.',
                ),
                array(
                    'heading' => '3. Rute Bilingual SEO & Konten Pendukung (ID / EN)',
                    'body'    => 'Siapkan slug `/teknotools/id/' . $slugBase . '/` dan `/teknotools/en/' . $slugBase . '/` lengkap dengan `SoftwareApplication` + `FAQPage` JSON-LD (4 pertanyaan nyata pengguna) dan `hreflang` timbal-balik.',
                ),
                array(
                    'heading' => '4. Ergonomi Mobile 360px & Jaminan Privasi (UU PDP)',
                    'body'    => 'Tampilkan badge kepercayaan "Diproses 100% Lokal di Browser Anda — File/Data Tidak Dikirim ke Server". Pastikan seluruh baris kontrol memakai `flex-wrap min-w-0` bebas horizontal overflow pada 360x640.',
                ),
                array(
                    'heading' => '5. Arsitektur Aman Shared Hosting cPanel (`ea-php83`)',
                    'body'    => 'Gunakan `execution_mode: client` (Vanilla ES6+ & vendor lokal `jspdf`/`pdf-lib`/`qrcode` bila perlu) sehingga beban CPU/RAM cPanel = 0. Bila butuh penyimpanan server, wajib PHP 8.3 + PDO SQLite ber-rate-limit & CSRF tanpa daemon Node/Python.',
                ),
            );
            if (strpos($specSections[1]['body'], 'ediakan') === 0) {
                $specSections[1]['body'] = 'S' . $specSections[1]['body'];
            }
            $seoKeywords = ($matchedArc !== null && !empty($matchedArc['target_keywords']))
                ? $matchedArc['target_keywords']
                : array(
                    strtolower(substr($cleanIdea, 0, 45)) . ' online gratis',
                    'aplikasi web ' . str_replace('-', ' ', $slugBase) . ' tanpa install',
                    'tool praktis aman privasi di browser',
                );
        }
    }

    $result = array(
        'ok'             => true,
        'cached'         => false,
        'engine'         => $engine,
        'property_id'    => $propertyId,
        'archetype_id'   => $cleanArcId,
        'spec_type'      => $isGame ? 'Mini-GDD (Game Design Document)' : 'Mini-PRD (Product & Tech Spec)',
        'idea_title'     => $cleanIdea,
        'category_label' => $cleanCat !== '' ? $cleanCat : ($isGame ? 'Game Browser HTML5' : 'Web Utility'),
        'gap_type'       => $gapType,
        'overlaps'       => $overlaps,
        'sections'       => $specSections,
        'seo_keywords'   => $seoKeywords,
        'generated_at'   => date('Y-m-d H:i:s'),
    );

    if (function_exists('tkt_copilot_cache_set')) {
        tkt_copilot_cache_set($cacheKey, $result);
    }
    return $result;
}
