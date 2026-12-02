<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: plans.php');
    exit;
}
csrf_check();

$planId = (int)($_POST['plan_id'] ?? 0);

$stmt = $pdo->prepare('SELECT id, name, duration_days FROM membership_plans WHERE id = ? AND is_active = 1');
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    flash_set('error', 'Абонемент табылмады.');
    header('Location: plans.php');
    exit;
}

// Бір уақытта тек бір белсенді абонемент
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM memberships
     WHERE user_id = ? AND status = 'active' AND end_date >= CURDATE()"
);
$stmt->execute([$_SESSION['user_id']]);
if ((int)$stmt->fetchColumn() > 0) {
    flash_set('error', 'Сізде белсенді абонемент бар. Ол біткен соң жаңасын алыңыз.');
    header('Location: my_membership.php');
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO memberships (user_id, plan_id, start_date, end_date)
     VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY))'
);
$stmt->execute([$_SESSION['user_id'], $plan['id'], (int)$plan['duration_days']]);

flash_set('success', 'Абонемент «' . $plan['name'] . '» сәтті рәсімделді.');
header('Location: my_membership.php');
exit;
