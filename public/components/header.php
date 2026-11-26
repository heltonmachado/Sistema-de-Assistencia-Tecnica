<?php
// SENIOR: Header profissional - 1 componente, mostra usuário logado e papel
function renderHeader(string $ativo=''): void {
  $nome = $_SESSION['tecnico_nome'] ?? '';
  $papel = $_SESSION['tecnico_papel'] ?? '';
  $links=['dashboard.php'=>'Dashboard','index.php'=>'Ordens','clientes.php'=>'Clientes','crud.php'=>'CRUD'];
  echo '<header><div><b>ASSISTECH</b> <span style="color:#94a3b8;font-weight:400;font-size:13px">• Assistência Técnica • Belém / PA</span></div><nav>';
  foreach($links as $href=>$label){ $c=$ativo===$href?'class="active"':''; echo "<a href=\"$href\" $c>$label</a>"; }
  if($nome) echo '<span style="color:#cbd5e1;font-size:13px;padding:8px 10px">👤 '.htmlspecialchars($nome).' • <span style="color:#fbbf24;font-weight:700">'.($papel==='DONO'?'ADMIN':'TÉCNICO').'</span></span>';
  echo '<a href="login.php">Sair</a></nav></header>';
}
