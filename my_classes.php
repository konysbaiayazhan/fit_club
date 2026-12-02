<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_login();

$pageTitle = 'Менің жаттығуларым';
$active = 'profile';

$stmt = $pdo->prepare(
    'SELECT b.id, b.status, c.title, c.category, c.start_time, c.duration_min, t.full_name AS trainer
     FROM class_bookings b
     JOIN classes c  ON c.id = b.class_id
     JOIN trainers t ON t.id = c.trainer_id
     WHERE b.user_id = ?
     ORDER BY c.start_time DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();
$flash = flash_get();

require 'includes/header.php';
?>

  <div class="page-head">
    <div class="container">
      <h1>Менің жаттығуларым</h1>
    </div>
  </div>

  <section>
    <div class="container">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
      <?php endif; ?>

      <?php if (!$rows): ?>
        <div class="card" style="max-width:520px">
          <h3>Әзірге жазылу жоқ</h3>
          <p>Кестеден өзіңізге ұнайтын жаттығуды таңдаңыз.</p>
          <br><a href="classes.php" class="btn btn-primary btn-sm">Кестені көру</a>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Жаттығу</th><th>Категория</th><th>Жаттықтырушы</th><th>Күні</th><th>Күйі</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <?php $future = strtotime($r['start_time']) > time(); ?>
            <tr>
              <td><?= e($r['title']) ?></td>
              <td><?= e($r['category']) ?></td>
              <td><?= e($r['trainer']) ?></td>
              <td><?= e(date('d.m.Y H:i', strtotime($r['start_time']))) ?></td>
              <td><?= $r['status'] === 'cancelled' ? 'Бас тартылды' : ($future ? 'Жазылғансыз' : 'Өтті') ?></td>
              <td class="actions">
                <?php if ($r['status'] === 'booked' && $future): ?>
                <form method="post" action="cancel_booking.php" onsubmit="return confirm('Жазылудан бас тартасыз ба?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Бас тарту</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </section>

<?php require 'includes/footer.php'; ?>
