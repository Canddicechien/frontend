<?php
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["user_image"]) && isset($_POST["exercise"])) {
    $upload_dir = "uploads_1/";
    $temp_dir = "temp_out/";
    $exercise = $_POST["exercise"];

    $filename = basename($_FILES["user_image"]["name"]);
    $filename_safe = htmlspecialchars($filename, ENT_QUOTES, 'UTF-8');
    $target_path = $upload_dir . $filename;

    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    if (!is_dir($temp_dir)) mkdir($temp_dir, 0777, true);

    echo "<div style='color: black; font-family: sans-serif; text-align: center; padding: 30px;'>";

    if (move_uploaded_file($_FILES["user_image"]["tmp_name"], $target_path)) {
        echo "<h2 style='color: black;'>✅ 檔案上傳成功！</h2>";
        echo "<p>📄 檔名：$filename_safe</p>";
        echo "<p>📌 動作名稱：$exercise</p>";
        echo "<p>🕒 上傳時間：" . date("Y-m-d H:i:s") . "</p>";

        // 執行 predict.py
        $escaped_path = escapeshellarg($target_path);
        $escaped_exercise = escapeshellarg($exercise);
        $python_path = "/opt/anaconda3/envs/train_new/bin/python";
        $cmd = "$python_path predict.py $escaped_path $escaped_exercise 2>&1";
        $output = shell_exec($cmd);

        // 判斷副檔名
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $is_video = in_array($ext, ['mp4', 'mov', 'm4v', 'avi', 'mkv']);
        $stem = preg_replace('/\.\w+$/', '', $filename);

        if ($is_video) {
            echo "<h3 style='color: black;'>📷 FSM 骨架圖（0 → 1 → 2 → 3 → 2 → 1 → 0）：</h3>";

            // 新 FSM 命名規則
            $fsm_order = [0, 1, 2, 3, 2, 1, 0];
            foreach ($fsm_order as $s) {
                $img_path = $temp_dir . $stem . "_fsm_stage" . $s . ".png";
                if (file_exists($img_path)) {
                    echo "<img src='$img_path' style='max-width: 300px; margin: 10px; border: 2px solid #ccc; border-radius: 8px;'><br>";
                }
            }

            // 顯示 CSV 結果
            $csv_frame = $temp_dir . $stem . "_per_frame.csv";
            if (file_exists($csv_frame)) {
                echo "<h3 style='color: black;'>📈 每幀預測結果（CSV）：</h3>";
                echo "<a href='$csv_frame' download>📥 下載每幀分析結果</a><br><br>";
            }

        } else {
            // 靜態圖片邏輯
            $img_out = $temp_dir . $stem . "_skeleton.png";
            if (file_exists($img_out)) {
                echo "<h3 style='color: black;'>📷 處理後骨架圖：</h3>";
                echo "<img src='$img_out' style='max-width: 300px; border: 2px solid #ccc; border-radius: 8px;'><br><br>";
            } else {
                echo "<p style='color: red;'>❌ 找不到骨架圖：$img_out</p>";
            }
        }

        // 顯示模型分析摘要
        echo "<h3 style='color: black;'>🧠 模型分析結果：</h3>";
        preg_match_all('/^(fms評分結果|中文說明|信心值|Cycles)[^\\n]*/m', $output, $matches);
        echo "<pre style='background-color: #f0f0f0; color: black; padding: 15px; border-radius: 8px; max-width: 600px; margin: auto;'>";
        echo implode("\n", $matches[0]);
        echo "</pre>";

    } else {
        echo "<h2 style='color: red;'>❌ 檔案上傳失敗</h2>";
        echo "<p>請確認 uploads_1 資料夾存在且有寫入權限</p>";
    }

    echo "</div>";
}
?>
