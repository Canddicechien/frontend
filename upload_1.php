<?php
session_start();

// ===== 檢查登入（沒登入就直接結束）=====
if (!isset($_SESSION["users_ID"])) {
    die("❌ 尚未登入");
}
$user_id   = $_SESSION["users_ID"];
$user_name = $_SESSION["users_name"];

// ===== 資料庫連線 =====
$conn = new mysqli("localhost", "root", "", "project_db");
if ($conn->connect_error) {
    die("資料庫連線失敗：" . $conn->connect_error);
}

// ===== 預設要給前端顯示的變數 =====
$has_result     = false;      // 有沒有成功分析
$error_msg      = "";         // 錯誤訊息（給版面顯示）
$skeleton_list  = [];         // 骨架圖相對路徑陣列（給前端顯示）
$original_rel   = "";         // 單一原始檔（圖片或影片截圖）的相對路徑：給介面 & GPT 備用
$original_list  = [];         // 影片模式：多張原始截圖相對路徑
$score          = "";
$comments       = "";
$confidence     = "";
$gpt_feedback   = "";
$insert_id      = null;       // 寫入資料庫後的 ID

// ===== 接收表單 =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["exercise"])) {

    $fileField = null;
    // 圖片 or 影片，先看有沒有上傳成功
    if (isset($_FILES["user_image"]) && $_FILES["user_image"]["error"] === UPLOAD_ERR_OK) {
        $fileField = "user_image";
    } elseif (isset($_FILES["user_video"]) && $_FILES["user_video"]["error"] === UPLOAD_ERR_OK) {
        $fileField = "user_video";
    }

    if ($fileField === null) {
        $error_msg = "❌ 沒有收到上傳檔案";
    } else {

        $exercise = $_POST["exercise"];

        // ===== 動作 ID 與顯示名稱 =====
        $action_map = [
            "DeepSquat"                => [1, "DeepSquat_深蹲"],
            "HurdleStep"               => [2, "HurdleStep_跨欄"],
            "InlineLunge"              => [3, "InlineLunge_直線前蹲"],
            "lnlineLunge"              => [3, "InlineLunge_直線前蹲"],
            "ShoulderMobility"         => [4, "ShoulderMobility_肩部活動"],
            "ActiveStraight-LegRaise"  => [5, "ActiveStraight-LegRaise_主動直膝抬腿"],
            "ActiveStraight_LegRaise"  => [5, "ActiveStraight-LegRaise_主動直膝抬腿"],
            "TrunkStabilityPush_up"    => [6, "TrunkStabilityPush-up_軀幹穩定伏地挺身"],
            "RotaryStability"          => [7, "RotaryStability_軀幹穩定性"],
        ];

        if (!isset($action_map[$exercise])) {
            $error_msg = "❌ 未定義的動作名稱：" . htmlspecialchars($exercise);
        } else {
            $action_id   = $action_map[$exercise][0];
            $action_name = $action_map[$exercise][1];

            // ===== 路徑 =====
            $base_dir   = __DIR__;
            $upload_dir = $base_dir . "/uploads_1/";
            $temp_dir   = $base_dir . "/temp_out/";

            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            if (!is_dir($temp_dir))   mkdir($temp_dir,   0777, true);

            $filename    = basename($_FILES[$fileField]["name"]);
            $target_path = $upload_dir . $filename;
            $target_rel  = "uploads_1/" . $filename;   // 寫入資料庫用的相對路徑

            // ===== 先把檔案移到 uploads_1/ =====
            if (!move_uploaded_file($_FILES[$fileField]["tmp_name"], $target_path)) {
                $error_msg = "❌ 上傳失敗";
            } else {

                // 紀錄原始檔相對路徑（圖片 or 影片）
                $original_rel = $target_rel;

                // ===== 呼叫 predict.py =====
                $python = "python"; // 改成安裝好 ultralytics、mediapipe 的 Python 路徑，例如 Anaconda 環境中的 python.exe
                $cmd    = "\"$python\" \"$base_dir/predict.py\" \"$target_path\" \"$exercise\" 2>&1";
                $output = shell_exec($cmd);

                // ===== 抓 model 資料 =====
                $comments       = "";
                $score          = "";
                $confidence     = "";
                $skeleton_path  = "";   // 單張骨架（圖片模式）
                $skeleton_list  = [];   // 多張骨架（影片模式）
                $original_list  = [];   // 多張原始截圖（影片模式）

                // 分數、說明、信心值
                if (preg_match('/中文說明[：:]\s*(.+)/u', $output, $m)) $comments   = trim($m[1]);
                if (preg_match('/fms評分結果[：:]\s*(.+)/u',       $output, $m)) $score      = trim($m[1]);
                if (preg_match('/信心值\/準確率[：:]\s*(.+)/u',    $output, $m)) $confidence = trim($m[1]);

                // 單張骨架（圖片模式 or 影片代表圖）
                if (preg_match('/SKELETON_PATH:\s*(.+)/', $output, $m)) {
                    $skeleton_path = str_replace('\\', '/', trim($m[1]));
                }

                // ===== 解析影片多張原始截圖 ORIGINAL_PATHS:[...] =====
                if (preg_match('/ORIGINAL_PATHS:\s*(\[.*?\])/s', $output, $m)) {
                    $decoded = json_decode($m[1], true);
                    if (is_array($decoded)) {
                        $original_list = array_map(
                            fn($v) => str_replace('\\', '/', $v),
                            $decoded
                        );
                    }
                }

                // ===== 解析影片多張骨架圖 SKELETON_PATHS:[...] =====
                if (preg_match('/SKELETON_PATHS:\s*(\[.*?\])/s', $output, $m)) {
                    $decoded = json_decode($m[1], true);
                    if (is_array($decoded)) {
                        $skeleton_list = array_map(
                            fn($v) => str_replace('\\', '/', $v),
                            $decoded
                        );
                    }
                }

                // ===== 如果沒有多張骨架，就退回單張骨架 =====
                if (empty($skeleton_list) && $skeleton_path !== "") {
                    $skeleton_list = [$skeleton_path];
                }

                // ===== 如果有多張原始截圖，就用第一張當「原始影像顯示」 =====
                if (!empty($original_list)) {
                    $original_rel = $original_list[0];
                }

                // ===== 準備要丟給 GPT 的圖片路徑陣列（相對路徑）=====
                $rel_for_gpt = [];

                // 先放原始截圖（影片模式：多張；圖片模式：單張備用）
                if (!empty($original_list)) {
                    foreach ($original_list as $p) {
                        $rel_for_gpt[] = $p;
                    }
                } elseif ($original_rel !== "") {
                    $rel_for_gpt[] = $original_rel;
                }

                // 再放骨架圖（多張或單張）
                foreach ($skeleton_list as $p) {
                    $rel_for_gpt[] = $p;
                }

                // ===== 呼叫 GPT → gpt_feedback.php =====
                $gpt_url = "http://localhost/test_frontend/gpt_feedback.php";
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $gpt_url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, [
                    "skeleton_paths" => json_encode($rel_for_gpt, JSON_UNESCAPED_SLASHES)
                ]);

                $gpt_feedback = curl_exec($ch);
                if ($gpt_feedback === false) {
                    $gpt_feedback = "（系統錯誤：無法取得 GPT 建議）";
                }
                curl_close($ch);

                // ===== 寫入資料庫 =====
                $sql = "INSERT INTO actions
                        (action_ID, actions_name, users_ID, time, skeleton, scores, comments, gpt_feedback, video)
                        VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                if ($stmt) {
                    $score_int = is_numeric($score) ? (int)$score : 0;

                    // ✅ 把「所有骨架圖相對路徑」存成 JSON 字串進 DB
                    if (!empty($skeleton_list)) {
                        $clean_paths = array_map(
                            fn($v) => str_replace('\\', '/', $v),
                            $skeleton_list
                        );
                        $skeleton_for_db = json_encode($clean_paths, JSON_UNESCAPED_SLASHES);
                    } else {
                        $skeleton_for_db = "";
                    }

                    $stmt->bind_param(
                        "isisisss",      // 8 個參數：i s i s i s s s
                        $action_id,      // i
                        $action_name,    // s
                        $user_id,        // i
                        $skeleton_for_db,// s  ← 現在是一個 JSON 字串，裡面有多張骨架圖路徑
                        $score_int,      // i
                        $comments,       // s
                        $gpt_feedback,   // s
                        $target_rel      // s
                    );

                    if ($stmt->execute()) {
                        $insert_id = $stmt->insert_id;
                    } else {
                        $error_msg = "SQL 錯誤：" . htmlspecialchars($stmt->error);
                    }
                } else {
                    $error_msg = "SQL prepare 失敗：" . htmlspecialchars($conn->error);
                }

                // 如果到這裡沒有錯誤，就表示整體成功
                if ($error_msg === "") {
                    $has_result = true;
                }
            }
        }
    }
} else {
    // 非 POST 或沒有 exercise
    $error_msg = "尚未收到上傳資料。";
}

