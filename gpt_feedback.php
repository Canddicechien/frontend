<?php
// === 1. OpenAI API Key ===
$apiKey = '輸入API';

// 回傳純文字
header('Content-Type: text/plain; charset=utf-8');

// --------------------------------------------------
// 2. 接收骨架圖與原始圖片路徑 (由 upload_1.php 傳來)
// --------------------------------------------------
// skeleton_paths: ["temp_out/xxx.png", "temp_out/yyy.png", ...]
// original_paths: ["uploads_1/frame_0.jpg", "uploads_1/frame_1.jpg", ...]

if (!isset($_POST['skeleton_paths'])) {
    echo "沒有接收到骨架圖路徑（POST 參數 skeleton_paths）";
    exit;
}

$skeletonRelPaths = json_decode($_POST['skeleton_paths'], true);
$originalRelPaths = [];

if (isset($_POST['original_paths'])) {
    $originalRelPaths = json_decode($_POST['original_paths'], true);
}

// 基本檢查
if (!is_array($skeletonRelPaths) || count($skeletonRelPaths) === 0) {
    echo "skeleton_paths 參數格式錯誤或沒有任何骨架圖路徑。";
    exit;
}
if (!is_array($originalRelPaths)) {
    $originalRelPaths = [];
}

$imageCount = count($skeletonRelPaths);

// --------------------------------------------------
// 3. 根據張數決定 Prompt
// --------------------------------------------------

if ($imageCount === 1) {
    // 單張圖：2～3 句，若已接近標準，第一句要先肯定
    $prompt = <<<TEXT
你是一位專業的 FMS 功能性動作評估與重量訓練教練。

我會同時提供你一張骨架圖（黑底彩色骨架，沒有原始人物影像）
以及對應的原始照片（看得到實際人物），請你綜合兩張圖來評估。

請你用「2～3 句話」給受測者回饋與建議：

1. 先用一句話簡單判斷這個瞬間是否「接近標準姿勢」，並說明大致原因（可以同時參考骨架與實際照片）。
2. 再用 1～2 句話提出「最重要」的 1～2 個調整重點（例如：膝蓋、骨盆、軀幹穩定、腳跟是否離地等），描述要一般人聽得懂、可以馬上嘗試調整。
3. 如果你覺得這個姿勢已經大致標準或表現不錯，第一句一定要先正向肯定，例如：
   「你的姿勢整體表現得很不錯，只要再注意 ○○ 就更好。」

請直接輸出一小段口語化的繁體中文，不要條列式，不要分點，只要 2～3 句連續的文字。
TEXT;

} elseif ($imageCount >= 5 && $imageCount <= 7) {
    // 5～7 張：描述整個循環，但一樣限制 2～3 句
    $prompt = <<<TEXT
你是一位專業的 FMS 功能性動作評估與重量訓練教練。

我會依時間順序提供你同一位受測者做同一個動作時，連續拍攝的多張骨架圖（約 5～7 張），
並搭配每一張對應的原始照片。請你綜合骨架圖與原始照片來分析整個動作循環。

請你用「2～3 句話」針對這整個動作循環給回饋：

1. 簡短描述整體動作是否接近標準（起始、過程、回到起始的穩定度和對稱性）。
2. 點出 1～2 個最關鍵的問題（例如：膝蓋內夾、骨盆晃動、軀幹前傾過多或腳跟離地），並給出很具體、一般人聽得懂的調整方向。
3. 如果你覺得整體動作品質已經算不錯，第一句一定要先肯定，例如：
   「你的整體動作表現得很不錯，只要再注意 ○○ 就更好。」

請直接輸出一小段口語化的繁體中文，不要條列式，不要分點，只要 2～3 句連續的文字。
TEXT;

} else {
    // 其他張數：整體常見問題，仍然只要 2～3 句
    $prompt = <<<TEXT
你是一位專業的 FMS 功能性動作評估與重量訓練教練。

我會提供你多張同一位受測者的骨架圖，並搭配部分對應的原始照片，可能是同一動作的不同階段。
請你從整體角度，綜合骨架與照片，用「2～3 句話」給受測者建議：

1. 簡短描述整體姿勢大致是接近標準還是有明顯偏差。
2. 點出 1～2 個最常見、最值得優先改善的問題（例如：長期膝蓋內夾、骨盆歪斜、核心穩定度不足），並給出具體、簡單的調整方向。
3. 如果你覺得整體姿勢已經算不錯，第一句一定要先肯定，例如：
   「你的姿勢整體表現得很不錯，只要再加強 ○○ 就更穩定。」

請直接輸出一小段口語化的繁體中文，不要條列式，不要分點，只要 2～3 句連續的文字。
TEXT;
}

