<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/layout.php';

$user = require_roles(['M']);
$conn = db();

$message = '';
$error = '';

$branches = $conn->query("SELECT BID, city, street, zip FROM Branch ORDER BY BID ASC")->fetch_all(MYSQLI_ASSOC);
$validBranchIds = array_column($branches, 'BID');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addEmployee'])) {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $eid = strtoupper(trim((string) ($_POST['EID'] ?? '')));
        $fname = trim((string) ($_POST['firstName'] ?? ''));
        $lname = trim((string) ($_POST['lastName'] ?? ''));
        $type = strtoupper(trim((string) ($_POST['type'] ?? '')));
        $salaryRaw = trim((string) ($_POST['salary'] ?? ''));
        $phone = trim((string) ($_POST['Phone'] ?? ''));
        $bid = trim((string) ($_POST['BID'] ?? ''));

        if ($eid === '' || strlen($eid) > 3 || $fname === '' || $lname === '' || $phone === '') {
            $error = 'Please complete all fields (EID must be up to 3 characters, e.g., E04).';
        } elseif (!in_array($type, ['M', 'B'], true)) {
            $error = 'Employee type must be M (Manager) or B (Employee).';
        } elseif (!is_numeric($salaryRaw) || (float) $salaryRaw < 0) {
            $error = 'Salary must be a valid non-negative amount.';
        } elseif (!in_array($bid, $validBranchIds, true)) {
            $error = 'Please select a valid branch.';
        } else {
            $salary = number_format((float) $salaryRaw, 2, '.', '');
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO Employee (EID, fname, lname, type, salary, phone, BID)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('sssssss', $eid, $fname, $lname, $type, $salary, $phone, $bid);
                $stmt->execute();
                $stmt->close();
                $message = "Added employee {$fname} {$lname} ({$eid}).";
            } catch (mysqli_sql_exception $ex) {
                $error = $ex->getCode() === 1062
                    ? "Employee ID {$eid} already exists."
                    : 'Could not add employee. Please check your inputs.';
            }
        }
    }
}

$employees = $conn->query(
    "SELECT e.EID, e.fname, e.lname, e.type, e.salary, e.phone, e.BID, b.city
     FROM Employee e
     JOIN Branch b ON e.BID = b.BID
     WHERE e.type IN ('M', 'B')
     ORDER BY e.EID ASC"
)->fetch_all(MYSQLI_ASSOC);

render_header('Employee Management', 'employees');
?>
<div class="page-header">
  <div>
    <h1 class="h3 mb-1">Employee Management</h1>
    <p class="text-muted mb-0">Manager view &middot; Staff directory and onboarding.</p>
  </div>
</div>

<?php if ($message !== ''): ?>
  <div class="alert alert-success" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<section class="panel-card" aria-labelledby="add-employee-heading">
  <h2 id="add-employee-heading" class="h5 mb-3">Add New Employee</h2>
  <form action="employees.php" method="post" aria-labelledby="add-employee-heading">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group col-md-2">
        <label for="emp-eid">EID <span aria-hidden="true">*</span></label>
        <input type="text" id="emp-eid" name="EID" class="form-control" maxlength="3" placeholder="E04" autocorrect="off" spellcheck="false" required>
      </div>
      <div class="form-group col-md-3">
        <label for="emp-fname">First Name <span aria-hidden="true">*</span></label>
        <input type="text" id="emp-fname" name="firstName" class="form-control" maxlength="15" required>
      </div>
      <div class="form-group col-md-3">
        <label for="emp-lname">Last Name <span aria-hidden="true">*</span></label>
        <input type="text" id="emp-lname" name="lastName" class="form-control" maxlength="15" required>
      </div>
      <div class="form-group col-md-2">
        <label for="emp-type">Role <span aria-hidden="true">*</span></label>
        <select id="emp-type" name="type" class="form-control" required>
          <option value="B">Employee (B)</option>
          <option value="M">Manager (M)</option>
        </select>
      </div>
      <div class="form-group col-md-2">
        <label for="emp-salary">Salary ($) <span aria-hidden="true">*</span></label>
        <input type="number" id="emp-salary" name="salary" class="form-control" step="0.01" min="0" required>
      </div>
      <div class="form-group col-md-4">
        <label for="emp-phone">Phone <span aria-hidden="true">*</span></label>
        <input type="tel" id="emp-phone" name="Phone" class="form-control" maxlength="20" autocomplete="tel" required>
      </div>
      <div class="form-group col-md-4">
        <label for="emp-bid">Branch <span aria-hidden="true">*</span></label>
        <select id="emp-bid" name="BID" class="form-control" required>
          <?php foreach ($branches as $branch): ?>
            <option value="<?= e($branch['BID']) ?>">
              <?= e($branch['BID'] . ' — ' . $branch['street'] . ', ' . $branch['city']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" name="addEmployee" value="1" class="btn btn-primary">Add Employee</button>
  </form>
</section>

<div class="table-wrapper" tabindex="0" role="region" aria-labelledby="employee-table-caption">
  <table class="table table-striped">
    <caption id="employee-table-caption">Active Staff Directory (<?= e(count($employees)) ?> employees)</caption>
    <thead>
      <tr>
        <th scope="col">EID</th>
        <th scope="col">First Name</th>
        <th scope="col">Last Name</th>
        <th scope="col">Role</th>
        <th scope="col">Salary</th>
        <th scope="col">Phone</th>
        <th scope="col">Branch</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($employees as $employee): ?>
        <tr>
          <td><code><?= e($employee['EID']) ?></code></td>
          <td><?= e($employee['fname']) ?></td>
          <td><?= e($employee['lname']) ?></td>
          <td>
            <span class="role-badge role-<?= e(strtolower($employee['type'])) ?>">
              <?= e(role_label($employee['type'])) ?>
            </span>
          </td>
          <td>$<?= e(number_format((float) $employee['salary'], 2)) ?></td>
          <td><?= e($employee['phone']) ?></td>
          <td><code><?= e($employee['BID']) ?></code> (<?= e($employee['city']) ?>)</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_footer(); ?>
