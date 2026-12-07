import sys, os, re, math, csv, logging, warnings
import cv2, numpy as np
from statistics import mode
from collections import deque
import mediapipe as mp
from ultralytics import YOLO
import json

# ===== 降噪與 suppress =====
os.environ["YOLO_CONFIG_DIR"] = "/tmp"
os.environ["ULTRALYTICS_LOGGING"] = "False"
os.environ["MPLCONFIGDIR"] = "/tmp"
logging.getLogger().setLevel(logging.ERROR)
warnings.filterwarnings("ignore")

# ===== 參數判斷 =====
if len(sys.argv) < 3:
    print("用法：python predict.py <image_or_video_path> <exercise_name>")
    sys.exit(2)

in_path = sys.argv[1]
exercise_name = sys.argv[2]
ext = os.path.splitext(in_path)[1].lower()
IS_VIDEO = ext in [".mp4", ".mov", ".m4v", ".avi", ".mkv"]
IS_IMAGE = ext in [".jpg", ".jpeg", ".png", ".bmp", ".webp"]

# ===== 路徑設定 =====
base_dir  = os.path.dirname(os.path.abspath(__file__))
out_dir   = os.path.join(base_dir, "temp_out")
model_path = os.path.join(base_dir, "models", f"{exercise_name}.pt")
os.makedirs(out_dir, exist_ok=True)

filename = re.sub(r'[^\w\-.]', '_', os.path.basename(in_path))
stem = re.sub(r'\.\w+$', '', filename)

# ===== 超參數設定 =====
IMG_SIZE            = 224
SAMPLE_INTERVAL_SEC = 0.5   # ✅ 每 0.5 秒截一張
# 不再用 CONF_THRESHOLD / 丟頭尾，所有截圖都算在決策邏輯裡

DESCRIPTION = {
    0: "系統偵測為準備動作",
    1: "姿勢不標準，還要再加油一點喔",
    2: "姿勢很標準了，還可以再更好",
    3: "姿勢完美，超級棒"
}

# ===== Mediapipe 與骨架畫法 =====
mp_pose = mp.solutions.pose
mp_draw = mp.solutions.drawing_utils

SPECIAL_POINTS = {
    23:(0,0,255), 24:(0,0,255),
    25:(0,165,255), 26:(0,165,255),
    27:(0,255,0),  28:(0,255,0)
}

def draw_skeleton_on_black(bgr, pose_res):
    """在黑底上畫骨架 + 特殊關節上色"""
    black = np.zeros_like(bgr)
    if pose_res and pose_res.pose_landmarks:
        mp_draw.draw_landmarks(
            black, pose_res.pose_landmarks, mp_pose.POSE_CONNECTIONS,
            landmark_drawing_spec=mp_draw.DrawingSpec(color=(255,255,255), thickness=2, circle_radius=2),
            connection_drawing_spec=mp_draw.DrawingSpec(color=(255,255,255), thickness=2)
        )
        h, w = bgr.shape[:2]
        for idx, lm in enumerate(pose_res.pose_landmarks.landmark):
            if idx in SPECIAL_POINTS:
                cx, cy = int(lm.x*w), int(lm.y*h)
                cv2.circle(black, (cx, cy), 6, SPECIAL_POINTS[idx], -1)
    return black

# ===== 載入 YOLO 分類模型 =====
if not os.path.exists(model_path):
    print(f"[錯誤] 找不到模型檔：{model_path}")
    sys.exit(1)

model = YOLO(model_path)
LABELS = model.names  # 0,1,2,3 或對應文字

# ------------------------------------------------
#  靜態照片流程：維持原本邏輯
# ------------------------------------------------
def process_image(path):
    pose = mp_pose.Pose(static_image_mode=True)
    img = cv2.imread(path)
    if img is None:
        print(f"[錯誤] 讀不到圖片：{path}")
        sys.exit(1)

    res = pose.process(cv2.cvtColor(img, cv2.COLOR_BGR2RGB))
    skel = draw_skeleton_on_black(img, res)
    pose.close()

    # 實體輸出路徑
    out_png_abs = os.path.join(out_dir, f"{stem}_skeleton.png")
    cv2.imwrite(out_png_abs, skel)

    # 相對路徑（給 PHP / 網頁用）
    out_png_rel = os.path.join("temp_out", f"{stem}_skeleton.png")

    y = model.predict(source=skel, imgsz=IMG_SIZE, verbose=False)[0]
    if y.probs is None:
        print("⚠️ 請使用『分類』權重（這個權重沒有 probs）")
        sys.exit(1)

    idx  = int(y.probs.top1)
    conf = float(y.probs.top1conf)

    print("✅ 照片辨識完成")
    print(f"骨架圖：{out_png_rel}")
    print(f"fms評分結果： {LABELS.get(idx, idx)}")
    print(f"中文說明： {DESCRIPTION.get(idx, '')}")
    print(f"信心值/準確率：{conf:.2f}")
    # 統一給 PHP 用的骨架圖路徑（相對）
    print(f"SKELETON_PATH: {out_png_rel}")

