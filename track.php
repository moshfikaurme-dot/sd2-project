<?php
require_once __DIR__ . '/config/db.php';
$complaint = null;
$searchError = "";
$cid = trim($_GET['cid'] ?? '');

if (!empty($cid)) {
    $stmt = $conn->prepare("SELECT * FROM complaints WHERE LOWER(complaint_id) = LOWER(?)");
    $stmt->bind_param("s", $cid);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 1) {
        $complaint = $res->fetch_assoc();
    } else {
        $searchError = "<div class='alert alert-danger border-0 small'>No complaint found with Tracking ID: <strong>" . htmlspecialchars($cid) . "</strong></div>";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-custom p-4 p-md-5 mb-4 no-print">
            <h3 class="fw-bold text-dark mb-2">Track Grievance Status</h3>
            <p class="text-muted small mb-3">Enter your Tracking ID (e.g., CMP-4750) to check live progress and click the result card to view full details.</p>
            <form method="GET" action="" class="d-flex gap-2">
                <input type="text" name="cid" class="form-control py-2" placeholder="Enter Tracking ID..." value="<?= htmlspecialchars($cid) ?>" required>
                <button type="submit" class="btn btn-brand-primary px-4">Search</button>
            </form>
        </div>

        <?= $searchError ?>

        <?php if ($complaint): ?>
            <div class="card card-custom p-4 p-md-5 clickable-row border-primary border-opacity-25" data-bs-toggle="modal" data-bs-target="#trackDetailModal" title="Click to view full complaint details">
                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-dark px-3 py-2 fs-6"><?= htmlspecialchars($complaint['complaint_id']) ?></span>
                        <?php 
                            $p = $complaint['priority'] ?? 'Normal';
                            $pClass = $p === 'Urgent' ? 'prio-urgent' : ($p === 'High' ? 'prio-high' : 'prio-normal');
                        ?>
                        <span class="badge <?= $pClass ?>"><?= htmlspecialchars($p) ?></span>
                    </div>
                    <?php 
                        $badge = "badge-pending";
                        if ($complaint['status'] === 'In Progress') $badge = "badge-in-progress";
                        if ($complaint['status'] === 'Resolved') $badge = "badge-resolved";
                        if ($complaint['status'] === 'Rejected') $badge = "badge-rejected";
                    ?>
                    <span class="status-badge <?= $badge ?>"><i class="fa-solid fa-circle fa-2xs"></i> <?= htmlspecialchars($complaint['status']) ?></span>
                </div>

                <div class="mb-3">
                    <small class="text-muted fw-semibold d-block">Target Institution:</small>
                    <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($complaint['institution_name']) ?> (<?= htmlspecialchars($complaint['institution_type']) ?>)</h5>
                </div>

                <div class="mb-3">
                    <small class="text-muted fw-semibold d-block">Complaint Title:</small>
                    <div class="fw-bold text-dark fs-5"><?= htmlspecialchars($complaint['title']) ?></div>
                </div>

                <div class="mb-4">
                    <small class="text-muted fw-semibold d-block mb-1">Incident Description:</small>
                    <div class="p-3 bg-light rounded border text-secondary"><?= nl2br(htmlspecialchars($complaint['description'])) ?></div>
                </div>

                <?php if (!empty($complaint['admin_remark'])): ?>
                    <div class="mb-4">
                        <small class="text-primary fw-bold d-block mb-1"><i class="fa-solid fa-comment-dots me-1"></i> Authority Resolution Note:</small>
                        <div class="p-3 bg-info bg-opacity-10 rounded border border-info text-dark"><?= htmlspecialchars($complaint['admin_remark']) ?></div>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 border-top gap-2">
                    <small class="text-muted">
                        <i class="fa-regular fa-clock me-1"></i> Submitted On: <?= date('F d, Y - h:i A', strtotime($complaint['created_at'])) ?>
                    </small>
                    <div class="d-flex gap-2 no-print" onclick="event.stopPropagation();">
                        <button type="button" class="btn btn-sm btn-brand-primary" data-bs-toggle="modal" data-bs-target="#trackDetailModal">
                            <i class="fa-solid fa-expand me-1"></i> Full View
                        </button>
                        <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm">
                            <i class="fa-solid fa-print me-1"></i> Print / Save PDF
                        </button>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="trackDetailModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-dark text-white">
                            <h5 class="modal-title fw-bold">Full Grievance Record — <?= htmlspecialchars($complaint['complaint_id']) ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-primary px-3 py-2 fs-6"><?= htmlspecialchars($complaint['complaint_id']) ?></span>
                                <span class="status-badge <?= $badge ?>"><?= htmlspecialchars($complaint['status']) ?></span>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="text-muted small fw-semibold">Target Institution</label>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($complaint['institution_name']) ?></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small fw-semibold">Category & Priority</label>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($complaint['institution_type']) ?> • <span class="text-danger"><?= htmlspecialchars($complaint['priority'] ?? 'Normal') ?></span></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small fw-semibold">Date Lodged</label>
                                    <div class="text-dark"><?= date('F d, Y - h:i A', strtotime($complaint['created_at'])) ?></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="text-muted small fw-semibold">Community Support</label>
                                    <div class="text-dark"><i class="fa-solid fa-thumbs-up text-primary me-1"></i> <?= (int)($complaint['upvotes'] ?? 0) ?> Upvotes</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="text-muted small fw-semibold">Complaint Subject</label>
                                <div class="fw-bold text-dark fs-5"><?= htmlspecialchars($complaint['title']) ?></div>
                            </div>

                            <div class="mb-3">
                                <label class="text-muted small fw-semibold">Full Incident Report</label>
                                <div class="p-3 bg-light rounded border text-secondary" style="white-space: pre-wrap;"><?= htmlspecialchars($complaint['description']) ?></div>
                            </div>

                            <?php if (!empty($complaint['admin_remark'])): ?>
                                <div class="mb-3">
                                    <label class="text-primary small fw-bold"><i class="fa-solid fa-comment-dots me-1"></i> Authority Resolution Remark</label>
                                    <div class="p-3 bg-info bg-opacity-10 rounded border border-info text-dark"><?= htmlspecialchars($complaint['admin_remark']) ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && !empty($complaint['evidence'])): ?>
                                <div class="mb-3">
                                    <label class="text-muted small fw-semibold">Attached Evidence (Admin Only View)</label>
                                    <div class="mt-1">
                                        <?php $safeUrl = 'view_evidence.php?file=' . urlencode($complaint['evidence']); ?>
                                        <?php if (strtolower(pathinfo($complaint['evidence'], PATHINFO_EXTENSION)) === 'pdf'): ?>
                                            <a href="<?= $safeUrl ?>" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-file-pdf text-danger me-1"></i> Open Attached PDF</a>
                                        <?php else: ?>
                                            <a href="<?= $safeUrl ?>" target="_blank"><img src="<?= $safeUrl ?>" class="img-fluid rounded border" style="max-height: 240px;"></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-print me-1"></i> Print Receipt</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>