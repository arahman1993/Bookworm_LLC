<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

function nav_items_for_role(string $role): array
{
    return match ($role) {
        'M' => [
            ['href' => 'dashboardM.php', 'label' => 'Dashboard', 'key' => 'dashboard'],
            ['href' => 'bookpurchase.php', 'label' => 'Sales', 'key' => 'sales'],
            ['href' => 'search.php', 'label' => 'Search', 'key' => 'search'],
            ['href' => 'inventory.php', 'label' => 'Inventory', 'key' => 'inventory'],
            ['href' => 'audit.php', 'label' => 'Audit Reports', 'key' => 'audit'],
            ['href' => 'employees.php', 'label' => 'Employees', 'key' => 'employees'],
        ],
        'B' => [
            ['href' => 'dashboardB.php', 'label' => 'Dashboard', 'key' => 'dashboard'],
            ['href' => 'bookpurchase.php', 'label' => 'Sales', 'key' => 'sales'],
            ['href' => 'search.php', 'label' => 'Search', 'key' => 'search'],
            ['href' => 'inventory.php', 'label' => 'Inventory', 'key' => 'inventory'],
        ],
        'C' => [
            ['href' => 'dashboardC.php', 'label' => 'Dashboard', 'key' => 'dashboard'],
            ['href' => 'purchasebookcustomer.php', 'label' => 'Purchase Books', 'key' => 'purchase'],
            ['href' => 'search.php', 'label' => 'Search Catalog', 'key' => 'search'],
        ],
        default => [],
    };
}

function render_header(string $title, string $activePage = ''): void
{
    $user = current_user();
    $navItems = $user ? nav_items_for_role($user['role']) : [];
    $brandHref = $user ? dashboard_path_for($user['role']) : 'index.php';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · BookWorm LLC</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="site-brand" href="<?= e($brandHref) ?>">
        <span class="brand-mark" aria-hidden="true">BW</span>
        <span>BookWorm LLC</span>
      </a>

      <?php if ($user !== null): ?>
        <nav class="site-nav" aria-label="Primary">
          <ul class="nav-links">
            <?php foreach ($navItems as $item): ?>
              <li>
                <a
                  href="<?= e($item['href']) ?>"
                  <?= $activePage === $item['key'] ? 'aria-current="page"' : '' ?>
                ><?= e($item['label']) ?></a>
              </li>
            <?php endforeach; ?>
          </ul>
        </nav>

        <div class="user-controls">
          <span class="user-pill">
            <?= e($user['fname'] . ' ' . $user['lname']) ?>
            <span class="role-badge role-<?= e(strtolower($user['role'])) ?>"><?= e(role_label($user['role'])) ?></span>
          </span>
          <form action="logout.php" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-light">Log out</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </header>
  <main class="container py-4">
<?php
}

function render_footer(): void
{
    ?>
  </main>
  <footer class="site-footer">
    <div class="container d-flex flex-wrap justify-content-between align-items-center small text-muted">
      <span>BookWorm LLC Bookstore DBMS</span>
      <span>PHP &middot; MariaDB / MySQL &middot; Bootstrap</span>
    </div>
  </footer>
  <script src="assets/app.js" defer></script>
</body>
</html>
<?php
}
