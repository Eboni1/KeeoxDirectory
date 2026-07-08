<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database connection
require_once 'db_connect.php';

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM offices WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: dashboard.php');
    exit;
}

// Handle password change
$password_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Get current user's password from database
    $username = $_SESSION['username'] ?? '';
    $stmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
                $stmt->bind_param("ss", $hashed_password, $username);
                $stmt->execute();
                $password_message = 'Password changed successfully!';
            } else {
                $password_message = 'New password must be at least 6 characters long.';
            }
        } else {
            $password_message = 'New password and confirm password do not match.';
        }
    } else {
        $password_message = 'Current password is incorrect.';
    }
}

// Handle add/edit
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_office'])) {
    $office_name = $_POST['office_name'] ?? '';
    $office_code = $_POST['office_code'] ?? '';
    $location = $_POST['location'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $availability_time = $_POST['availability_time'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $edit_id = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : 0;
    $pdf_file = '';
    
    // Handle PDF upload
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . '_' . basename($_FILES['pdf_file']['name']);
        $target_path = $upload_dir . $file_name;
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if ($file_type === 'pdf') {
            if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $target_path)) {
                $pdf_file = $target_path;
            } else {
                $message = 'Error uploading PDF file.';
            }
        } else {
            $message = 'Only PDF files are allowed.';
        }
    }
    
    if ($edit_id > 0) {
        // If no new PDF uploaded, keep existing one
        if (empty($pdf_file)) {
            $stmt = $conn->prepare("UPDATE offices SET office_name=?, office_code=?, location=?, phone=?, email=?, availability_time=?, status=? WHERE id=?");
            $stmt->bind_param("sssssssi", $office_name, $office_code, $location, $phone, $email, $availability_time, $status, $edit_id);
        } else {
            $stmt = $conn->prepare("UPDATE offices SET office_name=?, office_code=?, location=?, phone=?, email=?, availability_time=?, pdf_file=?, status=? WHERE id=?");
            $stmt->bind_param("ssssssssi", $office_name, $office_code, $location, $phone, $email, $availability_time, $pdf_file, $status, $edit_id);
        }
        $stmt->execute();
        $message = $message ?: 'Office updated successfully.';
    } else {
        $stmt = $conn->prepare("INSERT INTO offices (office_name, office_code, location, phone, email, availability_time, pdf_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $office_name, $office_code, $location, $phone, $email, $availability_time, $pdf_file, $status);
        $stmt->execute();
        $message = $message ?: 'Office added successfully.';
    }
}

// Fetch all offices
$result = $conn->query("SELECT * FROM offices ORDER BY office_name ASC");

