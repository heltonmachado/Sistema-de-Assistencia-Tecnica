<?php
// ====================================================================
// ASSISTECH - public/tecnicos.php
// Página de Técnicos - SOMENTE DONO
// Para criar no VS Code: clique com botão direito em public > New File
// Digite: tecnicos.php  > cole todo este código > Ctrl+S para salvar
// Para abrir: http://localhost:8000/tecnicos.php
// ====================================================================
// 1. Inicia a sessão - igual ao login.php
session_start();

// 2. Carrega a conexão - MESMO CAMINHO do login.php
// login.php usa: require_once __DIR__ . '/../config/database.php';
// __DIR__ aqui é public/, então ../config = assistech_real/config/
require_once __DIR__ . '/../config/database.php';

// 3. Se não está logado, volta para login.php
// login.php grava: $_SESSION['tecnico_id'] = $tec['id']
if (!isset($_SESSION['tecnico_id'])) {
    header('Location: login.php');
    exit;
}

// 4. Busca quem está logado no banco para saber o papel dele
// Não confia só na sessão, porque login.php não grava papel/is_dono
$pdo = conectar();
$st_logado = $pdo->prepare("SELECT id, nome, email, papel FROM tecnico WHERE id = ? LIMIT 1");
$st_logado->execute([$_SESSION['tecnico_id']]);
$logado = $st_logado->fetch(PDO::FETCH_ASSOC);

// 5. TRAVA DE SEGURANÇA - Só DONO entra aqui
// Se não achou o usuário ou se papel não é DONO, volta para dashboard
if (!$logado || $logado['papel'] !== 'DONO') {
    header('Location: dashboard.php?erro=acesso_negado_tecnicos');
    exit;
}
$nome_logado = $logado['nome'];

