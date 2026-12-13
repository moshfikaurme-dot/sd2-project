<?php
require_once 'config/db.php';
$msg = "";

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['register_btn'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "<div class='alert alert-danger border-0 small'>Please provide a valid email address.</div>";
    } elseif (strlen($password) < 6) {
        $msg = "<div class='alert alert-danger border-0 small'>Password must be at least 6 characters long.</div>";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = "<div class='alert alert-danger border-0 small'>This Username or Email is already registered.</div>";
        } else {
            $hashed_pwd = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, 'user')");
            $stmt->bind_param("ssss", $name, $username, $email, $hashed_pwd);

            if ($stmt->execute()) {
                $msg = "<div class='alert alert-success border-0 shadow-sm'>Account created successfully! You can now <a href='login.php' class='fw-bold text-decoration-none'>Sign In</a>.</div>";
            } else {
                $msg = "<div class='alert alert-danger border-0 small'>Registration failed. Please try again.</div>";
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
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <h3 class="fw-bolder text-dark mb-1">Create Account</h3>
            </div>

            <?= $msg ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Full Name</label>
                    <input type="text" name="name" class="form-control py-2" placeholder="e.g., Nisabul Haque" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Username</label>
                    <input type="text" name="username" class="form-control py-2" placeholder="e.g., nisabul24" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Email</label>
                    <input type="email" name="email" class="form-control py-2" placeholder="name@domain.com" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small text-secondary">Password (Min. 6 chars)</label>
                    <div class="input-group">
                        <input type="password" id="regPwd" name="password" class="form-control py-2" placeholder="Enter password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('regPwd', 'regEye')">
                            <i id="regEye" class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" name="register_btn" class="btn btn-brand-primary w-100 py-2">
                    Register Account
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <span class="small text-muted">Already registered?</span> 
                <a href="login.php" class="small fw-bold text-primary text-decoration-none">Sign In</a>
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