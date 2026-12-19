<?php
require 'db.php';
require 'lang.php';

$message   = "";
$debugOtp  = "";
$stepEmail = trim($_POST['email'] ?? $_GET['email'] ?? '');

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? 'request_otp';

    if ($action === 'request_otp') {
        $email = trim($_POST['email'] ?? '');
        if ($email === '') {
            $message = t('err_required');
        } else {
            $uStmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $uStmt->execute([$email]);
            $user = $uStmt->fetch();

            if (!$user) {
                $message = t('err_user_not_found');
            } else {
                $otp       = (string) random_int(100000, 999999);
                // تاريخ الانتهاء من ساعة MySQL نفسها عشان يطابق المقارنة بـ NOW()
                $expiresAt = (string) $pdo->query('SELECT DATE_ADD(NOW(), INTERVAL 15 MINUTE)')->fetchColumn();

                $insOtp = $pdo->prepare(
                    "INSERT INTO password_resets (user_id, otp_code, expires_at, is_used) VALUES (?, ?, ?, 0)"
                );
                $insOtp->execute([$user['user_id'], $otp, $expiresAt]);

                // إرسال عبر mail() (يلتقطه Mailpit في Laragon محلياً)
                @mail($email, "Password Reset OTP", "Your OTP code is: {$otp}");

                $message  = t('otp_sent');
                $debugOtp = $otp;
                $stepEmail = $email;
            }
        }
    } elseif ($action === 'reset_password') {
        $email       = trim($_POST['email'] ?? '');
        $otp         = trim($_POST['otp_code'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';

        if ($email === '' || $otp === '' || $newPassword === '') {
            $message = t('err_required');
        } else {
            $sql = "SELECT pr.reset_id, pr.user_id
                    FROM password_resets pr
                    JOIN users u ON pr.user_id = u.user_id
                    WHERE u.email = ?
                      AND pr.otp_code = ?
                      AND pr.is_used = 0
                      AND pr.expires_at >= NOW()
                    ORDER BY pr.reset_id DESC
                    LIMIT 1";
            $chk = $pdo->prepare($sql);
            $chk->execute([$email, $otp]);
            $resetRow = $chk->fetch();

            if (!$resetRow) {
                $message = t('err_invalid_otp');
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

                $updUser = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $updUser->execute([$newHash, $resetRow['user_id']]);

                $markUsed = $pdo->prepare("UPDATE password_resets SET is_used = 1 WHERE reset_id = ?");
                $markUsed->execute([$resetRow['reset_id']]);

                $message = t('pwd_reset_done');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= htmlspecialchars($dir) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(t('forgot_password')) ?></title>
</head>
<body>
    <header><?= renderLangSwitcher() ?></header>

    <h2><?= htmlspecialchars(t('forgot_password')) ?></h2>
    <?php if ($message !== ""): ?>
        <p><strong><?= htmlspecialchars($message) ?></strong></p>
    <?php endif; ?>
    <?php if ($debugOtp !== ""): ?>
        <p>OTP (Dev): <strong><?= htmlspecialchars($debugOtp) ?></strong></p>
    <?php endif; ?>

    <h3>1. <?= htmlspecialchars(t('send_otp_btn')) ?></h3>
    <form method="POST" action="forgot_password.php">
        <input type="hidden" name="action" value="request_otp">
        <label><?= htmlspecialchars(t('email')) ?>:</label><br>
        <input type="email" name="email" value="<?= htmlspecialchars($stepEmail) ?>" required><br><br>
        <button type="submit"><?= htmlspecialchars(t('send_otp_btn')) ?></button>
    </form>

    <hr>

    <h3>2. <?= htmlspecialchars(t('verify_reset_btn')) ?></h3>
    <form method="POST" action="forgot_password.php">
        <input type="hidden" name="action" value="reset_password">
        <label><?= htmlspecialchars(t('email')) ?>:</label><br>
        <input type="email" name="email" value="<?= htmlspecialchars($stepEmail) ?>" required><br><br>

        <label><?= htmlspecialchars(t('otp_label')) ?>:</label><br>
        <input type="text" name="otp_code" maxlength="6" required><br><br>

        <label><?= htmlspecialchars(t('new_password')) ?>:</label><br>
        <input type="password" name="new_password" required><br><br>

        <button type="submit"><?= htmlspecialchars(t('verify_reset_btn')) ?></button>
    </form>

    <p><a href="login.php"><?= htmlspecialchars(t('login')) ?></a></p>
</body>
</html>