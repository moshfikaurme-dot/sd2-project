<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Auto-create required tables and missing columns if not present in database
$conn->query("CREATE TABLE IF NOT EXISTS complaint_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id VARCHAR(50) NOT NULL,
    sender_role ENUM('user', 'admin') NOT NULL,
    sender_name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS complaint_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id VARCHAR(50) NOT NULL,
    status VARCHAR(50) NOT NULL,
    remark TEXT NULL,
    updated_by VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$requiredComplaintCols = [
    'is_anonymous' => "ALTER TABLE complaints ADD COLUMN is_anonymous TINYINT(1) NOT NULL DEFAULT 0 AFTER user_email",
    'sub_department' => "ALTER TABLE complaints ADD COLUMN sub_department VARCHAR(100) NULL AFTER institution_name",
    'resolution_proof' => "ALTER TABLE complaints ADD COLUMN resolution_proof VARCHAR(255) NULL AFTER admin_remark"
];
foreach ($requiredComplaintCols as $colName => $alterSql) {
    $chkCol = $conn->query("SHOW COLUMNS FROM complaints LIKE '$colName'");
    if ($chkCol && $chkCol->num_rows === 0) {
        $conn->query($alterSql);
    }
}

$chkBanCol = $conn->query("SHOW COLUMNS FROM users LIKE 'is_banned'");
if ($chkBanCol && $chkBanCol->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0 AFTER role");
}

$assignedInst = isset($_SESSION['assigned_institution']) ? trim($_SESSION['assigned_institution']) : null;
$updateMsg = "";

// Super Admin: Toggle User Ban / Unban
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_ban_user']) && empty($assignedInst)) {
    $targetUid = (int)$_POST['target_user_id'];
    $newBanState = (int)$_POST['new_ban_state'];
    $bStmt = $conn->prepare("UPDATE users SET is_banned = ? WHERE id = ? AND role = 'user'");
    $bStmt->bind_param("ii", $newBanState, $targetUid);
    if ($bStmt->execute()) {
        $updateMsg = "<div class='alert alert-info border-0 small shadow-sm'><i class='fa-solid fa-user-shield me-1'></i> User account status updated!</div>";
    }
}

// Super Admin: Delete Institution
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_inst_btn']) && empty($assignedInst)) {
    $instId = (int)$_POST['inst_id'];
    $dStmt = $conn->prepare("DELETE FROM institutions WHERE id = ?");
    $dStmt->bind_param("i", $instId);
    if ($dStmt->execute()) {
        $updateMsg = "<div class='alert alert-warning border-0 small shadow-sm'><i class='fa-solid fa-trash me-1'></i> Institution removed successfully.</div>";
    }
}

// Super Admin: Reset Institution Admin Password
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['reset_admin_pwd_btn']) && empty($assignedInst)) {
    $admId = (int)$_POST['admin_user_id'];
    $newPwd = trim($_POST['reset_new_pwd']);
    if (strlen($newPwd) >= 6) {
        $hash = password_hash($newPwd, PASSWORD_DEFAULT);
        $rStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'admin'");
        $rStmt->bind_param("si", $hash, $admId);
        if ($rStmt->execute()) {
            $updateMsg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-key me-1'></i> Admin password reset successfully!</div>";
        }
    }
}

// Admin: Send Reply in Discussion Thread
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['admin_send_msg'])) {
    $cid = trim($_POST['msg_complaint_id']);
    $msgText = trim($_POST['msg_text']);

    $ownerStmt = $conn->prepare("SELECT user_id, institution_name FROM complaints WHERE complaint_id = ?");
    $ownerStmt->bind_param("s", $cid);
    $ownerStmt->execute();
    $ownerRow = $ownerStmt->get_result()->fetch_assoc();

    $isAuthorized = empty($assignedInst) || ($ownerRow && strcasecmp(trim($ownerRow['institution_name']), $assignedInst) === 0);

    if ($ownerRow && $isAuthorized && !empty($msgText)) {
        $senderName = $_SESSION['user_name'] ?? 'Authority Admin';
        $mStmt = $conn->prepare("INSERT INTO complaint_messages (complaint_id, sender_role, sender_name, message) VALUES (?, 'admin', ?, ?)");
        $mStmt->bind_param("sss", $cid, $senderName, $msgText);
        if ($mStmt->execute()) {
            $notifMsg = "New message from Authority on complaint ($cid): \"$msgText\"";
            $nStmt = $conn->prepare("INSERT INTO notifications (user_id, target_institution, complaint_id, message, is_admin_notif) VALUES (?, ?, ?, ?, 0)");
            $nStmt->bind_param("isss", $ownerRow['user_id'], $ownerRow['institution_name'], $cid, $notifMsg);
            $nStmt->execute();
            $updateMsg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-paper-plane me-1'></i> Reply sent to complainant for <strong>$cid</strong>!</div>";
        }
    }
}

