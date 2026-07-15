<?php
// ticket_detalhes.php - Conversa e Atualização do Ticket ToX²
session_start();
require_once 'config.php';

if (!isset($_SESSION['logado_tox2']) || $_SESSION['logado_tox2'] !== true) {
    header("Location: admin.php");
    exit;
}

$meu_id = $_SESSION['user_id'];
$meu_cargo = $_SESSION['user_cargo'] ?? 'vendedor';
$ticket_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$ticket_id) {
    header("Location: dashboard.php");
    exit;
}

// Buscar dados do ticket
$stmt = $pdo->prepare("SELECT t.*, u.nome as autor, u.cargo as autor_cargo FROM tickets t JOIN usuarios u ON t.usuario_id = u.id WHERE t.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket não encontrado.");
}

// Segurança: Vendedor só pode ver o próprio ticket
if ($meu_cargo === 'vendedor' && $ticket['usuario_id'] !== $meu_id) {
    die("Acesso negado a este chamado.");
}

// Processar nova mensagem/resposta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_mensagem'])) {
    $nova_msg = trim(filter_input(INPUT_POST, 'mensagem', FILTER_SANITIZE_SPECIAL_CHARS));
    
    if (!empty($nova_msg)) {
        $stmt_msg = $pdo->prepare("INSERT INTO tickets_mensagens (ticket_id, usuario_id, mensagem) VALUES (?, ?, ?)");
        $stmt_msg->execute([$ticket_id, $meu_id, $nova_msg]);
        
        // Se o ticket estava resolvido, ele é reaberto automaticamente quando o usuário manda mensagem
        if ($ticket['status'] === 'resolvido') {
            $pdo->prepare("UPDATE tickets SET status = 'aberto' WHERE id = ?")->execute([$ticket_id]);
        }
        header("Location: ticket_detalhes.php?id=" . $ticket_id);
        exit;
    }
}

// Processar alteração de Status (Apenas Admin/Gerente)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alterar_status']) && ($meu_cargo === 'admin' || $meu_cargo === 'gerente')) {
    $novo_status = $_POST['novo_status'] ?? '';
    if (in_array($novo_status, ['aberto', 'andamento', 'resolvido'])) {
        $stmt_status = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
        $stmt_status->execute([$novo_status, $ticket_id]);
        header("Location: ticket_detalhes.php?id=" . $ticket_id);
        exit;
    }
}

