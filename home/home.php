<?php
$host = "localhost";   // 資料庫伺服器
$user = "root";        // 帳號
$pass = "";      // 密碼
$db   = "project_db";        // 資料庫名稱

// 建立連線
$conn = new mysqli($host, $user, $pass, $db);

// 檢查連線
if ($conn->connect_error) {
    die("連線失敗: " . $conn->connect_error);
}
echo "連線成功";
?>

<!DOCTYPE html>
<html lang="zh-TW"><!-- InstanceBegin template="/frontend/壁磚.dwt" codeOutsideHTMLIsLocked="false" -->
<head>
    <meta charset="UTF-8">
    <title>畢專第六組</title>
    <style>
        body {
            background-color: #D7FFEE; 
            background-size: cover;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #000000;
            text-align: center;
        }
        table {
            width: 70%;
            border-collapse: collapse;
            margin: auto;
        }
        td {
            border: 1px solid white;
            padding: 10px;
        }
        marquee {
            font-size: 18px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <h1>7大動作評分檢測系統</h1>

    <nav>
        <a href="/frontend/home/home.php">首頁</a>&nbsp;|&nbsp;<!-- 登入、註冊、個人資料、歷史紀錄 -->
        <a href="/frontend/DeepSquat.php">深蹲</a>&nbsp;|&nbsp;<!-- 照片上傳、影片上傳 -->
        <a href="/frontend/HardleStep.php">跨欄</a>&nbsp;|&nbsp;
        <a href="/frontend/lnlineLunge.php">直線前蹲</a>&nbsp;|&nbsp;
        <a href="/frontend/ShoulderMobility.php">肩部活動</a>&nbsp;|&nbsp;
        <a href="/frontend/ActiveStraight_LegRaise.php">主膝式台腿</a>&nbsp;|&nbsp;
        <a href="/frontend/TrunkStabilityPush-up.php">軀幹穩定伏地挺身</a>&nbsp;|&nbsp;
        <a href="/frontend/RotaryStability.php">軀幹穩定性</a>&nbsp;|&nbsp;
        <a href="/frontend/admin_1.php">管理員後台</a>
    </nav>
	
<!-- InstanceBeginEditable name="head" --><body>
    
    <div style="display: flex; justify-content: center; gap: 20px; margin-top: 40px;">
        <a href="/frontend/home/login.php" style="
            display: inline-block;
            width: 120px;
            height: 120px;
            background-color: #4CAF50;
            color: white;
            font-size: 18px;
            text-align: center;
            line-height: 120px;
            text-decoration: none;
            border-radius: 10px;
        ">登入</a>

        <a href="/frontend/home/registration.php" style="
            display: inline-block;
            width: 120px;
            height: 120px;
            background-color: #4CAF50;
            color: white;
            font-size: 18px;
            text-align: center;
            line-height: 120px;
            text-decoration: none;
            border-radius: 10px;
        ">註冊</a>

        <a href="/frontend/home/userdata.php" style="
            display: inline-block;
            width: 120px;
            height: 120px;
            background-color: #4CAF50;
            color: white;
            font-size: 18px;
            text-align: center;
            line-height: 120px;
            text-decoration: none;
            border-radius: 10px;
        ">個人資料</a>

        <a href="/frontend/home/history.php" style="
            display: inline-block;
            width: 120px;
            height: 120px;
            background-color: #4CAF50;
            color: white;
            font-size: 18px;
            text-align: center;
            line-height: 120px;
            text-decoration: none;
            border-radius: 10px;
        ">歷史紀錄</a>
    </div>
</body>
<!-- InstanceEndEditable -->
	
</body>
<!-- InstanceEnd --></html>