// Super Admin: Add Category, Institution & Dedicated Admin
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_inst_btn']) && empty($assignedInst)) {
    $catSelect = $_POST['new_inst_cat'];
    $customCat = trim($_POST['custom_cat_name'] ?? '');
    $finalCategory = ($catSelect === '__NEW__' && !empty($customCat)) ? $customCat : $catSelect;
    $newName = trim($_POST['new_inst_name']);

    $adminName = trim($_POST['new_admin_name'] ?? '');
    $adminUser = trim($_POST['new_admin_username'] ?? '');
    $adminEmail = trim($_POST['new_admin_email'] ?? '');
    $adminPass = trim($_POST['new_admin_password'] ?? '');

    if (!empty($finalCategory) && !empty($newName) && !empty($adminName) && !empty($adminUser) && !empty($adminEmail) && !empty($adminPass)) {
        $chkAdmin = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?)");
        $chkAdmin->bind_param("ss", $adminUser, $adminEmail);
        $chkAdmin->execute();

        if ($chkAdmin->get_result()->num_rows > 0) {
            $updateMsg = "<div class='alert alert-danger border-0 small shadow-sm'><i class='fa-solid fa-triangle-exclamation me-1'></i> Error: Admin username (<strong>" . htmlspecialchars($adminUser) . "</strong>) or email already exists!</div>";
        } else {
            $iStmt = $conn->prepare("INSERT IGNORE INTO institutions (category, name) VALUES (?, ?)");
            $iStmt->bind_param("ss", $finalCategory, $newName);
            $iStmt->execute();

            $hashedPass = password_hash($adminPass, PASSWORD_DEFAULT);
            $aStmt = $conn->prepare("INSERT INTO users (name, username, email, password, role, assigned_institution) VALUES (?, ?, ?, ?, 'admin', ?)");
            $aStmt->bind_param("sssss", $adminName, $adminUser, $adminEmail, $hashedPass, $newName);

            if ($aStmt->execute()) {
                $updateMsg = "
                <div class='alert alert-success alert-dismissible fade show border-0 small shadow-sm'>
                    <i class='fa-solid fa-circle-check me-1'></i>
                    <strong>Success!</strong> Institution <strong>" . htmlspecialchars($newName) . "</strong> (" . htmlspecialchars($finalCategory) . ") and Admin (<strong>" . htmlspecialchars($adminUser) . "</strong>) created!
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                </div>";
            } else {
                $updateMsg = "<div class='alert alert-danger border-0 small shadow-sm'>Failed to create admin account: " . htmlspecialchars($aStmt->error) . "</div>";
            }
        }
    } else {
        $updateMsg = "<div class='alert alert-warning border-0 small shadow-sm'>Please fill in all Institution and Admin fields.</div>";
    }
}

// Update status, remark, resolution proof + Log Activity + Notify User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {
    $cid = $_POST['complaint_id'];
    $status = $_POST['status'];
    $remark = trim($_POST['admin_remark']);

    $ownerStmt = $conn->prepare("SELECT user_id, institution_name, resolution_proof FROM complaints WHERE complaint_id = ?");
    $ownerStmt->bind_param("s", $cid);
    $ownerStmt->execute();
    $ownerRow = $ownerStmt->get_result()->fetch_assoc();

    $isAuthorized = empty($assignedInst) || ($ownerRow && strcasecmp(trim($ownerRow['institution_name']), $assignedInst) === 0);

    if ($ownerRow && $isAuthorized) {
        $proofPath = $ownerRow['resolution_proof'];

        if (isset($_FILES['resolution_proof']) && $_FILES['resolution_proof']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['resolution_proof']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
            if (in_array($ext, $allowed)) {
                $newFile = 'PROOF_' . $cid . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['resolution_proof']['tmp_name'], $uploadDir . $newFile)) {
                    if (!empty($ownerRow['resolution_proof'])) {
                        $oldProof = $uploadDir . basename($ownerRow['resolution_proof']);
                        if (file_exists($oldProof)) @unlink($oldProof);
                    }
                    $proofPath = 'uploads/' . $newFile;
                }
            }
        }

        $stmt = $conn->prepare("UPDATE complaints SET status = ?, admin_remark = ?, resolution_proof = ? WHERE complaint_id = ?");
        $stmt->bind_param("ssss", $status, $remark, $proofPath, $cid);
        if ($stmt->execute()) {
            $adminActor = $_SESSION['user_name'] ?? 'Administrator';
            $lStmt = $conn->prepare("INSERT INTO complaint_logs (complaint_id, status, remark, updated_by) VALUES (?, ?, ?, ?)");
            $lStmt->bind_param("ssss", $cid, $status, $remark, $adminActor);
            $lStmt->execute();

            $notifMsg = "Your complaint ($cid) status is now '$status'." . (!empty($remark) ? " Note: $remark" : "");
            $nStmt = $conn->prepare("INSERT INTO notifications (user_id, target_institution, complaint_id, message, is_admin_notif) VALUES (?, ?, ?, ?, 0)");
            $nStmt->bind_param("isss", $ownerRow['user_id'], $ownerRow['institution_name'], $cid, $notifMsg);
            $nStmt->execute();

            $updateMsg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-circle-check me-1'></i> Complaint <strong>$cid</strong> updated & logged in timeline!</div>";
        }
    } else {
        $updateMsg = "<div class='alert alert-danger border-0 small shadow-sm'><i class='fa-solid fa-ban me-1'></i> Access Denied: You can only modify complaints for your institution.</div>";
    }
}

