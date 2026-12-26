<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['M', 'B', 'C']);
$conn = db();

$allowedColumns = [
    'title' => 'Title',
    'ISBN' => 'ISBN',
    'Author' => 'Author',
    'genre' => 'Genre',
];

$column = (string) ($_GET['column'] ?? 'title');
if (!array_key_exists($column, $allowedColumns)) {
    $column = 'title';
}
$search = trim((string) ($_GET['search'] ?? ''));
$hasSearched = isset($_GET['search']);

$results = [];
if ($hasSearched) {
    $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    $pattern = '%' . $escapedSearch . '%';
    // $column is strictly allowlisted above against $allowedColumns keys
    $sql = "SELECT ISBN, title, Author, Publisher, Edition, genre, price, count
            FROM Book
            WHERE `{$column}` LIKE ? ESCAPE '\\\\'
            ORDER BY title ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $pattern);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

render_header('Search Catalog', 'search');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Search Catalog</h1>
    <p class="text-muted mb-0">Find books by title, ISBN, author, or genre.</p>
  </div>
</div>

<div class="panel-card">
  <search>
    <form action="search.php" method="get" class="form-row align-items-end">
      <div class="form-group col-md-6 mb-md-0">
        <label for="search-query">Search Term</label>
        <input
          type="search"
          id="search-query"
          name="search"
          class="form-control"
          value="<?= e($search) ?>"
          placeholder="e.g. Seuss, Obama, children..."
          autocorrect="off"
          spellcheck="false"
        >
      </div>
      <div class="form-group col-md-4 mb-md-0">
        <label for="search-column">Search By</label>
        <select id="search-column" name="column" class="form-control">
          <?php foreach ($allowedColumns as $colKey => $colLabel): ?>
            <option value="<?= e($colKey) ?>" <?= $column === $colKey ? 'selected' : '' ?>>
              <?= e($colLabel) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group col-md-2 mb-0">
        <button type="submit" class="btn btn-primary btn-block">Search</button>
      </div>
    </form>
  </search>
</div>

<?php if ($hasSearched): ?>
  <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="search-results-caption">
    <table class="table table-striped">
      <caption id="search-results-caption">
        Search Results (<?= e(count($results)) ?> <?= count($results) === 1 ? 'book' : 'books' ?> found)
      </caption>
      <thead>
        <tr>
          <th scope="col">Title</th>
          <th scope="col">Author</th>
          <th scope="col">ISBN</th>
          <th scope="col">Publisher</th>
          <th scope="col">Edition</th>
          <th scope="col">Genre</th>
          <th scope="col">Price</th>
          <th scope="col">Stock</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($results === []): ?>
          <tr>
            <td colspan="8" class="text-muted text-center py-4">No matching books found.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($results as $row): ?>
            <tr>
              <td><?= e($row['title']) ?></td>
              <td><?= e($row['Author']) ?></td>
              <td><code><?= e($row['ISBN']) ?></code></td>
              <td><?= e($row['Publisher']) ?></td>
              <td><?= e($row['Edition']) ?></td>
              <td><?= e($row['genre']) ?></td>
              <td>$<?= e(number_format((float) $row['price'], 2)) ?></td>
              <td>
                <?php if ((int) $row['count'] > 0): ?>
                  <span class="badge badge-success"><?= e($row['count']) ?> in stock</span>
                <?php else: ?>
                  <span class="badge badge-secondary">Out of stock</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php render_footer(); ?>
