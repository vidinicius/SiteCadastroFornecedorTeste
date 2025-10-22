<?php
// php/db.php
// ====== AJUSTE AQUI ======
$DB_HOST = '127.0.0.1';   // ou 'localhost'
$DB_NAME = 'fornecedores_teste';   // <-- troque para o nome REAL do seu banco
$DB_USER = 'root';        // padrão do XAMPP
$DB_PASS = '123456';            // padrão do XAMPP (vazio)
// =========================

$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
$options = [
  PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lança exceção em erros
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch como array associativo
  PDO::ATTR_EMULATE_PREPARES   => false,                  // usa prepares nativos
];

try {
  $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
  http_response_code(500);
  // mensagem simples, sem vazar credenciais
  echo "Erro ao conectar no banco. Verifique db.php (host, nome do banco, usuário e senha).";
  // LOG opcional em desenvolvimento:
  // echo "<pre>" . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</pre>";
  exit;
}
