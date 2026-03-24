<?php
session_start();
require_once 'includes/db.php';
if (isset($_SESSION['user_id'])) { header("Location: admin/dashboard.php"); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']); $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]); $user = $stmt->fetch();
    if ($user && $password === $user['password']) {
        $_SESSION['user_id'] = $user['id']; $_SESSION['username'] = $user['username']; $_SESSION['role'] = $user['role'];
        header("Location: admin/dashboard.php"); exit;
    } else { $error = "Invalid username or password."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Member Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body {
            font-family:'DM Sans',sans-serif;
            min-height:100vh;
            background: linear-gradient(135deg, #0f2444 0%, #1d4ed8 60%, #3b82f6 100%);
            display:flex; flex-direction:column; align-items:center; justify-content:center;
            padding:1rem;
            position:relative; overflow:hidden;
        }
        /* Background decorative circles */
        body::before, body::after {
            content:''; position:absolute; border-radius:50%;
            background:rgba(255,255,255,.04);
        }
        body::before { width:500px;height:500px;top:-150px;right:-150px; }
        body::after  { width:350px;height:350px;bottom:-100px;left:-100px; }

        @keyframes floatUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        @keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.05)} }

        .login-card {
            background:white;
            border-radius:20px;
            box-shadow:0 25px 60px rgba(0,0,0,.25), 0 8px 20px rgba(0,0,0,.1);
            width:100%; max-width:420px;
            padding:2.5rem;
            animation: floatUp .5s cubic-bezier(.4,0,.2,1) both;
            position:relative; z-index:1;
        }
        .login-icon-wrap {
            width:72px; height:72px;
            background:linear-gradient(135deg,#1d4ed8,#3b82f6);
            border-radius:18px;
            display:grid; place-items:center;
            margin:0 auto 1.25rem;
            box-shadow:0 8px 24px rgba(29,78,216,.35);
            animation: pulse 3s ease infinite;
        }
        .login-title {
            font-family:'DM Serif Display',serif;
            font-size:1.75rem; text-align:center;
            color:#1e293b; margin-bottom:.35rem;
        }
        .login-sub { text-align:center; color:#94a3b8; font-size:.875rem; margin-bottom:2rem; }
        .login-label {
            display:block; font-size:.72rem; font-weight:700;
            letter-spacing:.07em; text-transform:uppercase;
            color:#64748b; margin-bottom:.4rem;
        }
        .login-input {
            width:100%; border:1.5px solid #e2e8f0; background:#f8fafc;
            padding:.75rem 1rem; border-radius:10px;
            font-size:.9rem; font-family:'DM Sans',sans-serif; color:#1e293b;
            outline:none; transition:border-color .18s, box-shadow .18s, background .18s;
        }
        .login-input:focus {
            border-color:#3b82f6; background:white;
            box-shadow:0 0 0 3px rgba(59,130,246,.12);
        }
        .login-btn {
            width:100%; padding:.8rem; border:none; border-radius:10px;
            background:linear-gradient(135deg,#1d4ed8,#3b82f6);
            color:white; font-size:.95rem; font-weight:700;
            font-family:'DM Sans',sans-serif; cursor:pointer;
            box-shadow:0 4px 16px rgba(29,78,216,.3);
            transition:transform .18s, box-shadow .18s;
        }
        .login-btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(29,78,216,.4); }
        .login-btn:active { transform:translateY(0); }
        .login-error {
            background:#fef2f2; border:1px solid #fecaca; border-left:4px solid #ef4444;
            color:#991b1b; padding:.75rem 1rem; border-radius:10px;
            font-size:.875rem; margin-bottom:1.25rem;
            animation: floatUp .3s ease both;
        }
        .login-hint {
            text-align:center; margin-top:1rem;
            font-size:.78rem; color:#94a3b8;
        }
        .login-footer {
            position:relative; z-index:1;
            margin-top:2rem; text-align:center;
            color:rgba(255,255,255,.5); font-size:.8rem;
            padding: 0 1rem;
        }
        .login-footer a { color:rgba(255,255,255,.7); text-decoration:none; }
        .login-footer a:hover { color:white; }
        .field-group { margin-bottom:1.25rem; }
        /* ── Responsive ── */
        @media (max-width: 480px) {
            .login-card { padding: 2rem 1.5rem; border-radius: 16px; }
            .login-title { font-size: 1.5rem; }
            .login-icon-wrap { width: 60px; height: 60px; }
            .login-icon-wrap svg { width: 26px; height: 26px; }
        }
        @media (max-width: 360px) {
            .login-card { padding: 1.5rem 1.1rem; }
            .login-title { font-size: 1.35rem; }
            .login-input { padding: .65rem .85rem; font-size: .85rem; }
        }
        @media (min-height: 800px) {
            body { padding: 2rem 1rem; }
        }
        @media (max-height: 600px) {
            .login-icon-wrap { display: none; }
            .login-card { padding: 1.5rem; }
            body { justify-content: flex-start; padding-top: 1.5rem; }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-icon-wrap">
            <svg width="32" height="32" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <h1 class="login-title">Welcome Back</h1>
        <p class="login-sub">Sign in to Member Management System</p>

        <?php if ($error): ?>
        <div class="login-error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field-group">
                <label class="login-label">Username</label>
                <input class="login-input" name="username" type="text" required placeholder="Enter username" autocomplete="username">
            </div>
            <div class="field-group">
                <label class="login-label">Password</label>
                <input class="login-input" name="password" type="password" required placeholder="Enter password" autocomplete="current-password">
            </div>
            <button class="login-btn" type="submit">Sign In →</button>
        </form>
        <p class="login-hint">Default credentials: <strong>admin</strong> / <strong>admin123</strong></p>
    </div>

    <div class="login-footer">
        🕊️ MMS &nbsp;|&nbsp;
        Coordinators: OLIVIER NDIHOKUBWAYO
        <a href="tel:0786718716">0786718716</a>
        &nbsp;|&nbsp; NYIRABIZIMANA CONNSESSA
    </div>
</body>
</html>
