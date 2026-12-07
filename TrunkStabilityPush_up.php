<?php 
// 一定要在最上面
session_start();

// 檢查是否登入，沒登入就導回登入頁
if (!isset($_SESSION["users_ID"])) {
    header("Location: login.php");
    exit;
}
$user_name = $_SESSION["users_name"] ?? "使用者";

// 取得名字第一個字顯示在圓圈
$avatar_text = mb_substr($user_name, 0, 1, "UTF-8");
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>深蹲動作檢測</title>

<style>
body {
    margin: 0;
    background: #d7eaeb;
    font-family: "PingFang TC", sans-serif;
}

/* 整頁改成滿版容器，讓導覽列可以吃滿整個畫面寬度 */
.page {
    width: 100%;
    min-height: 100vh;
    background: #d7eaeb;
}

/* 導覽列：滿版（照你原本這版） */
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

/* Navbar 連結去掉藍色和底線 */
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

/* ====== 內容區：改成「小圖示圍繞主卡片」排版 ====== */

/* 主要內容：置中 */
.content {
    margin-top: 40px;
    padding: 0 40px;
    box-sizing: border-box;
    display: flex;
    justify-content: center;
}

/* 小圖示＋主卡片的包裹容器 */
.icons-wrapper {
    position: relative;
    width: 100%;
    max-width: 1100px;
}

/* 上排 4 張 */
.icons-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.icons-top img {
    width: 110px;
    height: auto;
    cursor: pointer;
}

/* 左排 3 張 */
.icons-left {
    position: absolute;
    left: -130px;      /* 可依喜好微調 */
    top: 160px;
    display: flex;
    flex-direction: column;
    gap: 60px;
}
.icons-left img {
    width: 110px;
    height: auto;
    cursor: pointer;
}

/* 右排 3 張：用透明圖當作占位，讓主卡片保持正中 */
.icons-right {
    position: absolute;
    right: -130px;
    top: 160px;
    display: flex;
    flex-direction: column;
    gap: 60px;
}
.icons-right img {
    width: 110px;
    height: auto;
    cursor: default;
}

/* 主卡片 */
.main-card {
    width: 100%;
    max-width: 600px;
    background: #e5eeee;
    border-radius: 30px;
    box-shadow: 0px 4px 6px rgba(0,0,0,0.1);
    text-align: center;
    padding: 30px 20px 40px;
    margin: 0 auto;
    height: auto;
}

.main-card-title {
    font-size: 28px;
    margin-bottom: 20px;
}

.main-figure {
    width: 280px;
    height: auto;
    margin-top: 10px;
}

/* Upload 按鈕 */
.upload-btn {
    margin: 30px auto 0;
    width: 70%;
    height: 50px;
    background: white;
    border: 1px solid #bcbcbc;
    border-radius: 6px;
    font-weight: bold;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.upload-btn input {
    display: none;
}

/* 顯示檔名 */
.file-name {
    margin-top: 10px;
    font-size: 16px;
    color: #333;
}

/* 下方按鈕 */
.bottom-btns {
    margin-top: 25px;
    display: flex;
    justify-content: center;
    gap: 20px;
}

.btn {
    width: 160px;
    height: 50px;
    border-radius: 6px;
    border: 1px solid #b5c7c7;
    background: #e8f5f5;
    font-size: 16px;
    cursor: pointer;
}

.btn.back {
    background: #d6e4e4;
}
</style>
</head>

<body>
<div class="page">

    <!-- 導覽列（照你原本這版） -->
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
                    <a href="TrunkStabilityPush_up.php">軀幹穩定伏地挺身</a>
                    <a href="RotaryStability.php">軀幹穩定性</a>
                    
                </div>
            </div>

            <div class="dropdown">
                <div class="user-wrap drop-toggle">
                    <div class="user-circle"><?php echo htmlspecialchars($avatar_text); ?></div>
                    <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                </div>
                <div class="dropdown-menu">
                    <a href="history.php">歷史紀錄</a>
                    <a href="account.php">我的帳戶</a>
                    <a href="logout.php" id="logoutBtn">登出</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 主內容：小圖片圍繞主卡片 -->
    <div class="content">
        <div class="icons-wrapper">

            <!-- 上方 4 張 -->
            <div class="icons-top">
                <img src="/test_frontend/img/深蹲.png" alt="深蹲">
                <img src="/test_frontend/img/直線前蹲.png" alt="直線前蹲">
                <img src="/test_frontend/img/肩部活動.png" alt="肩部活動">
                <img src="/test_frontend/img/主動直膝抬腿.png" alt="主動直膝抬腿">
            </div>

            <!-- 左側 3 張 -->
            <div class="icons-left">
                <img src="/test_frontend/img/跨欄.png" alt="跨欄">
                <img src="/test_frontend/img/軀幹穩定伏地挺身.png" alt="軀幹穩定伏地挺身">
                <img src="/test_frontend/img/軀幹穩定性.png" alt="軀幹穩定性">
            </div>

            <!-- 右側占位（保持主卡片置中；之後要放真圖示可以把 opacity 拿掉） -->
            <div class="icons-right">
                <img src="/test_frontend/img/跨欄.png" alt="" style="opacity:0;">
                <img src="/test_frontend/img/軀幹穩定伏地挺身.png" alt="" style="opacity:0;">
                <img src="/test_frontend/img/軀幹穩定性.png" alt="" style="opacity:0;">
            </div>

            <!-- 主卡片 -->
            <form action="upload_1.php" method="post" enctype="multipart/form-data">
                <div class="main-card">
                    <div class="main-card-title">軀幹穩定伏地挺身</div>
                    <img class="main-figure" src="/test_frontend/img/軀幹穩定伏地挺身.png" alt="軀幹穩定伏地挺身圖示">

                    <label class="upload-btn">
                        + UPLOAD
                        <input type="file" id="uploadImg" name="user_image" accept="image/*" required>
                    </label>

                    <!-- 顯示檔名 -->
                    <div id="fileNameDisplay" class="file-name"></div>

                    <input type="hidden" name="exercise" value="TrunkStabilityPush_up">

                    <div class="bottom-btns">
                        <button class="btn back" type="button" onclick="history.back()">回前頁</button>
                        <button class="btn detect" type="submit">開始檢測</button>
                    </div>
                </div>
            </form>

        </div>
    </div>

</div>

<script>
// 上傳後顯示檔名
const uploadInput = document.getElementById("uploadImg");
const fileNameDisplay = document.getElementById("fileNameDisplay");

uploadInput.addEventListener("change", (e) => {
    const file = e.target.files[0];
    if (file) {
        fileNameDisplay.textContent = "上傳照片：" + file.name;
    } else {
        fileNameDisplay.textContent = "";
    }
});

// Dropdown toggle
document.querySelectorAll(".drop-toggle").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const dropdown = btn.parentElement;
        dropdown.classList.toggle("open");
    });
});

// 點外部關閉 dropdown
document.addEventListener("click", (e) => {
    document.querySelectorAll(".dropdown").forEach(drop => {
        if (!drop.contains(e.target)) {
            drop.classList.remove("open");
        }
    });
});

// 登出連結照原本處理（logout.php 裡做 session_destroy）
</script>

</body>
</html>
