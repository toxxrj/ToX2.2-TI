<?php
// admin.php - Tela de Login Estruturada para a ToX²
session_start();
require_once 'config.php';

ini_set('pcre.jit', 0);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Se já estiver logado, redireciona direto para o painel
if (isset($_SESSION['logado_tox2']) && $_SESSION['logado_tox2'] === true) {
    header("Location: dashboard.php");
    exit;
}

$erro_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    if ($email && !empty($senha)) {
        // Busca o usuário pelo e-mail
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha'])) {
            // Verifica se a conta já foi liberada/aprovada pela gerência
            if ($user['status'] === 'aprovado') {
                $_SESSION['logado_tox2'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nome'] = $user['nome'];
                $_SESSION['user_cargo'] = $user['cargo']; // admin, gerente ou vendedor

                header("Location: dashboard.php");
                exit;
            } elseif ($user['status'] === 'pendente') {
                $erro_msg = "Sua conta está cadastrada, mas aguarda aprovação de um Administrador.";
            } else {
                $erro_msg = "Este acesso foi recusado ou desativado.";
            }
        } else {
            $erro_msg = "E-mail ou senha incorretos.";
        }
    } else {
        $erro_msg = "Por favor, preencha todos os campos corretamente.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ToX² | Autenticação</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-950 text-gray-100 font-sans min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-gray-900 border border-gray-800 rounded-2xl p-8 shadow-2xl space-y-6">
        
        <!-- Logo / Topo -->
        <div class="text-center">
            <h1 class="text-3xl font-black text-indigo-500 tracking-tight">ToX²</h1>
            <p class="text-gray-400 text-sm mt-1">Console de Operações Internas</p>
        </div>

        <!-- Alerta de Erro -->
        <?php if (!empty($erro_msg)): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-3.5 rounded-xl text-sm font-medium flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo $erro_msg; ?></span>
            </div>
        <?php endif; ?>

        <!-- Formulário de Login -->
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-400 mb-1.5 uppercase tracking-wider">E-mail Corporativo</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500">
                        <i class="fa-solid fa-envelope text-sm"></i>
                    </span>
                    <input type="email" name="email" required autocomplete="email" placeholder="nome@tox2.com" 
                        class="w-full bg-gray-950 border border-gray-700 rounded-xl pl-10 pr-4 py-3 text-sm text-white placeholder-gray-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider">Senha de Acesso</label>
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </span>
                    <input type="password" name="senha" required autocomplete="current-password" placeholder="••••••••" 
                        class="w-full bg-gray-950 border border-gray-700 rounded-xl pl-10 pr-4 py-3 text-sm text-white placeholder-gray-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                </div>
            </div>

            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm py-3 rounded-xl transition shadow-lg shadow-indigo-600/10 flex items-center justify-center gap-2">
                Entrar no Painel <i class="fa-solid fa-right-to-bracket text-xs"></i>
            </button>
        </form>

        <!-- Rodapé do Card -->
        <div class="text-center pt-2">
            <p class="text-xs text-gray-500">
                &copy; <?php echo date('Y'); ?> ToX² Plataformas. Todos os direitos reservados.
            </p>
        </div>

    </div>

</body>
</html>
