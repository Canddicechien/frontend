<?php
// 一定要在最上面
session_start();

// 檢查是否登入
if (!isset($_SESSION["users_ID"])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION["users_ID"];

// ===== 資料庫連線 =====
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";          // 有密碼就填
$DB_NAME = "project_db";

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die("資料庫連線失敗：" . $mysqli->connect_error);
}

$users_name = "";
$account    = "";
$height_cm  = "";
$weight_kg  = "";
$bmi        = 0;
$avgScore   = 0;  // 先固定 0，之後再從成績表計算
$message    = "";

// ====== 如果有送出表單，更新身高/體重/BMI ======
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $height_cm = floatval($_POST["height_cm"] ?? 0);
    $weight_kg = floatval($_POST["weight_kg"] ?? 0);

    if ($height_cm > 0 && $weight_kg > 0) {
        $bmi = round($weight_kg / pow($height_cm / 100, 2), 1);
    } else {
        $bmi = 0;
    }

    $sql = "UPDATE users 
            SET height_cm = ?, weight_kg = ?, bmi = ?
            WHERE users_ID = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ddds", $height_cm, $weight_kg, $bmi, $user_id);

    if ($stmt->execute()) {
        $message = "資料已儲存";
    } else {
        $message = "儲存失敗：" . $stmt->error;
    }
    $stmt->close();
}

// ====== 從資料庫抓出這個使用者的資料 ======
$sql = "SELECT users_ID, users_name, account, height_cm, weight_kg, bmi
        FROM users
        WHERE users_ID = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($db_id, $db_name, $db_account, $db_height, $db_weight, $db_bmi);
if ($stmt->fetch()) {
    $users_name = $db_name;
    $account    = $db_account;
    $height_cm  = $db_height;
    $weight_kg  = $db_weight;
    $bmi        = $db_bmi;
}
$stmt->close();
$mysqli->close();

// 產生帳號圓圈上的字
$avatar_text = mb_substr($users_name !== "" ? $users_name : "U", 0, 1, "UTF-8");
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>我的帳戶</title>

<style>
:root{
    --purple: #3b2f66;
    --green-dark:#0b4a45;
    --green-light: #4b5b73;
}

body{
    margin:0;
    font-family:"PingFang TC", sans-serif;
    background:#e8f0f1;
}

/* ===== 導覽列：滿版 ===== */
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

/* LOGO 在左 */
.nav-left {
    font-size: 26px;
    font-weight: bold;
}

/* 導覽選單全部在右 */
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

/* Navbar 連結 */
.nav-right a {
    color: white;
    text-decoration: none;
    font-size: 18px;
    opacity: 0.8;
    cursor: pointer;
}

.nav-right a:hover {
    opacity: 1;
}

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
}

.user-name{
    font-size: 14px;
}

/* Dropdown CSS */
.dropdown {
    position: relative;
}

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

.dropdown-menu a:hover {
    background: #3a4560;
}

.dropdown.open .dropdown-menu {
    display: block;
}

