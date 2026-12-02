<?php
require __DIR__ . '/config/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = $_POST['email'] ?? null;
    $code = $_POST['code'] ?? null;
    $password = $_POST['password'] ?? null;
    $passwordConfirmation = $_POST['password_confirmation'] ?? null;

    if (
        !is_string($email)
        || !is_string($code)
        || !is_string($password)
        || !is_string($passwordConfirmation)
    ) {
        $errors[] = 'Data reset tidak valid.';
    } else {
        $email = trim($email);
        $code = strtolower(trim($code));

        if (strlen($password) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        }

        if ($password !== $passwordConfirmation) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                "SELECT id FROM users WHERE email = ? AND role = 'user'"
            );
            $statement->execute([$email]);
            $account = $statement->fetch();
            $resetCode = null;

            if ($account && preg_match('/\A[a-f0-9]{32}\z/', $code)) {
                $statement = $pdo->prepare(
                    'SELECT code_hash, expires_at
                     FROM password_reset_codes
                     WHERE user_id = ?
                     FOR UPDATE'
                );
                $statement->execute([$account['id']]);
                $resetCode = $statement->fetch();
            }

            $validCode = $resetCode
                && (int) $resetCode['expires_at'] > time()
                && hash_equals($resetCode['code_hash'], hash('sha256', $code));

            if (!$validCode) {
                $pdo->rollBack();
                $errors[] = 'Email atau kode reset tidak valid atau sudah kedaluwarsa.';
            } else {
                $statement = $pdo->prepare(
                    "UPDATE users SET password = ? WHERE id = ? AND role = 'user'"
                );
                $statement->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    $account['id'],
                ]);

                if ($statement->rowCount() !== 1) {
                    $pdo->rollBack();
                    $errors[] = 'Email atau kode reset tidak valid atau sudah kedaluwarsa.';
                } else {
                    $statement = $pdo->prepare(
                        'DELETE FROM password_reset_codes WHERE user_id = ?'
                    );
                    $statement->execute([$account['id']]);
                    $pdo->commit();

                    flash('success', 'Password berhasil direset. Silakan login dengan password baru.');
                    redirect('/login.php');
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

page_header('Reset Password');
?>
<div class="auth-card">
    <span class="eyebrow">KEAMANAN AKUN</span>
    <h1>Reset Password</h1>
    <p>Masukkan email akun dan kode sekali pakai yang diberikan admin.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>
            Email akun
            <input type="email" name="email" required autocomplete="email">
        </label>
        <label>
            Kode dari admin
            <input name="code" required minlength="32" maxlength="32" autocomplete="one-time-code">
        </label>
        <label>
            Password baru
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
            <small>Minimal 8 karakter.</small>
        </label>
        <label>
            Konfirmasi password baru
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
        </label>
        <button class="btn btn-primary btn-full">Reset Password</button>
    </form>
</div>

<?php page_footer(); ?>
