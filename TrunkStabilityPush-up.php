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
        <a href="/frontend/home.php">首頁</a>&nbsp;|&nbsp;<!-- 登入、註冊、個人資料、歷史紀錄 -->
        <a href="/frontend/DeepSquat.php">深蹲</a>&nbsp;|&nbsp;<!-- 照片上傳、影片上傳 -->
        <a href="/frontend/HardleStep.php">跨欄</a>&nbsp;|&nbsp;
        <a href="/frontend/lnlineLunge.php">直線前蹲</a>&nbsp;|&nbsp;
        <a href="/frontend/ShoulderMobility.php">肩部活動</a>&nbsp;|&nbsp;
        <a href="/frontend/ActiveStraight_LegRaise.php">主膝式台腿</a>&nbsp;|&nbsp;
        <a href="/frontend/TrunkStabilityPush-up.php">軀幹穩定伏地挺身</a>&nbsp;|&nbsp;
        <a href="/frontend/RotaryStability.php">軀幹穩定性</a>&nbsp;|&nbsp;
        <a href="/frontend/admin_1.php">管理員後台</a>
    </nav>
	
<!-- InstanceBeginEditable name="head" -->
  <img src="畢專7個動作/軀幹穩定伏地挺身.png" alt="軀幹穩定伏地挺身示意圖" style="max-width: 200px; margin-bottom: 20px;"><br>
   <form action="upload_1.php" method="post" enctype="multipart/form-data">
    <!-- ✅ 傳送動作名稱給後端 -->
    <input type="hidden" name="exercise" value="TrunkStabilityPush-up">

    <label for="user_image" style="font-weight: bold;">上傳照片：</label><br>
    <input type="file" name="user_image" id="user_image" accept="image/*" required style="margin-top: 10px;"><br><br>

    <div style="display: flex; justify-content: center; gap: 20px;">
      <button type="reset" style="padding: 10px 20px; font-size: 16px;">重設</button>
      <button type="submit" style="padding: 10px 20px; font-size: 16px;">送出</button>
    </div>
  </form>
</body>
	
	
<!-- InstanceEndEditable -->
	
</body>
<!-- InstanceEnd --></html>
