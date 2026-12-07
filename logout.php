<?php
session_start();

// 清除所有 Session
session_unset();
session_destroy();

// 回登入頁
header("Location:/test_frontend/login.php");
exit;
