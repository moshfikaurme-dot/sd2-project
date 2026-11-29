<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$assignedInst = isset($_SESSION['assigned_institution']) ? trim($_SESSION['assigned_institution']) : null;
$updateMsg = "";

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

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {
    $cid = $_POST['complaint_id'];
    $status = $_POST['status'];
    $remark = trim($_POST['admin_remark']);

    $ownerStmt = $conn->prepare("SELECT user_id, institution_name FROM complaints WHERE complaint_id = ?");
    $ownerStmt->bind_param("s", $cid);
    $ownerStmt->execute();
    $ownerRow = $ownerStmt->get_result()->fetch_assoc();

    $isAuthorized = empty($assignedInst) || ($ownerRow && strcasecmp(trim($ownerRow['institution_name']), $assignedInst) === 0);

    if ($ownerRow && $isAuthorized) {
        $stmt = $conn->prepare("UPDATE complaints SET status = ?, admin_remark = ? WHERE complaint_id = ?");
        $stmt->bind_param("sss", $status, $remark, $cid);
        if ($stmt->execute()) {
            $notifMsg = "Your complaint ($cid) status is now '$status'." . (!empty($remark) ? " Note: $remark" : "");
            $nStmt = $conn->prepare("INSERT INTO notifications (user_id, target_institution, complaint_id, message, is_admin_notif) VALUES (?, ?, ?, ?, 0)");
            $nStmt->bind_param("isss", $ownerRow['user_id'], $ownerRow['institution_name'], $cid, $notifMsg);
            $nStmt->execute();

            $updateMsg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-circle-check me-1'></i> Complaint <strong>$cid</strong> updated & user notified!</div>";
        }
    } else {
        $updateMsg = "<div class='alert alert-danger border-0 small shadow-sm'><i class='fa-solid fa-ban me-1'></i> Access Denied: You can only modify complaints for your institution.</div>";
    }
}

$autoOpenData = null;
if (!empty($_GET['open_cid'])) {
    $openCid = trim($_GET['open_cid']);
    $oStmt = $conn->prepare("SELECT * FROM complaints WHERE complaint_id = ?");
    $oStmt->bind_param("s", $openCid);
    $oStmt->execute();
    $autoOpenData = $oStmt->get_result()->fetch_assoc();
}

$existingCats = [];
$cRes = $conn->query("SELECT DISTINCT category FROM institutions ORDER BY category ASC");
if ($cRes) {
    while ($cr = $cRes->fetch_assoc()) $existingCats[] = $cr['category'];
}

$filter = $_GET['type'] ?? '';
$scope = $_GET['scope'] ?? 'all';