// 6. CSRF - mesmo padrão do login.php
// Gera token se ainda não tem, e confere em todo POST
if (empty($_SESSION['csrf_tecnicos'])) {
    $_SESSION['csrf_tecnicos'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_tecnicos'];

// 7. Mensagens para mostrar na tela
$mensagem = '';
$tipo_mensagem = ''; // sucesso ou erro

// ====================================================================
// 8. AÇÕES VIA POST - Criar, Editar, Excluir
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    // 8.1 Confere CSRF antes de fazer qualquer coisa
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $mensagem = 'Sessão expirada. Recarregue a página e tente de novo.';
        $tipo_mensagem = 'erro';
    } else {
        $acao = $_POST['acao'];

        // ---------- CRIAR TÉCNICO ----------
        if ($acao === 'criar') {
            $nome  = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $senha = $_POST['senha'] ?? '';
            $papel = $_POST['papel'] ?? 'TECNICO';

            if ($nome === '' || $email === '' || $senha === '') {
                $mensagem = 'Preencha nome, e-mail e senha para criar o técnico.';
                $tipo_mensagem = 'erro';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mensagem = 'E-mail inválido.';
                $tipo_mensagem = 'erro';
            } elseif ($papel !== 'DONO' && $papel !== 'TECNICO') {
                $mensagem = 'Papel inválido. Use DONO ou TECNICO.';
                $tipo_mensagem = 'erro';
            } else {
                // Verifica se e-mail já existe
                $check = $pdo->prepare("SELECT id FROM tecnico WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    $mensagem = 'Este e-mail já está cadastrado.';
                    $tipo_mensagem = 'erro';
                } else {
                    // Gera hash com password_hash - NUNCA salva senha pura
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $st = $pdo->prepare("INSERT INTO tecnico (nome, email, senha_hash, papel) VALUES (?, ?, ?, ?)");
                    $st->execute([$nome, $email, $hash, $papel]);
                    $mensagem = 'Técnico criado com sucesso! ID: ' . $pdo->lastInsertId();
                    $tipo_mensagem = 'sucesso';
                }
            }
        }

        // ---------- EDITAR TÉCNICO ----------
        if ($acao === 'editar') {
            $id    = (int)($_POST['id'] ?? 0);
            $nome  = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $senha = $_POST['senha'] ?? ''; // vazia = mantém senha antiga
            $papel = $_POST['papel'] ?? 'TECNICO';

            if ($id <= 0 || $nome === '' || $email === '') {
                $mensagem = 'Dados inválidos para editar.';
                $tipo_mensagem = 'erro';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mensagem = 'E-mail inválido.';
                $tipo_mensagem = 'erro';
            } elseif ($id === 1 && $papel !== 'DONO') {
                // Não deixa o DONO principal (id 1) virar TECNICO
                $mensagem = 'O DONO principal (id 1) não pode virar TECNICO.';
                $tipo_mensagem = 'erro';
            } else {
                // Verifica se e-mail já é de outro técnico
                $check = $pdo->prepare("SELECT id FROM tecnico WHERE email = ? AND id <> ?");
                $check->execute([$email, $id]);
                if ($check->fetch()) {
                    $mensagem = 'Este e-mail já é de outro técnico.';
                    $tipo_mensagem = 'erro';
                } else {
                    if ($senha !== '') {
                        $hash = password_hash($senha, PASSWORD_DEFAULT);
                        $st = $pdo->prepare("UPDATE tecnico SET nome = ?, email = ?, senha_hash = ?, papel = ? WHERE id = ?");
                        $st->execute([$nome, $email, $hash, $papel, $id]);
                    } else {
                        $st = $pdo->prepare("UPDATE tecnico SET nome = ?, email = ?, papel = ? WHERE id = ?");
                        $st->execute([$nome, $email, $papel, $id]);
                    }
                    $mensagem = 'Técnico atualizado com sucesso!';
                    $tipo_mensagem = 'sucesso';
                }
            }
        }

        // ---------- EXCLUIR TÉCNICO ----------
        if ($acao === 'excluir') {
            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                $mensagem = 'ID inválido para excluir.';
                $tipo_mensagem = 'erro';
            } elseif ($id === 1) {
                // NUNCA apaga o DONO principal
                $mensagem = 'Não é possível excluir o DONO principal (id 1).';
                $tipo_mensagem = 'erro';
            } elseif ($id === (int)$_SESSION['tecnico_id']) {
                // Não deixa excluir a si mesmo
                $mensagem = 'Você não pode excluir a si mesmo.';
                $tipo_mensagem = 'erro';
            } else {
                // Reatribui historico para o DONO id 1 para nao perder informacao
                try {
                    $pdo->beginTransaction();
                    $hist = $pdo->prepare("SELECT COUNT(*) AS total FROM historico_status WHERE tecnico_id = ?");
                    $hist->execute([$id]);
                    $total_hist = (int)($hist->fetch()['total'] ?? 0);
                    if ($total_hist > 0) {
                        $re = $pdo->prepare("UPDATE historico_status SET tecnico_id = 1 WHERE tecnico_id = ?");
                        $re->execute([$id]);
                    }
                    // Transfere as ordens / equipamentos do tecnico para o DONO id 1
                    $ord = $pdo->prepare("UPDATE ordem_servico SET tecnico_id = 1 WHERE tecnico_id = ?");
                    $ord->execute([$id]);
                    $total_ord = $ord->rowCount();
                    $st = $pdo->prepare("DELETE FROM tecnico WHERE id = ?");
                    $st->execute([$id]);
                    $pdo->commit();
                    $mensagem = $total_hist > 0 ? "Técnico excluído com sucesso! {$total_hist} registro(s) de histórico e {$total_ord} ordem(ns) foram transferidos para o DONO principal." : 'Técnico excluído com sucesso!';
                    $tipo_mensagem = 'sucesso';
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) { $pdo->rollBack(); }
                    $mensagem = 'Erro ao excluir técnico: ' . $e->getMessage();
                    $tipo_mensagem = 'erro';
                }
            }
        }
    }
}

