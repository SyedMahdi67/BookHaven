<?php

declare(strict_types=1);
session_start();

// Database configuration
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'book_haven';
const DB_USER = 'root';
const DB_PASS = '';

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $l = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $l;
}

function h(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['register'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');

    if ($email && $password && $role) {
        try {
            $db = pdo();

            if ($role === 'admin') {
                // Admin login
                $stmt = $db->prepare('SELECT id, name, email, password FROM users WHERE email = ? AND role = "admin"');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = 'admin';
                    header('Location: index.php');
                    exit;
                } else {
                    $error = 'Invalid admin credentials';
                }
            } elseif ($role === 'librarian') {
                // Librarian login
                $stmt = $db->prepare('SELECT id, name, email, password FROM users WHERE email = ? AND role = "librarian"');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = 'librarian';
                    header('Location: librarian.php');
                    exit;
                } else {
                    $error = 'Invalid librarian credentials';
                }
            } else {
                // User login
                $stmt = $db->prepare('SELECT id, name, email, password FROM users WHERE email = ?');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = 'user';
                    header('Location: user_dashboard.php');
                    exit;
                } else {
                    $error = 'Invalid email or password';
                }
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = 'Please fill all fields';
    }
}

// Handle registration
if (isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $subscription_reference = trim($_POST['subscription_reference'] ?? '');

    if ($name && $email && $password && $confirm_password && $phone) {
        if ($subscription_reference === '') {
            $error = 'Payment reference number is required.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } else {
            try {
                $db = pdo();
                // Check if user already exists
                $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'User with this email already exists';
                } else {
                    // Create new user (default role 'user')
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $subscription_fee = 1000.00;
                    $paid_until = date('Y-m-d', strtotime('+1 year'));
                    $stmt = $db->prepare('INSERT INTO users (name, email, password, role, phone, subscription_paid_until, subscription_fee, subscription_reference) VALUES (?, ?, ?, "user", ?, ?, ?, ?)');
                    $stmt->execute([$name, $email, $hashed_password, $phone, $paid_until, $subscription_fee, $subscription_reference]);
                    $user_id = $db->lastInsertId();
                    // Record payment
                    $stmt = $db->prepare('INSERT INTO payments(user_id, amount, type, description) VALUES(?,?,?,?)');
                    $stmt->execute([$user_id, $subscription_fee, 'subscription', 'Initial annual subscription fee, Ref: ' . $subscription_reference]);
                    flash('success', 'Registration successful! Please login.');
                    header('Location: login.php');
                    exit;
                }
            } catch (Exception $e) {
                $error = 'Registration error: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Please fill all fields';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Library Management System - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-900 via-purple-900 to-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo/Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-indigo-600 rounded-3xl mb-6 shadow-2xl">
                <span class="text-3xl">📚</span>
            </div>
            <h1 class="text-4xl font-bold text-white mb-3">Book Haven</h1>
        </div>

        <!-- Flash Messages -->
        <?php foreach (flashes() as $f): ?>
            <div class="mb-4 p-4 rounded-xl <?= $f['type'] === 'success' ? 'bg-emerald-500/10 text-emerald-300 ring-1 ring-emerald-500/30' : 'bg-rose-500/10 text-rose-300 ring-1 ring-rose-500/30' ?>">
                <?= h($f['msg']) ?>
            </div>
        <?php endforeach; ?>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="mb-4 p-4 rounded-xl bg-rose-500/10 text-rose-300 ring-1 ring-rose-500/30">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <div id="loginForm" class="bg-white/10 backdrop-blur-lg rounded-2xl p-8 ring-1 ring-white/20">
            <h2 class="text-2xl font-bold text-white mb-6 text-center">Sign In</h2>

            <form method="post" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Role</label>
                    <select name="role" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        <option value="">Select your role</option>
                        <option value="user">User</option>
                        <option value="librarian">Librarian</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Email</label>
                    <input type="email" name="email" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Password</label>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Enter your password">
                </div>

                <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-semibold py-3 px-4 rounded-xl transition duration-200">
                    Sign In
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-slate-400">
                    Don't have an account?
                    <button type="button" onclick="showRegister()" class="text-indigo-400 hover:text-indigo-300 font-medium">Sign Up</button>
                </p>
            </div>
        </div>

        <!-- Registration Form (Hidden by default) -->
        <div id="registerForm" class="bg-white/10 backdrop-blur-lg rounded-2xl p-8 ring-1 ring-white/20 mt-6 hidden">
            <h2 class="text-2xl font-bold text-white mb-6 text-center">Create Account</h2>

            <form method="post" class="space-y-4">
                <input type="hidden" name="register" value="1">

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Full Name</label>
                    <input type="text" name="name" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Enter your full name">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Email</label>
                    <input type="email" name="email" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Enter your email">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Phone Number</label>
                    <input type="text" name="phone" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Enter your phone number">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Password</label>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Create a password">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Confirm Password</label>
                    <input type="password" name="confirm_password" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Confirm your password">
                </div>

                <div class="mb-2 p-2 bg-yellow-100/10 text-yellow-400 rounded">Annual subscription fee: <b>BDT 1000</b> (required). Please pay and enter the payment reference number below.(Send Money-Bkash:01576423069)</div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Payment Reference Number</label>
                    <input type="text" name="subscription_reference" required
                        class="w-full px-4 py-3 rounded-xl bg-slate-800/50 border border-slate-700 text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Enter payment reference number">
                </div>
                <button type="submit"
                    class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold py-3 px-4 rounded-xl transition duration-200">
                    Create Account
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-slate-400">
                    Already have an account?
                    <button type="button" onclick="showLogin()" class="text-indigo-400 hover:text-indigo-300 font-medium">Sign In</button>
                </p>
            </div>
        </div>
    </div>

    <script>
        const loginFormEl = document.getElementById('loginForm');
        const registerFormEl = document.getElementById('registerForm');

        function showLogin() {
            if (!loginFormEl || !registerFormEl) return;
            registerFormEl.classList.add('hidden');
            loginFormEl.classList.remove('hidden');
            const first = loginFormEl.querySelector('input, select, button');
            if (first) first.focus();
            // Scroll into view (optional)
            loginFormEl.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        function showRegister() {
            if (!loginFormEl || !registerFormEl) return;
            loginFormEl.classList.add('hidden');
            registerFormEl.classList.remove('hidden');
            const first = registerFormEl.querySelector('input, select, button');
            if (first) first.focus();
            registerFormEl.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    </script>
</body>

</html>