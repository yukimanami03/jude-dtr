<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
$db = getDB();

$msg = '';
$preview = [];
$imported = 0;
$skipped = 0;
$errors = [];

// ─── Helper: given all punches for a day, pick AM-in, AM-out, PM-in, PM-out ───
function parsePunches(array $times) {
    sort($times);
    $am_arrival   = null;
    $am_departure = null;
    $pm_arrival   = null;
    $pm_departure = null;

    foreach ($times as $t) {
        $hour = (int)date('H', strtotime($t));
        if ($hour < 12) {
            if (!$am_arrival)   $am_arrival   = $t;
            else                $am_departure = $t;   // last AM punch = AM out
        } else {
            if (!$pm_arrival)   $pm_arrival   = $t;
            else                $pm_departure = $t;   // last PM punch = PM out
        }
    }
    // If only 2 punches total and both AM, treat second as departure
    // If we have am_in but no am_out, and pm punches fill in automatically above
    return [$am_arrival, $am_departure, $pm_arrival, $pm_departure];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['attlog'])) {
    $file = $_FILES['attlog'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = showAlert("File upload error. Please try again.", "danger");
    } else {
        $lines = file($file['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        // Parse all lines into: [employee_id][date] => [timestamps]
        $grouped = [];
        $unmatched_ids = [];

        foreach ($lines as $line) {
            $parts = preg_split('/\s+/', trim($line));
            if (count($parts) < 2) continue;

            $emp_id  = trim($parts[0]);
            $datetime = trim($parts[1]) . (isset($parts[2]) && strpos($parts[2], ':') !== false ? ' ' . trim($parts[2]) : '');

            // Handle "2026-04-01 06:53:36" split across parts[1] and parts[2]
            if (strlen($parts[1]) === 10 && isset($parts[2])) {
                $datetime = $parts[1] . ' ' . $parts[2];
            } else {
                $datetime = $parts[1];
            }

            if (!strtotime($datetime)) continue;

            $date = date('Y-m-d', strtotime($datetime));
            $time = date('H:i:s', strtotime($datetime));

            $grouped[$emp_id][$date][] = $time;
        }

        // Check which employee IDs exist in DB
        $action = $_POST['action'] ?? 'preview';

        foreach ($grouped as $emp_id => $dates) {
            $eid_escaped = $db->real_escape_string($emp_id);
            $emp = $db->query("SELECT * FROM employees WHERE employee_id='$eid_escaped'")->fetch_assoc();

            if (!$emp) {
                $unmatched_ids[] = $emp_id;
                continue;
            }

            foreach ($dates as $date => $times) {
                [$am_in, $am_out, $pm_in, $pm_out] = parsePunches($times);

                // Compute undertime
                $ut = calcUndertime(
                    $emp['regular_hours_start'], $emp['regular_hours_end'],
                    $am_in, $am_out, $pm_in, $pm_out
                );

                $preview[] = [
                    'employee_id' => $emp_id,
                    'full_name'   => $emp['full_name'],
                    'date'        => $date,
                    'am_in'       => $am_in,
                    'am_out'      => $am_out,
                    'pm_in'       => $pm_in,
                    'pm_out'      => $pm_out,
                    'ut_h'        => $ut[0],
                    'ut_m'        => $ut[1],
                    'raw_count'   => count($times),
                ];

                if ($action === 'import') {
                    $am_in_sql  = $am_in  ? "'$am_in'"  : 'NULL';
                    $am_out_sql = $am_out ? "'$am_out'" : 'NULL';
                    $pm_in_sql  = $pm_in  ? "'$pm_in'"  : 'NULL';
                    $pm_out_sql = $pm_out ? "'$pm_out'" : 'NULL';
                    $date_esc   = $db->real_escape_string($date);

                    $sql = "INSERT INTO time_records 
                        (employee_id, record_date, am_arrival, am_departure, pm_arrival, pm_departure, undertime_hours, undertime_minutes)
                        VALUES ('$eid_escaped','$date_esc',$am_in_sql,$am_out_sql,$pm_in_sql,$pm_out_sql,{$ut[0]},{$ut[1]})
                        ON DUPLICATE KEY UPDATE
                            am_arrival=$am_in_sql, am_departure=$am_out_sql,
                            pm_arrival=$pm_in_sql, pm_departure=$pm_out_sql,
                            undertime_hours={$ut[0]}, undertime_minutes={$ut[1]}";

                    if ($db->query($sql)) $imported++;
                    else { $errors[] = $db->error; $skipped++; }
                }
            }
        }

        if ($action === 'preview') {
            if (empty($preview) && empty($unmatched_ids)) {
                $msg = showAlert("No valid records found in the file.", "warning");
            } else {
                $msg = showAlert(count($preview) . " record(s) parsed from attlog. Review below, then click <strong>Confirm Import</strong>.");
            }
            if (!empty($unmatched_ids)) {
                $ids = implode(', ', array_unique($unmatched_ids));
                $msg .= showAlert("⚠️ These Employee IDs were NOT found in the system and will be skipped: <strong>$ids</strong><br>Please add these employees first, then re-import.", "warning");
            }
            // Store preview in session for confirm step
            session_start();
            $_SESSION['attlog_preview'] = $preview;
            $_SESSION['attlog_file']    = $lines ?? [];
        } else {
            // Import done
            $msg = showAlert("✅ Import complete! <strong>$imported</strong> record(s) saved." . ($skipped ? " <strong>$skipped</strong> skipped." : ""), $skipped ? "warning" : "success");
            if (!empty($unmatched_ids)) {
                $ids = implode(', ', array_unique($unmatched_ids));
                $msg .= showAlert("Skipped unknown Employee IDs: <strong>$ids</strong>", "warning");
            }
            $preview = []; // clear preview after import
        }
    }
}

// Load preview from session if confirming
if (isset($_POST['confirm_import'])) {
    session_start();
    $preview_data = $_SESSION['attlog_preview'] ?? [];
    // Re-run import
    foreach ($preview_data as $row) {
        $eid  = $db->real_escape_string($row['employee_id']);
        $date = $db->real_escape_string($row['date']);
        $am_in  = $row['am_in']  ? "'".$db->real_escape_string($row['am_in'])."'"  : 'NULL';
        $am_out = $row['am_out'] ? "'".$db->real_escape_string($row['am_out'])."'" : 'NULL';
        $pm_in  = $row['pm_in']  ? "'".$db->real_escape_string($row['pm_in'])."'"  : 'NULL';
        $pm_out = $row['pm_out'] ? "'".$db->real_escape_string($row['pm_out'])."'" : 'NULL';
        $uth = (int)$row['ut_h'];
        $utm = (int)$row['ut_m'];

        $sql = "INSERT INTO time_records 
            (employee_id, record_date, am_arrival, am_departure, pm_arrival, pm_departure, undertime_hours, undertime_minutes)
            VALUES ('$eid','$date',$am_in,$am_out,$pm_in,$pm_out,$uth,$utm)
            ON DUPLICATE KEY UPDATE
                am_arrival=$am_in, am_departure=$am_out,
                pm_arrival=$pm_in, pm_departure=$pm_out,
                undertime_hours=$uth, undertime_minutes=$utm";

        if ($db->query($sql)) $imported++;
        else $skipped++;
    }
    unset($_SESSION['attlog_preview']);
    $msg = showAlert("✅ Import complete! <strong>$imported</strong> record(s) saved." . ($skipped ? " <strong>$skipped</strong> skipped." : ""), $skipped ? "warning" : "success");
    $preview = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Import Attlog - DTR System</title>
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
        <li><a class="nav-link active" href="import_attlog.php"><i class="fas fa-upload"></i> Import Attlog</a></li>
        <li><a class="nav-link" href="time_in_out.php"><i class="fas fa-fingerprint"></i> Time In/Out</a></li>
        <li><a class="nav-link" href="records.php"><i class="fas fa-list-alt"></i> View Records</a></li>
        <li><a class="nav-link" href="generate_dtr.php"><i class="fas fa-file-alt"></i> Generate DTR</a></li>
    </ul>
</div>
<div class="col-md-10 main-content">
    <h4 class="fw-bold text-dark mb-1"><i class="fas fa-upload me-2 text-primary"></i>Import Biometric Attlog</h4>
    <p class="text-muted mb-4">Upload the <code>.dat</code> or <code>.txt</code> attlog file exported from your biometric device.</p>

    <?= $msg ?>

    <!-- Upload Form -->
    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-file-upload me-2"></i>Upload Attlog File</div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="preview">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Select Attlog File</label>
                        <input type="file" name="attlog" class="form-control" accept=".dat,.txt,.log,.csv" required>
                        <div class="form-text">Supported formats: <code>.dat</code>, <code>.txt</code>, <code>.log</code> — space-separated biometric export</div>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i> Preview Records
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Attlog Format Info -->
    <div class="card mb-4 border-info">
        <div class="card-body py-2">
            <h6 class="text-info mb-1"><i class="fas fa-info-circle me-1"></i>Expected File Format</h6>
            <code style="font-size:0.8rem;">
                9&nbsp;&nbsp;&nbsp;2026-04-01 06:53:36&nbsp;&nbsp;1&nbsp;&nbsp;0&nbsp;&nbsp;15&nbsp;&nbsp;0<br>
                9&nbsp;&nbsp;&nbsp;2026-04-01 12:03:51&nbsp;&nbsp;1&nbsp;&nbsp;1&nbsp;&nbsp;15&nbsp;&nbsp;0<br>
                45&nbsp;&nbsp;2026-04-01 07:06:57&nbsp;&nbsp;1&nbsp;&nbsp;0&nbsp;&nbsp;15&nbsp;&nbsp;0
            </code>
            <div class="mt-2 small text-muted">
                Columns: <strong>Employee ID</strong> | <strong>Date Time</strong> | type | punch | device | 0
                &nbsp;|&nbsp; Punches before 12:00 = AM, after 12:00 = PM. First punch = arrival, last punch = departure.
            </div>
        </div>
    </div>

    <!-- Preview Table -->
    <?php if (!empty($preview)): ?>
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-table me-2"></i>Preview — <?= count($preview) ?> Record(s) Parsed</span>
            <form method="POST">
                <input type="hidden" name="confirm_import" value="1">
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="fas fa-check-circle me-1"></i> Confirm Import (<?= count($preview) ?> records)
                </button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height:500px; overflow-y:auto;">
            <table class="table table-sm table-hover table-striped mb-0">
                <thead class="sticky-top">
                    <tr>
                        <th>Emp ID</th>
                        <th>Name</th>
                        <th>Date</th>
                        <th>Day</th>
                        <th>AM In</th>
                        <th>AM Out</th>
                        <th>PM In</th>
                        <th>PM Out</th>
                        <th>Undertime</th>
                        <th>Punches</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($preview as $r): ?>
                <tr>
                    <td><code><?= htmlspecialchars($r['employee_id']) ?></code></td>
                    <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                    <td><?= date('M d, Y', strtotime($r['date'])) ?></td>
                    <td><small><?= date('D', strtotime($r['date'])) ?></small></td>
                    <td><?= $r['am_in']  ? date('h:i A', strtotime($r['am_in']))  : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $r['am_out'] ? date('h:i A', strtotime($r['am_out'])) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $r['pm_in']  ? date('h:i A', strtotime($r['pm_in']))  : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $r['pm_out'] ? date('h:i A', strtotime($r['pm_out'])) : '<span class="text-muted">—</span>' ?></td>
                    <td>
                        <?php if ($r['ut_h'] > 0 || $r['ut_m'] > 0): ?>
                            <span class="badge bg-warning text-dark"><?= $r['ut_h'] ?>h <?= $r['ut_m'] ?>m</span>
                        <?php else: ?>
                            <span class="badge bg-success">OK</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-secondary"><?= $r['raw_count'] ?> punches</span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="card-footer text-end">
            <form method="POST">
                <input type="hidden" name="confirm_import" value="1">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check-circle me-1"></i> Confirm & Save All Records
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
