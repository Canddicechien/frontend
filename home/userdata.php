<?php
session_start();
$conn = new mysqli("localhost", "root", "", "project_db");
if ($conn->connect_error) {
    die("連線失敗: " . $conn->connect_error);
}

// 確認是否登入
if (!isset($_SESSION['user_ID'])) {
    header("Location: login.php");
    exit;
}

$user_ID = $_SESSION['user_ID'];

// 取得使用者基本資料
$sql = "SELECT user_ID, user_name FROM user WHERE user_ID=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_ID);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// 取得平均分數
$sql = "SELECT AVG(score) AS avg_score FROM action WHERE user_ID=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_ID);
$stmt->execute();
$result = $stmt->get_result();
$avg = $result->fetch_assoc();
$avg_score = $avg['avg_score'] ? round($avg['avg_score'], 2) : 0;

// 取得歷史紀錄
$sql = "SELECT video, skeleton, score, comments, time, action_name 
        FROM action 
        WHERE user_ID=? 
        ORDER BY time DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_ID);
$stmt->execute();
$actions = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>個人資料</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        h2 { color: #333; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #f2f2f2; }
        video { max-width: 200px; border: 1px solid #ccc; border-radius: 5px; }
        img { max-width: 150px; border: 1px solid #ccc; border-radius: 5px; }
    </style>
</head>
<body>
    <h2>👤 個人資料</h2>
    <p><b>使用者 ID：</b> <?= htmlspecialchars($user['user_ID']) ?></p>
    <p><b>使用者名稱：</b> <?= htmlspecialchars($user['user_name']) ?></p>
    <p><b>平均分數：</b> <?= $avg_score ?></p>

    <h2>🎬 歷史紀錄</h2>
    <table>
        <tr>
            <th>時間</th>
            <th>動作名稱</th>
            <th>影片</th>
            <th>骨架圖</th>
            <th>分數</th>
            <th>評語</th>
        </tr>
        <?php while ($row = $actions->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['time']) ?></td>
            <td><?= htmlspecialchars($row['action_name']) ?></td>
            <td>
                <?php if (!empty($row['video'])): ?>
                    <video controls>
                        <source src="<?= htmlspecialchars($row['video']) ?>" type="video/mp4">
                        瀏覽器不支援播放影片
                    </video>
                <?php else: ?>
                    無影片
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($row['skeleton'])): ?>
                    <img src="<?= htmlspecialchars($row['skeleton']) ?>">
                <?php else: ?>
                    無骨架圖
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['score']) ?></td>
            <td><?= nl2br(htmlspecialchars($row['comments'])) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
