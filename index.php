<?php
require_once 'includes/functions.php';
require_once 'config/database.php';
$db = getDB();

// Stats
$emp_count = $db->query("SELECT COUNT(*) as c FROM employees WHERE is_active=1")->fetch_assoc()['c'];
$today = date('Y-m-d');
$today_records = $db->query("SELECT COUNT(*) as c FROM time_records WHERE record_date='$today'")->fetch_assoc()['c'];
$month_start = date('Y-m-01');
$month_records = $db->query("SELECT COUNT(*) as c FROM time_records WHERE record_date BETWEEN '$month_start' AND '$today'")->fetch_assoc()['c'];

// Recent records
$recent = $db->query("
    SELECT tr.*, e.full_name, e.position 
    FROM time_records tr
    JOIN employees e ON e.employee_id = tr.employee_id
    ORDER BY tr.record_date DESC, tr.created_at DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTR System - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-dark navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-clock me-2"></i>DTR Management System
        </a>
        <span class="navbar-text text-white-50 small">
            <i class="fas fa-calendar me-1"></i><?= date('F d, Y') ?>
        </span>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-2 sidebar no-print">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pages/employees.php">
                        <i class="fas fa-users"></i> Employees
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pages/import_attlog.php">
                        <i class="fas fa-upload"></i> Import Attlog
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pages/time_in_out.php">
                        <i class="fas fa-fingerprint"></i> Time In/Out
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pages/records.php">
                        <i class="fas fa-list-alt"></i> View Records
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pages/generate_dtr.php">
                        <i class="fas fa-file-alt"></i> Generate DTR
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="col-md-10 main-content">
            <h4 class="mb-4 fw-bold text-dark">
                <i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard
            </h4>

            <!-- Stats -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg,#1a3c6e,#2563ab)">
                        <div class="stat-number"><?= $emp_count ?></div>
                        <div class="stat-label"><i class="fas fa-users me-1"></i>Active Employees</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg,#198754,#20c997)">
                        <div class="stat-number"><?= $today_records ?></div>
                        <div class="stat-label"><i class="fas fa-clock me-1"></i>Records Today</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card" style="background: linear-gradient(135deg,#fd7e14,#ffc107)">
                        <div class="stat-number"><?= $month_records ?></div>
                        <div class="stat-label"><i class="fas fa-calendar me-1"></i>Records This Month</div>
                    </div>
                </div>
            </div>

            <!-- Recent Records -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-2"></i>Recent Time Records
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Employee</th>
                                    <th>Position</th>
                                    <th>AM Arrival</th>
                                    <th>AM Departure</th>
                                    <th>PM Arrival</th>
                                    <th>PM Departure</th>
                                    <th>Undertime</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($r = $recent->fetch_assoc()): ?>
                                <tr>
                                    <td><?= date('M d, Y', strtotime($r['record_date'])) ?></td>
                                    <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                                    <td><small class="text-muted"><?= htmlspecialchars($r['position']) ?></small></td>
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
                                </tr>
                                <?php endwhile; ?>
                                <?php if($recent->num_rows === 0): ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">No records yet.</td></tr>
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
