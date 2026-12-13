<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$msg = "";

// 1. Delete Pending Complaint
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_complaint'])) {
    $del_id = $_POST['complaint_id'];
    
    $fStmt = $conn->prepare("SELECT evidence FROM complaints WHERE complaint_id = ? AND user_id = ? AND status = 'Pending'");
    $fStmt->bind_param("si", $del_id, $user_id);
    $fStmt->execute();
    $fRow = $fStmt->get_result()->fetch_assoc();

    $delStmt = $conn->prepare("DELETE FROM complaints WHERE complaint_id = ? AND user_id = ? AND status = 'Pending'");
    $delStmt->bind_param("si", $del_id, $user_id);
    if ($delStmt->execute() && $delStmt->affected_rows > 0) {
        if (!empty($fRow['evidence'])) {
            $oldPath = __DIR__ . '/uploads/' . basename($fRow['evidence']);
            if (file_exists($oldPath)) @unlink($oldPath);
        }
        $msg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-circle-check me-1'></i> Pending complaint <strong>$del_id</strong> deleted successfully.</div>";
    }
}

// 2. Edit Pending Complaint
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['edit_complaint_btn'])) {
    $edit_id = $_POST['edit_complaint_id'];
    $title = trim($_POST['title']);
    $priority = $_POST['priority'] ?? 'Normal';
    $description = trim($_POST['description']);

    $chkStmt = $conn->prepare("SELECT status, evidence FROM complaints WHERE complaint_id = ? AND user_id = ?");
    $chkStmt->bind_param("si", $edit_id, $user_id);
    $chkStmt->execute();
    $existing = $chkStmt->get_result()->fetch_assoc();

    if ($existing && $existing['status'] === 'Pending') {
        $evidencePath = $existing['evidence'];

        if (isset($_FILES['new_evidence']) && $_FILES['new_evidence']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileExt = strtolower(pathinfo($_FILES['new_evidence']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
            if (in_array($fileExt, $allowed)) {
                $newFileName = $edit_id . '_' . time() . '.' . $fileExt;
                if (move_uploaded_file($_FILES['new_evidence']['tmp_name'], $uploadDir . $newFileName)) {
                    if (!empty($existing['evidence'])) {
                        $oldFile = $uploadDir . basename($existing['evidence']);
                        if (file_exists($oldFile)) @unlink($oldFile);
                    }
                    $evidencePath = 'uploads/' . $newFileName;
                }
            }
        }

        $updStmt = $conn->prepare("UPDATE complaints SET title = ?, priority = ?, description = ?, evidence = ? WHERE complaint_id = ? AND user_id = ? AND status = 'Pending'");
        $updStmt->bind_param("sssssi", $title, $priority, $description, $evidencePath, $edit_id, $user_id);
        if ($updStmt->execute()) {
            $msg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-circle-check me-1'></i> Complaint <strong>$edit_id</strong> updated successfully!</div>";
        }
    } else {
        $msg = "<div class='alert alert-danger border-0 small shadow-sm'><i class='fa-solid fa-lock me-1'></i> Locked: You cannot edit a complaint once its status has changed from Pending.</div>";
    }
}

// 3. Submit Star Rating & Feedback
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['rate_complaint_btn'])) {
    $rate_id = $_POST['rate_complaint_id'];
    $rating = (int)$_POST['rating'];
    $feedback = trim($_POST['user_feedback']);

    if ($rating >= 1 && $rating <= 5) {
        $rStmt = $conn->prepare("UPDATE complaints SET rating = ?, user_feedback = ? WHERE complaint_id = ? AND user_id = ? AND status = 'Resolved'");
        $rStmt->bind_param("issi", $rating, $feedback, $rate_id, $user_id);
        if ($rStmt->execute()) {
            $msg = "<div class='alert alert-success border-0 small shadow-sm'><i class='fa-solid fa-star text-warning me-1'></i> Thank you! Your $rating-Star feedback for <strong>$rate_id</strong> has been recorded.</div>";
        }
    }
}

// Fetch user logs
$userLogs = [];
$lRes = $conn->query("SELECT cl.* FROM complaint_logs cl INNER JOIN complaints c ON cl.complaint_id = c.complaint_id WHERE c.user_id = $user_id ORDER BY cl.id ASC");
if ($lRes) {
    while ($lr = $lRes->fetch_assoc()) {
        $userLogs[$lr['complaint_id']][] = $lr;
    }
}

