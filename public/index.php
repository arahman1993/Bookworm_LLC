<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/layout.php';

$existingUser = current_user();
if ($existingUser !== null) {
    header('Location: ' . dashboard_path_for($existingUser['role']));
    exit;
}

$error = '';
$fname = '';
$lname = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $fname = trim((string) ($_POST['fname'] ?? ''));
        $lname = trim((string) ($_POST['lname'] ?? ''));

        if ($fname === '' || $lname === '') {
            $error = 'Please enter both your first and last name.';
        } else {
            $conn = db();
            // Match exact employee record (case-sensitive binary comparison, excluding sentinel type 'N')
            $stmt = $conn->prepare(
                "SELECT EID, fname, lname, type
                 FROM Employee
                 WHERE BINARY fname = ? AND BINARY lname = ? AND type IN ('M', 'B')
                 LIMIT 1"
            );
            $stmt->bind_param('ss', $fname, $lname);
            $stmt->execute();
            $employee = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($employee !== null) {
                login_employee($employee);
                header('Location: ' . dashboard_path_for($employee['type']));
                exit;
            }

            $error = 'Invalid employee credentials. Inputs are case-sensitive.';
        }
    }
}

render_header('Employee Login');
?>
<div class="auth-card panel-card">
  <h1 class="h3 mb-1">Employee Login</h1>
  <p class="text-muted mb-4">Sign in with your BookWorm LLC employee name (case-sensitive).</p>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form action="index.php" method="post" novalidate>
    <?= csrf_field() ?>

    <div class="form-group">
      <label for="fname">First Name <span aria-hidden="true">*</span></label>
      <input
        type="text"
        id="fname"
        name="fname"
        class="form-control"
        value="<?= e($fname) ?>"
        autocomplete="given-name"
        enterkeyhint="next"
        required
      >
    </div>

    <div class="form-group">
      <label for="lname">Last Name <span aria-hidden="true">*</span></label>
      <input
        type="text"
        id="lname"
        name="lname"
        class="form-control"
        value="<?= e($lname) ?>"
        autocomplete="family-name"
        enterkeyhint="done"
        required
      >
    </div>

    <button type="submit" class="btn btn-primary btn-block">Sign In</button>
  </form>

  <hr class="my-4">
  <p class="mb-3 text-center">
    Looking for the customer portal? <a href="customerLogin.php">Customer Login</a>
  </p>

  <div class="bg-light border rounded p-3 small text-muted">
    <strong class="d-block text-dark mb-1">Demo Credentials (Seed Data)</strong>
    <div>Manager: <code>Kyle</code> / <code>Smith</code></div>
    <div>Employee: <code>Randy</code> / <code>Lee</code></div>
  </div>
</div>
<?php render_footer(); ?>
