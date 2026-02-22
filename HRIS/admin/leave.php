<?php


require_once '../includes/session.php';
require_once '../db.php';

requireAdmin();

$conn = getDBConnection();
$message = '';
$message_type = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $leave_id = intval($_POST['leave_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    $admin_id = $_SESSION['user_id'];
    
    if ($action === 'update_status' && $leave_id && $status) {
        $stmt = $conn->prepare("UPDATE leave_requests SET status = ?, admin_notes = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?");
        $stmt->bind_param("ssii", $status, $admin_notes, $admin_id, $leave_id);
        
        if ($stmt->execute()) {
            $message = 'Leave request ' . $status . ' successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating leave request.';
            $message_type = 'danger';
        }
        $stmt->close();
    }
}

$filter_status = $_GET['status'] ?? '';

$query = "
    SELECT lr.*, e.first_name, e.last_name, e.position, e.department, e.email
    FROM leave_requests lr
    JOIN employees e ON lr.employee_id = e.id
    WHERE 1=1
";

if ($filter_status) {
    $query .= " AND lr.status = '$filter_status'";
}

$query .= " ORDER BY lr.submitted_at DESC";

$leave_requests = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Requests - HRIS</title>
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
                <h2 class="mb-4"><i class="bi bi-calendar-check me-2"></i>Leave Requests</h2>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search me-2"></i>Filter
                                </button>
                                <a href="leave.php" class="btn btn-secondary">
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
                                        <th>ID</th>
                                        <th>Employee</th>
                                        <th>Leave Type</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Days</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($leave_requests)): ?>
                                        <tr>
                                            <td colspan="10" class="text-center text-muted">No leave requests found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($leave_requests as $request): ?>
                                            <?php
                                            $start = new DateTime($request['start_date']);
                                            $end = new DateTime($request['end_date']);
                                            $days = $start->diff($end)->days + 1;
                                            ?>
                                            <tr>
                                                <td><?php echo $request['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($request['position'] ?? 'N/A'); ?></small>
                                                </td>
                                                <td><?php echo ucfirst($request['leave_type']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($request['start_date'])); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($request['end_date'])); ?></td>
                                                <td><strong><?php echo $days; ?></strong> day(s)</td>
                                                <td>
                                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#reasonModal<?php echo $request['id']; ?>">
                                                        <i class="bi bi-eye"></i> View
                                                    </button>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $request['status'] === 'approved' ? 'success' : ($request['status'] === 'rejected' ? 'danger' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($request['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($request['submitted_at'])); ?></td>
                                                <td>
                                                    <?php if ($request['status'] === 'pending'): ?>
                                                        <button class="btn btn-sm btn-success" onclick="approveLeave(<?php echo $request['id']; ?>)">
                                                            <i class="bi bi-check-circle"></i> Approve
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="rejectLeave(<?php echo $request['id']; ?>)">
                                                            <i class="bi bi-x-circle"></i> Reject
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted">Reviewed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>

                                            
                                            <div class="modal fade" id="reasonModal<?php echo $request['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Leave Request Details</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>Reason:</strong></p>
                                                            <p><?php echo nl2br(htmlspecialchars($request['reason'])); ?></p>
                                                            <?php if ($request['admin_notes']): ?>
                                                                <hr>
                                                                <p><strong>Admin Notes:</strong></p>
                                                                <p><?php echo nl2br(htmlspecialchars($request['admin_notes'])); ?></p>
                                                            <?php endif; ?>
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
    </div>

   
    <div class="modal fade" id="actionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalTitle">Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="leave_id" id="action_leave_id">
                        <input type="hidden" name="status" id="action_status">
                        <div class="mb-3">
                            <label class="form-label">Admin Notes (Optional)</label>
                            <textarea class="form-control" name="admin_notes" rows="3" placeholder="Add any notes about this decision..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn" id="actionButton">Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function approveLeave(id) {
            document.getElementById('action_leave_id').value = id;
            document.getElementById('action_status').value = 'approved';
            document.getElementById('actionModalTitle').textContent = 'Approve Leave Request';
            document.getElementById('actionButton').textContent = 'Approve';
            document.getElementById('actionButton').className = 'btn btn-success';
            new bootstrap.Modal(document.getElementById('actionModal')).show();
        }
        
        function rejectLeave(id) {
            document.getElementById('action_leave_id').value = id;
            document.getElementById('action_status').value = 'rejected';
            document.getElementById('actionModalTitle').textContent = 'Reject Leave Request';
            document.getElementById('actionButton').textContent = 'Reject';
            document.getElementById('actionButton').className = 'btn btn-danger';
            new bootstrap.Modal(document.getElementById('actionModal')).show();
        }
    </script>
</body>
</html>
