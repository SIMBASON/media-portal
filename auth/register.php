<?php
require_once "../config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password_raw = $_POST["password"] ?? "";

    if ($full_name === "" || $email === "" || $password_raw === "") {
        $message = "Tafadhali jaza sehemu zote.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Barua pepe (email) si sahihi.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $message = "Email hii tayari imesajiliwa.";
        } else {
            $hashed_password = password_hash($password_raw, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'user')"
            );
            $insert->execute([$full_name, $email, $hashed_password]);

            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <title>Jisajili</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
        <h2>Fungua Akaunti</h2>

    <?php if ($message !== ""): ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Jina Kamili:</label><br>
        <input type="text" name="full_name" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Jisajili</button>
    </form>

    <p>Tayari una akaunti? <a href="login.php">Ingia hapa</a></p>
    </div>
</body>
</html>