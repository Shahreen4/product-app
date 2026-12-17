<?php
/**
 * Protected Admin Dashboard - Product CRUD Panel
 * Bootstrap 5 + DataTables Integration + Local Image Upload + Inline Add Row
 * Earthy Brown Theme
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Strict authentication gate
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Prevent browser caching of authenticated pages
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Store a one-time flash message in session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Validate text/number product fields submitted from inline Add or Edit modal.
 */
function validateProductTextFields(): array
{
    $name        = trim((string) ($_POST['name'] ?? ''));
    $priceRaw    = trim((string) ($_POST['price'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    if ($name === '' || mb_strlen($name) > 150) {
        return ['error' => 'Product name is required and must be 150 characters or fewer.'];
    }

    if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
        return ['error' => 'Please enter a valid non-negative product price.'];
    }

    if ($description === '') {
        return ['error' => 'Product description is required.'];
    }

    return [
        'name'        => $name,
        'price'       => round((float) $priceRaw, 2),
        'description' => $description,
    ];
}

/**
 * Validate and store an uploaded image file inside uploads/.
 */
function handleImageUpload(?array $file, bool $required = true): array
{
    if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['error' => 'Please select an image file to upload.'];
        }
        return ['path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Image upload failed. Please try again.'];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'Invalid uploaded file.'];
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB limit
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        return ['error' => 'Image size must be 5 MB or smaller.'];
    }

    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowedExts, true)) {
        return ['error' => 'Unsupported image type. Allowed formats: JPG, JPEG, PNG, GIF, WEBP.'];
    }

    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
        if ($finfo) {
            finfo_close($finfo);
        }
        if ($mime === false || !in_array($mime, $allowedMimes, true)) {
            return ['error' => 'Uploaded file is not a valid image.'];
        }
    } elseif (@getimagesize($file['tmp_name']) === false) {
        return ['error' => 'Uploaded file is not a valid image.'];
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['error' => 'Unable to create uploads directory.'];
    }

    $filename = str_replace('.', '', uniqid('product_', true)) . '.' . $ext;
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['error' => 'Failed to save uploaded image to uploads/.'];
    }

    return ['path' => 'uploads/' . $filename];
}

/**
 * Safely delete an old image file if it lives inside uploads/.
 */
