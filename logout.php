<?php
require_once "config/auth.php";

if (!sudah_login()) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_valid($_POST["csrf_token"] ?? null)) {
    $_SESSION["flash"] = [
        "type" => "error",
        "message" => "Permintaan logout tidak valid."
    ];
    header("Location: index.php");
    exit;
}

$_SESSION = [];
session_regenerate_id(true);
$_SESSION["flash"] = [
    "type" => "success",
    "message" => "Anda berhasil logout."
];

$koneksi->close();
header("Location: login.php");
exit;
