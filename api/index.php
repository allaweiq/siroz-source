<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key, X-Project-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'config.php not found. Copy config.example.php to config.php first.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = require $configPath;

function json_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function db(array $cfg): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $cfg['db_host'],
        $cfg['db_name'],
        $cfg['db_charset'] ?? 'utf8mb4'
    );

    return new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function require_auth(array $cfg): string
{
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    $projectKey = $_SERVER['HTTP_X_PROJECT_KEY'] ?? '';

    if (($cfg['api_key'] ?? '') === '' || ($cfg['project_key'] ?? '') === '') {
        json_response(500, ['ok' => false, 'message' => 'api_key or project_key missing in config.php']);
    }

    if (!hash_equals((string) $cfg['api_key'], (string) $apiKey)) {
        json_response(401, ['ok' => false, 'message' => 'Invalid API key']);
    }

    if (!hash_equals((string) $cfg['project_key'], (string) $projectKey)) {
        json_response(401, ['ok' => false, 'message' => 'Invalid project key']);
    }

    return $projectKey;
}

function json_text(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }
    $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
    return $encoded === false ? null : $encoded;
}

function relational_tables_ready(PDO $pdo): bool
{
    $required = [
        'crm_projects',
        'crm_users',
        'crm_doctors',
        'crm_clients',
        'crm_invoices',
        'crm_sessions',
        'crm_coupons',
        'crm_services',
        'crm_announcements',
        'crm_rate_history',
        'crm_app_settings',
        'crm_client_progress_photos',
    ];

    $stmt = $pdo->query('SHOW TABLES');
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    $existing = [];
    foreach ($rows as $row) {
        $existing[(string) ($row[0] ?? '')] = true;
    }

    foreach ($required as $table) {
        if (!isset($existing[$table])) {
            return false;
        }
    }
    return true;
}

