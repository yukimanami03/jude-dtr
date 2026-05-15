<?php
session_start();

function showAlert($msg, $type = 'success') {
    return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
        {$msg}
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>";
}

function formatTime($time) {
    if (!$time || $time == '00:00:00') return '';
    return date('h:i A', strtotime($time));
}

function calcUndertime($scheduled_start, $scheduled_end, $am_arr, $am_dep, $pm_arr, $pm_dep) {
    // Returns [hours, minutes]
    $total_scheduled = (strtotime($scheduled_end) - strtotime($scheduled_start)) / 60;
    $actual = 0;
    if ($am_arr && $am_dep) {
        $actual += (strtotime($am_dep) - strtotime($am_arr)) / 60;
    }
    if ($pm_arr && $pm_dep) {
        $actual += (strtotime($pm_dep) - strtotime($pm_arr)) / 60;
    }
    $diff = max(0, $total_scheduled - $actual);
    return [floor($diff / 60), $diff % 60];
}
?>
