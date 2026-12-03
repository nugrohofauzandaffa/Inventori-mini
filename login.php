<?php
require_once "config/auth.php";

if (sudah_login()) {
    header("Location: index.php");
    exit;
}

$errors = [];
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $errors[] = "Sesi form tidak valid. Silakan coba lagi.";
    }

    if ($username === "" || $password === "") {
        $errors[] = "Username dan password wajib diisi.";
    }

    if (empty($errors)) {
        $stmt = $koneksi->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($user_id, $db_username, $db_password);

        if ($stmt->fetch() && password_verify($password, $db_password)) {
            if (password_needs_rehash($db_password, PASSWORD_DEFAULT)) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $koneksi->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $new_hash, $user_id);
                $update->execute();
                $update->close();
            }

            $stmt->close();

            $_SESSION["user_id"] = (int) $user_id;
            $_SESSION["username"] = $db_username;
            session_regenerate_id(true);
            $_SESSION["flash"] = [
                "type" => "success",
                "message" => "Selamat datang, " . $db_username . "."
            ];

            $koneksi->close();
            header("Location: index.php");
            exit;
        }

        $stmt->close();
        $errors[] = "Username atau password salah.";
    }
}

$csrf_token = buat_csrf_token();
include "includes/header.php";
?>

<div class="auth-card">
    <div class="card">
        <h1 class="auth-title">Masuk</h1>
        <p class="auth-subtitle">Masuk untuk mengelola data barang.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" maxlength="50"
                       value="<?= htmlspecialchars($username) ?>" autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Masuk</button>
            </div>
        </form>

        <p class="auth-footer">Belum punya akun? <a href="register.php">Registrasi</a></p>
    </div>
</div>

<?php
$koneksi->close();
include "includes/footer.php";
?>
