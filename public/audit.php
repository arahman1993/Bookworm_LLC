<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['M']);
$conn = db();

$months = $conn->query(
    "SELECT DISTINCT DATE_FORMAT(`date`, '%Y-%m') AS ym, DATE_FORMAT(`date`, '%M %Y') AS label
     FROM Transactions
     ORDER BY ym DESC"
)->fetch_all(MYSQLI_ASSOC);

$validMonthKeys = array_column($months, 'ym');
$selectedMonth = (string) ($_GET['month'] ?? ($validMonthKeys[0] ?? ''));
if ($selectedMonth !== '' && !in_array($selectedMonth, $validMonthKeys, true)) {
    $selectedMonth = $validMonthKeys[0] ?? '';
}

$transactions = [];
$total = 0.0;

if ($selectedMonth !== '') {
    $stmt = $conn->prepare(
        "SELECT t.TID, t.ISBN, b.title, t.CID, t.EID, t.`date`, b.price
         FROM Transactions t
         JOIN Book b ON t.ISBN = b.ISBN
         WHERE DATE_FORMAT(t.`date`, '%Y-%m') = ?
         ORDER BY t.`date` ASC, t.TID ASC"
    );
    $stmt->bind_param('s', $selectedMonth);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($transactions as $row) {
        $total += (float) $row['price'];
    }
}

$selectedLabel = '';
foreach ($months as $m) {
    if ($m['ym'] === $selectedMonth) {
        $selectedLabel = $m['label'];
        break;
    }
}

render_header('Audit Reports', 'audit');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Monthly Audit Report</h1>
    <p class="text-muted mb-0">Manager view &middot; Itemized sales and revenue totals by month.</p>
  </div>
</div>

<div class="panel-card">
  <form action="audit.php" method="get" class="form-row align-items-end">
    <div class="form-group col-md-5 mb-md-0">
      <label for="audit-month">Select Month</label>
      <select id="audit-month" name="month" class="form-control">
        <?php foreach ($months as $m): ?>
          <option value="<?= e($m['ym']) ?>" <?= $selectedMonth === $m['ym'] ? 'selected' : '' ?>>
            <?= e($m['label']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group col-md-3 mb-0">
      <button type="submit" class="btn btn-primary btn-block">Generate Report</button>
    </div>
  </form>
</div>

<?php if ($selectedMonth !== ''): ?>
  <div class="row mb-3">
    <div class="col-sm-6 mb-2">
      <div class="stat-card">
        <div class="stat-label">Transactions in <?= e($selectedLabel) ?></div>
        <div class="stat-value"><?= e(count($transactions)) ?></div>
      </div>
    </div>
    <div class="col-sm-6 mb-2">
      <div class="stat-card">
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">$<?= e(number_format($total, 2)) ?></div>
      </div>
    </div>
  </div>

  <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="audit-table-caption">
    <table class="table table-striped">
      <caption id="audit-table-caption">Sales Transactions &mdash; <?= e($selectedLabel) ?></caption>
      <thead>
        <tr>
          <th scope="col">TID</th>
          <th scope="col">Date</th>
          <th scope="col">ISBN</th>
          <th scope="col">Book Title</th>
          <th scope="col">Customer</th>
          <th scope="col">Employee</th>
          <th scope="col">Price</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($transactions === []): ?>
          <tr>
            <td colspan="7" class="text-muted text-center py-4">No transactions recorded for this month.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($transactions as $t): ?>
            <tr>
              <td><code><?= e($t['TID']) ?></code></td>
              <td><?= e($t['date']) ?></td>
              <td><code><?= e($t['ISBN']) ?></code></td>
              <td><?= e($t['title']) ?></td>
              <td><code><?= e($t['CID']) ?></code></td>
              <td><code><?= e($t['EID']) ?></code></td>
              <td>$<?= e(number_format((float) $t['price'], 2)) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr class="font-weight-bold table-active">
          <td colspan="6">Total Revenue (<?= e(count($transactions)) ?> transactions)</td>
          <td>$<?= e(number_format($total, 2)) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
<?php else: ?>
  <div class="alert alert-info">No transactions exist in the database yet.</div>
<?php endif; ?>
<?php render_footer(); ?>