// --------------------------------------------------
// 4. 把本機圖片轉成 data URL（用「實體路徑」讀取）
// --------------------------------------------------
$baseDir = __DIR__;   // /test_frontend

$allowExt = ['jpg','jpeg','png','bmp','webp'];

// 讀骨架圖
$skeletonDataList = [];
foreach ($skeletonRelPaths as $rel) {
    if (!is_string($rel) || $rel === '') continue;

    $rel = str_replace('\\', '/', $rel);
    $abs = $baseDir . '/' . $rel;     // 例：/test_frontend/temp_out/xxx.png

    if (!is_file($abs)) {
        continue;
    }

    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    if ($ext === '') continue;
    if ($ext === 'jpg') $ext = 'jpeg';
    if (!in_array($ext, $allowExt)) continue;   // 不是圖片就跳過（避免丟到影片）

    $bin  = file_get_contents($abs);
    $mime = "image/" . $ext;
    $b64  = base64_encode($bin);
    $skeletonDataList[] = "data:{$mime};base64,{$b64}";
}

// 讀原始圖片（如果有）
$originalDataList = [];
foreach ($originalRelPaths as $rel) {
    if (!is_string($rel) || $rel === '') continue;

    $rel = str_replace('\\', '/', $rel);
    $abs = $baseDir . '/' . $rel;     // 例：/test_frontend/uploads_1/frame_0.jpg

    if (!is_file($abs)) {
        continue;
    }

    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    if ($ext === '') continue;
    if ($ext === 'jpg') $ext = 'jpeg';
    if (!in_array($ext, $allowExt)) continue;   // 避免影片

    $bin  = file_get_contents($abs);
    $mime = "image/" . $ext;
    $b64  = base64_encode($bin);
    $originalDataList[] = "data:{$mime};base64,{$b64}";
}

if (count($skeletonDataList) === 0) {
    echo "找不到任何有效骨架圖檔案。";
    exit;
}

// --------------------------------------------------
// 5. 組出 Responses API input
// --------------------------------------------------
$content = [];
$content[] = [
    "type" => "input_text",
    "text" => $prompt,
];

// 依序加入：骨架圖 + 對應原圖（有幾張給幾張）
$maxCount = max(count($skeletonDataList), count($originalDataList));

for ($i = 0; $i < $maxCount; $i++) {
    if (isset($skeletonDataList[$i])) {
        $content[] = [
            "type"      => "input_image",
            "image_url" => $skeletonDataList[$i],
        ];
    }
    if (isset($originalDataList[$i])) {
        $content[] = [
            "type"      => "input_image",
            "image_url" => $originalDataList[$i],
        ];
    }
}

$requestBody = [
    "model" => "gpt-4.1-mini",
    "input" => [
        [
            "role"    => "user",
            "content" => $content,
        ]
    ],
    "max_output_tokens" => 400,
];

// --------------------------------------------------
// 6. 呼叫 OpenAI
// --------------------------------------------------
$ch = curl_init('https://api.openai.com/v1/responses');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey,
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody, JSON_UNESCAPED_UNICODE));

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo "cURL 錯誤：" . curl_error($ch);
    curl_close($ch);
    exit;
}
curl_close($ch);

$result = json_decode($response, true);

$coachComment = "";

// 依 Responses API 結構抓文字
if (isset($result['output'][0]['content'][0]['text'])) {
    $coachComment = $result['output'][0]['content'][0]['text'];
} elseif (isset($result['output_text'])) {
    $coachComment = $result['output_text'];
} else {
    echo "API 回傳格式與預期不同：\n\n" . $response;
    exit;
}

// 回傳純文字讓 upload_1.php 存到 DB
echo trim($coachComment);
