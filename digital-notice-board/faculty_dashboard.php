<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Initialize variables
$success = '';
$upload_error = '';

// Handle delete request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // Check if the notice belongs to the current user
    $check_stmt = $conn->prepare("SELECT file_path FROM notices WHERE id = ? AND posted_by = ?");
    $check_stmt->bind_param("ii", $delete_id, $_SESSION['user_id']);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        $notice = $result->fetch_assoc();

        // Delete file if exists
        if (!empty($notice['file_path']) && file_exists($notice['file_path'])) {
            unlink($notice['file_path']);
        }

        // Delete notice
        $delete_stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
        $delete_stmt->bind_param("i", $delete_id);
        $delete_stmt->execute();

        $success = "Notice deleted successfully.";
        $delete_stmt->close();
    } else {
        $upload_error = "Notice not found or access denied.";
    }
    $check_stmt->close();
}
// Handle notice submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    // File upload handling
    $file_path = '';
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $allowed_types = array('jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx');
        $file_extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            // Create upload directory if it doesn't exist
            $upload_dir = 'uploads/media/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Create unique filename to prevent overwriting
            $new_filename = time() . '_' . preg_replace('/[^A-Za-z0-9\-\.]/', '', basename($_FILES['file']['name']));
            $file_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['file']['tmp_name'], $file_path)) {
                // File uploaded successfully
            } else {
                $upload_error = "Failed to move uploaded file. Check directory permissions.";
            }
        } else {
            $upload_error = "Invalid file type. Allowed types: jpg, jpeg, png, pdf, doc, docx";
        }
    } elseif ($_FILES['file']['error'] !== 4) {
        // Error code 4 means no file was uploaded which is fine if optional
        $upload_errors = array(
            1 => "The uploaded file exceeds the upload_max_filesize directive in php.ini",
            2 => "The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form",
            3 => "The uploaded file was only partially uploaded",
            6 => "Missing a temporary folder",
            7 => "Failed to write file to disk",
            8 => "A PHP extension stopped the file upload"
        );
        $upload_error = "File upload error: " . $upload_errors[$_FILES['file']['error']];
    }

    // Insert notice if no upload errors
    if (empty($upload_error)) {
        $stmt = $conn->prepare("INSERT INTO notices (title, description, file_path, posted_by, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->bind_param("sssi", $title, $description, $file_path, $_SESSION['user_id']);
        if ($stmt->execute()) {
            $success = "Notice submitted for approval.";
        } else {
            $upload_error = "Database error: " . $conn->error;
        }
        $stmt->close();
    }
}

// Get faculty's submitted notices
$my_notices = $conn->query("SELECT * FROM notices WHERE posted_by = " . $_SESSION['user_id'] . " ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Dashboard - Digital Notice Board</title>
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
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .dashboard-title {
            font-weight: 600;
        }
        .nav-section {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="header text-center mb-4">
            <h2 class="dashboard-title">Faculty Dashboard</h2>
            <p class="mb-0">Submit a New Notice for Approval</p>
        </div>
        
        <div class="nav-section text-end">
            <a href="logout.php" class="btn btn-outline-danger">Logout</a>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <?php if (!empty($upload_error)): ?>
            <div class="alert alert-danger"><?= $upload_error ?></div>
        <?php endif; ?>

        <div class="form-section">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Notice Title</label>
                    <input type="text" name="title" class="form-control" required placeholder="Enter notice title">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="5" required placeholder="Enter detailed description"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Attach Media (optional)</label>
                    <input type="file" name="file" class="form-control">
                    <small class="text-muted">Allowed file types: jpg, jpeg, png, pdf, doc, docx</small>
                </div>
                <button type="submit" class="btn btn-primary w-100">Submit Notice</button>
            </form>
        </div>

        <div class="form-section mt-4">
            <h4>My Submitted Notices</h4>
            <?php if ($my_notices->num_rows > 0): ?>
                <table class="table table-bordered table-striped">
                <thead>
    <tr>
        <th>Title</th>
        <th>Description</th>
        <th>File</th>
        <th>Status</th>
        <th>Date</th>
        <th>Action</th> <!-- New column -->
    </tr>
</thead>
<body>
    <?php while ($notice = $my_notices->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($notice['title']); ?></td>
            <td><?= htmlspecialchars($notice['description']); ?></td>
            <td>
                <?php if (!empty($notice['file_path'])): ?>
                    <a href="<?= htmlspecialchars($notice['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">View File</a>
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>
            <td>
                <span class="badge bg-<?= $notice['status'] == 'approved' ? 'success' : 'warning' ?>"><?= ucfirst($notice['status']); ?></span>
            </td>
            <td><?= date('d M Y', strtotime($notice['created_at'])); ?></td>
            <td>
                <a href="?delete_id=<?= $notice['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this notice?');">Delete</a>
            </td>
        </tr>
    <?php endwhile; ?>
</body>
                    
                </table>
            <?php else: ?>
                <div class="alert alert-info">You haven't submitted any notices yet.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>