if ($scope === 'mine' && !empty($assignedInst)) {
    $stmtTotal = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE TRIM(institution_name) = ?");
    $stmtTotal->bind_param("s", $assignedInst); $stmtTotal->execute();
    $totalCount = $stmtTotal->get_result()->fetch_assoc()['c'];

    $stmtPend = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE TRIM(institution_name) = ? AND status='Pending'");
    $stmtPend->bind_param("s", $assignedInst); $stmtPend->execute();
    $pendingCount = $stmtPend->get_result()->fetch_assoc()['c'];

    $stmtProg = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE TRIM(institution_name) = ? AND status='In Progress'");
    $stmtProg->bind_param("s", $assignedInst); $stmtProg->execute();
    $progressCount = $stmtProg->get_result()->fetch_assoc()['c'];

    $stmtRes = $conn->prepare("SELECT COUNT(*) as c FROM complaints WHERE TRIM(institution_name) = ? AND status IN ('Resolved', 'Rejected')");
    $stmtRes->bind_param("s", $assignedInst); $stmtRes->execute();
    $resolvedCount = $stmtRes->get_result()->fetch_assoc()['c'];

    $stmt = $conn->prepare("SELECT * FROM complaints WHERE TRIM(institution_name) = ? ORDER BY FIELD(priority, 'Urgent', 'High', 'Normal'), id DESC");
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
        <a href="export_csv.php" class="btn btn-sm btn-success fw-semibold"><i class="fa-solid fa-file-excel me-1"></i> Export CSV</a>
        <?php if (empty($assignedInst)): ?>
            <button type="button" class="btn btn-sm btn-dark fw-semibold" onclick="openModalSafe('addInstModal')">
                <i class="fa-solid fa-plus me-1"></i> Add Category / Institution
            </button>
        <?php else: ?>
            <div class="btn-group btn-group-sm">
                <a href="admin.php?scope=all" class="btn <?= $scope === 'all' ? 'btn-brand-primary' : 'btn-outline-secondary' ?>">All Institutions</a>
                <a href="admin.php?scope=mine" class="btn <?= $scope === 'mine' ? 'btn-brand-primary' : 'btn-outline-secondary' ?>">My Institution Only</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $updateMsg ?>

<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-lg-8">
        <div class="row g-3 h-100">
            <div class="col-6">
                <div class="stat-card border-start border-4 border-primary h-100">
                    <div class="text-muted small fw-semibold"><?= ($scope === 'mine' && !empty($assignedInst)) ? 'My Institution Total' : 'Total Complaints' ?></div>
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
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="adminTable">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Complainant</th>
                    <th>Target Institution</th>
                    <th>Subject & Priority</th>
                    <th>Status & Rating</th>
                    <th width="290">Action & Remark</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $records->fetch_assoc()): ?>
                <?php $canEdit = empty($assignedInst) || (strcasecmp(trim($row['institution_name']), $assignedInst) === 0); ?>
                <tr class="<?= $canEdit ? '' : 'bg-light bg-opacity-50' ?>">
                    <td><button type="button" class="btn btn-link p-0 fw-bold text-decoration-none text-primary" onclick='showComplaintDetails(<?= json_encode($row) ?>)'><?= htmlspecialchars($row['complaint_id']) ?></button></td>
                    <td onclick='showComplaintDetails(<?= json_encode($row) ?>)' style="cursor:pointer;">
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($row['user_name']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($row['user_email']) ?></small>
                    </td>
                    <td onclick='showComplaintDetails(<?= json_encode($row) ?>)' style="cursor:pointer;">
                        <div class="fw-semibold text-dark"><?= htmlspecialchars($row['institution_name']) ?></div>
                        <small class="badge bg-light text-secondary border"><?= htmlspecialchars($row['institution_type']) ?></small>
                    </td>
                    <td onclick='showComplaintDetails(<?= json_encode($row) ?>)' style="cursor:pointer;">
                        <div><?= htmlspecialchars($row['title']) ?></div>
                        <?php 
                            $p = $row['priority'] ?? 'Normal';
                            $pClass = $p === 'Urgent' ? 'prio-urgent' : ($p === 'High' ? 'prio-high' : 'prio-normal');
                        ?>
                        <span class="badge <?= $pClass ?> mt-1"><?= $p ?></span>
                    </td>
                    <td>
                        <?php 
                            $badge = "badge-pending";
                            if ($row['status'] === 'In Progress') $badge = "badge-in-progress";
                            if ($row['status'] === 'Resolved') $badge = "badge-resolved";
                            if ($row['status'] === 'Rejected') $badge = "badge-rejected";
                        ?>
                        <span class="status-badge <?= $badge ?>"><i class="fa-solid fa-circle fa-2xs"></i> <?= htmlspecialchars($row['status']) ?></span>
                        <?php if (!empty($row['rating'])): ?>
                            <div class="text-warning small mt-1"><?= str_repeat('★', (int)$row['rating']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($canEdit): ?>
                            <form method="POST" action="" class="d-flex flex-column gap-1">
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
                                <input type="text" name="admin_remark" class="form-control form-control-sm" placeholder="Add resolution note..." value="<?= htmlspecialchars($row['admin_remark'] ?? '') ?>">
                            </form>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary border py-2 px-2"><i class="fa-solid fa-lock me-1"></i> View Only</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Super Admin: Add Category / Institution + Dedicated Admin Modal -->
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

<!-- Detail Modal -->
<div class="modal fade" id="complaintDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Complaint Details</h5>
                <button type="button" class="btn-close btn-close-white" onclick="closeModalSafe('complaintDetailModal')" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge bg-primary px-3 py-2 fs-6" id="modalId"></span>
                    <span class="status-badge" id="modalStatusBadge"></span>
                </div>
                <p><strong>Complainant:</strong> <span id="modalName"></span> (<span id="modalEmail"></span>)</p>
                <p><strong>Institution:</strong> <span id="modalInstitution"></span> (<span id="modalCategory"></span>)</p>
                <p><strong>Subject:</strong> <span id="modalSubject"></span></p>
                <div class="p-3 bg-light rounded border text-secondary mb-3" id="modalDesc" style="white-space: pre-wrap;"></div>
                <div class="mb-3 d-none" id="adminEvidenceBox">
                    <label class="text-muted small fw-semibold">Attached Evidence</label>
                    <div id="adminEvidenceContent" class="mt-1"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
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
    document.getElementById('modalName').innerText = data.user_name;
    document.getElementById('modalEmail').innerText = data.user_email;
    document.getElementById('modalInstitution').innerText = data.institution_name;
    document.getElementById('modalCategory').innerText = data.institution_type;
    document.getElementById('modalSubject').innerText = data.title;
    document.getElementById('modalDesc').innerText = data.description;
    const evBox = document.getElementById('adminEvidenceBox');
    const evContent = document.getElementById('adminEvidenceContent');
    if (data.evidence && data.evidence.trim() !== '') {
        evBox.classList.remove('d-none');
        const safeUrl = 'view_evidence.php?file=' + encodeURIComponent(data.evidence);
        evContent.innerHTML = data.evidence.toLowerCase().endsWith('.pdf')
            ? `<a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-dark">Open Attached PDF</a>`
            : `<a href="${safeUrl}" target="_blank"><img src="${safeUrl}" class="img-fluid rounded border" style="max-height: 240px;"></a>`;
    } else { evBox.classList.add('d-none'); }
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