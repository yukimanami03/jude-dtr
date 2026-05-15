<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
$db = getDB();
$msg = '';

// Delete record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("DELETE FROM time_records WHERE id=$id");
    $msg = showAlert("Record deleted.", "warning");
}

$filter_emp = $db->real_escape_string($_GET['employee_id'] ?? '');
$filter_month = $db->real_escape_string($_GET['month'] ?? date('Y-m'));
$month_start = $filter_month . '-01';
$month_end = date('Y-m-t', strtotime($month_start));

$where = "tr.record_date BETWEEN '$month_start' AND '$month_end'";
if ($filter_emp) $where .= " AND tr.employee_id='$filter_emp'";

$records = $db->query("
    SELECT tr.*, e.full_name, e.position
    FROM time_records tr
    JOIN employees e ON e.employee_id = tr.employee_id
    WHERE $where
    ORDER BY tr.record_date ASC, e.full_name ASC
");

$employees = $db->query("SELECT * FROM employees WHERE is_active=1 ORDER BY full_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Records - DTR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-clock me-2"></i>DTR Management System</a>
    </div>
</nav>
<div class="container-fluid">
<div class="row">
<div class="col-md-2 sidebar">
    <ul class="nav flex-column">
        <li><a class="nav-link" href="../index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a class="nav-link" href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
        <li><a class="nav-link" href="time_in_out.php"><i class="fas fa-fingerprint"></i> Time In/Out</a></li>
        <li><a class="nav-link active" href="records.php"><i class="fas fa-list-alt"></i> View Records</a></li>
        <li><a class="nav-link" href="generate_dtr.php"><i class="fas fa-file-alt"></i> Generate DTR</a></li>
    </ul>
</div>
<div class="col-md-10 main-content">
    <h4 class="fw-bold text-dark mb-4"><i class="fas fa-list-alt me-2 text-primary"></i>Time Records</h4>

    <?= $msg ?>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Employee</label>
                    <select name="employee_id" class="form-select form-select-sm">
                        <option value="">All Employees</option>
                        <?php while($e = $employees->fetch_assoc()): ?>
                        <option value="<?= $e['employee_id'] ?>" <?= $filter_emp == $e['employee_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['full_name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Month</label>
                    <input type="month" name="month" class="form-control form-control-sm" value="<?= $filter_month ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-search me-1"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-table me-2"></i>Records for <?= date('F Y', strtotime($month_start)) ?></div>
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-hover table-striped table-sm mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Employee</th>
                        <th>AM Arrival</th>
                        <th>AM Departure</th>
                        <th>PM Arrival</th>
                        <th>PM Departure</th>
                        <th>Undertime</th>
                        <th>Remarks</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($r = $records->fetch_assoc()): ?>
                <?php $isSat = date('N', strtotime($r['record_date'])) == 6;
                      $isSun = date('N', strtotime($r['record_date'])) == 7; ?>
                <tr class="<?= $isSun ? 'table-secondary' : ($isSat ? 'table-light' : '') ?>">
                    <td><?= date('M d, Y', strtotime($r['record_date'])) ?></td>
                    <td><small><?= date('D', strtotime($r['record_date'])) ?></small></td>
                    <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                    <td><?= formatTime($r['am_arrival']) ?></td>
                    <td><?= formatTime($r['am_departure']) ?></td>
                    <td><?= formatTime($r['pm_arrival']) ?></td>
                    <td><?= formatTime($r['pm_departure']) ?></td>
                    <td>
                        <?php if($r['undertime_hours'] > 0 || $r['undertime_minutes'] > 0): ?>
                            <span class="badge bg-warning text-dark">
                                <?= $r['undertime_hours'] ?>h <?= $r['undertime_minutes'] ?>m
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><small class="text-muted"><?= htmlspecialchars($r['remarks']) ?></small></td>
                    <td>
                        <a href="?delete=<?= $r['id'] ?>&employee_id=<?= $filter_emp ?>&month=<?= $filter_month ?>"
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Delete this record?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if($records->num_rows === 0): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
