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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (isset($_POST['addInventory'])) {
        $isbn = trim((string) ($_POST['ISBN'] ?? ''));
        $title = trim((string) ($_POST['Title'] ?? ''));
        $author = trim((string) ($_POST['Author'] ?? ''));
        $publisher = trim((string) ($_POST['Publisher'] ?? ''));
        $edition = trim((string) ($_POST['Edition'] ?? ''));
        $priceRaw = trim((string) ($_POST['Price'] ?? ''));
        $countRaw = trim((string) ($_POST['Count'] ?? ''));
        $genre = trim((string) ($_POST['Genre'] ?? ''));

        if ($isbn === '' || strlen($isbn) > 10 || $title === '' || $author === '' || $publisher === '' || $edition === '' || $genre === '') {
            $error = 'Please complete all fields (ISBN must be 10 characters or fewer).';
        } elseif (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
            $error = 'Price must be a valid non-negative number.';
        } elseif (filter_var($countRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 32767]]) === false) {
            $error = 'Count must be a whole number between 0 and 32767.';
        } else {
            $price = number_format((float) $priceRaw, 2, '.', '');
            $count = (int) $countRaw;

            try {
                $stmt = $conn->prepare(
                    "INSERT INTO Book (ISBN, title, Author, Publisher, Edition, price, count, genre)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('ssssssis', $isbn, $title, $author, $publisher, $edition, $price, $count, $genre);
                $stmt->execute();
                $stmt->close();
                $message = "Added \"{$title}\" (ISBN {$isbn}) to inventory.";
            } catch (mysqli_sql_exception $ex) {
                $error = $ex->getCode() === 1062
                    ? "A book with ISBN {$isbn} already exists."
                    : 'Could not add book. Please verify your inputs.';
            }
        }
    } elseif (isset($_POST['editCount'])) {
        $isbn = trim((string) ($_POST['isbn'] ?? ''));
        $countRaw = trim((string) ($_POST['count'] ?? ''));

        if ($isbn === '' || filter_var($countRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 32767]]) === false) {
            $error = 'Please enter a valid whole number (0 or greater) for stock count.';
        } else {
            $count = (int) $countRaw;
            $lookup = $conn->prepare("SELECT count FROM Book WHERE ISBN = ? LIMIT 1");
            $lookup->bind_param('s', $isbn);
            $lookup->execute();
            $existing = $lookup->get_result()->fetch_assoc();
            $lookup->close();

            if ($existing === null) {
                $error = "Book with ISBN {$isbn} was not found.";
            } elseif ((int) $existing['count'] === $count) {
                $message = "Stock count for ISBN {$isbn} is already {$count}.";
            } else {
                $stmt = $conn->prepare("UPDATE Book SET count = ? WHERE ISBN = ?");
                $stmt->bind_param('is', $count, $isbn);
                $stmt->execute();
                $stmt->close();
                $message = "Updated stock count for ISBN {$isbn} to {$count}.";
            }
        }
    }
}

