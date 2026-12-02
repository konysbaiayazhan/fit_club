<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_login();

$pageTitle = 'Менің абонементім';
$active = 'profile';

$stmt = $pdo->prepare(
    'SELECT m.id, m.start_date, m.end_date, m.status, p.name, p.price
     FROM memberships m JOIN membership_plans p ON p.id = m.plan_id
     WHERE m.user_id = ? ORDER BY m.start_date DESC, m.id DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();

$current = null;
foreach ($rows as $r) {
    if ($r['status'] === 'active' && $r['end_date'] >= date('Y-m-d')) {
        $current = $r;
        break;
    }
}
$flash = flash_get();

require 'includes/header.php';
?>

  <div class="page-head">
    <div class="container">
      <h1>Менің абонементім</h1>
    </div>
  </div>

  <section>
    <div class="container">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
      <?php endif; ?>

      <?php if ($current): ?>
        <?php $daysLeft = (int)ceil((strtotime($current['end_date']) - strtotime(date('Y-m-d'))) / 86400); ?>
        <div class="card" style="max-width:520px; margin-bottom:28px">
          <h3>Белсенді абонемент: <?= e($current['name']) ?></h3>
          <p>Басталуы: <?= e(date('d.m.Y', strtotime($current['start_date']))) ?></p>
          <p>Аяқталуы: <?= e(date('d.m.Y', strtotime($current['end_date']))) ?></p>
          <p><strong>Қалды: <?= $daysLeft ?> күн</strong></p>
        </div>
      <?php else: ?>
        <div class="card" style="max-width:520px; margin-bottom:28px">
          <h3>Белсенді абонемент жоқ</h3>
          <p>Жаттығуларға жазылу үшін абонемент алыңыз.</p>
          <br><a href="plans.php" class="btn btn-primary btn-sm">Абонемент алу</a>
        </div>
      <?php endif; ?>

      <?php if ($rows): ?>
      <h3 style="margin-bottom:12px">Тарих</h3>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Абонемент</th><th>Басталуы</th><th>Аяқталуы</th><th>Бағасы</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['name']) ?></td>
              <td><?= e(date('d.m.Y', strtotime($r['start_date']))) ?></td>
              <td><?= e(date('d.m.Y', strtotime($r['end_date']))) ?></td>
              <td><?= number_format((float)$r['price'], 0, '', ' ') ?> ₸</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </section>

<?php require 'includes/footer.php'; ?>
