<?php
// config.php - Versão de Diagnóstico ToX²

// 1. Forçar o PHP a mostrar erros na tela, caso o servidor esteja escondendo
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$host = 'localhost';
$db   = 'tox2_db';
$user = 'toxx'; 
$pass = 'qws12axx';     
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
     // Se chegar aqui, a conexão funcionou!
} catch (\PDOException $e) {
     // Se falhar, vai parar a página e jogar o erro real na tela
     echo "<div style='background:#fee2e2; border:2px solid #ef4444; color:#991b1b; padding:20px; font-family:sans-serif; margin:20px; rounded:8px;'>";
     echo "<h2>🚨 Erro de Conexão com o Banco (ToX²):</h2>";
     echo "<p><strong>Mensagem:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
     echo "<p><strong>Dica:</strong> Verifique se o banco <code>tox2_db</code> foi criado e se o usuário tem acesso.</p>";
     echo "</div>";
     exit; // Para a execução do resto do site para podermos ler o erro
}
?>
