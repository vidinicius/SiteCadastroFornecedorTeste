<?php
// php/excluir.php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/db.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// 1) Lê o id da URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) {
  http_response_code(400);
  echo "<h3>ID inválido.</h3><p><a href='listar.php'>Voltar</a></p>";
  exit;
}

// 2) Confirma se o registro existe
$stmt = $pdo->prepare("SELECT id, razao_social, cnpj FROM fornecedores_tabela WHERE id = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
  http_response_code(404);
  echo "<h3>Registro não encontrado.</h3><p><a href='listar.php'>Voltar</a></p>";
  exit;
}

// 3) Se o usuário ainda não confirmou, mostra a tela de confirmação
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <title>Excluir Fornecedor #<?=h($row['id'])?></title>
  <style>
    body { font-family: system-ui, sans-serif; padding: 40px; }
    .box { border:1px solid #ccc; padding:20px; border-radius:10px; max-width:420px; }
    .actions { margin-top:20px; display:flex; gap:10px; }
    button, a.btn { padding:8px 12px; border:1px solid #ccc; border-radius:6px; background:#f5f5f5; text-decoration:none; }
  </style>
</head>
<body>
  <div class="box">
    <h2>Excluir fornecedor?</h2>
    <p><strong><?=h($row['razao_social'])?></strong><br>
       <small><?=h($row['cnpj'])?></small></p>
    <p style="color:#900;">Esta ação não pode ser desfeita.</p>

    <form method="post">
      <input type="hidden" name="confirm" value="1">
      <div class="actions">
        <button type="submit">Confirmar exclusão</button>
        <a class="btn" href="listar.php">Cancelar</a>
      </div>
    </form>
  </div>
</body>
</html>
<?php
  exit;
}

// 4) Se chegou aqui (POST) → excluir de fato
try {
  $stmt = $pdo->prepare("DELETE FROM fornecedores_tabela WHERE id = :id");
  $stmt->execute([':id' => $id]);
  header('Location: listar.php');
  exit;
} catch (PDOException $e) {
  http_response_code(500);
  echo "<h3>Erro ao excluir:</h3><pre>".h($e->getMessage())."</pre><p><a href='listar.php'>Voltar</a></p>";
  exit;
}
