<?php
require __DIR__ . '/../config/bootstrap.php';
require_admin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'generate_reset_code') {
        $statement = $pdo->prepare(
            "SELECT id FROM users WHERE id = ? AND role = 'user'"
        );
        $statement->execute([$id]);

        if (!$statement->fetch()) {
            $errors[] = 'Kode reset hanya dapat dibuat untuk akun user yang valid.';
        } else {
            $code = bin2hex(random_bytes(16));
            $pdo->beginTransaction();

            try {
                $statement = $pdo->prepare(
                    'DELETE FROM password_reset_codes WHERE user_id = ?'
                );
                $statement->execute([$id]);

                $statement = $pdo->prepare(
                    'INSERT INTO password_reset_codes (user_id, code_hash, expires_at, created_by)
                     VALUES (?, ?, ?, ?)'
                );
                $statement->execute([
                    $id,
                    hash('sha256', $code),
                    time() + 1800,
                    current_user()['id'],
                ]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            flash(
                'success',
                'Kode reset: ' . $code . '. Kode berlaku 30 menit; berikan hanya kepada user terkait.'
            );
            redirect('/admin/pengguna.php');
        }
    } else {
        $errors[] = 'Aksi tidak valid.';
    }
}

$rows = $pdo->query(
    'SELECT id, nama, email, role, created_at
     FROM users
     WHERE role = \'user\'
     ORDER BY id DESC'
)->fetchAll();

page_header('Pengguna');
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">PENGATURAN</span>
        <h1>Data Pengguna</h1>
        <p>Lihat akun dan buat kode reset password user. Nama dan role tidak dapat diubah di sini.</p>
    </div>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Terdaftar</th>
                <th>Kode Reset</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['nama']) ?></td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e(ucfirst($row['role'])) ?></td>
                    <td><?= e($row['created_at']) ?></td>
                    <td>
                        <?php if ($row['role'] === 'user'): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="action" value="generate_reset_code">
                                <button class="btn btn-outline btn-small">Buat Kode</button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr>
                    <td colspan="5" class="empty">Belum ada akun user.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php page_footer(); ?>
