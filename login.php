<?php
// 一定要最上面
session_start();

// 如果已經登入，就直接回首頁（導覽列就交給其他頁處理）
if (isset($_SESSION["users_ID"])) {
    header("Location: /test_frontend/home/home.php");
    exit;
}

// ===== 資料庫連線設定 =====
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";            // 如果有密碼要填這裡
$DB_NAME = "project_db";

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die("資料庫連線失敗：" . $mysqli->connect_error);
}

// ===== 預設變數 =====
$error        = "";
$mode         = "login";   // login | register
$account      = "";
$users_name   = "";

// ===== 處理表單 =====
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $mode       = $_POST["mode"] ?? "login";
    $account    = trim($_POST["account"]    ?? "");
    $password   = trim($_POST["password"]   ?? "");
    $users_name = trim($_POST["users_name"] ?? "");  // 只在註冊用得到
    $password2  = trim($_POST["password2"]  ?? "");  // 註冊時確認密碼

    if ($mode === "register") {
        // --------------------------
        // 註冊流程
        // --------------------------
        if ($account === "" || $password === "" || $users_name === "" || $password2 === "") {
            $error = "請填寫所有註冊欄位";
        } elseif ($password !== $password2) {
            $error = "兩次輸入的密碼不一致";
        } else {
            // 檢查帳號是否已存在
            $sql  = "SELECT 1 FROM users WHERE account = ? LIMIT 1";
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) {
                die("SQL 錯誤：" . $mysqli->error);
            }
            $stmt->bind_param("s", $account);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $error = "此帳號已被使用，請換一個帳號";
                $stmt->close();
            } else {
                $stmt->close();

                // 建立密碼 hash
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // 新增使用者（身高體重等先給 0）
                $sql = "INSERT INTO users (users_name, account, password, height_cm, weight_kg, bmi, average_score)
                        VALUES (?, ?, ?, 0, 0, 0, 0)";
                $stmt = $mysqli->prepare($sql);
                if (!$stmt) {
                    die("SQL 錯誤：" . $mysqli->error);
                }
                $stmt->bind_param("sss", $users_name, $account, $hash);

                if ($stmt->execute()) {
                    $new_id = $stmt->insert_id;
                    $stmt->close();

                    // 註冊成功 → 直接幫他登入
                    $_SESSION["users_ID"]   = $new_id;
                    $_SESSION["users_name"] = $users_name;

                    header("Location: /test_frontend/home/home.php");
                    exit;
                } else {
                    $error = "註冊失敗，請稍後再試：" . $stmt->error;
                    $stmt->close();
                }
            }
        }

    } else {
        // --------------------------
        // 登入流程
        // --------------------------
        if ($account === "" || $password === "") {
            $error = "請輸入帳號和密碼";
        } else {
            // 從 users 資料表查帳號
            $sql = "SELECT users_ID, users_name, password 
                    FROM users
                    WHERE account = ?
                    LIMIT 1";
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) {
                die("SQL 錯誤：" . $mysqli->error);
            }

            $stmt->bind_param("s", $account);
            $stmt->execute();
            $stmt->bind_result($uid, $uname, $db_pwd);

            if ($stmt->fetch()) {

                $login_ok = false;

                // 1) 先用 password_verify() 檢查（hash 版）
                if (password_verify($password, $db_pwd)) {
                    $login_ok = true;
                } 
                // 2) 若不通，再用「明碼」比較（給舊資料用），成功就順便升級為 hash
                elseif ($password === $db_pwd) {
                    $login_ok = true;

                    // 立刻升級密碼為 hash，之後就走 password_verify()
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt->close();

                    $upd = $mysqli->prepare("UPDATE users SET password = ? WHERE users_ID = ?");
                    if ($upd) {
                        $upd->bind_param("si", $new_hash, $uid);
                        $upd->execute();
                        $upd->close();
                    }
                }

                if ($login_ok) {
                    // 登入成功，寫入 Session
                    $_SESSION["users_ID"]   = $uid;
                    $_SESSION["users_name"] = $uname;

                    header("Location: /test_frontend/home/home.php");
                    exit;
                } else {
                    $error = "帳號或密碼錯誤";
                    $stmt->close();
                }

            } else {
                $error = "帳號不存在";
                $stmt->close();
            }
        }
    }
}

