<?php
session_start();
$conn = new mysqli("localhost", "root", "", "project_db");
if ($conn->connect_error) {
    die("連線失敗: " . $conn->connect_error);
}

// ===== 確認是否登入 =====
if (!isset($_SESSION["user_ID"])) {
    die("❌ 尚未登入，請先登入");
}
$user_id = $_SESSION["user_ID"];

// ===== 上傳檔案 + 動作分析 =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["user_video"]) && isset($_POST["exercise"])) {

    $exercise = $_POST["exercise"]; // 前端傳過來的動作名稱
    $action_map = [
        "DeepSquat_深蹲" => 1,
        "HurdleStep_跨欄" => 2,
        "InlineLunge_直線前蹲" => 3,
        "ShoulderMobility_肩部活動" => 4,
        "ActiveStraight-LegRaise_主動直膝抬腿" => 5,
        "TrunkStabilityPush-up_軀幹穩定伏地挺身" => 6,
        "RotaryStability_軀幹穩定性" => 7
    ];
    $action_id = $action_map[$exercise] ?? 0;

    $upload_dir = "uploads_1/";
    $temp_dir = "temp_out/";

    $filename = basename($_FILES["user_video"]["name"]);
    $filename_safe = htmlspecialchars($filename, ENT_QUOTES, 'UTF-8');
    $target_path = $upload_dir . $filename;

    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    if (!is_dir($temp_dir)) mkdir($temp_dir, 0777, true);

    echo "<div style='font-family: sans-serif; text-align: center; padding: 30px;'>";

    if (move_uploaded_file($_FILES["user_video"]["tmp_name"], $target_path)) {
        echo "<h2>✅ 檔案上傳成功！</h2>";
        echo "<p>📄 檔名：$filename_safe</p>";
        echo "<p>📌 動作名稱：$exercise (ID=$action_id)</p>";
        echo "<p>🕒 上傳時間：" . date("Y-m-d H:i:s") . "</p>";

        // ===== 執行 Python predict.py =====
        $escaped_path = escapeshellarg($target_path);
        $escaped_exercise = escapeshellarg($exercise);
        $python_path = "/opt/anaconda3/envs/train_new/bin/python";
        $cmd = "$python_path predict.py $escaped_path $escaped_exercise 2>&1";
        $output = shell_exec($cmd);

        // 解析模型輸出
        preg_match('/中文說明.*/', $output, $match_comment);
        $comments = $match_comment[0] ?? "";

        preg_match('/fms評分結果[:：]\s*(\d+)/u', $output, $match_score);
        $score = $match_score[1] ?? 0;

        // ✅ 從 Python 輸出抓骨架圖路徑
        preg_match('/SKELETON_PATH:\s*(.+)/', $output, $match_skel);
        $skeleton_path = trim($match_skel[1] ?? "");

        // 如果 Python 沒輸出，就 fallback
        if ($skeleton_path === "") {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $is_video = in_array($ext, ['mp4', 'mov', 'm4v', 'avi', 'mkv']);
            $stem = preg_replace('/\.\w+$/', '', $filename);
            $skeleton_path = $is_video ? $temp_dir . $stem . "_fsm_stage0.png" : $temp_dir . $stem . "_skeleton.png";
        }

        // ===== 寫入資料表 action =====
        $sql = "INSERT INTO action (user_ID, action_ID, action_name, time, skeleton, score, comments, video) 
                VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iississ", $user_id, $action_id, $exercise, $skeleton_path, $score, $comments, $target_path);
        $stmt->execute();

        echo "<h3 style='color: green;'>✅ 已成功寫入資料庫 (video_ID=" . $stmt->insert_id . ")</h3>";

        // ===== 顯示分析結果 =====
        echo "<h3>🧠 模型分析結果：</h3>";
        preg_match_all('/^(fms評分結果|中文說明|信心值|Cycles)[^\n]*/m', $output, $matches);
        echo "<pre style='background-color: #f0f0f0; padding: 15px; border-radius: 8px; max-width: 600px; margin: auto;'>";
        echo implode("\n", $matches[0]);
        echo "</pre>";

    } else {
        echo "<h2 style='color: red;'>❌ 檔案上傳失敗</h2>";
        echo "<p>請確認 uploads_1 資料夾存在且有寫入權限</p>";
    }

    echo "</div>";
}
?>
