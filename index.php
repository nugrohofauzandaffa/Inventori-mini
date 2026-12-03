<?php
require_once "config/auth.php";
wajib_login();

$result = $koneksi->query("SELECT id, kode_barang, nama_barang, harga_barang FROM barang ORDER BY id DESC");

if (!$result) {
    die("Gagal memuat data barang: " . htmlspecialchars($koneksi->error));
}

include "includes/header.php";
?>

<div class="page-title">
    <h1>Daftar Barang</h1>
    <a class="btn btn-primary" href="create.php">+ Tambah Barang</a>
</div>

<div class="card">
    <?php if ($result->num_rows > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th class="text-right">Harga</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $row['id'] ?></td>
                            <td><?= htmlspecialchars($row['kode_barang']) ?></td>
                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td class="text-right">Rp <?= number_format((float) $row['harga_barang'], 0, ',', '.') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm" href="edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
                                    <form action="delete.php" method="post" onsubmit="return confirm('Hapus barang ini?');">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(buat_csrf_token()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">Belum ada data barang. <a href="create.php">Tambah barang pertama</a>.</p>
    <?php endif; ?>
</div>

<?php
$result->free();
$koneksi->close();
include "includes/footer.php";
?>
