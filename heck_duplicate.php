<?php
require_once __DIR__ . '/config/db.php';
$alertMessage = "";

// Fetch Live Stats
$totalGrievances =$conn->query("SELECT COUNT(*) as c FROM complaints")->fetch_assoc()['c'];
$resolvedGrievances =$conn->query("SELECT COUNT(*) as c FROM complaints WHERE status = 'Resolved'")->fetch_assoc()['c'];
$totalInstitutions =$conn->query("SELECT COUNT(*) as c FROM institutions")->fetch_assoc()['c'];

// Load Dynamic Categories & Institutions from Database
$dynamicInsts = [];
$iRes =$conn->query("SELECT category, name FROM institutions ORDER BY category ASC, name ASC");
if ($iRes) {
    while ($ir = $iRes->fetch_assoc()) {$dynamicInsts[$ir['category']][] =$ir['name'];
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_complaint'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $uid = (int)$_SESSION['user_id'];$uname = $_SESSION['user_name'];$uemail = $_SESSION['email'];$type = $_POST['institution_type'];$inst_name = $_POST['institution_name'];$title = trim($_POST['title']);$priority = $_POST['priority'] ?? 'Normal';$description = trim($_POST['description']);$complaint_id = "CMP-" . rand(1000, 9999);
    $evidencePath = null;

    if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] === UPLOAD_ERR_OK) {$uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);$fileExt = strtolower(pathinfo($_FILES['evidence']['name'], PATHINFO_EXTENSION));$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
        if (in_array($fileExt, $allowed)) {$newFileName = $complaint_id . '_' . time() . '.' . $fileExt;
            if (move_uploaded_file($_FILES['evidence']['tmp_name'], $uploadDir .$newFileName)) {
                $evidencePath = 'uploads/' .$newFileName;
            }
        }
    }

    $stmt =$conn->prepare("INSERT INTO complaints (complaint_id, user_id, user_name, user_email, institution_type, institution_name, title, priority, description, evidence) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissssssss", $complaint_id,$uid, $uname,$uemail, $type,$inst_name, $title,$priority, $description,$evidencePath);

    if ($stmt->execute()) {
        if ($priority === 'Urgent') {$adminAlert = "🚨 URGENT Complaint ($complaint_id) lodged against $inst_name: \"$title\"";
            $aStmt =$conn->prepare("INSERT INTO notifications (user_id, target_institution, complaint_id, message, is_admin_notif) VALUES (?, ?, ?, ?, 1)");
            $aStmt->bind_param("isss", $uid, $inst_name,$complaint_id, $adminAlert);$aStmt->execute();
        }

        $alertMessage = "
        <div class='alert alert-success alert-dismissible fade show border-0 shadow-sm' role='alert'>
            <i class='fa-solid fa-circle-check me-2'></i>
            Complaint lodged successfully! Tracking ID: <strong class='text-primary fs-5'>$complaint_id</strong>
            " . ($priority === 'Urgent' ? "<span class='badge bg-danger ms-2'>Urgent Alert Sent to Admin</span>" : "") . "
            <a href='dashboard.php' class='btn btn-sm btn-success ms-3'>View in Dashboard</a>
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    } else {
        $alertMessage = "<div class='alert alert-danger border-0'>Error: " . htmlspecialchars($stmt->error) . "</div>";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner Section -->
<div class="hero-banner p-4 p-md-5 mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge bg-info text-dark fw-bold px-3 py-2 rounded-pill mb-3">
                <i class="fa-solid fa-shield-check me-1"></i> Official Digital Grievance Portal
            </span>
            <h1 class="fw-bolder display-5 mb-3">Transparent & Fast Institutional Resolution</h1>
            <p class="lead opacity-75 mb-4">
                Report service issues across registered institutions with verifiable evidence, urgency priority, and real-time tracking.
            </p>
            <div class="d-flex flex-wrap gap-3">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="btn btn-light text-primary fw-bold px-4 py-2"><i class="fa-solid fa-right-to-bracket me-2"></i> Sign In to Lodge Complaint</a>
                    <a href="register.php" class="btn btn-outline-light fw-semibold px-4 py-2"><i class="fa-solid fa-user-plus me-2"></i> Register Now</a>
                <?php else: ?>
                    <a href="#complaintFormCard" class="btn btn-light text-primary fw-bold px-4 py-2"><i class="fa-solid fa-file-signature me-2"></i> Lodge New Complaint</a>
                    <a href="public_complaints.php" class="btn btn-outline-light fw-semibold px-4 py-2"><i class="fa-solid fa-globe me-2"></i> Explore Public Board</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="row g-3">
                <div class="col-12">
                    <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15);">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-info fw-semibold">Total Grievances Lodged</div>
                                <div class="fs-2 fw-bolder"><?= $totalGrievances ?>+</div>
                            </div>
                            <i class="fa-solid fa-folder-open fs-1 text-info opacity-75"></i>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15);">
                        <div class="small text-success fw-semibold">Resolved Cases</div>
                        <div class="fs-3 fw-bolder"><?= $resolvedGrievances ?></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15);">
                        <div class="small text-warning fw-semibold">Registered Institutions</div>
                        <div class="fs-3 fw-bolder"><?= $totalInstitutions ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $alertMessage ?>

