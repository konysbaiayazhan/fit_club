<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$pageTitle = 'Абонементтер';
$active = 'plans';

$plans = $pdo->query(
    'SELECT id, name, duration_days, price, description
     FROM membership_plans WHERE is_active = 1 ORDER BY duration_days'
)->fetchAll();
$flash = flash_get();

require 'includes/header.php';
?>

  <div class="page-head">
    <div class="container">
      <h1>Абонементтер</h1>
      <p>Өзіңізге ыңғайлы мерзімді таңдаңыз</p>
    </div>
  </div>

  <section>
    <div class="container">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
      <?php endif; ?>

      <div class="grid grid-3">
        <?php foreach ($plans as $p): ?>
        <div class="card plan">
          <h3><?= e($p['name']) ?></h3>
          <div class="price"><?= number_format((float)$p['price'], 0, '', ' ') ?> ₸<small> / <?= (int)$p['duration_days'] ?> күн</small></div>
          <ul><li><?= e($p['description']) ?></li></ul>
          <?php if (is_logged_in()): ?>
            <form method="post" action="buy_plan.php">
              <?= csrf_field() ?>
              <input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
              <button type="submit" class="btn btn-primary btn-block">Сатып алу</button>
            </form>
          <?php else: ?>
            <a href="login.php" class="btn btn-outline btn-block">Кіріп сатып алу</a>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

<?php require 'includes/footer.php'; ?>
