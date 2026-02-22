<?php
require_once 'includes/session.php';
require_once 'db.php';

requireLogin();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$username = $_SESSION['username'];


$employee = null;
$employee_id = null;

if ($role === 'employee') {
    $stmt = $conn->prepare("SELECT e.* FROM employees e WHERE e.user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee = $result->fetch_assoc();
    $employee_id = $employee['id'] ?? null;
    $stmt->close();
}

if ($role === 'admin') {
  
    $total_employees = $conn->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'")->fetch_assoc()['count'];
    $total_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE date = CURDATE()")->fetch_assoc()['count'];
    $pending_leaves = $conn->query("SELECT COUNT(*) as count FROM leave_requests WHERE status = 'pending'")->fetch_assoc()['count'];
    $total_leaves = $conn->query("SELECT COUNT(*) as count FROM leave_requests")->fetch_assoc()['count'];
} else {
    if ($employee_id) {
        $total_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE employee_id = $employee_id")->fetch_assoc()['count'];
        $this_month_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE employee_id = $employee_id AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())")->fetch_assoc()['count'];
        $pending_leaves = $conn->query("SELECT COUNT(*) as count FROM leave_requests WHERE employee_id = $employee_id AND status = 'pending'")->fetch_assoc()['count'];
        $approved_leaves = $conn->query("SELECT COUNT(*) as count FROM leave_requests WHERE employee_id = $employee_id AND status = 'approved'")->fetch_assoc()['count'];
    } else {
        $total_attendance = 0;
        $this_month_attendance = 0;
        $pending_leaves = 0;
        $approved_leaves = 0;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HRIS</title>
   
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style/style/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-building me-2"></i>HRIS PMFTCI
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="bi bi-house-door me-1"></i>Dashboard
                        </a>
                    </li>
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/employees.php">
                                <i class="bi bi-people me-1"></i>Employees
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/attendance.php">
                                <i class="bi bi-clock-history me-1"></i>Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/leave.php">
                                <i class="bi bi-calendar-check me-1"></i>Leave Requests
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="employee/attendance.php">
                                <i class="bi bi-clock-history me-1"></i>My Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="employee/leave_request.php">
                                <i class="bi bi-calendar-plus me-1"></i>Leave Request
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

 
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                
                <div class="card welcome-card mb-4">
                    <div class="card-body">
                        <h3 class="card-title">
                            <i class="bi bi-person-circle me-2 text-primary"></i>
                            Welcome, <?php echo htmlspecialchars($username); ?>!
                        </h3>
                        <p class="card-text text-muted mb-0">
                            <?php if ($role === 'admin'): ?>
                                You are logged in as <strong>Administrator</strong>. Manage employees, view attendance, and handle leave requests.
                            <?php else: ?>
                                You are logged in as <strong>Employee</strong>. View your attendance records and submit leave requests.
                                <?php if ($employee): ?>
                                    <br><small>Position: <?php echo htmlspecialchars($employee['position'] ?? 'N/A'); ?> | Department: <?php echo htmlspecialchars($employee['department'] ?? 'N/A'); ?></small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

      
        <div class="row">
            <?php if ($role === 'admin'): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-people stat-icon"></i>
                            <div class="stat-number"><?php echo $total_employees; ?></div>
                            <div class="stat-label">Total Employees</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-clock-history stat-icon"></i>
                            <div class="stat-number"><?php echo $total_attendance; ?></div>
                            <div class="stat-label">Today's Attendance</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-hourglass-split stat-icon"></i>
                            <div class="stat-number"><?php echo $pending_leaves; ?></div>
                            <div class="stat-label">Pending Leaves</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check stat-icon"></i>
                            <div class="stat-number"><?php echo $total_leaves; ?></div>
                            <div class="stat-label">Total Leave Requests</div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-clock-history stat-icon"></i>
                            <div class="stat-number"><?php echo $total_attendance; ?></div>
                            <div class="stat-label">Total Attendance</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-month stat-icon"></i>
                            <div class="stat-number"><?php echo $this_month_attendance; ?></div>
                            <div class="stat-label">This Month</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-hourglass-split stat-icon"></i>
                            <div class="stat-number"><?php echo $pending_leaves; ?></div>
                            <div class="stat-label">Pending Leaves</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <i class="bi bi-check-circle stat-icon"></i>
                            <div class="stat-number"><?php echo $approved_leaves; ?></div>
                            <div class="stat-label">Approved Leaves</div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions
                        </h5>
                        <div class="quick-actions">
                            <?php if ($role === 'admin'): ?>
                                <a href="admin/employees.php" class="btn btn-primary">
                                    <i class="bi bi-person-plus me-2"></i>Manage Employees
                                </a>
                                <a href="admin/attendance.php" class="btn btn-info">
                                    <i class="bi bi-clock-history me-2"></i>View Attendance
                                </a>
                                <a href="admin/leave.php" class="btn btn-warning">
                                    <i class="bi bi-calendar-check me-2"></i>Review Leave Requests
                                </a>
                            <?php else: ?>
                                <a href="employee/attendance.php" class="btn btn-primary">
                                    <i class="bi bi-clock-history me-2"></i>View My Attendance
                                </a>
                                <a href="employee/leave_request.php" class="btn btn-success">
                                    <i class="bi bi-calendar-plus me-2"></i>Submit Leave Request
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