# ------------------------------------------------
#  影片流程：0.5 秒取樣 + 你的決策邏輯
# ------------------------------------------------
def process_video(path):
    cap = cv2.VideoCapture(path)
    if not cap.isOpened():
        print(f"[錯誤] 無法開啟影片：{path}")
        sys.exit(1)

    # 取得 FPS，用來換算「幾格取一張」
    fps = cap.get(cv2.CAP_PROP_FPS)
    if fps <= 0:
        fps = 30  # 讀不到就先假設 30 fps

    frame_interval = max(1, int(round(SAMPLE_INTERVAL_SEC * fps)))
    print(f"FPS = {fps:.2f}, 每 {frame_interval} 格取一張（約 {SAMPLE_INTERVAL_SEC} 秒 ）")

    pose = mp_pose.Pose(
        static_image_mode=False,
        model_complexity=1,
        enable_segmentation=False,
        min_detection_confidence=0.5,
        min_tracking_confidence=0.5
    )

    frame_idx   = 0          # 目前第幾格
    sample_idx  = 0          # 取樣第幾張
    preds       = []         # 各張的預測分數（0/1/2/3）
    confs       = []         # 各張的信心值
    orig_paths  = []         # 原始影格相對路徑（給 PHP / GPT 用）
    skel_paths  = []         # 骨架圖相對路徑

    while True:
        ok, frame = cap.read()
        if not ok:
            break

        # 不是取樣點就略過
        if frame_idx % frame_interval != 0:
            frame_idx += 1
            continue

        # ===== 儲存原始影格 =====
        orig_name = f"{stem}_orig_{sample_idx}.jpg"
        orig_abs  = os.path.join(out_dir, orig_name)
        cv2.imwrite(orig_abs, frame)
        orig_rel  = os.path.join("temp_out", orig_name)
        orig_paths.append(orig_rel)

        # ===== 做骨架圖並儲存 =====
        res  = pose.process(cv2.cvtColor(frame, cv2.COLOR_BGR2RGB))
        skel = draw_skeleton_on_black(frame, res)

        skel_name = f"{stem}_skel_{sample_idx}.png"
        skel_abs  = os.path.join(out_dir, skel_name)
        cv2.imwrite(skel_abs, skel)
        skel_rel  = os.path.join("temp_out", skel_name)
        skel_paths.append(skel_rel)

        # ===== 丟給 YOLO 做分數判斷 =====
        y = model.predict(source=skel, imgsz=IMG_SIZE, verbose=False)[0]
        if y.probs is None:
            print("⚠️ 請使用『分類』權重（這個權重沒有 probs）")
            break

        idx  = int(y.probs.top1)
        conf = float(y.probs.top1conf)

        preds.append(idx)
        confs.append(conf)

        print(f"[取樣 {sample_idx}] 預測分數 = {LABELS.get(idx, idx)}, conf = {conf:.2f}")

        sample_idx += 1
        frame_idx  += 1

    cap.release()
    pose.close()

    # ===== 沒有任何取樣 =====
    if len(preds) == 0:
        print("⚠️ 影片中沒有任何取樣（可能長度太短或讀取失敗）")
        print("fms評分結果： 0")
        print("中文說明： 系統未偵測到有效畫面，請重新錄製影片")
        print("信心值/準確率：0.00")
        print("SKELETON_PATH: ")
        print("ORIGINAL_PATHS: []")
        print("SKELETON_PATHS: []")
        return

    # ===== 依你指定的決策邏輯統計分數 =====
    count_0 = preds.count(0)
    count_1 = preds.count(1)
    count_2 = preds.count(2)
    count_3 = preds.count(3)

    # 1) 只要有任一張 = 3 分 → 給 3
    if count_3 >= 1:
        final_idx = 3
    # 2) 否則，中間有兩張以上 = 2 分 → 給 2
    elif count_2 >= 2:
        final_idx = 2
    # 3) 否則，有任何 1 分 → 給 1
    elif count_1 >= 1:
        final_idx = 1
    # 4) 都沒有 → 0
    else:
        final_idx = 0

    # 信心值：平均所有該分數的 conf，如果沒找到就 0
    same_conf = [c for p, c in zip(preds, confs) if p == final_idx]
    final_conf = sum(same_conf) / len(same_conf) if same_conf else 0.0

    print("✅ 影片取樣辨識完成")
    print(f"取樣張數：{len(preds)}")
    print(f"fms評分結果： {LABELS.get(final_idx, final_idx)}")
    print(f"中文說明： {DESCRIPTION.get(final_idx, '')}")
    print(f"信心值/準確率：{final_conf:.2f}")

    # 代表骨架圖：找第一張分數 = final_idx 的骨架圖，找不到就第一張
    rep_rel = ""
    for i, p in enumerate(preds):
        if p == final_idx and i < len(skel_paths):
            rep_rel = skel_paths[i]
            break
    if not rep_rel and skel_paths:
        rep_rel = skel_paths[0]

    print(f"SKELETON_PATH: {rep_rel}")

    # 額外把「所有原始圖 + 骨架圖」陣列印成一行 JSON，等 PHP 去解析，再塞給 gpt_feedback.php
    print("ORIGINAL_PATHS:", json.dumps(orig_paths, ensure_ascii=False))
    print("SKELETON_PATHS:", json.dumps(skel_paths, ensure_ascii=False))

# ===== 進入點 =====
if IS_IMAGE:
    process_image(in_path)
elif IS_VIDEO:
    process_video(in_path)
else:
    print(f"[錯誤] 不支援的檔案格式：{ext}（請上傳常見圖片或影片）")
    sys.exit(1)