$conn->close();
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8" />
  <title>分析結果 - 動作檢測</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    :root{
      --green-dark: #0b4a45;
      --mint: #dff6f3;
      --purple: #3b2f66;
      --accent: #0c524b;
      font-family: "PingFang TC", system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
    }
    *{ box-sizing:border-box; margin:0; padding:0; }

    body{
      background: var(--green-dark);
      color:#111;
    }

    /* 頂部導覽列 */
    .topbar{
      width:100%;
      background: linear-gradient(90deg,var(--purple),#3a3a66);
      border-bottom:5px solid #0c524b;
      padding:16px 32px;
      color:#fff;
    }
    .nav{
      max-width:1200px;
      margin:0 auto;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:16px;
      flex-wrap:wrap;
    }
    .logo{
      font-size:24px;
      font-weight:700;
    }
    .menu{
      display:flex;
      align-items:center;
      gap:24px;
      flex-wrap:wrap;
    }
    .menu a{
      color:#e9f5f4;
      text-decoration:none;
      font-size:15px;
      cursor:pointer;
    }
    .menu a:hover{ text-decoration:underline; }

    .dropdown{
      position:relative;
      cursor:pointer;
    }
    .dropdown-toggle{
      display:inline-flex;
      align-items:center;
      gap:6px;
    }
    .dropdown-menu{
      position:absolute;
      top:32px;
      right:0;
      min-width:150px;
      background:#4b5b73;
      border-radius:6px;
      padding:6px 0;
      display:none;
      z-index:999;
    }
    .dropdown-menu a{
      display:block;
      padding:8px 12px;
      font-size:14px;
      color:#e9f5f4;
      text-decoration:none;
    }
    .dropdown-menu a:hover{
      background:#3a4560;
    }
    .dropdown.open .dropdown-menu{
      display:block;
    }

    .user-badge{
      width:36px;
      height:36px;
      border-radius:50%;
      background:#4b5b73;
      display:flex;
      align-items:center;
      justify-content:center;
      font-size:12px;
      font-weight:600;
    }
    .user-name{
      font-size:14px;
      opacity:0.9;
    }

    /* 主內容區 */
    .page{
      max-width:1200px;
      margin:32px auto 48px;
      padding:0 20px;
    }
    .result-card{
      background:#f9fdfd;
      border-radius:18px;
      padding:28px 32px 32px;
      box-shadow:0 10px 25px rgba(0,0,0,0.18);
    }
    .result-header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:24px;
      border-bottom:1px solid #e0ecec;
      padding-bottom:12px;
    }
    .result-header h1{
      font-size:24px;
      color:#0c524b;
    }
    .status-ok{
      color:#148a08;
      font-weight:600;
      font-size:15px;
    }
    .status-error{
      color:#c62828;
      font-weight:600;
      font-size:15px;
    }

    .result-body{
      display:grid;
      grid-template-columns:280px minmax(0,1fr);
      gap:24px;
      align-items:flex-start;
    }

    .skeleton-box{
      background:#000;
      border-radius:10px;
      padding:10px;
      display:flex;
      align-items:center;
      justify-content:center;
      min-height:200px;
    }
    .skeleton-box img{
      max-width:100%;
      height:auto;
      display:block;
    }

    /* 多張骨架圖的排版：兩張一排 */
    .multi-skeleton{
      flex-wrap:wrap;
      justify-content:flex-start;
      gap:8px;
    }
    .multi-skeleton img{
      width:48%;
      max-width:48%;
      height:auto;
      object-fit:contain;
    }

    .skeleton-title{
      margin-top:10px;
      font-size:15px;
      color:#333;
    }

    .text-section h2{
      font-size:18px;
      margin-bottom:6px;
      color:#0c524b;
    }
    .text-section p{
      margin:2px 0;
      line-height:1.6;
      font-size:15px;
    }
    .score-highlight{
      font-size:32px;
      font-weight:700;
      color:#0c524b;
      margin-right:8px;
    }
    .label{
      font-weight:600;
    }

    .advice-box{
      margin-top:16px;
      padding:12px 14px;
      border-radius:8px;
      background:#eef7f6;
      font-size:14px;
      line-height:1.7;
      white-space:pre-wrap;
    }

    .db-info{
      margin-top:18px;
      font-size:14px;
      color:#0f7a0f;
      font-weight:600;
    }

    .actions{
      margin-top:24px;
      display:flex;
      gap:12px;
      flex-wrap:wrap;
    }
    .btn{
      padding:10px 22px;
      border-radius:999px;
      border:none;
      cursor:pointer;
      font-size:14px;
      font-weight:500;
    }
    .btn-primary{
      background:#0c524b;
      color:#fff;
    }
    .btn-outline{
      background:#fff;
      border:1px solid #b3d1cf;
      color:#0c524b;
    }

    @media (max-width:768px){
      .result-body{
        grid-template-columns:1fr;
      }
    }
  </style>