// Fetch office for editing
$edit_office = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM offices WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_office = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - KeeoX</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:        #f0f7f9;
            --surface:   #ffffff;
            --surface2:  #e8f4f8;
            --border:    #cce6ef;
            --blue:      #0a6fa8;
            --blue-mid:  #1a8fc8;
            --blue-light:#e0f2fb;
            --teal:      #0d9e8c;
            --teal-light:#d2f5ef;
            --sun:       #f5a623;
            --danger:    #e03e3e;
            --danger-lt: #fdeaea;
            --text:      #1a2e3a;
            --text-mid:  #3a5568;
            --text-soft: #6b8898;
            --shadow:    0 2px 12px rgba(10,111,168,0.10);
            --shadow-lg: 0 6px 28px rgba(10,111,168,0.14);
        }
        html {
            font-size: clamp(16px, 1.05vw, 24px);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background: var(--bg);
            background-image:
                radial-gradient(ellipse at 80% 0%, rgba(13,158,140,0.10) 0%, transparent 55%),
                radial-gradient(ellipse at 10% 100%, rgba(10,111,168,0.10) 0%, transparent 55%);
            min-height: 100vh;
            padding: clamp(24px, 1.8vw, 48px);
            color: var(--text);
        }
        .container {
            max-width: clamp(1400px, 82vw, 1900px);
            margin: 0 auto;
            background: var(--surface);
            border-radius: clamp(16px, 1vw, 22px);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        /* ── TOP BAR ── */
        .topbar {
            background: linear-gradient(135deg, var(--blue) 0%, #0d8fc8 60%, var(--teal) 100%);
            padding: clamp(16px, 1.4vh, 28px) clamp(24px, 2vw, 44px);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .topbar-left { display: flex; align-items: center; gap: clamp(14px, 1.2vw, 22px); }
        .btn-home {
            display: inline-flex; align-items: center; gap: 8px;
            padding: clamp(10px, 0.9vh, 16px) clamp(18px, 1.6vw, 28px);
            background: rgba(255,255,255,0.18);
            color: #fff;
            border: 1.5px solid rgba(255,255,255,0.45);
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            letter-spacing: 0.01em;
            transition: background 0.18s, transform 0.15s;
            backdrop-filter: blur(6px);
        }
        .btn-home:hover { background: rgba(255,255,255,0.30); transform: translateX(-2px); }
        .btn-home svg { width: clamp(15px, 1vw, 20px); height: clamp(15px, 1vw, 20px); }
        .topbar h1 {
            color: #fff;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            text-shadow: 0 1px 4px rgba(0,0,0,0.18);
        }
        .topbar-subtitle {
            color: rgba(255,255,255,0.80);
            font-size: 0.78rem;
            font-weight: 500;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        /* ── CONTENT AREA ── */
        .content { padding: clamp(24px, 2vw, 48px); }

        /* ── BUTTONS ── */
        .btn {
            padding: clamp(10px, 0.9vh, 16px) clamp(16px, 1.4vw, 26px);
            cursor: pointer;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            transition: filter 0.15s, transform 0.12s;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn-primary  { background: var(--blue);   color: #fff; }
        .btn-danger   { background: var(--danger);  color: #fff; }
        .btn-success  { background: var(--teal);    color: #fff; }
        .btn-secondary{
            background: transparent;
            color: var(--blue);
            border: 1.5px solid var(--blue);
        }
        .btn-logout {
            background: rgba(255,255,255,0.18);
            color: #fff;
            border: 1.5px solid rgba(255,255,255,0.45);
            border-radius: 8px;
            padding: clamp(10px, 0.9vh, 16px) clamp(16px, 1.4vw, 26px);
            cursor: pointer;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .btn-logout:hover { background: rgba(255,255,255,0.30); }

        /* ── MESSAGE ── */
        .message {
            padding: clamp(12px, 1vh, 18px) clamp(16px, 1.4vw, 26px);
            margin-bottom: 22px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .success { background: var(--teal-light); color: #0a6b5e; border-left: 4px solid var(--teal); }

        /* ── FORM ── */
        .form-container {
            background: var(--surface2);
            border: 1px solid var(--border);
            padding: clamp(20px, 1.8vw, 36px);
            margin-bottom: 28px;
            border-radius: 12px;
        }
        .form-container h2 {
            font-size: 1.1rem;
            color: var(--blue);
            margin-bottom: 18px;
            font-weight: 700;
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 clamp(20px, 1.6vw, 32px); }
        .form-group { margin-bottom: 14px; }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-mid);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: clamp(10px, 1vh, 16px) clamp(12px, 1vw, 18px);
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.9rem;
            color: var(--text);
            background: #fff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--blue-mid);
            box-shadow: 0 0 0 3px rgba(10,111,168,0.12);
        }
        .form-actions { display: flex; gap: 10px; margin-top: 6px; }

        /* ── TABLE ── */
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--blue);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-title::after {
            content: '';
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, var(--border), transparent);
            border-radius: 2px;
        }
        .table-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: linear-gradient(90deg, var(--blue) 0%, var(--blue-mid) 100%); }
        th {
            padding: clamp(12px, 1vh, 18px) clamp(14px, 1.2vw, 20px);
            text-align: left;
            color: #fff;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        td {
            padding: clamp(11px, 0.9vh, 17px) clamp(14px, 1.2vw, 20px);
            font-size: 0.875rem;
            color: var(--text);
            border-bottom: 1px solid var(--border);
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: var(--blue-light); transition: background 0.12s; }
        tbody tr:nth-child(even) { background: var(--surface2); }
        tbody tr:nth-child(even):hover { background: var(--blue-light); }

        .badge {
            display: inline-block;
            padding: clamp(4px, 0.4vh, 7px) clamp(10px, 0.9vw, 16px);
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .badge-active   { background: var(--teal-light); color: #0a6b5e; }
        .badge-inactive { background: #f0f0f0;           color: #888;    }

        .pdf-link {
            display: inline-flex; align-items: center; gap: 4px;
            color: var(--teal);
            font-weight: 600;
            font-size: 0.82rem;
            text-decoration: none;
        }
        .pdf-link:hover { text-decoration: underline; }

        .actions { display: flex; gap: clamp(6px, 0.6vw, 10px); }
    </style>
</head>
<body>
    <div class="container">
        <!-- TOP BAR -->
        <div class="topbar">
            <div class="topbar-left">
                <a href="index.php" class="btn-home">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 18l-6-6 6-6"/>
                    </svg>
                    Home
                </a>
                <div>
                    <div class="topbar-subtitle">Citizen's Charter</div>
                    <h1>Office Directory</h1>
                </div>
            </div>
            <form method="POST" action="" style="display: inline;">
                <button type="submit" name="logout" class="btn-logout">&#9211; Logout</button>
            </form>
        </div>

        <div class="content">

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $edit_office ? '✏️ Edit Office' : '➕ Add New Office'; ?></h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="edit_id" value="<?php echo $edit_office['id'] ?? ''; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Office Name</label>
                        <input type="text" name="office_name" value="<?php echo htmlspecialchars($edit_office['office_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Office Code</label>
                        <input type="text" name="office_code" value="<?php echo htmlspecialchars($edit_office['office_code'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" value="<?php echo htmlspecialchars($edit_office['location'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_office['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($edit_office['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Availability Time</label>
                        <input type="text" name="availability_time" value="<?php echo htmlspecialchars($edit_office['availability_time'] ?? ''); ?>" placeholder="e.g., 8:00AM - 5:00PM">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="active" <?php echo ($edit_office['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_office['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>PDF File</label>
                        <input type="file" name="pdf_file" accept=".pdf">
                        <?php if ($edit_office && !empty($edit_office['pdf_file'])): ?>
                            <small style="color:var(--teal);font-size:0.8rem;">Current: <a href="<?php echo htmlspecialchars($edit_office['pdf_file']); ?>" target="_blank" style="color:var(--teal);">View PDF</a></small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="save_office" class="btn btn-primary"><?php echo $edit_office ? 'Update' : 'Add'; ?> Office</button>
                    <?php if ($edit_office): ?>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="form-container">
            <h2>🔐 Change Password</h2>
            <?php if ($password_message): ?>
                <div class="message <?php echo strpos($password_message, 'successfully') !== false ? 'success' : ''; ?>" style="margin-bottom: 18px;"><?php echo htmlspecialchars($password_message); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group"></div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required minlength="6">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>

        <div class="section-title">All Offices</div>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Location</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Availability</th>
                    <th>PDF</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td style="font-weight:600;"><?php echo htmlspecialchars($row['office_name']); ?></td>
                        <td style="color:var(--blue);font-weight:600;"><?php echo htmlspecialchars($row['office_code']); ?></td>
                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['availability_time']); ?></td>
                        <td><?php echo !empty($row['pdf_file']) ? '<a href="' . htmlspecialchars($row['pdf_file']) . '" target="_blank" class="pdf-link">&#128196; View</a>' : '<span style="color:var(--text-soft)">—</span>'; ?></td>
                        <td>
                            <?php
                                $s = htmlspecialchars($row['status']);
                                $cls = $s === 'active' ? 'badge-active' : 'badge-inactive';
                                echo "<span class=\"badge $cls\">".ucfirst($s)."</span>";
                            ?>
                        </td>
                        <td class="actions">
                            <a href="dashboard.php?edit=<?php echo $row['id']; ?>" class="btn btn-primary">Edit</a>
                            <a href="dashboard.php?delete=<?php echo $row['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this office?');">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>

        </div><!-- /.content -->
    </div>
</body>
</html>