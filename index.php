<?php
// index.php - Versão Oficial ToX²
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Ativando a conexão com o banco de dados
require_once 'config.php';

$msg = "";

// Processar formulário de contato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $telefone = filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS);
    $mensagem = filter_input(INPUT_POST, 'mensagem', FILTER_SANITIZE_SPECIAL_CHARS);

    if ($nome && $email && $telefone && $mensagem) {
        $sql = "INSERT INTO contatos (nome, email, telefone, mensagem) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$nome, $email, $telefone, $mensagem])) {
            $msg = "<p class='text-green-400 font-bold mb-4'>Obrigado! Nossa equipe ToX² entrará em contato em breve.</p>";
        } else {
            $msg = "<p class='text-red-400 font-bold mb-4'>Erro ao enviar. Tente novamente.</p>";
        }
    } else {
        $msg = "<p class='text-red-400 font-bold mb-4'>Por favor, preencha todos os campos corretamente.</p>";
    }
}

// Buscar serviços do banco de dados
$stmt = $pdo->query("SELECT * FROM servicos");
$servicos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ToX² | Domínios e Instalação de Servidores Profissionais</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans leading-normal tracking-normal">

    <!-- Header / Navbar -->
    <header class="border-b border-gray-800 sticky top-0 bg-gray-900/90 backdrop-blur z-50">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div class="text-2xl font-black tracking-wider text-indigo-500">ToX² <span class="text-white text-base font-normal">Sistemas</span></div>
            <nav class="hidden md:flex space-x-8 text-gray-400 font-medium">
                <a href="#solucoes" class="hover:text-white transition">Soluções</a>
                <a href="#planos" class="hover:text-white transition">Planos e Preços</a>
                <a href="#contato" class="hover:text-white transition">Fale com um Especialista</a>
            </nav>
            <a href="#contato" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg transition shadow-lg shadow-indigo-600/30">Orçamento Rápido</a>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="container mx-auto px-6 py-20 text-center md:text-left md:flex items-center justify-between">
        <div class="md:w-1/2 space-y-6">
            <span class="text-indigo-400 text-sm font-semibold tracking-widest uppercase">Infraestrutura Corporativa</span>
            <h1 class="text-4xl md:text-6xl font-extrabold leading-tight text-white">Domínios e Servidores de Alta Performance.</h1>
            <p class="text-gray-400 text-lg">Garantimos a estabilidade da sua empresa. Do registro do domínio ideal à configuração avançada de servidores Linux/Windows com MySQL. Segurança máxima para os seus dados.</p>
            <div class="pt-4">
                <a href="#planos" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-8 py-4 rounded-lg transition mr-4 shadow-lg shadow-indigo-600/30">Ver Nossos Planos</a>
                <a href="#contato" class="border border-gray-700 hover:border-gray-500 text-gray-300 font-bold px-8 py-4 rounded-lg transition">Saber Mais</a>
            </div>
        </div>
        <div class="md:w-1/2 mt-12 md:mt-0 flex justify-center">
            <div class="bg-gray-800 p-6 rounded-2xl shadow-2xl border border-gray-700 w-full max-w-md font-mono text-xs text-left text-indigo-300">
                <p class="text-gray-500">// ToX² Terminal Inicializado...</p>
                <p><span class="text-green-400">tox2@server:~$</span> apt install security-firewall vps-optimize</p>
                <p class="text-gray-400 mt-2">Aguardando configurações de rede...</p>
                <p class="text-green-400">[OK] Servidor MySQL provisionado com sucesso.</p>
                <p class="text-green-400">[OK] Domínio roteado e SSL ativado.</p>
                <p class="text-white mt-4 font-sans text-sm">Pronto para hospedar sua aplicação de negócios.</p>
            </div>
        </div>
    </section>

    <!-- Seção de Planos Puxados do MySQL -->
    <section id="planos" class="bg-gray-800/50 py-20 border-t border-b border-gray-800">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">Planos Prontos para Crescer</h2>
                <p class="text-gray-400">Escolha a infraestrutura ideal ou fale conosco para projetos sob medida.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php foreach($servicos as $servico): ?>
                    <div class="bg-gray-900 rounded-2xl p-8 border <?php echo $servico['destaque'] ? 'border-indigo-500 shadow-xl shadow-indigo-500/10' : 'border-gray-800'; ?> relative flex flex-col justify-between">
                        <?php if($servico['destaque']): ?>
                            <span class="absolute -top-3 right-6 bg-indigo-500 text-white text-xs font-bold uppercase px-3 py-1 rounded-full">Mais Vendido</span>
                        <?php endif; ?>
                        
                        <div>
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-widest"><?php echo htmlspecialchars($servico['categoria']); ?></span>
                            <h3 class="text-xl font-bold text-white mt-2"><?php echo htmlspecialchars($servico['nome_plano']); ?></h3>
                            <p class="text-gray-400 mt-4 text-sm leading-relaxed"><?php echo htmlspecialchars($servico['descricao']); ?></p>
                        </div>
                        
                        <div class="mt-8">
                            <div class="text-3xl font-black text-white">R$ <?php echo number_format($servico['preco'], 2, ',', '.'); ?><span class="text-sm font-normal text-gray-500"> /mês</span></div>
                            <a href="#contato" class="block text-center mt-6 w-full <?php echo $servico['destaque'] ? 'bg-indigo-600 hover:bg-indigo-700 text-white' : 'bg-gray-800 hover:bg-gray-700 text-gray-200'; ?> font-semibold py-3 rounded-xl transition">Contratar Plano</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Formulário de Contato Dinâmico -->
    <section id="contato" class="container mx-auto px-6 py-20 max-w-4xl">
        <div class="bg-gray-800/40 border border-gray-800 p-8 md:p-12 rounded-3xl shadow-xl">
            <div class="text-center md:text-left mb-8">
                <h2 class="text-3xl font-bold text-white">Precisa de um projeto customizado?</h2>
                <p class="text-gray-400 mt-2">Preencha o formulário e um engenheiro de infraestrutura da ToX² falará com você.</p>
            </div>

            <?php echo $msg; ?>

            <form action="#contato" method="POST" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-2">Seu Nome</label>
                        <input type="text" name="nome" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-indigo-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-2">E-mail Corporativo</label>
                        <input type="email" name="email" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-indigo-500 transition">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-2">Telefone / WhatsApp</label>
                    <input type="text" name="telefone" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-indigo-500 transition" placeholder="(00) 00000-0000">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-2">Fale sobre a sua necessidade</label>
                    <textarea name="mensagem" rows="4" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-4 py-3 text-white focus:outline-none focus:border-indigo-500 transition" placeholder="Ex: Preciso registrar o domínio da minha empresa e de uma instalação profissional de servidor linux com banco MySQL..."></textarea>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 rounded-xl transition shadow-lg shadow-indigo-600/20">Enviar Solicitação</button>
            </form>
        </div>
    </section>

    <!-- Rodapé -->
    <footer class="border-t border-gray-800 py-8 bg-gray-950 text-center text-sm text-gray-500">
        <div class="container mx-auto px-6">
            <p>&copy; 2026 ToX² Sistemas. Todos os direitos reservados. Foco em estabilidade e segurança.</p>
        </div>
    </footer>

</body>
</html>
