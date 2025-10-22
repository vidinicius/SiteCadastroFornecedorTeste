<?php
header('Content-Type: application/json; charset=utf-8');

$cnpj = preg_replace('/\D+/', '', $_GET['cnpj'] ?? '');
if (strlen($cnpj) !== 14) {
  http_response_code(400);
  echo json_encode(['error' => 'CNPJ inválido'], JSON_UNESCAPED_UNICODE);
  exit;
}

// cache (arquivo) por 24h
$cacheDir = __DIR__ . '/../cache';
if (!is_dir($cacheDir)) mkdir($cacheDir, 0777, true);
$cacheFile = $cacheDir . "/cnpj_$cnpj.json";
$TTL = 60 * 60 * 24;

if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $TTL)) {
  readfile($cacheFile);
  exit;
}

function get_json($url){
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => ['Accept: application/json']
  ]);
  $resp = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return [$code, $resp];
}

// BrasilAPI (gratuita)
list($code, $body) = get_json("https://brasilapi.com.br/api/cnpj/v1/$cnpj");

if ($code !== 200 || !$body) {
  http_response_code(502);
  echo json_encode(['error' => 'Falha ao consultar provedor'], JSON_UNESCAPED_UNICODE);
  exit;
}

$data = json_decode($body, true);

// padroniza campos para o front
$out = [
  'cnpj'                 => $cnpj,
  'razao_social'         => $data['razao_social'] ?? null,
  'nome_fantasia'        => $data['nome_fantasia'] ?? null,
  'telefone'             => $data['telefone'] ?? null,
  'email'                => $data['email'] ?? null,
  'situacao'             => $data['descricao_situacao_cadastral'] ?? null,
  'cnae_principal'       => $data['cnae_fiscal'] ?? null,
  'cnae_principal_desc'  => $data['cnae_fiscal_descricao'] ?? null,
  'cep'                  => $data['cep'] ?? null,
  'logradouro'           => $data['logradouro'] ?? null,
  'numero'               => $data['numero'] ?? null,
  'complemento'          => $data['complemento'] ?? null,
  'bairro'               => $data['bairro'] ?? null,
  'municipio'            => $data['municipio'] ?? null,
  'uf'                   => $data['uf'] ?? null,
  'pais'                 => 'Brasil'
];

file_put_contents($cacheFile, json_encode($out, JSON_UNESCAPED_UNICODE));
echo json_encode($out, JSON_UNESCAPED_UNICODE);
