<?php
// dashboard.php - Painel ToX² Completo com Níveis de Acesso, Equipe, Tickets e Pré-Cadastro
session_start();
require_once 'config.php';

ini_set('pcre.jit', 0);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['logado_tox2']) || $_SESSION['logado_tox2'] !== true) {
    header("Location: admin.php");
    exit;
}

$meu_id = $_SESSION['user_id'];
$meu_cargo = $_SESSION['user_cargo'] ?? 'vendedor';
$sucesso_msg = "";
$erro_msg = "";

// ==========================================
// AÇÃO 1: Cadastrar Novo Usuário (Admin/Gerente)
// ==========================================
if (isset($_POST['cadastrar_usuario']) && ($meu_cargo === 'admin' || $meu_cargo === 'gerente')) {
    $nome_novo = filter_input(INPUT_POST, 'nome_novo', FILTER_SANITIZE_SPECIAL_CHARS);
    $email_novo = filter_input(INPUT_POST, 'email_novo', FILTER_VALIDATE_EMAIL);
    $senha_nova = $_POST['senha_nova'] ?? '';
    $cargo_novo = $_POST['cargo_novo'] ?? 'vendedor';

    if ($meu_cargo === 'gerente' && $cargo_novo === 'admin') {
        $erro_msg = "Gerentes não podem cadastrar usuários Administradores.";
    } elseif ($nome_novo && $email_novo && strlen($senha_nova) >= 6) {
        $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->execute([$email_novo]);
        if ($stmt_check->fetch()) {
            $erro_msg = "O e-mail informado já está cadastrado.";
        } else {
            $senha_hash = password_hash($senha_nova, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, status, cargo) VALUES (?, ?, ?, 'aprovado', ?)");
            if ($stmt->execute([$nome_novo, $email_novo, $senha_hash, $cargo_novo])) {
                $sucesso_msg = "Usuário <strong>{$nome_novo}</strong> ({$cargo_novo}) cadastrado com sucesso!";
            }
        }
    } else {
        $erro_msg = "Dados inválidos. A senha precisa ter no mínimo 6 caracteres.";
    }
}

// ==========================================
// AÇÃO 2: Processar Aprovação/Recusa (Admin/Gerente)
// ==========================================
if (isset($_POST['acao_usuario']) && ($meu_cargo === 'admin' || $meu_cargo === 'gerente')) {
    $id_usuario = filter_input(INPUT_POST, 'id_user', FILTER_VALIDATE_INT);
    $novo_status = $_POST['status_user'] ?? '';
    if ($id_usuario && in_array($novo_status, ['aprovado', 'recusado'])) {
        $stmt = $pdo->prepare("UPDATE usuarios SET status = ? WHERE id = ?");
        if ($stmt->execute([$novo_status, $id_usuario])) {
            $sucesso_msg = "Status do usuário atualizado com sucesso!";
        }
    }
}

// ==========================================
// AÇÃO 3: Atualizar Preço (Admin/Gerente)
// ==========================================
if (isset($_POST['atualizar_preco']) && ($meu_cargo === 'admin' || $meu_cargo === 'gerente')) {
    $id_servico = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $novo_preco = filter_input(INPUT_POST, 'preco', FILTER_VALIDATE_FLOAT);
    if ($id_servico && $novo_preco !== false) {
        $stmt = $pdo->prepare("UPDATE servicos SET preco = ? WHERE id = ?");
        if ($stmt->execute([$novo_preco, $id_servico])) {
            $sucesso_msg = "Preço atualizado com sucesso!";
        }
    }
}

