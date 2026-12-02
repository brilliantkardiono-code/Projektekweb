<?php
require __DIR__ . '/../config/bootstrap.php';
require_user();

$errors = [];
$selectedBarang = 0;
$selectedGudang = 0;
$jumlah = '';
$catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $selectedBarang = (int)($_POST['barang_id'] ?? 0);
    $selectedGudang = (int)($_POST['gudang_id'] ?? 0);
    $jumlah = (string)($_POST['jumlah'] ?? '');
    $catatan = trim((string)($_POST['catatan'] ?? ''));
    $jumlahPermintaan = (int)$jumlah;

    if ($selectedBarang < 1 || $selectedGudang < 1 || $jumlahPermintaan < 1) {
        $errors[] = 'Pilih barang, gudang, dan jumlah minimal 1.';
    }
    else {
        $checkBarang = $pdo->prepare('SELECT id FROM barang WHERE id = ?');
        $checkBarang->execute([$selectedBarang]);

        $checkGudang = $pdo->prepare('SELECT id FROM gudang WHERE id = ?');
        $checkGudang->execute([$selectedGudang]);

        if (!$checkBarang->fetch() || !$checkGudang->fetch()) {
            $errors[] = 'Barang atau gudang tidak valid.';
        }
        else {
            $pdo->beginTransaction();

            try {
                $stmt = $pdo->prepare('INSERT INTO permintaan (user_id, catatan) VALUES (?, ?)');
                $stmt->execute([current_user()['id'], $catatan ?: null]);
                $requestId = (int)$pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    'INSERT INTO detail_permintaan (permintaan_id, barang_id, gudang_id, jumlah)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$requestId, $selectedBarang, $selectedGudang, $jumlahPermintaan]);

                $pdo->commit();
                flash('success', 'Permintaan berhasil dikirim dan menunggu persetujuan admin.');
                redirect('/user/riwayat.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Permintaan gagal disimpan.';
            }
        }
    }
}

$barang = $pdo->query(
    'SELECT id, kode_barang, nama_barang, satuan
     FROM barang
     ORDER BY nama_barang'
)->fetchAll();

$gudang = $pdo->query(
    'SELECT id, nama_gudang
     FROM gudang
     ORDER BY nama_gudang'
)->fetchAll();

page_header('Buat Permintaan');
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">DISTRIBUSI</span>
        <h1>Buat Permintaan Barang</h1>
        <p>Permintaan akan diperiksa oleh admin sebelum stok dikeluarkan.</p>
    </div>
</div>

<div class="form-card">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <?php if (!$barang || !$gudang): ?>
        <div class="alert alert-warning">
            Data barang atau gudang belum tersedia. Hubungi admin.
        </div>
    <?php else: ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?>

            <div class="form-grid">
                <label>
                    Barang
                    <select name="barang_id" required>
                        <option value="">Pilih barang</option>
                        <?php foreach ($barang as $item): ?>
                            <option value="<?= (int)$item['id'] ?>" <?= $selectedBarang === (int)$item['id'] ? 'selected' : '' ?>>
                                <?= e($item['kode_barang'] . ' — ' . $item['nama_barang'] . ' (' . $item['satuan'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Gudang
                    <select name="gudang_id" required>
                        <option value="">Pilih gudang</option>
                        <?php foreach ($gudang as $warehouse): ?>
                            <option value="<?= (int)$warehouse['id'] ?>" <?= $selectedGudang === (int)$warehouse['id'] ? 'selected' : '' ?>>
                                <?= e($warehouse['nama_gudang']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <label>
                Jumlah
                <input type="number" name="jumlah" min="1" step="1" value="<?= e($jumlah) ?>" required>
            </label>

            <label>
                Catatan (opsional)
                <textarea
                    name="catatan"
                    rows="3"
                    maxlength="1000"
                    placeholder="Tuliskan alasan atau kebutuhan barang"
                ><?= e($catatan) ?></textarea>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Kirim Permintaan</button>
                <a class="btn btn-outline" href="/user/riwayat.php">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php page_footer(); ?>
