<?php
session_start();
require 'dbcon.php';

if (isset($_SESSION["user_id"], $_SESSION["user_name"])) {
    header("Location: dashboard.php");
    exit;
}

if (!isset($_SESSION["register_csrf_token"])) {
    $_SESSION["register_csrf_token"] = bin2hex(random_bytes(32));
}

$name = "";
$email = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedToken = $_POST["csrfToken"] ?? "";
    $postedName = $_POST["name"] ?? "";
    $postedEmail = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirmPassword"] ?? "";

    $name = is_string($postedName) ? trim($postedName) : "";
    $email = is_string($postedEmail)
        ? strtolower(trim($postedEmail))
        : "";
    $nameLength = preg_match_all('/./us', $name);

    if (
        !is_string($postedToken)
        || !hash_equals($_SESSION["register_csrf_token"], $postedToken)
    ) {
        $message = "This form has expired. Refresh the page and try again.";
    } elseif ($name === "" || $nameLength === false || $nameLength > 100) {
        $message = "Enter a name of up to 100 characters.";
    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 100
    ) {
        $message = "Enter a valid email address of up to 100 characters.";
    } elseif (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        $message = "Password must be between 8 and 72 bytes.";
    } elseif (!is_string($confirmPassword) || $password !== $confirmPassword) {
        $message = "Passwords do not match.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);

            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $message = "An account with that email already exists.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
                );
                $insert->execute([$name, $email, $hashedPassword]);

                unset($_SESSION["register_csrf_token"]);
                header("Location: index.php?registered=1", true, 303);
                exit;
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $message = "An account with that email already exists.";
            } else {
                error_log($e->getMessage());
                $message = "Unable to create your account right now. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | StockWise</title>
    <link rel="stylesheet" href="style.css?v=202612040011">
</head>
<body>
<div class="container login-card" id="container">
    <div class="form-container">
        <form id="registerForm" class="login-form" method="post">
            <div class="login-brand">
                <span class="login-logo" aria-hidden="true">B</span>
                <span class="login-brand-copy">
                    <strong>Blessed Pastore</strong>
                    <small>Sari-sari Store</small>
                </span>
            </div>

            <h1>Create Account</h1>
            <p class="login-subtitle">Create an account to manage your store.</p>

            <input type="hidden" name="csrfToken"
                   value="<?= htmlspecialchars($_SESSION["register_csrf_token"], ENT_QUOTES, "UTF-8") ?>">

            <div class="login-field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name"
                       value="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>"
                       autocomplete="name" maxlength="100" required>
            </div>

            <div class="login-field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                       autocomplete="email" maxlength="100" required>
            </div>

            <div class="login-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password"
                       autocomplete="new-password" minlength="8" maxlength="72" required>
            </div>

            <div class="login-field">
                <label for="confirmPassword">Confirm Password</label>
                <input id="confirmPassword" type="password" name="confirmPassword"
                       autocomplete="new-password" minlength="8" maxlength="72" required>
            </div>

            <?php if ($message !== ""): ?>
                <p class="form-message login-error" role="alert" aria-live="assertive">
                    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <button class="login-submit" type="submit">CREATE ACCOUNT</button>
            <p class="login-account-row">
                Already have an account?
                <a class="login-account-link" href="index.php">Sign in</a>
            </p>
        </form>
    </div>
</div>
</body>
</html>
