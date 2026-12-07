# 健身小能手：FMS 七大動作姿勢檢測網站

> 大學畢業專題｜以姿態辨識與影像分類，自動評估功能性動作篩檢（FMS）的動作品質，並由 GPT 產生口語化的改善建議

## 專題簡介

功能性動作篩檢（Functional Movement Screen，FMS）用七個基本動作評估一個人的活動度與穩定度，常用於運動訓練與傷害預防。傳統做法需要受過訓練的評估人員在現場逐一觀察、評分，耗時且容易受主觀影響。

本專題建立一個網頁系統：使用者登入後選擇要檢測的動作，上傳自己的**照片或影片**，系統會：

1. 用 **MediaPipe Pose** 偵測人體關節點，畫成黑底骨架圖（只保留骨架、去除背景與外觀，降低衣著與環境的干擾）。
2. 將骨架圖交給該動作專屬的 **YOLO 分類模型**，判斷動作品質等級（0～3 分）。
3. 影片每 0.5 秒取樣一張，逐張評分後依決策規則給出整段影片的分數。
4. 把骨架圖與原始畫面交給 **GPT-4.1-mini**，產生 2～3 句口語化的姿勢改善建議。
5. 分數、說明、AI 建議、骨架圖與影片存入資料庫，使用者可在「歷史紀錄」頁回顧。

## 七個檢測動作

| # | 動作 | 英文名稱 | 頁面 | 模型檔 |
|---|---|---|---|---|
| 1 | 深蹲 | Deep Squat | `DeepSquat.php` | `models/DeepSquat.pt` |
| 2 | 跨欄步 | Hurdle Step | `HurdleStep.php` | `models/HurdleStep.pt` |
| 3 | 直線前蹲 | In-line Lunge | `InlineLunge.php` | `models/InlineLunge.pt` |
| 4 | 肩部活動度 | Shoulder Mobility | `ShoulderMobility.php` | `models/ShoulderMobility.pt` |
| 5 | 主動直膝抬腿 | Active Straight-Leg Raise | `ActiveStraight_LegRaise.php` | `models/ActiveStraight_LegRaise.pt` |
| 6 | 軀幹穩定伏地挺身 | Trunk Stability Push-up | `TrunkStabilityPush_up.php` | `models/TrunkStabilityPush_up.pt` |
| 7 | 旋轉穩定性 | Rotary Stability | `RotaryStability.php` | `models/RotaryStability.pt` |

各動作的示意圖放在 `img/`。

## 系統架構

```
使用者（瀏覽器）
   │  登入／註冊、選擇動作、上傳照片或影片
   ▼
PHP 網頁（XAMPP / Apache）
   │  upload_1.php 存檔後呼叫 Python
   ▼
predict.py
   ├─ MediaPipe Pose ──► 黑底骨架圖
   ├─ YOLO 分類模型（依動作載入 models/<動作>.pt）──► 分數 + 信心值
   └─ 影片：每 0.5 秒取樣 ──► 逐張評分 ──► 決策規則給出最終分數
   │
   ▼
gpt_feedback.php ──► OpenAI API（gpt-4.1-mini，骨架圖 + 原始畫面）──► 改善建議
   │
   ▼
MySQL（project_db）
   ├─ users    帳號（密碼以 bcrypt 雜湊）、身高、體重、BMI、平均分數
   └─ actions  每次檢測的分數、說明、AI 建議、骨架圖與影片路徑
```

## 辨識方法

### 1. 骨架化前處理
以 MediaPipe Pose 取得關節點後，畫在與原圖同尺寸的**純黑背景**上；髖（紅）、膝（橘）、踝（綠）以不同顏色標示，讓模型更容易抓到下肢角度。模型只看骨架，不看人的外觀。

### 2. 動作品質分類
每個動作各訓練一個 YOLO 影像分類模型（輸入 224×224），輸出四個等級：

| 分數 | 系統說明 |
|---|---|
| 0 | 系統偵測為準備動作 |
| 1 | 姿勢不標準，還要再加油一點喔 |
| 2 | 姿勢很標準了，還可以再更好 |
| 3 | 姿勢完美，超級棒 |

### 3. 影片評分規則
影片每 0.5 秒取樣一張，各自評分後依下列規則決定整段分數：