</head>
<body>

<!-- 導覽列 -->
<header class="topbar">
  <div class="nav">
    <div class="logo">健身小能手</div>
    <nav class="menu">
      <a href="/test_frontend/home/home.php">首頁</a>
      <a href="/test_frontend/home/about.html">關於我們</a>

      <div class="dropdown" id="navAction">
        <div class="dropdown-toggle">動作檢測 ▾</div>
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

      <div class="dropdown" id="navUser">
        <div class="dropdown-toggle">
          <div class="user-badge">U</div>
          <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
        </div>
        <div class="dropdown-menu">
          <a href="history.php">歷史紀錄</a>
          <a href="account.php">我的帳戶</a>
          <a href="logout.php" id="logoutBtn">登出</a>
        </div>
      </div>
    </nav>
  </div>
</header>

<!-- 主內容 -->
<main class="page">
  <section class="result-card">
    <div class="result-header">
      <h1>分析結果</h1>
      <?php if ($has_result): ?>
        <span class="status-ok">✓ 檔案上傳成功，分析完成</span>
      <?php else: ?>
        <span class="status-error">處理失敗</span>
      <?php endif; ?>
    </div>

    <?php if (!$has_result): ?>
      <p style="font-size:15px;"><?php echo htmlspecialchars($error_msg); ?></p>
    <?php else: ?>
      <div class="result-body">
        <!-- 左邊：原始圖片 + 骨架圖 -->
        <div>
          <?php if ($original_rel !== ""): ?>
            <div class="skeleton-box">
              <img src="/test_frontend/<?php echo htmlspecialchars($original_rel); ?>" alt="原始影像">
            </div>
            <div class="skeleton-title">原始影像</div>
          <?php endif; ?>

          <div style="height:14px;"></div>

          <!-- 多張骨架圖：全部顯示 -->
          <div class="skeleton-box multi-skeleton">
            <?php if (!empty($skeleton_list)): ?>
              <?php foreach ($skeleton_list as $rel): ?>
                <img src="/test_frontend/<?php echo htmlspecialchars($rel); ?>" alt="骨架圖">
              <?php endforeach; ?>
            <?php else: ?>
              <span style="color:#fff;">沒有骨架圖</span>
            <?php endif; ?>
          </div>
          <div class="skeleton-title">
            <?php if (count($skeleton_list) > 1): ?>
              共 <?php echo count($skeleton_list); ?> 張骨架圖
            <?php elseif (count($skeleton_list) === 1): ?>
              1 張骨架圖
            <?php else: ?>
              無骨架圖可顯示
            <?php endif; ?>
          </div>
        </div>

        <!-- 右邊文字內容 -->
        <div class="text-section">
          <h2>模型分數</h2>
          <p>
            <span class="score-highlight">
              <?php echo htmlspecialchars($score); ?>
            </span>
            <span class="label">fms 評分結果</span>
          </p>
          <p><span class="label">中文說明：</span><?php echo htmlspecialchars($comments); ?></p>
          <p><span class="label">信心值：</span><?php echo htmlspecialchars($confidence); ?></p>

          <div class="advice-box">
            <div class="label" style="margin-bottom:4px;">姿勢修正建議：</div>
            <?php echo nl2br(htmlspecialchars($gpt_feedback)); ?>
          </div>

          <?php if ($insert_id !== null): ?>
            <div class="db-info">
              ✓ 已寫入資料庫（video_ID = <?php echo htmlspecialchars($insert_id); ?>）
            </div>
          <?php endif; ?>

          <div class="actions">
            <button class="btn btn-primary" onclick="window.location.href='DeepSquat.php'">
              再檢測一次
            </button>
            <button class="btn btn-outline" onclick="window.location.href='history.php'">
              查看歷史紀錄
            </button>
            <button class="btn btn-outline" onclick="window.location.href='/test_frontend/home/home.php'">
              回首頁
            </button>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>

<script>
// Dropdown 開關
document.querySelectorAll('.dropdown').forEach(function(drop){
  const toggle = drop.querySelector('.dropdown-toggle');
  toggle.addEventListener('click', function(e){
    e.stopPropagation();
    drop.classList.toggle('open');
    document.querySelectorAll('.dropdown').forEach(function(other){
      if(other !== drop) other.classList.remove('open');
    });
  });
});
document.addEventListener('click', function(){
  document.querySelectorAll('.dropdown').forEach(d => d.classList.remove('open'));
});
</script>

</body>
</html>
