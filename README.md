# FMS 七大動作評分檢測系統

> 大學畢業專題｜以姿態辨識與影像分類，自動評估功能性動作篩檢（FMS）的動作品質

## 專題簡介

功能性動作篩檢（Functional Movement Screen，FMS）用七個基本動作評估一個人的活動度與穩定度，常用於運動訓練與傷害預防。傳統做法需要受過訓練的評估人員在現場逐一觀察、評分，耗時且容易受主觀影響。

本專題建立一個網頁系統：使用者登入後選擇要檢測的動作，上傳自己的**照片或影片**，系統會：

1. 用 **MediaPipe Pose** 偵測人體 33 個關節點，畫成黑底骨架圖（只保留骨架、去除背景與外觀，降低衣著與環境的干擾）。
2. 將骨架圖交給該動作專屬的 **YOLO 分類模型**，判斷動作品質等級。
3. 影片則逐格分析，並用**有限狀態機（FSM）** 追蹤動作階段，擷取各階段的代表骨架圖。
4. 將分數、評語、骨架圖與原始影片存入資料庫，使用者可在「個人資料」頁查看歷史紀錄與平均分數。

## 七個檢測動作

| # | 動作 | 英文名稱 | 頁面 | 模型檔 |
|---|---|---|---|---|
| 1 | 深蹲 | Deep Squat | `DeepSquat.php` | `models/DeepSquat.pt` |
| 2 | 跨欄 | Hurdle Step | `HardleStep.php` | `models/HurdleStep.pt` |
| 3 | 直線前蹲 | In-line Lunge | `lnlineLunge.php` | `models/lnlineLunge.pt` |
| 4 | 肩部活動 | Shoulder Mobility | `ShoulderMobility.php` | `models/ShoulderMobility.pt` |
| 5 | 主動直膝抬腿 | Active Straight-Leg Raise | `ActiveStraight_LegRaise.php` | `models/ActiveStraight_LegRaise.pt` |
| 6 | 軀幹穩定伏地挺身 | Trunk Stability Push-up | `TrunkStabilityPush-up.php` | `models/TrunkStabilityPush-up.pt` |
| 7 | 旋轉穩定性 | Rotary Stability | `RotaryStability.php` | `models/RotaryStability.pt` |

各動作的示意圖放在 `畢專7個動作/`。

## 系統架構

```
使用者（瀏覽器）
   │  登入／註冊、選擇動作、上傳照片或影片
   ▼
PHP 網頁（XAMPP / Apache）
   │  upload_1.php 存檔後以 shell_exec 呼叫 Python
   ▼
predict.py
   ├─ MediaPipe Pose ──► 黑底骨架圖
   ├─ YOLO 分類模型（依動作載入 models/<動作>.pt）──► 等級 + 信心值
   └─ 影片：多數決平滑 + FSM 階段追蹤 ──► 各階段骨架圖
   │
   ▼
MySQL（project_db）
   ├─ user    使用者帳號（密碼以 bcrypt 雜湊）
   └─ action  每次檢測的分數、評語、骨架圖與影片路徑
```

## 辨識方法

### 1. 骨架化前處理
以 MediaPipe Pose 取得關節點後，畫在與原圖同尺寸的**純黑背景**上；髖（紅）、膝（橘）、踝（綠）以不同顏色標示，讓模型更容易抓到下肢角度。模型只看骨架，不看人的外觀。

### 2. 動作品質分類
每個動作各訓練一個 YOLO 影像分類模型（輸入 224×224），輸出四個等級：

| 等級 | 系統說明 |
|---|---|
| 0 | 系統偵測為準備動作 |
| 1 | 姿勢不標準 |
| 2 | 還要再加油 |
| 3 | 姿勢正確 |

