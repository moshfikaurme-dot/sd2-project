<?php
require_once __DIR__ . '/config/db.php';
$regMsg = "";

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['register_btn'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (strlen($password) < 6) {
        $regMsg = "<div class='alert alert-danger border-0 small'>Password must be at least 6 characters long.</div>";
    } else {
        $chk = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?)");
        $chk->bind_param("ss", $username, $email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $regMsg = "<div class='alert alert-danger border-0 small'>Username or Email already exists.</div>";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, 'user')");
            $stmt->bind_param("ssss", $name, $username, $email, $hash);
            if ($stmt->execute()) {
                $regMsg = "<div class='alert alert-success border-0 small'>Registration successful! <a href='login.php' class='fw-bold'>Sign In Now</a></div>";
            } else {
                $regMsg = "<div class='alert alert-danger border-0 small'>Registration failed. Please try again.</div>";
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center mt-2">
    <div class="col-md-5">
        <div class="card card-custom p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="brand-badge d-inline-block fs-3 mb-2"><i class="fa-solid fa-user-plus"></i></div>
                <h3 class="fw-bold text-dark">Create Account</h3>
            </div>
            <?= $regMsg ?>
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
                    <input type="password" name="password" class="form-control py-2" placeholder="Enter password" required>
                </div>
                <button type="submit" name="register_btn" class="btn btn-brand-primary w-100 py-2">Register Account</button>
            </form>
            <div class="text-center mt-4 pt-3 border-top">
                <span class="small text-muted">Already registered?</span> 
                <a href="login.php" class="small fw-bold text-primary text-decoration-none">Sign In</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>