$books = $conn->query("SELECT ISBN, title, Author, Publisher, Edition, price, count, genre FROM Book ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

render_header('Inventory Management', 'inventory');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Inventory Management</h1>
    <p class="text-muted mb-0">Add new books to the catalog or update on-hand stock counts.</p>
  </div>
</div>

<?php if ($message !== ''): ?>
  <div class="alert alert-success" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<section class="panel-card" aria-labelledby="add-book-heading">
  <h2 id="add-book-heading" class="h5 mb-3">Add New Book</h2>
  <form action="inventory.php" method="post" aria-labelledby="add-book-heading">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="inv-isbn">ISBN (10 chars) <span aria-hidden="true">*</span></label>
        <input type="text" id="inv-isbn" name="ISBN" class="form-control" maxlength="10" autocorrect="off" spellcheck="false" required>
      </div>
      <div class="form-group col-md-5">
        <label for="inv-title">Title <span aria-hidden="true">*</span></label>
        <input type="text" id="inv-title" name="Title" class="form-control" maxlength="50" required>
      </div>
      <div class="form-group col-md-4">
        <label for="inv-author">Author <span aria-hidden="true">*</span></label>
        <input type="text" id="inv-author" name="Author" class="form-control" maxlength="30" required>
      </div>
      <div class="form-group col-md-3">
        <label for="inv-publisher">Publisher <span aria-hidden="true">*</span></label>
        <input type="text" id="inv-publisher" name="Publisher" class="form-control" maxlength="30" required>
      </div>
      <div class="form-group col-md-3">
        <label for="inv-edition">Edition <span aria-hidden="true">*</span></label>
        <input type="text" id="inv-edition" name="Edition" class="form-control" maxlength="45" required>
      </div>
      <div class="form-group col-md-2">
        <label for="inv-price">Price ($) <span aria-hidden="true">*</span></label>
        <input type="number" id="inv-price" name="Price" class="form-control" step="0.01" min="0" required>
      </div>
      <div class="form-group col-md-2">
        <label for="inv-count">Count <span aria-hidden="true">*</span></label>
        <input type="number" id="inv-count" name="Count" class="form-control" step="1" min="0" max="32767" required>
      </div>
      <div class="form-group col-md-2">
        <label for="inv-genre">Genre <span aria-hidden="true">*</span></label>
        <input type="text" id="inv-genre" name="Genre" class="form-control" maxlength="30" required>
      </div>
    </div>
    <button type="submit" name="addInventory" value="1" class="btn btn-primary">Add Book</button>
  </form>
</section>

<div class="table-wrapper" tabindex="0" role="region" aria-labelledby="inventory-table-caption">
  <table class="table table-striped">
    <caption id="inventory-table-caption">Current Bookstore Inventory (<?= e(count($books)) ?> titles)</caption>
    <thead>
      <tr>
        <th scope="col">ISBN</th>
        <th scope="col">Title</th>
        <th scope="col">Author</th>
        <th scope="col">Publisher</th>
        <th scope="col">Edition</th>
        <th scope="col">Genre</th>
        <th scope="col">Price</th>
        <th scope="col">Stock</th>
        <th scope="col">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($books as $book): ?>
        <tr>
          <td><code><?= e($book['ISBN']) ?></code></td>
          <td><?= e($book['title']) ?></td>
          <td><?= e($book['Author']) ?></td>
          <td><?= e($book['Publisher']) ?></td>
          <td><?= e($book['Edition']) ?></td>
          <td><?= e($book['genre']) ?></td>
          <td>$<?= e(number_format((float) $book['price'], 2)) ?></td>
          <td>
            <?php if ((int) $book['count'] === 0): ?>
              <span class="badge badge-danger">0 (Out)</span>
            <?php elseif ((int) $book['count'] <= 5): ?>
              <span class="badge badge-warning"><?= e($book['count']) ?> (Low)</span>
            <?php else: ?>
              <span class="badge badge-success"><?= e($book['count']) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <button
              type="button"
              class="btn btn-sm btn-outline-primary"
              data-edit-count-isbn="<?= e($book['ISBN']) ?>"
              data-edit-count-value="<?= e($book['count']) ?>"
              data-edit-count-title="<?= e($book['title']) ?>"
            >Edit Count</button>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<dialog id="editCountDialog" class="bw-dialog" closedby="any" aria-labelledby="edit-dialog-title">
  <h1 id="edit-dialog-title" class="h5 mb-2">Update Stock Count</h1>
  <p id="edit-book-label" class="text-muted small mb-3"></p>
  <form action="inventory.php" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="isbn" id="edit-isbn">
    <div class="form-group">
      <label for="edit-count">New Stock Count <span aria-hidden="true">*</span></label>
      <input type="number" id="edit-count" name="count" class="form-control" min="0" max="32767" step="1" required autofocus>
    </div>
    <div class="d-flex justify-content-end" style="gap: 0.5rem;">
      <button type="button" id="cancelEditCountBtn" class="btn btn-outline-secondary">Cancel</button>
      <button type="submit" name="editCount" value="1" class="btn btn-primary">Save Count</button>
    </div>
  </form>
</dialog>
<?php render_footer(); ?>
