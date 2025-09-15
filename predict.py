import sys, os, re, math, csv, logging, warnings
import cv2, numpy as np
from statistics import mode
from collections import deque
import mediapipe as mp
from ultralytics import YOLO

# ===== 降噪與 suppress =====
os.environ["YOLO_CONFIG_DIR"] = "/tmp"
os.environ["ULTRALYTICS_LOGGING"] = "False"
os.environ["MPLCONFIGDIR"] = "/tmp"
logging.getLogger().setLevel(logging.ERROR)
warnings.filterwarnings("ignore")

# ===== 參數判斷 =====P
if len(sys.argv) < 3:
    print("用法：python predict.py <image_or_video_path> <exercise_name>")
    sys.exit(2)

in_path = sys.argv[1]
exercise_name = sys.argv[2]
ext = os.path.splitext(in_path)[1].lower()
IS_VIDEO = ext in [".mp4", ".mov", ".m4v", ".avi", ".mkv"]
IS_IMAGE = ext in [".jpg", ".jpeg", ".png", ".bmp", ".webp"]

# ===== 路徑設定 =====
base_dir = os.path.dirname(os.path.abspath(__file__))
out_dir = os.path.join(base_dir, "temp_out")
model_path = os.path.join(base_dir, "models", f"{exercise_name}.pt")
os.makedirs(out_dir, exist_ok=True)

filename = re.sub(r'[^\w\-.]', '_', os.path.basename(in_path))
stem = re.sub(r'\.\w+$', '', filename)

# ===== 超參數設定 =====
IMG_SIZE   = 224
SMOOTH_WIN = 7
USE_FSM    = True

DESCRIPTION = {
    0: "系統偵測為準備動作",
    1: "姿勢不標準",
    2: "還要再加油",
    3: "姿勢正確"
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

# ===== FSM 定義（0→1→2→3→2→1→0）=====
class PatternFSM:
    def __init__(self, allow_skip=True):
        self.up = [0,1,2,3]
        self.down = [2,1,0]
        self.stage = 0
        self.desc = -1
        self.count = 0
        self.allow_skip = allow_skip
    def step(self, lvl:int):
        if self.desc == -1:
            tgt = self.up[self.stage]
            if lvl == tgt + 1:
                self.stage += 1
                if self.stage == len(self.up) - 1:
                    self.desc = 0
            elif self.allow_skip and lvl == tgt + 2:
                self.stage = min(self.stage + 2, len(self.up) - 1)
                if self.stage == len(self.up) - 1:
                    self.desc = 0
        else:
            tgt = self.down[self.desc]
            if lvl == tgt - 1:
                self.desc += 1
                if self.desc == len(self.down):
                    self.count += 1
                    self.stage = 0
                    self.desc = -1
            elif self.allow_skip and lvl == tgt - 2:
                self.desc = min(self.desc + 2, len(self.down))
                if self.desc == len(self.down):
                    self.count += 1
                    self.stage = 0
                    self.desc = -1
        return self.count

# ===== 載入模型 =====
if not os.path.exists(model_path):
    print(f"[錯誤] 找不到模型檔：{model_path}")
    sys.exit(1)
model = YOLO(model_path)
LABELS = model.names

# ===== 圖片處理流程 =====
def process_image(path):
    pose = mp_pose.Pose(static_image_mode=True)
    img = cv2.imread(path)
    if img is None:
        print(f"[錯誤] 讀不到圖片：{path}")
        sys.exit(1)

    res = pose.process(cv2.cvtColor(img, cv2.COLOR_BGR2RGB))
    skel = draw_skeleton_on_black(img, res)
    pose.close()

    out_png = os.path.join(out_dir, f"{stem}_skeleton.png")
    cv2.imwrite(out_png, skel)

    y = model.predict(source=skel, imgsz=IMG_SIZE, verbose=False)[0]
    if y.probs is None:
        print("⚠️ 請使用『分類』權重（這個權重沒有 probs）")
        sys.exit(1)

    idx = int(y.probs.top1); conf = float(y.probs.top1conf)
    print("✅ 照片辨識完成")
    print(f"骨架圖：{out_png}")
    print(f"fms評分結果： {LABELS.get(idx, idx)}")
    print(f"中文說明： {DESCRIPTION.get(idx, '')}")
    print(f"信心值/準確率：{conf:.2f}")

# ===== 影片處理流程（儲存 FSM 骨架圖）=====
# ===== 影片處理流程（儲存 FSM 骨架圖）=====
def process_video(path):
    cap = cv2.VideoCapture(path)
    if not cap.isOpened():
        print(f"[錯誤] 無法開啟影片：{path}")
        sys.exit(1)

    fps = cap.get(cv2.CAP_PROP_FPS) or 30.0
    pose = mp_pose.Pose(static_image_mode=False, model_complexity=1,
                        enable_segmentation=False, min_detection_confidence=0.5,
                        min_tracking_confidence=0.5)

    pred_q = deque(maxlen=SMOOTH_WIN)
    fsm = PatternFSM(allow_skip=True)
    saved_imgs = {}
    needed = ['1', '2', '3', '2b', '1b']

    idx = 0
    while True:
        ok, frame = cap.read()
        if not ok:
            break

        res = pose.process(cv2.cvtColor(frame, cv2.COLOR_BGR2RGB))
        skel = draw_skeleton_on_black(frame, res)

        y = model.predict(source=skel, imgsz=IMG_SIZE, verbose=False)[0]
        if y.probs is None:
            print("⚠️ 請使用『分類』權重（這個權重沒有 probs）")
            break
        raw = int(y.probs.top1)
        pred_q.append(raw)

        try:
            smooth = mode(pred_q)
        except:
            smooth = raw

        # FSM 判斷目前階段
        fsm.step(smooth)
        if fsm.desc == -1:
            stage = fsm.up[fsm.stage]
            key = str(stage)
        else:
            stage = fsm.down[fsm.desc]
            key = f"{stage}b"

        # 只儲存需要的階段（1,2,3,2b,1b）
        if key in needed and key not in saved_imgs:
            out_path = os.path.join(out_dir, f"{stem}_fsm_stage{key}.png")
            cv2.imwrite(out_path, skel)
            saved_imgs[key] = True
            print(f"✅ 儲存階段 {key}")

        # 若 5 階段已完成，就結束
        if all(k in saved_imgs for k in needed):
            break

        idx += 1

    cap.release()
    pose.close()

    print(f"✅ 已成功儲存 5 張 FSM 骨架圖：{list(saved_imgs.keys())}")

    # === 新增：輸出代表骨架圖路徑，給 PHP 抓 ===
    if "3" in saved_imgs:  # 最佳代表圖
        print(f"SKELETON_PATH: {os.path.join(out_dir, f'{stem}_fsm_stage3.png')}")
    elif "2" in saved_imgs:
        print(f"SKELETON_PATH: {os.path.join(out_dir, f'{stem}_fsm_stage2.png')}")
    elif "1" in saved_imgs:
        print(f"SKELETON_PATH: {os.path.join(out_dir, f'{stem}_fsm_stage1.png')}")
    else:
        print("SKELETON_PATH: ")


# ===== 進入點 =====
if IS_IMAGE:
    process_image(in_path)
elif IS_VIDEO:
    process_video(in_path)
else:
    print(f"[錯誤] 不支援的檔案格式：{ext}（請上傳常見圖片或影片）")
    sys.exit(1)
