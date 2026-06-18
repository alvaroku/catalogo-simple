<?php
// =============================================
// Test rápido para generar y verificar passwords
// Uso:
//   - Navegador: http://localhost:8001/test.php
//   - CLI: php test.php "MiPassword123"
// =============================================

$password = $argv[1] ?? ($_POST['password'] ?? ($_GET['password'] ?? '123!'));
$hash = password_hash($password, PASSWORD_BCRYPT);
$matches = password_verify($password, $hash);

if (PHP_SAPI === 'cli') {
    echo "Password real: {$password}" . PHP_EOL;
    echo "Hash: {$hash}" . PHP_EOL;
    echo "Verifica: " . ($matches ? 'SI' : 'NO') . PHP_EOL;
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Password</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f8f0f5; color:#3d1430; padding:40px; }
        .card { max-width:720px; margin:0 auto; background:#fff; border-radius:16px; padding:24px; box-shadow:0 10px 30px rgba(0,0,0,.08); }
        h1 { margin-top:0; color:#b3125d; }
        label { display:block; margin:18px 0 8px; font-weight:700; }
        input { width:100%; padding:12px 14px; border:1px solid #e5b8cf; border-radius:10px; font-size:16px; }
        button { margin-top:16px; background:#e91e8c; color:#fff; border:0; padding:12px 18px; border-radius:10px; font-size:16px; cursor:pointer; }
        pre { background:#fff4fa; border:1px solid #f0c2da; padding:16px; border-radius:12px; white-space:pre-wrap; word-break:break-word; }
        .hint { color:#7a5b6d; font-size:14px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Generador y verificador de Password</h1>
        <p class="hint">Escribe una contraseña real. El hash que ves abajo es el valor que se guarda en la base de datos; en el login debes escribir la contraseña real, no el hash.</p>

        <form method="POST">
            <label for="password">Password</label>
            <input id="password" name="password" type="text" value="<?= htmlspecialchars($password, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
            <button type="submit">Generar hash</button>
        </form>

        <label>Contraseña real</label>
        <pre><?= htmlspecialchars($password, ENT_QUOTES, 'UTF-8') ?></pre>

        <label>Hash generado</label>
        <pre><?= htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') ?></pre>

        <label>Verificación</label>
        <pre><?= $matches ? 'SI, el hash coincide con la contraseña real.' : 'NO, no coincide.' ?></pre>
    </div>
</body>
</html>
