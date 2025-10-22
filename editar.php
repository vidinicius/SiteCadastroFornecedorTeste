<?php
// php/editar.php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/db.php';

// Helpers
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function only_digits($s){ return preg_replace('/\D+/', '', (string)$s); }

// --- 1) Descobrir se é GET (exibe) ou POST (atualiza) ---
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Para montar listas/checkbox
$tipos_permitidos = ['servicos' => 'Serviços', 'materiais' => 'Materiais', 'locacao' => 'Locação'];

// ---------------------- GET: exibe formulário ----------------------
if ($method === 'GET') {
  $id = (int)($_GET['id'] ?? 0);
  if ($id <= 0) {
    http_response_code(400);
    echo "<h3>ID inválido.</h3><p><a href='listar.php'>Voltar</a></p>";
    exit;
  }

  $stmt = $pdo->prepare("SELECT * FROM fornecedores_tabela WHERE id = :id");
  $stmt->execute([':id' => $id]);
  $row = $stmt->fetch();

  if (!$row) {
    http_response_code(404);
    echo "<h3>Registro não encontrado.</h3><p><a href='listar.php'>Voltar</a></p>";
    exit;
  }

  // Converte CSV de tipos para array
  $tipos_sel = [];
  if (!empty($row['tipos'])) {
    $tipos_sel = array_filter(array_map('trim', explode(',', $row['tipos'])));
  }

  // --- HTML do formulário preenchido ---
  ?>
  <!doctype html>
  <html lang="pt-br">
  <head>
    <meta charset="utf-8" />
    <title>Editar Fornecedor #<?=h($row['id'])?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="../css/styles.css">
    <style>
      .toolbar { max-width:980px; margin: 20px auto 10px; display:flex; justify-content:space-between; align-items:center; }
      .toolbar a.btn { padding:8px 12px; border:1px solid #ccc; background:#f6f6f6; border-radius:8px; text-decoration:none; }
      .msg { max-width:980px; margin: 0 auto 12px; padding:10px 12px; border-radius:10px; }
      .msg.ok { background:#e6f8ee; border:1px solid #b7ebc4; color:#135c2d; }
      .msg.err{ background:#fde2e1; border:1px solid #f8b4b4; color:#9b1c1c; }
      .row-span-2 { grid-column: 1 / -1; }
    </style>
  </head>
  <body>
    <div class="toolbar">
      <a class="btn" href="listar.php">← Voltar à lista</a>
      <strong>Editar fornecedor #<?=h($row['id'])?></strong>
      <span></span>
    </div>

    <h1>Editar Fornecedor</h1>

    <form action="editar.php?id=<?=h($row['id'])?>" method="post" id="form-editar">
      <!-- CNPJ -->
      <label class="span-2">CNPJ
        <input type="text" name="cnpj" value="<?=h($row['cnpj'])?>" required>
      </label>

      <!-- Situação -->
      <label>Situação
        <input type="text" name="situacao" value="<?=h($row['situacao'])?>">
      </label>

      <!-- Razão / Fantasia / IE -->
      <label>Razão Social*
        <input type="text" name="razao_social" value="<?=h($row['razao_social'])?>" required>
      </label>
      <label>Nome Fantasia
        <input type="text" name="nome_fantasia" value="<?=h($row['nome_fantasia'])?>">
      </label>
      <label class="span-2">Inscrição Estadual
        <input type="text" name="inscr_estadual" value="<?=h($row['inscr_estadual'])?>" placeholder="nº ou ISENTO">
      </label>

      <!-- ICMS + Ramo -->
      <label>ICMS (status)
        <select name="icms_status" required>
          <?php
            // mapeando sua coluna `icms` para o select
            $icms_val = (string)$row['icms'];
            $opts = ['contribuinte'=>'Contribuinte','nao_contribuinte'=>'Não contribuinte','isento'=>'Isento'];
            foreach($opts as $v=>$t){
              $sel = $icms_val===$v ? 'selected' : '';
              echo "<option value='".h($v)."' $sel>".h($t)."</option>";
            }
          ?>
        </select>
      </label>
      <label>Ramo de Atuação
        <input type="text" name="ramo_atuacao" value="<?=h($row['ramo'])?>">
      </label>

      <!-- Contato -->
      <label>Telefone
        <input type="tel" name="telefone" value="<?=h($row['telefone'])?>">
      </label>
      <label>Email
        <input type="email" name="email" value="<?=h($row['email'])?>">
      </label>

      <!-- País / CEP -->
      <label class="span-2">País
        <input type="text" name="pais" value="<?=h($row['pais'])?>">
      </label>
      <label>CEP
        <input type="text" name="cep" value="<?=h($row['cep'])?>">
      </label>

      <!-- Endereço -->
      <label>Estado (UF)*
        <input type="text" name="estado" value="<?=h($row['estado'])?>" required>
      </label>
      <label>Município
        <input type="text" name="municipio" value="<?=h($row['municipio'])?>">
      </label>
      <label class="span-2">Endereço
        <input type="text" name="logradouro" value="<?=h($row['endereco'])?>" placeholder="Rua/Avenida, etc.">
      </label>
      <label>Número
        <input type="text" name="numero" value="<?=h($row['numero'])?>">
      </label>
      <label>Complemento
        <input type="text" name="complemento" value="<?=h($row['complemento'])?>">
      </label>
      <label>Bairro
        <input type="text" name="bairro" value="<?=h($row['bairro'])?>">
      </label>

      <!-- Tipos (checkbox CSV) -->
      <label class="span-2">Tipos de fornecimento</label>
      <div class="span-2" style="display:flex; gap:16px; flex-wrap:wrap;">
        <?php foreach($tipos_permitidos as $val=>$label): 
              $checked = in_array($val, $tipos_sel, true) ? 'checked' : ''; ?>
          <label style="display:flex; align-items:center; gap:6px;">
            <input type="checkbox" name="tipos[]" value="<?=h($val)?>" <?=$checked?>> <?=h($label)?>
          </label>
        <?php endforeach; ?>
      </div>

      <!-- Usuário (cnpj_fornecedor) -->
      <label class="span-2">Usuário (CNPJ ou Nome)*
        <input type="text" name="cnpjs" value="<?=h($row['cnpj_fornecedor'])?>" required>
      </label>

      <!-- Senha (opcional atualizar) -->
      <label>Nova Senha
        <input type="password" name="senha" minlength="6" placeholder="Preencha para trocar">
      </label>
      <label>Repetir Nova Senha
        <input type="password" name="senha2" minlength="6" placeholder="Repita a nova senha">
      </label>

      <div class="actions" style="margin-top:8px">
        <button type="submit">Salvar alterações</button>
        <a class="btn" href="listar.php">Cancelar</a>
      </div>
    </form>
  </body>
  </html>
  <?php
  exit;
}

// ---------------------- POST: processa atualização ----------------------
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  http_response_code(400);
  echo "<h3>ID inválido.</h3><p><a href='listar.php'>Voltar</a></p>";
  exit;
}

// Coleta
$cnpj            = trim($_POST['cnpj']            ?? '');
$situacao        = trim($_POST['situacao']        ?? '');
$razao_social    = trim($_POST['razao_social']    ?? '');
$nome_fantasia   = trim($_POST['nome_fantasia']   ?? '');
$inscr_estadual  = trim($_POST['inscr_estadual']  ?? '');
$icms_status     = trim($_POST['icms_status']     ?? '');
$ramo_atuacao    = trim($_POST['ramo_atuacao']    ?? '');
$telefone        = trim($_POST['telefone']        ?? '');
$email           = trim($_POST['email']           ?? '');
$pais            = trim($_POST['pais']            ?? '');
$cep             = trim($_POST['cep']             ?? '');
$estado          = trim($_POST['estado']          ?? '');
$municipio       = trim($_POST['municipio']       ?? '');
$logradouro      = trim($_POST['logradouro']      ?? '');
$numero          = trim($_POST['numero']          ?? '');
$complemento     = trim($_POST['complemento']     ?? '');
$bairro          = trim($_POST['bairro']          ?? '');
$usuario_login   = trim($_POST['cnpjs']           ?? '');
$senha           =        $_POST['senha']         ?? '';
$senha2          =        $_POST['senha2']        ?? '';

$tipos_raw = $_POST['tipo'] ?? [];
if (!is_array($tipos_raw)) $tipos_raw = [];
$permitidos = ['servicos','materiais','locacao'];
$tipos = array_values(array_unique(array_intersect($tipos_raw, $permitidos)));
$tipos_csv = implode(',', $tipos);

// Validações mínimas
$erros = [];
if ($cnpj === '')         $erros[] = 'CNPJ é obrigatório.';
if ($razao_social === '') $erros[] = 'Razão Social é obrigatória.';
if ($estado === '')       $erros[] = 'Estado é obrigatório.';
if ($usuario_login === '')$erros[] = 'Usuário é obrigatório.';

$cnpj_digits = only_digits($cnpj);
if ($cnpj_digits !== '' && strlen($cnpj_digits) !== 14) {
  $erros[] = 'CNPJ deve ter 14 dígitos.';
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $erros[] = 'E-mail inválido.';
}

if (($senha !== '') || ($senha2 !== '')) {
  if ($senha !== $senha2) {
    $erros[] = 'As senhas não conferem.';
  } elseif (strlen($senha) < 6) {
    $erros[] = 'A nova senha deve ter pelo menos 6 caracteres.';
  }
}

if ($erros) {
  http_response_code(400);
  echo '<div class="msg err"><strong>Erros:</strong><ul>';
  foreach ($erros as $e) echo '<li>'.h($e).'</li>';
  echo '</ul></div><p><a href="editar.php?id='.h($id).'">Voltar</a></p>';
  exit;
}

// Monta UPDATE; senha só se enviada
$set = "
  cnpj=:cnpj, situacao=:situacao, razao_social=:razao_social, nome_fantasia=:nome_fantasia, inscr_estadual=:inscr_estadual,
  icms=:icms_status, ramo=:ramo_atuacao, telefone=:telefone, email=:email, pais=:pais,
  cep=:cep, estado=:estado, municipio=:municipio, endereco=:logradouro, numero=:numero, complemento=:complemento, bairro=:bairro,
  tipo=:tipos_csv, cnpj_fornecedor=:usuario_login
";
$params = [
  ':cnpj'           => $cnpj,
  ':situacao'       => $situacao,
  ':razao_social'   => $razao_social,
  ':nome_fantasia'  => $nome_fantasia,
  ':inscr_estadual' => $inscr_estadual,
  ':icms_status'    => $icms_status,
  ':ramo_atuacao'   => $ramo_atuacao,
  ':telefone'       => $telefone,
  ':email'          => $email,
  ':pais'           => $pais,
  ':cep'            => $cep,
  ':estado'         => $estado,
  ':municipio'      => $municipio,
  ':logradouro'     => $logradouro,
  ':numero'         => $numero,
  ':complemento'    => $complemento,
  ':bairro'         => $bairro,
  ':tipos_csv'      => $tipos_csv,
  ':usuario_login'  => $usuario_login,
  ':id'             => $id,
];

if ($senha !== '' && $senha === $senha2) {
  $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
  $set .= ", senha_hash=:senha_hash";
  $params[':senha_hash'] = $senha_hash;
}

$sql = "UPDATE fornecedores_tabela SET $set WHERE id = :id";

try {
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  header('Location: listar.php');
  exit;
} catch (PDOException $e) {
  if ($e->getCode() === '23000') {
    echo '<div class="msg err">Duplicidade (CNPJ, e-mail ou usuário já cadastrado).</div><p><a href="editar.php?id='.h($id).'">Voltar</a></p>';
  } else {
    http_response_code(500);
    echo '<div class="msg err"><strong>Erro no banco:</strong><pre>'.h($e->getMessage()).'</pre></div><p><a href="editar.php?id='.h($id).'">Voltar</a></p>';
  }
  exit;
}