function sync_relational_tables(PDO $pdo, string $projectKey, array $payload): string
{
    if (!relational_tables_ready($pdo)) {
        return 'skipped_missing_tables';
    }

    $projects = is_array($payload['projects'] ?? null) ? $payload['projects'] : [];
    $users = is_array($payload['users'] ?? null) ? $payload['users'] : [];
    $doctors = is_array($payload['doctors'] ?? null) ? $payload['doctors'] : [];
    $clients = is_array($payload['clients'] ?? null) ? $payload['clients'] : [];
    $invoices = is_array($payload['invoices'] ?? null) ? $payload['invoices'] : [];
    $sessions = is_array($payload['sessions'] ?? null) ? $payload['sessions'] : [];
    $coupons = is_array($payload['coupons'] ?? null) ? $payload['coupons'] : [];
    $services = is_array($payload['services'] ?? null) ? $payload['services'] : [];
    $announcements = is_array($payload['announcements'] ?? null) ? $payload['announcements'] : [];
    $rateHistory = is_array($payload['rateHistory'] ?? null) ? $payload['rateHistory'] : [];
    $appSettings = is_array($payload['appSettings'] ?? null) ? $payload['appSettings'] : [];

    $pdo->beginTransaction();
    try {
        $tables = [
            'crm_projects',
            'crm_users',
            'crm_doctors',
            'crm_clients',
            'crm_client_progress_photos',
            'crm_invoices',
            'crm_sessions',
            'crm_coupons',
            'crm_services',
            'crm_announcements',
            'crm_rate_history',
            'crm_app_settings',
        ];

        foreach ($tables as $table) {
            $del = $pdo->prepare("DELETE FROM {$table} WHERE project_key = :project_key");
            $del->execute(['project_key' => $projectKey]);
        }

        $insProject = $pdo->prepare(
            'INSERT INTO crm_projects (
                project_key, id, name, color, active, username, password, description,
                logo_url, receipt_footer_text, portal_title, portal_subtitle, portal_footer_text,
                portal_phone, portal_whatsapp, portal_instagram, portal_facebook, portal_snapchat,
                portal_telegram, portal_tiktok, portal_show_tiktok,
                portal_icon_phone, portal_icon_whatsapp, portal_icon_instagram, portal_icon_facebook,
                portal_icon_snapchat, portal_icon_telegram, portal_icon_tiktok,
                portal_deep_blue, portal_powder_blue, portal_floral_white, portal_pale_brown
            ) VALUES (
                :project_key, :id, :name, :color, :active, :username, :password, :description,
                :logo_url, :receipt_footer_text, :portal_title, :portal_subtitle, :portal_footer_text,
                :portal_phone, :portal_whatsapp, :portal_instagram, :portal_facebook, :portal_snapchat,
                :portal_telegram, :portal_tiktok, :portal_show_tiktok,
                :portal_icon_phone, :portal_icon_whatsapp, :portal_icon_instagram, :portal_icon_facebook,
                :portal_icon_snapchat, :portal_icon_telegram, :portal_icon_tiktok,
                :portal_deep_blue, :portal_powder_blue, :portal_floral_white, :portal_pale_brown
            )'
        );

        foreach ($projects as $p) {
            if (!is_array($p) || !isset($p['id'])) {
                continue;
            }
            $insProject->execute([
                'project_key' => $projectKey,
                'id' => (string) $p['id'],
                'name' => (string) ($p['name'] ?? ''),
                'color' => (string) ($p['color'] ?? ''),
                'active' => !empty($p['active']) ? 1 : 0,
                'username' => (string) ($p['username'] ?? ''),
                'password' => (string) ($p['password'] ?? ''),
                'description' => (string) ($p['description'] ?? ''),
                'logo_url' => (string) ($p['logoUrl'] ?? ''),
                'receipt_footer_text' => (string) ($p['receiptFooterText'] ?? ''),
                'portal_title' => (string) ($p['portalTitle'] ?? ''),
                'portal_subtitle' => (string) ($p['portalSubtitle'] ?? ''),
                'portal_footer_text' => (string) ($p['portalFooterText'] ?? ''),
                'portal_phone' => (string) ($p['portalPhone'] ?? ''),
                'portal_whatsapp' => (string) ($p['portalWhatsApp'] ?? ''),
                'portal_instagram' => (string) ($p['portalInstagram'] ?? ''),
                'portal_facebook' => (string) ($p['portalFacebook'] ?? ''),
                'portal_snapchat' => (string) ($p['portalSnapchat'] ?? ''),
                'portal_telegram' => (string) ($p['portalTelegram'] ?? ''),
                'portal_tiktok' => (string) ($p['portalTikTok'] ?? ''),
                'portal_show_tiktok' => ($p['portalShowTikTok'] ?? true) ? 1 : 0,
                'portal_icon_phone' => (string) ($p['portalIconPhone'] ?? ''),
                'portal_icon_whatsapp' => (string) ($p['portalIconWhatsApp'] ?? ''),
                'portal_icon_instagram' => (string) ($p['portalIconInstagram'] ?? ''),
                'portal_icon_facebook' => (string) ($p['portalIconFacebook'] ?? ''),
                'portal_icon_snapchat' => (string) ($p['portalIconSnapchat'] ?? ''),
                'portal_icon_telegram' => (string) ($p['portalIconTelegram'] ?? ''),
                'portal_icon_tiktok' => (string) ($p['portalIconTikTok'] ?? ''),
                'portal_deep_blue' => (string) ($p['portalDeepBlue'] ?? ''),
                'portal_powder_blue' => (string) ($p['portalPowderBlue'] ?? ''),
                'portal_floral_white' => (string) ($p['portalFloralWhite'] ?? ''),
                'portal_pale_brown' => (string) ($p['portalPaleBrown'] ?? ''),
            ]);
        }

        $insUser = $pdo->prepare(
            'INSERT INTO crm_users (project_key, id, name, username, role, project_id, password, allowed_pages_json)
             VALUES (:project_key, :id, :name, :username, :role, :project_id, :password, :allowed_pages_json)'
        );
        foreach ($users as $u) {
            if (!is_array($u) || !isset($u['id'])) {
                continue;
            }
            $insUser->execute([
                'project_key' => $projectKey,
                'id' => (string) $u['id'],
                'name' => (string) ($u['name'] ?? ''),
                'username' => (string) ($u['username'] ?? ''),
                'role' => (string) ($u['role'] ?? ''),
                'project_id' => (string) ($u['projectId'] ?? ''),
                'password' => (string) ($u['password'] ?? ''),
                'allowed_pages_json' => json_text($u['allowedPages'] ?? []),
            ]);
        }

        $insDoctor = $pdo->prepare(
            'INSERT INTO crm_doctors (project_key, id, name, project_id, symbol, code, active, can_add_session, can_add_coupon)
             VALUES (:project_key, :id, :name, :project_id, :symbol, :code, :active, :can_add_session, :can_add_coupon)'
        );
        foreach ($doctors as $d) {
            if (!is_array($d) || !isset($d['id'])) {
                continue;
            }
            $insDoctor->execute([
                'project_key' => $projectKey,
                'id' => (string) $d['id'],
                'name' => (string) ($d['name'] ?? ''),
                'project_id' => (string) ($d['projectId'] ?? ''),
                'symbol' => (string) ($d['symbol'] ?? ''),
                'code' => (string) ($d['code'] ?? ''),
                'active' => !empty($d['active']) ? 1 : 0,
                'can_add_session' => !empty($d['canAddSession']) ? 1 : 0,
                'can_add_coupon' => !empty($d['canAddCoupon']) ? 1 : 0,
            ]);
        }

        $insClient = $pdo->prepare(
            'INSERT INTO crm_clients (
                project_key, id, project_id, name, phone, birthdate, service_type, price,
                total_sessions, used_sessions, status, notes, created_at, access_code,
                treatment_name, treatment_when, treatment_how, treatment_updated_at, treatment_updated_by,
                treatment_reviews_json, progress_photos_json, dr_code
            ) VALUES (
                :project_key, :id, :project_id, :name, :phone, :birthdate, :service_type, :price,
                :total_sessions, :used_sessions, :status, :notes, :created_at, :access_code,
                :treatment_name, :treatment_when, :treatment_how, :treatment_updated_at, :treatment_updated_by,
                :treatment_reviews_json, :progress_photos_json, :dr_code
            )'
        );
        foreach ($clients as $c) {
            if (!is_array($c) || !isset($c['id'])) {
                continue;
            }
            $insClient->execute([
                'project_key' => $projectKey,
                'id' => (string) $c['id'],
                'project_id' => (string) ($c['projectId'] ?? ''),
                'name' => (string) ($c['name'] ?? ''),
                'phone' => (string) ($c['phone'] ?? ''),
                'birthdate' => (string) ($c['birthdate'] ?? ''),
                'service_type' => (string) ($c['serviceType'] ?? ''),
                'price' => (float) ($c['price'] ?? 0),
                'total_sessions' => (int) ($c['totalSessions'] ?? 0),
                'used_sessions' => (int) ($c['usedSessions'] ?? 0),
                'status' => (string) ($c['status'] ?? ''),
                'notes' => (string) ($c['notes'] ?? ''),
                'created_at' => (string) ($c['createdAt'] ?? ''),
                'access_code' => (string) ($c['accessCode'] ?? ''),
                'treatment_name' => (string) ($c['treatmentName'] ?? ''),
                'treatment_when' => (string) ($c['treatmentWhen'] ?? ''),
                'treatment_how' => (string) ($c['treatmentHow'] ?? ''),
                'treatment_updated_at' => (string) ($c['treatmentUpdatedAt'] ?? ''),
                'treatment_updated_by' => (string) ($c['treatmentUpdatedBy'] ?? ''),
                'treatment_reviews_json' => json_text($c['treatmentReviews'] ?? []),
                'progress_photos_json' => json_text($c['progressPhotos'] ?? []),
                'dr_code' => (string) ($c['drCode'] ?? ''),
            ]);
        }

        $insPhoto = $pdo->prepare(
            'INSERT INTO crm_client_progress_photos (
                project_key, id, client_id, session_no, capture_date,
                before_url, after_url, notes, updated_at, updated_by
            ) VALUES (
                :project_key, :id, :client_id, :session_no, :capture_date,
                :before_url, :after_url, :notes, :updated_at, :updated_by
            )'
        );
        foreach ($clients as $c) {
            if (!is_array($c) || !isset($c['id'])) {
                continue;
            }
            $photos = is_array($c['progressPhotos'] ?? null) ? $c['progressPhotos'] : [];
            foreach ($photos as $p) {
                if (!is_array($p)) {
                    continue;
                }
                $photoId = (string) ($p['id'] ?? ('pp-' . uniqid()));
                $insPhoto->execute([
                    'project_key' => $projectKey,
                    'id' => $photoId,
                    'client_id' => (string) $c['id'],
                    'session_no' => (int) ($p['sessionNo'] ?? 0),
                    'capture_date' => (string) ($p['captureDate'] ?? ''),
                    'before_url' => (string) ($p['beforeUrl'] ?? ''),
                    'after_url' => (string) ($p['afterUrl'] ?? ''),
                    'notes' => (string) ($p['notes'] ?? ''),
                    'updated_at' => (string) ($p['updatedAt'] ?? ''),
                    'updated_by' => (string) ($p['updatedBy'] ?? ''),
                ]);
            }
        }

        $insInvoice = $pdo->prepare(
            'INSERT INTO crm_invoices (project_key, id, client_id, project_id, number, service_type, price, sessions, date, created_at, usd_rate)
             VALUES (:project_key, :id, :client_id, :project_id, :number, :service_type, :price, :sessions, :date, :created_at, :usd_rate)'
        );
        foreach ($invoices as $i) {
            if (!is_array($i) || !isset($i['id'])) {
                continue;
            }
            $insInvoice->execute([
                'project_key' => $projectKey,
                'id' => (string) $i['id'],
                'client_id' => (string) ($i['clientId'] ?? ''),
                'project_id' => (string) ($i['projectId'] ?? ''),
                'number' => (string) ($i['number'] ?? ''),
                'service_type' => (string) ($i['serviceType'] ?? ''),
                'price' => (float) ($i['price'] ?? 0),
                'sessions' => (int) ($i['sessions'] ?? 0),
                'date' => (string) ($i['date'] ?? ''),
                'created_at' => (string) ($i['createdAt'] ?? ''),
                'usd_rate' => (float) ($i['usdRate'] ?? 0),
            ]);
        }

        $insSession = $pdo->prepare(
            'INSERT INTO crm_sessions (project_key, id, client_id, project_id, status, scheduled_date, completed_date, notes, staff_id, created_at)
             VALUES (:project_key, :id, :client_id, :project_id, :status, :scheduled_date, :completed_date, :notes, :staff_id, :created_at)'
        );
        foreach ($sessions as $s) {
            if (!is_array($s) || !isset($s['id'])) {
                continue;
            }
            $insSession->execute([
                'project_key' => $projectKey,
                'id' => (string) $s['id'],
                'client_id' => (string) ($s['clientId'] ?? ''),
                'project_id' => (string) ($s['projectId'] ?? ''),
                'status' => (string) ($s['status'] ?? ''),
                'scheduled_date' => (string) ($s['scheduledDate'] ?? ''),
                'completed_date' => (string) ($s['completedDate'] ?? ''),
                'notes' => (string) ($s['notes'] ?? ''),
                'staff_id' => (string) ($s['staffId'] ?? ''),
                'created_at' => (string) ($s['createdAt'] ?? ''),
            ]);
        }

        $insCoupon = $pdo->prepare(
            'INSERT INTO crm_coupons (project_key, id, project_id, client_id, code, discount, type, expiry, used, added_by)
             VALUES (:project_key, :id, :project_id, :client_id, :code, :discount, :type, :expiry, :used, :added_by)'
        );
        foreach ($coupons as $c) {
            if (!is_array($c) || !isset($c['id'])) {
                continue;
            }
            $insCoupon->execute([
                'project_key' => $projectKey,
                'id' => (string) $c['id'],
                'project_id' => (string) ($c['projectId'] ?? ''),
                'client_id' => (string) ($c['clientId'] ?? ''),
                'code' => (string) ($c['code'] ?? ''),
                'discount' => (float) ($c['discount'] ?? 0),
                'type' => (string) ($c['type'] ?? ''),
                'expiry' => (string) ($c['expiry'] ?? ''),
                'used' => !empty($c['used']) ? 1 : 0,
                'added_by' => (string) ($c['addedBy'] ?? ''),
            ]);
        }

        $insService = $pdo->prepare(
            'INSERT INTO crm_services (project_key, id, project_id, name, default_sessions, default_price, description, interval_days, active)
             VALUES (:project_key, :id, :project_id, :name, :default_sessions, :default_price, :description, :interval_days, :active)'
        );
        foreach ($services as $s) {
            if (!is_array($s) || !isset($s['id'])) {
                continue;
            }
            $insService->execute([
                'project_key' => $projectKey,
                'id' => (string) $s['id'],
                'project_id' => (string) ($s['projectId'] ?? ''),
                'name' => (string) ($s['name'] ?? ''),
                'default_sessions' => (int) ($s['defaultSessions'] ?? 0),
                'default_price' => (float) ($s['defaultPrice'] ?? 0),
                'description' => (string) ($s['description'] ?? ''),
                'interval_days' => (int) ($s['intervalDays'] ?? 0),
                'active' => !empty($s['active']) ? 1 : 0,
            ]);
        }

        $insAnn = $pdo->prepare(
            'INSERT INTO crm_announcements (project_key, id, project_id, client_id, title, content, created_at, expires_at, active)
             VALUES (:project_key, :id, :project_id, :client_id, :title, :content, :created_at, :expires_at, :active)'
        );
        foreach ($announcements as $a) {
            if (!is_array($a) || !isset($a['id'])) {
                continue;
            }
            $insAnn->execute([
                'project_key' => $projectKey,
                'id' => (string) $a['id'],
                'project_id' => (string) ($a['projectId'] ?? ''),
                'client_id' => (string) ($a['clientId'] ?? ''),
                'title' => (string) ($a['title'] ?? ''),
                'content' => (string) ($a['content'] ?? ''),
                'created_at' => (string) ($a['createdAt'] ?? ''),
                'expires_at' => (string) ($a['expiresAt'] ?? ''),
                'active' => !empty($a['active']) ? 1 : 0,
            ]);
        }

        $insRate = $pdo->prepare(
            'INSERT INTO crm_rate_history (project_key, date, rate, note)
             VALUES (:project_key, :date, :rate, :note)'
        );
        foreach ($rateHistory as $r) {
            if (!is_array($r) || !isset($r['date'])) {
                continue;
            }
            $insRate->execute([
                'project_key' => $projectKey,
                'date' => (string) $r['date'],
                'rate' => (float) ($r['rate'] ?? 0),
                'note' => (string) ($r['note'] ?? ''),
            ]);
        }

        $insSettings = $pdo->prepare(
            'INSERT INTO crm_app_settings (project_key, dark, currency, header_layout_mode, usd_rate)
             VALUES (:project_key, :dark, :currency, :header_layout_mode, :usd_rate)'
        );
        $insSettings->execute([
            'project_key' => $projectKey,
            'dark' => !empty($appSettings['dark']) ? 1 : 0,
            'currency' => (string) ($appSettings['currency'] ?? 'IQD'),
            'header_layout_mode' => (string) ($appSettings['headerLayoutMode'] ?? 'standard'),
            'usd_rate' => (float) ($payload['usdRate'] ?? 0),
        ]);

        $pdo->commit();
        return 'ok';
    } catch (Throwable $e) {
        $pdo->rollBack();
        return 'failed:' . $e->getMessage();
    }
}

