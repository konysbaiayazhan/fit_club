<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_classes.php');
    exit;
}
csrf_check();

$bookingId = (int)($_POST['booking_id'] ?? 0);

// Тек өз жазылуын болдырмауға болады (b.user_id = ?)
$stmt = $pdo->prepare(
    "SELECT b.id, c.start_time
     FROM class_bookings b JOIN classes c ON c.id = b.class_id
     WHERE b.id = ? AND b.user_id = ? AND b.status = 'booked'"
);
$stmt->execute([$bookingId, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    flash_set('error', 'Жазылу табылмады.');
} elseif (strtotime($booking['start_time']) - time() < 2 * 3600) {
    flash_set('error', 'Жаттығуға 2 сағаттан аз қалды, бас тартуға болмайды.');
} else {
    $stmt = $pdo->prepare("UPDATE class_bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking['id'], $_SESSION['user_id']]);
    flash_set('success', 'Жазылудан бас тарттыңыз.');
}
header('Location: my_classes.php');
exit;