$mysqli->close();

// 導覽列頭像字，這頁正常情況不會用到（因為已登入就被導回首頁），只是防呆放著
$avatar_text = isset($_SESSION["users_name"]) && $_SESSION["users_name"] !== ""
    ? mb_substr($_SESSION["users_name"], 0, 1, "UTF-8")
    : "U";
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>登入 / 註冊</title>
<style>
:root{
    --green-dark: #0b4a45;
    --green: #0f6b64;
    --mint: #dff6f3;
    --purple: #3b2f66;
    --card: rgba(255,255,255,0.04);
    --glass: rgba(255,255,255,0.03);
    --accent: #0c524b;
    font-family: 'Helvetica Neue', Arial, sans-serif;
}

body{
    margin:0;
    font-family: "PingFang TC", sans-serif;
    background: #d7eaeb;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

/* Top nav */
.topbar{
    position: fixed;
    top:0;
    left:0;
    width:100%;
    background:linear-gradient(90deg,var(--purple),#3a3a66);
    padding:18px 24px;
    border-bottom:6px solid #114f47;
    z-index:100;
}
.nav{
    max-width:1200px;
    margin:0 auto;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.logo{
    font-size:27px;
    font-weight:700;
    color:#dceceb;
}
.menu{
    display:flex;
    gap:28px;
    align-items:center;
}
.menu a{
    color:#dceceb;
    text-decoration:none;
    padding:8px 6px;
}
.menu a:hover{
    opacity:0.8;
}

/* User bubble */
.user-circle{
    width:40px;
    height:40px;
    border-radius:50%;
    background:#dceceb;
    color:#333;
    display:flex;
    justify-content:center;
    align-items:center;
    font-weight:bold;
    cursor:default;
}

/* Dropdown */
.dropdown{
    position:relative;
}
.dropdown-menu{
    display:none;
    position:absolute;
    top:100%;
    left:0;
    background:#4b5b73;
    padding:10px 0;
    border-radius:4px;
    min-width:160px;
    z-index:9999;
}
.dropdown-menu a{
    display:block;
    color:#cfe8e3;
    padding:8px 16px;
    text-decoration:none;
}
.dropdown-menu a:hover{
    background:#3a4560;
}
.dropdown.open .dropdown-menu{
    display:block;
}

/* Login container */
.login-container {
    width: 400px;
    padding: 40px;
    background: white;
    border-radius: 20px;
    box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
    text-align: center;
    margin-top: 120px;
}

.login-container h2 {
    margin-bottom: 30px;
}

/* 表單欄位 */
.login-container input {
    width: 80%;
    padding: 12px;
    margin: 8px 0;
    border-radius: 6px;
    border: 1px solid #b5c7c7;
    font-size: 16px;
}

.login-container button {
    width: 85%;
    padding: 12px;
    margin-top: 20px;
    border-radius: 6px;
    border: none;
    background: #2d3361;
    color: white;
    font-size: 18px;
    cursor: pointer;
}

.login-container button:hover {
    background: #41478b;
}

/* 錯誤訊息 + 動畫 */
.error-msg {
    color: #d93025;
    margin-top: 10px;
    min-height: 18px;
    opacity: 0;
    transform: translateY(-4px);
    transition: opacity .25s ease, transform .25s ease;
}
.error-msg.show{
    opacity: 1;
    transform: translateY(0);
    animation: shake 0.25s ease;
}
@keyframes shake {
    0%   { transform: translateX(0);   }
    25%  { transform: translateX(-4px);}
    50%  { transform: translateX(4px); }
    75%  { transform: translateX(-2px);}
    100% { transform: translateX(0);  }
}

.switch-mode {
    margin-top: 20px;
    font-size: 14px;
}
.switch-mode a{
    color:#2d3361;
    text-decoration:none;
    font-weight:bold;
    cursor:pointer;
}

/* 註冊額外欄位預設隱藏（由 JS 控制顯示） */
.field-register{
    display:none;
}
</style>
</head>
<body>

<header class="topbar">
    <div class="nav">
      <div class="logo">健身小能手</div>

      <nav class="menu">
        <a href="/test_frontend/home/home.php">首頁</a>
        <a href="/test_frontend/home/about.html">關於我們</a>

        <div class="dropdown">
          <a class="drop-toggle">動作檢測 ▾</a>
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

        <!-- 這頁理論上只會在「未登入」時出現，但還是用 PHP 產出頭像字，方便之後擴充 -->
        <div class="user-circle"><?php echo htmlspecialchars($avatar_text); ?></div>
      </nav>
    </div>
</header>

<div class="login-container">
    <h2 id="formTitle"><?php echo ($mode === "register") ? "會員註冊" : "會員登入"; ?></h2>

    <!-- 真正送到後端的表單 -->
    <form method="post" action="" id="authForm">
        <input type="hidden" name="mode" id="modeInput"
               value="<?php echo htmlspecialchars($mode); ?>">

        <!-- 註冊專用：使用者名稱 -->
        <input type="text"
               class="field-register"
               id="nameInput"
               name="users_name"
               placeholder="暱稱 / 姓名"
               value="<?php echo htmlspecialchars($users_name); ?>">

        <!-- 帳號 -->
        <input type="text"
               name="account"
               id="accountInput"
               placeholder="帳號"
               value="<?php echo htmlspecialchars($account); ?>">

        <!-- 密碼 -->
        <input type="password"
               name="password"
               id="pwdInput"
               placeholder="密碼">

        <!-- 註冊專用：再次輸入密碼 -->
        <input type="password"
               class="field-register"
               id="pwd2Input"
               name="password2"
               placeholder="再次輸入密碼">

        <button type="submit" id="submitBtn">
            <?php echo ($mode === "register") ? "註冊" : "登入"; ?>
        </button>
    </form>

    <div class="error-msg <?php echo $error ? 'show' : ''; ?>" id="errorMsg">
        <?php echo htmlspecialchars($error); ?>
    </div>

    <div class="switch-mode">
        <span id="switchText">
            <?php echo ($mode === "register") ? "已有帳號？" : "沒有帳號？"; ?>
        </span>
        <a id="switchLink">
            <?php echo ($mode === "register") ? "登入" : "註冊"; ?>
        </a>
    </div>
</div>

<script>
// Dropdown：純前端開關
document.querySelectorAll(".drop-toggle").forEach(btn=>{
    btn.addEventListener("click", (e)=>{
        e.stopPropagation();
        btn.parentElement.classList.toggle("open");
    });
});
document.addEventListener("click", ()=>{
    document.querySelectorAll(".dropdown").forEach(d=>d.classList.remove("open"));
});

// ---- 登入 / 註冊模式切換 ----
let mode      = "<?php echo ($mode === "register") ? "register" : "login"; ?>";
const modeInput   = document.getElementById("modeInput");
const formTitle   = document.getElementById("formTitle");
const submitBtn   = document.getElementById("submitBtn");
const switchText  = document.getElementById("switchText");
const switchLink  = document.getElementById("switchLink");
const nameInput   = document.getElementById("nameInput");
const pwd2Input   = document.getElementById("pwd2Input");
const errorMsg    = document.getElementById("errorMsg");

function applyMode(){
    if(mode === "register"){
        formTitle.textContent = "會員註冊";
        submitBtn.textContent = "註冊";
        switchText.textContent = "已有帳號？";
        switchLink.textContent = "登入";
        modeInput.value = "register";
        nameInput.style.display = "block";
        pwd2Input.style.display = "block";
    }else{
        formTitle.textContent = "會員登入";
        submitBtn.textContent = "登入";
        switchText.textContent = "沒有帳號？";
        switchLink.textContent = "註冊";
        modeInput.value = "login";
        nameInput.style.display = "none";
        pwd2Input.style.display = "none";
    }
    // 切換模式時，把錯誤訊息收掉
    errorMsg.classList.remove("show");
    errorMsg.textContent = "";
}

switchLink.addEventListener("click", ()=>{
    mode = (mode === "login") ? "register" : "login";
    applyMode();
});

applyMode();
</script>

</body>
</html>
