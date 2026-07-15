<?php
// cadastro.php - Solicitação de Cadastro ToX²
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('pcre.jit', 0);

require_once 'config.php';

$msg = "";
$sucesso = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    if ($nome && $email && strlen($senha) >= 6) {
        // Verificar se o e-mail já existe
        $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->execute([$email]);
        
        if ($stmt_check->fetch()) {
            $msg = "<p class='text-red-500 font-medium bg-red-50 p-3 rounded-xl text-center text-sm'>Este e-mail já está cadastrado.</p>";
        } else {
            // Criptografar a senha com hash seguro
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            
            // Inserir como 'pendente'
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, status) VALUES (?, ?, ?, 'pendente')");
            if ($stmt->execute([$nome, $email, $senha_hash])) {
                $sucesso = true;
                $msg = "<div class='text-green-600 bg-green-50 p-4 rounded-xl text-sm text-center font-medium'>
                            <strong>Solicitação enviada!</strong><br>
                            Seu cadastro foi recebido e está aguardando a aprovação de um administrador da ToX².
                        </div>";
            } else {
                $msg = "<p class='text-red-500 font-medium bg-red-50 p-3 rounded-xl text-center text-sm'>Erro ao processar cadastro. Tente novamente.</p>";
            }
        }
    } else {
        $msg = "<p class='text-red-500 font-medium bg-red-50 p-3 rounded-xl text-center text-sm'>Preencha todos os campos. A senha deve ter no mínimo 6 caracteres.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - ToX²</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">

    <div class="bg-white p-8 md:p-10 rounded-2xl w-full max-w-md shadow-[0_4px_25px_rgba(0,0,0,0.05)] border border-gray-100">
        
        <h1 class="text-3xl font-bold text-center text-[#1e1b4b] mb-2 tracking-tight">Criar conta</h1>
        <p class="text-center text-gray-400 text-sm mb-6">Solicite acesso à infraestrutura ToX²</p>

        <?php echo $msg; ?>

        <?php if (!$sucesso): ?>
        <form method="POST" class="space-y-5 mt-4">
            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1.5">Nome Completo</label>
                <input type="text" name="nome" required class="w-full bg-white border border-gray-300 rounded-xl px-4 py-3 text-gray-800 focus:outline-none focus:border-[#6366f1] focus:ring-1 focus:ring-[#6366f1] transition">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1.5">E-mail</label>
                <input type="email" name="email" required class="w-full bg-white border border-gray-300 rounded-xl px-4 py-3 text-gray-800 focus:outline-none focus:border-[#6366f1] focus:ring-1 focus:ring-[#6366f1] transition">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-500 mb-1.5">Senha</label>
                <div class="relative">
                    <input type="password" id="senha" name="senha" required class="w-full bg-white border border-gray-300 rounded-xl pl-4 pr-10 py-3 text-gray-800 focus:outline-none focus:border-[#6366f1] focus:ring-1 focus:ring-[#6366f1] transition">
                    <button type="button" onclick="alternarSenha()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600">
                        <i id="icone-olho" class="far fa-eye text-lg"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-[#6366f1] hover:bg-[#4f46e5] text-white font-bold py-3.5 rounded-xl transition shadow-lg shadow-indigo-600/20 text-center mt-2">
                Solicitar Cadastro
            </button>
        </form>
        <?php endif; ?>

        <div class="text-center mt-8">
            <span class="text-sm text-gray-600">Já tem uma conta? <a href="admin.php" class="font-bold text-[#6366f1] hover:underline">Entrar</a></span>
        </div>
    </div>

    <script>
        function alternarSenha() {
            const campoSenha = document.getElementById('senha');
            const iconeOlho = document.getElementById('icone-olho');
            if (campoSenha.type === 'password') {
                campoSenha.type = 'text';
                iconeOlho.classList.remove('fa-eye');
                iconeOlho.classList.add('fa-eye-slash');
            } else {
                campoSenha.type = 'password';
                iconeOlho.classList.remove('fa-eye-slash');
                iconeOlho.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
