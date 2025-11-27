<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: /dashboard.php');
    exit;
}

$pdo = null;
$error = '';
require_once __DIR__ . '/../src/db.php';
try { $pdo = db_connect_and_init(); } catch (Exception $e) { $error = 'Error de base de datos'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if ($pdo) {
        $user = db_get_user($pdo, $u);
        if ($user && password_verify($p, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $user['username'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Credenciales inválidas';
        }
    }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="login-container">
    <h1>Acceder</h1>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" class="form">
        <label>Usuario</label>
        <input type="text" name="username" required>
        <label>Contraseña</label>
        <input type="password" name="password" required>
        <button type="submit">Entrar</button>
    </form>
    <div class="hint">Usuario: admin, Contraseña: admin</div>
 </div>
</body></html>