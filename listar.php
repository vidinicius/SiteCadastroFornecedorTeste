<?php
// php/listar.php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/db.php';

$q = trim($_GET['q'] ?? '');

$where = '';
$params = [];
if ($q !== '') {
  $where = "WHERE (cnpj LIKE :q1 OR razao_social LIKE :q2 OR municipio LIKE :q3)";
  $like = "%{$q}%";
  $params = [
    ':q1' => $like,
    ':q2' => $like,
    ':q3' => $like,
  ];
}

// Busca TODOS os campos; ordena do mais novo para o mais antigo
$sql = "SELECT * FROM fornecedores_tabela
        $where
        ORDER BY id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Helpers
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmt_tipos($csv){
  $csv = trim((string)$csv);
  if ($csv === '') return '-';
  $map = ['servicos'=>'Serviços','materiais'=>'Materiais','locacao'=>'Locação'];
  $parts = array_map('trim', explode(',', $csv));
  $labels = [];
  foreach ($parts as $p) $labels[] = $map[$p] ?? ucfirst($p);
  return implode(' · ', $labels);
}

// Ajuste aqui se seu campo de endereço tiver nome diferente.
// Se na sua tabela o nome é "logradouro", use $r['logradouro'].
// Se é "endereco" (como no seu INSERT/UPDATE), mantenha $r['endereco'].
$END_COL = 'endereco'; // troque para 'logradouro' se for o caso
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <title>Lista de Fornecedores (completa)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
  /* ===== Layout base para fixar a barra horizontal no rodapé ===== */
  html, body { height: 100%; }
  body {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    margin: 20px;
    font: 14px/1.45 system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    color: #111;
  }

  /* topo */
  h1 { margin: 0 0 12px; }
  .toolbar {
    display:flex; gap:8px; align-items:center; justify-content:space-between;
    margin-bottom:10px;
  }
  .btn, button {
    padding:8px 12px; border:1px solid #ccc; background:#f6f6f6; border-radius:6px;
    text-decoration:none; color:#111;
  }

  /* bloco central (busca + tabela) ocupa o restante da tela */
  .content {
    display:flex;
    flex-direction: column;
    gap: 10px;
    flex: 1;       /* ocupa todo espaço restante */
    min-height: 0; /* necessário p/ overflow dos filhos funcionar */
  }

  /* busca */
  form.busca { margin: 12px 0 0; display:flex; gap:8px; flex-wrap:wrap; }
  input[type="text"] { padding:8px; min-width:280px; }

  .empty {
    padding:18px; background:#fff7d1; border:1px solid #ffe08a; border-radius:8px;
  }
  .hint { font-size:12px; color:#666; white-space:nowrap; }

  /* ===== Tabela com rolagem dentro do wrapper ===== */
  .wrap {
  overflow: auto;     /* mostra as barras de rolagem dentro do wrapper */
  border: 1px solid #eee;
  border-radius: 8px;
  background: #fff;
}

  table {
    min-width: 1200px;         /* força barra horizontal quando apertar */
    border-collapse: collapse; background:#fff;
  }
  th, td { border-bottom:1px solid #eee; padding:10px 8px; text-align:left; vertical-align: top; }
  th { background:#fafafa; position: sticky; top:0; }

  .muted { color:#666; font-size:12px; }
  .actions-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
  .actions-row .btn { white-space: nowrap; }

  code.small { font-size:12px; background:#f3f4f6; padding:2px 4px; border-radius:4px; }

  /* Obs/aviso opcional */
  .obs-hash {
    max-width: 600px; max-height: 100px; margin: 12px auto;
    line-height: 1.3; text-align: center;
  }

  @media (max-width: 700px){
    .hint{ display:none; }
  }
</style>
</head>
<script>
  function fitWrapHeight() {
    const wrap = document.getElementById('wrap');
    if (!wrap) return;
    // distância do topo do viewport até o topo da .wrap
    const top = wrap.getBoundingClientRect().top;
    // margem inferior desejada (igual à margem do body)
    const bottomPadding = 20; 
    // calcula a altura para a .wrap ocupar até o rodapé visível
    const h = window.innerHeight - top - bottomPadding;
    if (h > 150) { // evita alturas muito pequenas
      wrap.style.height = h + 'px';
    }
  }
  window.addEventListener('load', fitWrapHeight);
  window.addEventListener('resize', fitWrapHeight);
</script>

<body>
  <div class="toolbar">
    <h1>Fornecedores — Lista Completa</h1>
    <span class="hint">Obs.: <strong>senha_hash</strong> não é exibida</span>
    <div><a class="btn" href="../index.html">← Novo cadastro</a></div>
  </div>

  <!-- CONTAINER que ocupa o restante da tela -->
  <div class="content">
    <!-- Busca (opcional) -->
    <form class="busca" method="get">
      <input type="text" name="q" value="<?=h($q)?>" placeholder="Buscar por CNPJ, Razão Social ou Município" />
      <button type="submit">Buscar</button>
      <?php if ($q !== ''): ?>
        <a class="btn" href="?">Limpar</a>
      <?php endif; ?>
    </form>

    <?php if (empty($rows)): ?>
      <div class="empty">
        Nenhum registro encontrado.
        <?php if ($q !== ''): ?> Tente outro termo de busca.<?php endif; ?>
      </div>
    <?php else: ?>
      <!-- WRAPPER com overflow que mostra a barra horizontal no rodapé -->
      <div class="wrap" id="wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>CNPJ</th>
              <th>Situação</th>
              <th>Razão Social</th>
              <th>Nome Fantasia</th>
              <th>Inscr. Estadual</th>
              <th>ICMS</th>
              <th>Ramo</th>
              <th>Telefone</th>
              <th>Email</th>
              <th>País</th>
              <th>CEP</th>
              <th>Estado</th>
              <th>Município</th>
              <th>Endereço</th>
              <th>Número</th>
              <th>Complemento</th>
              <th>Bairro</th>
              <th>Tipos</th>
              <th>Usuário (cnpj/nome)</th>
              <th>Criado em</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?=h($r['id'] ?? '')?></td>
                <td><?=h($r['cnpj'] ?? '')?></td>
                <td><?=h($r['situacao'] ?? '')?></td>
                <td><?=h($r['razao_social'] ?? '')?></td>
                <td><?=h($r['nome_fantasia'] ?? '')?></td>
                <td><?=h($r['inscr_estadual'] ?? '')?></td>
                <td><?=h($r['icms'] ?? ($r['icms_status'] ?? ''))?></td>
                <td><?=h($r['ramo'] ?? '')?></td>
                <td><?=h($r['telefone'] ?? '')?></td>
                <td><?=h($r['email'] ?? '')?></td>
                <td><?=h($r['pais'] ?? '')?></td>
                <td><?=h($r['cep'] ?? '')?></td>
                <td><?=h($r['estado'] ?? '')?></td>
                <td><?=h($r['municipio'] ?? '')?></td>
                <td><?=h($r[$END_COL] ?? '')?></td>
                <td><?=h($r['numero'] ?? '')?></td>
                <td><?=h($r['complemento'] ?? '')?></td>
                <td><?=h($r['bairro'] ?? '')?></td>
                <td><?=h(fmt_tipos($r['tipo'] ?? ''))?></td>
                <td><?=h($r['cnpj_fornecedor'] ?? '')?></td>
                <td><span class="muted"><?=h($r['criado_em'] ?? '')?></span></td>
                <td class="actions-row">
                  <a class="btn" href="editar.php?id=<?=h($r['id'])?>">Editar</a>
                  <a class="btn" href="excluir.php?id=<?=h($r['id'])?>" onclick="return confirm('Deseja realmente excluir este fornecedor?')">Excluir</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</body>


</html>
