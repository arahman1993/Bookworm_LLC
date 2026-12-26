<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['M', 'B']);
$conn = db();

$inStock = 0;
$outOfStock = 0;
$res = $conn->query("SELECT SUM(CASE WHEN count > 0 THEN 1 ELSE 0 END) AS instock, SUM(CASE WHEN count = 0 THEN 1 ELSE 0 END) AS oos FROM Book");
if ($row = $res->fetch_assoc()) {
    $inStock = (int) ($row['instock'] ?? 0);
    $outOfStock = (int) ($row['oos'] ?? 0);
}

render_header('Employee Dashboard', 'dashboard');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Welcome, <?= e($user['fname']) ?></h1>
    <p class="text-muted mb-0">Employee portal &middot; Process sales, search titles, and update stock.</p>
  </div>
</div>

<div class="row mb-4">
  <div class="col-sm-6 mb-3">
    <div class="stat-card">
      <div class="stat-label">Titles In Stock</div>
      <div class="stat-value"><?= e($inStock) ?></div>
    </div>
  </div>
  <div class="col-sm-6 mb-3">
    <div class="stat-card">
      <div class="stat-label">Titles Out of Stock</div>
      <div class="stat-value"><?= e($outOfStock) ?></div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-4 mb-3">
    <a class="action-card" href="bookpurchase.php">
      <h2>Record Book Sale</h2>
      <p class="text-muted mb-0">Complete in-store customer purchases and update stock automatically.</p>
    </a>
  </div>
  <div class="col-md-4 mb-3">
    <a class="action-card" href="search.php">
      <h2>Search Catalog</h2>
      <p class="text-muted mb-0">Find books by title, ISBN, author, or genre.</p>
    </a>
  </div>
  <div class="col-md-4 mb-3">
    <a class="action-card" href="inventory.php">
      <h2>Manage Inventory</h2>
      <p class="text-muted mb-0">Add new catalog entries and update on-hand counts.</p>
    </a>
  </div>
</div>
<?php render_footer(); ?>