$allLogs = [];
$logRes = $conn->query("SELECT * FROM complaint_logs ORDER BY id ASC");
if ($logRes) {
    while ($lr = $logRes->fetch_assoc()) $allLogs[$lr['complaint_id']][] = $lr;
}

$allMessages = [];
$msgRes = $conn->query("SELECT * FROM complaint_messages ORDER BY id ASC");
if ($msgRes) {
    while ($mr = $msgRes->fetch_assoc()) $allMessages[$mr['complaint_id']][] = $mr;
}

$autoOpenData = null;
if (!empty($_GET['open_cid'])) {
    $openCid = trim($_GET['open_cid']);
    if (!empty($assignedInst)) {
        $oStmt = $conn->prepare("SELECT * FROM complaints WHERE complaint_id = ? AND LOWER(TRIM(institution_name)) = LOWER(?)");
        $oStmt->bind_param("ss", $openCid, $assignedInst);
    } else {
        $oStmt = $conn->prepare("SELECT * FROM complaints WHERE complaint_id = ?");
        $oStmt->bind_param("s", $openCid);
    }
    $oStmt->execute();
    $autoOpenData = $oStmt->get_result()->fetch_assoc();
    if ($autoOpenData && !empty($autoOpenData['is_anonymous'])) {
        $autoOpenData['user_name'] = 'Anonymous Complainant';
        $autoOpenData['user_email'] = 'Identity Protected';
    }
}

$existingCats = [];
$cRes = $conn->query("SELECT DISTINCT category FROM institutions ORDER BY category ASC");
if ($cRes) {
    while ($cr = $cRes->fetch_assoc()) $existingCats[] = $cr['category'];
}

$filter = $_GET['type'] ?? '';

