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

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

include 'includes/header.php';
?>

<h2 class="mb-4">Browse Products</h2>

<form method="GET" class="row g-3 mb-4">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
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
                        <img src="uploads/<?php echo htmlspecialchars($row['image_url']); ?>" class="card-img-top" alt="Product image">
                    <?php else: ?>
                        <div class="card-img-top d-flex align-items-center justify-content-center bg-secondary text-white">
                            No Image
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($row['name']); ?></h5>
                        <p class="price-tag">$<?php echo htmlspecialchars($row['price']); ?></p>
                        <p class="mb-1"><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                        <p class="mb-1"><strong>Condition:</strong> <?php echo htmlspecialchars($row['condition_status']); ?></p>
                        <p class="mb-1"><strong>Stock:</strong> <?php echo htmlspecialchars($row['stock']); ?></p>
                        <p class="text-muted small">Seller: <?php echo htmlspecialchars($row['seller_name']); ?></p>
                        <a href="product.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary w-100">View Details</a>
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

<?php include 'includes/footer.php'; ?>