// Buscar histórico de mensagens
$mensagens = $pdo->prepare("SELECT tm.*, u.nome, u.cargo FROM tickets_mensagens tm JOIN usuarios u ON tm.usuario_id = u.id WHERE tm.ticket_id = ? ORDER BY tm.data_envio ASC");
$mensagens->execute([$ticket_id]);
$historico = $mensagens->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo $ticket['id']; ?> - ToX²</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-950 text-gray-100 min-h-screen flex flex-col justify-between">

    <div>
        <!-- Header -->
        <header class="bg-gray-900 border-b border-gray-800 py-4">
            <div class="container mx-auto px-6 flex justify-between items-center">
                <a href="dashboard.php" class="text-sm bg-gray-800 hover:bg-gray-700 border border-gray-700 px-4 py-2 rounded-lg transition">
                    <i class="fa-solid fa-arrow-left mr-2"></i>Voltar ao Painel
                </a>
                <span class="text-xs font-mono uppercase bg-indigo-950 text-indigo-400 px-3 py-1 rounded">Ticket #<?php echo $ticket['id']; ?></span>
            </div>
        </header>

        <main class="container mx-auto px-6 py-10 max-w-4xl space-y-6">
            
            <!-- Dados do Ticket -->
            <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 shadow-xl">
                <div class="flex flex-wrap justify-between items-start gap-4 mb-4">
                    <div>
                        <span class="text-xs font-bold uppercase px-2.5 py-1 rounded-full bg-gray-950 border border-gray-800 text-indigo-450 mr-2"><?php echo htmlspecialchars($ticket['categoria']); ?></span>
                        <span class="text-xs font-mono uppercase px-2.5 py-1 rounded-full <?php echo $ticket['prioridade'] === 'alta' ? 'bg-red-950 text-red-400 border border-red-900' : 'bg-gray-950 text-gray-400 border border-gray-800'; ?>"><?php echo htmlspecialchars($ticket['prioridade']); ?></span>
                        <h1 class="text-2xl font-extrabold text-white mt-3"><?php echo htmlspecialchars($ticket['titulo']); ?></h1>
                        <p class="text-xs text-gray-500 mt-1">Criado por: <span class="text-indigo-400 font-semibold"><?php echo htmlspecialchars($ticket['autor']); ?></span> (<?php echo ucfirst($ticket['autor_cargo']); ?>) em <?php echo date('d/m/Y H:i', strtotime($ticket['data_criacao'])); ?></p>
                    </div>

                    <!-- Controle de Status (Admin/Gerente) -->
                    <div class="flex flex-col items-end gap-2">
                        <span class="text-xs font-mono uppercase px-3 py-1.5 rounded-lg font-bold <?php echo $ticket['status'] === 'resolvido' ? 'bg-green-950 text-green-400 border border-green-900' : ($ticket['status'] === 'andamento' ? 'bg-yellow-950 text-yellow-400 border border-yellow-900' : 'bg-indigo-950 text-indigo-400 border border-indigo-900'); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span>
                        
                        <?php if ($meu_cargo === 'admin' || $meu_cargo === 'gerente'): ?>
                            <form method="POST" class="flex gap-1.5 mt-2">
                                <select name="novo_status" class="bg-gray-950 border border-gray-700 text-xs rounded-lg px-2 py-1 text-white">
                                    <option value="aberto" <?php echo $ticket['status'] === 'aberto' ? 'selected' : ''; ?>>Aberto</option>
                                    <option value="andamento" <?php echo $ticket['status'] === 'andamento' ? 'selected' : ''; ?>>Em Andamento</option>
                                    <option value="resolvido" <?php echo $ticket['status'] === 'resolvido' ? 'selected' : ''; ?>>Resolvido</option>
                                </select>
                                <button type="submit" name="alterar_status" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3 py-1 rounded-lg transition">Salvar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Chat do Ticket -->
            <div class="space-y-4">
                <h3 class="text-lg font-bold text-white mb-2"><i class="fa-solid fa-comments text-indigo-400 mr-2"></i>Histórico do Atendimento</h3>
                
                <?php if(empty($historico)): ?>
                    <p class="text-sm text-gray-500 italic bg-gray-900/40 p-4 rounded-xl text-center">Nenhuma mensagem enviada. O chamado está aguardando o primeiro contato.</p>
                <?php endif; ?>

                <?php foreach($historico as $msg): ?>
                    <div class="p-5 rounded-2xl border <?php echo $msg['usuario_id'] === $meu_id ? 'bg-indigo-950/20 border-indigo-500/20 ml-12' : 'bg-gray-900 border-gray-800 mr-12'; ?>">
                        <div class="flex justify-between items-center mb-2.5">
                            <span class="text-sm font-bold text-white"><?php echo htmlspecialchars($msg['nome']); ?> <span class="text-xs font-normal text-gray-500">(<?php echo ucfirst($msg['cargo']); ?>)</span></span>
                            <span class="text-xs font-mono text-gray-500"><?php echo date('d/m/Y H:i', strtotime($msg['data_envio'])); ?></span>
                        </div>
                        <p class="text-sm text-gray-300 whitespace-pre-wrap"><?php echo htmlspecialchars($msg['mensagem']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

        </main>
    </div>

    <!-- Barra de Resposta Fixa Embaixo -->
    <footer class="bg-gray-900 border-t border-gray-800 p-4 sticky bottom-0">
        <div class="container mx-auto max-w-4xl">
            <form method="POST" class="flex gap-3 items-end">
                <div class="w-full">
                    <textarea name="mensagem" required rows="2" placeholder="Escreva sua mensagem ou resposta..." class="w-full bg-gray-950 border border-gray-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 resize-none"></textarea>
                </div>
                <button type="submit" name="enviar_mensagem" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm px-6 py-3 rounded-xl transition whitespace-nowrap h-[46px] flex items-center justify-center">
                    Responder <i class="fa-solid fa-paper-plane ml-2"></i>
                </button>
            </form>
        </div>
    </footer>

</body>
</html>
