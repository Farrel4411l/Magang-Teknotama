<?php
/**
 * Tekno AI Marketing - Official Email Sender, Daily Quota Throttle, Telegram Alerter & GAS Webhook
 * Strictly compatible with PHP 7.2+ (ea-php72). Zero unofficial WhatsApp APIs.
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/smtp_mailer.php';

function tkt_mkt_normalize_phone_wa($rawPhone)
{
    $digits = preg_replace('/\D+/', '', (string) $rawPhone);
    if ($digits === '') {
        return '';
    }
    if (substr($digits, 0, 1) === '0') {
        return '62' . substr($digits, 1);
    }
    if (substr($digits, 0, 2) !== '62') {
        return '62' . $digits;
    }
    return $digits;
}

function tkt_mkt_build_wa_url($rawPhone, $message)
{
    $waDigits = tkt_mkt_normalize_phone_wa($rawPhone);
    if ($waDigits === '') {
        return '';
    }
    return 'https://wa.me/' . $waDigits . '?text=' . rawurlencode((string) $message);
}

function tkt_mkt_get_outbound_quota($config)
{
    $today = date('Y-m-d');
    $limit = isset($config['outbound_daily_limit']) ? (int) $config['outbound_daily_limit'] : 25;
    $quota = tkt_mkt_read_json('outbound_quota', array('date' => $today, 'sent_count' => 0));
    if (!is_array($quota) || !isset($quota['date']) || $quota['date'] !== $today) {
        $quota = array('date' => $today, 'sent_count' => 0);
    }
    $sent = isset($quota['sent_count']) ? (int) $quota['sent_count'] : 0;
    return array(
        'date'       => $today,
        'sent_count' => $sent,
        'daily_limit' => $limit,
        'remaining'  => max(0, $limit - $sent),
    );
}

function tkt_mkt_consume_outbound_quota($config)
{
    $today = date('Y-m-d');
    $limit = isset($config['outbound_daily_limit']) ? (int) $config['outbound_daily_limit'] : 25;
    $res = tkt_mkt_mutate_json('outbound_quota', array('date' => $today, 'sent_count' => 0), function ($quota) use ($today, $limit) {
        if (!is_array($quota) || !isset($quota['date']) || $quota['date'] !== $today) {
            $quota = array('date' => $today, 'sent_count' => 0);
        }
        $sent = isset($quota['sent_count']) ? (int) $quota['sent_count'] : 0;
        if ($sent >= $limit) {
            return array(
                'data'   => $quota,
                'write'  => false,
                'result' => array(
                    'ok'    => false,
                    'quota' => array(
                        'date'        => $today,
                        'sent_count'  => $sent,
                        'daily_limit' => $limit,
                        'remaining'   => 0,
                    ),
                ),
            );
        }
        $quota['sent_count'] = $sent + 1;
        return array(
            'data'   => $quota,
            'write'  => true,
            'result' => array(
                'ok'    => true,
                'quota' => array(
                    'date'        => $today,
                    'sent_count'  => $quota['sent_count'],
                    'daily_limit' => $limit,
                    'remaining'   => max(0, $limit - $quota['sent_count']),
                ),
            ),
        );
    });
    if (!is_array($res)) {
        $q = tkt_mkt_get_outbound_quota($config);
        return array('ok' => false, 'quota' => $q);
    }
    return $res;
}

function tkt_mkt_render_email_html($business, $bodyText)
{
    $companyName = preg_replace('/["<>]/', '', str_replace(array("\r", "\n"), ' ', (string) $business['company_name']));
    $esc = function ($val) {
        return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
    };
    return "<!DOCTYPE html><html><body style='margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;'>"
        . "<div style='max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;'>"
        . "<div style='background:#090d16;padding:18px 24px;border-bottom:3px solid #d9141d;'>"
        . "<strong style='color:#ffffff;font-size:15px;'>" . $esc($companyName) . "</strong>"
        . "<span style='display:block;color:#cbd5e1;font-size:11px;margin-top:3px;'>" . $esc($business['industry_focus']) . "</span>"
        . "</div>"
        . "<div style='padding:24px;font-size:14px;line-height:1.65;color:#1e293b;white-space:pre-line;'>"
        . $esc($bodyText)
        . "</div>"
        . "<div style='background:#f1f5f9;padding:14px 24px;font-size:11px;color:#64748b;border-top:1px solid #e2e8f0;'>"
        . $esc($companyName) . " &bull; " . $esc($business['office_address']) . "<br>"
        . "Email: " . $esc($business['official_email']) . " | Telp: " . $esc($business['official_phone']) . " | " . $esc($business['domain'])
        . "</div></div></body></html>";
}

function tkt_mkt_send_email($config, $business, $toEmail, $toName, $subject, $bodyText, $overrideFromName = '', $overrideReplyTo = '')
{
    $safeTo = tkt_mkt_smtp_safe_envelope_email($toEmail);
    if ($safeTo === '') {
        return array('ok' => false, 'error' => 'Alamat email tujuan tidak valid.');
    }

    $safeSubject = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $subject));
    $safeFrom = tkt_mkt_smtp_safe_envelope_email((string) $config['email_from']);
    if ($safeFrom === '') {
        $safeFrom = 'noreply@teknotama.com';
    }
    $rawReplyTo = ($overrideReplyTo !== '' && tkt_mkt_smtp_safe_envelope_email($overrideReplyTo) !== '')
        ? tkt_mkt_smtp_safe_envelope_email($overrideReplyTo)
        : tkt_mkt_smtp_safe_envelope_email((string) $config['email_reply_to']);
    $safeReplyTo = $rawReplyTo !== '' ? $rawReplyTo : $safeFrom;
    $companyName = preg_replace('/[\x00-\x1F\x7F"<>\\\\,;]+/', '', (string) $business['company_name']);
    $fromLabel = $overrideFromName !== ''
        ? preg_replace('/[\x00-\x1F\x7F"<>\\\\,;]+/', '', (string) $overrideFromName)
        : $companyName;
    $safeToName = preg_replace('/[\x00-\x1F\x7F"<>\\\\,;]+/', '', trim((string) $toName));

    $htmlBody = tkt_mkt_render_email_html($business, $bodyText);

    $headers = array(
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . ($fromLabel !== '' ? ($fromLabel . ' ') : '') . '<' . $safeFrom . '>',
        'Reply-To: ' . ($fromLabel !== '' ? ($fromLabel . ' ') : '') . '<' . $safeReplyTo . '>',
    );

    $recipientHeader = $safeToName !== '' ? ($safeToName . ' <' . $safeTo . '>') : $safeTo;
    $sent = @mail($recipientHeader, $safeSubject, $htmlBody, implode("\r\n", $headers));
    if (!$sent) {
        return array(
            'ok' => false,
            'mail_sent' => false,
            'error' => 'Server PHP mail() gagal mengirim atau belum mengaktifkan SMTP relay di lingkungan lokal.',
        );
    }

    return array('ok' => true, 'mail_sent' => true, 'transport' => 'system_mail');
}

function tkt_mkt_build_user_signature($business, $user)
{
    if (!is_array($user) || empty($user)) {
        return '';
    }
    $customSig = isset($user['email_signature']) ? trim((string) $user['email_signature']) : '';
    if ($customSig !== '') {
        return $customSig;
    }
    $name = isset($user['full_name']) && $user['full_name'] !== '' ? trim((string) $user['full_name']) : (isset($user['username']) ? (string) $user['username'] : '');
    if ($name === '') {
        return '';
    }
    $roleTitle = isset($user['job_title']) && $user['job_title'] !== '' ? trim((string) $user['job_title']) : 'Tim Marketing & Solutions';
    $lines = array(
        'Hormat kami,',
        $name . ' — ' . $roleTitle,
        isset($business['company_name']) ? (string) $business['company_name'] : 'PT Teknotama Prakarsa Mulia',
    );
    $contacts = array();
    if (!empty($user['phone_wa'])) {
        $contacts[] = 'WA: +' . tkt_mkt_normalize_phone_wa($user['phone_wa']);
    }
    if (!empty($user['email']) && filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $contacts[] = 'Email: ' . trim((string) $user['email']);
    }
    if (!empty($contacts)) {
        $lines[] = implode(' | ', $contacts);
    }
    return implode("\n", $lines);
}

function tkt_mkt_append_user_signature($bodyText, $business, $user)
{
    $cleanBody = trim((string) $bodyText);
    $sig = tkt_mkt_build_user_signature($business, $user);
    if ($sig === '') {
        return $cleanBody;
    }
    $name = isset($user['full_name']) ? trim((string) $user['full_name']) : '';
    if ($name !== '' && stripos($cleanBody, $name) !== false) {
        return $cleanBody;
    }
    if (stripos($cleanBody, 'Hormat kami,') !== false) {
        return $cleanBody . "\n\n--\n" . $sig;
    }
    return $cleanBody . "\n\n" . $sig;
}

function tkt_mkt_send_email_as_user($config, $business, $userOrRef, $toEmail, $toName, $subject, $bodyText)
{
    $userRec = array();
    if (is_array($userOrRef) && !empty($userOrRef['username']) && function_exists('tkt_mkt_find_user_record')) {
        $fresh = tkt_mkt_find_user_record($userOrRef['username']);
        $userRec = is_array($fresh) ? $fresh : $userOrRef;
    } elseif (is_string($userOrRef) && $userOrRef !== '' && function_exists('tkt_mkt_find_user_record')) {
        $fresh = tkt_mkt_find_user_record($userOrRef);
        $userRec = is_array($fresh) ? $fresh : array();
    } elseif (is_array($userOrRef)) {
        $userRec = $userOrRef;
    }

    $finalBody = tkt_mkt_append_user_signature($bodyText, $business, $userRec);
    $fullName = isset($userRec['full_name']) && $userRec['full_name'] !== '' ? trim((string) $userRec['full_name']) : '';
    $brandShort = !empty($business['brand_short']) ? (string) $business['brand_short'] : (string) $business['company_name'];
    $fromName = $fullName !== '' ? ($fullName . ' — ' . $brandShort) : (string) $business['company_name'];
    $userEmail = (isset($userRec['email']) && filter_var($userRec['email'], FILTER_VALIDATE_EMAIL)) ? trim((string) $userRec['email']) : '';

    $smtpMode = isset($userRec['smtp_mode']) ? (string) $userRec['smtp_mode'] : 'system';
    if ($smtpMode === 'custom' && !empty($userRec['smtp_host']) && !empty($userRec['smtp_user']) && !empty($userRec['smtp_pass_enc'])) {
        $smtpPass = tkt_mkt_decrypt_secret($userRec['smtp_pass_enc'], $config);
        if ($smtpPass !== '') {
            $smtpRes = tkt_mkt_smtp_send(array(
                'host'       => $userRec['smtp_host'],
                'port'       => isset($userRec['smtp_port']) ? (int) $userRec['smtp_port'] : 587,
                'encryption' => isset($userRec['smtp_encryption']) ? (string) $userRec['smtp_encryption'] : 'tls',
                'user'       => $userRec['smtp_user'],
                'pass'       => $smtpPass,
            ), array(
                'from_email' => filter_var($userRec['smtp_user'], FILTER_VALIDATE_EMAIL) ? $userRec['smtp_user'] : ($userEmail !== '' ? $userEmail : $config['email_from']),
                'from_name'  => $fromName,
                'reply_to'   => $userEmail !== '' ? $userEmail : $userRec['smtp_user'],
                'to_email'   => $toEmail,
                'to_name'    => $toName,
                'subject'    => $subject,
                'html_body'  => tkt_mkt_render_email_html($business, $finalBody),
            ));
            return $smtpRes;
        }
    }

    $mailRes = tkt_mkt_send_email($config, $business, $toEmail, $toName, $subject, $finalBody, $fromName, $userEmail);
    if (!empty($mailRes['ok'])) {
        $mailRes['transport'] = 'system_mail';
    }
    return $mailRes;
}

function tkt_mkt_process_outbound_queue($config, $business, $triggeredBy = 'cron', $maxBatch = 5)
{
    $snapshot = tkt_mkt_read_json('outbound', array());
    if (!is_array($snapshot) || empty($snapshot)) {
        return array('ok' => true, 'processed' => 0, 'sent' => 0, 'failed' => 0, 'quota_reached' => false, 'errors' => array());
    }

    $nowTs = time();
    $processed = 0;
    $sent = 0;
    $failed = 0;
    $quotaReached = false;
    $errors = array();

    foreach ($snapshot as $item) {
        if ($processed >= $maxBatch) {
            break;
        }
        if (!is_array($item) || !isset($item['approval_status']) || $item['approval_status'] !== 'Scheduled' || empty($item['prospect_id'])) {
            continue;
        }
        $pid = (string) $item['prospect_id'];
        $schedAt = isset($item['scheduled_at']) ? trim((string) $item['scheduled_at']) : '';
        if ($schedAt !== '' && strtotime($schedAt) !== false && strtotime($schedAt) > $nowTs) {
            continue;
        }

        if (empty($item['ai_draft_subject']) || empty($item['ai_draft_body']) || empty($item['email'])) {
            tkt_mkt_mutate_json('outbound', array(), function ($curOut) use ($pid) {
                if (!is_array($curOut)) {
                    return array('data' => array(), 'write' => false);
                }
                foreach ($curOut as $i => $row) {
                    if (isset($row['prospect_id']) && $row['prospect_id'] === $pid && isset($row['approval_status']) && $row['approval_status'] === 'Scheduled') {
                        $curOut[$i]['approval_status'] = 'Failed';
                        $curOut[$i]['last_error'] = 'Email, subject, atau isi draf kosong.';
                        return array('data' => $curOut, 'write' => true);
                    }
                }
                return array('data' => $curOut, 'write' => false);
            });
            $failed++;
            $processed++;
            continue;
        }

        $quotaBefore = tkt_mkt_get_outbound_quota($config);
        if ($quotaBefore['remaining'] <= 0) {
            $quotaReached = true;
            break;
        }

        $queuedBy = isset($item['queued_by']) ? (string) $item['queued_by'] : '';
        $res = tkt_mkt_send_email_as_user($config, $business, $queuedBy, $item['email'], isset($item['pic_name']) ? $item['pic_name'] : '', $item['ai_draft_subject'], $item['ai_draft_body']);
        $processed++;
        if (empty($res['ok'])) {
            $errText = isset($res['error']) ? (string) $res['error'] : 'Gagal mengirim email.';
            tkt_mkt_mutate_json('outbound', array(), function ($curOut) use ($pid, $errText) {
                if (!is_array($curOut)) {
                    return array('data' => array(), 'write' => false);
                }
                foreach ($curOut as $i => $row) {
                    if (isset($row['prospect_id']) && $row['prospect_id'] === $pid && isset($row['approval_status']) && $row['approval_status'] === 'Scheduled') {
                        $curOut[$i]['approval_status'] = 'Failed';
                        $curOut[$i]['last_error'] = $errText;
                        return array('data' => $curOut, 'write' => true);
                    }
                }
                return array('data' => $curOut, 'write' => false);
            });
            $failed++;
            $errors[] = (isset($item['company_name']) ? $item['company_name'] : $pid) . ': ' . $errText;
            tkt_mkt_log('outbound', 'ERROR', 'Antrean gagal kirim ' . $pid . ': ' . $errText, $triggeredBy, $config);
            continue;
        }

        tkt_mkt_consume_outbound_quota($config);
        $transportUsed = isset($res['transport']) ? $res['transport'] : 'system_mail';
        $sentAt = date('Y-m-d H:i:s');
        tkt_mkt_mutate_json('outbound', array(), function ($curOut) use ($pid, $sentAt, $transportUsed) {
            if (!is_array($curOut)) {
                return array('data' => array(), 'write' => false);
            }
            foreach ($curOut as $i => $row) {
                if (isset($row['prospect_id']) && $row['prospect_id'] === $pid) {
                    $curOut[$i]['approval_status'] = 'Sent';
                    $curOut[$i]['sent_at'] = $sentAt;
                    $curOut[$i]['last_error'] = '';
                    $curOut[$i]['transport_used'] = $transportUsed;
                    return array('data' => $curOut, 'write' => true);
                }
            }
            return array('data' => $curOut, 'write' => false);
        });
        $sent++;
        tkt_mkt_log('outbound', 'INFO', 'Email antrean terkirim ke ' . $pid . ' via ' . $transportUsed, $queuedBy !== '' ? $queuedBy : $triggeredBy, $config);

        if (!empty($item['source_lead_id']) && function_exists('tkt_mkt_normalize_lead')) {
            $srcLeadId = (string) $item['source_lead_id'];
            $subjLine = (string) $item['ai_draft_subject'];
            $actorName = $queuedBy !== '' ? $queuedBy : $triggeredBy;
            tkt_mkt_mutate_json('leads', array(), function ($curLeads) use ($srcLeadId, $actorName, $subjLine) {
                if (!is_array($curLeads)) {
                    return array('data' => array(), 'write' => false);
                }
                foreach ($curLeads as $lIdx => $ld) {
                    if (isset($ld['lead_id']) && $ld['lead_id'] === $srcLeadId) {
                        $norm = tkt_mkt_normalize_lead($ld);
                        $norm['last_contact_at'] = date('Y-m-d H:i:s');
                        $norm['checklist']['followed_up'] = true;
                        if ($norm['status'] === 'New Lead') {
                            $norm['status'] = 'Contacted';
                        }
                        $norm['next_followup_at'] = date('Y-m-d', strtotime('+3 days'));
                        tkt_mkt_append_timeline($norm, tkt_mkt_make_timeline_entry($actorName, 'followup', $norm['status'], 'Email antrean Outbox terkirim: ' . $subjLine, 'Follow-up berikutnya: ' . $norm['next_followup_at']));
                        $curLeads[$lIdx] = $norm;
                        return array('data' => $curLeads, 'write' => true);
                    }
                }
                return array('data' => $curLeads, 'write' => false);
            });
        }
    }

    return array(
        'ok'            => true,
        'processed'     => $processed,
        'sent'          => $sent,
        'failed'        => $failed,
        'quota_reached' => $quotaReached,
        'errors'        => $errors,
    );
}

function tkt_mkt_dispatch_daily_reminders($config, $business, $triggeredBy = 'cron', $force = false)
{
    $today = date('Y-m-d');
    $markerFile = dirname(__DIR__) . '/data/last_reminder_date.txt';
    if (!$force && is_file($markerFile) && trim((string) @file_get_contents($markerFile)) === $today) {
        return array('ok' => true, 'skipped' => true, 'reason' => 'Pengingat hari ini sudah dikirim sebelumnya.');
    }

    $leads = tkt_mkt_read_json('leads', array());
    $users = function_exists('tkt_mkt_load_users') ? tkt_mkt_load_users() : array();
    if (!is_array($leads) || empty($leads)) {
        return array('ok' => true, 'due_count' => 0, 'emails_sent' => 0, 'telegram_sent' => false);
    }

    $dueLinesAll = array();
    $byAssignee = array();
    foreach ($leads as $raw) {
        $l = function_exists('tkt_mkt_normalize_lead') ? tkt_mkt_normalize_lead($raw) : $raw;
        if (function_exists('tkt_mkt_is_closed_status') && tkt_mkt_is_closed_status($l['status'])) {
            continue;
        }
        $isDue = ($l['next_followup_at'] === '' || $l['next_followup_at'] <= $today);
        $missingBast = (function_exists('tkt_mkt_is_won_status') && tkt_mkt_is_won_status($l['status']) && empty($l['checklist']['docs_complete']));
        if (!$isDue && !$missingBast) {
            continue;
        }
        $tag = $missingBast ? '[BAST Belum Lengkap]' : '[Follow-Up Jatuh Tempo]';
        $waUrl = !empty($l['whatsapp']) ? tkt_mkt_build_wa_url($l['whatsapp'], !empty($l['last_wa_draft']) ? $l['last_wa_draft'] : ('Halo Bapak/Ibu ' . $l['pic_name'] . ', menindaklanjuti ' . $l['company_name'])) : '';
        $line = "- {$tag} {$l['company_name']}" . (!empty($l['site_name']) ? " ({$l['site_name']})" : '') . " | PIC Klien: {$l['pic_name']} | Status: {$l['status']} | PIC Mkt: " . ($l['assigned_to'] !== '' ? $l['assigned_to'] : 'Tim') . ($waUrl !== '' ? "\n  WA: {$waUrl}" : '');
        $dueLinesAll[] = $line;

        $picKey = strtolower(trim((string) $l['assigned_to']));
        if (!isset($byAssignee[$picKey])) {
            $byAssignee[$picKey] = array();
        }
        $byAssignee[$picKey][] = $line;
    }

    if (empty($dueLinesAll)) {
        return array('ok' => true, 'due_count' => 0, 'emails_sent' => 0, 'telegram_sent' => false);
    }

    $portalUrl = 'https://teknotama.com/marketing/';
    $emailsSent = 0;
    foreach ($users as $u) {
        if (empty($u['active']) || empty($u['email']) || !filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $fullLow = strtolower(trim((string) (isset($u['full_name']) ? $u['full_name'] : '')));
        $userLow = strtolower(trim((string) (isset($u['username']) ? $u['username'] : '')));
        $isSupervisor = function_exists('tkt_mkt_is_supervisor_role') && tkt_mkt_is_supervisor_role(isset($u['role']) ? $u['role'] : 'staff');
        $personalLines = array();
        if (isset($byAssignee[$fullLow])) {
            $personalLines = array_merge($personalLines, $byAssignee[$fullLow]);
        }
        if (isset($byAssignee[$userLow])) {
            $personalLines = array_merge($personalLines, $byAssignee[$userLow]);
        }
        if (empty($personalLines) && $isSupervisor) {
            $personalLines = array_slice($dueLinesAll, 0, 12);
        }
        if (empty($personalLines)) {
            continue;
        }
        $body = "Halo {$u['full_name']},\n\n"
            . "Berikut ringkasan tugas Follow-Up & BAST hari ini ({$today}):\n\n"
            . implode("\n\n", array_slice($personalLines, 0, 12)) . "\n\n"
            . "Klik langsung ke portal untuk membuka Daftar Tugas tanpa perlu scroll:\n{$portalUrl}\n";
        $res = tkt_mkt_send_email($config, $business, $u['email'], $u['full_name'], '[Reminder Follow-Up] ' . count($personalLines) . ' Prospek Perlu Tindak Lanjut (' . $today . ')', $body);
        if (!empty($res['ok'])) {
            $emailsSent++;
        }
    }

    $tgSent = false;
    if (!empty($config['telegram_bot_token']) && !empty($config['telegram_chat_id'])) {
        $tgText = "[Pengingat Harian Tekno AI Marketing — {$today}]\nTotal " . count($dueLinesAll) . " prospek/site perlu tindak lanjut:\n\n"
            . implode("\n", array_slice($dueLinesAll, 0, 10))
            . "\n\nBuka Portal: {$portalUrl}";
        $tgRes = tkt_mkt_send_telegram($config, $tgText);
        $tgSent = !empty($tgRes['ok']);
    }

    @file_put_contents($markerFile, $today, LOCK_EX);
    tkt_mkt_log('reminders', 'INFO', 'Pengingat harian dikirim: ' . count($dueLinesAll) . ' item, ' . $emailsSent . ' email, Telegram=' . ($tgSent ? 'OK' : 'skip'), $triggeredBy, $config);

    return array('ok' => true, 'due_count' => count($dueLinesAll), 'emails_sent' => $emailsSent, 'telegram_sent' => $tgSent);
}

function tkt_mkt_send_telegram($config, $messageText)
{
    $token = isset($config['telegram_bot_token']) ? trim((string) $config['telegram_bot_token']) : '';
    $chatId = isset($config['telegram_chat_id']) ? trim((string) $config['telegram_chat_id']) : '';
    if ($token === '' || $chatId === '') {
        return array('ok' => false, 'skipped' => true, 'error' => 'Telegram bot token / chat_id belum dikonfigurasi.');
    }
    if (!function_exists('curl_init')) {
        return array('ok' => false, 'error' => 'cURL tidak tersedia.');
    }

    $url = 'https://api.telegram.org/bot' . rawurlencode($token) . '/sendMessage';
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
        CURLOPT_POSTFIELDS     => json_encode(array(
            'chat_id'                  => $chatId,
            'text'                     => (string) $messageText,
            'disable_web_page_preview' => true,
        )),
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_SSL_VERIFYPEER => true,
    ));
    $body = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false || $httpCode < 200 || $httpCode >= 300) {
        return array('ok' => false, 'error' => $err !== '' ? $err : ('HTTP ' . $httpCode));
    }
    return array('ok' => true);
}

function tkt_mkt_sanitize_gas_value($value)
{
    if (is_array($value)) {
        $out = array();
        foreach ($value as $k => $v) {
            $out[$k] = tkt_mkt_sanitize_gas_value($v);
        }
        return $out;
    }
    if (!is_string($value)) {
        return $value;
    }
    return tkt_mkt_csv_safe_cell($value);
}

function tkt_mkt_push_gas_webhook($config, $eventType, $payload)
{
    $url = isset($config['gas_webhook_url']) ? trim((string) $config['gas_webhook_url']) : '';
    if ($url === '') {
        return array('ok' => false, 'skipped' => true, 'error' => 'Google Apps Script Webhook URL belum diisi.');
    }
    if (stripos($url, 'https://script.google.com/macros/s/') !== 0) {
        return array('ok' => false, 'error' => 'URL Webhook harus mengarah ke https://script.google.com/macros/s/...');
    }
    if (!function_exists('curl_init')) {
        return array('ok' => false, 'error' => 'cURL tidak tersedia.');
    }

    $envelope = array(
        'event'         => $eventType,
        'shared_secret' => isset($config['gas_shared_secret']) ? (string) $config['gas_shared_secret'] : '',
        'timestamp'     => date('c'),
        'payload'       => tkt_mkt_sanitize_gas_value($payload),
    );

    $ch = curl_init($url);
    $opts = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
        CURLOPT_POSTFIELDS     => json_encode($envelope, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    );
    if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
        $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
    }
    if (defined('CURLOPT_REDIR_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
        $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false || $httpCode < 200 || $httpCode >= 400) {
        return array('ok' => false, 'error' => $err !== '' ? $err : ('HTTP ' . $httpCode));
    }
    return array('ok' => true, 'status' => $httpCode);
}

function tkt_mkt_dispatch_error_alert($config, $logEntry)
{
    // Rate-limit alert agar tidak terjadi flood email/Telegram saat error berulang
    if (!tkt_mkt_check_rate_limit('err_alert_' . $logEntry['module'], 2, 600)) {
        return;
    }
    $text = "[ALERT Tekno AI Marketing]\n"
        . "Waktu: " . $logEntry['created_at'] . "\n"
        . "Modul: " . $logEntry['module'] . "\n"
        . "Actor: " . $logEntry['actor'] . "\n"
        . "Pesan: " . $logEntry['message'];

    if (!empty($config['telegram_bot_token']) && !empty($config['telegram_chat_id'])) {
        tkt_mkt_send_telegram($config, $text);
    }
}

function tkt_mkt_auto_cron_state_path()
{
    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir . '/auto_cron_state.json';
}

function tkt_mkt_read_auto_cron_state()
{
    $path = tkt_mkt_auto_cron_state_path();
    if (is_file($path) && is_readable($path)) {
        $raw = @file_get_contents($path);
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return array(
        'last_run_at'       => '',
        'last_run_ts'       => 0,
        'last_queue_ts'     => 0,
        'last_rem_check_ts' => 0,
        'last_trigger'      => '',
        'last_summary'      => '',
    );
}

function tkt_mkt_write_auto_cron_state($state)
{
    $path = tkt_mkt_auto_cron_state_path();
    $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json !== false) {
        @file_put_contents($path, $json, LOCK_EX);
    }
}

function tkt_mkt_count_scheduled_outbound()
{
    $outbound = tkt_mkt_read_json('outbound', array());
    $totalScheduled = 0;
    $dueNow = 0;
    if (!is_array($outbound) || empty($outbound)) {
        return array('scheduled_total' => 0, 'due_now' => 0);
    }
    $nowTs = time();
    foreach ($outbound as $item) {
        if (!is_array($item) || !isset($item['approval_status']) || $item['approval_status'] !== 'Scheduled') {
            continue;
        }
        $totalScheduled++;
        $schedAt = isset($item['scheduled_at']) ? trim((string) $item['scheduled_at']) : '';
        if ($schedAt === '' || strtotime($schedAt) === false || strtotime($schedAt) <= $nowTs) {
            $dueNow++;
        }
    }
    return array('scheduled_total' => $totalScheduled, 'due_now' => $dueNow);
}

function tkt_mkt_has_active_rss_feeds()
{
    $rssFile = tkt_mkt_data_path('rss_feeds');
    if (!is_file($rssFile)) {
        return false;
    }
    $feeds = tkt_mkt_read_json('rss_feeds', array());
    if (!is_array($feeds)) {
        return false;
    }
    foreach ($feeds as $f) {
        if (is_array($f) && !empty($f['active']) && !empty($f['feed_url'])) {
            return true;
        }
    }
    return false;
}

function tkt_mkt_read_auto_scheduler_status($config)
{
    $state = tkt_mkt_read_auto_cron_state();
    $counts = tkt_mkt_count_scheduled_outbound();
    $quota = tkt_mkt_get_outbound_quota($config);
    $markerFile = dirname(__DIR__) . '/data/last_reminder_date.txt';
    $lastRemDate = (is_file($markerFile) && is_readable($markerFile)) ? trim((string) @file_get_contents($markerFile)) : '';
    $rssMarkerFile = dirname(__DIR__) . '/data/last_rss_refresh_date.txt';
    $lastRssDate = (is_file($rssMarkerFile) && is_readable($rssMarkerFile)) ? trim((string) @file_get_contents($rssMarkerFile)) : '';
    $hasActiveRss = tkt_mkt_has_active_rss_feeds();
    $today = date('Y-m-d');
    $hourMin = (int) date('Hi');

    return array(
        'enabled'                 => true,
        'mode'                    => 'Auto-Scheduler Bawaan Portal (Zero-cPanel)',
        'litespeed_async'         => function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request'),
        'last_run_at'             => isset($state['last_run_at']) ? (string) $state['last_run_at'] : '',
        'last_trigger'            => isset($state['last_trigger']) ? (string) $state['last_trigger'] : '',
        'last_summary'            => isset($state['last_summary']) ? (string) $state['last_summary'] : '',
        'last_reminder_date'      => $lastRemDate,
        'last_rss_refresh_date'   => $lastRssDate,
        'pending_scheduled_count' => (int) $counts['scheduled_total'],
        'queue_due_now'           => ($counts['due_now'] > 0 && $quota['remaining'] > 0),
        'reminder_due_now'        => ($hourMin >= 830 && $lastRemDate !== $today),
        'rss_refresh_due_now'     => ($hourMin >= 700 && $lastRssDate !== $today && $hasActiveRss),
    );
}

function tkt_mkt_maybe_run_auto_tasks($config, $business, $triggeredBy = 'auto_portal', $cooldownSeconds = 180)
{
    $now = time();
    $today = date('Y-m-d');
    $hourMin = (int) date('Hi');
    $state = tkt_mkt_read_auto_cron_state();
    $markerFile = dirname(__DIR__) . '/data/last_reminder_date.txt';
    $lastRemDate = (is_file($markerFile) && is_readable($markerFile)) ? trim((string) @file_get_contents($markerFile)) : '';
    $rssMarkerFile = dirname(__DIR__) . '/data/last_rss_refresh_date.txt';
    $lastRssDate = (is_file($rssMarkerFile) && is_readable($rssMarkerFile)) ? trim((string) @file_get_contents($rssMarkerFile)) : '';

    $counts = tkt_mkt_count_scheduled_outbound();
    $lastQueueTs = isset($state['last_queue_ts']) ? (int) $state['last_queue_ts'] : 0;
    $lastRemCheckTs = isset($state['last_rem_check_ts']) ? (int) $state['last_rem_check_ts'] : 0;
    $lastRssCheckTs = isset($state['last_rss_check_ts']) ? (int) $state['last_rss_check_ts'] : 0;

    $needQueue = ($counts['due_now'] > 0 && ($now - $lastQueueTs >= (int) $cooldownSeconds));
    if ($needQueue) {
        $quota = tkt_mkt_get_outbound_quota($config);
        if ($quota['remaining'] <= 0) {
            $needQueue = false;
        }
    }
    $needReminders = ($hourMin >= 830 && $lastRemDate !== $today && ($now - $lastRemCheckTs >= 900));
    $needRss = ($hourMin >= 700 && $lastRssDate !== $today && ($now - $lastRssCheckTs >= 1800) && function_exists('tkt_mkt_execute_rss_scan') && tkt_mkt_has_active_rss_feeds());

    if (!$needQueue && !$needReminders && !$needRss) {
        return array('ok' => true, 'ran' => false, 'reason' => 'up_to_date');
    }

    $lockFile = dirname(__DIR__) . '/data/auto_cron.lock';
    $fp = @fopen($lockFile, 'c+');
    if (!$fp || !@flock($fp, LOCK_EX | LOCK_NB)) {
        if ($fp) {
            @fclose($fp);
        }
        return array('ok' => true, 'ran' => false, 'reason' => 'locked');
    }

    $queueRes = null;
    $remRes = null;
    $rssRes = null;
    $summaryParts = array();

    try {
        // Re-check inside lock to avoid double execution on concurrent visits
        $state = tkt_mkt_read_auto_cron_state();
        $lastRemDate = (is_file($markerFile) && is_readable($markerFile)) ? trim((string) @file_get_contents($markerFile)) : '';
        $lastRssDate = (is_file($rssMarkerFile) && is_readable($rssMarkerFile)) ? trim((string) @file_get_contents($rssMarkerFile)) : '';
        $lastQueueTs = isset($state['last_queue_ts']) ? (int) $state['last_queue_ts'] : 0;
        $lastRemCheckTs = isset($state['last_rem_check_ts']) ? (int) $state['last_rem_check_ts'] : 0;
        $lastRssCheckTs = isset($state['last_rss_check_ts']) ? (int) $state['last_rss_check_ts'] : 0;
        $now = time();

        $counts = tkt_mkt_count_scheduled_outbound();
        $doQueue = ($counts['due_now'] > 0 && ($now - $lastQueueTs >= (int) $cooldownSeconds));
        if ($doQueue) {
            $quotaCheck = tkt_mkt_get_outbound_quota($config);
            if ($quotaCheck['remaining'] <= 0) {
                $doQueue = false;
            }
        }
        $doRem = ($hourMin >= 830 && $lastRemDate !== $today && ($now - $lastRemCheckTs >= 900));
        $doRss = ($hourMin >= 700 && $lastRssDate !== $today && ($now - $lastRssCheckTs >= 1800) && function_exists('tkt_mkt_execute_rss_scan') && tkt_mkt_has_active_rss_feeds());

        if (!$doQueue && !$doRem && !$doRss) {
            return array('ok' => true, 'ran' => false, 'reason' => 'up_to_date');
        }

        if ($doQueue) {
            $queueRes = tkt_mkt_process_outbound_queue($config, $business, $triggeredBy, 5);
            $state['last_queue_ts'] = time();
            $summaryParts[] = 'Outbox: ' . (int) $queueRes['sent'] . '/' . (int) $queueRes['processed'] . ' terkirim';
        }
        if ($doRem) {
            $remRes = tkt_mkt_dispatch_daily_reminders($config, $business, $triggeredBy, false);
            $state['last_rem_check_ts'] = time();
            if (!empty($remRes['skipped'])) {
                $summaryParts[] = 'Reminder: sudah terkirim hari ini';
            } else {
                $summaryParts[] = 'Reminder: ' . (int) (isset($remRes['due_count']) ? $remRes['due_count'] : 0) . ' item, ' . (int) (isset($remRes['emails_sent']) ? $remRes['emails_sent'] : 0) . ' email';
            }
        }
        if ($doRss) {
            // Opsi A (Non-Intrusive): HANYA segarkan daftar berita sinyal pasar, JANGAN pernah menambah otomatis ke Meja Kerja Calon Klien
            $rssRes = tkt_mkt_execute_rss_scan($config, $business, $triggeredBy, false);
            $state['last_rss_check_ts'] = time();
            $summaryParts[] = 'Radar Berita: ' . (int) $rssRes['new_count'] . ' sinyal baru (' . (int) $rssRes['feeds_scanned'] . ' sumber)';
            tkt_mkt_log('rss', 'INFO', 'Auto-refresh Radar Berita harian (Opsi A): ' . (int) $rssRes['new_count'] . ' sinyal baru, Meja Kerja tidak diubah', $triggeredBy, $config);
        }

        $state['last_run_ts'] = time();
        $state['last_run_at'] = date('Y-m-d H:i:s');
        $state['last_trigger'] = tkt_mkt_clean_text($triggeredBy, 40);
        $state['last_summary'] = implode(' | ', $summaryParts);
        tkt_mkt_write_auto_cron_state($state);

        return array(
            'ok'        => true,
            'ran'       => true,
            'queue'     => $queueRes,
            'reminders' => $remRes,
            'rss'       => $rssRes,
            'summary'   => $state['last_summary'],
        );
    } finally {
        @flock($fp, LOCK_UN);
        @fclose($fp);
    }
}
