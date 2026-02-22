<?php


require_once '../includes/session.php';
require_once '../db.php';

requireAdmin();

$conn = getDBConnection();


$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_employee = $_GET['employee_id'] ?? '';


$query = "
    SELECT a.*, e.first_name, e.last_name, e.position, e.department
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE 1=1
";

if ($filter_date) {
    $query .= " AND a.date = '$filter_date'";
}

if ($filter_employee) {
    $query .= " AND a.employee_id = " . intval($filter_employee);
}

$query .= " ORDER BY a.date DESC, a.time_in DESC";

$attendance_records = $conn->query($query)->fetch_all(MYSQLI_ASSOC);


$employees = $conn->query("SELECT id, first_name, last_name FROM employees ORDER BY first_name, last_name")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Records - HRIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #66c5ea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .table { background: white; border-radius: 10px; overflow: hidden; }
    </style>
</head>
<body>
    
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4"><i class="bi bi-clock-history me-2"></i>Attendance Records</h2>

               
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Employee</label>
                                <select class="form-select" name="employee_id">
                                    <option value="">All Employees</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo $emp['id']; ?>" <?php echo $filter_employee == $emp['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search me-2"></i>Filter
                                </button>
                                <a href="attendance.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-clockwise me-2"></i>Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

             
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Employee</th>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Time In</th>
                                        <th>Time In Image</th>
                                        <th>Time Out</th>
                                        <th>Time Out Image</th>
                                        <th>Total Hours</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($attendance_records)): ?>
                                        <tr>
                                            <td colspan="10" class="text-center text-muted">No attendance records found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($attendance_records as $record): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                                <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($record['position'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($record['department'] ?? 'N/A'); ?></td>
                                                <td><?php echo $record['time_in'] ? date('h:i A', strtotime($record['time_in'])) : 'N/A'; ?></td>
                                                <td>
                                                    <?php if ($record['time_in_image']): ?>
                                                        <img src="../<?php echo htmlspecialchars($record['time_in_image']); ?>" alt="Time In Image" class="img-thumbnail" style="max-width: 80px; max-height: 80px; cursor: pointer;" onclick="window.open(this.src, '_blank')">
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $record['time_out'] ? date('h:i A', strtotime($record['time_out'])) : 'N/A'; ?></td>
                                                <td>
                                                    <?php if ($record['time_out_image']): ?>
                                                        <img src="../<?php echo htmlspecialchars($record['time_out_image']); ?>" alt="Time Out Image" class="img-thumbnail" style="max-width: 80px; max-height: 80px; cursor: pointer;" onclick="window.open(this.src, '_blank')">
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $record['total_hours'] ? number_format($record['total_hours'], 2) . ' hrs' : 'N/A'; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        echo $record['status'] === 'present' ? 'success' : ($record['status'] === 'late' ? 'warning' : 'danger');
                                                    ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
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
