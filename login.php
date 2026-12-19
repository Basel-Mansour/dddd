<?php
require 'db.php';
require 'lang.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = t('err_required');
    } else {
        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, password, preferred_lang FROM users WHERE email = ?"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            if (!empty($user['preferred_lang']) && in_array($user['preferred_lang'], ['ar', 'en'], true)) {
                $_SESSION['lang'] = $user['preferred_lang'];
            }
            header("Location: dashboard.php");
            exit;
        } else {
            $error = t('err_invalid_login');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($dir) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(t('login')) ?></title>
</head>
<body>
    <header><?= renderLangSwitcher() ?></header>

    <h2><?= htmlspecialchars(t('login')) ?></h2>
    <?php if ($error !== ""): ?>
        <p><strong><?= htmlspecialchars($error) ?></strong></p>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label><?= htmlspecialchars(t('email')) ?>:</label><br>
        <input type="email" name="email" required><br><br>

        <label><?= htmlspecialchars(t('password')) ?>:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit"><?= htmlspecialchars(t('login_btn')) ?></button>
    </form>

    <p><a href="forgot_password.php"><?= htmlspecialchars(t('forgot_password')) ?></a></p>
    <p><?= htmlspecialchars(t('no_account')) ?> <a href="register.php"><?= htmlspecialchars(t('register')) ?></a></p>
</body>
</html>