<?php
require 'db.php';
require 'lang.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($full_name === '' || $email === '' || $password === '') {
        $message = t('err_required');
    } else {
        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $message = t('err_email_used');
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                "INSERT INTO users (full_name, email, password, preferred_lang) VALUES (?, ?, ?, ?)"
            );
            $insert->execute([$full_name, $email, $hashed, $lang]);
            $message = t('reg_success');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($dir) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(t('register')) ?></title>
</head>
<body>
    <header><?= renderLangSwitcher() ?></header>

    <h2><?= htmlspecialchars(t('register')) ?></h2>
    <?php if ($message !== ""): ?>
        <p><strong><?= htmlspecialchars($message) ?></strong></p>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <label><?= htmlspecialchars(t('full_name')) ?>:</label><br>
        <input type="text" name="full_name" required><br><br>

        <label><?= htmlspecialchars(t('email')) ?>:</label><br>
        <input type="email" name="email" required><br><br>

        <label><?= htmlspecialchars(t('password')) ?>:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit"><?= htmlspecialchars(t('sign_up_btn')) ?></button>
    </form>

    <p><?= htmlspecialchars(t('have_account')) ?> <a href="login.php"><?= htmlspecialchars(t('login')) ?></a></p>
</body>
</html>