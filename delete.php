<?php
require_once "config/auth.php";
wajib_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

if (!csrf_valid($_POST["csrf_token"] ?? null)) {
    $_SESSION["flash"] = [
        "type" => "error",
        "message" => "Sesi form tidak valid. Silakan coba lagi."
    ];
    $koneksi->close();
    header("Location: index.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);

if ($id <= 0) {
    $_SESSION["flash"] = ["type" => "error", "message" => "ID barang tidak valid."];
} else {
    $stmt = $koneksi->prepare("DELETE FROM barang WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $_SESSION["flash"] = ["type" => "success", "message" => "Barang berhasil dihapus."];
    } else {
        $_SESSION["flash"] = ["type" => "error", "message" => "Barang tidak ditemukan."];
    }

    $stmt->close();
}

$koneksi->close();
header("Location: index.php");
exit;