1. 任一張達到 3 分 → 3 分
2. 否則，有兩張以上為 2 分 → 2 分
3. 否則，有任何一張為 1 分 → 1 分
4. 都沒有 → 0 分（只偵測到準備動作）

信心值為該分數所有取樣的平均信心值；並以第一張達到該分數的骨架圖作為代表圖。

### 4. AI 文字回饋
將取樣的骨架圖與對應的原始畫面依時間順序交給 GPT-4.1-mini，請它以 FMS 評估教練的角度，用 2～3 句口語化的繁體中文描述整體動作、指出最關鍵的 1～2 個問題，並給出具體的調整方向。

## 功能

- 會員登入／註冊（同一頁切換；PHP Session、`password_hash` / bcrypt，查詢一律使用 prepared statement）
- 七個動作各自的上傳頁面，附動作示意圖
- 照片與影片皆可分析（jpg / png / webp、mp4 / mov 等）
- 分析結果頁：分數、說明、信心值、骨架圖、AI 改善建議
- 我的帳戶：填寫身高、體重，自動計算 BMI
- 歷史紀錄：時間、動作、影片、骨架圖、分數、評語與 AI 建議
- 關於我們：系統介紹

## 使用技術

| 類別 | 技術 |
|---|---|
| 前端 | HTML、CSS、PHP |
| 後端 | PHP 8、Apache（XAMPP） |
| 資料庫 | MySQL / MariaDB |
| 姿態偵測 | MediaPipe Pose |
| 影像分類 | Ultralytics YOLO（classification） |
| 文字回饋 | OpenAI API（gpt-4.1-mini） |
| 影像處理 | OpenCV、NumPy |

## 專案結構

```
.
├── home/
│   ├── home.php                首頁
│   └── about.html              關於我們
├── login.php / logout.php      登入、註冊、登出
├── account.php                 我的帳戶（身高、體重、BMI）
├── history.php                 歷史紀錄
├── DeepSquat.php …             七個動作的上傳頁面
├── upload_1.php                接收上傳、呼叫模型與 GPT、寫入資料庫
├── predict.py                  骨架化 + YOLO 分類 + 影片取樣評分
├── gpt_feedback.php            呼叫 OpenAI API 產生改善建議
├── models/                     七個動作的分類模型權重（.pt）
├── img/                        動作示意圖
├── project_db.sql              資料庫結構（空資料表）
└── 使用教學.txt                安裝步驟
```

## 執行方式

### 1. 環境需求
- [XAMPP](https://www.apachefriends.org/)（Apache + MySQL + PHP，需啟用 cURL）
- Python 3.10，並安裝：

  ```bash
  pip install ultralytics mediapipe opencv-python numpy
  ```

### 2. 放置專案
將整個資料夾放到 `C:\xampp\htdocs\`，並命名為 **`test_frontend`**（網頁中的連結以 `/test_frontend/` 為路徑）。

### 3. 建立資料庫
在 phpMyAdmin 建立資料庫 `project_db`，再用「匯入」功能匯入 `project_db.sql`，會建立 `users` 與 `actions` 兩個空資料表。

程式預設以 `root`、空白密碼連線本機 MySQL（XAMPP 預設值）。

### 4. 設定 Python 路徑
打開 `upload_1.php`，把 `$python = "python";` 改成已安裝上述套件的 Python 執行檔路徑（例如 Anaconda 環境中的 `python.exe`）。

### 5. 設定 OpenAI API 金鑰（AI 文字回饋）
打開 `gpt_feedback.php`，把第 3 行的 `'輸入API'` 換成自己的 OpenAI API 金鑰。**金鑰只留在自己的電腦，不要提交到 Git。** 未設定時其他功能仍可使用，只是不會產生 AI 建議。

### 6. 開始使用
啟動 XAMPP 的 Apache 與 MySQL，瀏覽 <http://127.0.0.1/test_frontend/home/home.php>，註冊帳號後登入即可上傳檢測。

也可以直接在命令列測試模型：

```bash
python predict.py <圖片或影片路徑> <動作名稱>
# 例：python predict.py squat.jpg DeepSquat
```

## 隱私說明

本 repo 只包含程式碼、模型權重與動作示意圖，不包含任何受測者的照片、影片、骨架輸出或使用者資料；`project_db.sql` 只有資料表結構。