// ==========================================
// AÇÃO 4: Promover/Rebaixar Colaborador (Apenas Admin)
// ==========================================
if (isset($_POST['alterar_cargo']) && $meu_cargo === 'admin') {
    $id_usuario = filter_input(INPUT_POST, 'id_user', FILTER_VALIDATE_INT);
    $novo_cargo = $_POST['novo_cargo'] ?? '';
    if ($id_usuario === $_SESSION['user_id']) {
        $erro_msg = "Você não pode alterar o seu próprio cargo.";
    } elseif ($id_usuario && in_array($novo_cargo, ['admin', 'gerente', 'vendedor'])) {
        $stmt = $pdo->prepare("UPDATE usuarios SET cargo = ? WHERE id = ?");
        if ($stmt->execute([$novo_cargo, $id_usuario])) {
            $sucesso_msg = "Cargo atualizado para <strong>" . ucfirst($novo_cargo) . "</strong> com sucesso!";
        }
    }
}

// ==========================================
// AÇÃO 5: Criar Novo Ticket Manual (Qualquer Cargo)
// ==========================================
if (isset($_POST['criar_ticket'])) {
    $titulo_ticket = filter_input(INPUT_POST, 'titulo_ticket', FILTER_SANITIZE_SPECIAL_CHARS);
    $categoria_ticket = $_POST['categoria_ticket'] ?? 'suporte';
    $prioridade_ticket = $_POST['prioridade_ticket'] ?? 'media';
    $mensagem_inicial = trim(filter_input(INPUT_POST, 'mensagem_inicial', FILTER_SANITIZE_SPECIAL_CHARS));

    if (!empty($titulo_ticket) && !empty($mensagem_inicial)) {
        $stmt_ticket = $pdo->prepare("INSERT INTO tickets (usuario_id, titulo, categoria, prioridade, status) VALUES (?, ?, ?, ?, 'aberto')");
        if ($stmt_ticket->execute([$meu_id, $titulo_ticket, $categoria_ticket, $prioridade_ticket])) {
            $novo_ticket_id = $pdo->lastInsertId();
            $stmt_msg = $pdo->prepare("INSERT INTO tickets_mensagens (ticket_id, usuario_id, mensagem) VALUES (?, ?, ?)");
            $stmt_msg->execute([$novo_ticket_id, $meu_id, $mensagem_inicial]);
            $sucesso_msg = "Ticket #{$novo_ticket_id} aberto com sucesso!";
        }
    } else {
        $erro_msg = "Por favor, preencha todos os campos do ticket.";
    }
}

