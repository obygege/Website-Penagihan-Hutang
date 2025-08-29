<?php
session_start();
require_once '../koneksi/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $identifier = trim($_POST['email-username']);
    $password = trim($_POST['password']);

    if (empty($identifier) || empty($password)) {
        header("Location: ../index.php?message=Email/Username dan Password wajib diisi.");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../user/dashboard.php");
            }
            exit();

        } else {
            header("Location: ../index.php?message=Email/Username atau Password salah.");
            exit();
        }
    } else {
        header("Location: ../index.php?message=Email/Username atau Password salah.");
        exit();
    }

    $stmt->close();
    $conn->close();

} else {
    header("Location: ../index.php");
    exit();
}
?>