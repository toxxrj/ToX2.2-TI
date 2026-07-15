<?php
// gerar-senha.php - Forçar inserção/atualização do administrador
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('pcre.jit', 0);

require_once 'config.php';

$email = 'admin@tox2.com';
$senha_pura = 'adminToX2!';

// Gera o hash idêntico ao que o seu PHP espera na checagem
$senha_hash = password_hash($senha_pura, PASSWORD_DEFAULT);

try {
    // Tenta apagar se houver algum registro corrompido antigo com esse e-mail
    $pdo->prepare("DELETE FROM usuarios WHERE email = ?")->execute([$email]);
    
    // Insere o usuário com o hash limpo gerado pelo próprio servidor
    $stmt = $pdo->prepare("INSERT INTO usuarios (email, senha) VALUES (?, ?)");
    $stmt->execute([$email, $senha_hash]);
    
    echo "<h1 style='color:green; font-family:sans-serif;'>✓ Usuário configurado com sucesso!</h1>";
    echo "<p>E-mail: <strong>{$email}</strong></p>";
    echo "<p>Senha: <strong>{$senha_pura}</strong></p>";
    echo "<p>Delete este arquivo (<code>gerar-senha.php</code>) por segurança após testar.</p>";
} catch (\PDOException $e) {
    echo "<h1 style='color:red;'>Erro: " . $e->getMessage() . "</h1>";
}
?>
