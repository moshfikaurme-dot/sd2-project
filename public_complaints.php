<?php
require_once __DIR__ . '/config/db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['upvote_cid']) && isset($_SESSION['user_id'])) {
    $cid = $_POST['upvote_cid'];
    $uid = (int)$_SESSION['user_id'];

    $chkVote = $conn->prepare("SELECT id FROM complaint_upvotes WHERE complaint_id = ? AND user_id = ?");
    $chkVote->bind_param("si", $cid, $uid);
    $chkVote->execute();
    if ($chkVote->get_result()->num_rows === 0) {
        $insVote = $conn->prepare("INSERT INTO complaint_upvotes (complaint_id, user_id) VALUES (?, ?)");
        $insVote->bind_param("si", $cid, $uid);
        if ($insVote->execute()) {
            $updVote = $conn->prepare("UPDATE complaints SET upvotes = upvotes + 1 WHERE complaint_id = ?");
            $updVote->bind_param("s", $cid);
            $updVote->execute();
        }
    }
    header("Location: public_complaints.php" . (isset($_GET['scope']) ? "?scope=" . urlencode($_GET['scope']) : ""));
    exit();
}

$records = null;
$userVotedList = [];
$isAdminUser = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$assignedInst = isset($_SESSION['assigned_institution']) ? trim($_SESSION['assigned_institution']) : null;
$scope = $_GET['scope'] ?? 'all';

// Fetch Top 3 Responsive Institutions Leaderboard
$topInsts = [];
$lbRes = $conn->query("
    SELECT 
        institution_name,
        COUNT(*) AS total_cases,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) AS resolved_cases,
        ROUND(AVG(rating), 1) AS avg_rating
    FROM complaints
    GROUP BY institution_name
    HAVING resolved_cases > 0
    ORDER BY resolved_cases DESC, avg_rating DESC
    LIMIT 3
");
if ($lbRes) {
    while ($lr = $lbRes->fetch_assoc()) {
        $topInsts[] = $lr;
    }
}

