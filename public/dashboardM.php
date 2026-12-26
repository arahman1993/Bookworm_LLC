<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['M']);
$conn = db();

$stats = [
    'books' => 0,
    'out_of_stock' => 0,
    'employees' => 0,
    'revenue' => 0.0,
];

$res = $conn->query("SELECT COUNT(*) AS total, SUM(CASE WHEN count = 0 THEN 1 ELSE 0 END) AS oos FROM Book");
if ($row = $res->fetch_assoc()) {
    $stats['books'] = (int) $row['total'];
    $stats['out_of_stock'] = (int) ($row['oos'] ?? 0);
}

$res = $conn->query("SELECT COUNT(*) AS total FROM Employee WHERE type IN ('M', 'B')");
if ($row = $res->fetch_assoc()) {
    $stats['employees'] = (int) $row['total'];
}

$res = $conn->query("SELECT COALESCE(SUM(b.price), 0) AS total FROM Transactions t JOIN Book b ON t.ISBN = b.ISBN");
if ($row = $res->fetch_assoc()) {
    $stats['revenue'] = (float) $row['total'];
}

render_header('Manager Dashboard', 'dashboard');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Welcome, <?= e($user['fname']) ?></h1>
    <p class="text-muted mb-0">Manager overview &middot; Full store operations, staff, and monthly audits.</p>
  </div>
</div>

<div class="row mb-4">
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="stat-card">
      <div class="stat-label">Catalog Titles</div>
      <div class="stat-value"><?= e($stats['books']) ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="stat-card">
      <div class="stat-label">Out of Stock</div>
      <div class="stat-value"><?= e($stats['out_of_stock']) ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="stat-card">
      <div class="stat-label">Active Staff</div>
      <div class="stat-value"><?= e($stats['employees']) ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="stat-card">
      <div class="stat-label">Recorded Revenue</div>
      <div class="stat-value">$<?= e(number_format($stats['revenue'], 2)) ?></div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-6 col-lg-4 mb-3">
    <a class="action-card" href="bookpurchase.php">
      <h2>Record Book Sale</h2>
      <p class="text-muted mb-0">Process in-store book purchases and log transactions to inventory.</p>
    </a>
  </div>
  <div class="col-md-6 col-lg-4 mb-3">
    <a class="action-card" href="search.php">
      <h2>Search Catalog</h2>
      <p class="text-muted mb-0">Look up titles by title, ISBN, author, or genre with live stock levels.</p>
    </a>
  </div>
  <div class="col-md-6 col-lg-4 mb-3">
    <a class="action-card" href="inventory.php">
      <h2>Manage Inventory</h2>
      <p class="text-muted mb-0">Add new books to the catalog and adjust on-hand stock counts.</p>
    </a>
  </div>
  <div class="col-md-6 col-lg-4 mb-3">
    <a class="action-card" href="audit.php">
      <h2>Audit Reports</h2>
      <p class="text-muted mb-0">Generate monthly transaction reports with itemized pricing and totals.</p>
    </a>
  </div>
  <div class="col-md-6 col-lg-4 mb-3">
    <a class="action-card" href="employees.php">
      <h2>Manage Employees</h2>
      <p class="text-muted mb-0">View staff directory by branch and onboard new managers or clerks.</p>
    </a>
  </div>
</div>
<?php render_footer(); ?>