/* ======================= CONTENT ======================= */
.container{
    max-width:800px;
    margin:130px auto 50px;
    padding:20px;
    background:white;
    border-radius:16px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
}
.container h2{
    font-size:28px;
    font-weight:bold;
    color:var(--green-dark);
    margin-bottom:25px;
}
.info-item{
    font-size:20px;
    margin-bottom:18px;
}
.info-item input{
    font-size:18px;
    padding:6px 8px;
    width:150px;
    border-radius:6px;
    border:1px solid #ccc;
}
.info-item input[readonly]{
    background:#f3f3f3;
}
.save-btn{
    margin-top:15px;
    padding:10px 20px;
    font-size:18px;
    background:var(--green-dark);
    color:white;
    border:none;
    border-radius:8px;
    cursor:pointer;
}
.save-btn:hover{ background:var(--green-light);}
.message{
    color:#0b4a45;
    margin-bottom:12px;
    font-size:16px;
}
</style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="nav-left">健身小能手</div>
    <div class="nav-right">
        <div><a href="/test_frontend/home/home.php">首頁</a></div>
        <div><a href="/test_frontend/home/about.html">關於我們</a></div>

        <!-- 動作檢測 dropdown -->
        <div class="dropdown">
            <div class="drop-toggle">動作檢測 ▾</div>
            <div class="dropdown-menu">
                <a href="DeepSquat.php">深蹲</a>
                <a href="HurdleStep.php">跨欄</a>
                <a href="InlineLunge.php">直線前蹲</a>
                <a href="ShoulderMobility.php">肩部活動</a>
                <a href="ActiveStraight_LegRaise.php">主動直膝抬腿</a>
                <a href="TrunkStabilityPush_up.php">軀幹穩定伏地挺身</a>
                <a href="RotaryStability.php">軀幹穩定性</a>
                
            </div>
        </div>

        <!-- 使用者 dropdown -->
        <div class="dropdown">
            <div class="user-wrap drop-toggle">
                <div class="user-circle"><?php echo htmlspecialchars($avatar_text); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($users_name); ?></div>
            </div>
            <div class="dropdown-menu">
                <a href="account.php">我的帳戶</a>
                <a href="history.php">歷史紀錄</a>
                <a href="logout.php" id="logoutBtn">登出</a>
            </div>
        </div>
    </div>
</div>

<!-- CONTENT -->
<div class="container">
    <h2>我的帳戶</h2>

    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="post" action="">

        <div class="info-item">
            <strong>使用者ID：</strong>
            <input type="text" value="<?php echo htmlspecialchars($user_id); ?>" readonly>
        </div>
        
        <div class="info-item">
            <strong>使用者名稱：</strong>
            <input type="text" value="<?php echo htmlspecialchars($users_name); ?>" readonly>
        </div>

        <div class="info-item">
            <strong>帳號(account)：</strong>
            <input type="text" value="<?php echo htmlspecialchars($account); ?>" readonly>
        </div>

        <div class="info-item">
            <strong>身高(cm)：</strong>
            <input type="number" id="heightInput" name="height_cm" step="0.1"
                   value="<?php echo htmlspecialchars($height_cm); ?>">
        </div>

        <div class="info-item">
            <strong>體重(kg)：</strong>
            <input type="number" id="weightInput" name="weight_kg" step="0.1"
                   value="<?php echo htmlspecialchars($weight_kg); ?>">
        </div>

        <div class="info-item">
            <strong>BMI：</strong>
            <span id="bmiDisplay"><?php echo htmlspecialchars($bmi); ?></span>
        </div>

        <div class="info-item">
            <strong>平均分數：</strong>
            <span id="avgScore"><?php echo htmlspecialchars($avgScore); ?></span> 分
        </div>

        <button class="save-btn" type="submit">儲存修改</button>
    </form>
</div>

<script>
// BMI 即時計算（只改畫面，真正存檔仍由後端算）
function calculateBMI(height, weight){
    if(!height || !weight) return 0;
    const h = parseFloat(height)/100;
    if(!h) return 0;
    return (weight/(h*h)).toFixed(1);
}
function updateBMI(){
    const h = document.getElementById("heightInput").value;
    const w = document.getElementById("weightInput").value;
    document.getElementById("bmiDisplay").innerText = calculateBMI(h,w);
}
document.getElementById("heightInput").addEventListener("input", updateBMI);
document.getElementById("weightInput").addEventListener("input", updateBMI);

// dropdown toggle（動作檢測 + 使用者）
document.querySelectorAll(".drop-toggle").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const parent = btn.parentElement;
        parent.classList.toggle("open");

        // 關閉其他 dropdown
        document.querySelectorAll(".dropdown").forEach(d => {
            if (d !== parent) d.classList.remove("open");
        });
    });
});
// 點外面關閉
document.addEventListener("click", () => {
    document.querySelectorAll(".dropdown").forEach(d => d.classList.remove("open"));
});
</script>

</body>
</html>
