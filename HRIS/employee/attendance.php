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
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $today = date('Y-m-d');
        $current_time = date('H:i:s');

        // Function to handle image upload
        function handleImageUpload($file_key) {
            if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$file_key];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($file['type'], $allowed_types)) {
                    return ['error' => 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.'];
                }

                if ($file['size'] > $max_size) {
                    return ['error' => 'File size too large. Maximum 5MB allowed.'];
                }

                $upload_dir = '../uploads/attendance/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid('attendance_', true) . '.' . $file_extension;
                $file_path = $upload_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    return ['path' => 'uploads/attendance/' . $new_filename];
                } else {
                    return ['error' => 'Failed to upload image.'];
                }
            }
            return null;
        }

        if ($action === 'time_in') {

            $check = $conn->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
            $check->bind_param("is", $employee_id, $today);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $message = 'You have already timed in today.';
                $message_type = 'warning';
            } else {
                $image_result = handleImageUpload('time_in_image');
                if (isset($image_result['error'])) {
                    $message = $image_result['error'];
                    $message_type = 'danger';
                } else {
                    $time_in_image = $image_result ? $image_result['path'] : null;

                    $stmt = $conn->prepare("INSERT INTO attendance (employee_id, date, time_in, time_in_image, status) VALUES (?, ?, ?, ?, 'present')");
                    $stmt->bind_param("isss", $employee_id, $today, $current_time, $time_in_image);

                    if ($stmt->execute()) {
                        $message = 'Time-in recorded successfully!';
                        $message_type = 'success';
                    } else {
                        $message = 'Error recording time-in.';
                        $message_type = 'danger';
                    }
                    $stmt->close();
                }
            }
            $check->close();
        } elseif ($action === 'time_out') {

            $check = $conn->prepare("SELECT id, time_in, time_out FROM attendance WHERE employee_id = ? AND date = ?");
            $check->bind_param("is", $employee_id, $today);
            $check->execute();
            $attendance = $check->get_result()->fetch_assoc();

            if (!$attendance) {
                $message = 'Please time in first.';
                $message_type = 'warning';
            } elseif ($attendance['time_out']) {
                $message = 'You have already timed out today.';
                $message_type = 'warning';
            } else {
                $image_result = handleImageUpload('time_out_image');
                if (isset($image_result['error'])) {
                    $message = $image_result['error'];
                    $message_type = 'danger';
                } else {
                    $time_out_image = $image_result ? $image_result['path'] : null;

                    $time_in = strtotime($attendance['time_in']);
                    $time_out = strtotime($current_time);
                    $total_hours = ($time_out - $time_in) / 3600;


                    $stmt = $conn->prepare("UPDATE attendance SET time_out = ?, time_out_image = ?, total_hours = ? WHERE id = ?");
                    $stmt->bind_param("ssdi", $current_time, $time_out_image, $total_hours, $attendance['id']);

                    if ($stmt->execute()) {
                        $message = 'Time-out recorded successfully! Total hours: ' . number_format($total_hours, 2);
                        $message_type = 'success';
                    } else {
                        $message = 'Error recording time-out.';
                        $message_type = 'danger';
                    }
                    $stmt->close();
                }
            }
            $check->close();
        }
    }
    
   
    $today = date('Y-m-d');
    $today_attendance = null;
    $stmt = $conn->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
    $stmt->bind_param("is", $employee_id, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $today_attendance = $result->fetch_assoc();
    $stmt->close();
    
   
    $filter_month = $_GET['month'] ?? date('Y-m');
    
    $query = "
        SELECT * FROM attendance 
        WHERE employee_id = ? 
        AND DATE_FORMAT(date, '%Y-%m') = ?
        ORDER BY date DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $employee_id, $filter_month);
    $stmt->execute();
    $attendance_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - HRIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .time-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .time-display { font-size: 2.5rem; font-weight: 700; }
        .btn-time { padding: 20px; font-size: 1.2rem; font-weight: 600; border-radius: 10px; }
        .table { background: white; border-radius: 10px; overflow: hidden; }
    </style>
</head>
<body>
    
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4"><i class="bi bi-clock-history me-2"></i>My Attendance</h2>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($employee_id): ?>
                  
                    <div class="card time-card mb-4">
                        <div class="card-body text-center">
                            <h4 class="mb-4">Today's Attendance</h4>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <small class="d-block mb-2">Current Time</small>
                                        <div class="time-display" id="currentTime">--:--:--</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <small class="d-block mb-2">Time In</small>
                                        <div class="time-display" style="font-size: 2rem;">
                                            <?php echo $today_attendance && $today_attendance['time_in'] ? date('h:i A', strtotime($today_attendance['time_in'])) : 'Not recorded'; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <small class="d-block mb-2">Time Out</small>
                                        <div class="time-display" style="font-size: 2rem;">
                                            <?php echo $today_attendance && $today_attendance['time_out'] ? date('h:i A', strtotime($today_attendance['time_out'])) : 'Not recorded'; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="time_in">
                                        <div class="mb-3">
                                            <label class="form-label text-white">Upload Timestamp Image (Optional)</label>
                                            <input type="file" name="time_in_image" class="form-control" accept="image/*" <?php echo ($today_attendance && $today_attendance['time_in']) ? 'disabled' : ''; ?>>
                                        </div>
                                        <button type="submit" class="btn btn-light btn-time w-100"
                                                <?php echo ($today_attendance && $today_attendance['time_in']) ? 'disabled' : ''; ?>>
                                            <i class="bi bi-box-arrow-in-right me-2"></i>Time In
                                        </button>
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="time_out">
                                        <div class="mb-3">
                                            <label class="form-label text-white">Upload Timestamp Image (Optional)</label>
                                            <input type="file" name="time_out_image" class="form-control" accept="image/*" <?php echo (!$today_attendance || !$today_attendance['time_in'] || $today_attendance['time_out']) ? 'disabled' : ''; ?>>
                                        </div>
                                        <button type="submit" class="btn btn-light btn-time w-100"
                                                <?php echo (!$today_attendance || !$today_attendance['time_in'] || $today_attendance['time_out']) ? 'disabled' : ''; ?>>
                                            <i class="bi bi-box-arrow-right me-2"></i>Time Out
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                  
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Month</label>
                                    <input type="month" class="form-control" name="month" value="<?php echo htmlspecialchars($filter_month); ?>">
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
                            <h5 class="card-title mb-4">Attendance History</h5>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Time In</th>
                                            <th>Time In Image</th>
                                            <th>Time Out</th>
                                            <th>Time Out Image</th>
                                            <th>Total Hours</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($attendance_history)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">No attendance records found for this month.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($attendance_history as $record): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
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
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
       
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour12: false });
            document.getElementById('currentTime').textContent = timeString;
        }
        updateTime();
        setInterval(updateTime, 1000);
    </script>
</body>
</html>