$stmt = $conn->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$myRecords = $stmt->get_result();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bolder text-dark mb-0">My Submitted Complaints</h3>
        <p class="text-muted small mb-0">Logged in as: <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong> (<?= htmlspecialchars($_SESSION['email']) ?>)</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="change_password.php" class="btn btn-outline-secondary fw-semibold"><i class="fa-solid fa-key me-1"></i> Change Password</a>
        <a href="public_complaints.php" class="btn btn-outline-secondary fw-semibold"><i class="fa-solid fa-globe me-1"></i> Public Registry</a>
        <a href="index.php" class="btn btn-brand-primary"><i class="fa-solid fa-plus me-1"></i> Submit New</a>
    </div>
</div>

<?= $msg ?>

<div class="card card-custom p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="text-secondary small text-uppercase">
                    <th>Tracking ID</th>
                    <th>Institution</th>
                    <th>Complaint Title</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Rating</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($myRecords->num_rows > 0): ?>
                    <?php while ($row = $myRecords->fetch_assoc()): ?>
                        <tr>
                            <td class="clickable-row" onclick='openUserDetail(<?= json_encode($row) ?>)'>
                                <span class="badge bg-secondary-subtle text-secondary fw-bold py-2 px-3">#<?= htmlspecialchars($row['complaint_id']) ?></span>
                            </td>
                            <td class="fw-semibold text-dark clickable-row" onclick='openUserDetail(<?= json_encode($row) ?>)'>
                                <?= htmlspecialchars($row['institution_name']) ?>
                                <div class="small text-muted fw-normal"><?= htmlspecialchars($row['institution_type']) ?></div>
                            </td>
                            <td class="clickable-row" onclick='openUserDetail(<?= json_encode($row) ?>)'>
                                <?= htmlspecialchars($row['title']) ?>
                                <?php if (!empty($row['is_anonymous'])): ?>
                                    <span class="badge bg-dark ms-1" title="Submitted Anonymously"><i class="fa-solid fa-user-secret"></i></span>
                                <?php endif; ?>
                                <?php if (!empty($row['evidence'])): ?>
                                    <i class="fa-solid fa-paperclip text-primary ms-1" title="Evidence Attached"></i>
                                <?php endif; ?>
                                <?php if (!empty($row['resolution_proof'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-1"><i class="fa-solid fa-file-shield"></i> Proof</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                    $p = $row['priority'] ?? 'Normal';
                                    $pClass = $p === 'Urgent' ? 'prio-urgent' : ($p === 'High' ? 'prio-high' : 'prio-normal');
                                ?>
                                <span class="badge <?= $pClass ?>"><?= $p ?></span>
                            </td>
                            <td class="clickable-row" onclick='openUserDetail(<?= json_encode($row) ?>)'>
                                <?php 
                                    $badge = "badge-pending";
                                    if ($row['status'] === 'In Progress') $badge = "badge-in-progress";
                                    if ($row['status'] === 'Resolved') $badge = "badge-resolved";
                                    if ($row['status'] === 'Rejected') $badge = "badge-rejected";
                                ?>
                                <span class="status-badge <?= $badge ?>"><i class="fa-solid fa-circle fa-2xs"></i> <?= htmlspecialchars($row['status']) ?></span>
                            </td>
                            <td>
                                <?php if (!empty($row['rating'])): ?>
                                    <span class="text-warning fw-bold small"><?= str_repeat('★', (int)$row['rating']) ?></span>
                                <?php elseif ($row['status'] === 'Resolved'): ?>
                                    <button class="btn btn-sm btn-warning fw-semibold" onclick='openRateModal("<?= $row['complaint_id'] ?>")'><i class="fa-solid fa-star me-1"></i> Rate</button>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openUserDetail(<?= json_encode($row) ?>)' title="View Details, Timeline & Proof"><i class="fa-solid fa-eye"></i></button>
                                    
                                    <?php if ($row['status'] === 'Pending'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning text-dark" onclick='openEditModal(<?= json_encode($row) ?>)' title="Edit Complaint & Evidence"><i class="fa-solid fa-pen-to-square"></i></button>
                                        <form method="POST" onsubmit="return confirm('Delete this pending complaint?');">
                                            <input type="hidden" name="complaint_id" value="<?= $row['complaint_id'] ?>">
                                            <button type="submit" name="delete_complaint" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View Modal with Activity Timeline -->
<div class="modal fade" id="userDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">My Complaint Details & Timeline</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge bg-primary px-3 py-2 fs-6" id="usrId"></span>
                    <span class="status-badge" id="usrStatus"></span>
                </div>
                <div class="mb-3">
                    <label class="text-muted small fw-semibold">Target Institution</label>
                    <div class="fw-bold text-dark fs-5" id="usrInstitution"></div>
                </div>
                <div class="mb-3">
                    <label class="text-muted small fw-semibold">Subject / Title</label>
                    <div class="fw-bold text-dark" id="usrSubject"></div>
                </div>
                <div class="mb-3">
                    <label class="text-muted small fw-semibold">Description</label>
                    <div class="p-3 bg-light rounded border text-secondary" id="usrDesc" style="white-space: pre-wrap;"></div>
                </div>
                <div class="mb-3 d-none" id="usrRemarkBox">
                    <label class="text-primary small fw-bold"><i class="fa-solid fa-comment-dots me-1"></i> Authority Remark</label>
                    <div class="p-3 bg-info bg-opacity-10 rounded border border-info text-dark" id="usrRemark"></div>
                </div>
                <div class="mb-3 d-none" id="usrProofBox">
                    <label class="text-success small fw-bold"><i class="fa-solid fa-file-shield me-1"></i> Authority Resolution Proof</label>
                    <div id="usrProofContent" class="mt-1"></div>
                </div>
                <div class="mb-3 d-none" id="usrEvidenceBox">
                    <label class="text-muted small fw-semibold">My Attached Evidence</label>
                    <div id="usrEvidenceContent" class="mt-1"></div>
                </div>

                <!-- User Activity Timeline -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-clock-rotate-left text-primary me-1"></i> Resolution Progress Timeline</h6>
                    <div id="userTimelineList" class="ps-3 border-start border-2 border-primary"></div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="usrPrintLink" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-print me-1"></i> Print / QR Receipt</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Pending Modal -->
<div class="modal fade" id="editComplaintModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i> Edit Pending Complaint</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="edit_complaint_id" id="editComplaintId">
                    <div class="alert alert-warning border-0 small py-2 mb-3">
                        <i class="fa-solid fa-circle-info me-1"></i> You can view or replace your evidence and update details only while status is <strong>Pending</strong>.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Subject / Title</label>
                        <input type="text" name="title" id="editTitle" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Priority Level</label>
                        <select name="priority" id="editPriority" class="form-select">
                            <option value="Normal">Normal</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Description</label>
                        <textarea name="description" id="editDesc" rows="4" class="form-control" required></textarea>
                    </div>
                    
                    <div class="mb-3 d-none" id="editCurrentEvBox">
                        <label class="form-label fw-semibold small text-primary">Current Attached Evidence</label>
                        <div id="editCurrentEvContent" class="p-2 bg-light rounded border"></div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Upload New Evidence to Replace / Add (Optional - JPG, PNG, PDF)</label>
                        <input type="file" name="new_evidence" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_complaint_btn" class="btn btn-brand-primary btn-sm px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Rate Modal -->
<div class="modal fade" id="rateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-star text-warning me-2"></i> Rate Resolution Quality</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <input type="hidden" name="rate_complaint_id" id="rateComplaintId">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Satisfaction Rating</label>
                        <select name="rating" class="form-select" required>
                            <option value="5">★★★★★ (5 - Very Satisfied)</option>
                            <option value="4">★★★★☆ (4 - Satisfied)</option>
                            <option value="3">★★★☆☆ (3 - Neutral)</option>
                            <option value="2">★★☆☆☆ (2 - Dissatisfied)</option>
                            <option value="1">★☆☆☆☆ (1 - Poor)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Short Feedback (Optional)</label>
                        <textarea name="user_feedback" rows="3" class="form-control" placeholder="Share your experience..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="rate_complaint_btn" class="btn btn-brand-primary btn-sm px-4">Submit Feedback</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const myTimelineLogs = <?= json_encode($userLogs) ?>;

function openEditModal(data) {
    document.getElementById('editComplaintId').value = data.complaint_id;
    document.getElementById('editTitle').value = data.title;
    document.getElementById('editPriority').value = data.priority || 'Normal';
    document.getElementById('editDesc').value = data.description;

    const editEvBox = document.getElementById('editCurrentEvBox');
    const editEvContent = document.getElementById('editCurrentEvContent');
    if (data.evidence && data.evidence.trim() !== '') {
        editEvBox.classList.remove('d-none');
        const safeUrl = 'view_evidence.php?file=' + encodeURIComponent(data.evidence);
        editEvContent.innerHTML = data.evidence.toLowerCase().endsWith('.pdf')
            ? `<a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-file-pdf text-danger me-1"></i> View Current PDF</a>`
            : `<a href="${safeUrl}" target="_blank"><img src="${safeUrl}" class="img-fluid rounded border" style="max-height: 180px;"></a>`;
    } else {
        editEvBox.classList.add('d-none');
    }

    new bootstrap.Modal(document.getElementById('editComplaintModal')).show();
}

function openRateModal(cid) {
    document.getElementById('rateComplaintId').value = cid;
    new bootstrap.Modal(document.getElementById('rateModal')).show();
}

function openUserDetail(data) {
    document.getElementById('usrId').innerText = data.complaint_id;
    document.getElementById('usrInstitution').innerText = data.institution_name;
    document.getElementById('usrSubject').innerText = data.title;
    document.getElementById('usrDesc').innerText = data.description;
    document.getElementById('usrPrintLink').href = 'track.php?cid=' + data.complaint_id;

    const remarkBox = document.getElementById('usrRemarkBox');
    if (data.admin_remark && data.admin_remark.trim() !== '') {
        remarkBox.classList.remove('d-none');
        document.getElementById('usrRemark').innerText = data.admin_remark;
    } else { remarkBox.classList.add('d-none'); }

    const proofBox = document.getElementById('usrProofBox');
    const proofContent = document.getElementById('usrProofContent');
    if (data.resolution_proof && data.resolution_proof.trim() !== '') {
        proofBox.classList.remove('d-none');
        const proofUrl = 'view_evidence.php?file=' + encodeURIComponent(data.resolution_proof);
        proofContent.innerHTML = data.resolution_proof.toLowerCase().endsWith('.pdf')
            ? `<a href="${proofUrl}" target="_blank" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-pdf me-1"></i> View Official Resolution PDF</a>`
            : `<a href="${proofUrl}" target="_blank"><img src="${proofUrl}" class="img-fluid rounded border border-success shadow-sm" style="max-height: 220px;"></a>`;
    } else { proofBox.classList.add('d-none'); }

    const evBox = document.getElementById('usrEvidenceBox');
    const evContent = document.getElementById('usrEvidenceContent');
    if (data.evidence && data.evidence.trim() !== '') {
        evBox.classList.remove('d-none');
        const safeUrl = 'view_evidence.php?file=' + encodeURIComponent(data.evidence);
        evContent.innerHTML = data.evidence.toLowerCase().endsWith('.pdf')
            ? `<a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-file-pdf text-danger me-1"></i> View Attached PDF</a>`
            : `<a href="${safeUrl}" target="_blank"><img src="${safeUrl}" class="img-fluid rounded border shadow-sm" style="max-height: 240px;"></a>
               <div class="mt-2"><a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-up-right-from-square me-1"></i> Open Full Size</a></div>`;
    } else { evBox.classList.add('d-none'); }

    // Render User Timeline
    const timelineDiv = document.getElementById('userTimelineList');
    const logs = myTimelineLogs[data.complaint_id] || [];
    if (logs.length > 0) {
        timelineDiv.innerHTML = logs.map(l => `
            <div class="mb-3">
                <div class="fw-bold small text-dark">${l.status} <span class="text-muted fw-normal">• ${l.created_at}</span></div>
                ${l.remark ? `<div class="small text-secondary mt-1">${l.remark}</div>` : ''}
            </div>
        `).join('');
    } else {
        timelineDiv.innerHTML = `<div class="small text-muted">Submitted on ${data.created_at}</div>`;
    }

    const badge = document.getElementById('usrStatus');
    badge.className = 'status-badge ' + (data.status === 'Pending' ? 'badge-pending' : data.status === 'In Progress' ? 'badge-in-progress' : data.status === 'Resolved' ? 'badge-resolved' : 'badge-rejected');
    badge.innerHTML = '<i class="fa-solid fa-circle fa-2xs"></i> ' + data.status;
    new bootstrap.Modal(document.getElementById('userDetailModal')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>