<?php
/**
 * Admin Login Page (Bootstrap 5 + Earthy Brown Theme)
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
    <style>
        :root {
            --brown-dark: #714329;     /* Logo, buttons, headings */
            --brown-caramel: #B08463;  /* Hover effects, focus borders */
            --brown-soft: #B9937B;     /* Secondary accents */
            --brown-sand: #D0B9A7;     /* Soft accents */
            --brown-taupe: #B5A192;    /* Card borders */
        }

        /* Soft Earthy Gradient Background */
        body {
            background: linear-gradient(135deg, #D0B9A7 0%, #f4ebe4 100%) !important;
            color: #3d2415;
        }

        /* Brand Logo */
        .brand-logo-text {
            color: var(--brown-dark) !important;
        }
        .badge-logo {
            background-color: var(--brown-dark) !important;
            color: #ffffff !important;
        }
        .text-muted-brown {
            color: #5c3a25 !important;
        }

        /* Login Card */
        .card {
            background-color: #ffffff !important;
            border: 1px solid var(--brown-taupe) !important;
            border-radius: 16px;
            box-shadow: 0 12px 28px rgba(113, 67, 41, 0.12) !important;
        }
        .card h1 {
            color: var(--brown-dark) !important;
        }
        .form-label {
            color: var(--brown-dark) !important;
        }

        /* Inputs */
        .form-control {
            border: 1px solid var(--brown-taupe);
        }
        .form-control:focus {
            border-color: var(--brown-caramel) !important;
            box-shadow: 0 0 0 0.2rem rgba(176, 132, 99, 0.25) !important;
        }

        /* Sign In Button */
        .btn-primary {
            background-color: var(--brown-dark) !important;
            border-color: var(--brown-dark) !important;
            color: #ffffff !important;
            border-radius: 50px;
            font-weight: 600 !important;
            transition: background-color 0.2s ease, transform 0.1s ease;
        }
        .btn-primary:hover {
            background-color: var(--brown-caramel) !important;
            border-color: var(--brown-caramel) !important;
            color: #ffffff !important;
        }

        /* Back Link */
        .back-link {
            color: var(--brown-dark) !important;
        }
        .back-link:hover {
            color: var(--brown-caramel) !important;
            text-decoration: underline !important;
        }
    </style>
</head>
<body class="min-vh-100 d-flex flex-column justify-content-center py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none d-inline-flex align-items-center gap-2 fw-semibold fs-4 brand-logo-text">
                        <span class="badge rounded-3 badge-logo px-2 py-1 fs-6">PF</span>
                        <span>ProductFlow</span>
                    </a>
                    <p class="text-muted-brown small mt-2 mb-0">Sign in to manage products</p>
                </div>

                <div class="card rounded-4 p-4">
                    <div class="card-body p-1">
                        <h1 class="h4 fw-semibold mb-1">Admin Sign In</h1>
                        <p class="text-muted-brown small mb-4">Enter your administrator credentials below.</p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger rounded-3 py-2 px-3 small" role="alert">
                                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="login.php" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="mb-3">
                                <label for="username" class="form-label small fw-medium">Username</label>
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
                                <label for="password" class="form-label small fw-medium">Password</label>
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

                            <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill shadow-sm">
                                Sign In
                            </button>
                        </form>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="index.php" class="text-decoration-none small back-link fw-medium">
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