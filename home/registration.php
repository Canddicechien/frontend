<?php
session_start();
$conn = new mysqli("localhost", "root", "", "project_db");
if ($conn->connect_error) {
    die("連線失敗: " . $conn->connect_error);
}

if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $account = $_POST['account'];
    $password = $_POST['password'];

    // 密碼加密
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // 檢查帳號是否已存在
    $sql = "SELECT * FROM user WHERE account=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $account);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<p style='color:red;'>⚠️ 帳號已存在</p>";
    } else {
        $sql = "INSERT INTO user (user_name, account, password) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $name, $account, $hashed_password);
        if ($stmt->execute()) {
            header("Location:/frontend/home/login.php");
        } else {
            echo "<p style='color:red;'>❌ 註冊失敗</p>";
        }
    }
}
?>
<form method="post">
    姓名：<input type="text" name="name" required><br>
    帳號：<input type="text" name="account" required><br>
    密碼：<input type="password" name="password" required><br>
    <button type="submit" name="register">註冊</button>
</form>