function deleteLocalUpload(?string $relativePath): void
{
    if ($relativePath !== null && preg_match('/^uploads\/[a-zA-Z0-9._-]+$/', $relativePath) === 1) {
        $fullPath = __DIR__ . '/' . $relativePath;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

/**
 * Validate whether an image path is a safe local upload path or http(s) URL.
 */
function resolveSafeImageSrc(string $rawPath, string $fallback): string
{
    $trimmed = trim($rawPath);
    if (preg_match('/^uploads\/[a-zA-Z0-9._-]+$/', $trimmed) === 1 || preg_match('/^https?:\/\//i', $trimmed) === 1) {
        return htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8');
    }
    return $fallback;
}

// Handle POST CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        setFlash('danger', 'Security validation failed. Please try again.');
        header('Location: admin.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $data = validateProductTextFields();
        if (isset($data['error'])) {
            setFlash('danger', $data['error']);
        } else {
            $upload = handleImageUpload($_FILES['image'] ?? null, true);
            if (isset($upload['error'])) {
                setFlash('danger', $upload['error']);
            } else {
                $stmt = $conn->prepare('INSERT INTO products (name, price, description, image_url) VALUES (?, ?, ?, ?)');
                if ($stmt) {
                    $stmt->bind_param('sdss', $data['name'], $data['price'], $data['description'], $upload['path']);
                    if ($stmt->execute()) {
                        setFlash('success', 'Product added successfully.');
                    } else {
                        deleteLocalUpload($upload['path']);
                        setFlash('danger', 'Failed to add product.');
                    }
                    $stmt->close();
                } else {
                    deleteLocalUpload($upload['path']);
                    setFlash('danger', 'Database error while preparing insert statement.');
                }
            }
        }
    } elseif ($action === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $data = validateProductTextFields();

        if (!$id || $id <= 0) {
            setFlash('danger', 'Invalid product ID.');
        } elseif (isset($data['error'])) {
            setFlash('danger', $data['error']);
        } else {
            $existingImage = null;
            $findStmt = $conn->prepare('SELECT image_url FROM products WHERE id = ? LIMIT 1');
            if ($findStmt) {
                $findStmt->bind_param('i', $id);
                $findStmt->execute();
                $res = $findStmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $existingImage = $row['image_url'] ?? null;
                $findStmt->close();
            }

            if ($existingImage === null) {
                setFlash('danger', 'Product not found.');
            } else {
                $upload = handleImageUpload($_FILES['image'] ?? null, false);
                if (isset($upload['error'])) {
                    setFlash('danger', $upload['error']);
                } else {
                    $newImagePath = $upload['path'] ?? $existingImage;
                    $stmt = $conn->prepare('UPDATE products SET name = ?, price = ?, description = ?, image_url = ? WHERE id = ?');
                    if ($stmt) {
                        $stmt->bind_param('sdssi', $data['name'], $data['price'], $data['description'], $newImagePath, $id);
                        if ($stmt->execute()) {
                            if ($upload['path'] !== null && $existingImage !== $upload['path']) {
                                deleteLocalUpload($existingImage);
                            }
                            setFlash('success', 'Product updated successfully.');
                        } else {
                            if ($upload['path'] !== null) {
                                deleteLocalUpload($upload['path']);
                            }
                            setFlash('danger', 'Failed to update product.');
                        }
                        $stmt->close();
                    } else {
                        if ($upload['path'] !== null) {
                            deleteLocalUpload($upload['path']);
                        }
                        setFlash('danger', 'Database error while preparing update statement.');
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            setFlash('danger', 'Invalid product ID for deletion.');
        } else {
            $existingImage = null;
            $findStmt = $conn->prepare('SELECT image_url FROM products WHERE id = ? LIMIT 1');
            if ($findStmt) {
                $findStmt->bind_param('i', $id);
                $findStmt->execute();
                $res = $findStmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $existingImage = $row['image_url'] ?? null;
                $findStmt->close();
            }

            $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    deleteLocalUpload($existingImage);
                    setFlash('success', 'Product deleted successfully.');
                } else {
                    setFlash('danger', 'Failed to delete product.');
                }
                $stmt->close();
            } else {
                setFlash('danger', 'Database error while preparing delete statement.');
            }
        }
    }

    $conn->close();
    header('Location: admin.php');
    exit;
}

// Fetch flash message once
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Fetch all products for DataTable
$products = [];
$totalValue = 0.0;
$result = $conn->query('SELECT id, name, price, description, image_url FROM products ORDER BY id DESC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
        $totalValue += (float) $row['price'];
    }
    $result->free();
}

$productCount = count($products);
$avgPrice = $productCount > 0 ? ($totalValue / $productCount) : 0.0;
$adminUsername = htmlspecialchars((string) ($_SESSION['admin_username'] ?? 'Admin'), ENT_QUOTES, 'UTF-8');
$csrfToken = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
$fallbackSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='80' viewBox='0 0 120 80'%3E%3Crect width='120' height='80' fill='%23D0B9A7'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23714329' font-family='sans-serif' font-size='11'%3ENo Image%3C/text%3E%3C/svg%3E";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — ProductFlow</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --brown-dark: #714329;     /* Navbar, buttons, main headings */
            --brown-caramel: #B08463;  /* Hover effects, borders, accents */
            --brown-soft: #B9937B;     /* Secondary accents */
            --brown-sand: #D0B9A7;     /* Soft background & price badges */
            --brown-taupe: #B5A192;    /* Subtle borders */
        }

        /* Page Background */
        body {
            background-color: #f4ebe4 !important;
            color: #3d2415;
        }

        /* Navbar */
        .navbar {
            background-color: var(--brown-dark) !important;
            border-bottom: 3px solid var(--brown-caramel) !important;
        }
        .navbar .navbar-brand {
            color: #ffffff !important;
        }
        .navbar .badge-logo {
            background-color: var(--brown-sand) !important;
            color: var(--brown-dark) !important;
        }
        .navbar .user-badge {
            background-color: rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
        }
        .navbar .btn-view-site {
            color: #ffffff !important;
            border-color: var(--brown-sand) !important;
        }
        .navbar .btn-view-site:hover {
            background-color: var(--brown-sand) !important;
            color: var(--brown-dark) !important;
        }
        .navbar .btn-logout {
            color: #ffd4cc !important;
            border-color: #ffd4cc !important;
        }
        .navbar .btn-logout:hover {
            background-color: #dc3545 !important;
            border-color: #dc3545 !important;
            color: #ffffff !important;
        }

        /* Headings & Text */
        h1, .text-dark {
            color: var(--brown-dark) !important;
        }
        .text-primary {
            color: var(--brown-dark) !important;
        }

        /* Cards */
        .card {
            background-color: #ffffff !important;
            border: 1px solid var(--brown-taupe) !important;
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(113, 67, 41, 0.08) !important;
        }

        /* Badges */
        .badge.bg-primary-subtle,
        .badge.bg-primary {
            background-color: var(--brown-sand) !important;
            color: var(--brown-dark) !important;
        }

        /* Primary & Outline Buttons */
        .btn-primary {
            background-color: var(--brown-dark) !important;
            border-color: var(--brown-dark) !important;
            color: #ffffff !important;
        }
        .btn-primary:hover {
            background-color: var(--brown-caramel) !important;
            border-color: var(--brown-caramel) !important;
        }
        .btn-outline-primary {
            color: var(--brown-dark) !important;
            border-color: var(--brown-dark) !important;
        }
        .btn-outline-primary:hover {
            background-color: var(--brown-dark) !important;
            color: #ffffff !important;
        }

        /* Table Styling */
        .table thead th,
        .table tfoot td {
            background-color: #f7f1ec !important;
            color: var(--brown-dark) !important;
            border-color: var(--brown-sand) !important;
        }
        .table tbody tr:hover {
            background-color: #faf6f3 !important;
        }

        /* DataTables Pagination */
        .page-item.active .page-link {
            background-color: var(--brown-dark) !important;
            border-color: var(--brown-dark) !important;
            color: #ffffff !important;
        }
        .page-link {
            color: var(--brown-dark) !important;
        }
        .page-link:hover {
            background-color: var(--brown-sand) !important;
            color: var(--brown-dark) !important;
        }

        /* Form Inputs */
        .form-control:focus, .form-select:focus {
            border-color: var(--brown-caramel) !important;
            box-shadow: 0 0 0 0.2rem rgba(176, 132, 99, 0.25) !important;
        }
    </style>
