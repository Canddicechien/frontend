<?php
session_start();
$isLoggedIn = isset($_SESSION["users_ID"]);
$user_name  = $_SESSION["users_name"] ?? "";
$avatar_text = $user_name !== "" ? mb_substr($user_name, 0, 1, "UTF-8") : "U";
?>
<!doctype html>
<html lang="zh-Hant">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>運動姿勢檢測網站</title>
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

    *{box-sizing:border-box;}

    html, body{
      margin:0;
      max-width:100%;
      overflow-x:hidden;
      background:var(--green-dark);
      color:#eef2f1;
    }

    img{
      max-width:100%;
      height:auto;
      display:block;
    }

    /* Top nav */
    .topbar{
      background:linear-gradient(90deg,var(--purple),#3a3a66);
      padding:18px 24px;
      border-bottom:6px solid #114f47;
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
      font-size:27px;
      font-weight:700;
    }
    .menu{
      display:flex;
      gap:28px;
      align-items:center;
      flex-wrap:wrap;
    }
    .menu a{
      color:#dceceb;
      text-decoration:none;
      padding:8px 6px;
      white-space:nowrap;
    }

    /* Dropdown */
    .dropdown{ position:relative; }
    .dropdown-menu{
      display:none;
      position:absolute;
      top:40px;
      left:0;
      background:var(--accent);
      padding:18px;
      border-radius:4px;
      min-width:160px;
      z-index:9999;
    }
    .dropdown-menu a{
      display:block;
      color:#cfe8e3;
      padding:8px 6px;
      text-decoration:none;
    }
    .dropdown.open .dropdown-menu{
      display:block;
    }

    .user-badge{
      width:32px;
      height:32px;
      border-radius:50%;
      background:#4b5b73;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      font-size:14px;
      font-weight:600;
      margin-right:6px;
    }

    /* Hero */
    .hero{
      max-width:1200px;
      margin:30px auto;
      padding:0 20px;
      display:grid;
      grid-template-columns:minmax(0, 1fr) 420px;
      gap:28px;
      align-items:center;
    }
    .hero-left{
      background:#cfcfcf;
      height:min(56vh, 560px);
      border-radius:6px;
      display:flex;
      align-items:center;
      justify-content:center;
      overflow:hidden;
      padding:20px;
    }
    .hero-left img {
      width: 100%;
      max-width: 400px;
      height: auto;
      object-fit: contain;
    }
    .hero-right{
      background:var(--mint);
      color:var(--accent);
      padding:36px;
      border-radius:8px;
      min-height:320px;
      position:relative;
    }
    .small-label{
      font-size:14px;
      color:#6b8a87;
      margin-bottom:10px;
    }
    h1{
      font-size:44px;
      margin:6px 0 12px;
    }
    p.lead{
      font-size:22px;
      margin:0 0 26px;
      color:var(--accent);
    }
    .cta{
      display:inline-block;
      background:var(--accent);
      color:#fff;
      padding:14px 28px;
      border-radius:36px;
      text-decoration:none;
    }

    /* Grid of cards */
    .grid-wrap{
      max-width:1100px;
      margin:40px auto 60px;
      padding:0 20px 40px;
    }
    .grid-title{
      text-align:center;
      font-size:34px;
      margin-bottom:18px;
    }
    .grid{
      display:grid;
      grid-template-columns:repeat(2, minmax(0, 1fr));
      gap:22px;
    }
    .card{
      background:rgba(255,255,255,0.03);
      padding:22px;
      border-radius:10px;
      display:flex;
      gap:18px;
      align-items:center;
      min-height:120px;
      cursor:pointer;
    }
    .card-icon{
      width:120px;
      height:120px;
      background:#0b2b29;
      border-radius:10px;
      display:flex;
      align-items:center;
      justify-content:center;
      flex-shrink:0;
      overflow:hidden;
    }
    .card h3{
      margin:0;
      font-size:28px;
    }
    .card p{
      margin:6px 0 0;
      color:#cfe8e3;
      font-size:18px;
    }

    /* Responsive */
    @media (max-width:1000px){
      .hero{
        grid-template-columns:1fr;
      }
      .hero-right{
        order:2;
      }
      .hero-left{
        order:1;
        height:320px;
      }
      .grid{
        grid-template-columns:1fr;
      }
    }

    @media (max-width:600px){
      .topbar{
        padding:12px 16px;
      }
      .nav{
        flex-direction:column;
        align-items:flex-start;
      }
      .hero-right{
        padding:24px;
      }
      h1{
        font-size:32px;
      }
      p.lead{
        font-size:18px;
      }
      .grid-title{
        font-size:26px;
      }
      .card h3{
        font-size:22px;
      }
      .card p{
        font-size:16px;
      }
      .card-icon{
        width:100px;
        height:100px;
      }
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

        <?php if (!$isLoggedIn): ?>
          <!-- 未登入：只顯示登入 -->
          <a href="/test_frontend/login.php">登入</a>
        <?php endif; ?>

        <!-- 動作檢測 -->
        <div class="dropdown">
          <a href="#">動作檢測 ▾</a>
          <div class="dropdown-menu">
            <a href="/test_frontend/DeepSquat.php">深蹲</a>
            <a href="/test_frontend/HurdleStep.php">跨欄</a>
            <a href="/test_frontend/InlineLunge.php">直線前蹲</a>
            <a href="/test_frontend/ShoulderMobility.php">肩部活動</a>
            <a href="/test_frontend/ActiveStraight_LegRaise.php">主動直膝抬腿</a>
            <a href="/test_frontend/TrunkStabilityPush_up.php">軀幹穩定伏地挺身</a>
            <a href="/test_frontend/RotaryStability.php">軀幹穩定性</a>
          </div>
        </div>

        <?php if ($isLoggedIn): ?>
        <!-- 已登入：顯示用戶下拉 -->
        <div class="dropdown">
          <a href="#" class="user-toggle">
            <span class="user-badge"><?php echo htmlspecialchars($avatar_text); ?></span>
            <?php echo htmlspecialchars($user_name); ?> ▾
          </a>
          <div class="dropdown-menu">
            <a href="/test_frontend/history.php">歷史紀錄</a>
            <a href="/test_frontend/account.php">我的帳戶</a>
            <a href="/test_frontend/logout.php">登出</a>
          </div>
        </div>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main>
    <!-- Hero 區塊 -->
    <section class="hero">
      <div class="hero-left">
        <img src="/test_frontend/img/深蹲.png" alt="圖片抓不到">
      </div>

      <div class="hero-right">
        <div class="small-label">Reliable</div>
        <h1>運動姿勢檢測</h1>
        <p class="lead">Online Medical Services</p>
        <a class="cta" href="#grid">立即檢測</a>
      </div>
    </section>

    <!-- Grid of cards -->
<section id="grid" class="grid-wrap">
  <div class="grid-title">選擇上傳檢測動作</div>
  <div class="grid">

    <div class="card">
      <a class="card-icon" href="/test_frontend/DeepSquat.php">
        <img src="/test_frontend/img/深蹲.png" alt="">
      </a>
      <div>
        <h3>深蹲</h3>
        <p>DeepSquat</p>
      </div>
    </div>

    <div class="card">
      <a class="card-icon" href="/test_frontend/HurdleStep.php">
        <img src="/test_frontend/img/跨欄.png" alt="">
      </a>
      <div>
        <h3>跨欄</h3>
        <p>HurdleStep</p>
      </div>
    </div>

    <div class="card">
      <a class="card-icon" href="/test_frontend/InlineLunge.php">
        <img src="/test_frontend/img/直線前蹲.png" alt="">
      </a>
      <div>
        <h3>直線前蹲</h3>
        <p>InlineLunge</p>
      </div>
    </div>

    <div class="card">
      <a class="card-icon" href="/test_frontend/ShoulderMobility.php">
        <img src="/test_frontend/img/肩部活動.png" alt="">
      </a>
      <div>
        <h3>肩部活動</h3>
        <p>ShoulderMobility</p>
      </div>
    </div>

    <div class="card">
      <a class="card-icon" href="/test_frontend/ActiveStraight_LegRaise.php">
        <img src="/test_frontend/img/主動直膝抬腿.png" alt="">
      </a>
      <div>
        <h3>主動直膝抬腿</h3>
        <p>ActiveStraight-LegRaise</p>
      </div>
    </div>

    <div class="card">
      <a class="card-icon" href="/test_frontend/TrunkStabilityPush_up.php">
        <img src="/test_frontend/img/軀幹穩定伏地挺身.png" alt="">
      </a>
      <div>
        <h3>軀幹穩定伏地挺身</h3>
        <p>TrunkStabilityPush-up</p>
      </div>
    </div>

    <div class="card">
      <a class="card-icon" href="/test_frontend/RotaryStability.php">
        <img src="/test_frontend/img/軀幹穩定性.png" alt="">
      </a>
      <div>
        <h3>軀幹穩定性</h3>
        <p>RotaryStability</p>
      </div>
    </div>

  </div>
</section>

  </main>

  <script>
    // Dropdown 點擊控制
    document.querySelectorAll(".dropdown > a").forEach(btn => {
      btn.addEventListener("click", function(e){
        e.preventDefault();
        const parent = this.parentElement;
        parent.classList.toggle("open");
        document.querySelectorAll(".dropdown").forEach(d => {
          if (d !== parent) d.classList.remove("open");
        });
      });
    });

    // 點外面關閉 dropdown
    document.addEventListener("click", function(e){
      if (!e.target.closest(".dropdown")) {
        document.querySelectorAll(".dropdown").forEach(d => d.classList.remove("open"));
      }
    });
  </script>

</body>
</html>
