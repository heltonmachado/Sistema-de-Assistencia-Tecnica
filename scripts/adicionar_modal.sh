#!/bin/bash
set -e
cd ~/Downloads/assistech_real
cp public/_layout.php public/_layout.php.bak
cp public/clientes.php public/clientes.php.bak
cp public/styles/assistech.css public/styles/assistech.css.bak
echo "Backup feito"

# 1. CSS do modal - BairesDev
cat >> public/styles/assistech.css << 'EOF'

/* MODAL BairesDev - Sair / Excluir */
.modal-backdrop{position:fixed;inset:0;background:rgba(15,23,42,.55);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:20px;z-index:9999}
.modal-backdrop.open{display:flex}
.modal-card{width:100%;max-width:420px;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,.25);animation:modalIn .18s ease-out}
@keyframes modalIn{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.modal-accent{height:5px;background:#1e40af}.modal-accent.danger{background:#dc2626}
.modal-body{padding:24px}.modal-icon{width:44px;height:44px;border-radius:12px;background:#fef2f2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;margin-bottom:14px}.modal-icon.sair{background:#dbeafe;color:#1e40af}
.modal-body h3{font-size:18px;margin:0 0 6px}.modal-body p{font-size:14px;color:#64748b;line-height:1.6;margin:0}
.modal-body .modal-detalhe{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;font-size:13px;color:#334155;margin-top:12px}
.modal-actions{display:flex;gap:10px;margin-top:18px}.modal-actions .btn{flex:1;height:44px;text-align:center}
EOF
echo "CSS modal adicionado"

# 2. LAYOUT - troca Sair direto por modal + adiciona os 2 modais + JS
python3 - << 'PY'
import pathlib
p = pathlib.Path("public/_layout.php")
t = p.read_text()

# Topbar: Sair agora abre modal, não sai direto
t = t.replace('<a href="logout.php">Sair</a>', '<a href="#" data-open-modal="modal-sair">Sair</a>')

# Rodapé: injeta modais + JS antes de </body>
old_rodape = "function rodape(){ echo '</div><div class=\"foot\">"
new_rodape = """function rodape(){
  // MODAL SAIR - BairesDev
  echo '<div class="modal-backdrop" id="modal-sair"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon sair">↪</div><h3>Sair do painel?</h3><p>Você vai sair da sua conta Assistech. Para entrar de novo, vai precisar usar seu email e senha.</p><div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Cancelar</button><a href="logout.php" class="btn" style="text-align:center">Sair do painel</a></div></div></div></div>';
  // MODAL EXCLUIR - BairesDev
  echo '<div class="modal-backdrop" id="modal-excluir"><div class="modal-card"><div class="modal-accent danger"></div><div class="modal-body"><div class="modal-icon">!</div><h3>Excluir cliente?</h3><p>Esta ação não pode ser desfeita. O cliente e o histórico dele vão sumir do painel.</p><div class="modal-detalhe" id="modal-excluir-nome">Cliente: —</div><div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Cancelar</button><button type="button" class="btn btn-danger" id="modal-excluir-confirmar">Excluir cliente</button></div></div></div></div>';
  // JS do modal - um só para sair e excluir
  echo '<script>
  let formParaExcluir = null;
  document.querySelectorAll("[data-open-modal]").forEach(b=>{ b.addEventListener("click", e=>{ e.preventDefault(); const id=b.getAttribute("data-open-modal"); document.getElementById(id).classList.add("open"); }); });
  document.querySelectorAll("[data-close-modal]").forEach(b=>{ b.addEventListener("click", ()=>{ document.querySelectorAll(".modal-backdrop").forEach(m=>m.classList.remove("open")); formParaExcluir=null; }); });
  document.querySelectorAll(".modal-backdrop").forEach(m=>{ m.addEventListener("click", e=>{ if(e.target===m){ m.classList.remove("open"); formParaExcluir=null; } }); });
  document.addEventListener("keydown", e=>{ if(e.key==="Escape"){ document.querySelectorAll(".modal-backdrop").forEach(m=>m.classList.remove("open")); formParaExcluir=null; } });
  document.querySelectorAll("[data-excluir-cliente]").forEach(btn=>{ btn.addEventListener("click", ()=>{ formParaExcluir = btn.closest("form"); document.getElementById("modal-excluir-nome").textContent = "Cliente: " + (btn.getAttribute("data-cliente-nome") || "—"); document.getElementById("modal-excluir").classList.add("open"); }); });
  document.getElementById("modal-excluir-confirmar").addEventListener("click", ()=>{ if(formParaExcluir){ formParaExcluir.submit(); } });
  </script>';
  echo '</div><div class="foot">"""
t = t.replace(old_rodape, new_rodape)
p.write_text(t)
print("layout: modal sair + excluir adicionado")
PY

# 3. CLIENTES - botão Excluir agora abre modal, não confirm() do navegador
python3 - << 'PY'
import pathlib
p = pathlib.Path("public/clientes.php")
t = p.read_text()
# Tira o onsubmit confirm() - o modal faz isso agora
t = t.replace('onsubmit="return confirm(\'Excluir este cliente?\')"', '')
# Botão vira gatilho do modal, com nome do cliente
old_btn = '<button class="btn btn-danger" style="padding:6px 10px;font-size:12px">Excluir</button>'
new_btn = '<button type="button" class="btn btn-danger" style="padding:6px 10px;font-size:12px" data-excluir-cliente data-cliente-nome="<?= e($c[\'nome\']) ?>">Excluir</button>'
if old_btn in t:
    t = t.replace(old_btn, new_btn)
    print("clientes: botão excluir agora abre modal")
p.write_text(t)
PY

docker compose up -d --build
sleep 2
docker compose exec -T app php -l /var/www/html/public/_layout.php
docker compose exec -T app php -l /var/www/html/public/clientes.php
curl -s -o /dev/null -w "clientes: %{http_code}\n" http://localhost:8000/clientes.php
echo "MODAL PRONTO"
