<?php
session_start();
include 'includes/db.php';

$category = isset($_GET['category']) ? trim($_GET['category']) : "";
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

$sql = "SELECT products.*, users.name AS seller_name
        FROM products
        JOIN users ON products.seller_id = users.id
        WHERE 1=1";

$params = [];
$types = "";

if ($category !== "") {
    $sql .= " AND products.category = ?";
    $params[] = $category;
    $types .= "s";
}

if ($search !== "") {
    $sql .= " AND (products.name LIKE ? OR products.description LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

$sql .= " ORDER BY products.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

include 'includes/header.php';
?>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Browse Products</h2>
        <div>
            <a href="cart.php" class="btn btn-outline-primary me-2">View Cart</a>
            <a href="checkout.php" class="btn btn-success">Checkout</a>
        </div>
    </div>

    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search products..."
                value="<?php echo htmlspecialchars($search); ?>"
            >
        </div>

        <div class="col-md-4">
            <select name="category" class="form-select">
                <option value="">All Categories</option>
                <option value="Electronics" <?php if ($category === "Electronics") echo "selected"; ?>>Electronics</option>
                <option value="CDs" <?php if ($category === "CDs") echo "selected"; ?>>CDs</option>
                <option value="Vinyl Records" <?php if ($category === "Vinyl Records") echo "selected"; ?>>Vinyl Records</option>
                <option value="Clothing" <?php if ($category === "Clothing") echo "selected"; ?>>Clothing</option>
                <option value="Books" <?php if ($category === "Books") echo "selected"; ?>>Books</option>
                <option value="Collectibles" <?php if ($category === "Collectibles") echo "selected"; ?>>Collectibles</option>
                <option value="Other" <?php if ($category === "Other") echo "selected"; ?>>Other</option>
            </select>
        </div>

        <div class="col-md-4">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
    </form>

    <div class="row g-4">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card product-card h-100 shadow-sm">
                        <?php if (!empty($row['image_url'])): ?>
                            <img
                                src="uploads/<?php echo htmlspecialchars($row['image_url']); ?>"
                                class="card-img-top"
                                alt="Product image"
                                style="height: 220px; object-fit: cover;"
                            >
                        <?php else: ?>
                            <div class="card-img-top d-flex align-items-center justify-content-center bg-secondary text-white" style="height: 220px;">
                                No Image
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($row['name']); ?></h5>
                            <p class="price-tag">$<?php echo number_format($row['price'], 2); ?></p>
                            <p class="mb-1"><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                            <p class="mb-1"><strong>Condition:</strong> <?php echo htmlspecialchars($row['condition_status']); ?></p>
                            <p class="mb-1"><strong>Stock:</strong> <?php echo (int)$row['stock']; ?></p>
                            <p class="text-muted small">Seller: <?php echo htmlspecialchars($row['seller_name']); ?></p>

                            <div class="mt-auto">
                                <a href="product.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary w-100 mb-2">
                                    View Details
                                </a>

                                <?php if ((int)$row['stock'] > 0): ?>
                                    <form action="cart.php" method="POST">
                                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">

                                        <div class="mb-2">
                                            <label class="form-label small">Quantity</label>
                                            <input
                                                type="number"
                                                name="quantity"
                                                value="1"
                                                min="1"
                                                max="<?php echo (int)$row['stock']; ?>"
                                                class="form-control"
                                                required
                                            >
                                        </div>

                                        <button type="submit" name="add_to_cart" class="btn btn-primary w-100">
                                            Add to Cart
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning">No products found.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>