<?php
session_start();

// 暫時如果沒登入也要看畫面，可以註解這段；如果要強制登入再打開
// if (!isset($_SESSION["users_ID"])) {
//     header("Location: login.php");
//     exit;
// }

$user_name   = $_SESSION["users_name"] ?? "使用者";
$avatar_text = mb_substr($user_name, 0, 1, "UTF-8");

// ===== 資料庫連線 =====
$mysqli = new mysqli("localhost", "root", "", "project_db");
if ($mysqli->connect_errno) {
    die("資料庫連線失敗：" . $mysqli->connect_error);
}

$uid = $_SESSION["users_ID"] ?? 0;  // 取登入者 ID，沒登入就給 0（不會撈到資料）

$sql = "SELECT action_ID, actions_name, users_ID, time, skeleton, scores, comments, gpt_feedback, video
        FROM actions
        WHERE users_ID = $uid
        ORDER BY time DESC, action_ID DESC";

$result = $mysqli->query($sql);
if (!$result) {
    die("查詢失敗：" . $mysqli->error);
}

$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}
$mysqli->close();

// 網站根目錄（你的專案資料夾名稱）
$baseUrl = '/test_frontend/';

/**
 * 把 DB 裡的 skeleton 欄位轉成「路徑陣列」
 * - 如果是 JSON 陣列字串 → decode 後回傳陣列
 * - 如果是以逗號分隔的字串 → explode 變陣列
 * - 其他情況 → 當成單一路徑
 */
function parse_skeleton_list($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') return [];

    // JSON 陣列格式：["temp_out/a.png","temp_out/b.png"]
    if ($raw[0] === '[') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_map(
                fn($v) => str_replace('\\', '/', trim((string)$v)),
                $decoded
            );
        }
    }

    // 逗號分隔也當多張（保險一點）
    if (strpos($raw, ',') !== false) {
        $parts = explode(',', $raw);
        return array_values(array_filter(array_map(
            fn($v) => str_replace('\\', '/', trim($v)),
            $parts
        )));
    }

    // 其他情況：單一路徑
    return [str_replace('\\', '/', $raw)];
}
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>歷史紀錄</title>

<style>
:root{
    --purple: #3b2f66;
    --green-dark:#0b4a45;
}

body{
    margin:0;
    font-family:"PingFang TC", sans-serif;
    background:#e8f0f1;
}

/* ===== 導覽列 ===== */
.navbar {
    width: 100%;
    height: 75px;
    background: #2d3361;
    display: flex;
    align-items: center;
    padding: 0 40px;
    color: white;
    box-sizing: border-box;
}
.nav-left {
    font-size: 26px;
    font-weight: bold;
}
.nav-right {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 30px;
    position: relative;
}
.nav-right div {
    cursor: pointer;
    font-size: 18px;
    opacity: 0.8;
}
.nav-right a {
    color: white;
    text-decoration: none;
    font-size: 18px;
    opacity: 0.8;
    cursor: pointer;
}
.nav-right a:hover,
.nav-right div:hover {
    opacity: 1;
}

/* User 區塊 */
.user-wrap{
    display:flex;
    align-items:center;
    gap:8px;
}
.user-circle {
    width: 40px;
    height: 40px;
    background: #4b5b73;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 14px;
    font-weight: bold;
    color: #fff;
}
.user-name{
    font-size: 14px;
}

/* Dropdown CSS */
.dropdown { position: relative; }
.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    background: #4b5b73;
    padding: 10px 0;
    border-radius: 4px;
    min-width: 160px;
    z-index: 9999;
}
.dropdown-menu a {
    display: block;
    color: #cfe8e3;
    padding: 8px 16px;
    text-decoration: none;
}
.dropdown-menu a:hover { background: #3a4560; }
.dropdown.open .dropdown-menu { display: block; }

/* ===== History Content ===== */
.container{
    max-width:1200px;
    margin:130px auto 50px;
    padding:0 20px;
}
.container h2{
    font-size:26px;
    color:var(--green-dark);
    margin-bottom:10px;
}
.record-card{
    background:white;
    padding:20px;
    border-radius:16px;
    box-shadow:0px 4px 12px rgba(0,0,0,0.1);
    margin-bottom:25px;
}
.record-header{
    font-size:20px;
    font-weight:bold;
    margin-bottom:10px;
}
.record-info{
    color:#444;
    margin-bottom:10px;
}

/* 影片 + 骨架區：左影片 / 右骨架，右邊可以比較寬 */
.media-area{
    display:grid;
    grid-template-columns:minmax(260px, 360px) minmax(0, 1fr);
    gap:24px;
    align-items:flex-start;
}
.media-box{
    width:100%;
}
.media-box img,
.media-box video{
    width:100%;
    border-radius:12px;
    border:1px solid #ccc;
}

/* ★ 骨架圖的容器：可以撐寬，避免全部擠在一起 */
.media-box.skel-box{
    width:100%;
}

/* ★ 多張骨架圖：用 grid 自動換行、留間距 */
.skel-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(90px, 1fr));
    gap:8px 10px;
    margin-top:6px;
}
.skel-grid img{
    width:100%;
    height:auto;
    border-radius:8px;
    border:1px solid #ccc;
    background:#000;
}

