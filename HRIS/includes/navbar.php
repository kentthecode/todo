<?php

if (!isset($_SESSION)) {
    session_start();
}
$role = $_SESSION['role'] ?? '';
$username = $_SESSION['username'] ?? '';

$script_path = $_SERVER['SCRIPT_NAME'];
$base_path = '';
if (strpos($script_path, '/admin/') !== false || strpos($script_path, '\\admin\\') !== false) {
    $base_path = '../';
} elseif (strpos($script_path, '/employee/') !== false || strpos($script_path, '\\employee\\') !== false) {
    $base_path = '../';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo $base_path; ?>dashboard.php">
            <i class="bi bi-building me-2"></i>HRIS PMFTCI
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base_path; ?>dashboard.php">
                        <i class="bi bi-house-door me-1"></i>Dashboard
                    </a>
                </li>
                <?php if ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_path; ?>admin/employees.php">
                            <i class="bi bi-people me-1"></i>Employees
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_path; ?>admin/attendance.php">
                            <i class="bi bi-clock-history me-1"></i>Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_path; ?>admin/leave.php">
                            <i class="bi bi-calendar-check me-1"></i>Leave Requests
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_path; ?>employee/attendance.php">
                            <i class="bi bi-clock-history me-1"></i>My Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $base_path; ?>employee/leave_request.php">
                            <i class="bi bi-calendar-plus me-1"></i>Leave Request
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <span class="nav-link">
                        <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($username); ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base_path; ?>logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
