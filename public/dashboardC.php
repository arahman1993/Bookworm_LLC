<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['C']);
$conn = db();

$stmt = $conn->prepare(
    "SELECT t.TID, t.date, b.ISBN, b.title, b.Author, b.price
     FROM Transactions t
     JOIN Book b ON t.ISBN = b.ISBN
     WHERE t.CID = ?
     ORDER BY t.date DESC, t.TID DESC
     LIMIT 10"
);
$stmt->bind_param('s', $user['id']);
$stmt->execute();
$recentOrders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

render_header('Customer Dashboard', 'dashboard');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Welcome, <?= e($user['fname']) ?>!</h1>
    <p class="text-muted mb-0">Browse our bookstore catalog or place an online order.</p>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-6 mb-3">
    <a class="action-card" href="purchasebookcustomer.php">
      <h2>Purchase Books</h2>
      <p class="text-muted mb-0">Order from currently in-stock titles at BookWorm LLC.</p>
    </a>
  </div>
  <div class="col-md-6 mb-3">
    <a class="action-card" href="search.php">
      <h2>Search Catalog</h2>
      <p class="text-muted mb-0">Search books by title, author, ISBN, or genre.</p>
    </a>
  </div>
</div>

<div class="table-wrapper" tabindex="0" role="region" aria-labelledby="customer-orders-caption">
  <table class="table table-striped">
    <caption id="customer-orders-caption">Your Recent Purchases</caption>
    <thead>
      <tr>
        <th scope="col">Transaction</th>
        <th scope="col">Date</th>
        <th scope="col">Title</th>
        <th scope="col">Author</th>
        <th scope="col">ISBN</th>
        <th scope="col">Price</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($recentOrders === []): ?>
        <tr>
          <td colspan="6" class="text-muted text-center py-4">No purchases recorded yet.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($recentOrders as $order): ?>
          <tr>
            <td><code><?= e($order['TID']) ?></code></td>
            <td><?= e($order['date']) ?></td>
            <td><?= e($order['title']) ?></td>
            <td><?= e($order['Author']) ?></td>
            <td><code><?= e($order['ISBN']) ?></code></td>
            <td>$<?= e(number_format((float) $order['price'], 2)) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php render_footer(); ?>
