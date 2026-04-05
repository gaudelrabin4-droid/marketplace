<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ADD TO CART */
if (isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if ($quantity < 1) {
        $quantity = 1;
    }

    if ($product_id <= 0) {
        die("Invalid product.");
    }

    $productCheckSql = "SELECT id, stock FROM products WHERE id = ?";
    $productCheckStmt = $conn->prepare($productCheckSql);
    $productCheckStmt->bind_param("i", $product_id);
    $productCheckStmt->execute();
    $productCheckResult = $productCheckStmt->get_result();

    if ($productCheckResult->num_rows === 0) {
        die("Product not found.");
    }

    $product = $productCheckResult->fetch_assoc();

    if ((int)$product['stock'] < 1) {
        die("This item is out of stock.");
    }

    if ($quantity > (int)$product['stock']) {
        $quantity = (int)$product['stock'];
    }

    $checkSql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $user_id, $product_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        $existing = $checkResult->fetch_assoc();
        $newQty = $existing['quantity'] + $quantity;

        if ($newQty > (int)$product['stock']) {
            $newQty = (int)$product['stock'];
        }

        $updateSql = "UPDATE cart SET quantity = ? WHERE id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("ii", $newQty, $existing['id']);
        $updateStmt->execute();
    } else {
        $insertSql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("iii", $user_id, $product_id, $quantity);
        $insertStmt->execute();
    }

    header("Location: cart.php");
    exit();
}

/* UPDATE QUANTITY */
if (isset($_POST['update_quantity'])) {
    $cart_id = intval($_POST['cart_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if ($quantity < 1) {
        $quantity = 1;
    }

    $cartCheckSql = "SELECT cart.id, cart.product_id, products.stock
                     FROM cart
                     JOIN products ON cart.product_id = products.id
                     WHERE cart.id = ? AND cart.user_id = ?";
    $cartCheckStmt = $conn->prepare($cartCheckSql);
    $cartCheckStmt->bind_param("ii", $cart_id, $user_id);
    $cartCheckStmt->execute();
    $cartCheckResult = $cartCheckStmt->get_result();

    if ($cartCheckResult->num_rows > 0) {
        $cartItem = $cartCheckResult->fetch_assoc();

        if ($quantity > (int)$cartItem['stock']) {
            $quantity = (int)$cartItem['stock'];
        }

        $updateSql = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("iii", $quantity, $cart_id, $user_id);
        $updateStmt->execute();
    }

    header("Location: cart.php");
    exit();
}

/* REMOVE FROM CART */
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);

    $deleteSql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    $deleteStmt = $conn->prepare($deleteSql);
    $deleteStmt->bind_param("ii", $cart_id, $user_id);
    $deleteStmt->execute();

    header("Location: cart.php");
    exit();
}

/* FETCH CART ITEMS */
$sql = "SELECT cart.id AS cart_id,
               cart.quantity,
               products.id AS product_id,
               products.name,
               products.price,
               products.image_url,
               products.stock
        FROM cart
        JOIN products ON cart.product_id = products.id
        WHERE cart.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;

include 'includes/header.php';
?>

<div class="container mt-4">
    <h2 class="mb-4">Shopping Cart</h2>

    <?php if ($result->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered bg-white align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th style="width: 220px;">Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php
                            $subtotal = $row['price'] * $row['quantity'];
                            $total += $subtotal;
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if (!empty($row['image_url'])): ?>
                                        <img
                                            src="uploads/<?php echo htmlspecialchars($row['image_url']); ?>"
                                            alt="<?php echo htmlspecialchars($row['name']); ?>"
                                            style="width: 70px; height: 70px; object-fit: cover; border-radius: 8px;"
                                        >
                                    <?php endif; ?>

                                    <div>
                                        <div><strong><?php echo htmlspecialchars($row['name']); ?></strong></div>
                                        <small class="text-muted">Stock: <?php echo (int)$row['stock']; ?></small>
                                    </div>
                                </div>
                            </td>

                            <td>$<?php echo number_format($row['price'], 2); ?></td>

                            <td>
                                <form action="cart.php" method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="cart_id" value="<?php echo $row['cart_id']; ?>">
                                    <input
                                        type="number"
                                        name="quantity"
                                        value="<?php echo $row['quantity']; ?>"
                                        min="1"
                                        max="<?php echo (int)$row['stock']; ?>"
                                        class="form-control form-control-sm"
                                        style="width: 90px;"
                                        required
                                    >
                                    <button type="submit" name="update_quantity" class="btn btn-sm btn-outline-secondary">
                                        Update
                                    </button>
                                </form>
                            </td>

                            <td>$<?php echo number_format($subtotal, 2); ?></td>

                            <td>
                                <a href="cart.php?remove=<?php echo $row['cart_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this item?')">
                                    Remove
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="text-end mt-3">
            <h4>Total: $<?php echo number_format($total, 2); ?></h4>
            <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
        </div>
    <?php else: ?>
        <div class="alert alert-info">Your cart is empty.</div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>