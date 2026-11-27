<?php
// SENIOR: Header unico - 1 componente, sem estilo inline, fonte unica assistech.css
function renderHeader(string $ativo = ''): void {
  $nome = $_SESSION['tecnico_nome'] ?? '';
  $papel = $_SESSION['tecnico_papel'] ?? '';
  // Mapa canonico: arquivo real => rotulo. Sem crud.php, sem tecnico.php no singular
  $links = [
    'dashboard.php' => 'Dashboard',
    'ordens.php' => 'Ordens',
    'clientes.php' => 'Clientes',
    'tecnicos.php' => 'Técnicos',
    'financeiro.php' => 'Financeiro',
  ];
  echo '<header><div><b>ASSISTECH</b> <span class="header-sub">• Assistência Técnica • Belém / PA</span></div><nav>';
  foreach ($links as $href => $label) {
    $c = ($ativo === $href) ? 'class="active"' : '';
    echo "<a href=\"$href\" $c>$label</a>";
  }
  if ($nome) {
    echo '<span class="header-user">👤 ' . htmlspecialchars($nome) . ' • <span class="header-papel">' . ($papel === 'DONO' ? 'ADMIN' : 'TÉCNICO') . '</span></span>';
  }
  echo '<a href="logout.php">Sair</a></nav></header>';
}
