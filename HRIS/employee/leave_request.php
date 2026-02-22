<?php


require_once '../includes/session.php';
require_once '../db.php';

requireEmployee();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';


$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();
$employee_id = $employee['id'] ?? null;
$stmt->close();

if (!$employee_id) {
    $message = 'Employee record not found.';
    $message_type = 'danger';
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
        $leave_type = $_POST['leave_type'] ?? '';
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        
        if (empty($leave_type) || empty($start_date) || empty($end_date) || empty($reason)) {
            $message = 'Please fill in all fields.';
            $message_type = 'danger';
        } elseif (strtotime($start_date) > strtotime($end_date)) {
            $message = 'End date must be after start date.';
            $message_type = 'danger';
        } elseif (strtotime($start_date) < strtotime(date('Y-m-d'))) {
            $message = 'Start date cannot be in the past.';
            $message_type = 'danger';
        } else {
            $stmt = $conn->prepare("INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, reason) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $employee_id, $leave_type, $start_date, $end_date, $reason);
            
            if ($stmt->execute()) {
                $message = 'Leave request submitted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error submitting leave request.';
                $message_type = 'danger';
            }
            $stmt->close();
        }
    }
    
    $stmt = $conn->prepare("SELECT * FROM leave_requests WHERE employee_id = ? ORDER BY submitted_at DESC");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $leave_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Request - HRIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .table { background: white; border-radius: 10px; overflow: hidden; }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4"><i class="bi bi-calendar-plus me-2"></i>Leave Request</h2>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($employee_id): ?>
                    <div class="row">
                        <div class="col-lg-5">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Submit Leave Request</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="submit">
                                        <div class="mb-3">
                                            <label class="form-label">Leave Type *</label>
                                            <select class="form-select" name="leave_type" required>
                                                <option value="">Select leave type</option>
                                                <option value="sick">Sick Leave</option>
                                                <option value="vacation">Vacation</option>
                                                <option value="personal">Personal</option>
                                                <option value="emergency">Emergency</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Start Date *</label>
                                            <input type="date" class="form-control" name="start_date" 
                                                   min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">End Date *</label>
                                            <input type="date" class="form-control" name="end_date" 
                                                   min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Reason *</label>
                                            <textarea class="form-control" name="reason" rows="4" 
                                                      placeholder="Please provide a reason for your leave request..." required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-send me-2"></i>Submit Request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>My Leave Requests</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Leave Type</th>
                                                    <th>Start Date</th>
                                                    <th>End Date</th>
                                                    <th>Days</th>
                                                    <th>Status</th>
                                                    <th>Submitted</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($leave_requests)): ?>
                                                    <tr>
                                                        <td colspan="7" class="text-center text-muted">No leave requests submitted yet.</td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($leave_requests as $request): ?>
                                                        <?php
                                                        $start = new DateTime($request['start_date']);
                                                        $end = new DateTime($request['end_date']);
                                                        $days = $start->diff($end)->days + 1;
                                                        ?>
                                                        <tr>
                                                            <td><?php echo ucfirst($request['leave_type']); ?></td>
                                                            <td><?php echo date('M d, Y', strtotime($request['start_date'])); ?></td>
                                                            <td><?php echo date('M d, Y', strtotime($request['end_date'])); ?></td>
                                                            <td><strong><?php echo $days; ?></strong> day(s)</td>
                                                            <td>
                                                                <span class="badge bg-<?php 
                                                                    echo $request['status'] === 'approved' ? 'success' : ($request['status'] === 'rejected' ? 'danger' : 'warning'); 
                                                                ?>">
                                                                    <?php echo ucfirst($request['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M d, Y', strtotime($request['submitted_at'])); ?></td>
                                                            <td>
                                                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $request['id']; ?>">
                                                                    <i class="bi bi-eye"></i>
                                                                </button>
                                                            </td>
                                                        </tr>

                                                        <div class="modal fade" id="viewModal<?php echo $request['id']; ?>" tabindex="-1">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title">Leave Request Details</h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <p><strong>Leave Type:</strong> <?php echo ucfirst($request['leave_type']); ?></p>
                                                                        <p><strong>Start Date:</strong> <?php echo date('M d, Y', strtotime($request['start_date'])); ?></p>
                                                                        <p><strong>End Date:</strong> <?php echo date('M d, Y', strtotime($request['end_date'])); ?></p>
                                                                        <p><strong>Duration:</strong> <?php echo $days; ?> day(s)</p>
                                                                        <p><strong>Status:</strong> 
                                                                            <span class="badge bg-<?php 
                                                                                echo $request['status'] === 'approved' ? 'success' : ($request['status'] === 'rejected' ? 'danger' : 'warning'); 
                                                                            ?>">
                                                                                <?php echo ucfirst($request['status']); ?>
                                                                            </span>
                                                                        </p>
                                                                        <hr>
                                                                        <p><strong>Reason:</strong></p>
                                                                        <p><?php echo nl2br(htmlspecialchars($request['reason'])); ?></p>
                                                                        <?php if ($request['admin_notes']): ?>
                                                                            <hr>
                                                                            <p><strong>Admin Notes:</strong></p>
                                                                            <p><?php echo nl2br(htmlspecialchars($request['admin_notes'])); ?></p>
                                                                        <?php endif; ?>
                                                                        <hr>
                                                                        <p><small class="text-muted">Submitted: <?php echo date('M d, Y h:i A', strtotime($request['submitted_at'])); ?></small></p>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelector('input[name="start_date"]').addEventListener('change', function() {
            const startDate = this.value;
            document.querySelector('input[name="end_date"]').min = startDate;
        });
    </script>
</body>
</html>
