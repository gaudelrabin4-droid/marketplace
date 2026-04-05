<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $condition_status = trim($_POST['condition_status'] ?? '');
    $stock = intval($_POST['stock'] ?? 1);

    $imageName = "";

    // Image upload
    if (!empty($_FILES['image']['name'])) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $fileType = $_FILES['image']['type'];

        if (in_array($fileType, $allowedTypes)) {
            $imageName = time() . "_" . basename($_FILES['image']['name']);
            $uploadDir = __DIR__ . "/uploads/";
            $target = $uploadDir . $imageName;

            // Create uploads folder if missing
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $message = "<div class='alert alert-danger'>Image upload failed.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Only JPG, JPEG, PNG, and WEBP images are allowed.</div>";
        }
    }

    if ($message === "") {
        // Check logged-in user exists in users table
        $userId = $_SESSION['user_id'] ?? 0;

        $checkUser = $conn->prepare("SELECT id FROM users WHERE id = ?");
        if (!$checkUser) {
            die("User check prepare failed: " . $conn->error);
        }

        $checkUser->bind_param("i", $userId);
        $checkUser->execute();
        $userResult = $checkUser->get_result();

        if ($userResult->num_rows === 0) {
            die("Error: Logged-in user not found in users table. Session user_id = " . $userId);
        }

        // Insert product
        $sql = "INSERT INTO products (name, description, price, image_url, category, condition_status, stock, seller_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param(
            "ssdsssii",
            $name,
            $description,
            $price,
            $imageName,
            $category,
            $condition_status,
            $stock,
            $userId
        );

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Item listed successfully.</div>";
        } else {
            die("Execute failed: " . $stmt->error);
        }
    }
}

include 'includes/header.php';
?>

<div class="form-box">
    <h2 class="mb-4 text-center">Sell an Item</h2>
    <?php echo $message; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category" class="form-select" required>
                <option value="">Select Category</option>
                <option>Electronics</option>
                <option>CDs</option>
                <option>Vinyl Records</option>
                <option>Clothing</option>
                <option>Books</option>
                <option>Collectibles</option>
                <option>Other</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Condition</label>
            <select name="condition_status" class="form-select" required>
                <option value="">Select Condition</option>
                <option>Like New</option>
                <option>Very Good</option>
                <option>Good</option>
                <option>Fair</option>
                <option>Used</option>
            </select>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" name="price" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Stock</label>
                <input type="number" name="stock" class="form-control" value="1" min="1" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="4"></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Product Image</label>
            <input type="file" name="image" class="form-control">
        </div>

        <button type="submit" class="btn btn-success w-100">Post Listing</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>