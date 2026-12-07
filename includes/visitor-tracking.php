<?php
function ensure_site_tracking_schema(PDO $pdo): void {
    static $ready = false;
    if ($ready) return;
    $exists=$pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='stats_visits'")->fetchColumn();
    if (!$exists) $pdo->exec("CREATE TABLE IF NOT EXISTS stats_visits (
        id INT AUTO_INCREMENT PRIMARY KEY, ip_address VARCHAR(45) NOT NULL,
        country VARCHAR(100) DEFAULT 'Unknown', page_url VARCHAR(255) NOT NULL,
        referrer VARCHAR(255) DEFAULT NULL, user_agent TEXT,
        is_unique TINYINT DEFAULT 1, utm_source VARCHAR(100), utm_medium VARCHAR(100),
        utm_campaign VARCHAR(100), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL, browser VARCHAR(50) DEFAULT 'Unknown', is_bot TINYINT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $columns=$pdo->query('SHOW COLUMNS FROM stats_visits')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['updated_at'=>'DATETIME NULL DEFAULT NULL', 'browser'=>"VARCHAR(50) DEFAULT 'Unknown'", 'is_bot'=>'TINYINT NOT NULL DEFAULT 0', 'is_unique'=>'TINYINT DEFAULT 1', 'utm_source'=>'VARCHAR(100) NULL', 'utm_medium'=>'VARCHAR(100) NULL', 'utm_campaign'=>'VARCHAR(100) NULL'] as $column=>$definition) {
        if (!in_array($column,$columns,true)) $pdo->exec("ALTER TABLE stats_visits ADD COLUMN `$column` $definition");
    }
    $ready=true;
}
function site_visitor_is_bot(string $userAgent): bool {
    if ($userAgent === '') return false;
    if (preg_match('/HeadlessChrome|bot|crawler|spider|slurp|lighthouse|embedly|quora link preview|vkShare|W3C_Validator|WhatsApp|Flipboard|tumblr|SkypeShell|developers\.google\.com|python-requests|node-fetch|axios|curl|Go-http-client|postman/i', $userAgent)) return true;
    return strlen($userAgent) < 30 && !preg_match('/Mobile|Safari|Firefox|Chrome/i', $userAgent);
}

// One record per PHP session per calendar day. Heartbeats only refresh that record.
function record_site_visit(PDO $pdo, array $visitor): int {
    ensure_site_tracking_schema($pdo);
    $visitId = (int)($_SESSION['visit_id'] ?? 0);
    if ($visitId) {
        $stmt = $pdo->prepare('SELECT id FROM stats_visits WHERE id = ? AND created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY');
        $stmt->execute([$visitId]);
        if (!$stmt->fetchColumn()) $visitId = 0;
    }
    if ($visitId) {
        $stmt = $pdo->prepare('UPDATE stats_visits SET page_url = ?, updated_at = NOW(), browser = ? WHERE id = ?');
        $stmt->execute([$visitor['page'], $visitor['browser'], $visitId]);
    } else {
        $stmt = $pdo->prepare('SELECT id FROM stats_visits WHERE ip_address = ? AND created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY AND is_bot = ? LIMIT 1');
        $stmt->execute([$visitor['ip'], $visitor['is_bot']]);
        $unique = $stmt->fetchColumn() ? 0 : 1;
        $stmt = $pdo->prepare('INSERT INTO stats_visits (ip_address, country, page_url, user_agent, browser, is_unique, utm_source, utm_medium, utm_campaign, is_bot, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$visitor['ip'], $visitor['country'], $visitor['page'], $visitor['user_agent'], $visitor['browser'], $unique,
            $visitor['utm_source'] ?? null, $visitor['utm_medium'] ?? null, $visitor['utm_campaign'] ?? null, $visitor['is_bot']]);
        $visitId = (int)$pdo->lastInsertId();
    }
    $_SESSION['visit_id'] = $visitId;
    return $visitId;
}

function site_visits_today(PDO $pdo): int {
    ensure_site_tracking_schema($pdo);
    // Also includes sessions created before this fix that were active today.
    return (int)$pdo->query('SELECT COUNT(*) FROM stats_visits WHERE COALESCE(is_bot, 0) = 0 AND
        ((created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY) OR
         (updated_at >= CURDATE() AND updated_at < CURDATE() + INTERVAL 1 DAY))')->fetchColumn();
}
