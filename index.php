<?php
session_start();
require 'dbcon.php';

if (isset($_SESSION["user_id"], $_SESSION["user_name"])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$signinEmail = "";
$forgotMessage = "";
$forgotEmail = "";
$showForgot = false;
$messageClass = "login-error";
$messageRole = "alert";

if (($_GET["registered"] ?? "") === "1") {
    $message = "Account created successfully. You can now sign in.";
    $messageClass = "login-success";
    $messageRole = "status";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $message = "";
    $messageClass = "login-error";
    $messageRole = "alert";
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
    } elseif ($action === "forgot") {
        $showForgot = true;
        $postedEmail = $_POST["forgotEmail"] ?? "";
        $forgotEmail = is_string($postedEmail)
            ? strtolower(trim($postedEmail))
            : "";
        $newPassword = $_POST["newPassword"] ?? "";
        $confirmPassword = $_POST["confirmPassword"] ?? "";

        if (!is_string($newPassword) || strlen($newPassword) < 8) {
            $forgotMessage = "New password must be at least 8 characters.";
        } elseif (!is_string($confirmPassword) || $newPassword !== $confirmPassword) {
            $forgotMessage = "Passwords do not match.";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "SELECT id FROM users WHERE email = ? LIMIT 1"
                );
                $stmt->execute([$forgotEmail]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $update = $pdo->prepare(
                        "UPDATE users SET password = ? WHERE id = ?"
                    );
                    $update->execute([$hashedPassword, (int)$user["id"]]);
                    $forgotMessage = "Password updated successfully. You can now sign in.";
                } else {
                    $forgotMessage = "No account was found with that email.";
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $forgotMessage = "Unable to reset password right now. Please try again.";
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
    <title>Owner Sign In</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css?v=202612040011">
</head>
<body>

<div class="container login-card" id="container">
    <!-- SIGN IN FORM -->
    <div class="form-container sign-in-container<?= $showForgot ? " is-hidden" : "" ?>">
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

            <div class="forgot-row">
                <button id="showForgotButton" class="forgot-link" type="button">
                    Forgot password?
                </button>
            </div>

            <?php if ($message !== ""): ?>
                <p class="form-message <?= $messageClass ?>" role="<?= $messageRole ?>" aria-live="polite">
                    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <button class="login-submit" type="submit">SIGN IN</button>
            <p class="login-account-row">
                Don't have an account?
                <a class="login-account-link" href="register.php">Create account</a>
            </p>
        </form>
    </div>

    <!-- FORGOT PASSWORD FORM -->
    <div id="forgotContainer" class="form-container forgot-container<?= $showForgot ? " is-visible" : "" ?>">
        <form id="forgotForm" class="login-form" method="post">
            <button id="backToSigninButton" class="back-link" type="button">&larr; Back to sign in</button>

            <h1>Reset Password</h1>
            <p class="login-subtitle">Enter your account email and choose a new password.</p>

            <input type="hidden" name="action" value="forgot">
            <div class="login-field">
                <label for="forgotEmail">Email</label>
                <input id="forgotEmail" type="email" name="forgotEmail"
                       value="<?= htmlspecialchars($forgotEmail, ENT_QUOTES, "UTF-8") ?>"
                       autocomplete="email" required>
            </div>

            <div class="login-field">
                <label for="newPassword">New Password</label>
                <div class="password-input-wrapper">
                    <input id="newPassword" type="password" name="newPassword"
                           autocomplete="new-password" minlength="8" required>
                    <button class="password-toggle reset-password-toggle" type="button"
                            aria-label="Show new password" aria-pressed="false"
                            aria-controls="newPassword">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="login-field">
                <label for="confirmPassword">Confirm Password</label>
                <div class="password-input-wrapper">
                    <input id="confirmPassword" type="password" name="confirmPassword"
                           autocomplete="new-password" minlength="8" required>
                    <button class="password-toggle reset-password-toggle" type="button"
                            aria-label="Show confirm password" aria-pressed="false"
                            aria-controls="confirmPassword">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <?php if ($forgotMessage !== ""): ?>
                <p class="form-message<?= str_starts_with($forgotMessage, "Password updated") ? " login-success" : " login-error" ?>" role="status" aria-live="polite">
                    <?= htmlspecialchars($forgotMessage, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <button class="login-submit" type="submit">RESET PASSWORD</button>
        </form>
    </div>
</div>

<script>
const passwordInput = document.getElementById("signinPassword");
const passwordToggle = document.getElementById("passwordToggle");
const signinForm = document.getElementById("signinForm");

signinForm.addEventListener("submit", () => {
    const submitButton = signinForm.querySelector(".login-submit");
    submitButton.disabled = true;
    submitButton.classList.add("is-submitting");
    submitButton.setAttribute("aria-busy", "true");
    submitButton.textContent = "SIGNING IN...";
});

passwordToggle.addEventListener("click", () => {
    const showPassword = passwordInput.type === "password";
    passwordInput.type = showPassword ? "text" : "password";
    passwordToggle.setAttribute("aria-pressed", String(showPassword));
    passwordToggle.setAttribute(
        "aria-label",
        showPassword ? "Hide password" : "Show password"
    );
});

const signinContainer = document.querySelector(".sign-in-container");
const forgotContainer = document.getElementById("forgotContainer");
const showForgotButton = document.getElementById("showForgotButton");
const backToSigninButton = document.getElementById("backToSigninButton");

showForgotButton.addEventListener("click", () => {
    signinContainer.classList.add("is-hidden");
    forgotContainer.classList.add("is-visible");
    document.getElementById("forgotEmail").focus();
});

backToSigninButton.addEventListener("click", () => {
    forgotContainer.classList.remove("is-visible");
    signinContainer.classList.remove("is-hidden");
    document.getElementById("signinEmail").focus();
});

document.querySelectorAll(".reset-password-toggle").forEach((toggle) => {
    toggle.addEventListener("click", () => {
        const input = document.getElementById(toggle.getAttribute("aria-controls"));
        const showPassword = input.type === "password";
        input.type = showPassword ? "text" : "password";
        toggle.setAttribute("aria-pressed", String(showPassword));
        toggle.setAttribute(
            "aria-label",
            showPassword
                ? `Hide ${input.id === "newPassword" ? "new" : "confirm"} password`
                : `Show ${input.id === "newPassword" ? "new" : "confirm"} password`
        );
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="script.js"></script>
</body>
</html>