</head>
<body class="min-vh-100 d-flex flex-column">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="admin.php">
                <span class="badge rounded-3 badge-logo px-2 py-1">PF</span>
                <span>ProductFlow Admin</span>
            </a>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge rounded-pill user-badge px-3 py-2 fw-normal d-none d-sm-inline-block">
                    Signed in as <strong><?php echo $adminUsername; ?></strong>
                </span>
                <a href="index.php" class="btn btn-outline-secondary btn-view-site rounded-pill px-3 btn-sm fw-medium">
                    View Public Site
                </a>
                <a href="logout.php" class="btn btn-outline-danger btn-logout rounded-pill px-3 btn-sm fw-medium">
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-md-5 flex-grow-1">
        <!-- Page Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Product Management</h1>
                <p class="text-secondary small mb-0">
                    Manage existing products below or use the inline row at the bottom of the table to add a new product.
                </p>
            </div>
        </div>

        <!-- Flash Notification -->
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card rounded-4 p-3">
                    <div class="card-body py-1">
                        <span class="text-secondary small fw-medium">Total Products</span>
                        <div class="h3 fw-bold text-dark mb-0 mt-1"><?php echo $productCount; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card rounded-4 p-3">
                    <div class="card-body py-1">
                        <span class="text-secondary small fw-medium">Average Price</span>
                        <div class="h3 fw-bold text-dark mb-0 mt-1">$<?php echo number_format($avgPrice, 2); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card rounded-4 p-3">
                    <div class="card-body py-1">
                        <span class="text-secondary small fw-medium">Catalog Sum</span>
                        <div class="h3 fw-bold text-primary mb-0 mt-1">$<?php echo number_format($totalValue, 2); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Standalone HTML5 Form Definition for the Inline Add Row -->
        <form id="inlineAddForm" method="POST" action="admin.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="create">
        </form>

        <!-- Products DataTable Card -->
        <div class="card rounded-4">
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table id="productsTable" class="table table-hover align-middle w-100">
                        <thead>
                            <tr>
                                <th scope="col" class="text-uppercase small">ID</th>
                                <th scope="col" class="text-uppercase small">Image</th>
                                <th scope="col" class="text-uppercase small">Product Name</th>
                                <th scope="col" class="text-uppercase small">Price</th>
                                <th scope="col" class="text-uppercase small">Description</th>
                                <th scope="col" class="text-uppercase small text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <?php
                                $id = (int) $product['id'];
                                $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                                $priceFormatted = number_format((float) $product['price'], 2);
                                $priceRaw = number_format((float) $product['price'], 2, '.', '');
                                $descriptionFull = htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8');
                                $descriptionPreview = htmlspecialchars(mb_strimwidth($product['description'], 0, 90, '...'), ENT_QUOTES, 'UTF-8');
                                $imageSrc = resolveSafeImageSrc((string) $product['image_url'], $fallbackSvg);
                                ?>
                                <tr>
                                    <td class="text-secondary fw-medium">#<?php echo $id; ?></td>
                                    <td>
                                        <img
                                            src="<?php echo $imageSrc; ?>"
                                            alt="<?php echo $name; ?>"
                                            width="68"
                                            height="46"
                                            class="object-fit-cover rounded-3 border bg-light"
                                            onerror="this.onerror=null;this.src='<?php echo $fallbackSvg; ?>';"
                                        >
                                    </td>
                                    <td class="fw-semibold text-dark"><?php echo $name; ?></td>
                                    <td>
                                        <span class="badge rounded-pill bg-primary-subtle text-primary fw-semibold px-3 py-2">
                                            $<?php echo $priceFormatted; ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary small"><?php echo $descriptionPreview; ?></td>
                                    <td class="text-end text-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3 me-1 edit-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editProductModal"
                                            data-id="<?php echo $id; ?>"
                                            data-name="<?php echo $name; ?>"
                                            data-price="<?php echo $priceRaw; ?>"
                                            data-description="<?php echo $descriptionFull; ?>"
                                            data-image-url="<?php echo $imageSrc; ?>"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3 delete-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteProductModal"
                                            data-id="<?php echo $id; ?>"
                                            data-name="<?php echo $name; ?>"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="border-top">
                            <tr>
                                <td class="align-middle">
                                    <span class="badge rounded-pill bg-success-subtle text-success fw-semibold">New</span>
                                </td>
                                <td class="align-middle">
                                    <input
                                        type="file"
                                        name="image"
                                        accept="image/*"
                                        form="inlineAddForm"
                                        class="form-control form-control-sm rounded-3"
                                        aria-label="Product image file"
                                        required
                                    >
                                </td>
                                <td class="align-middle">
                                    <input
                                        type="text"
                                        name="name"
                                        form="inlineAddForm"
                                        class="form-control form-control-sm rounded-3"
                                        placeholder="Product name"
                                        maxlength="150"
                                        aria-label="New product name"
                                        required
                                    >
                                </td>
                                <td class="align-middle">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="price"
                                        form="inlineAddForm"
                                        class="form-control form-control-sm rounded-3"
                                        placeholder="0.00"
                                        aria-label="New product price"
                                        required
                                    >
                                </td>
                                <td class="align-middle">
                                    <input
                                        type="text"
                                        name="description"
                                        form="inlineAddForm"
                                        class="form-control form-control-sm rounded-3"
                                        placeholder="Short description..."
                                        aria-label="New product description"
                                        required
                                    >
                                </td>
                                <td class="align-middle text-end text-nowrap">
                                    <button
                                        type="submit"
                                        form="inlineAddForm"
                                        class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold shadow-sm"
                                        title="Add Product"
                                    >
                                        &#10003; Save
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <form method="POST" action="admin.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">

                    <div class="modal-header border-bottom-0 pb-0 px-4 pt-4">
                        <h2 class="modal-title h5 fw-semibold text-dark" id="editProductModalLabel">Edit Product</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body px-4 py-3">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label small fw-medium text-dark">Product Name</label>
                            <input type="text" class="form-control rounded-3" id="edit_name" name="name" maxlength="150" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_price" class="form-label small fw-medium text-dark">Price (USD)</label>
                            <input type="number" step="0.01" min="0" class="form-control rounded-3" id="edit_price" name="price" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_image" class="form-label small fw-medium text-dark">Product Image</label>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img
                                    id="edit_image_preview"
                                    src="<?php echo $fallbackSvg; ?>"
                                    alt="Current product preview"
                                    width="72"
                                    height="48"
                                    class="object-fit-cover rounded-3 border bg-light"
                                >
                                <span class="text-secondary small">Choose a new file only if you want to replace the current image.</span>
                            </div>
                            <input type="file" class="form-control rounded-3" id="edit_image" name="image" accept="image/*">
                        </div>

                        <div class="mb-2">
                            <label for="edit_description" class="form-label small fw-medium text-dark">Description</label>
                            <textarea class="form-control rounded-3" id="edit_description" name="description" rows="3" required></textarea>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Update Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteProductModal" tabindex="-1" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow">
                <form method="POST" action="admin.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">

                    <div class="modal-header border-bottom-0 pb-0 px-4 pt-4">
                        <h2 class="modal-title h5 fw-semibold text-danger" id="deleteProductModalLabel">Delete Product</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body px-4 py-3">
                        <p class="small text-secondary mb-0">
                            Are you sure you want to delete <strong class="text-dark" id="delete_product_name"></strong>? This action cannot be undone.
                        </p>
                    </div>

                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-3">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="js/jquery.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="js/app.js"></script>
</body>
</html>
<?php
$conn->close();
?>