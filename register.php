<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullname === '' || $usernameInput === '' || $passwordInput === '' || $confirmPassword === '') {
        $error = "Please complete all fields.";
    } elseif (strlen($passwordInput) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($passwordInput !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$usernameInput]);

            if ($check->fetch()) {
                $error = "Username already exists.";
            } else {
                $hashedPassword = password_hash($passwordInput, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (fullname, username, password, role) VALUES (?, ?, ?, 'user')");
                $stmt->execute([$fullname, $usernameInput, $hashedPassword]);
                $success = "Account created successfully! You can now log in.";
            }
        } catch (PDOException $e) {
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Foundly</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #0f0a1a;
            padding: 20px;
        }
        .register-card {
            width: 100%;
            max-width: 420px;
            background: rgba(25, 18, 40, 0.6);
            border: 1px solid rgba(139, 92, 246, 0.15);
            padding: 45px 35px;
            border-radius: 16px;
            box-shadow: 0 0 40px rgba(139, 92, 246, 0.08);
        }
        .logo {
            text-align: center;
            font-size: 34px;
            font-weight: 700;
            color: #c4b5fd;
            margin-bottom: 8px;
        }
        .subtitle {
            text-align: center;
            color: #9ca3af;
            font-size: 15px;
            margin-bottom: 35px;
        }
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .error {
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .success {
            background: rgba(34, 197, 94, 0.1);
            color: #86efac;
            border: 1px solid rgba(34, 197, 94, 0.2);
        }
        label {
            display: block;
            margin: 18px 0 8px;
            font-size: 14px;
            font-weight: 500;
            color: #e5e7eb;
        }
        label:first-of-type { margin-top: 0; }
        input {
            width: 100%;
            padding: 14px 16px;
            background: rgba(17, 12, 28, 0.8);
            border: 1px solid rgba(139, 92, 246, 0.2);
            color: #e5e7eb;
            border-radius: 8px;
            outline: none;
            font-size: 15px;
            transition: 0.3s;
        }
        input::placeholder { color: #6b7280; }
        input:focus {
            border-color: #8b5cf6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
        }
        button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            background: linear-gradient(90deg, #7c3aed, #8b5cf6);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.3);
        }
        .login-link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #9ca3af;
        }
        .login-link a {
            color: #a78bfa;
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="register-card">
    <div class="logo">Foundly.</div>
    <p class="subtitle">Create your account</p>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="fullname" placeholder="Enter your full name" required>

        <label>Username</label>
        <input type="text" name="username" placeholder="Choose a username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="At least 8 characters" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Confirm your password" required>

        <button type="submit">CREATE ACCOUNT</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Login here</a>
    </div>
</div>
</body>
</html>
