<?php
session_start();
include 'includes/db.php';

$sql = "SELECT products.*, users.name AS seller_name
        FROM products
        JOIN users ON products.seller_id = users.id
        ORDER BY products.created_at DESC
        LIMIT 6";
$result = $conn->query($sql);

include 'includes/header.php';
?>

<div class="hero-box mb-4">
    <h1 class="fw-bold">Online Second-Hand Marketplace</h1>
    <p class="mb-0">Buy and sell electronics, books, clothing, collectibles, and more.</p>
</div>

<div class="d-flex justify-content-end mb-4">
    <a href="cart.php" class="btn btn-outline-primary me-2">View Cart</a>
    <a href="checkout.php" class="btn btn-success">Checkout</a>
</div>

<div class="row mb-4 text-center">
    <div class="col-md-3 mb-3"><a href="products.php?category=Electronics" class="btn btn-outline-primary w-100">Electronics</a></div>
    <div class="col-md-3 mb-3"><a href="products.php?category=Books" class="btn btn-outline-primary w-100">Books</a></div>
    <div class="col-md-3 mb-3"><a href="products.php?category=Clothing" class="btn btn-outline-primary w-100">Clothing</a></div>
    <div class="col-md-3 mb-3"><a href="products.php?category=Collectibles" class="btn btn-outline-primary w-100">Collectibles</a></div>
</div>

<h3 class="mb-3">Latest Listings</h3>

<div class="row g-4">
    <?php if ($result && $result->num_rows > 0): ?>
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
                                <button class="btn btn-secondary w-100" disabled>
                                    Out of Stock
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info">No listings found.</div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>