<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$sql = "SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

include 'includes/header.php';
?>

<h2 class="mb-4">My Listings</h2>

<div class="row g-4">
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card product-card h-100">
                    <?php if (!empty($row['image_url'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($row['image_url']); ?>" class="card-img-top" alt="Product image">
                    <?php else: ?>
                        <div class="card-img-top d-flex align-items-center justify-content-center bg-secondary text-white">
                            No Image
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h5><?php echo htmlspecialchars($row['name']); ?></h5>
                        <p class="price-tag">$<?php echo htmlspecialchars($row['price']); ?></p>
                        <p><strong>Category:</strong> <?php echo htmlspecialchars($row['category']); ?></p>
                        <p><strong>Condition:</strong> <?php echo htmlspecialchars($row['condition_status']); ?></p>
                        <p><strong>Stock:</strong> <?php echo htmlspecialchars($row['stock']); ?></p>

                        <div class="d-flex gap-2">
                            <a href="product.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm w-100">View</a>
                            <a href="delete_listing.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Delete this listing?')">Delete</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info">You have not posted any listings yet.</div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>