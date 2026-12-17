<?php
/**
 * Admin Login Page (Bootstrap 5 Utility Styling Only)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Redirect already authenticated admins directly to the dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: admin.php');
    exit;
}

require_once __DIR__ . '/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $usernameInput = trim((string) ($_POST['username'] ?? ''));
        $passwordInput = (string) ($_POST['password'] ?? '');

        if ($usernameInput === '' || $passwordInput === '') {
            $error = 'Please enter both username and password.';
        } else {
            $stmt = $conn->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');

            if ($stmt) {
                $stmt->bind_param('s', $usernameInput);
                $stmt->execute();
                $result = $stmt->get_result();
                $admin = $result ? $result->fetch_assoc() : null;
                $stmt->close();

                $isPasswordValid = false;
                if ($admin) {
                    if (password_verify($passwordInput, $admin['password'])) {
                        $isPasswordValid = true;
                    } elseif (hash_equals($admin['password'], $passwordInput)) {
                        $isPasswordValid = true;
                    }
                }

                if ($admin && $isPasswordValid) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    $conn->close();
                    header('Location: admin.php');
                    exit;
                }

                $error = 'Invalid username or password.';
            } else {
                $error = 'Unable to process login at this moment.';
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
    <title>Admin Login — ProductFlow</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
</head>
<body class="bg-body-tertiary min-vh-100 d-flex flex-column justify-content-center py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none d-inline-flex align-items-center gap-2 fw-semibold fs-4 text-dark">
                        <span class="badge rounded-3 bg-primary text-white px-2 py-1 fs-6">PF</span>
                        <span>ProductFlow</span>
                    </a>
                    <p class="text-secondary small mt-2 mb-0">Sign in to manage products</p>
                </div>

                <div class="card border rounded-4 shadow-sm p-4 bg-white">
                    <div class="card-body p-1">
                        <h1 class="h4 fw-semibold text-dark mb-1">Admin Sign In</h1>
                        <p class="text-secondary small mb-4">Enter your administrator credentials below.</p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger rounded-3 py-2 px-3 small" role="alert">
                                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="login.php" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="mb-3">
                                <label for="username" class="form-label small fw-medium text-dark">Username</label>
                                <input
                                    type="text"
                                    class="form-control form-control-lg rounded-3"
                                    id="username"
                                    name="username"
                                    value="<?php echo htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="admin"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label small fw-medium text-dark">Password</label>
                                <input
                                    type="password"
                                    class="form-control form-control-lg rounded-3"
                                    id="password"
                                    name="password"
                                    placeholder="Enter password"
                                    autocomplete="current-password"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-medium shadow-sm">
                                Sign In
                            </button>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="index.php" class="text-decoration-none small text-secondary fw-medium">
                        &larr; Back to Public Storefront
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="js/jquery.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
$conn->close();
?>
