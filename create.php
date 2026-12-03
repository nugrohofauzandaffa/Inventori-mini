<?php
require_once "config/auth.php";
wajib_login();

$errors = [];
$kode_barang = "";
$nama_barang = "";
$harga_barang = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $kode_barang = trim($_POST["kode_barang"] ?? "");
    $nama_barang = trim($_POST["nama_barang"] ?? "");
    $harga_barang = trim($_POST["harga_barang"] ?? "");

    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        $errors[] = "Sesi form tidak valid. Silakan coba lagi.";
    }

    if ($kode_barang === "") {
        $errors[] = "Kode barang wajib diisi.";
    }
    if ($nama_barang === "") {
        $errors[] = "Nama barang wajib diisi.";
    }
    if ($harga_barang === "") {
        $errors[] = "Harga barang wajib diisi.";
    } elseif (!is_numeric($harga_barang) || (float) $harga_barang < 0) {
        $errors[] = "Harga barang harus berupa angka dan tidak boleh negatif.";
    }

    if (empty($errors)) {
        $stmt = $koneksi->prepare("SELECT id FROM barang WHERE kode_barang = ?");
        $stmt->bind_param("s", $kode_barang);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Kode barang sudah digunakan.";
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $harga = number_format((float) $harga_barang, 2, ".", "");
        $stmt = $koneksi->prepare("INSERT INTO barang (kode_barang, nama_barang, harga_barang) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $kode_barang, $nama_barang, $harga);

        if ($stmt->execute()) {
            $_SESSION["flash"] = [
                "type" => "success",
                "message" => "Barang berhasil ditambahkan."
            ];
            $stmt->close();
            $koneksi->close();
            header("Location: index.php");
            exit;
        }

        $errors[] = "Gagal menyimpan data: " . $stmt->error;
        $stmt->close();
    }
}

$csrf_token = buat_csrf_token();
include "includes/header.php";
?>

<div class="page-title">
    <h1>Tambah Barang</h1>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <form method="post" action="create.php" class="form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

        <div class="form-group">
            <label for="kode_barang">Kode Barang</label>
            <input type="text" id="kode_barang" name="kode_barang" maxlength="50"
                   value="<?= htmlspecialchars($kode_barang) ?>" required>
        </div>

        <div class="form-group">
            <label for="nama_barang">Nama Barang</label>
            <input type="text" id="nama_barang" name="nama_barang" maxlength="100"
                   value="<?= htmlspecialchars($nama_barang) ?>" required>
        </div>

        <div class="form-group">
            <label for="harga_barang">Harga Barang (Rp)</label>
            <input type="number" id="harga_barang" name="harga_barang" min="0" step="0.01"
                   value="<?= htmlspecialchars($harga_barang) ?>" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn" href="index.php">Batal</a>
        </div>
    </form>
</div>

<?php
$koneksi->close();
include "includes/footer.php";
?>
