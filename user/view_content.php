<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$content_id = intval($_GET["id"] ?? 0);
$user_id = intval($_SESSION["user_id"]);

$stmt = $pdo->prepare("SELECT * FROM contents WHERE id = ?");
$stmt->execute([$content_id]);
$item = $stmt->fetch();

if (!$item) {
    die("Maudhui hayajapatikana.");
}

$feedback = "";
$error = "";

// 1. Toggle Like
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_like"])) {
    $check = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND content_id = ?");
    $check->execute([$user_id, $content_id]);

    if ($check->fetch()) {
        $del = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND content_id = ?");
        $del->execute([$user_id, $content_id]);
        $feedback = "Umeondoa Like.";
    } else {
        $ins = $pdo->prepare("INSERT INTO likes (user_id, content_id) VALUES (?, ?)");
        $ins->execute([$user_id, $content_id]);
        $feedback = "Umeweka Like!";
    }
}

// 2. Add Comment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_comment"])) {
    $comment_text = trim($_POST["comment_text"] ?? "");
    if ($comment_text === "") {
        $error = "Tafadhali andika comment kabla ya kutuma.";
    } else {
        $ins_c = $pdo->prepare("INSERT INTO comments (user_id, content_id, comment_text) VALUES (?, ?, ?)");
        $ins_c->execute([$user_id, $content_id, $comment_text]);
        $feedback = "Comment yako imechapishwa!";
    }
}

// 3. Make Order
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["make_order"])) {
    $quantity = max(1, intval($_POST["quantity"] ?? 1));
    $notes = trim($_POST["notes"] ?? "");

    $ins_o = $pdo->prepare("INSERT INTO orders (user_id, content_id, quantity, notes) VALUES (?, ?, ?, ?)");
    $ins_o->execute([$user_id, $content_id, $quantity, $notes]);
    $feedback = "Oda yako imepokelewa vizuri!";
}

// Hesabu likes na angalia kama user ame-like
$like_count_stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM likes WHERE content_id = ?");
$like_count_stmt->execute([$content_id]);
$like_count = (int)$like_count_stmt->fetch()["total"];

$user_liked_stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND content_id = ?");
$user_liked_stmt->execute([$user_id, $content_id]);
$user_liked = (bool)$user_liked_stmt->fetch();

// Chukua comments
$comments_stmt = $pdo->prepare(
    "SELECT c.comment_text, c.created_at, u.full_name
     FROM comments c
     JOIN users u ON c.user_id = u.id
     WHERE c.content_id = ?
     ORDER BY c.id DESC"
);
$comments_stmt->execute([$content_id]);
$comments = $comments_stmt->fetchAll();

// Chukua oda za mtumiaji huyu kwa maudhui haya
$my_orders_stmt = $pdo->prepare(
    "SELECT id, quantity, notes, status, created_at
     FROM orders
     WHERE user_id = ? AND content_id = ?
     ORDER BY id DESC"
);
$my_orders_stmt->execute([$user_id, $content_id]);
$my_orders = $my_orders_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($item["title"]) ?></title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
    <p><a href="home.php">← Rudi Nyumbani</a> | <a href="../auth/logout.php">Toka (Logout)</a></p>

    <h2><?= htmlspecialchars($item["title"]) ?></h2>
    <p><?= nl2br(htmlspecialchars($item["description"] ?? "")) ?></p>
    <p><strong>Bei:</strong> <?= htmlspecialchars($item["price"]) ?></p>
ss
    <?php if ($feedback !== ""): ?>
        <p style="color: green;"><strong><?= htmlspecialchars($feedback) ?></strong></p>
    <?php endif; ?>
    <?php if ($error !== ""): ?>
        <p style="color: red;"><strong><?= htmlspecialchars($error) ?></strong></p>
    <?php endif; ?>

    <hr>
    <?php if ($item["content_type"] === "video" && !empty($item["file_path"])): ?>
        <video width="480" controls>
            <source src="../<?= htmlspecialchars($item["file_path"]) ?>">
            Kivinjari chako hakisapoti video hii.
        </video>
    <?php elseif ($item["content_type"] === "audio" && !empty($item["file_path"])): ?>
        <audio controls>
            <source src="../<?= htmlspecialchars($item["file_path"]) ?>">
            Kivinjari chako hakisapoti audio hii.
        </audio>
    <?php elseif ($item["content_type"] === "page"): ?>
        <div style="border: 1px solid #ddd; padding: 15px;">
            <?= nl2br(htmlspecialchars($item["page_body"] ?? "")) ?>
        </div>
    <?php endif; ?>

    <hr>
    <h3>Likes</h3>
    <form method="POST" action="">
        <button type="submit" name="toggle_like">
            <?= $user_liked ? "Ondoa Like" : "Weka Like" ?> (<?= $like_count ?>)
        </button>
    </form>

    <hr>
    <h3>Fanya Oda (Make Order)</h3>
    <form method="POST" action="">
        <label>Idadi:</label><br>
        <input type="number" name="quantity" min="1" value="1" required><br><br>

        <label>Maelezo ya ziada (hiari):</label><br>
        <input type="text" name="notes" placeholder="Mfano: nahitaji nakala au maelezo..."><br><br>

        <button type="submit" name="make_order">Tuma Oda</button>
    </form>

    <?php if (count($my_orders) > 0): ?>
        <h4>Oda Zako Hapa:</h4>
        <ul>
            <?php foreach ($my_orders as $mo): ?>
                <li>Idadi: <?= (int)$mo["quantity"] ?> — Hali: <strong><?= htmlspecialchars($mo["status"]) ?></strong> (<?= htmlspecialchars($mo["notes"] ?? "") ?>)</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <hr>
    <h3>Comments (<?= count($comments) ?>)</h3>
    <form method="POST" action="">
        <textarea name="comment_text" rows="3" cols="40" placeholder="Andika maoni yako..." required></textarea><br><br>
        <button type="submit" name="add_comment">Tuma Comment</button>
    </form>

    <ul>
        <?php foreach ($comments as $c): ?>
            <li style="margin-top: 10px;">
                <strong><?= htmlspecialchars($c["full_name"]) ?></strong>:
                <?= nl2br(htmlspecialchars($c["comment_text"])) ?><br>
                <small><?= htmlspecialchars($c["created_at"]) ?></small>
            </li>
        <?php endforeach; ?>
    </ul>
    </div>
</body>
</html>