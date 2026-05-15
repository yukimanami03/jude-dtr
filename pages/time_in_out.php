<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eid = $db->real_escape_string($_POST['employee_id']);
    $date = $db->real_escape_string($_POST['record_date']);
    $am_arr = !empty($_POST['am_arrival']) ? "'".$db->real_escape_string($_POST['am_arrival'])."'" : 'NULL';
    $am_dep = !empty($_POST['am_departure']) ? "'".$db->real_escape_string($_POST['am_departure'])."'" : 'NULL';
    $pm_arr = !empty($_POST['pm_arrival']) ? "'".$db->real_escape_string($_POST['pm_arrival'])."'" : 'NULL';
    $pm_dep = !empty($_POST['pm_departure']) ? "'".$db->real_escape_string($_POST['pm_departure'])."'" : 'NULL';
    $remarks = $db->real_escape_string($_POST['remarks'] ?? '');

    // Get employee schedule to compute undertime
    $emp = $db->query("SELECT * FROM employees WHERE employee_id='$eid'")->fetch_assoc();
    $ut = [0, 0];
    if ($emp) {
        $ut = calcUndertime(
            $emp['regular_hours_start'], $emp['regular_hours_end'],
            $_POST['am_arrival'], $_POST['am_departure'],
            $_POST['pm_arrival'], $_POST['pm_departure']
        );
    }

    $sql = "INSERT INTO time_records (employee_id, record_date, am_arrival, am_departure, pm_arrival, pm_departure, undertime_hours, undertime_minutes, remarks)
            VALUES ('$eid','$date',$am_arr,$am_dep,$pm_arr,$pm_dep,{$ut[0]},{$ut[1]},'$remarks')
            ON DUPLICATE KEY UPDATE
                am_arrival=$am_arr, am_departure=$am_dep,
                pm_arrival=$pm_arr, pm_departure=$pm_dep,
                undertime_hours={$ut[0]}, undertime_minutes={$ut[1]},
                remarks='$remarks'";

    if ($db->query($sql)) {
        $msg = showAlert("Time record saved successfully!");
    } else {
        $msg = showAlert("Error saving record: " . $db->error, "danger");
    }
}

$employees = $db->query("SELECT * FROM employees WHERE is_active=1 ORDER BY full_name ASC");

// Fetch today's records for display
$today = date('Y-m-d');
$today_records = $db->query("
    SELECT tr.*, e.full_name 
    FROM time_records tr
    JOIN employees e ON e.employee_id = tr.employee_id
    WHERE tr.record_date = '$today'
    ORDER BY e.full_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Time In/Out - DTR System</title>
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
        <li><a class="nav-link active" href="time_in_out.php"><i class="fas fa-fingerprint"></i> Time In/Out</a></li>
        <li><a class="nav-link" href="records.php"><i class="fas fa-list-alt"></i> View Records</a></li>
        <li><a class="nav-link" href="generate_dtr.php"><i class="fas fa-file-alt"></i> Generate DTR</a></li>
    </ul>
</div>
<div class="col-md-10 main-content">
    <h4 class="fw-bold text-dark mb-4"><i class="fas fa-fingerprint me-2 text-primary"></i>Record Time In / Time Out</h4>

    <?= $msg ?>

    <div class="row">
        <div class="col-md-5">
            <div class="card mb-4">
                <div class="card-header"><i class="fas fa-plus-circle me-2"></i>Enter Time Record</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Employee *</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">-- Select Employee --</option>
                                <?php while($e = $employees->fetch_assoc()): ?>
                                <option value="<?= $e['employee_id'] ?>">
                                    <?= htmlspecialchars($e['full_name']) ?> (<?= $e['employee_id'] ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Date *</label>
                            <input type="date" name="record_date" class="form-control" value="<?= $today ?>" required>
                        </div>
                        <hr>
                        <h6 class="text-primary mb-3">A.M.</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Arrival</label>
                                <input type="time" name="am_arrival" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Departure</label>
                                <input type="time" name="am_departure" class="form-control">
                            </div>
                        </div>
                        <h6 class="text-primary mb-3">P.M.</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small">Arrival</label>
                                <input type="time" name="pm_arrival" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Departure</label>
                                <input type="time" name="pm_departure" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Remarks (optional)</label>
                            <input type="text" name="remarks" class="form-control" placeholder="e.g. Sick Leave, Holiday...">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save me-1"></i> Save Record
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-calendar-day me-2"></i>Today's Records — <?= date('F d, Y') ?>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>AM In</th>
                                <th>AM Out</th>
                                <th>PM In</th>
                                <th>PM Out</th>
                                <th>Undertime</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($r = $today_records->fetch_assoc()): ?>
                        <tr>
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
                                <?php else: ?>
                                    <span class="badge bg-success">OK</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if($today_records->num_rows === 0): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No records for today yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
