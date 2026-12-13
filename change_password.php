<?php
require_once 'config/db.php';
$msg = "";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['change_pwd_btn'])) {
    $current_pwd = $_POST['current_password'];
    $new_pwd = $_POST['new_password'];
    $confirm_pwd = $_POST['confirm_password'];

    if (strlen($new_pwd) < 6) {
        $msg = "<div class='alert alert-danger border-0 small'>New password must be at least 6 characters long!</div>";
    } elseif ($new_pwd !== $confirm_pwd) {
        $msg = "<div class='alert alert-danger border-0 small'>New password and Confirm password do not match!</div>";
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($current_pwd, $user['password'])) {
                $new_hash = password_hash($new_pwd, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $new_hash, $user_id);

                if ($update->execute()) {
                    $msg = "<div class='alert alert-success border-0 small'>Your password has been changed successfully!</div>";
                } else {
                    $msg = "<div class='alert alert-danger border-0 small'>Update failed. Try again.</div>";
                }
            } else {
                $msg = "<div class='alert alert-danger border-0 small'>Current password is incorrect!</div>";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center mt-2">
    <div class="col-lg-5 col-md-7">
        <div class="card card-custom p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="brand-badge d-inline-block fs-3 mb-2">
                    <i class="fa-solid fa-key"></i>
                </div>
                <h3 class="fw-bolder text-dark mb-1">Change Password</h3>
                <p class="text-muted small">Update your account login password securely</p>
            </div>

            <?= $msg ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Current Password</label>
                    <div class="input-group">
                        <input type="password" id="curPwd" name="current_password" class="form-control py-2" placeholder="Enter current password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('curPwd', 'curEye')">
                            <i id="curEye" class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">New Password</label>
                    <div class="input-group">
                        <input type="password" id="newPwd" name="new_password" class="form-control py-2" placeholder="Enter new password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('newPwd', 'newEye')">
                            <i id="newEye" class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small text-secondary">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password" id="conPwd" name="confirm_password" class="form-control py-2" placeholder="Re-type new password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('conPwd', 'conEye')">
                            <i id="conEye" class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" name="change_pwd_btn" class="btn btn-brand-primary w-100 py-2">
                    Update Password
                </button>
            </form>

            <div class="text-center mt-4 pt-2 border-top">
                <a href="dashboard.php" class="small fw-bold text-secondary text-decoration-none">&larr; Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>