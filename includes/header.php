<?php 
require_once __DIR__ . '/../config/db.php'; 

$unreadCount = 0;
$notifList = [];

if (isset($_SESSION['user_id'])) {
    $uidNotif = (int)$_SESSION['user_id'];
    $roleNotif = $_SESSION['role'] ?? 'user';
    $instNotif = isset($_SESSION['assigned_institution']) ? trim($_SESSION['assigned_institution']) : null;

    // Mark single notification as read when clicked
    if (isset($_GET['notif_id'])) {
        $nid = (int)$_GET['notif_id'];
        $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $nid");
    }

    // Mark all notifications as read
    if (isset($_GET['read_notifs'])) {
        if ($roleNotif === 'admin' && !empty($instNotif)) {
            $stmtR = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE is_admin_notif = 1 AND TRIM(target_institution) = ?");
            $stmtR->bind_param("s", $instNotif);
            $stmtR->execute();
        } elseif ($roleNotif === 'user') {
            $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $uidNotif AND is_admin_notif = 0");
        }
    }

    $nCheck = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($nCheck && $nCheck->num_rows > 0) {
        if ($roleNotif === 'admin') {
            // ONLY Institution-Specific Admin receives Urgent Alerts (Super Admin receives none)
            if (!empty($instNotif)) {
                $stmtC = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE is_admin_notif = 1 AND TRIM(target_institution) = ? AND is_read = 0");
                $stmtC->bind_param("s", $instNotif);
                $stmtC->execute();
                $unreadCount = $stmtC->get_result()->fetch_assoc()['c'];

                $stmtN = $conn->prepare("SELECT * FROM notifications WHERE is_admin_notif = 1 AND TRIM(target_institution) = ? ORDER BY id DESC LIMIT 7");
                $stmtN->bind_param("s", $instNotif);
                $stmtN->execute();
                $nRes = $stmtN->get_result();
                if ($nRes) {
                    while ($nr = $nRes->fetch_assoc()) $notifList[] = $nr;
                }
            }
        } else {
            // Regular User Status Notifications
            $unreadCount = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id = $uidNotif AND is_admin_notif = 0 AND is_read = 0")->fetch_assoc()['c'];
            $nRes = $conn->query("SELECT * FROM notifications WHERE user_id = $uidNotif AND is_admin_notif = 0 ORDER BY id DESC LIMIT 7");
            if ($nRes) {
                while ($nr = $nRes->fetch_assoc()) $notifList[] = $nr;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ComplaintCare - Online Complaint Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --nav-navy: #041524;
            --footer-navy: #041625;
            --footer-bottom: #020e18;
            --accent-blue: #0284c7;
            --accent-sky: #0ea5e9;
            --page-bg: #f4f7fa;
            --card-border: #e2e8f0;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--page-bg); color: #1e293b; min-height: 100vh; display: flex; flex-direction: column; }
        .navbar-custom { background-color: var(--nav-navy); border-bottom: 1px solid rgba(56, 189, 248, 0.15); box-shadow: 0 4px 20px rgba(4, 21, 36, 0.25); }
        .brand-badge { background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); color: #ffffff; border-radius: 12px; padding: 9px 13px; box-shadow: 0 4px 12px rgba(14, 165, 233, 0.35); }
        .navbar-brand span { color: #ffffff !important; letter-spacing: -0.3px; }
        .nav-link { font-weight: 500; color: #e2e8f0 !important; font-size: 0.95rem; transition: all 0.2s ease; }
        .nav-link:hover { color: #38bdf8 !important; }
        .card-custom { background: #ffffff; border: 1px solid var(--card-border); border-radius: 16px; box-shadow: 0 12px 32px -4px rgba(4, 21, 36, 0.06); }
        .hero-banner { background: linear-gradient(135deg, #041524 0%, #082846 60%, #0284c7 100%); color: #ffffff; border-radius: 20px; box-shadow: 0 20px 40px -10px rgba(4, 21, 36, 0.3); }
        .btn-brand-primary { background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff; font-weight: 600; border-radius: 8px; border: none; padding: 10px 24px; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.25); transition: all 0.2s ease; }
        .btn-brand-primary:hover { background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); color: #ffffff; transform: translateY(-1px); }
        .btn-brand-outline { border: 1px solid rgba(255, 255, 255, 0.25); color: #ffffff; font-weight: 600; border-radius: 8px; padding: 8px 18px; background: rgba(255, 255, 255, 0.04); transition: all 0.2s ease; }
        .btn-brand-outline:hover { border-color: #38bdf8; color: #38bdf8; background: rgba(56, 189, 248, 0.1); }
        .status-badge { font-weight: 700; padding: 6px 14px; border-radius: 30px; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 6px; }
        .badge-pending { background-color: #fef3c7; color: #92400e; }
        .badge-in-progress { background-color: #e0f2fe; color: #075985; }
        .badge-resolved { background-color: #dcfce7; color: #166534; }
        .badge-rejected { background-color: #fee2e2; color: #991b1b; }
        .prio-urgent { background-color: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
        .prio-high { background-color: #ffedd5; color: #c2410c; border: 1px solid #fdba74; }
        .prio-normal { background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .footer-official { background-color: var(--footer-navy); color: #cbd5e1; padding-top: 50px; border-top: 4px solid #0284c7; }
        .footer-official h5 { color: #ffffff; font-weight: 700; margin-bottom: 18px; font-size: 1.15rem; }
        .footer-official a { color: #94a3b8; text-decoration: none; transition: all 0.2s ease; font-size: 0.95rem; }
        .footer-official a:hover { color: #38bdf8; padding-left: 4px; }
        .footer-icon { color: #0ea5e9; }
        .floating-social-ribbon { position: fixed; right: 0; top: 45%; z-index: 999; display: flex; flex-direction: column; box-shadow: -3px 4px 12px rgba(0, 0, 0, 0.15); border-radius: 6px 0 0 6px; overflow: hidden; }
        .floating-social-ribbon a { width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; color: #ffffff; text-decoration: none; font-size: 19px; transition: all 0.2s ease; }
        .floating-social-ribbon a:hover { width: 48px; }
        .ribbon-fb { background-color: #1877f2; }
        .ribbon-yt { background-color: #ff0000; }
        .clickable-row { cursor: pointer; transition: background 0.15s ease-in-out; }
        .clickable-row:hover { background-color: #f1f5f9 !important; }
        .notif-item-link { display: block; text-decoration: none; transition: transform 0.15s ease, box-shadow 0.15s ease; }
        .notif-item-link:hover { transform: translateX(3px); box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .stat-card { border-radius: 14px; border: 1px solid var(--card-border); background: #ffffff; padding: 20px; box-shadow: 0 4px 15px rgba(4, 21, 36, 0.03); transition: transform 0.2s ease; }
        .stat-card:hover { transform: translateY(-3px); }
        @media print {
            .navbar-custom, .footer-official, .floating-social-ribbon, .no-print { display: none !important; }
            body { background: #fff !important; }
            .card-custom { box-shadow: none !important; border: 1px solid #ccc !important; }
        }
    </style>
</head>
<body>

<div class="floating-social-ribbon">
    <a href="https://www.facebook.com/share/1aXk9DBg3a/" target="_blank" rel="noopener noreferrer" class="ribbon-fb"><i class="fa-brands fa-facebook-f"></i></a>
    <a href="https://youtube.com/@mrbean?si=47BKp9QtjWi2mQld" target="_blank" rel="noopener noreferrer" class="ribbon-yt"><i class="fa-brands fa-youtube"></i></a>
</div>

<nav class="navbar navbar-expand-lg navbar-custom sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <span class="brand-badge"><i class="fa-solid fa-bullhorn"></i></span>
            <span class="fw-bolder fs-5">ComplaintCare</span>
        </a>
        <button class="navbar-toggler border-secondary text-white" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item"><a class="nav-link px-3" href="index.php"><i class="fa-solid fa-house me-1"></i> Home</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="public_complaints.php"><i class="fa-solid fa-globe me-1"></i> Public Complaints</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="track.php"><i class="fa-solid fa-magnifying-glass me-1"></i> Track Status</a></li>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link text-info fw-bold" href="admin.php"><i class="fa-solid fa-shield-halved me-1"></i> Admin Panel</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link text-info fw-bold" href="dashboard.php"><i class="fa-solid fa-user-check me-1"></i> My Dashboard</a></li>
                    <?php endif; ?>

                    <!-- Show Notification Bell ONLY for Regular Users or Institution-Specific Admins (Hidden for Super Admin) -->
                    <?php if ($_SESSION['role'] === 'user' || !empty($_SESSION['assigned_institution'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative px-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-bell fs-5 text-warning"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                    <?= $unreadCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="width: 340px;">
                            <li class="d-flex justify-content-between align-items-center px-2 py-1 border-bottom mb-1">
                                <span class="fw-bold small text-dark">
                                    <?= $_SESSION['role'] === 'admin' ? 'Urgent Institution Alerts' : 'Status Updates' ?>
                                </span>
                                <?php if ($unreadCount > 0): ?>
                                    <a href="?read_notifs=1" class="small text-primary text-decoration-none">Mark all read</a>
                                <?php endif; ?>
                            </li>
                            <?php if (count($notifList) > 0): ?>
                                <?php foreach ($notifList as $nf): ?>
                                    <?php 
                                        // Clicking notification opens the exact complaint directly
                                        $targetLink = ($_SESSION['role'] === 'admin') 
                                            ? "admin.php?open_cid=" . urlencode($nf['complaint_id']) . "&notif_id=" . (int)$nf['id']
                                            : "track.php?cid=" . urlencode($nf['complaint_id']) . "&notif_id=" . (int)$nf['id'];
                                    ?>
                                    <li class="mb-1">
                                        <a href="<?= $targetLink ?>" class="notif-item-link p-2 rounded small <?= $nf['is_read'] == 0 ? 'bg-danger-subtle border border-danger-subtle' : 'bg-light' ?>">
                                            <div class="text-dark fw-semibold">
                                                <?= htmlspecialchars($nf['message']) ?>
                                                <i class="fa-solid fa-arrow-up-right-from-square text-primary ms-1" style="font-size: 0.7rem;"></i>
                                            </div>
                                            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                <?= date('d M, h:i A', strtotime($nf['created_at'])) ?> • <span class="text-primary fw-semibold">Click to view</span>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="text-center text-muted small py-3">No notifications yet.</li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-brand-outline btn-sm" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Sign Out</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-lg-2"><a class="btn btn-brand-outline btn-sm" href="login.php"><i class="fa-solid fa-right-to-bracket me-1"></i> Sign In</a></li>
                    <li class="nav-item"><a class="btn btn-brand-primary btn-sm" href="register.php"><i class="fa-solid fa-user-plus me-1"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5 flex-grow-1">