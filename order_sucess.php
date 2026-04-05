<?php
session_start();
include 'includes/header.php';

$order_id = intval($_GET['order_id'] ?? 0);
?>

<div class="container mt-5">
    <div class="card shadow-sm p-4 text-center">
        <h2 class="text-success mb-3">Order Placed Successfully!</h2>
        <p>Thank you for your purchase.</p>
        <p>Your order number is <strong>#<?php echo $order_id; ?></strong></p>
        <a href="index.php" class="btn btn-primary mt-3">Continue Shopping</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>