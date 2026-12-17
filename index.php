<?php
/**
 * Public Landing Page - Product Showcase (Bootstrap 5 Utility Styling Only)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$products = [];
$sql = 'SELECT id, name, price, description, image_url FROM products ORDER BY id DESC';
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $result->free();
}

$fallbackSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='600' height='400' viewBox='0 0 600 400'%3E%3Crect width='600' height='400' fill='%23f1f3f4'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%235f6368' font-family='sans-serif' font-size='20'%3ENo Image Available%3C/text%3E%3C/svg%3E";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Catalog — ProductFlow</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
</head>
<body class="bg-body-tertiary d-flex flex-column min-vh-100">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold text-dark" href="index.php">
                <span class="badge rounded-3 bg-primary text-white px-2 py-1">PF</span>
                <span>ProductFlow</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="login.php" class="btn btn-primary rounded-pill px-4 fw-medium shadow-sm">
                    Admin Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Header -->
    <header class="py-5 border-bottom bg-white">
        <div class="container py-2">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge rounded-pill bg-primary-subtle text-primary fw-medium px-3 py-2 mb-3">
                        Curated Collection &bull; <?php echo count($products); ?> <?php echo count($products) === 1 ? 'Product' : 'Products'; ?>
                    </span>
                    <h1 class="display-5 fw-bold text-dark mb-3">
                        Discover thoughtfully crafted products.
                    </h1>
                    <p class="lead text-secondary mb-0">
                        Browse our live product catalog below. Every item is synchronized in real time with our inventory management dashboard.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="p-3 rounded-4 border bg-body-tertiary shadow-sm">
                        <label for="publicSearch" class="form-label small text-secondary fw-medium mb-2">
                            Quick Filter Catalog
                        </label>
                        <input
                            type="search"
                            id="publicSearch"
                            class="form-control form-control-lg border-0 shadow-sm rounded-3"
                            placeholder="Search products by name or keyword..."
                            aria-label="Search products"
                        >
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Product Grid -->
    <main class="container py-5 flex-grow-1">
        <?php if (empty($products)): ?>
            <div class="text-center py-5 px-4 bg-white rounded-4 border shadow-sm">
                <h2 class="h4 fw-semibold text-dark mb-2">No Products Available</h2>
                <p class="text-secondary mb-4">
                    The catalog is currently empty. Sign in to the Admin Panel to add products.
                </p>
                <a href="login.php" class="btn btn-primary rounded-pill px-4">Go to Admin Login</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="productGrid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                    $price = number_format((float) $product['price'], 2);
                    $description = htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8');
                    $rawUrl = trim((string) $product['image_url']);
                    $isLocalUpload = preg_match('/^uploads\/[a-zA-Z0-9._-]+$/', $rawUrl) === 1;
                    $isHttpUrl = preg_match('/^https?:\/\//i', $rawUrl) === 1;
                    $safeUrl = ($isLocalUpload || $isHttpUrl)
                        ? htmlspecialchars($rawUrl, ENT_QUOTES, 'UTF-8')
                        : $fallbackSvg;
                    ?>
                    <div class="col product-card-col" data-search="<?php echo strtolower($name . ' ' . $description); ?>">
                        <article class="card h-100 border shadow-sm rounded-4 overflow-hidden bg-white">
                            <div class="ratio ratio-16x9 bg-light border-bottom">
                                <img
                                    src="<?php echo $safeUrl; ?>"
                                    alt="<?php echo $name; ?>"
                                    class="w-100 h-100 object-fit-cover"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='<?php echo $fallbackSvg; ?>';"
                                >
                            </div>
                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h2 class="h5 card-title fw-semibold text-dark mb-0">
                                        <?php echo $name; ?>
                                    </h2>
                                    <span class="badge rounded-pill bg-primary-subtle text-primary fs-6 fw-semibold px-3 py-2 flex-shrink-0">
                                        $<?php echo $price; ?>
                                    </span>
                                </div>
                                <p class="card-text text-secondary small mb-0 flex-grow-1 lh-base">
                                    <?php echo $description; ?>
                                </p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="noSearchResults" class="text-center py-5 d-none">
                <p class="text-secondary mb-0">No products match your search filter.</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-top py-4 mt-auto">
        <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 text-secondary small">
            <span>&copy; <?php echo date('Y'); ?> ProductFlow. All rights reserved.</span>
            <span>Powered by PHP, MySQL &amp; Bootstrap 5</span>
        </div>
    </footer>

    <script src="js/jquery.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/app.js"></script>
</body>
</html>
<?php
$conn->close();
?>
