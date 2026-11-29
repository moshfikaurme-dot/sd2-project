<?php
require_once __DIR__ . '/config/db.php';
$loginError = "";

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
        exit();
    } elseif ($_SESSION['role'] === 'user') {
        header("Location: dashboard.php");
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login_btn'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $institutionAdmins = [
        'admin' => ['name' => 'Super Administrator', 'email' => 'admin@complaintcare.gov.bd', 'pass' => 'password123', 'inst' => null],
        'admin_nub' => ['name' => 'NUB Admin', 'email' => 'admin@nub.ac.bd', 'pass' => 'nub@2026', 'inst' => 'Northern University Bangladesh'],
        'admin_nsu' => ['name' => 'NSU Admin', 'email' => 'admin@northsouth.edu', 'pass' => 'nsu@2026', 'inst' => 'North South University'],
        'admin_diu' => ['name' => 'DIU Admin', 'email' => 'admin@daffodilvarsity.edu.bd', 'pass' => 'diu@2026', 'inst' => 'Daffodil International University'],
        'admin_du' => ['name' => 'DU Admin', 'email' => 'admin@du.ac.bd', 'pass' => 'du@2026', 'inst' => 'University of Dhaka'],
        'admin_kurmitola' => ['name' => 'Kurmitola Hospital Admin', 'email' => 'admin@kurmitola.gov.bd', 'pass' => 'kurmitola@2026', 'inst' => 'Kurmitola General Hospital'],
        'admin_bsmmu' => ['name' => 'BSMMU Hospital Admin', 'email' => 'admin@bsmmu.edu.bd', 'pass' => 'bsmmu@2026', 'inst' => 'Bangabandhu Sheikh Mujib Medical University'],
        'admin_dmch' => ['name' => 'DMCH Hospital Admin', 'email' => 'admin@dmch.gov.bd', 'pass' => 'dmch@2026', 'inst' => 'Dhaka Medical College Hospital'],
        'admin_burn' => ['name' => 'Burn Institute Admin', 'email' => 'admin@burn.gov.bd', 'pass' => 'burn@2026', 'inst' => 'Sheikh Hasina Burn Institute'],
        'admin_vnsc' => ['name' => 'Viqarunnisa Admin', 'email' => 'admin@vnsc.edu.bd', 'pass' => 'vnsc@2026', 'inst' => 'Viqarunnisa Noon School & College'],
        'admin_rajuk' => ['name' => 'Rajuk Uttara Admin', 'email' => 'admin@rajuk.edu.bd', 'pass' => 'rajuk@2026', 'inst' => 'Rajuk Uttara Model School & College'],
        'admin_govtlab' => ['name' => 'Govt Lab School Admin', 'email' => 'admin@govtlab.edu.bd', 'pass' => 'govtlab@2026', 'inst' => 'Government Laboratory High School'],
        'admin_stjoseph' => ['name' => 'Saint Joseph Admin', 'email' => 'admin@sjs.edu.bd', 'pass' => 'stjoseph@2026', 'inst' => 'Saint Joseph Higher Secondary School'],
    ];

    $lowerUser = strtolower($username);

    if (array_key_exists($lowerUser, $institutionAdmins)) {
        $adminInfo = $institutionAdmins[$lowerUser];
        if ($password === $adminInfo['pass']) {
            $idStmt = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = ?");
            $dbId = 1;
            if ($idStmt) {
                $idStmt->bind_param("s", $lowerUser);
                $idStmt->execute();
                $resRow = $idStmt->get_result()->fetch_assoc();
                if ($resRow) $dbId = $resRow['id'];
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $dbId;
            $_SESSION['user_name'] = $adminInfo['name'];
            $_SESSION['username'] = $lowerUser;
            $_SESSION['email'] = $adminInfo['email'];
            $_SESSION['role'] = 'admin';
            $_SESSION['assigned_institution'] = $adminInfo['inst'];

            header("Location: admin.php");
            exit();
        } else {
            $loginError = "<div class='alert alert-danger border-0 small'>Invalid admin password. Please try again.</div>";
        }
    } else {
        $stmt = $conn->prepare("SELECT id, name, username, email, password, role, assigned_institution FROM users WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?)");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['assigned_institution'] = !empty($user['assigned_institution']) ? trim($user['assigned_institution']) : null;

                header("Location: " . ($user['role'] === 'admin' ? "admin.php" : "dashboard.php"));
                exit();
            } else {
                $loginError = "<div class='alert alert-danger border-0 small'>Invalid password. Please try again.</div>";
            }
        } else {
            $loginError = "<div class='alert alert-danger border-0 small'>Username or email not found.</div>";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center mt-2">
    <div class="col-md-5">
        <div class="card card-custom p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="brand-badge d-inline-block fs-3 mb-2"><i class="fa-solid fa-lock"></i></div>
                <h3 class="fw-bold text-dark">Account Login</h3>
                <p class="text-muted small mb-0">Sign in as User, Institution Admin, or Super Admin</p>
            </div>
            <?= $loginError ?>
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Username or Email</label>
                    <input type="text" name="username" class="form-control py-2" placeholder="Enter username or email" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small text-secondary">Password</label>
                    <div class="input-group">
                        <input type="password" id="loginPwd" name="password" class="form-control py-2" placeholder="Enter password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('loginPwd', 'loginEye')"><i id="loginEye" class="fa-solid fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" name="login_btn" class="btn btn-brand-primary w-100 py-2">Sign In</button>
            </form>
            <div class="text-center mt-4 pt-3 border-top">
                <span class="small text-muted">Don't have an account?</span> 
                <a href="register.php" class="small fw-bold text-primary text-decoration-none">Register Now</a>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    input.type = input.type === "password" ? "text" : "password";
    icon.classList.toggle("fa-eye");
    icon.classList.toggle("fa-eye-slash");
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>