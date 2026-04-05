<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// Fetch cart items
$sql = "SELECT cart.id AS cart_id, cart.quantity, products.id AS product_id, products.name, products.price, products.stock
        FROM cart
        JOIN products ON cart.product_id = products.id
        WHERE cart.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cartItems = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $total += $row['subtotal'];
    $cartItems[] = $row;
}

if (empty($cartItems)) {
    include 'includes/header.php';
    echo '<div class="alert alert-info mt-4">Your cart is empty.</div>';
    include 'includes/footer.php';
    exit();
}

// Process order
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $card_name = trim($_POST['card_name'] ?? '');
    $card_number = trim($_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');

    if (
        $full_name === "" || $email === "" || $address === "" || $city === "" ||
        $postal_code === "" || $card_name === "" || $card_number === "" ||
        $expiry === "" || $cvv === ""
    ) {
        $message = "<div class='alert alert-danger'>Please fill in all checkout fields.</div>";
    } else {
        // Create orders table if needed
        $conn->query("CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            address VARCHAR(255) NOT NULL,
            city VARCHAR(100) NOT NULL,
            postal_code VARCHAR(20) NOT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        // Create order_items table if needed
        $conn->query("CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )");

        $orderSql = "INSERT INTO orders (user_id, full_name, email, address, city, postal_code, total_amount)
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
        $orderStmt = $conn->prepare($orderSql);
        $orderStmt->bind_param("isssssd", $user_id, $full_name, $email, $address, $city, $postal_code, $total);

        if ($orderStmt->execute()) {
            $order_id = $conn->insert_id;

            foreach ($cartItems as $item) {
                $itemSql = "INSERT INTO order_items (order_id, product_id, quantity, price)
                            VALUES (?, ?, ?, ?)";
                $itemStmt = $conn->prepare($itemSql);
                $itemStmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $itemStmt->execute();

                // Reduce stock
                $newStock = $item['stock'] - $item['quantity'];
                if ($newStock < 0) {
                    $newStock = 0;
                }

                $stockStmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $stockStmt->bind_param("ii", $newStock, $item['product_id']);
                $stockStmt->execute();
            }

            // Clear cart
            $clearStmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $clearStmt->bind_param("i", $user_id);
            $clearStmt->execute();

            header("Location: order_success.php?order_id=" . $order_id);
            exit();
        } else {
            $message = "<div class='alert alert-danger'>Checkout failed. Please try again.</div>";
        }
    }
}

include 'includes/header.php';
?>

<div class="container mt-4 mb-5">
    <h2 class="mb-4">Checkout</h2>

    <?php echo $message; ?>

    <div class="row">
        <div class="col-lg-7">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h4 class="mb-3">Billing & Shipping Information</h4>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Street Address</label>
                            <input type="text" name="address" class="form-control" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Postal Code</label>
                                <input type="text" name="postal_code" class="form-control" required>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h4 class="mb-3">Card Information</h4>

                        <div class="mb-3">
                            <label class="form-label">Name on Card</label>
                            <input type="text" name="card_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Card Number</label>
                            <input type="text" name="card_number" class="form-control" maxlength="19" placeholder="1234 5678 9012 3456" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Expiry Date</label>
                                <input type="text" name="expiry" class="form-control" placeholder="MM/YY" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">CVV</label>
                                <input type="password" name="cvv" class="form-control" maxlength="4" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Place Order</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3">Order Summary</h4>

                    <?php foreach ($cartItems as $item): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <div>
                                <?php echo htmlspecialchars($item['name']); ?>
                                <small class="text-muted d-block">Qty: <?php echo $item['quantity']; ?></small>
                            </div>
                            <div>
                                $<?php echo number_format($item['subtotal'], 2); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Total</strong>
                        <strong>$<?php echo number_format($total, 2); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>