<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();

include 'includes/header.php';
?>

<h2 class="mb-4">My Orders</h2>

<?php if ($orders->num_rows > 0): ?>
    <?php while ($order = $orders->fetch_assoc()): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5>Order #<?php echo $order['id']; ?></h5>
                <p class="mb-1"><strong>Date:</strong> <?php echo $order['order_date']; ?></p>
                <p class="mb-1"><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
                <p class="mb-3"><strong>Total:</strong> $<?php echo number_format($order['total_price'], 2); ?></p>

                <?php
                $itemSql = "SELECT order_items.quantity, order_items.price, products.name
                            FROM order_items
                            JOIN products ON order_items.product_id = products.id
                            WHERE order_items.order_id = ?";
                $itemStmt = $conn->prepare($itemSql);
                $itemStmt->bind_param("i", $order['id']);
                $itemStmt->execute();
                $items = $itemStmt->get_result();
                ?>

                <ul class="list-group">
                    <?php while ($item = $items->fetch_assoc()): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                            <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="alert alert-info">You have no orders yet.</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>