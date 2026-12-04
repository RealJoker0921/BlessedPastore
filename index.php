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
    <title>Blessed Pastore | Owner Sign In</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/login.css?v=202612042222">
</head>
<body>

<header class="site-header">
    <nav class="site-nav" aria-label="Main navigation">
        <a class="brand" href="index.php" aria-label="Blessed Pastore home">
            <span class="brand-mark" aria-hidden="true">B</span>
            <span>Blessed Pastore</span>
        </a>
        <a class="nav-cta" href="register.php">Create account</a>
    </nav>
</header>

<main class="page-main">
    <section class="hero" aria-labelledby="heroTitle">
        <div class="hero-copy">
            <p class="eyebrow"><span class="eyebrow-line"></span> INVENTORY MANAGEMENT FOR YOUR STORE</p>
            <h1 id="heroTitle"><span>KNOW YOUR</span><span class="headline-muted">STOCK.</span></h1>
            <p class="hero-description">
                Keep your shelves organized, track every sale, and make confident decisions for your store.
            </p>
            <p class="connection-status"><span class="status-dot"></span> Database connected</p>
        </div>

<section class="login-window" id="container" aria-label="Owner sign in">
    <div class="window-bar">
        <div class="window-dots" aria-hidden="true">
            <span class="window-dot dot-red"></span>
            <span class="window-dot dot-yellow"></span>
            <span class="window-dot dot-green"></span>
        </div>
        <span class="window-title">Blessed Pastore <span aria-hidden="true">·</span> Owner sign in</span>
        <span class="window-bar-spacer" aria-hidden="true"></span>
    </div>
    <div class="window-content">
        <div class="welcome-row">
            <div>
                <p class="window-kicker">OWNER PORTAL</p>
                <h2>Welcome back</h2>
            </div>
            <div class="mini-chart" aria-hidden="true">
                <span class="chart-bar chart-bar-1"></span>
                <span class="chart-bar chart-bar-2"></span>
                <span class="chart-bar chart-bar-3"></span>
                <span class="chart-bar chart-bar-4"></span>
                <span class="chart-bar chart-bar-5"></span>
                <span class="chart-bar chart-bar-6"></span>
                <span class="chart-bar chart-bar-7"></span>
            </div>
        </div>
    <!-- SIGN IN FORM -->
    <div class="form-container sign-in-container<?= $showForgot ? " is-hidden" : "" ?>">
        <form id="signinForm" class="login-form" method="post">
            <input type="hidden" name="action" value="signin">
            <div class="login-field">
                <label for="signinEmail">Email address</label>
                <div class="input-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="3.5" y="5.5" width="17" height="13" rx="2"></rect>
                        <path d="m4.5 7 7.5 5.5L19.5 7"></path>
                    </svg>
                    <input id="signinEmail" type="email" name="signinEmail"
                           value="<?= htmlspecialchars($signinEmail, ENT_QUOTES, "UTF-8") ?>"
                           placeholder="you@example.com" autocomplete="username" required>
                </div>
            </div>

            <div class="login-field">
                <label for="signinPassword">Password</label>
                <div class="input-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="4.5" y="10" width="15" height="10" rx="2"></rect>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v2"></path>
                    </svg>
                    <input id="signinPassword" type="password" name="signinPassword"
                           placeholder="Enter your password" autocomplete="current-password" required>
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

            <div class="form-options">
                <label class="remember-option">
                    <input type="checkbox">
                    <span>Remember me</span>
                </label>
                <button id="showForgotButton" class="forgot-link" type="button">
                    Forgot password?
                </button>
            </div>

            <?php if ($message !== ""): ?>
                <p class="form-message <?= $messageClass ?>" role="<?= $messageRole ?>" aria-live="polite">
                    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <button class="login-submit" type="submit">
                <span>Sign in</span>
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M5 12h14m-6-6 6 6-6 6"></path>
                </svg>
            </button>
        </form>
    </div>

    <!-- FORGOT PASSWORD FORM -->
    <div id="forgotContainer" class="form-container forgot-container<?= $showForgot ? " is-visible" : "" ?>">
        <form id="forgotForm" class="login-form" method="post">
            <button id="backToSigninButton" class="back-link" type="button">&larr; Back to sign in</button>

            <h2 class="reset-title">Reset password</h2>
            <p class="reset-description">Enter your account email and choose a new password.</p>

            <input type="hidden" name="action" value="forgot">
            <div class="login-field">
                <label for="forgotEmail">Email address</label>
                <div class="input-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="3.5" y="5.5" width="17" height="13" rx="2"></rect>
                        <path d="m4.5 7 7.5 5.5L19.5 7"></path>
                    </svg>
                    <input id="forgotEmail" type="email" name="forgotEmail"
                           value="<?= htmlspecialchars($forgotEmail, ENT_QUOTES, "UTF-8") ?>"
                           placeholder="you@example.com" autocomplete="email" required>
                </div>
            </div>

            <div class="login-field">
                <label for="newPassword">New Password</label>
                <div class="input-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="4.5" y="10" width="15" height="10" rx="2"></rect>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v2"></path>
                    </svg>
                    <input id="newPassword" type="password" name="newPassword"
                           placeholder="At least 8 characters" autocomplete="new-password" minlength="8" required>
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
                <div class="input-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="4.5" y="10" width="15" height="10" rx="2"></rect>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v2"></path>
                    </svg>
                    <input id="confirmPassword" type="password" name="confirmPassword"
                           placeholder="Re-enter your password" autocomplete="new-password" minlength="8" required>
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

            <button class="login-submit" type="submit">
                <span>Reset password</span>
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M5 12h14m-6-6 6 6-6 6"></path>
                </svg>
            </button>
        </form>
    </div>
    </div>
</div>

    </section>
</main>

<section class="feature-strip" aria-label="Blessed Pastore features">
    <div class="feature-grid">
        <article class="feature-item">
            <div><h2>Track stock</h2><p>Keep every item organized and up to date.</p></div>
        </article>
        <article class="feature-item">
            <div><h2>Record sales</h2><p>Log transactions as your store gets busy.</p></div>
        </article>
        <article class="feature-item">
            <div><h2>Low stock alerts</h2><p>Know when it is time to restock essentials.</p></div>
        </article>
        <article class="feature-item">
            <div><h2>Sales reports</h2><p>Review your store's performance over time.</p></div>
        </article>
    </div>
</section>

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
<script src="script.js"></script>
</body>
</html>