// Sub-Admin always sees ONLY their assigned institution in Admin Panel; Super Admin sees all
if (!empty($assignedInst)) {
    $stmtTotal = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE LOWER(TRIM(institution_name)) = LOWER(?)");
    $stmtTotal->bind_param("s", $assignedInst); $stmtTotal->execute();
    $totalCount = $stmtTotal->get_result()->fetch_assoc()['c'];

    $stmtPend = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE LOWER(TRIM(institution_name)) = LOWER(?) AND status='Pending'");
    $stmtPend->bind_param("s", $assignedInst); $stmtPend->execute();
    $pendingCount = $stmtPend->get_result()->fetch_assoc()['c'];

    $stmtProg = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE LOWER(TRIM(institution_name)) = LOWER(?) AND status='In Progress'");
    $stmtProg->bind_param("s", $assignedInst); $stmtProg->execute();
    $progressCount = $stmtProg->get_result()->fetch_assoc()['c'];

    $stmtRes = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE LOWER(TRIM(institution_name)) = LOWER(?) AND status IN ('Resolved', 'Rejected')");
    $stmtRes->bind_param("s", $assignedInst); $stmtRes->execute();
    $resolvedCount = $stmtRes->get_result()->fetch_assoc()['c'];

    $stmt = $conn->prepare("SELECT * FROM complaints WHERE LOWER(TRIM(institution_name)) = LOWER(?) ORDER BY FIELD(priority, 'Urgent', 'High', 'Normal'), id DESC");
    $stmt->bind_param("s", $assignedInst); $stmt->execute();
    $records = $stmt->get_result();
} else {
    $totalCount = $conn->query("SELECT COUNT(*) as c FROM complaints")->fetch_assoc()['c'];
    $pendingCount = $conn->query("SELECT COUNT(*) as c FROM complaints WHERE status='Pending'")->fetch_assoc()['c'];
    $progressCount = $conn->query("SELECT COUNT(*) as c FROM complaints WHERE status='In Progress'")->fetch_assoc()['c'];
    $resolvedCount = $conn->query("SELECT COUNT(*) as c FROM complaints WHERE status IN ('Resolved', 'Rejected')")->fetch_assoc()['c'];

    if ($filter) {
        $stmt = $conn->prepare("SELECT * FROM complaints WHERE institution_type = ? ORDER BY FIELD(priority, 'Urgent', 'High', 'Normal'), id DESC");
        $stmt->bind_param("s", $filter); $stmt->execute();
        $records = $stmt->get_result();
    } else {
        $records = $conn->query("SELECT * FROM complaints ORDER BY FIELD(priority, 'Urgent', 'High', 'Normal'), id DESC");
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h3 class="fw-bold text-dark mb-0">Administrative Console</h3>
            <?php if (!empty($assignedInst)): ?>
                <span class="badge bg-primary px-3 py-2 rounded-pill"><i class="fa-solid fa-building-columns me-1"></i> <?= htmlspecialchars($assignedInst) ?></span>
            <?php else: ?>
                <span class="badge bg-dark px-3 py-2 rounded-pill"><i class="fa-solid fa-crown text-warning me-1"></i> Super Admin</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="change_password.php" class="btn btn-sm btn-outline-secondary fw-semibold"><i class="fa-solid fa-key me-1"></i> Change Password</a>
        <a href="export_csv.php" class="btn btn-sm btn-success fw-semibold"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
        <?php if (empty($assignedInst)): ?>
            <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" onclick="openModalSafe('manageSystemModal')">
                <i class="fa-solid fa-sliders me-1"></i> Manage System & Users
            </button>
            <button type="button" class="btn btn-sm btn-dark fw-semibold" onclick="openModalSafe('addInstModal')">
                <i class="fa-solid fa-plus me-1"></i> Add Category / Institution
            </button>
        <?php endif; ?>
    </div>
</div>

<?= $updateMsg ?>

<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-lg-8">
        <div class="row g-3 h-100">
            <div class="col-6">
                <div class="stat-card border-start border-4 border-primary h-100">
                    <div class="text-muted small fw-semibold"><?= !empty($assignedInst) ? 'My Institution Total' : 'Total Complaints' ?></div>
                    <div class="fs-2 fw-bolder text-dark mt-1"><?= $totalCount ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="stat-card border-start border-4 border-warning h-100">
                    <div class="text-muted small fw-semibold">Pending Review</div>
                    <div class="fs-2 fw-bolder text-warning mt-1"><?= $pendingCount ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="stat-card border-start border-4 border-info h-100">
                    <div class="text-muted small fw-semibold">In Progress</div>
                    <div class="fs-2 fw-bolder text-info mt-1"><?= $progressCount ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="stat-card border-start border-4 border-success h-100">
                    <div class="text-muted small fw-semibold">Closed (Resolved/Rejected)</div>
                    <div class="fs-2 fw-bolder text-success mt-1"><?= $resolvedCount ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-custom p-3 text-center h-100 d-flex flex-column justify-content-center">
            <h6 class="fw-bold small text-secondary mb-3">Resolution Overview Chart</h6>
            <?php 
                $sum = max(1, ($pendingCount + $progressCount + $resolvedCount));
                $pDeg = round(($pendingCount / $sum) * 360);
                $iDeg = round(($progressCount / $sum) * 360);
            ?>
            <div class="d-flex align-items-center justify-content-center gap-4">
                <div style="
                    width: 125px; 
                    height: 125px; 
                    border-radius: 50%; 
                    background: conic-gradient(
                        #f59e0b 0deg <?= $pDeg ?>deg, 
                        #0ea5e9 <?= $pDeg ?>deg <?= $pDeg + $iDeg ?>deg, 
                        #10b981 <?= $pDeg + $iDeg ?>deg 360deg
                    );
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    box-shadow: inset 0 0 8px rgba(0,0,0,0.08);
                ">
                    <div style="width: 72px; height: 72px; background: #fff; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <span class="fw-bolder text-dark fs-5 lh-1"><?= $totalCount ?></span>
                        <small class="text-muted" style="font-size: 0.65rem;">Total</small>
                    </div>
                </div>

                <div class="text-start small">
                    <div class="mb-1 d-flex align-items-center gap-2">
                        <span style="width:12px; height:12px; background:#f59e0b; display:inline-block; border-radius:3px;"></span>
                        <span class="text-secondary">Pending (<strong><?= $pendingCount ?></strong>)</span>
                    </div>
                    <div class="mb-1 d-flex align-items-center gap-2">
                        <span style="width:12px; height:12px; background:#0ea5e9; display:inline-block; border-radius:3px;"></span>
                        <span class="text-secondary">In Progress (<strong><?= $progressCount ?></strong>)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span style="width:12px; height:12px; background:#10b981; display:inline-block; border-radius:3px;"></span>
                        <span class="text-secondary">Closed (<strong><?= $resolvedCount ?></strong>)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-custom p-3">
    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="text" id="adminSearchInput" class="form-control form-control-sm py-2" placeholder="Search by ID, Complainant, Institution, Dept, or Subject..." onkeyup="filterAdminTable()">
        </div>
        <div class="col-md-3">
            <select id="adminStatusFilter" class="form-select form-select-sm py-2" onchange="filterAdminTable()">
                <option value="">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Resolved">Resolved</option>
                <option value="Rejected">Rejected</option>
            </select>
        </div>
        <div class="col-md-3">
            <select id="adminPrioFilter" class="form-select form-select-sm py-2" onchange="filterAdminTable()">
                <option value="">All Priorities</option>
                <option value="Urgent">Urgent</option>
                <option value="High">High</option>
                <option value="Normal">Normal</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="adminTable">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Complainant</th>
                    <th>Target Institution & Dept</th>
                    <th>Subject & Priority</th>
                    <th>Status & Rating</th>
                    <th width="310">Action, Quick Reply & Proof</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php while ($row = $records->fetch_assoc()): ?>
                    <?php 
                        $canEdit = empty($assignedInst) || (strcasecmp(trim($row['institution_name']), $assignedInst) === 0);
                        $displayRow = $row;
                        $displayRow['can_edit'] = $canEdit;
                        if (!empty($row['is_anonymous'])) {
                            $displayRow['user_name'] = 'Anonymous Complainant';
                            $displayRow['user_email'] = 'Identity Protected';
                        }
                        $msgCount = isset($allMessages[$row['complaint_id']]) ? count($allMessages[$row['complaint_id']]) : 0;
                    ?>
                    <tr>
                        <td>
                            <button type="button" class="btn btn-link p-0 fw-bold text-decoration-none text-primary" onclick='showComplaintDetails(<?= json_encode($displayRow) ?>)'><?= htmlspecialchars($row['complaint_id']) ?></button>
                            <?php if ($msgCount > 0): ?>
                                <div class="mt-1"><span class="badge bg-info text-dark" style="font-size:0.65rem;"><i class="fa-solid fa-comments"></i> <?= $msgCount ?></span></div>
                            <?php endif; ?>
                        </td>
                        <td onclick='showComplaintDetails(<?= json_encode($displayRow) ?>)' style="cursor:pointer;">
                            <?php if (!empty($row['is_anonymous'])): ?>
                                <div class="fw-semibold text-dark"><i class="fa-solid fa-user-secret text-secondary me-1"></i> Anonymous Complainant</div>
                                <small class="text-muted">Identity Protected</small>
                            <?php else: ?>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($row['user_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($row['user_email']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td onclick='showComplaintDetails(<?= json_encode($displayRow) ?>)' style="cursor:pointer;">
                            <div class="fw-semibold text-dark"><?= htmlspecialchars($row['institution_name']) ?></div>
                            <small class="badge bg-light text-secondary border"><?= htmlspecialchars($row['institution_type']) ?></small>
                            <?php if (!empty($row['sub_department'])): ?>
                                <small class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= htmlspecialchars($row['sub_department']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="col-prio" onclick='showComplaintDetails(<?= json_encode($displayRow) ?>)' style="cursor:pointer;">
                            <div><?= htmlspecialchars($row['title']) ?></div>
                            <?php 
                                $p = $row['priority'] ?? 'Normal';
                                $pClass = $p === 'Urgent' ? 'prio-urgent' : ($p === 'High' ? 'prio-high' : 'prio-normal');
                            ?>
                            <span class="badge <?= $pClass ?> mt-1"><?= $p ?></span>
                        </td>
                        <td class="col-status">
                            <?php 
                                $badge = "badge-pending";
                                if ($row['status'] === 'In Progress') $badge = "badge-in-progress";
                                if ($row['status'] === 'Resolved') $badge = "badge-resolved";
                                if ($row['status'] === 'Rejected') $badge = "badge-rejected";
                            ?>
                            <span class="status-badge <?= $badge ?>"><i class="fa-solid fa-circle fa-2xs"></i> <?= htmlspecialchars($row['status']) ?></span>
                            <?php if (!empty($row['resolution_proof'])): ?>
                                <div class="mt-1"><span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fa-solid fa-file-shield me-1"></i> Proof Attached</span></div>
                            <?php endif; ?>
                            <?php if (!empty($row['rating'])): ?>
                                <div class="text-warning small mt-1"><?= str_repeat('★', (int)$row['rating']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="" enctype="multipart/form-data" class="d-flex flex-column gap-1">
                                <input type="hidden" name="complaint_id" value="<?= $row['complaint_id'] ?>">
                                <div class="d-flex gap-1">
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="Pending" <?= $row['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="In Progress" <?= $row['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="Resolved" <?= $row['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                        <option value="Rejected" <?= $row['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-brand-primary">Save</button>
                                </div>
                                <select class="form-select form-select-sm bg-light text-secondary" onchange="if(this.value) this.nextElementSibling.value = this.value;">
                                    <option value="">-- Quick Reply Template --</option>
                                    <option value="Your grievance has been received and is currently under review by the concerned department.">Under Review (Standard)</option>
                                    <option value="Investigation is underway. Necessary action will be taken shortly.">Investigation Underway</option>
                                    <option value="The reported issue has been resolved by the authority. Please verify and rate.">Issue Resolved</option>
                                    <option value="Rejected due to insufficient or unverifiable evidence. Please re-submit with valid proof.">Rejected: Insufficient Proof</option>
                                </select>
                                <input type="text" name="admin_remark" class="form-control form-control-sm" placeholder="Add resolution note..." value="<?= htmlspecialchars($row['admin_remark'] ?? '') ?>">
                                <input type="file" name="resolution_proof" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" title="Attach Resolution Proof (Optional)">
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No complaints found for this institution.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Super Admin: Manage System, Institutions, Admins & User Bans Modal -->
<?php if (empty($assignedInst)): ?>
<div class="modal fade" id="manageSystemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-sliders text-info me-2"></i> System Governance: Institutions, Admins & Users</h5>
                <button type="button" class="btn-close btn-close-white" onclick="closeModalSafe('manageSystemModal')" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" style="max-height: 75vh; overflow-y: auto;">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Registered Institutions</h6>
                        <div class="table-responsive" style="max-height: 260px;">
                            <table class="table table-sm table-bordered align-middle small">
                                <thead class="table-light"><tr><th>Category</th><th>Name</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php $instList = $conn->query("SELECT * FROM institutions ORDER BY category, name"); while($il = $instList->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($il['category']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($il['name']) ?></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Remove this institution?');">
                                                <input type="hidden" name="inst_id" value="<?= $il['id'] ?>">
                                                <button type="submit" name="delete_inst_btn" class="btn btn-xs btn-outline-danger py-0 px-2">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Registered Users (Spam & Ban Control)</h6>
                        <div class="table-responsive" style="max-height: 260px;">
                            <table class="table table-sm table-bordered align-middle small">
                                <thead class="table-light"><tr><th>User</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php $uList = $conn->query("SELECT id, name, email, is_banned FROM users WHERE role = 'user' ORDER BY id DESC"); while($ul = $uList->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($ul['name']) ?></strong><br><span class="text-muted"><?= htmlspecialchars($ul['email']) ?></span></td>
                                        <td><?= !empty($ul['is_banned']) ? '<span class="badge bg-danger">Banned</span>' : '<span class="badge bg-success">Active</span>' ?></td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="target_user_id" value="<?= $ul['id'] ?>">
                                                <input type="hidden" name="new_ban_state" value="<?= !empty($ul['is_banned']) ? 0 : 1 ?>">
                                                <button type="submit" name="toggle_ban_user" class="btn btn-xs <?= !empty($ul['is_banned']) ? 'btn-success' : 'btn-danger' ?> py-0 px-2">
                                                    <?= !empty($ul['is_banned']) ? 'Unban' : 'Ban User' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-12">
                        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Institution Admin Accounts (Password Reset)</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle small">
                                <thead class="table-light"><tr><th>Admin Name</th><th>Username</th><th>Assigned Institution</th><th>Reset Password</th></tr></thead>
                                <tbody>
                                    <?php $aList = $conn->query("SELECT id, name, username, assigned_institution FROM users WHERE role = 'admin' ORDER BY id ASC"); while($al = $aList->fetch_assoc()): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($al['name']) ?></td>
                                        <td><?= htmlspecialchars($al['username']) ?></td>
                                        <td><?= htmlspecialchars($al['assigned_institution'] ?? 'Super Admin (All)') ?></td>
                                        <td>
                                            <form method="POST" class="d-flex gap-1">
                                                <input type="hidden" name="admin_user_id" value="<?= $al['id'] ?>">
                                                <input type="text" name="reset_new_pwd" class="form-control form-control-sm" placeholder="New password (min 6 chars)" minlength="6" required>
                                                <button type="submit" name="reset_admin_pwd_btn" class="btn btn-sm btn-dark">Reset</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Super Admin: Add Category / Institution Modal -->
<div class="modal fade" id="addInstModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-folder-plus text-info me-2"></i> Add Category, Institution & Admin</h5>
                <button type="button" class="btn-close btn-close-white" onclick="closeModalSafe('addInstModal')" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fa-solid fa-building-columns me-1"></i> 1. Institution Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Select Existing Category or Create New</label>
                            <select name="new_inst_cat" id="catSelector" class="form-select" onchange="toggleCustomCategory()" required>
                                <?php foreach ($existingCats as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                                <?php endforeach; ?>
                                <option value="__NEW__" class="fw-bold text-primary">+ Create Brand New Category...</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Institution Full Name</label>
                            <input type="text" name="new_inst_name" class="form-control" placeholder="e.g., Sonali Bank Head Office" required>
                        </div>
                        <div class="col-12 d-none" id="customCatBox">
                            <label class="form-label fw-semibold small text-primary">New Category Name</label>
                            <input type="text" name="custom_cat_name" id="customCatInput" class="form-control" placeholder="e.g., Bank, City Corporation, Police Station">
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fa-solid fa-user-shield me-1"></i> 2. Assign Institution Admin Account</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Admin Full Name</label>
                            <input type="text" name="new_admin_name" class="form-control" placeholder="e.g., Sonali Bank Admin" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Admin Login Username</label>
                            <input type="text" name="new_admin_username" class="form-control" placeholder="e.g., admin_sonalibank" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Admin Email</label>
                            <input type="email" name="new_admin_email" class="form-control" placeholder="e.g., admin@sonalibank.com.bd" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Admin Password</label>
                            <input type="text" name="new_admin_password" class="form-control" placeholder="e.g., sonali@2026" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="closeModalSafe('addInstModal')" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_inst_btn" class="btn btn-brand-primary btn-sm px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Create Institution & Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Modal with Multi-Evidence Gallery, Discussion Thread & Timeline -->
<div class="modal fade" id="complaintDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Complaint Details, Discussion & Timeline</h5>
                <button type="button" class="btn-close btn-close-white" onclick="closeModalSafe('complaintDetailModal')" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge bg-primary px-3 py-2 fs-6" id="modalId"></span>
                    <span class="status-badge" id="modalStatusBadge"></span>
                </div>
                <p><strong>Complainant:</strong> <span id="modalName"></span> (<span id="modalEmail"></span>)</p>
                <p><strong>Institution & Dept:</strong> <span id="modalInstitution"></span> (<span id="modalCategory"></span>)</p>
                <p><strong>Subject:</strong> <span id="modalSubject"></span></p>
                <div class="p-3 bg-light rounded border text-secondary mb-3" id="modalDesc" style="white-space: pre-wrap;"></div>

                <div class="mb-3 d-none" id="adminEvidenceBox">
                    <label class="text-muted small fw-semibold">Complainant Attached Evidence</label>
                    <div id="adminEvidenceContent" class="mt-1 d-flex flex-wrap gap-2"></div>
                </div>
                <div class="mb-3 d-none" id="adminProofBox">
                    <label class="text-success small fw-bold"><i class="fa-solid fa-file-shield me-1"></i> Official Resolution Proof</label>
                    <div id="adminProofContent" class="mt-1"></div>
                </div>

                <!-- Two-Way Discussion Thread -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-comments text-primary me-1"></i> Authority–Complainant Discussion</h6>
                    <div id="adminChatThread" class="p-3 bg-light rounded border mb-2" style="max-height: 200px; overflow-y: auto;"></div>
                    <form method="POST" action="" id="adminReplyForm" class="d-flex gap-2">
                        <input type="hidden" name="msg_complaint_id" id="adminMsgCid">
                        <input type="text" name="msg_text" class="form-control form-control-sm" placeholder="Write a message or request additional info from user..." required>
                        <button type="submit" name="admin_send_msg" class="btn btn-sm btn-brand-primary px-3"><i class="fa-solid fa-paper-plane"></i></button>
                    </form>
                </div>

                <!-- Activity Timeline -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-clock-rotate-left text-primary me-1"></i> Activity & Status History</h6>
                    <div id="adminTimelineList" class="ps-3 border-start border-2 border-primary"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const complaintLogsData = <?= json_encode($allLogs) ?>;
const complaintMsgsData = <?= json_encode($allMessages) ?>;

function parseEvidenceFiles(evStr) {
    if (!evStr || evStr.trim() === '') return [];
    try {
        const parsed = JSON.parse(evStr);
        return Array.isArray(parsed) ? parsed : [evStr];
    } catch (e) {
        return [evStr];
    }
}

function filterAdminTable() {
    const q = document.getElementById('adminSearchInput').value.toLowerCase();
    const st = document.getElementById('adminStatusFilter').value.toLowerCase();
    const pr = document.getElementById('adminPrioFilter').value.toLowerCase();
    document.querySelectorAll('#adminTable tbody tr').forEach(row => {
        if (row.cells.length < 5) return;
        const textMatch = row.innerText.toLowerCase().includes(q);
        const statusMatch = st === '' || row.querySelector('.col-status').innerText.toLowerCase().includes(st);
        const prioMatch = pr === '' || row.querySelector('.col-prio').innerText.toLowerCase().includes(pr);
        row.style.display = (textMatch && statusMatch && prioMatch) ? '' : 'none';
    });
}

function openModalSafe(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(el).show();
    } else {
        el.style.display = 'block';
        el.classList.add('show');
        el.style.backgroundColor = 'rgba(0,0,0,0.55)';
    }
}

function closeModalSafe(modalId) {
    const el = document.getElementById(modalId);
    if (!el) return;
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const inst = bootstrap.Modal.getInstance(el);
        if (inst) inst.hide();
    } else {
        el.style.display = 'none';
        el.classList.remove('show');
    }
}

function toggleCustomCategory() {
    const sel = document.getElementById('catSelector').value;
    const box = document.getElementById('customCatBox');
    const inp = document.getElementById('customCatInput');
    if (sel === '__NEW__') { 
        box.classList.remove('d-none'); 
        inp.setAttribute('required', 'required'); 
    } else { 
        box.classList.add('d-none'); 
        inp.removeAttribute('required'); 
    }
}

function showComplaintDetails(data) {
    document.getElementById('modalId').innerText = data.complaint_id;
    document.getElementById('adminMsgCid').value = data.complaint_id;
    document.getElementById('modalName').innerText = data.user_name;
    document.getElementById('modalEmail').innerText = data.user_email;
    document.getElementById('modalInstitution').innerText = data.institution_name + (data.sub_department ? ' — ' + data.sub_department : '');
    document.getElementById('modalCategory').innerText = data.institution_type;
    document.getElementById('modalSubject').innerText = data.title;
    document.getElementById('modalDesc').innerText = data.description;

    const replyForm = document.getElementById('adminReplyForm');
    if (data.can_edit === false) replyForm.classList.add('d-none');
    else replyForm.classList.remove('d-none');

    const evBox = document.getElementById('adminEvidenceBox');
    const evContent = document.getElementById('adminEvidenceContent');
    const files = parseEvidenceFiles(data.evidence);
    if (files.length > 0) {
        evBox.classList.remove('d-none');
        evContent.innerHTML = files.map((f, idx) => {
            const safeUrl = 'view_evidence.php?file=' + encodeURIComponent(f);
            return f.toLowerCase().endsWith('.pdf')
                ? `<a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-file-pdf text-danger me-1"></i> PDF #${idx+1}</a>`
                : `<a href="${safeUrl}" target="_blank"><img src="${safeUrl}" class="img-fluid rounded border" style="max-height: 160px;"></a>`;
        }).join('');
    } else { evBox.classList.add('d-none'); }

    const proofBox = document.getElementById('adminProofBox');
    const proofContent = document.getElementById('adminProofContent');
    if (data.resolution_proof && data.resolution_proof.trim() !== '') {
        proofBox.classList.remove('d-none');
        const proofUrl = 'view_evidence.php?file=' + encodeURIComponent(data.resolution_proof);
        proofContent.innerHTML = data.resolution_proof.toLowerCase().endsWith('.pdf')
            ? `<a href="${proofUrl}" target="_blank" class="btn btn-sm btn-outline-success">Open Resolution Proof PDF</a>`
            : `<a href="${proofUrl}" target="_blank"><img src="${proofUrl}" class="img-fluid rounded border border-success" style="max-height: 220px;"></a>`;
    } else { proofBox.classList.add('d-none'); }

    const chatDiv = document.getElementById('adminChatThread');
    const msgs = complaintMsgsData[data.complaint_id] || [];
    if (msgs.length > 0) {
        chatDiv.innerHTML = msgs.map(m => `
            <div class="mb-2 p-2 rounded ${m.sender_role === 'admin' ? 'bg-primary bg-opacity-10 border-start border-3 border-primary' : 'bg-white border'}">
                <div class="d-flex justify-content-between small fw-bold">
                    <span class="${m.sender_role === 'admin' ? 'text-primary' : 'text-dark'}">${m.sender_name} (${m.sender_role === 'admin' ? 'Authority' : 'User'})</span>
                    <span class="text-muted fw-normal" style="font-size:0.7rem;">${m.created_at}</span>
                </div>
                <div class="small text-dark mt-1">${m.message}</div>
            </div>
        `).join('');
    } else {
        chatDiv.innerHTML = `<div class="small text-muted text-center py-2">No messages yet. Start a conversation with the complainant below.</div>`;
    }

    const timelineDiv = document.getElementById('adminTimelineList');
    const logs = complaintLogsData[data.complaint_id] || [];
    if (logs.length > 0) {
        timelineDiv.innerHTML = logs.map(l => `
            <div class="mb-3 position-relative">
                <div class="fw-bold small text-dark">${l.status} <span class="text-muted fw-normal">• by ${l.updated_by} (${l.created_at})</span></div>
                ${l.remark ? `<div class="small text-secondary mt-1">${l.remark}</div>` : ''}
            </div>
        `).join('');
    } else {
        timelineDiv.innerHTML = `<div class="small text-muted">Submitted on ${data.created_at}</div>`;
    }

    const badge = document.getElementById('modalStatusBadge');
    badge.className = 'status-badge ' + (data.status === 'Pending' ? 'badge-pending' : data.status === 'In Progress' ? 'badge-in-progress' : data.status === 'Resolved' ? 'badge-resolved' : 'badge-rejected');
    badge.innerHTML = data.status;
    openModalSafe('complaintDetailModal');
}

<?php if ($autoOpenData): ?>
window.addEventListener("load", function() {
    showComplaintDetails(<?= json_encode($autoOpenData) ?>);
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>