<?php
session_start();
require_once "../config/db.php";

// Hakikisha aliyeingia ni admin
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

$status_msg = "";
$error_msg = "";

// 1. Kushughulikia upakiaji wa Content (Video, Audio, Page)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_content"])) {
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $content_type = $_POST["content_type"] ?? "page";
    $price = floatval($_POST["price"] ?? 0);
    $page_body = trim($_POST["page_body"] ?? "");
    $file_path = null;

    if ($title === "") {
        $error_msg = "Tafadhali weka kichwa cha maudhui.";
    } elseif ($content_type === "video" || $content_type === "audio") {
        if (!isset($_FILES["media_file"]) || $_FILES["media_file"]["error"] !== UPLOAD_ERR_OK) {
            $error_msg = "Tafadhali chagua faili la " . $content_type . " lenye ukubwa unaokubalika.";
        } else {
            $sub_folder = ($content_type === "video") ? "videos" : "audios";
            $allowed_ext = ($content_type === "video")
                ? ["mp4", "webm", "ogg"]
                : ["mp3", "wav", "ogg"];

            $orig_name = $_FILES["media_file"]["name"];
            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_ext, true)) {
                $error_msg = "Aina ya faili hairuhusiwi kwa " . $content_type . ". Tumia: " . implode(", ", $allowed_ext);
            } else {
                $new_name = uniqid($content_type . "_", true) . "." . $ext;
                $target_disk = "../uploads/" . $sub_folder . "/" . $new_name;
                $db_path = "uploads/" . $sub_folder . "/" . $new_name;

                if (move_uploaded_file($_FILES["media_file"]["tmp_name"], $target_disk)) {
                    $file_path = $db_path;
                } else {
                    $error_msg = "Imeshindikana kuhifadhi faili kwenye folder la uploads.";
                }
            }
        }
    } else {
        if ($page_body === "") {
            $error_msg = "Tafadhali andika maudhui ya page.";
        }
    }

    if ($error_msg === "") {
        $stmt = $pdo->prepare(
            "INSERT INTO contents (title, description, content_type, file_path, page_body, price, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $title,
            $description,
            $content_type,
            $file_path,
            ($content_type === "page") ? $page_body : null,
            $price,
            $_SESSION["user_id"]
        ]);
        $status_msg = "Maudhui (" . strtoupper($content_type) . ") yamepakiwa vizuri!";
    }
}

// 2. Kushughulikia upakiaji wa Advertisement
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_ad"])) {
    $ad_title = trim($_POST["ad_title"] ?? "");
    $target_url = trim($_POST["target_url"] ?? "");

    if ($ad_title === "") {
        $error_msg = "Tafadhali weka kichwa cha tangazo.";
    } elseif (!isset($_FILES["ad_image"]) || $_FILES["ad_image"]["error"] !== UPLOAD_ERR_OK) {
        $error_msg = "Tafadhali chagua picha ya tangazo.";
    } else {
        $allowed_img = ["jpg", "jpeg", "png", "gif", "webp"];
        $ext = strtolower(pathinfo($_FILES["ad_image"]["name"], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_img, true)) {
            $error_msg = "Tumia picha ya mfumo wa: " . implode(", ", $allowed_img);
        } else {
            $new_name = "ad_" . uniqid("", true) . "." . $ext;
            $target_disk = "../uploads/ads/" . $new_name;
            $db_path = "uploads/ads/" . $new_name;

            if (move_uploaded_file($_FILES["ad_image"]["tmp_name"], $target_disk)) {
                $stmt = $pdo->prepare(
                    "INSERT INTO advertisements (title, image_path, target_url, is_active) VALUES (?, ?, ?, 1)"
                );
                $stmt->execute([$ad_title, $db_path, ($target_url !== "") ? $target_url : null]);
                $status_msg = "Tangazo limepakiwa vizuri!";
            } else {
                $error_msg = "Imeshindikana kuhifadhi picha ya tangazo.";
            }
        }
    }
}

