<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Make sure upload directory exists for viewing files
$upload_dir = 'uploads/media/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Get all approved notices
$result = $conn->query("SELECT * FROM notices WHERE status = 'approved' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - Digital Notice Board</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            border-radius: 0 0 10px 10px;
        }
        .table thead {
            background-color: #0d6efd;
            color: white;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .dashboard-title {
            font-weight: 600;
        }
        .nav-section {
            margin-bottom: 20px;
        }
        .notice-title {
            font-weight: 600;
        }
        .empty-state {
            padding: 30px;
            text-align: center;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="header text-center mb-4">
            <h2 class="dashboard-title">Welcome, Student</h2>
            <p class="mb-0">Here are the approved notices for you</p>
        </div>
        
        <div class="nav-section text-end">
            <a href="logout.php" class="btn btn-outline-danger">Logout</a>
        </div>

        <div class="card p-4">
            <h4 class="mb-3">Approved Notices</h4>
            <?php if ($result->num_rows > 0): ?>
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>File</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($notice = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="notice-title"><?= htmlspecialchars($notice['title']); ?></td>
                                <td><?= htmlspecialchars($notice['description']); ?></td>
                                <td>
                                    <?php if (!empty($notice['file_path']) && file_exists($notice['file_path'])): ?>
                                        <a href="<?= htmlspecialchars($notice['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">View File</a>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($notice['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No approved notices available at this time.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>