<?php
function createOrderResumeLink(PDO $pdo, int $prospectId): string {
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_resume_links (token_hash CHAR(64) PRIMARY KEY, prospect_id INT NOT NULL, expires_at DATETIME NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $token=bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO order_resume_links(token_hash,prospect_id,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))')->execute([hash('sha256',$token),$prospectId]);
    return 'https://moncvpro.hiremeguide.com/resume-order?token='.$token;
}
