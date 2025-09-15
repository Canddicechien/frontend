<?php
session_start();
$conn = new mysqli("localhost", "root", "", "project_db");
if ($conn->connect_error) {
    die("連線失敗: " . $conn->connect_error);
}

if (isset($_POST['login'])) {
    $account = $_POST['account'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM user WHERE account=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $account);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_ID'] = $row['user_ID'];
            $_SESSION['user_name'] = $row['user_name'];
            header("Location:/frontend/home/home.php");
        } else {
            echo "<p style='color:red;'>❌ 密碼錯誤</p>";
        }
    } else {
        echo "<p style='color:red;'>❌ 帳號不存在</p>";
    }
}
?>
<form method="post">
    帳號：<input type="text" name="account" required><br>
    密碼：<input type="password" name="password" required><br>
    <button type="submit" name="login">登入</button>
</form>