if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $vRes = $conn->query("SELECT complaint_id FROM complaint_upvotes WHERE user_id = $uid");
    if ($vRes) {
        while ($vr = $vRes->fetch_assoc()) $userVotedList[] = $vr['complaint_id'];
    }

    $sort = $_GET['sort'] ?? 'newest';
    $orderSql = "ORDER BY id DESC";
    if ($sort === 'upvotes') $orderSql = "ORDER BY upvotes DESC, id DESC";
    elseif ($sort === 'oldest') $orderSql = "ORDER BY id ASC";

    if ($scope === 'mine' && !empty($assignedInst)) {
        $stmt = $conn->prepare("SELECT * FROM complaints WHERE LOWER(TRIM(institution_name)) = LOWER(?) $orderSql");
        $stmt->bind_param("s", $assignedInst);
        $stmt->execute();
        $records = $stmt->get_result();
    } else {
        $records = $conn->query("SELECT * FROM complaints $orderSql");
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="text-center mb-4">
    <span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-2 rounded-pill mb-2">Open Registry</span>
    <h2 class="fw-bolder display-6 text-dark mt-1">Public Complaints Board</h2>
    <p class="text-secondary mx-auto" style="max-width: 650px;">
        View institutional grievance records, support community issues with upvotes, and monitor institutional responsiveness.
    </p>

    <!-- Sub-Admin Scope Filter: All Institutions vs My Institution Only -->
    <?php if ($isAdminUser && !empty($assignedInst)): ?>
        <div class="d-flex justify-content-center mt-3">
            <div class="btn-group shadow-sm" role="group">
                <a href="public_complaints.php?scope=all<?= isset($_GET['sort']) ? '&sort=' . urlencode($_GET['sort']) : '' ?>" class="btn <?= $scope === 'all' ? 'btn-brand-primary' : 'btn-outline-secondary bg-white' ?> fw-semibold px-4">
                    <i class="fa-solid fa-globe me-1"></i> All Institutions
                </a>
                <a href="public_complaints.php?scope=mine<?= isset($_GET['sort']) ? '&sort=' . urlencode($_GET['sort']) : '' ?>" class="btn <?= $scope === 'mine' ? 'btn-brand-primary' : 'btn-outline-secondary bg-white' ?> fw-semibold px-4">
                    <i class="fa-solid fa-building-columns me-1"></i> My Institution Only (<?= htmlspecialchars($assignedInst) ?>)
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Top Responsive Institutions Leaderboard -->
<?php if (!empty($topInsts)): ?>
<div class="mb-4">
    <div class="d-flex align-items-center gap-2 mb-3">
        <i class="fa-solid fa-trophy text-warning fs-5"></i>
        <h5 class="fw-bold text-dark mb-0">Top Responsive Institutions</h5>
    </div>
    <div class="row g-3">
        <?php foreach ($topInsts as $idx => $inst): ?>
            <?php $ratePct = round(($inst['resolved_cases'] / max(1, $inst['total_cases'])) * 100); ?>
            <div class="col-md-4">
                <div class="card card-custom p-3 h-100 border-start border-4 <?= $idx === 0 ? 'border-warning' : 'border-success' ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge <?= $idx === 0 ? 'bg-warning text-dark' : 'bg-success-subtle text-success' ?> fw-bold">#<?= $idx + 1 ?> Rank</span>
                        <?php if (!empty($inst['avg_rating'])): ?>
                            <span class="text-warning fw-bold small">★ <?= $inst['avg_rating'] ?> / 5.0</span>
                        <?php else: ?>
                            <span class="text-muted small">No ratings yet</span>
                        <?php endif; ?>
                    </div>
                    <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($inst['institution_name']) ?></h6>
                    <div class="small text-muted">
                        Resolved: <strong class="text-success"><?= $inst['resolved_cases'] ?></strong> / <?= $inst['total_cases'] ?> (<?= $ratePct ?>%)
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!isset($_SESSION['user_id'])): ?>
    <div class="row justify-content-center my-4">
        <div class="col-lg-7">
            <div class="card card-custom p-4 p-md-5 text-center bg-white border-primary border-opacity-25 shadow-sm">
                <div class="brand-badge d-inline-block fs-2 mb-3 mx-auto"><i class="fa-solid fa-lock"></i></div>
                <h4 class="fw-bold text-dark mb-2">Sign In Required to View Complaints</h4>
                <p class="text-muted mb-4">Please sign in to your account or register to view the public complaint registry and upvote issues.</p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="login.php" class="btn btn-brand-primary px-4 py-2"><i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Sign In to View</a>
                    <a href="register.php" class="btn btn-outline-secondary px-4 py-2 fw-semibold"><i class="fa-solid fa-user-plus me-2"></i> Create New Account</a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card card-custom p-4">
        <div class="row g-2 mb-4">
            <div class="col-md-5">
                <input type="text" id="publicSearch" class="form-control" placeholder="Search ID, Institution, or Title..." onkeyup="filterPublicTable()">
            </div>
            <div class="col-md-3">
                <select id="publicStatusFilter" class="form-select" onchange="filterPublicTable()">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" onchange="window.location.href='public_complaints.php?scope=<?= urlencode($scope) ?>&sort=' + this.value">
                    <option value="newest" <?= ($_GET['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Sort: Newest First</option>
                    <option value="upvotes" <?= ($_GET['sort'] ?? '') === 'upvotes' ? 'selected' : '' ?>>Sort: Most Supported (Upvotes)</option>
                    <option value="oldest" <?= ($_GET['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Sort: Oldest First</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="publicTable">
                <thead class="table-light">
                    <tr class="text-secondary small text-uppercase">
                        <th>Tracking ID</th>
                        <th>Category</th>
                        <th>Institution Name</th>
                        <th>Complaint Title</th>
                        <th>Status</th>
                        <th>Support</th>
                        <th>Date Lodged</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($records && $records->num_rows > 0): ?>
                        <?php while ($row = $records->fetch_assoc()): ?>
                            <?php 
                                $hasVoted = in_array($row['complaint_id'], $userVotedList);
                                $safeRow = $row;
                                if (!$isAdminUser) {
                                    unset($safeRow['evidence']);
                                }
                            ?>
                            <tr>
                                <td class="clickable-row" onclick='openPublicDetail(<?= json_encode($safeRow) ?>)'>
                                    <span class="badge bg-secondary-subtle text-secondary fw-bold py-2 px-3">#<?= htmlspecialchars($row['complaint_id']) ?></span>
                                </td>
                                <td class="clickable-row" onclick='openPublicDetail(<?= json_encode($safeRow) ?>)'><span class="badge bg-light text-dark border px-2 py-1"><?= htmlspecialchars($row['institution_type']) ?></span></td>
                                <td class="fw-semibold text-dark clickable-row" onclick='openPublicDetail(<?= json_encode($safeRow) ?>)'><?= htmlspecialchars($row['institution_name']) ?></td>
                                <td class="text-dark clickable-row" onclick='openPublicDetail(<?= json_encode($safeRow) ?>)'>
                                    <?= htmlspecialchars($row['title']) ?>
                                    <?php if (($row['priority'] ?? 'Normal') === 'Urgent'): ?><span class="badge prio-urgent ms-1">Urgent</span><?php endif; ?>
                                </td>
                                <td class="col-status clickable-row" onclick='openPublicDetail(<?= json_encode($safeRow) ?>)'>
                                    <?php 
                                        $badge = "badge-pending";
                                        if ($row['status'] === 'In Progress') $badge = "badge-in-progress";
                                        if ($row['status'] === 'Resolved') $badge = "badge-resolved";
                                        if ($row['status'] === 'Rejected') $badge = "badge-rejected";
                                    ?>
                                    <span class="status-badge <?= $badge ?>"><i class="fa-solid fa-circle fa-2xs"></i> <?= htmlspecialchars($row['status']) ?></span>
                                </td>
                                <td>
                                    <form method="POST" action="">
                                        <input type="hidden" name="upvote_cid" value="<?= $row['complaint_id'] ?>">
                                        <button type="submit" class="btn btn-sm <?= $hasVoted ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill px-3" <?= $hasVoted ? 'disabled' : '' ?>>
                                            <i class="fa-solid fa-thumbs-up me-1"></i> <?= (int)($row['upvotes'] ?? 0) ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-muted small"><i class="fa-regular fa-calendar-days me-1"></i><?= date('d M, Y', strtotime($row['created_at'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No complaints found in this view.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="publicDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">Grievance Overview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-primary px-3 py-2 fs-6" id="pubId"></span>
                        <span class="status-badge" id="pubStatus"></span>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small fw-semibold">Target Institution</label>
                        <div class="fw-bold text-dark fs-5" id="pubInstitution"></div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small fw-semibold">Subject / Title</label>
                        <div class="fw-bold text-dark" id="pubSubject"></div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small fw-semibold">Detailed Incident Report</label>
                        <div class="p-3 bg-light rounded border text-secondary" id="pubDesc" style="white-space: pre-wrap;"></div>
                    </div>
                    <div class="mb-3 d-none" id="pubRemarkBox">
                        <label class="text-primary small fw-bold"><i class="fa-solid fa-comment-dots me-1"></i> Authority Resolution Note</label>
                        <div class="p-3 bg-info bg-opacity-10 rounded border border-info text-dark" id="pubRemark"></div>
                    </div>
                    <?php if ($isAdminUser): ?>
                    <div class="mb-3 d-none" id="pubEvidenceBox">
                        <label class="text-muted small fw-semibold">Attached Evidence (Admin View Only)</label>
                        <div id="pubEvidenceContent" class="mt-1 d-flex flex-wrap gap-2"></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    const isAdminUser = <?= $isAdminUser ? 'true' : 'false' ?>;

    function parsePubEvidence(evStr) {
        if (!evStr || evStr.trim() === '') return [];
        try {
            const parsed = JSON.parse(evStr);
            return Array.isArray(parsed) ? parsed : [evStr];
        } catch (e) {
            return [evStr];
        }
    }

    function filterPublicTable() {
        const search = document.getElementById('publicSearch').value.toLowerCase();
        const status = document.getElementById('publicStatusFilter').value.toLowerCase();
        document.querySelectorAll('#publicTable tbody tr').forEach(row => {
            if (row.cells.length < 5) return;
            const matchSearch = row.innerText.toLowerCase().includes(search);
            const matchStatus = status === '' || row.querySelector('.col-status').innerText.toLowerCase().includes(status);
            row.style.display = (matchSearch && matchStatus) ? '' : 'none';
        });
    }
    function openPublicDetail(data) {
        document.getElementById('pubId').innerText = data.complaint_id;
        document.getElementById('pubInstitution').innerText = data.institution_name;
        document.getElementById('pubSubject').innerText = data.title;
        document.getElementById('pubDesc').innerText = data.description;
        const remarkBox = document.getElementById('pubRemarkBox');
        if (data.admin_remark && data.admin_remark.trim() !== '') {
            remarkBox.classList.remove('d-none');
            document.getElementById('pubRemark').innerText = data.admin_remark;
        } else { remarkBox.classList.add('d-none'); }

        if (isAdminUser) {
            const evBox = document.getElementById('pubEvidenceBox');
            const evContent = document.getElementById('pubEvidenceContent');
            const files = parsePubEvidence(data.evidence);
            if (evBox && files.length > 0) {
                evBox.classList.remove('d-none');
                evContent.innerHTML = files.map((f, idx) => {
                    const safeUrl = 'view_evidence.php?file=' + encodeURIComponent(f);
                    return f.toLowerCase().endsWith('.pdf')
                        ? `<a href="${safeUrl}" target="_blank" class="btn btn-sm btn-outline-dark">View PDF #${idx+1}</a>`
                        : `<a href="${safeUrl}" target="_blank"><img src="${safeUrl}" class="img-fluid rounded border" style="max-height: 200px;"></a>`;
                }).join('');
            } else if (evBox) { evBox.classList.add('d-none'); }
        }

        const badge = document.getElementById('pubStatus');
        badge.className = 'status-badge ' + (data.status === 'Pending' ? 'badge-pending' : data.status === 'In Progress' ? 'badge-in-progress' : data.status === 'Resolved' ? 'badge-resolved' : 'badge-rejected');
        badge.innerHTML = data.status;
        new bootstrap.Modal(document.getElementById('publicDetailModal')).show();
    }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>