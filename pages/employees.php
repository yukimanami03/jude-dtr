<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
$db = getDB();
$msg = '';

// Add Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $eid = $db->real_escape_string(trim($_POST['employee_id']));
        $name = $db->real_escape_string(trim($_POST['full_name']));
        $pos = $db->real_escape_string(trim($_POST['position']));
        $dept = $db->real_escape_string(trim($_POST['department']));
        $rhs = $db->real_escape_string($_POST['regular_hours_start']);
        $rhe = $db->real_escape_string($_POST['regular_hours_end']);
        $shs = $db->real_escape_string($_POST['saturday_hours_start']);
        $she = $db->real_escape_string($_POST['saturday_hours_end']);

        $sql = "INSERT INTO employees (employee_id, full_name, position, department, regular_hours_start, regular_hours_end, saturday_hours_start, saturday_hours_end)
                VALUES ('$eid','$name','$pos','$dept','$rhs','$rhe','$shs','$she')";
        if ($db->query($sql)) {
            $msg = showAlert("Employee <strong>$name</strong> added successfully!");
        } else {
            $msg = showAlert("Error: Employee ID already exists or invalid input.", "danger");
        }
    } elseif ($_POST['action'] === 'toggle') {
        $eid = $db->real_escape_string($_POST['employee_id']);
        $db->query("UPDATE employees SET is_active = NOT is_active WHERE employee_id='$eid'");
        $msg = showAlert("Employee status updated.");
    } elseif ($_POST['action'] === 'delete') {
        $eid = $db->real_escape_string($_POST['employee_id']);
        $db->query("DELETE FROM time_records WHERE employee_id='$eid'");
        $db->query("DELETE FROM employees WHERE employee_id='$eid'");
        $msg = showAlert("Employee and all related records deleted.", "warning");
    }
}

$employees = $db->query("SELECT * FROM employees ORDER BY full_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employees - DTR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-clock me-2"></i>DTR Management System</a>
    </div>
</nav>
<div class="container-fluid">
<div class="row">
<div class="col-md-2 sidebar">
    <ul class="nav flex-column">
        <li><a class="nav-link" href="../index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a class="nav-link active" href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
        <li><a class="nav-link" href="time_in_out.php"><i class="fas fa-fingerprint"></i> Time In/Out</a></li>
        <li><a class="nav-link" href="records.php"><i class="fas fa-list-alt"></i> View Records</a></li>
        <li><a class="nav-link" href="generate_dtr.php"><i class="fas fa-file-alt"></i> Generate DTR</a></li>
    </ul>
</div>
<div class="col-md-10 main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0"><i class="fas fa-users me-2 text-primary"></i>Employee Management</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus me-1"></i> Add Employee
        </button>
    </div>

    <?= $msg ?>

    <div class="card">
        <div class="card-header"><i class="fas fa-list me-2"></i>Employee List</div>
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Full Name</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Regular Hours</th>
                        <th>Saturday Hours</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($e = $employees->fetch_assoc()): ?>
                <tr>
                    <td><code><?= htmlspecialchars($e['employee_id']) ?></code></td>
                    <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
                    <td><?= htmlspecialchars($e['position']) ?></td>
                    <td><?= htmlspecialchars($e['department']) ?></td>
                    <td><?= date('h:i A', strtotime($e['regular_hours_start'])) ?> - <?= date('h:i A', strtotime($e['regular_hours_end'])) ?></td>
                    <td><?= date('h:i A', strtotime($e['saturday_hours_start'])) ?> - <?= date('h:i A', strtotime($e['saturday_hours_end'])) ?></td>
                    <td>
                        <span class="badge <?= $e['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $e['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="employee_id" value="<?= $e['employee_id'] ?>">
                            <button class="btn btn-sm btn-outline-warning" title="Toggle Status">
                                <i class="fas fa-toggle-on"></i>
                            </button>
                        </form>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this employee and ALL their records?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="employee_id" value="<?= $e['employee_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1a3c6e,#2563ab);color:white;">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Employee</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Employee ID *</label>
                            <input type="text" name="employee_id" class="form-control" placeholder="e.g. EMP-001" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Last Name, First Name MI." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Position</label>
                            <input type="text" name="position" class="form-control" placeholder="e.g. Programmer">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Department</label>
                            <input type="text" name="department" class="form-control" placeholder="e.g. IT Department">
                        </div>
                        <div class="col-12"><hr><h6 class="text-primary">Official Hours</h6></div>
                        <div class="col-md-3">
                            <label class="form-label">Regular Start</label>
                            <input type="time" name="regular_hours_start" class="form-control" value="08:00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Regular End</label>
                            <input type="time" name="regular_hours_end" class="form-control" value="17:00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Saturday Start</label>
                            <input type="time" name="saturday_hours_start" class="form-control" value="08:00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Saturday End</label>
                            <input type="time" name="saturday_hours_end" class="form-control" value="12:00">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
