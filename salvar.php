<?php
// php/salvar.php
header('Content-Type: text/html; charset=utf-8');

require __DIR__ . '/db.php';

// 1) Coleta e higieniza entradas (trim básico)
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
$cnpj_login      = trim($_POST['cnpjs']           ?? ''); // seu HTML usa name="cnpjs" como usuário
$nome_login      = trim($_POST['nome_login']      ?? '');
$senha           =        $_POST['senha']         ?? '';
$senha2          =        $_POST['senha2']        ?? '';

// >>> NOVO: Tipos de fornecimento (checkboxes name="tipos[]")
$tipos_raw = $_POST['tipos'] ?? [];
if (!is_array($tipos_raw)) $tipos_raw = [];
$permitidos = ['servicos', 'materiais', 'locacao'];
// mantém só os permitidos, remove duplicados e reindexa
$tipos = array_values(array_unique(array_intersect($tipos_raw, $permitidos)));
$tipos_csv = implode(',', $tipos); // ex.: "servicos,materiais"

// 2) Validações essenciais (lado servidor)
$erros = [];

// obrigatórios do seu HTML
if ($cnpj === '')         $erros[] = 'CNPJ é obrigatório.';
if ($razao_social === '') $erros[] = 'Razão Social é obrigatória.';
if ($estado === '')       $erros[] = 'Estado (UF) é obrigatório.';
if ($cnpj_login === '')$erros[] = 'Usuário é obrigatório.';
if ($senha === '' || $senha2 === '') $erros[] = 'Informe e confirme a senha.';
if ($senha !== $senha2)   $erros[] = 'As senhas não conferem.';

// CNPJ: se quiser validar 14 dígitos (aceitando máscara no banco)        
$cnpj_digits = preg_replace('/\D+/', '', $cnpj);
if ($cnpj_digits !== '' && strlen($cnpj_digits) !== 14) {
  $erros[] = 'CNPJ deve ter 14 dígitos (somando apenas números).';
}

// E-mail (opcional, mas se vier, valida formato simples)
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $erros[] = 'E-mail inválido.';
}

if ($erros) {
  http_response_code(400);
  echo '<h3>Erros no cadastro:</h3><ul>';
  foreach ($erros as $e) echo '<li>' . htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . '</li>';
  echo '</ul><p><a href="../index.html">Voltar</a></p>';
  exit;
}

// 3) Hash da senha (nunca salve a senha em texto puro)
$senha_hash = password_hash($senha, PASSWORD_DEFAULT);

// 4) INSERT preparado (seguro contra SQL Injection)
// ATENÇÃO: os nomes das colunas abaixo devem existir na sua tabela.
// Aqui, acrescentei a coluna `tipos` entre `bairro` e `cnpj_fornecedor`.
$sql = "INSERT INTO fornecedores_tabela (
          cnpj, situacao, razao_social, nome_fantasia, inscr_estadual,
          icms, ramo, telefone, email, pais,
          cep, estado, municipio, endereco, numero, complemento, bairro,
          tipo, 
          nome_fornecedor, cnpj_fornecedor, senha_hash, criado_em
        ) VALUES (
          :cnpj, :situacao, :razao_social, :nome_fantasia, :inscr_estadual,
          :icms_status, :ramo_atuacao, :telefone, :email, :pais,
          :cep, :estado, :municipio, :logradouro, :numero, :complemento, :bairro,
          :tipos_csv,
          :nome_login,:cnpj_login, :senha_hash, NOW()
        )";

try {
  $stmt = $pdo->prepare($sql);
  $stmt->execute([
    ':cnpj'           => $cnpj,          // você disse que armazena com máscara (VARCHAR(18))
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
    ':tipos_csv'      => $tipos_csv,     // <<< aqui salvamos o CSV "servicos,materiais"
    ':nome_login'     => $nome_login,
    ':cnpj_login'     => $cnpj_login, // mapeado para coluna cnpj_fornecedor (como estava no seu SQL)
    ':senha_hash'     => $senha_hash,
  ]);

  echo '<h3>Cadastro salvo com sucesso!</h3><p><a href="../index.html">Voltar</a></p>';

} catch (PDOException $e) {
  if ($e->getCode() === '23000') {
    echo '<h3>Não foi possível salvar.</h3>';
    echo '<p>Possível duplicidade (CNPJ, e-mail ou usuário já cadastrado).</p>';
    echo '<p><a href="../index.html">Voltar</a></p>';
  } else {
    http_response_code(500);
    echo '<h3>Erro no banco:</h3><pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
  }
  exit;
}