.score-box{
    margin-top:10px;
    font-size:18px;
    font-weight:bold;
    color:#2b3a4a;
}
.comment-box{
    margin-top:8px;
    background:#f6f7f8;
    padding:12px;
    border-radius:10px;
}
.feedback-box{
    margin-top:8px;
    background:#eef5ff;
    padding:12px;
    border-radius:10px;
    font-size:14px;
    color:#203450;
    white-space:pre-line;
}
.empty-text{
    margin-top:20px;
    font-size:18px;
    color:#666;
}
.debug-count{
    font-size:14px;
    color:#888;
    margin-bottom:10px;
}

/* RWD：窄螢幕改成上下排 */
@media (max-width: 900px){
    .media-area{
        grid-template-columns:1fr;
    }
}
</style>
</head>
<body>

<!-- 導覽列 -->
<div class="navbar">
    <div class="nav-left">健身小能手</div>

    <div class="nav-right">
        <div><a href="/test_frontend/home/home.php">首頁</a></div>
        <div><a href="/test_frontend/home/about.html">關於我們</a></div>

        <div class="dropdown">
            <div class="drop-toggle">動作檢測 ▾</div>
            <div class="dropdown-menu">
                <a href="DeepSquat.php">深蹲</a>
                <a href="HurdleStep.php">跨欄</a>
                <a href="InlineLunge.php">直線前蹲</a>
                <a href="ShoulderMobility.php">肩部活動</a>
                <a href="ActiveStraight_LegRaise.php">主動直膝抬腿</a>
                <a href="">軀幹穩定伏地挺身</a>
                <a href="RotaryStability.php">軀幹穩定性</a>
                
            </div>
        </div>

        <div class="dropdown">
            <div class="user-wrap drop-toggle">
                <div class="user-circle"><?php echo htmlspecialchars($avatar_text); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
            </div>
            <div class="dropdown-menu">
                <a href="account.php">我的帳戶</a>
                <a href="history.php">歷史紀錄</a>
                <a href="logout.php" id="logoutBtn">登出</a>
            </div>
        </div>
    </div>
</div>

<!-- History Content -->
<div class="container">
    <h2>歷史紀錄</h2>
    <div class="debug-count">目前從資料庫撈到：<?php echo count($records); ?> 筆</div>

    <?php if (count($records) === 0): ?>
        <div class="empty-text">目前還沒有任何檢測紀錄。</div>
    <?php else: ?>
        <?php foreach ($records as $r): ?>
            <?php
              // 解析骨架欄位成陣列
              $skelList = parse_skeleton_list($r["skeleton"]);
            ?>
            <div class="record-card">
                <div class="record-header">
                    <?php echo htmlspecialchars($r["actions_name"]); ?>
                    <span style="font-size:14px;color:#888;margin-left:8px;">
                        （使用者ID：<?php echo (int)$r["users_ID"]; ?>）
                    </span>
                </div>

                <div class="record-info">
                    檢測時間：
                    <?php echo htmlspecialchars($r["time"]); ?>
                </div>

                <div class="media-area">
                    <!-- 原始照片 / 影片 -->
                    <div class="media-box">
                        <div>照片 / 影片：</div>
                        <?php
                        $videoPath = $r["video"];
                        if ($videoPath) {
                            $videoUrl = $baseUrl . ltrim($videoPath, '/');
                            $lower   = strtolower($videoPath);

                            if (preg_match("/\.(mp4|mov|avi|wmv|mkv)$/", $lower)) {
                                echo '<video controls src="' . htmlspecialchars($videoUrl) . '"></video>';
                            } else {
                                echo '<img src="' . htmlspecialchars($videoUrl) . '" alt="原始影像">';
                            }
                        } else {
                            echo '<div>無資料</div>';
                        }
                        ?>
                    </div>

                    <!-- 骨架圖（多張） -->
                    <div class="media-box skel-box">
                        <div>骨架圖：</div>
                        <?php if (!empty($skelList)): ?>
                            <div class="skel-grid">
                                <?php foreach ($skelList as $p):
                                    $skelUrl = $baseUrl . ltrim($p, '/');
                                ?>
                                    <img src="<?php echo htmlspecialchars($skelUrl); ?>" alt="骨架圖">
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div>無骨架圖</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="score-box">
                    評分：<?php echo htmlspecialchars($r["scores"]); ?> 分
                </div>

                <?php if (!empty($r["comments"])): ?>
                    <div class="comment-box">
                        評語：<?php echo nl2br(htmlspecialchars($r["comments"])); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($r["gpt_feedback"])): ?>
                    <div class="feedback-box">
                        姿勢改善建議：<?php echo nl2br(htmlspecialchars($r["gpt_feedback"])); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
// Dropdown toggle
document.querySelectorAll(".drop-toggle").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation();
        btn.parentElement.classList.toggle("open");
    });
});
// 點外部關閉 dropdown
document.addEventListener("click", () => {
    document.querySelectorAll(".dropdown").forEach(drop => {
        drop.classList.remove("open");
    });
});
</script>

</body>
</html>
