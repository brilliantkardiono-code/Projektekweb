<?php
require __DIR__ . '/../config/bootstrap.php';
require_user();

$errors = [];
$userId = (int) current_user()['id'];

$statement = $pdo->prepare('SELECT email FROM users WHERE id = ? AND role = \'user\'');
$statement->execute([$userId]);
$account = $statement->fetch();

if (!$account) {
    http_response_code(403);
    exit('Akun user tidak ditemukan atau tidak memiliki akses.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if ($email !== $account['email']) {
        $errors[] = 'Email konfirmasi tidak sesuai dengan email akun ini.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password baru minimal 8 karakter.';
    }

    if ($password !== $passwordConfirmation) {
        $errors[] = 'Konfirmasi password baru tidak cocok.';
    }

    if (!$errors) {
        $statement = $pdo->prepare(
            'UPDATE users SET password = ? WHERE id = ? AND role = \'user\''
        );
        $statement->execute([
            password_hash($password, PASSWORD_DEFAULT),
            $userId,
        ]);

        if ($statement->rowCount() !== 1) {
            $errors[] = 'Password gagal diperbarui. Silakan coba lagi.';
        } else {
            flash('success', 'Password berhasil direset.');
            redirect('/user/dashboard.php');
        }
    }
}

page_header('Reset Password');
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">KEAMANAN AKUN</span>
        <h1>Reset Password</h1>
        <p>Konfirmasi email akun kamu sebelum membuat password baru.</p>
    </div>
</div>

<div class="form-card">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form-stack">
        <?= csrf_field() ?>

        <label>
            Konfirmasi email akun
            <input type="email" name="email" required autocomplete="email">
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

        <button class="btn btn-primary">Reset Password</button>
    </form>
</div>

<?php page_footer(); ?>