// ====================================================================
// 9. BUSCA TODOS OS TÉCNICOS PARA A TABELA
// ====================================================================
$tecnicos = $pdo->query("SELECT id, nome, email, papel FROM tecnico ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Técnicos - Assistech</title>
    <!-- CSS fica em public/styles/assistech.css - mesmo caminho do seu projeto -->
    
  
  <link rel="stylesheet" href="styles/assistech.css?v=101">
</head>
<body>

<!-- ===== TOPBAR - mesmo padrão do login.php e do header.php ===== -->
<div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><nav><a href="dashboard.php" class="">Dashboard</a><a href="clientes.php">Clientes</a><a href="ordens.php">Ordens</a><a href="tecnicos.php" class="active">Técnicos</a><a href="financeiro.php">Financeiro</a><a href="#" onclick="abrirModalSair();return false;">Sair</a></nav></div></div>

<main class="container">
    <div class="page-header">
        <h1>Técnicos Cadastrados</h1>
        <p class="subtitle">Somente o DONO vê esta página. Aqui você cria, edita e exclui técnicos.</p>
        <button type="button" class="btn btn-ver" onclick="abrirModalCriar()">+ Novo Técnico</button>
    </div>

    <!-- Mensagem de sucesso / erro -->
    <?php if ($mensagem !== ''): ?>
        <div class="alert <?php echo $tipo_mensagem === 'sucesso' ? 'alert-success' : 'alert-error'; ?>">
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php endif; ?>

    <!-- Tabela de técnicos -->
    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Papel</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tecnicos)): ?>
                    <tr>
                        <td colspan="5" class="text-center">Nenhum técnico cadastrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tecnicos as $t): ?>
                        <tr>
                            <td><?php echo (int)$t['id']; ?></td>
                            <td><?php echo htmlspecialchars($t['nome']); ?></td>
                            <td><?php echo htmlspecialchars($t['email']); ?></td>
                            <td>
                                <span class="badge <?php echo $t['papel'] === 'DONO' ? 'badge-dono' : 'badge-tecnico'; ?>">
                                    <?php echo htmlspecialchars($t['papel']); ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-small" onclick="abrirModalVer(<?php echo (int)$t['id']; ?>, '<?php echo htmlspecialchars($t['nome'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($t['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($t['papel'], ENT_QUOTES); ?>')">Ver</button>
                                <button type="button" class="btn btn-small btn-secondary" onclick="abrirModalEditar(<?php echo (int)$t['id']; ?>, '<?php echo htmlspecialchars($t['nome'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($t['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($t['papel'], ENT_QUOTES); ?>')">Editar</button>
                                <?php if ((int)$t['id'] !== 1 && (int)$t['id'] !== (int)$_SESSION['tecnico_id']): ?>
                                    <button type="button" class="btn btn-small btn-danger" onclick="abrirModalExcluir(<?php echo (int)$t['id']; ?>, '<?php echo htmlspecialchars($t['nome'], ENT_QUOTES); ?>')">Excluir</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="hint">Dica: ao excluir, o histórico do técnico é transferido para o DONO principal (id 1) para não perder informação.</p>
</main>

<!-- ===== MODAL CRIAR ===== -->
<div id="modalCriar" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Novo Técnico</h2>
            <button type="button" class="modal-close" onclick="fecharModal('modalCriar')">&times;</button>
        </div>
        <form method="POST" action="tecnicos.php">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="hidden" name="acao" value="criar">
            <div class="form-group">
                <label for="criar_nome">Nome *</label>
                <input type="text" id="criar_nome" name="nome" required placeholder="Ex: Lucas Ferreira">
            </div>
            <div class="form-group">
                <label for="criar_email">E-mail *</label>
                <input type="email" id="criar_email" name="email" required placeholder="Ex: lucas@assistech.com">
            </div>
            <div class="form-group">
                <label for="criar_senha">Senha *</label>
                <input type="password" id="criar_senha" name="senha" required placeholder="Mínimo 6 caracteres">
            </div>
            <div class="form-group">
                <label for="criar_papel">Papel *</label>
                <select id="criar_papel" name="papel" required>
                    <option value="TECNICO">TECNICO - só atende ordens</option>
                    <option value="DONO">DONO - vê tudo, cria e exclui</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModal('modalCriar')">Cancelar</button>
                <button type="submit" class="btn btn-ver">Criar Técnico</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== MODAL VER ===== -->
<div id="modalVer" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Detalhes do Técnico</h2>
            <button type="button" class="modal-close" onclick="fecharModal('modalVer')">&times;</button>
        </div>
        <div class="form-group"><label>ID</label><input type="text" id="ver_id" readonly></div>
        <div class="form-group"><label>Nome</label><input type="text" id="ver_nome" readonly></div>
        <div class="form-group"><label>E-mail</label><input type="text" id="ver_email" readonly></div>
        <div class="form-group"><label>Papel</label><input type="text" id="ver_papel" readonly></div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="fecharModal('modalVer')">Fechar</button></div>
    </div>
</div>

<!-- ===== MODAL EDITAR ===== -->
<div id="modalEditar" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Editar Técnico</h2>
            <button type="button" class="modal-close" onclick="fecharModal('modalEditar')">&times;</button>
        </div>
        <form method="POST" action="tecnicos.php">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="hidden" name="acao" value="editar">
            <input type="hidden" id="editar_id" name="id">
            <div class="form-group"><label for="editar_nome">Nome *</label><input type="text" id="editar_nome" name="nome" required></div>
            <div class="form-group"><label for="editar_email">E-mail *</label><input type="email" id="editar_email" name="email" required></div>
            <div class="form-group"><label for="editar_senha">Nova senha (deixe em branco para manter a atual)</label><input type="password" id="editar_senha" name="senha" placeholder="Só preencha se quiser trocar"></div>
            <div class="form-group"><label for="editar_papel">Papel *</label>
                <select id="editar_papel" name="papel" required><option value="TECNICO">TECNICO</option><option value="DONO">DONO</option></select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-ver">Salvar Alterações</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== MODAL EXCLUIR ===== -->
<div id="modalExcluir" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Excluir Técnico</h2>
            <button type="button" class="modal-close" onclick="fecharModal('modalExcluir')">&times;</button>
        </div>
        <p>Tem certeza que deseja excluir <strong id="excluir_nome"></strong>?</p>
        <p class="hint">Se ele já mexeu em alguma ordem, o histórico será transferido para o DONO principal (id 1).</p>
        <form method="POST" action="tecnicos.php">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" id="excluir_id" name="id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fecharModal('modalExcluir')">Cancelar</button>
                <button type="submit" class="btn btn-danger">Excluir</button>
            </div>
        </form>
    </div>
</div>

<script>
// JS - Controle dos modais - mesmo padrão de clientes.php
function abrirModal(id) { document.getElementById(id).classList.add('show'); }
function fecharModal(id) { document.getElementById(id).classList.remove('show'); }
function abrirModalCriar() {
    document.getElementById('criar_nome').value = '';
    document.getElementById('criar_email').value = '';
    document.getElementById('criar_senha').value = '';
    document.getElementById('criar_papel').value = 'TECNICO';
    abrirModal('modalCriar');
}
function abrirModalVer(id, nome, email, papel) {
    document.getElementById('ver_id').value = id;
    document.getElementById('ver_nome').value = nome;
    document.getElementById('ver_email').value = email;
    document.getElementById('ver_papel').value = papel;
    abrirModal('modalVer');
}
function abrirModalEditar(id, nome, email, papel) {
    document.getElementById('editar_id').value = id;
    document.getElementById('editar_nome').value = nome;
    document.getElementById('editar_email').value = email;
    document.getElementById('editar_senha').value = '';
    document.getElementById('editar_papel').value = papel;
    abrirModal('modalEditar');
}
function abrirModalExcluir(id, nome) {
    document.getElementById('excluir_id').value = id;
    document.getElementById('excluir_nome').textContent = nome;
    abrirModal('modalExcluir');
}
window.addEventListener('click', function(e) {
    if (e.target.classList && e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>

</body>
</html>
