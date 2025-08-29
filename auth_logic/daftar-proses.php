<?php

require_once '../koneksi/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = 'user';

    if (empty($username) || empty($email) || empty($password)) {
        header("Location: ../daftar.php?message=Please fill in all fields.");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../daftar.php?message=Invalid email format.");
        exit();
    }

    $stmt_check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt_check->bind_param("ss", $username, $email);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        header("Location: ../daftar.php?message=Username or email already exists.");
        $stmt_check->close();
        $conn->close();
        exit();
    }
    
    $stmt_check->close();

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt_insert->bind_param("ssss", $username, $email, $hashed_password, $role);

    if ($stmt_insert->execute()) {
        header("Location: ../index.php");
        exit(); 
    } else {
        header("Location: ../daftar.php?message=Error: " . $stmt_insert->error);
    }

    $stmt_insert->close();
    $conn->close();

} else {
    header("Location: ../daftar.php");
    exit();
}
?>