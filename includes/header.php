<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Marketplace</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item me-2">
                    <a class="nav-link" href="index.php">Home</a>
                </li>
                <li class="nav-item me-2">
                    <a class="nav-link" href="products.php">Products</a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="sell.php">Sell Item</a>
                    </li>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="cart.php">Cart</a>
                    </li>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="orders.php">My Orders</a>
                    </li>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="my_listings.php">My Listings</a>
                    </li>

                    <?php if (!empty($_SESSION['is_admin'])): ?>
                        <li class="nav-item me-2">
                            <a class="nav-link" href="admin/index.php">Admin</a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item me-2">
                        <span class="nav-link">Hi, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm" href="logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm" href="register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">