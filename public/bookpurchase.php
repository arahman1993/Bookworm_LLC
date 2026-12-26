<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['M', 'B']);
$conn = db();

$message = '';
$error = '';
$selectedCustomer = 'C00';

// Load valid customers for in-store sale attribution (defaulting to C00 walk-in)
$customers = $conn->query("SELECT CID, fname, lname FROM Customer ORDER BY CID ASC")->fetch_all(MYSQLI_ASSOC);
$validCustomerIds = array_column($customers, 'CID');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['isbn'])) {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $isbn = trim((string) ($_POST['isbn'] ?? ''));
        $cid = trim((string) ($_POST['cid'] ?? 'C00'));
        if (!in_array($cid, $validCustomerIds, true)) {
            $cid = 'C00';
        }
        $selectedCustomer = $cid;

        try {
            $conn->begin_transaction();

            $update = $conn->prepare("UPDATE Book SET count = count - 1 WHERE ISBN = ? AND count > 0");
            $update->bind_param('s', $isbn);
            $update->execute();
            $affected = $update->affected_rows;
            $update->close();

            if ($affected === 1) {
                $tid = next_transaction_id($conn);
                $eid = $user['id'];
                $today = date('Y-m-d');

                $insert = $conn->prepare(
                    "INSERT INTO Transactions (TID, ISBN, CID, EID, `date`) VALUES (?, ?, ?, ?, ?)"
                );
                $insert->bind_param('sssss', $tid, $isbn, $cid, $eid, $today);
                $insert->execute();
                $insert->close();

                $conn->commit();
                $message = "Purchase recorded (Transaction {$tid}) for ISBN {$isbn}.";
            } else {
                $conn->rollback();
                $error = "Unable to complete purchase: book {$isbn} is out of stock or not found.";
            }
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $error = 'Could not record transaction. Please try again.';
        }
    }
}

$books = $conn->query("SELECT ISBN, title, Author, genre, price, count FROM Book WHERE count > 0 ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

render_header('Record Book Sale', 'sales');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Record Book Sale</h1>
    <p class="text-muted mb-0">In-store point of sale &middot; Logged under employee <code><?= e($user['id']) ?></code>.</p>
  </div>
</div>

<?php if ($message !== ''): ?>
  <div class="alert alert-success" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="panel-card">
  <div class="form-group mb-0" style="max-width: 360px;">
    <label for="sale-customer-select">Assign Sale to Customer</label>
    <select id="sale-customer-select" class="form-control" form="customer-sync">
      <?php foreach ($customers as $c): ?>
        <option value="<?= e($c['CID']) ?>" <?= $selectedCustomer === $c['CID'] ? 'selected' : '' ?>>
          <?= e($c['CID'] . ' — ' . $c['fname'] . ' ' . $c['lname']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <small class="form-text text-muted">Defaults to <code>C00</code> (Unregistered Customer) for walk-in sales.</small>
  </div>
</div>

<div class="table-wrapper" tabindex="0" role="region" aria-labelledby="sales-table-caption">
  <table class="table table-striped">
    <caption id="sales-table-caption">In-Stock Books Available for Sale</caption>
    <thead>
      <tr>
        <th scope="col">ISBN</th>
        <th scope="col">Title</th>
        <th scope="col">Author</th>
        <th scope="col">Genre</th>
        <th scope="col">In Stock</th>
        <th scope="col">Price</th>
        <th scope="col">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($books === []): ?>
        <tr>
          <td colspan="7" class="text-muted text-center py-4">No books currently in stock.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($books as $book): ?>
          <tr>
            <td><code><?= e($book['ISBN']) ?></code></td>
            <td><?= e($book['title']) ?></td>
            <td><?= e($book['Author']) ?></td>
            <td><?= e($book['genre']) ?></td>
            <td><?= e($book['count']) ?></td>
            <td>$<?= e(number_format((float) $book['price'], 2)) ?></td>
            <td>
              <form action="bookpurchase.php" method="post" class="m-0 js-sale-form">
                <?= csrf_field() ?>
                <input type="hidden" name="isbn" value="<?= e($book['ISBN']) ?>">
                <input type="hidden" name="cid" value="<?= e($selectedCustomer) ?>" class="js-sale-cid">
                <button type="submit" class="btn btn-sm btn-primary">Record Sale</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('sale-customer-select');
    if (!select) return;
    const sync = () => {
      document.querySelectorAll('.js-sale-cid').forEach((input) => {
        input.value = select.value;
      });
    };
    select.addEventListener('change', sync);
  });
</script>
<?php render_footer(); ?>
