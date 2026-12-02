<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: classes.php');
    exit;
}
csrf_check();

$userId  = (int)$_SESSION['user_id'];
$classId = (int)($_POST['class_id'] ?? 0);
$error = null;

try {
    $pdo->beginTransaction();

    // Жаттығу жолын құлыптаймыз: екі адам бір уақытта соңғы орынды ала алмайды
    $stmt = $pdo->prepare('SELECT id, title, capacity, start_time FROM classes WHERE id = ? FOR UPDATE');
    $stmt->execute([$classId]);
    $class = $stmt->fetch();

    if (!$class) {
        $error = 'Жаттығу табылмады.';
    } elseif (strtotime($class['start_time']) < time()) {
        $error = 'Бұл жаттығу басталып кеткен.';
    }

    if (!$error) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM memberships
             WHERE user_id = ? AND status = 'active' AND end_date >= CURDATE()"
        );
        $stmt->execute([$userId]);
        if ((int)$stmt->fetchColumn() === 0) {
            $error = 'Жазылу үшін белсенді абонемент қажет.';
        }
    }

    if (!$error) {
        $stmt = $pdo->prepare('SELECT id, status FROM class_bookings WHERE user_id = ? AND class_id = ?');
        $stmt->execute([$userId, $classId]);
        $existing = $stmt->fetch();
        if ($existing && $existing['status'] === 'booked') {
            $error = 'Сіз бұл жаттығуға жазылғансыз.';
        }
    }

    if (!$error) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM class_bookings WHERE class_id = ? AND status = 'booked'");
        $stmt->execute([$classId]);
        if ((int)$stmt->fetchColumn() >= (int)$class['capacity']) {
            $error = 'Бос орын қалмады.';
        }
    }

    if ($error) {
        $pdo->rollBack();
    } else {
        if ($existing) {
            $stmt = $pdo->prepare("UPDATE class_bookings SET status = 'booked' WHERE id = ?");
            $stmt->execute([$existing['id']]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO class_bookings (user_id, class_id) VALUES (?, ?)');
            $stmt->execute([$userId, $classId]);
        }
        $pdo->commit();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = 'Қате шықты. Кейінірек қайталап көріңіз.';
}

if ($error) {
    flash_set('error', $error);
    header('Location: classes.php');
} else {
    flash_set('success', 'Сіз «' . $class['title'] . '» жаттығуына жазылдыңыз.');
    header('Location: my_classes.php');
}
exit;
