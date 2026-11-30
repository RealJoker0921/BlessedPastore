<?php
session_start();
require 'dbcon.php';

if (isset($_SESSION["user_id"], $_SESSION["user_name"])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$signinEmail = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "signin") {
        $postedEmail = $_POST["signinEmail"] ?? "";
        $signinEmail = is_string($postedEmail)
            ? strtolower(trim($postedEmail))
            : "";
        $postedPassword = $_POST["signinPassword"] ?? "";
        $signinPassword = is_string($postedPassword) ? $postedPassword : "";

        try {
            $stmt = $pdo->prepare(
                "SELECT id, name, password FROM users WHERE email = ? LIMIT 1"
            );
            $stmt->execute([$signinEmail]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($signinPassword, $user["password"])) {
                session_regenerate_id(true);
                $_SESSION["user_id"] = (int)$user["id"];
                $_SESSION["user_name"] = $user["name"];
                header("Location: dashboard.php");
                exit;
            }

            $message = "Invalid email or password.";
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = "Unable to sign in right now. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Sign In</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>

<div class="container login-card" id="container">
    <!-- SIGN IN FORM -->
    <div class="form-container sign-in-container">
        <form id="signinForm" class="login-form" method="post">
            <div class="login-brand">
                <span class="login-logo" aria-hidden="true">B</span>
                <span class="login-brand-copy">
                    <strong>Blessed Pastore</strong>
                    <small>Sari-sari Store</small>
                </span>
            </div>

            <h1>Owner Sign In</h1>
            <p class="login-subtitle">Enter your credentials to manage your store.</p>

            <input type="hidden" name="action" value="signin">
            <div class="login-field">
                <label for="signinEmail">Email</label>
                <input id="signinEmail" type="email" name="signinEmail"
                       value="<?= htmlspecialchars($signinEmail, ENT_QUOTES, "UTF-8") ?>"
                       autocomplete="username" required>
            </div>

            <div class="login-field">
                <label for="signinPassword">Password</label>
                <div class="password-input-wrapper">
                    <input id="signinPassword" type="password" name="signinPassword"
                           autocomplete="current-password" required>
                    <button id="passwordToggle" class="password-toggle" type="button"
                            aria-label="Show password" aria-pressed="false"
                            aria-controls="signinPassword">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <?php if ($message !== ""): ?>
                <p class="form-message login-error" role="alert" aria-live="assertive">
                    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <button class="login-submit" type="submit">SIGN IN</button>
        </form>
    </div>
</div>

<script>
const passwordInput = document.getElementById("signinPassword");
const passwordToggle = document.getElementById("passwordToggle");

passwordToggle.addEventListener("click", () => {
    const showPassword = passwordInput.type === "password";
    passwordInput.type = showPassword ? "text" : "password";
    passwordToggle.setAttribute("aria-pressed", String(showPassword));
    passwordToggle.setAttribute(
        "aria-label",
        showPassword ? "Hide password" : "Show password"
    );
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="script.js"></script>
</body>
</html>