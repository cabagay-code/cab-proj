<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$pdo = null;
$dbFile = __DIR__ . '/db.php';

if (is_file($dbFile)) {
    require_once $dbFile;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    $userType = $_POST['user_type'] ?? '';

    if ($usernameInput === '' || $passwordInput === '' || $userType === '') {
        $error = 'Punan ang lahat ng patlang at piliin ang uri ng account.';
    } elseif (!$pdo instanceof PDO) {
        $error = 'Hindi makakonekta sa database. Tingnan ang db.php.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$usernameInput]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($passwordInput, $user['password'] ?? '')) {
                $actualRole = $user['role'] ?? 'user';
                
                if ($userType === 'admin' && $actualRole !== 'admin') {
                    $error = 'Hindi ka Admin! Piliin ang "Regular User".';
                } elseif ($userType === 'user' && $actualRole === 'admin') {
                    $error = 'Ikaw ay Admin! Piliin ang "Administrator".';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['fullname'] = $user['fullname'] ?? '';
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $actualRole;

                    if ($actualRole === 'admin') {
                        header('Location: admin.php');
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                }
            } else {
                $error = 'Maling username o password.';
            }
        } catch (PDOException $e) {
            $error = 'May problema sa pag-login. Subukan muli.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Foundly</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Segoe UI", Arial, sans-serif; }
        :root {
            --bg: #0c0a16; --purple: #8b5cf6; --plight: #c4b5fd;
            --panel: #171326; --border: #332747; --text: #f5f3ff;
            --muted: #a69ab9; --error-bg: rgba(251, 113, 133, 0.12); --error-text: #fda4af;
        }
        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: radial-gradient(circle at top right, #241541 0%, transparent 45%), var(--bg);
            padding: 20px;
        }
        .login-card {
            width: 100%; max-width: 420px;
            background: linear-gradient(145deg, #1c1730, #151122);
            border: 1px solid var(--border);
            padding: 45px 38px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(139, 92, 246, 0.15);
        }
        .logo {
            text-align: center;
            font-size: 36px;
            font-weight: 800;
            color: var(--plight);
            margin-bottom: 5px;
        }
        .logo span { color: white; }
        .subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 15px;
            margin-bottom: 30px;
        }
        .error {
            background: var(--error-bg);
            color: var(--error-text);
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            border: 1px solid rgba(251, 113, 133, 0.2);
        }
        label {
            display: block;
            margin: 18px 0 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text);
        }
        label:first-of-type { margin-top: 0; }
        input, select {
            width: 100%;
            padding: 13px 16px;
            background: #0f0d19;
            border: 1px solid var(--border);
            color: white;
            border-radius: 10px;
            outline: none;
            font-size: 15px;
            transition: 0.25s;
        }
        input::placeholder { color: #6b6080; }
        input:focus, select:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
        }
        button {
            width: 100%;
            padding: 14px;
            margin-top: 28px;
            background: linear-gradient(135deg, #8b5cf6, #6d28d9);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.25s;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.35);
        }
        .register-link {
            text-align: center;
            margin-top: 28px;
            font-size: 14px;
            color: var(--muted);
        }
        .register-link a {
            color: var(--plight);
            text-decoration: none;
            font-weight: 600;
        }
        .register-link a:hover {
            color: white;
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="logo">Foundly<span>.</span></div>
    <p class="subtitle">Mag-log in para magpatuloy</p>

    <?php if ($error !== ''): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label for="user_type">Ikaw ay?</label>
        <select id="user_type" name="user_type" required>
            <option value="">— Pumili ng uri —</option>
            <option value="user">👤 Regular User</option>
            <option value="admin">🔐 Administrator</option>
        </select>

        <label for="username">Username</label>
        <input id="username" type="text" name="username" placeholder="Ilagay ang username" required autocomplete="username">

        <label for="password">Password</label>
        <input id="password" type="password" name="password" placeholder="Ilagay ang password" required autocomplete="current-password">

        <button type="submit">MAG-LOG IN</button>
    </form>

    <div class="register-link">
        Wala pang account? <a href="register.php">Gumawa ng account</a>
    </div>
</div>
</body>
</html>
