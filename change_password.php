<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['change_pwd_btn'])) {
    $uid = (int)$_SESSION['user_id'];
    $newPwd = $_POST['new_password'];
    $confPwd = $_POST['confirm_password'];

    if (strlen($newPwd) < 6) {
        $msg = "<div class='alert alert-danger border-0 small'>New password must be at least 6 characters.</div>";
    } elseif ($newPwd !== $confPwd) {
        $msg = "<div class='alert alert-danger border-0 small'>Passwords do not match.</div>";
    } else {
        $hash = password_hash($newPwd, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $uid);
        if ($stmt->execute()) {
            $msg = "<div class='alert alert-success border-0 small'>Password updated successfully!</div>";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card card-custom p-4 p-md-5">
            <h4 class="fw-bold text-dark mb-3">Change Password</h4>
            <?= $msg ?>
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="change_pwd_btn" class="btn btn-brand-primary w-100">Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>