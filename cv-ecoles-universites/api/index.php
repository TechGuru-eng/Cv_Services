<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once dirname(__DIR__, 2) . '/includes/upload_helper.php';
require_once dirname(__DIR__, 2) . '/admin/config/db.php';

function campusReply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    campusReply(405, ['ok' => false, 'error' => 'Méthode non autorisée.']);
}
if (!rate_limit_ok('campus-quote', 12, 600)) {
    campusReply(429, ['ok' => false, 'error' => 'Trop de demandes. Réessayez dans quelques minutes.']);
}
$csrf = (string)($_SERVER['HTTP_X_CAMPUS_CSRF'] ?? '');
if (empty($_SESSION['campus_csrf']) || !hash_equals((string)$_SESSION['campus_csrf'], $csrf)) {
    campusReply(403, ['ok' => false, 'error' => 'Session expirée. Actualisez la page puis réessayez.']);
}
$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 20000) campusReply(413, ['ok' => false, 'error' => 'Demande trop volumineuse.']);
$input = json_decode($raw, true);
if (!is_array($input)) campusReply(400, ['ok' => false, 'error' => 'Demande invalide.']);

// Silently accept bot submissions without storing them.
if (trim((string)($input['company_site'] ?? '')) !== '') {
    campusReply(200, ['ok' => true, 'reference' => 'ECO-' . date('ymd') . '-0000', 'package' => 'Demande reçue', 'price' => null]);
}
$fieldLimits = [
    'institution_name' => 180, 'institution_type' => 80, 'city' => 100,
    'contact_name' => 160, 'contact_role' => 100, 'email' => 254,
    'phone' => 32, 'website' => 255, 'programs' => 1000,
    'cv_language' => 40, 'deadline' => 80, 'message' => 3000,
];
$data = [];
foreach ($fieldLimits as $field => $limit) {
    $value = trim((string)($input[$field] ?? ''));
    if (strlen($value) > $limit) campusReply(422, ['ok' => false, 'error' => 'Un ou plusieurs champs sont trop longs.']);
    $data[$field] = $value;
}
$students = filter_var($input['students'] ?? null, FILTER_VALIDATE_INT);
$errors = [];
if (strlen($data['institution_name']) < 2) $errors['institution_name'] = 'Indiquez le nom de votre établissement.';
if (strlen($data['institution_type']) < 2) $errors['institution_type'] = 'Choisissez le type d’établissement.';
if (strlen($data['city']) < 2) $errors['city'] = 'Indiquez la ville.';
if (strlen($data['contact_name']) < 3 || !str_contains($data['contact_name'], ' ')) $errors['contact_name'] = 'Indiquez votre nom et votre prénom.';
if (strlen($data['contact_role']) < 2) $errors['contact_role'] = 'Indiquez votre fonction.';
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Adresse e-mail invalide.';
if (!preg_match('/^\+?[0-9 ().-]{8,22}$/', $data['phone']) || strlen(preg_replace('/\D/', '', $data['phone'])) < 8) $errors['phone'] = 'Numéro de téléphone invalide.';
if ($students === false || $students < 1 || $students > 100000) $errors['students'] = 'Indiquez un effectif valide.';
if (empty($input['consent'])) $errors['consent'] = 'Votre accord est requis.';
if ($errors) campusReply(422, ['ok' => false, 'error' => 'Veuillez corriger les champs signalés.', 'fields' => $errors]);

$package = 'Offre sur mesure';
$price = null;
if ($students >= 400 && $students <= 599) { $package = 'Pack Essentiel'; $price = 400000; }
elseif ($students === 600) { $package = 'Pack Campus'; $price = 500000; }
elseif ($students >= 601 && $students <= 1000) { $package = 'Pack Institution'; $price = 700000; }

try {
    $pdo->beginTransaction();
    $find = $pdo->prepare('SELECT id FROM school_leads WHERE email = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) ORDER BY id DESC LIMIT 1');
    $find->execute([$data['email']]);
    $existingId = $find->fetchColumn();
    $duplicate = $existingId !== false;
    if ($duplicate) {
        $id = (int)$existingId;
    } else {
        $contact = $data['contact_name'] . ' (' . $data['contact_role'] . ')';
        $stmt = $pdo->prepare('INSERT INTO school_leads (school_name, city, students_count, package, contact_name, phone, email, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$data['institution_name'], $data['city'], $students, $package, $contact, $data['phone'], $data['email']]);
        $id = (int)$pdo->lastInsertId();
    }
    $pdo->commit();
    campusReply(200, [
        'ok' => true,
        'reference' => 'ECO-' . date('ymd') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT),
        'duplicate' => $duplicate,
        'package' => $package,
        'price' => $price,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Campus quote save failed: ' . $e->getMessage());
    campusReply(500, ['ok' => false, 'error' => 'Erreur serveur. Réessayez ou écrivez-nous sur WhatsApp au +237 654 250 688.']);
}
