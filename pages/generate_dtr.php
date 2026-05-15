<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
$db = getDB();

$filter_emp   = $db->real_escape_string($_GET['employee_id'] ?? '');
$filter_month = $db->real_escape_string($_GET['month'] ?? date('Y-m'));
$month_start  = $filter_month . '-01';
$month_end    = date('Y-m-t', strtotime($month_start));
$days_in_month = (int)date('t', strtotime($month_start));

// ── Editable agency/supervisor info ───────────────────
$agency_name      = "PHILIPPINE FIBER INDUSTRY DEVELOPMENT AUTHORITY, REGIONAL OFFICE IX";
$supervisor_name  = "FELIX A. NEPOMUCENO";
$supervisor_title = "Sr. SRS/OIC, TAU HEAD";
// ──────────────────────────────────────────────────────

$employee       = null;
$records_by_day = [];
$total_ut_h     = 0;
$total_ut_m     = 0;

if ($filter_emp) {
    $employee = $db->query("SELECT * FROM employees WHERE employee_id='$filter_emp'")->fetch_assoc();
    $res = $db->query("SELECT * FROM time_records
        WHERE employee_id='$filter_emp'
        AND record_date BETWEEN '$month_start' AND '$month_end'");
    while ($r = $res->fetch_assoc()) {
        $day = (int)date('j', strtotime($r['record_date']));
        $records_by_day[$day] = $r;
        $total_ut_h += $r['undertime_hours'];
        $total_ut_m += $r['undertime_minutes'];
    }
    $total_ut_h += floor($total_ut_m / 60);
    $total_ut_m  = $total_ut_m % 60;
}

// Month label
$first_rec   = !empty($records_by_day) ? min(array_keys($records_by_day)) : 1;
$last_rec    = !empty($records_by_day) ? max(array_keys($records_by_day)) : $days_in_month;
$month_label = date('F', strtotime($month_start)).' '.$first_rec.'-'.$last_rec.', '.date('Y', strtotime($month_start));

$employees_list = $db->query("SELECT * FROM employees WHERE is_active=1 ORDER BY full_name");

// ── Render one DTR copy ────────────────────────────────
function renderDTR($emp, $days_in_month, $filter_month, $recs,
                   $ut_h, $ut_m, $agency, $month_label, $sup_name, $sup_title) {
    $dow_names = ['1'=>'Monday','2'=>'Tuesday','3'=>'Wednesday','4'=>'Thursday',
                  '5'=>'Friday','6'=>'Saturday','7'=>'Sunday'];
    ob_start(); ?>
<div class="dtr-copy">
    <div class="dtr-form-no">CIVIL SERVICE FORM NO. 48</div>
    <div class="dtr-title">DAILY TIME RECORD</div>
    <div class="dtr-agency">Agency: <strong><?= htmlspecialchars($agency) ?></strong></div>

    <div class="name-block">
        <div class="name-val"><?= strtoupper(htmlspecialchars($emp['full_name'])) ?></div>
        <div class="name-sub">(Name)</div>
    </div>

    <table class="meta-tbl">
        <tr>
            <td class="ml">For the month of</td>
            <td class="mv" colspan="2"><strong><?= $month_label ?></strong></td>
        </tr>
        <tr>
            <td class="ml" style="font-style:italic;">Official hours of arrival<br>and departure</td>
            <td class="mv">Regular Days &nbsp;<strong>MONDAY - FRIDAY</strong></td>
        </tr>
        <tr>
            <td></td>
            <td class="mv">Saturdays _________________</td>
        </tr>
    </table>

    <table class="dtr-tbl">
        <thead>
            <tr>
                <th rowspan="2" class="c-day">Day</th>
                <th colspan="2" class="c-grp">A M</th>
                <th colspan="2" class="c-grp">P M</th>
                <th colspan="2" class="c-grp">Undertime</th>
            </tr>
            <tr>
                <th class="c-t">Arrival</th>
                <th class="c-t">Departure</th>
                <th class="c-t">Arrival</th>
                <th class="c-t">Departure</th>
                <th class="c-u">Hours</th>
                <th class="c-u">Minutes</th>
            </tr>
        </thead>
        <tbody>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
            $ds  = $filter_month.'-'.str_pad($d,2,'0',STR_PAD_LEFT);
            $dow = (int)date('N', strtotime($ds));
            $dn  = $dow_names[(string)$dow];
            $isSun = $dow === 7;
            $isSat = $dow === 6;
            $r   = $recs[$d] ?? null;
            $rc  = $isSun ? 'r-sun' : ($isSat ? 'r-sat' : '');
        ?>
        <tr class="<?= $rc ?>">
            <td class="c-day"><?= $d ?></td>
            <?php if ($isSun || $isSat): ?>
                <td colspan="6" class="c-dn"><?= $dn ?></td>
            <?php elseif ($r): ?>
                <td class="c-t"><?= $r['am_arrival']  ? date('g:i', strtotime($r['am_arrival']))  : '' ?></td>
                <td class="c-t"><?= $r['am_departure'] ? date('g:i', strtotime($r['am_departure'])) : '' ?></td>
                <td class="c-t"><?= $r['pm_arrival']  ? date('g:i', strtotime($r['pm_arrival']))  : '' ?></td>
                <td class="c-t"><?= $r['pm_departure'] ? date('g:i', strtotime($r['pm_departure'])) : '' ?></td>
                <td class="c-u"><?= $r['undertime_hours']   > 0 ? $r['undertime_hours']   : '' ?></td>
                <td class="c-u"><?= $r['undertime_minutes'] > 0 ? $r['undertime_minutes'] : '' ?></td>
            <?php else: ?>
                <td class="c-t"></td><td class="c-t"></td>
                <td class="c-t"></td><td class="c-t"></td>
                <td class="c-u"></td><td class="c-u"></td>
            <?php endif; ?>
        </tr>
        <?php endfor; ?>
        <?php for ($x = $days_in_month + 1; $x <= 31; $x++): ?>
        <tr><td class="c-day"></td><td class="c-t"></td><td class="c-t"></td><td class="c-t"></td><td class="c-t"></td><td class="c-u"></td><td class="c-u"></td></tr>
        <?php endfor; ?>
        <tr class="r-total">
            <td colspan="5" class="total-lbl">TOTAL</td>
            <td class="c-u"><?= $ut_h > 0 ? $ut_h : '' ?></td>
            <td class="c-u"><?= $ut_m > 0 ? $ut_m : '' ?></td>
        </tr>
        </tbody>
    </table>

    <div class="certify">
        I CERTIFY on my honor that the above is a true and correct report of the hours of work performed,
        record of which was made daily at the time of arrival and at the departure from the office.
    </div>

    <div class="sig-row">
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-sub">Verified as to the prescribed office hours.</div>
        </div>
    </div>

    <div class="sup-block">
        <div class="sup-name"><?= strtoupper(htmlspecialchars($sup_name)) ?></div>
        <div class="sup-title"><?= htmlspecialchars($sup_title) ?></div>
    </div>
</div>
<?php return ob_get_clean(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate DTR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
    /* ── Shared DTR styles ── */
    .dtr-copy {
        background: #fff;
        font-family: Arial, sans-serif;
        font-size: 0.78rem;
        width: 460px;
        padding: 14px 14px 12px;
        box-sizing: border-box;
    }
    .dtr-form-no  { font-size: 0.64rem; }
    .dtr-title    { font-size: 1.1rem; font-weight: 700; text-align: center; margin: 1px 0 2px; }
    .dtr-agency   { font-size: 0.66rem; margin-bottom: 4px; }
    .name-block   { text-align: center; margin: 6px 0 2px; }
    .name-val     { font-size: 0.95rem; font-weight: 700; border-bottom: 1.5px solid #000; display: inline-block; min-width: 280px; padding-bottom: 1px; }
    .name-sub     { font-size: 0.58rem; }
    .meta-tbl     { width: 100%; font-size: 0.64rem; border-collapse: collapse; margin: 3px 0 4px; table-layout: fixed; }
    .meta-tbl td  { padding: 0 2px; vertical-align: top; line-height: 1.5; }
    .ml           { width: 36%; font-style: italic; }
    .mv           { }
    .dtr-tbl      { width: 100%; border-collapse: collapse; font-size: 0.66rem; table-layout: fixed; }
    .dtr-tbl th, .dtr-tbl td { border: 1px solid #000; text-align: center; padding: 1px 1px; line-height: 1.28; }
    .dtr-tbl thead th         { font-weight: 700; font-size: 0.62rem; }
    .c-day  { width: 28px; font-weight: 700; }
    .c-grp  { }
    .c-t    { width: 58px; }
    .c-u    { width: 40px; }
    .c-dn   { text-align: left; padding-left: 4px; font-size: 0.6rem; color: #333; }
    .r-sun td, .r-sat td { background: #ebebeb; }
    .r-total td  { font-weight: 700; background: #f0f0f0; }
    .total-lbl   { text-align: right; padding-right: 5px; }
    .certify     { font-size: 0.58rem; font-style: italic; margin-top: 6px; text-align: justify; line-height: 1.45; }
    .sig-row     { margin-top: 6px; display: flex; justify-content: center; }
    .sig-box     { width: 240px; max-width: 100%; }
    .sig-line    { border-top: 1px solid #000; margin-top: 16px; }
    .sig-sub     { font-size: 0.58rem; font-style: italic; margin-top: 1px; }
    .sup-block   { text-align: center; margin-top: 7px; }
    .sup-name    { font-weight: 700; font-size: 0.68rem; border-top: 1px solid #000; display: inline-block; padding-top: 2px; min-width: 240px; }
    .sup-title   { font-size: 0.6rem; }

    /* ── Screen wrapper ── */
    .dtr-wrapper {
        display: flex;
        gap: 14px;
        justify-content: center;
        padding: 20px;
        background: #ccc;
    }
    .dtr-copy { box-shadow: 0 2px 10px rgba(0,0,0,0.2); }

    /* ── PRINT ── */
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .no-print { display: none !important; }
        html, body { margin: 0 !important; padding: 0 !important; background: white !important; }
        @page { size: A4 portrait; margin: 3mm 3mm 3mm 3mm; }

        .dtr-wrapper {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
            gap: 3mm !important;
            padding: 0 !important;
            background: white !important;
            justify-content: center !important;
            align-items: flex-start !important;
            width: 100% !important;
            min-width: 0 !important;
        }
        .dtr-copy {
            flex: 1 1 380px !important;
            width: auto !important;
            max-width: calc(50% - 1.5mm) !important;
            min-width: 380px !important;
            padding: 3mm 4mm !important;
            box-shadow: none !important;
            font-size: 0.62rem !important;
            page-break-inside: avoid !important;
            box-sizing: border-box !important;
        }
        .dtr-copy:nth-child(odd) {
            page-break-after: auto !important;
        }
        .dtr-title    { font-size: 0.82rem !important; }
        .name-val     { font-size: 0.75rem !important; min-width: 160px !important; }
        .dtr-tbl      { font-size: 0.52rem !important; }
        .dtr-tbl th, .dtr-tbl td { padding: 0.35mm 0.5mm !important; line-height: 1.15 !important; }
        .c-t          { width: 42px !important; }
        .c-u          { width: 26px !important; }
        .c-day        { width: 18px !important; }
        .certify      { font-size: 0.5rem !important; margin-top: 3px !important; }
        .sig-row      { justify-content: center !important; }
        .sig-box      { width: 240px !important; max-width: 100% !important; }
        .sig-line     { margin-top: 12px !important; }
        .sup-block    { margin-top: 4px !important; }
        .sup-name     { font-size: 0.56rem !important; min-width: 240px !important; }
        .sup-title    { font-size: 0.5rem !important; }
        .meta-tbl     { font-size: 0.52rem !important; margin: 2px 0 3px !important; }
    }
    </style>
</head>
<body>

<!-- Navbar + sidebar (screen only) -->
<nav class="navbar navbar-dark no-print">
    <div class="container-fluid">
        <a class="navbar-brand" href="../index.php"><i class="fas fa-clock me-2"></i>DTR Management System</a>
    </div>
</nav>
<div class="container-fluid no-print">
<div class="row">
<div class="col-md-2 sidebar">
    <ul class="nav flex-column">
        <li><a class="nav-link" href="../index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a class="nav-link" href="employees.php"><i class="fas fa-users"></i> Employees</a></li>
        <li><a class="nav-link" href="import_attlog.php"><i class="fas fa-upload"></i> Import Attlog</a></li>
        <li><a class="nav-link" href="time_in_out.php"><i class="fas fa-fingerprint"></i> Time In/Out</a></li>
        <li><a class="nav-link" href="records.php"><i class="fas fa-list-alt"></i> View Records</a></li>
        <li><a class="nav-link active" href="generate_dtr.php"><i class="fas fa-file-alt"></i> Generate DTR</a></li>
    </ul>
</div>
<div class="col-md-10 main-content">
    <h4 class="fw-bold text-dark mb-3"><i class="fas fa-file-alt me-2 text-primary"></i>Generate DTR (Civil Service Form No. 48)</h4>
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Employee *</label>
                    <select name="employee_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Employee --</option>
                        <?php while($e = $employees_list->fetch_assoc()): ?>
                        <option value="<?= $e['employee_id'] ?>" <?= $filter_emp == $e['employee_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['full_name']) ?> (<?= $e['employee_id'] ?>)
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
                        <i class="fas fa-eye me-1"></i> Generate
                    </button>
                </div>
                <?php if ($employee): ?>
                <div class="col-md-2">
                    <button type="button" onclick="window.print()" class="btn btn-success btn-sm w-100">
                        <i class="fas fa-print me-1"></i> Print DTR
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <?php if ($employee): ?>
    <div class="alert alert-info py-2 small">
        <i class="fas fa-info-circle me-1"></i>
        <strong>Print tip:</strong> Paper = <strong>A4/Bondpaper Portrait</strong> &nbsp;|&nbsp; Margins = <strong>Minimum</strong> &nbsp;|&nbsp; choose <strong>Fit to page</strong> if needed
    </div>
    <?php endif; ?>
</div>
</div>
</div>

<?php if ($employee): ?>
<!-- 2 DTR copies side by side -->
<div class="dtr-wrapper">
    <?= renderDTR($employee, $days_in_month, $filter_month, $records_by_day,
                  $total_ut_h, $total_ut_m, $agency_name, $month_label,
                  $supervisor_name, $supervisor_title) ?>
    <?= renderDTR($employee, $days_in_month, $filter_month, $records_by_day,
                  $total_ut_h, $total_ut_m, $agency_name, $month_label,
                  $supervisor_name, $supervisor_title) ?>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>