function fetch_all_rows(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function decode_json_column(mixed $value, array $fallback = []): array
{
    if ($value === null || $value === '') {
        return $fallback;
    }

    if (is_array($value)) {
        return $value;
    }

    $decoded = json_decode((string) $value, true);
    return is_array($decoded) ? $decoded : $fallback;
}

function build_payload_from_relational_tables(PDO $pdo, string $projectKey): ?array
{
    if (!relational_tables_ready($pdo)) {
        return null;
    }

    $projects = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_projects WHERE project_key = :project_key ORDER BY id', ['project_key' => $projectKey]) as $row) {
        $projects[] = [
            'id' => (string) ($row['id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'color' => (string) ($row['color'] ?? ''),
            'active' => !empty($row['active']),
            'username' => (string) ($row['username'] ?? ''),
            'password' => (string) ($row['password'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'logoUrl' => (string) ($row['logo_url'] ?? ''),
            'receiptFooterText' => (string) ($row['receipt_footer_text'] ?? ''),
            'portalTitle' => (string) ($row['portal_title'] ?? ''),
            'portalSubtitle' => (string) ($row['portal_subtitle'] ?? ''),
            'portalFooterText' => (string) ($row['portal_footer_text'] ?? ''),
            'portalPhone' => (string) ($row['portal_phone'] ?? ''),
            'portalWhatsApp' => (string) ($row['portal_whatsapp'] ?? ''),
            'portalInstagram' => (string) ($row['portal_instagram'] ?? ''),
            'portalFacebook' => (string) ($row['portal_facebook'] ?? ''),
            'portalSnapchat' => (string) ($row['portal_snapchat'] ?? ''),
            'portalTelegram' => (string) ($row['portal_telegram'] ?? ''),
            'portalTikTok' => (string) ($row['portal_tiktok'] ?? ''),
            'portalShowTikTok' => !empty($row['portal_show_tiktok']),
            'portalIconPhone' => (string) ($row['portal_icon_phone'] ?? ''),
            'portalIconWhatsApp' => (string) ($row['portal_icon_whatsapp'] ?? ''),
            'portalIconInstagram' => (string) ($row['portal_icon_instagram'] ?? ''),
            'portalIconFacebook' => (string) ($row['portal_icon_facebook'] ?? ''),
            'portalIconSnapchat' => (string) ($row['portal_icon_snapchat'] ?? ''),
            'portalIconTelegram' => (string) ($row['portal_icon_telegram'] ?? ''),
            'portalIconTikTok' => (string) ($row['portal_icon_tiktok'] ?? ''),
            'portalDeepBlue' => (string) ($row['portal_deep_blue'] ?? ''),
            'portalPowderBlue' => (string) ($row['portal_powder_blue'] ?? ''),
            'portalFloralWhite' => (string) ($row['portal_floral_white'] ?? ''),
            'portalPaleBrown' => (string) ($row['portal_pale_brown'] ?? ''),
        ];
    }

    $users = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_users WHERE project_key = :project_key ORDER BY id', ['project_key' => $projectKey]) as $row) {
        $users[] = [
            'id' => (string) ($row['id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'username' => (string) ($row['username'] ?? ''),
            'role' => (string) ($row['role'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'password' => (string) ($row['password'] ?? ''),
            'allowedPages' => decode_json_column($row['allowed_pages_json'] ?? [], []),
        ];
    }

    $doctors = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_doctors WHERE project_key = :project_key ORDER BY id', ['project_key' => $projectKey]) as $row) {
        $doctors[] = [
            'id' => (string) ($row['id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'symbol' => (string) ($row['symbol'] ?? ''),
            'code' => (string) ($row['code'] ?? ''),
            'active' => !empty($row['active']),
            'canAddSession' => !empty($row['can_add_session']),
            'canAddCoupon' => !empty($row['can_add_coupon']),
        ];
    }

    $photoRows = fetch_all_rows(
        $pdo,
        'SELECT id, client_id AS clientId, session_no AS sessionNo, capture_date AS captureDate,
                before_url AS beforeUrl, after_url AS afterUrl, notes, updated_at AS updatedAt, updated_by AS updatedBy
         FROM crm_client_progress_photos
         WHERE project_key = :project_key
         ORDER BY session_no DESC, updated_at DESC',
        ['project_key' => $projectKey]
    );
    $photosByClient = [];
    foreach ($photoRows as $row) {
        $clientId = (string) ($row['clientId'] ?? '');
        if ($clientId === '') {
            continue;
        }
        $photosByClient[$clientId] = $photosByClient[$clientId] ?? [];
        $photosByClient[$clientId][] = [
            'id' => (string) ($row['id'] ?? ''),
            'sessionNo' => (int) ($row['sessionNo'] ?? 0),
            'captureDate' => (string) ($row['captureDate'] ?? ''),
            'beforeUrl' => (string) ($row['beforeUrl'] ?? ''),
            'afterUrl' => (string) ($row['afterUrl'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'updatedAt' => (string) ($row['updatedAt'] ?? ''),
            'updatedBy' => (string) ($row['updatedBy'] ?? ''),
        ];
    }

    $clients = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_clients WHERE project_key = :project_key ORDER BY name, id', ['project_key' => $projectKey]) as $row) {
        $clientId = (string) ($row['id'] ?? '');
        $clients[] = [
            'id' => $clientId,
            'projectId' => (string) ($row['project_id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'birthdate' => (string) ($row['birthdate'] ?? ''),
            'serviceType' => (string) ($row['service_type'] ?? ''),
            'price' => (float) ($row['price'] ?? 0),
            'totalSessions' => (int) ($row['total_sessions'] ?? 0),
            'usedSessions' => (int) ($row['used_sessions'] ?? 0),
            'status' => (string) ($row['status'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'createdAt' => (string) ($row['created_at'] ?? ''),
            'accessCode' => (string) ($row['access_code'] ?? ''),
            'treatmentName' => (string) ($row['treatment_name'] ?? ''),
            'treatmentWhen' => (string) ($row['treatment_when'] ?? ''),
            'treatmentHow' => (string) ($row['treatment_how'] ?? ''),
            'treatmentUpdatedAt' => (string) ($row['treatment_updated_at'] ?? ''),
            'treatmentUpdatedBy' => (string) ($row['treatment_updated_by'] ?? ''),
            'treatmentReviews' => decode_json_column($row['treatment_reviews_json'] ?? [], []),
            'progressPhotos' => $photosByClient[$clientId] ?? decode_json_column($row['progress_photos_json'] ?? [], []),
            'drCode' => (string) ($row['dr_code'] ?? ''),
        ];
    }

    $invoices = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_invoices WHERE project_key = :project_key ORDER BY date DESC, id DESC', ['project_key' => $projectKey]) as $row) {
        $invoices[] = [
            'id' => (string) ($row['id'] ?? ''),
            'clientId' => (string) ($row['client_id'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'number' => (string) ($row['number'] ?? ''),
            'serviceType' => (string) ($row['service_type'] ?? ''),
            'price' => (float) ($row['price'] ?? 0),
            'sessions' => (int) ($row['sessions'] ?? 0),
            'date' => (string) ($row['date'] ?? ''),
            'createdAt' => (string) ($row['created_at'] ?? ''),
            'usdRate' => (float) ($row['usd_rate'] ?? 0),
        ];
    }

    $sessions = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_sessions WHERE project_key = :project_key ORDER BY scheduled_date DESC, id DESC', ['project_key' => $projectKey]) as $row) {
        $sessions[] = [
            'id' => (string) ($row['id'] ?? ''),
            'clientId' => (string) ($row['client_id'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'scheduledDate' => (string) ($row['scheduled_date'] ?? ''),
            'completedDate' => (string) ($row['completed_date'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'staffId' => (string) ($row['staff_id'] ?? ''),
            'createdAt' => (string) ($row['created_at'] ?? ''),
        ];
    }

    $coupons = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_coupons WHERE project_key = :project_key ORDER BY id DESC', ['project_key' => $projectKey]) as $row) {
        $coupons[] = [
            'id' => (string) ($row['id'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'clientId' => (string) ($row['client_id'] ?? ''),
            'code' => (string) ($row['code'] ?? ''),
            'discount' => (float) ($row['discount'] ?? 0),
            'type' => (string) ($row['type'] ?? ''),
            'expiry' => (string) ($row['expiry'] ?? ''),
            'used' => !empty($row['used']),
            'addedBy' => (string) ($row['added_by'] ?? ''),
        ];
    }

    $services = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_services WHERE project_key = :project_key ORDER BY id', ['project_key' => $projectKey]) as $row) {
        $services[] = [
            'id' => (string) ($row['id'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'defaultSessions' => (int) ($row['default_sessions'] ?? 0),
            'defaultPrice' => (float) ($row['default_price'] ?? 0),
            'description' => (string) ($row['description'] ?? ''),
            'intervalDays' => (int) ($row['interval_days'] ?? 0),
            'active' => !empty($row['active']),
        ];
    }

    $announcements = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_announcements WHERE project_key = :project_key ORDER BY created_at DESC, id DESC', ['project_key' => $projectKey]) as $row) {
        $announcements[] = [
            'id' => (string) ($row['id'] ?? ''),
            'projectId' => (string) ($row['project_id'] ?? ''),
            'clientId' => (string) ($row['client_id'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'content' => (string) ($row['content'] ?? ''),
            'createdAt' => (string) ($row['created_at'] ?? ''),
            'expiresAt' => (string) ($row['expires_at'] ?? ''),
            'active' => !empty($row['active']),
        ];
    }

    $rateHistory = [];
    foreach (fetch_all_rows($pdo, 'SELECT * FROM crm_rate_history WHERE project_key = :project_key ORDER BY date DESC', ['project_key' => $projectKey]) as $row) {
        $rateHistory[] = [
            'projectId' => $projectKey,
            'date' => (string) ($row['date'] ?? ''),
            'rate' => (float) ($row['rate'] ?? 0),
            'note' => (string) ($row['note'] ?? ''),
        ];
    }

    $appSettingsRow = fetch_all_rows($pdo, 'SELECT * FROM crm_app_settings WHERE project_key = :project_key LIMIT 1', ['project_key' => $projectKey]);
    $appSettingsRow = $appSettingsRow[0] ?? [];

    return [
        'projects' => $projects,
        'users' => $users,
        'doctors' => $doctors,
        'clients' => $clients,
        'invoices' => $invoices,
        'sessions' => $sessions,
        'coupons' => $coupons,
        'services' => $services,
        'announcements' => $announcements,
        'rateHistory' => $rateHistory,
        'appSettings' => [
            'dark' => !empty($appSettingsRow['dark']),
            'currency' => (string) ($appSettingsRow['currency'] ?? 'IQD'),
            'headerLayoutMode' => (string) ($appSettingsRow['header_layout_mode'] ?? 'standard'),
        ],
        'usdRate' => (float) ($appSettingsRow['usd_rate'] ?? 0),
    ];
}

function upsert_state_cache(PDO $pdo, string $projectKey, array $payload): void
{
    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($payloadJson === false) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO crm_state (project_key, payload_json, updated_at)
         VALUES (:project_key, :payload_json, NOW())
         ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), updated_at = NOW()'
    );

    $stmt->execute([
        'project_key' => $projectKey,
        'payload_json' => $payloadJson,
    ]);
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

if ($scriptDir !== '' && str_starts_with($path, $scriptDir)) {
    $path = substr($path, strlen($scriptDir));
}

if (str_starts_with($path, '/index.php')) {
    $path = substr($path, strlen('/index.php'));
}

$path = rtrim($path, '/');
$path = $path === '' ? '/' : $path;

try {
    if ($path === '/' || $path === '/health') {
        json_response(200, [
            'ok' => true,
            'service' => 'crm-sync-api',
            'time' => gmdate('c'),
        ]);
    }

    if ($path === '/sync/pull' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $projectKey = require_auth($config);
        $pdo = db($config);

        $payload = build_payload_from_relational_tables($pdo, $projectKey);
        if (is_array($payload)) {
            upsert_state_cache($pdo, $projectKey, $payload);
            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            json_response(200, [
                'ok' => true,
                'data' => $payload,
                'updatedAt' => gmdate('Y-m-d H:i:s'),
                'checksum' => $payloadJson === false ? null : sha1($payloadJson),
                'message' => 'Live relational state loaded',
            ]);
        }

        $stmt = $pdo->prepare('SELECT payload_json, updated_at, SHA1(payload_json) AS checksum FROM crm_state WHERE project_key = :project_key LIMIT 1');
        $stmt->execute(['project_key' => $projectKey]);
        $row = $stmt->fetch();

        if (!$row) {
            json_response(200, [
                'ok' => true,
                'data' => null,
                'updatedAt' => null,
                'checksum' => null,
                'message' => 'No cloud state yet',
            ]);
        }

        $payload = json_decode((string) $row['payload_json'], true);
        json_response(200, [
            'ok' => true,
            'data' => is_array($payload) ? $payload : null,
            'updatedAt' => $row['updated_at'],
            'checksum' => $row['checksum'] ?? null,
        ]);
    }

    if ($path === '/sync/version' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $projectKey = require_auth($config);
        $pdo = db($config);

        $payload = build_payload_from_relational_tables($pdo, $projectKey);
        if (is_array($payload)) {
            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            json_response(200, [
                'ok' => true,
                'updatedAt' => gmdate('Y-m-d H:i:s'),
                'checksum' => $payloadJson === false ? null : sha1($payloadJson),
            ]);
        }

        $stmt = $pdo->prepare('SELECT updated_at, SHA1(payload_json) AS checksum FROM crm_state WHERE project_key = :project_key LIMIT 1');
        $stmt->execute(['project_key' => $projectKey]);
        $row = $stmt->fetch();

        if (!$row) {
            json_response(200, [
                'ok' => true,
                'updatedAt' => null,
                'checksum' => null,
            ]);
        }

        json_response(200, [
            'ok' => true,
            'updatedAt' => $row['updated_at'],
            'checksum' => $row['checksum'] ?? null,
        ]);
    }

    if ($path === '/photos/client' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $projectKey = require_auth($config);
        $pdo = db($config);
        $clientId = (string) ($_GET['clientId'] ?? '');
        if ($clientId === '') {
            json_response(422, ['ok' => false, 'message' => 'clientId is required']);
        }

        $stmt = $pdo->prepare(
            'SELECT id, client_id AS clientId, session_no AS sessionNo, capture_date AS captureDate,
                    before_url AS beforeUrl, after_url AS afterUrl, notes, updated_at AS updatedAt, updated_by AS updatedBy
             FROM crm_client_progress_photos
             WHERE project_key = :project_key AND client_id = :client_id
             ORDER BY session_no DESC, updated_at DESC'
        );
        $stmt->execute([
            'project_key' => $projectKey,
            'client_id' => $clientId,
        ]);

        json_response(200, [
            'ok' => true,
            'items' => $stmt->fetchAll(),
        ]);
    }

    if ($path === '/photos/upsert' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $projectKey = require_auth($config);
        $pdo = db($config);
        $body = read_json_body();

        $id = (string) ($body['id'] ?? ('pp-' . uniqid()));
        $clientId = (string) ($body['clientId'] ?? '');
        $sessionNo = (int) ($body['sessionNo'] ?? 0);
        $captureDate = (string) ($body['captureDate'] ?? '');
        $beforeUrl = (string) ($body['beforeUrl'] ?? '');
        $afterUrl = (string) ($body['afterUrl'] ?? '');
        $notes = (string) ($body['notes'] ?? '');
        $updatedAt = (string) ($body['updatedAt'] ?? gmdate('c'));
        $updatedBy = (string) ($body['updatedBy'] ?? '');

        if ($clientId === '' || $sessionNo <= 0 || $beforeUrl === '' || $afterUrl === '') {
            json_response(422, ['ok' => false, 'message' => 'clientId, sessionNo, beforeUrl, afterUrl are required']);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO crm_client_progress_photos (
                project_key, id, client_id, session_no, capture_date,
                before_url, after_url, notes, updated_at, updated_by
            ) VALUES (
                :project_key, :id, :client_id, :session_no, :capture_date,
                :before_url, :after_url, :notes, :updated_at, :updated_by
            )
            ON DUPLICATE KEY UPDATE
                client_id = VALUES(client_id),
                session_no = VALUES(session_no),
                capture_date = VALUES(capture_date),
                before_url = VALUES(before_url),
                after_url = VALUES(after_url),
                notes = VALUES(notes),
                updated_at = VALUES(updated_at),
                updated_by = VALUES(updated_by)'
        );
        $stmt->execute([
            'project_key' => $projectKey,
            'id' => $id,
            'client_id' => $clientId,
            'session_no' => $sessionNo,
            'capture_date' => $captureDate,
            'before_url' => $beforeUrl,
            'after_url' => $afterUrl,
            'notes' => $notes,
            'updated_at' => $updatedAt,
            'updated_by' => $updatedBy,
        ]);

        json_response(200, [
            'ok' => true,
            'id' => $id,
            'message' => 'Photo record saved',
        ]);
    }

    if ($path === '/photos/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $projectKey = require_auth($config);
        $pdo = db($config);
        $body = read_json_body();
        $id = (string) ($body['id'] ?? '');

        if ($id === '') {
            json_response(422, ['ok' => false, 'message' => 'id is required']);
        }

        $stmt = $pdo->prepare('DELETE FROM crm_client_progress_photos WHERE project_key = :project_key AND id = :id');
        $stmt->execute([
            'project_key' => $projectKey,
            'id' => $id,
        ]);

        json_response(200, [
            'ok' => true,
            'message' => 'Photo record deleted',
        ]);
    }

    if ($path === '/sync/push' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $projectKey = require_auth($config);
        $body = read_json_body();
        $payload = $body['data'] ?? null;

        if (!is_array($payload)) {
            json_response(422, ['ok' => false, 'message' => 'Body must contain data object']);
        }

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($payloadJson === false) {
            json_response(422, ['ok' => false, 'message' => 'Failed to encode payload']);
        }

        $pdo = db($config);
        $stmt = $pdo->prepare(
            'INSERT INTO crm_state (project_key, payload_json, updated_at)
             VALUES (:project_key, :payload_json, NOW())
             ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), updated_at = NOW()'
        );

        $stmt->execute([
            'project_key' => $projectKey,
            'payload_json' => $payloadJson,
        ]);

        $relationalSync = sync_relational_tables($pdo, $projectKey, $payload);

        json_response(200, [
            'ok' => true,
            'updatedAt' => gmdate('c'),
            'checksum' => sha1($payloadJson),
            'relationalSync' => $relationalSync,
            'message' => 'Cloud state updated',
        ]);
    }

    json_response(404, ['ok' => false, 'message' => 'Route not found']);
} catch (Throwable $e) {
    json_response(500, [
        'ok' => false,
        'message' => 'Server error',
        'details' => $e->getMessage(),
    ]);
}