### 3. 影片的時間序列處理
- **平滑**：取最近 7 格預測的眾數，避免單格誤判造成跳動。
- **有限狀態機（FSM）**：一次完整動作視為 `0 → 1 → 2 → 3 → 2 → 1 → 0` 的循環（允許跳過一級，容忍漏偵測），依此追蹤目前位於哪個階段、並計算完成次數。
- 每個階段（1、2、3 及回程的 2b、1b）各保存一張代表骨架圖；以最高達到的階段作為該次檢測的代表圖。

## 功能

- 會員註冊、登入（PHP Session；密碼以 `password_hash` / bcrypt 儲存，查詢一律使用 prepared statement）
- 七個動作各自的上傳頁面，附動作示意圖
- 照片與影片皆可分析（jpg / png / webp、mp4 / mov 等）
- 顯示評分結果、中文說明與信心值
- 個人資料頁：平均分數、歷史紀錄（時間、動作、影片、骨架圖、分數、評語）

## 使用技術

| 類別 | 技術 |
|---|---|
| 前端 | HTML、CSS、PHP（Dreamweaver 範本 `壁磚.dwt`） |
| 後端 | PHP 8、Apache（XAMPP） |
| 資料庫 | MySQL / MariaDB |
| 姿態偵測 | MediaPipe Pose |
| 影像分類 | Ultralytics YOLO（classification） |
| 影像處理 | OpenCV、NumPy |

## 專案結構

```
.
├── home/
│   ├── home.php              首頁（登入、註冊、個人資料入口）
│   ├── login.php             登入
│   ├── registration.php      註冊
│   └── userdata.php          個人資料與歷史紀錄
├── DeepSquat.php …           七個動作的上傳頁面
├── upload_1.php              接收上傳、呼叫模型、寫入資料庫
├── predict.py                骨架化 + YOLO 分類 + FSM
├── models/                   七個動作的分類模型權重（.pt）
├── 畢專7個動作/              動作示意圖
├── temp_out/                 分析輸出的骨架圖與 CSV 範例
└── 壁磚.dwt                  網頁共用版型
```

## 執行方式

### 1. 環境需求
- [XAMPP](https://www.apachefriends.org/)（Apache + MySQL + PHP）
- Python 3.10，並安裝：

  ```bash
  pip install ultralytics mediapipe opencv-python numpy
  ```

### 2. 放置專案
將整個資料夾放到 XAMPP 的 `htdocs/frontend/`（頁面中的連結以 `/frontend/` 為根目錄）。

### 3. 建立資料庫
在 phpMyAdmin 建立資料庫 `project_db`，並建立下列資料表：

```sql
CREATE TABLE user (
  user_ID   INT AUTO_INCREMENT PRIMARY KEY,
  user_name VARCHAR(50)  NOT NULL,
  account   VARCHAR(50)  NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL
);

CREATE TABLE action (
  video_ID    INT AUTO_INCREMENT PRIMARY KEY,
  user_ID     INT NOT NULL,
  action_ID   INT,
  action_name VARCHAR(100),
  time        DATETIME,
  skeleton    VARCHAR(255),
  score       INT,
  comments    TEXT,
  video       VARCHAR(255),
  FOREIGN KEY (user_ID) REFERENCES user(user_ID)
);
```

程式預設以 `root`、空白密碼連線本機 MySQL（XAMPP 預設值）；若有不同設定，請修改各 PHP 檔開頭的連線參數。

### 4. 設定 Python 路徑
`upload_1.php` 中的 `$python_path` 需改成你電腦上安裝好上述套件的 Python 執行檔路徑。

### 5. 開始使用
啟動 XAMPP 的 Apache 與 MySQL，瀏覽 <http://localhost/frontend/home/home.php>，註冊帳號後登入即可上傳檢測。

也可以直接在命令列測試模型：

```bash
python predict.py <圖片或影片路徑> <動作名稱>
# 例：python predict.py squat.jpg DeepSquat
```

## 隱私說明

目前版本只保留骨架圖（不含人臉與外觀）與模型權重，不包含受測者的原始照片或影片。