<?php if (!isset($_SESSION['user_id'])): ?>
    <div class="mb-5">
        <div class="text-center mb-4">
            <h3 class="fw-bolder text-dark">How ComplaintCare Works</h3>
            <p class="text-muted small">Three simple steps to get your institutional concern addressed</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100 text-center">
                    <div class="brand-badge d-inline-block fs-3 mx-auto mb-3"><i class="fa-solid fa-user-plus"></i></div>
                    <h5 class="fw-bold">1. Create Your Account</h5>
                    <p class="text-muted small mb-0">Register with your valid details to ensure verified and accountable grievance submission.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100 text-center">
                    <div class="brand-badge d-inline-block fs-3 mx-auto mb-3"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <h5 class="fw-bold">2. Submit with Priority & Evidence</h5>
                    <p class="text-muted small mb-0">Choose Normal or Urgent priority, select the institution, and attach photos or PDF proof.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100 text-center">
                    <div class="brand-badge d-inline-block fs-3 mx-auto mb-3"><i class="fa-solid fa-bell"></i></div>
                    <h5 class="fw-bold">3. Track & Rate Resolution</h5>
                    <p class="text-muted small mb-0">Receive live notifications when authorities respond, print receipts, and rate the resolution.</p>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row justify-content-center" id="complaintFormCard">
        <div class="col-lg-9">
            <div class="card card-custom p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-4 border-bottom gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="brand-badge fs-4"><i class="fa-solid fa-file-signature"></i></div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">Complaint Submission Form</h4>
                            <small class="text-muted">Ensure all incident facts are authentic and verifiable.</small>
                        </div>
                    </div>
                    <span class="badge bg-light text-dark border px-3 py-2">
                        <i class="fa-solid fa-user-check text-success me-1"></i> <?= htmlspecialchars($_SESSION['user_name']) ?>
                    </span>
                </div>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary"><i class="fa-solid fa-layer-group me-1 text-primary"></i> Category</label>
                            <select id="inst_type" name="institution_type" class="form-select py-2" onchange="loadInstitutions()" required>
                                <option value="">-- Choose Category --</option>
                                <?php foreach (array_keys($dynamicInsts) as$catName): ?>
                                    <option value="<?= htmlspecialchars($catName) ?>"><?= htmlspecialchars($catName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary"><i class="fa-solid fa-building-columns me-1 text-primary"></i> Target Institution Name</label>
                            <select id="inst_name" name="institution_name" class="form-select py-2" onchange="checkDuplicateComplaint()" required>
                                <option value="">-- Select Category First --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold small text-secondary"><i class="fa-solid fa-heading me-1 text-primary"></i> Complaint Subject / Title</label>
                            <input type="text" name="title" id="complaintTitleInput" class="form-control py-2" placeholder="Brief summary of the issue" onkeyup="checkDuplicateComplaint()" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small text-secondary"><i class="fa-solid fa-triangle-exclamation me-1 text-danger"></i> Urgency / Priority Level</label>
                            <select name="priority" class="form-select py-2" required>
                                <option value="Normal" selected>Normal</option>
                                <option value="High">High Priority</option>
                                <option value="Urgent">Urgent (Notifies Admin Immediately)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Live Duplicate Complaint Warning Box -->
                    <div id="duplicateAlertBox" class="alert alert-warning border-warning shadow-sm d-none mb-3">
                        <div class="fw-bold small mb-1"><i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> Similar Active Complaints Found!</div>
                        <p class="small mb-2 text-dark">এই প্রতিষ্ঠানে ইতোমধ্যে নিচের অভিযোগগুলো চালু আছে। নতুন অভিযোগ না করে চাইলে পাবলিক বোর্ডে গিয়ে সেগুলোতে <strong>Upvote</strong> দিতে পারেন:</p>
                        <ul id="duplicateList" class="small mb-0 ps-3"></ul>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-secondary"><i class="fa-solid fa-align-left me-1 text-primary"></i> Detailed Description</label>
                        <textarea name="description" rows="4" class="form-control" placeholder="Specify date, location, involved personnel, and exact incident details..." required></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-secondary"><i class="fa-solid fa-paperclip me-1 text-primary"></i> Attach Evidence / Photo (Optional - JPG, PNG, PDF)</label>
                        <input type="file" name="evidence" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf">
                    </div>

                    <div class="d-grid">
                        <button type="submit" name="submit_complaint" class="btn btn-brand-primary py-3 fs-6">
                            <i class="fa-solid fa-paper-plane me-2"></i> Submit Formal Complaint
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    const institutionDataset = <?= json_encode($dynamicInsts) ?>;
    function loadInstitutions() {
        const typeValue = document.getElementById("inst_type").value;
        const nameDropdown = document.getElementById("inst_name");
        nameDropdown.innerHTML = "<option value=''>-- Select Institution Name --</option>";
        if (institutionDataset[typeValue]) {
            institutionDataset[typeValue].forEach(function(item) {
                const opt = document.createElement("option");
                opt.value = item;
                opt.textContent = item;
                nameDropdown.appendChild(opt);
            });
        }
        checkDuplicateComplaint();
    }

    let dupTimer;
    function checkDuplicateComplaint() {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(() => {
            const inst = document.getElementById("inst_name").value;
            const title = document.getElementById("complaintTitleInput").value.trim();
            const alertBox = document.getElementById("duplicateAlertBox");
            const list = document.getElementById("duplicateList");

            if (!inst || title.length < 5) {
                alertBox.classList.add("d-none");
                return;
            }

            fetch(`check_duplicate.php?inst=${encodeURIComponent(inst)}&title=${encodeURIComponent(title)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.found && data.matches.length > 0) {
                        list.innerHTML = data.matches.map(m => 
                            `<li><strong>#${m.complaint_id}</strong>: ${m.title} <span class="badge bg-secondary">${m.status}</span> (${m.upvotes} Upvotes) - <a href="public_complaints.php" target="_blank" class="fw-bold">View & Upvote</a></li>`
                        ).join('');
                        alertBox.classList.remove("d-none");
                    } else {
                        alertBox.classList.add("d-none");
                    }
                })
                .catch(() => alertBox.classList.add("d-none"));
        }, 500);
    }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>