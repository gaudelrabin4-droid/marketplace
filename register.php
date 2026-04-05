<?php
session_start();
include 'includes/db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password_raw = $_POST['password'];

    if (!empty($name) && !empty($email) && !empty($password_raw)) {
        $password = password_hash($password_raw, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $email, $password);

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Registration successful. <a href='login.php'>Login now</a></div>";
        } else {
            $message = "<div class='alert alert-danger'>Email already exists or something went wrong.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Please fill in all fields.</div>";
    }
}

include 'includes/header.php';
?>

<div class="form-box">
    <h2 class="mb-4 text-center">Create Account</h2>
    <?php echo $message; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Register</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>