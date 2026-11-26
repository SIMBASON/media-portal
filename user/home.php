<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$ads = $pdo->query("SELECT * FROM advertisements WHERE is_active = 1 ORDER BY id DESC")->fetchAll();
$contents = $pdo->query("SELECT * FROM contents ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <title>Maudhui na Matangazo</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
    <h2>Karibu, <?= htmlspecialchars($_SESSION["full_name"]) ?></h2>
    <p>
        <?php if ($_SESSION["role"] === "admin"): ?>
            <a href="../admin/dashboard.php">Rudi Admin Dashboard</a> |
        <?php endif; ?>
        <a href="../auth/logout.php">Toka (Logout)</a>
    </p>

    <hr>
    <h3>Matangazo (Advertisements)</h3>
    <?php if (count($ads) === 0): ?>
        <p>Hakuna matangazo kwa sasa.</p>
    <?php else: ?>
        <?php foreach ($ads as $ad): ?>
            <div style="border: 1px solid #ccc; padding: 10px; margin-bottom: 12px; display: inline-block; margin-right: 10px;">
                <strong><?= htmlspecialchars($ad["title"]) ?></strong><br>
                <?php if (!empty($ad["target_url"])): ?>
                    <a href="<?= htmlspecialchars($ad["target_url"]) ?>" target="_blank" rel="noopener noreferrer">
                        <img src="../<?= htmlspecialchars($ad["image_path"]) ?>" alt="<?= htmlspecialchars($ad["title"]) ?>" style="max-width: 240px; height: auto; margin-top: 6px;">
                    </a>
                <?php else: ?>
                    <img src="../<?= htmlspecialchars($ad["image_path"]) ?>" alt="<?= htmlspecialchars($ad["title"]) ?>" style="max-width: 240px; height: auto; margin-top: 6px;">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <hr>
    <h3>Maudhui Yanayopatikana (Videos, Audios, Pages)</h3>
    <?php if (count($contents) === 0): ?>
        <p>Hakuna maudhui yaliyopakiwa bado.</p>
    <?php else: ?>
        <?php foreach ($contents as $item): ?>
            <div style="border: 1px solid #aaa; padding: 12px; margin-bottom: 12px;">
                <strong>[<?= strtoupper(htmlspecialchars($item["content_type"])) ?>] <?= htmlspecialchars($item["title"]) ?></strong><br>
                <p><?= nl2br(htmlspecialchars($item["description"] ?? "")) ?></p>
                <small>Bei: <?= htmlspecialchars($item["price"]) ?></small><br><br>
                <a href="view_content.php?id=<?= (int)$item["id"] ?>">Fungua / Tazama / Like / Comment / Order</a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div></body>
</html>