// Chukua maudhui, matangazo, na oda zilizopo kwa muhtasari
$contents_list = $pdo->query("SELECT * FROM contents ORDER BY id DESC")->fetchAll();
$ads_list = $pdo->query("SELECT * FROM advertisements ORDER BY id DESC")->fetchAll();
$orders_list = $pdo->query(
    "SELECT o.id, o.quantity, o.notes, o.status, o.created_at, u.full_name, c.title
     FROM orders o
     JOIN users u ON o.user_id = u.id
     JOIN contents c ON o.content_id = c.id
     ORDER BY o.id DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="container">
    <h2>Admin Dashboard — Karibu, <?= htmlspecialchars($_SESSION["full_name"]) ?></h2>
    <p>
        <a href="../user/home.php">Tazama Ukurasa wa User</a> |
        <a href="../auth/logout.php">Toka (Logout)</a>
    </p>

    <?php if ($status_msg !== ""): ?>
        <p style="color: green;"><strong><?= htmlspecialchars($status_msg) ?></strong></p>
    <?php endif; ?>
    <?php if ($error_msg !== ""): ?>
        <p style="color: red;"><strong><?= htmlspecialchars($error_msg) ?></strong></p>
    <?php endif; ?>

    <hr>
    <h3>1. Pakia Content (Video / Audio / Page)</h3>
    <form method="POST" action="" enctype="multipart/form-data">
        <label>Aina ya Maudhui:</label><br>
        <select name="content_type" id="content_type" onchange="toggleInputs()">
            <option value="video">Video (.mp4, .webm, .ogg)</option>
            <option value="audio">Audio (.mp3, .wav, .ogg)</option>
            <option value="page">Page (Makala / Ukurasa wa kusoma)</option>
        </select><br><br>

        <label>Kichwa cha Habari / Maudhui:</label><br>
        <input type="text" name="title" required><br><br>

        <label>Maelezo Mafupi:</label><br>
        <textarea name="description" rows="2" cols="40"></textarea><br><br>

        <label>Bei (weka 0 kama ni bure / ya kawaida):</label><br>
        <input type="number" step="0.01" name="price" value="0"><br><br>

        <div id="file_box">
            <label>Chagua Faili (Video au Audio):</label><br>
            <input type="file" name="media_file"><br><br>
        </div>

        <div id="page_box" style="display: none;">
            <label>Andika Maudhui ya Page:</label><br>
            <textarea name="page_body" rows="5" cols="50"></textarea><br><br>
        </div>

        <button type="submit" name="upload_content">Pakia Maudhui</button>
    </form>

    <hr>
    <h3>2. Pakia Tangazo (Advertisement)</h3>
    <form method="POST" action="" enctype="multipart/form-data">
        <label>Kichwa cha Tangazo:</label><br>
        <input type="text" name="ad_title" required><br><br>

        <label>Picha ya Tangazo:</label><br>
        <input type="file" name="ad_image" accept="image/*" required><br><br>

        <label>Link ya Tangazo (hiari):</label><br>
        <input type="url" name="target_url" placeholder="https://example.com"><br><br>

        <button type="submit" name="upload_ad">Pakia Tangazo</button>
    </form>

    <hr>
    <h3>3. Muhtasari wa Maudhui (<?= count($contents_list) ?>), Matangazo (<?= count($ads_list) ?>), na Oda (<?= count($orders_list) ?>)</h3>
    <h4>Maudhui Yaliyopakiwa:</h4>
    <ul>
        <?php foreach ($contents_list as $item): ?>
            <li>
                [<?= strtoupper(htmlspecialchars($item["content_type"])) ?>]
                <strong><?= htmlspecialchars($item["title"]) ?></strong>
                (Bei: <?= htmlspecialchars($item["price"]) ?>)
            </li>
        <?php endforeach; ?>
    </ul>

    <h4>Matangazo Yaliyopakiwa:</h4>
    <ul>
        <?php foreach ($ads_list as $ad): ?>
            <li><strong><?= htmlspecialchars($ad["title"]) ?></strong> — <?= htmlspecialchars($ad["image_path"]) ?></li>
        <?php endforeach; ?>
    </ul>

    <h4>Oda za Watumiaji:</h4>
    <ul>
        <?php foreach ($orders_list as $ord): ?>
            <li>
                <strong><?= htmlspecialchars($ord["full_name"]) ?></strong> ameagiza
                <strong><?= htmlspecialchars($ord["title"]) ?></strong> (Idadi: <?= (int)$ord["quantity"] ?>, Hali: <?= htmlspecialchars($ord["status"]) ?>)
            </li>
        <?php endforeach; ?>
    </ul>

    <script>
        function toggleInputs() {
            const type = document.getElementById("content_type").value;
            const fileBox = document.getElementById("file_box");
            const pageBox = document.getElementById("page_box");

            if (type === "page") {
                fileBox.style.display = "none";
                pageBox.style.display = "block";
            } else {
                fileBox.style.display = "block";
                pageBox.style.display = "none";
            }
        }
    </script>
</div>
</body>
</html>