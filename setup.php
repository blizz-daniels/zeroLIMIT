<?php
declare(strict_types=1);

define('JOAM_INSTALLING', true);
require_once __DIR__ . '/bootstrap.php';
require_once APP_PRIVATE . '/install.php';

$token = (string)app_setting('setup_token');
if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
    http_response_code(404);
    exit('Page not found.');
}
header('X-Robots-Tag: noindex, nofollow');

$error = null;
$installed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedToken = $_POST['setup_token'] ?? null;
    if (!is_string($submittedToken) || !hash_equals($token, $submittedToken)) {
        http_response_code(403);
        exit('The setup token is incorrect.');
    }
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || in_array($email, JOAM_DEFAULT_ADMINS, true)) {
        $error = 'Enter your administrator email address.';
    } elseif (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Use a password of at least 12 characters and at most 72 bytes.';
    } else {
        try {
            install_store($email, $password, hash('sha256', $token));
            $installed = true;
        } catch (DomainException $problem) {
            $error = $problem->getMessage();
        } catch (Throwable $problem) {
            error_log('JOAM setup: ' . $problem);
            $error = 'Setup could not finish. Verify the database settings and PHP extensions, then check the hosting error log.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>JOAM Collection setup</title>
<h1>JOAM Collection setup</h1>
<?php if ($installed): ?>
    <p>Setup finished. Clear the setup token in the private settings file and remove setup.php from the document root.</p>
    <p><a href="admin.php">Sign in to the admin panel</a> or <a href="index.php">open the store</a>.</p>
<?php else: ?>
    <?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif; ?>
    <form method="post">
        <?=csrf_input()?>
        <p><label>Setup token <input type="password" name="setup_token" required autocomplete="off"></label></p>
        <p><label>Administrator email <input type="email" name="email" required maxlength="150" autocomplete="username"></label></p>
        <p><label>Administrator password <input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label></p>
        <button>Set up JOAM Collection</button>
    </form>
<?php endif; ?>
</html>