// ==========================================
// AÇÃO 6: Pré-Cadastro de Cliente (Exclusivo Vendedor)
// ==========================================
if (isset($_POST['realizar_pre_cadastro']) && $meu_cargo === 'vendedor') {
    $nome_cliente = filter_input(INPUT_POST, 'nome_cliente', FILTER_SANITIZE_SPECIAL_CHARS);
    $telefone_cliente = filter_input(INPUT_POST, 'telefone_cliente', FILTER_SANITIZE_SPECIAL_CHARS);
    $email_cliente = filter_input(INPUT_POST, 'email_cliente', FILTER_VALIDATE_EMAIL);
    
    // Verifica se marcou o checkbox "Não possui domínio"
    $nao_tem_dominio = isset($_POST['nao_tem_dominio']);
    $dominio = !$nao_tem_dominio ? filter_input(INPUT_POST, 'dominio_cliente', FILTER_SANITIZE_SPECIAL_CHARS) : "Nenhum (Solicitou registro)";

    if ($nome_cliente && $telefone_cliente && $email_cliente) {
        $pdo->beginTransaction();
        try {
            // 1. Cria o Ticket direcionado ao Admin
            $titulo_chamado = "Pré-Cadastro: Novo lead - " . $nome_cliente;
            $msg_chamado = "Olá Administrador,\n\nO vendedor " . $_SESSION['user_nome'] . " realizou o pré-cadastro de um cliente em potencial no sistema.\n\n"
                         . "=== Dados do Lead ===\n"
                         . "Nome: {$nome_cliente}\n"
                         . "Telefone: {$telefone_cliente}\n"
                         . "E-mail: {$email_cliente}\n"
                         . "Domínio Informado: {$dominio}\n\n"
                         . "Por favor, valide as informações comerciais para liberação.";

            // Correção: Execução com o número correto de parâmetros
            $stmt_t = $pdo->prepare("INSERT INTO tickets (usuario_id, titulo, categoria, prioridade, status) VALUES (?, ?, ?, ?, ?)");
            $stmt_t->execute([$meu_id, $titulo_chamado, 'comercial', 'media', 'aberto']);
            $ticket_gerado_id = $pdo->lastInsertId();

            $stmt_m = $pdo->prepare("INSERT INTO tickets_mensagens (ticket_id, usuario_id, mensagem) VALUES (?, ?, ?)");
            $stmt_m->execute([$ticket_gerado_id, $meu_id, $msg_chamado]);

            // 2. Grava na tabela de pré-cadastros vinculando ao ticket
            $stmt_p = $pdo->prepare("INSERT INTO pre_cadastros (vendedor_id, ticket_id, nome_cliente, telefone, email, dominio) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_p->execute([$meu_id, $ticket_gerado_id, $nome_cliente, $telefone_cliente, $email_cliente, $dominio]);

            $pdo->commit();
            $sucesso_msg = "Pré-cadastro efetuado! Ticket <strong>#{$ticket_gerado_id}</strong> enviado para análise do Administrador.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro_msg = "Erro interno ao processar fluxo: " . htmlspecialchars($e->getMessage());
        }
    } else {
        $erro_msg = "Preencha todos os campos obrigatórios com dados válidos.";
    }
}


// ==========================================
// REQUISIÇÕES DE DADOS PARA A TELA
// ==========================================
$colaboradores_actifs = []; 
if ($meu_cargo === 'admin') {
    $colaboradores_actifs = $pdo->query("SELECT id, nome, email, status, cargo FROM usuarios WHERE status = 'aprovado' ORDER BY nome ASC")->fetchAll();
}

// Buscar Tickets
if ($meu_cargo === 'admin' || $meu_cargo === 'gerente') {
    $tickets = $pdo->query("SELECT t.*, u.nome as autor FROM tickets t JOIN usuarios u ON t.usuario_id = u.id ORDER BY t.data_criacao DESC")->fetchAll();
} else {
    $stmt_tickets = $pdo->prepare("SELECT t.*, u.nome as autor FROM tickets t JOIN usuarios u ON t.usuario_id = u.id WHERE t.usuario_id = ? ORDER BY t.data_criacao DESC");
    $stmt_tickets->execute([$meu_id]);
    $tickets = $stmt_tickets->fetchAll();
}

$servicos = $pdo->query("SELECT * FROM servicos")->fetchAll();
$contatos = $pdo->query("SELECT * FROM contatos ORDER BY data_envio DESC")->fetchAll();
$usuarios_pendentes = $pdo->query("SELECT * FROM usuarios WHERE status = 'pendente' ORDER BY data_cadastro DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ToX² | Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-950 text-gray-100 font-sans">

    <!-- Navbar -->
    <header class="bg-gray-900 border-b border-gray-800 py-4">
        <div class="container mx-auto px-6 flex justify-between items-center">
            <div class="text-xl font-black text-indigo-500">ToX² <span class="text-white text-sm font-normal">| Console</span></div>
            <div class="flex items-center gap-6">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-white"><?php echo $_SESSION['user_nome'] ?? 'Operador'; ?></p>
                    <span class="text-xs font-mono uppercase bg-indigo-950 text-indigo-400 px-2 py-0.5 rounded"><?php echo htmlspecialchars($meu_cargo); ?></span>
                </div>
                <a href="logout.php" class="text-sm bg-gray-800 hover:bg-red-900/40 hover:text-red-400 border border-gray-700 px-4 py-2 rounded-lg transition">Sair</a>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-6 py-10 space-y-10">

        <!-- Alertas -->
        <?php if($sucesso_msg): ?>
            <div class="bg-green-500/10 border border-green-500/20 text-green-400 p-4 rounded-xl font-medium">✓ <?php echo $sucesso_msg; ?></div>
        <?php endif; ?>
        <?php if($erro_msg): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-xl font-medium">⚠️ <?php echo $erro_msg; ?></div>
        <?php endif; ?>


        <!-- ======================================================= -->
        <!-- SEÇÃO: PRÉ-CADASTRO DE LEADS (Exclusivo para Vendedores) -->
        <!-- ======================================================= -->
        <?php if ($meu_cargo === 'vendedor'): ?>
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-2 text-white"><i class="fa-solid fa-address-book text-indigo-400 mr-2"></i>Pré-Cadastro de Cliente</h2>
            <p class="text-gray-400 text-sm mb-6">Insira os dados iniciais do cliente. Uma notificação em formato de ticket comercial será encaminhada automaticamente ao Administrador.</p>

            <form method="POST" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5">Nome do Cliente *</label>
                        <input type="text" name="nome_cliente" required class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5">Telefone / WhatsApp *</label>
                        <input type="text" name="telefone_cliente" required placeholder="(00) 00000-0000" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5">E-mail de Contato *</label>
                        <input type="email" name="email_cliente" required class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                </div>

                <div class="bg-gray-950 p-4 rounded-xl border border-gray-850 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex-grow">
                        <label id="label_dominio" class="block text-xs font-semibold text-gray-400 mb-1.5">Domínio desejado (Ex: marcasua.com.br)</label>
                        <input type="text" id="dominio_cliente" name="dominio_cliente" placeholder="www.exemplo.com" class="w-full max-w-md bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500 disabled:opacity-40 disabled:cursor-not-allowed">
                    </div>
                    <div class="flex items-center min-w-[200px] pt-4 md:pt-0">
                        <label class="inline-flex items-center cursor-pointer select-none">
                            <input type="checkbox" name="nao_tem_dominio" id="nao_tem_dominio" class="sr-only peer" onchange="document.getElementById('dominio_cliente').disabled = this.checked; if(this.checked) document.getElementById('dominio_cliente').value=''">
                            <div class="w-9 h-5 bg-gray-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-gray-400 after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-650 peer-checked:after:bg-white relative"></div>
                            <span class="ml-3 text-xs font-semibold text-gray-400 peer-checked:text-indigo-400">Não possui domínio</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" name="realizar_pre_cadastro" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm px-6 py-2.5 rounded-lg transition shadow-md">
                        <i class="fa-solid fa-cloud-arrow-up mr-2"></i>Salvar e Enviar Análise
                    </button>
                </div>
            </form>
        </section>
        <?php endif; ?>


        <!-- ======================================================= -->
        <!-- SEÇÃO: TICKETS DE SUPORTE INTERNO                       -->
        <!-- ======================================================= -->
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl space-y-6">
            <div class="flex justify-between items-center flex-wrap gap-4">
                <div>
                    <h2 class="text-xl font-bold text-white"><i class="fa-solid fa-ticket text-indigo-400 mr-2"></i>Tickets de Atendimento Interno</h2>
                    <p class="text-gray-400 text-sm">Comunicação e chamados entre Vendedores, Gerentes e Administradores.</p>
                </div>
                <button onclick="document.getElementById('modal-ticket').classList.remove('hidden')" class="bg-indigo-600 hover:bg-indigo-750 text-white font-bold text-sm px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-plus mr-1.5"></i>Novo Chamado
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-400">
                    <thead class="bg-gray-950 text-gray-300 uppercase text-xs border-b border-gray-800">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Assunto</th>
                            <th class="px-4 py-3">Autor</th>
                            <th class="px-4 py-3">Setor</th>
                            <th class="px-4 py-3">Prioridade</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php if(empty($tickets)): ?>
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-gray-550 font-medium">Nenhum chamado aberto.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach($tickets as $t): ?>
                            <tr class="hover:bg-gray-850/30">
                                <td class="px-4 py-4 font-mono text-xs text-indigo-400 font-bold">#<?php echo $t['id']; ?></td>
                                <td class="px-4 py-4 font-semibold text-white"><?php echo htmlspecialchars($t['titulo']); ?></td>
                                <td class="px-4 py-4"><?php echo htmlspecialchars($t['autor']); ?></td>
                                <td class="px-4 py-4 uppercase text-xs font-semibold"><?php echo htmlspecialchars($t['categoria']); ?></td>
                                <td class="px-4 py-4">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded <?php echo $t['prioridade'] === 'alta' ? 'bg-red-950 text-red-400' : ($t['prioridade'] === 'media' ? 'bg-yellow-950 text-yellow-400' : 'bg-gray-950 text-gray-400'); ?>">
                                        <?php echo ucfirst($t['prioridade']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full <?php echo $t['status'] === 'resolvido' ? 'bg-green-950 text-green-400' : ($t['status'] === 'andamento' ? 'bg-yellow-950 text-yellow-400' : 'bg-indigo-950 text-indigo-400'); ?>">
                                        <?php echo ucfirst($t['status']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <a href="ticket_detalhes.php?id=<?php echo $t['id']; ?>" class="bg-indigo-600 hover:bg-indigo-750 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition inline-block">
                                        Ver Conversa <i class="fa-solid fa-comment-dots ml-1"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>


        <!-- Modal de Novo Ticket -->
        <div id="modal-ticket" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center p-4 z-50">
            <div class="bg-gray-900 border border-gray-800 rounded-2xl w-full max-w-lg p-6 shadow-2xl relative">
                <button onclick="document.getElementById('modal-ticket').classList.add('hidden')" class="absolute top-4 right-4 text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
                <h3 class="text-lg font-bold text-white mb-4">Abrir Novo Chamado Interno</h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5">Assunto/Título</label>
                        <input type="text" name="titulo_ticket" required placeholder="Ex: Dúvida sobre comissão comercial" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 mb-1.5">Setor de Atendimento</label>
                            <select name="categoria_ticket" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                <option value="suporte">Suporte Técnico</option>
                                <option value="financeiro">Financeiro / Faturamento</option>
                                <option value="comercial">Comercial / Vendas</option>
                                <option value="outros">Outros Setores</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-400 mb-1.5">Urgência</label>
                            <select name="prioridade_ticket" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                                <option value="baixa">Baixa</option>
                                <option value="media" selected>Média</option>
                                <option value="alta">Alta</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5">Descreva a Situação</label>
                        <textarea name="mensagem_inicial" required rows="4" placeholder="Forneça detalhes completos..." class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500 resize-none"></textarea>
                    </div>
                    <button type="submit" name="criar_ticket" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg transition text-sm">
                        Enviar Ticket
                    </button>
                </form>
            </div>
        </div>


        <!-- ======================================================= -->
        <!-- SEÇÃO: CADASTRO DE NOVOS USUÁRIOS (Apenas Admin/Gerente) -->
        <!-- ======================================================= -->
        <?php if ($meu_cargo === 'admin' || $meu_cargo === 'gerente'): ?>
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-2 text-white"><i class="fa-solid fa-user-plus text-indigo-400 mr-2"></i>Cadastrar Colaborador</h2>
            <p class="text-gray-400 text-sm mb-6">Adicione gerentes ou vendedores diretamente ao sistema (contas pré-aprovadas).</p>

            <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-400 mb-1.5">Nome Completo</label>
                    <input type="text" name="nome_novo" required class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 mb-1.5">E-mail Corporativo</label>
                    <input type="email" name="email_novo" required class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-400 mb-1.5">Senha Provisória</label>
                    <input type="password" name="senha_nova" required placeholder="Mín. 6 caracteres" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
                <div class="flex gap-2">
                    <div class="w-1/2">
                        <label class="block text-xs font-semibold text-gray-400 mb-1.5">Cargo</label>
                        <select name="cargo_novo" class="w-full bg-gray-950 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                            <option value="vendedor">Vendedor</option>
                            <option value="gerente">Gerente</option>
                            <?php if ($meu_cargo === 'admin'): ?>
                                <option value="admin">Administrador</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" name="cadastrar_usuario" class="w-1/2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm py-2 rounded-lg transition">
                        Adicionar
                    </button>
                </div>
            </form>
        </section>
        <?php endif; ?>


        <!-- ======================================================= -->
        <!-- SEÇÃO: SOLICITAÇÕES DE CADASTRO EXTERNO (Apenas Admin/Gerente)  -->
        <!-- ======================================================= -->
        <?php if ($meu_cargo === 'admin' || $meu_cargo === 'gerente'): ?>
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-2 text-white"><i class="fa-solid fa-users-gear text-indigo-400 mr-2"></i>Solicitações de Cadastro</h2>
            <p class="text-gray-400 text-sm mb-6">Usuários que se cadastraram externamente e aguardam liberação.</p>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-400">
                    <thead class="bg-gray-950 text-gray-300 uppercase text-xs border-b border-gray-800">
                        <tr>
                            <th class="px-4 py-3">Nome</th>
                            <th class="px-4 py-3">E-mail</th>
                            <th class="px-4 py-3">Data</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php if(empty($usuarios_pendentes)): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-gray-550 font-medium">Nenhuma solicitação pendente no momento.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach($usuarios_pendentes as $u): ?>
                            <tr class="hover:bg-gray-850/30">
                                <td class="px-4 py-4 font-semibold text-white"><?php echo htmlspecialchars($u['nome']); ?></td>
                                <td class="px-4 py-4 text-indigo-400"><?php echo htmlspecialchars($u['email']); ?></td>
                                <td class="px-4 py-4 text-xs font-mono text-gray-500"><?php echo date('d/m/Y H:i', strtotime($u['data_cadastro'])); ?></td>
                                <td class="px-4 py-4 text-right">
                                    <form method="POST" class="inline-flex gap-2">
                                        <input type="hidden" name="id_user" value="<?php echo $u['id']; ?>">
                                        <button type="submit" name="acao_usuario" value="1" onclick="this.form.status_user.value='aprovado'" class="bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition">Aprovar</button>
                                        <button type="submit" name="acao_usuario" value="1" onclick="this.form.status_user.value='recusado'" class="bg-red-900 hover:bg-red-800 text-red-200 text-xs font-bold px-3 py-1.5 rounded-lg transition">Recusar</button>
                                        <input type="hidden" name="status_user" value="">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>


        <!-- ======================================================= -->
        <!-- SEÇÃO: GERENCIAR CARGOS DA EQUIPE (Apenas Admin Master)  -->
        <!-- ======================================================= -->
        <?php if ($meu_cargo === 'admin'): ?>
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-2 text-white"><i class="fa-solid fa-users text-indigo-400 mr-2"></i>Gerenciar Equipe ToX²</h2>
            <p class="text-gray-400 text-sm mb-6">Mude os privilégios dos usuários já ativos na plataforma.</p>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-400">
                    <thead class="bg-gray-950 text-gray-300 uppercase text-xs border-b border-gray-800">
                        <tr>
                            <th class="px-4 py-3">Nome</th>
                            <th class="px-4 py-3">E-mail</th>
                            <th class="px-4 py-3">Cargo</th>
                            <th class="px-4 py-3 text-right">Alterar Cargo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php foreach($colaboradores_actifs as $colab): ?>
                            <tr class="hover:bg-gray-850/30">
                                <td class="px-4 py-4 font-semibold text-white">
                                    <?php echo htmlspecialchars($colab['nome']); ?>
                                    <?php if($colab['id'] === $_SESSION['user_id']): ?>
                                        <span class="ml-2 text-xs text-gray-500 font-normal">(Você)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-4 text-indigo-400"><?php echo htmlspecialchars($colab['email']); ?></td>
                                <td class="px-4 py-4">
                                    <span class="text-xs font-mono uppercase bg-indigo-950 text-indigo-400 px-2.5 py-1 rounded">
                                        <?php echo htmlspecialchars($colab['cargo']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <?php if($colab['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" class="inline-flex gap-2">
                                            <input type="hidden" name="id_user" value="<?php echo $colab['id']; ?>">
                                            <select name="novo_cargo" class="bg-gray-950 border border-gray-700 text-gray-300 text-xs rounded-lg px-2 py-1">
                                                <option value="vendedor" <?php echo $colab['cargo'] === 'vendedor' ? 'selected' : ''; ?>>Vendedor</option>
                                                <option value="gerente" <?php echo $colab['cargo'] === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                                                <option value="admin" <?php echo $colab['cargo'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                            </select>
                                            <button type="submit" name="alterar_cargo" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3 py-1 rounded-lg transition">
                                                Salvar
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-650 italic">Inalterável</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>


        <!-- ======================================================= -->
        <!-- SEÇÃO: GERENCIAMENTO DE PREÇOS                           -->
        <!-- ======================================================= -->
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-2 text-white"><i class="fa-solid fa-tags text-indigo-400 mr-2"></i>Tabela de Serviços & Preços</h2>
            <p class="text-gray-400 text-sm mb-6">Valores do site.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach($servicos as $s): ?>
                    <div class="bg-gray-950 border border-gray-800 p-4 rounded-xl flex flex-col justify-between">
                        <div>
                            <span class="text-xs font-mono uppercase bg-indigo-950 text-indigo-400 px-2 py-0.5 rounded"><?php echo htmlspecialchars($s['categoria']); ?></span>
                            <h3 class="font-bold mt-2 text-sm text-gray-200"><?php echo htmlspecialchars($s['nome_plano']); ?></h3>
                        </div>
                        
                        <?php if ($meu_cargo === 'admin' || $meu_cargo === 'gerente'): ?>
                            <form method="POST" class="mt-4 flex gap-2 items-center">
                                <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                <div class="relative rounded-lg shadow-sm w-full">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center">
                                        <span class="text-gray-500 text-xs">R$</span>
                                    </div>
                                    <input type="number" step="0.01" name="preco" value="<?php echo $s['preco']; ?>" required class="w-full bg-gray-900 border border-gray-700 rounded-lg pl-8 pr-3 py-2 text-sm text-white focus:outline-none">
                                </div>
                                <button type="submit" name="atualizar_preco" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-xs px-3 py-2 rounded-lg transition">Salvar</button>
                            </form>
                        <?php else: ?>
                            <div class="mt-4 text-xl font-bold text-white">
                                R$ <?php echo number_format($s['preco'], 2, ',', '.'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>


        <!-- ======================================================= -->
        <!-- SEÇÃO: LEADS DE CONTATO DO SITE PÚBLICO                 -->
        <!-- ======================================================= -->
        <section class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
            <h2 class="text-xl font-bold mb-2 text-white"><i class="fa-solid fa-envelope-open-text text-indigo-400 mr-2"></i>Leads Recebidos (Vendas)</h2>
            <p class="text-gray-400 text-sm mb-6">Contatos externos que vieram do formulário do site.</p>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-400">
                    <thead class="bg-gray-950 text-gray-300 uppercase text-xs border-b border-gray-800">
                        <tr>
                            <th class="px-4 py-3">Data</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Contatos</th>
                            <th class="px-4 py-3">Mensagem</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php if(empty($contatos)): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-550 font-medium">Nenhum contato registrado.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach($contatos as $c): ?>
                            <tr class="hover:bg-gray-850/40 transition">
                                <td class="px-4 py-4 whitespace-nowrap text-xs font-mono text-gray-500"><?php echo date('d/m/Y H:i', strtotime($c['data_envio'])); ?></td>
                                <td class="px-4 py-4 font-semibold text-white"><?php echo htmlspecialchars($c['nome']); ?></td>
                                <td class="px-4 py-4 text-xs space-y-1">
                                    <div class="text-indigo-400"><?php echo htmlspecialchars($c['email']); ?></div>
                                    <div class="text-gray-400"><?php echo htmlspecialchars($c['telefone']); ?></div>
                                </td>
                                <td class="px-4 py-4 text-gray-300 break-words"><?php echo nl2br(htmlspecialchars($c['mensagem'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

</body>
</html>
