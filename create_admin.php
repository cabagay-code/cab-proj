<?php
require_once 'db.php';

$error = "";
$success = "";
$adminExists = false;

try {
    $check = $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
    );

    $adminExists = (int) $check->fetchColumn() > 0;

} catch (PDOException $e) {
    die("Database error. Check your users table.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminExists) {

    $fullname = trim($_POST['fullname'] ?? '');
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if ($fullname === '' || $usernameInput === '' || $passwordInput === '') {
        $error = "Please complete all fields.";

    } elseif (strlen($passwordInput) < 8) {
        $error = "Password must be at least 8 characters.";

    } else {
        try {
            $checkUser = $pdo->prepare(
                "SELECT id FROM users WHERE username = ?"
            );
            $checkUser->execute([$usernameInput]);

            if ($checkUser->fetch()) {
                $error = "Username already exists.";
            } else {
                $hashedPassword = password_hash(
                    $passwordInput,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO users (fullname, username, password, role)
                     VALUES (?, ?, ?, 'admin')"
                );

                $stmt->execute([
                    $fullname,
                    $usernameInput,
                    $hashedPassword
                ]);

                $success = "Admin account created successfully!";
                $adminExists = true;
            }

        } catch (PDOException $e) {
            $error = "Unable to create admin account.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin | Foundly</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #211b3b;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 35px;
            border-radius: 15px;
        }

        h2 {
            text-align: center;
            color: #6041a5;
            margin-bottom: 10px;
        }

        p {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            background: #6041a5;
            color: white;
            border: none;
            border-radius: 7px;
            font-weight: bold;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 7px;
        }

        .error {
            background: #ffe5e5;
            color: #b00020;
        }

        .success {
            background: #e3f8e8;
            color: #176b32;
        }

        .warning {
            background: #fff2d8;
            color: #805500;
            padding: 15px;
            border-radius: 7px;
            text-align: center;
        }

        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #6041a5;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>FOUNDLY ADMIN</h2>
    <p>Create the first administrator account</p>

    <?php if ($error): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($adminExists): ?>

        <div class="warning">
            An administrator account already exists.
            Admin setup is now closed.
        </div>

        <a href="login.php">Go to Login</a>

    <?php else: ?>

        <form method="POST">

            <label>Full Name</label>
            <input type="text" name="fullname" required>

            <label>Username</label>
            <input type="text" name="username" required>

            <label>Password</label>
            <input type="password" name="password"
                   minlength="8" required>

            <button type="submit">CREATE ADMIN ACCOUNT</button>

        </form>

    <?php endif; ?>

</div>

</body>
</html>