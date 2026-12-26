<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['C']);
$conn = db();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['isbn'])) {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $isbn = trim((string) ($_POST['isbn'] ?? ''));

        try {
            $conn->begin_transaction();

            $update = $conn->prepare("UPDATE Book SET count = count - 1 WHERE ISBN = ? AND count > 0");
            $update->bind_param('s', $isbn);
            $update->execute();
            $affected = $update->affected_rows;
            $update->close();

            if ($affected === 1) {
                $tid = next_transaction_id($conn);
                $cid = $user['id'];
                $eid = 'E00'; // Online User sentinel employee
                $today = date('Y-m-d');

                $insert = $conn->prepare(
                    "INSERT INTO Transactions (TID, ISBN, CID, EID, `date`) VALUES (?, ?, ?, ?, ?)"
                );
                $insert->bind_param('sssss', $tid, $isbn, $cid, $eid, $today);
                $insert->execute();
                $insert->close();

                $conn->commit();
                $message = "Purchase successful! Confirmation #{$tid} for ISBN {$isbn}.";
            } else {
                $conn->rollback();
                $error = "Sorry, book {$isbn} is currently out of stock.";
            }
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $error = 'Could not complete your purchase. Please try again.';
        }
    }
}

$books = $conn->query("SELECT ISBN, title, Author, genre, price, count FROM Book WHERE count > 0 ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

render_header('Purchase Books', 'purchase');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Purchase Books</h1>
    <p class="text-muted mb-0">Order online from currently available BookWorm LLC inventory.</p>
  </div>
</div>

<?php if ($message !== ''): ?>
  <div class="alert alert-success" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="table-wrapper" tabindex="0" role="region" aria-labelledby="customer-purchase-caption">
  <table class="table table-striped">
    <caption id="customer-purchase-caption">Available Books</caption>
    <thead>
      <tr>
        <th scope="col">ISBN</th>
        <th scope="col">Title</th>
        <th scope="col">Author</th>
        <th scope="col">Genre</th>
        <th scope="col">Available</th>
        <th scope="col">Price</th>
        <th scope="col">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($books === []): ?>
        <tr>
          <td colspan="7" class="text-muted text-center py-4">All titles are currently out of stock.</td>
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
              <form action="purchasebookcustomer.php" method="post" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="isbn" value="<?= e($book['ISBN']) ?>">
                <button type="submit" class="btn btn-sm btn-primary">
                  Purchase ($<?= e(number_format((float) $book['price'], 2)) ?>)
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php render_footer(); ?>
