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
    $konfirmasi_password = $_POST["konfirmasi_password"] ?? "";

    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $errors[] = "Sesi form tidak valid. Silakan coba lagi.";
    }

    if ($username === "") {
        $errors[] = "Username wajib diisi.";
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $errors[] = "Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, atau underscore.";
    }

    if ($password === "") {
        $errors[] = "Password wajib diisi.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password minimal 8 karakter.";
    } elseif (strlen($password) > 72) {
        $errors[] = "Password maksimal 72 karakter.";
    }

    if ($konfirmasi_password !== $password) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }

    if (empty($errors)) {
        $stmt = $koneksi->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Username sudah digunakan.";
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $hash);

        if ($stmt->execute()) {
            $_SESSION["flash"] = [
                "type" => "success",
                "message" => "Registrasi berhasil. Silakan login."
            ];
            $stmt->close();
            $koneksi->close();
            header("Location: login.php");
            exit;
        }

        $errors[] = "Gagal menyimpan akun: " . $stmt->error;
        $stmt->close();
    }
}

$csrf_token = buat_csrf_token();
include "includes/header.php";
?>

<div class="auth-card">
    <div class="card">
        <h1 class="auth-title">Registrasi</h1>
        <p class="auth-subtitle">Buat akun baru untuk mulai menggunakan aplikasi.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" class="form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" minlength="3" maxlength="50"
                       pattern="[A-Za-z0-9_]+"
                       value="<?= htmlspecialchars($username) ?>" autocomplete="username" required>
                <small class="form-hint">3-50 karakter, hanya huruf, angka, atau underscore.</small>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72"
                       autocomplete="new-password" required>
                <small class="form-hint">Minimal 8 karakter.</small>
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">Konfirmasi Password</label>
                <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                       minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Daftar</button>
            </div>
        </form>

        <p class="auth-footer">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </div>
</div>

<?php
$koneksi->close();
include "includes/footer.php";
?>
