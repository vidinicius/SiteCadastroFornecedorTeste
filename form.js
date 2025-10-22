// js/form.js
// -----------------------------------------------------------
// Este arquivo faz 3 coisas principais:
// 1) Valida se a confirmação de senha é igual à senha no envio.
// 2) Observa o campo CNPJ: quando você sai dele (blur), consulta o PHP.
// 3) Preenche automaticamente os campos do formulário com a resposta.
// -----------------------------------------------------------


// =============== [UTILITÁRIOS] =============================

// Remove tudo que NÃO é número. Ex.: "00.000.000/0000-00" -> "00000000000000"
function onlyDigits(s){
 return String(s ?? '').replace(/\D+/g, '');
}

// Acha um elemento pelo seletor CSS (ex.: 'input[name="email"]')
// e define o .value dele (se v for null/undefined, coloca vazio '')
function set(v, sel){
  const el = document.querySelector(sel);
  if (el) el.value = (v ?? '');
}

// Escreve texto visível dentro de um elemento já encontrado (ex.: <small> de status)
function text(el, t){
  if (el) el.textContent = t;
}


// =============== [PEGANDO OS ELEMENTOS DO HTML] ===========

// O formulário inteiro (para ouvir o 'submit')
const form   = document.getElementById('form-cadastro');
// Os dois campos de senha (para comparar no envio)
const senha  = document.getElementById('senha');
const senha2 = document.getElementById('senha2');
// A div onde aparece a mensagem "As senhas não conferem."
const msg    = document.getElementById('msg-erro');

// Campo CNPJ e o pequeno texto de status ao lado
const elCnpj   = document.getElementById('cnpj');
const elStatus = document.getElementById('cnpj-status');

// Guarda o último CNPJ que já buscamos (para não repetir consulta à toa)
let lastCnpjFetched = '';


// =============== [VALIDAÇÃO NO ENVIO DO FORM] =============
// Quando clicar em "Salvar Cadastro", vamos verificar as senhas.
form.addEventListener('submit', (e) => {
  // Some com a mensagem de erro (caso tenha sido exibida antes)
  if (msg) msg.style.display = 'none';

  // Se existir senha e senha2, e forem diferentes:
  if (senha && senha2 && senha.value !== senha2.value) {
    e.preventDefault();          // Cancela o envio do formulário
    if (msg) msg.style.display = 'block'; // Mostra a mensagem de erro
    if (senha2) senha2.focus();  // Coloca o cursor na confirmação para corrigir
  }
});


// =============== [BUSCA AUTOMÁTICA DO CNPJ] ===============
// Quando você "sai" do campo CNPJ (evento 'blur'), fazemos a consulta.
elCnpj.addEventListener('blur', async () => {
  // Pega o valor que está no input e remove qualquer máscara (fica só números)
  const digits = onlyDigits(elCnpj.value);

  // Se não tiver 14 dígitos, mostra aviso e NÃO consulta
  // Se for igual ao último consultado, também NÃO consulta (evita repetição)
  if (digits.length !== 14 || digits === lastCnpjFetched) {
    if (elStatus) {
      // Se tem algo, mas não tem 14 dígitos, avisa "CNPJ incompleto"
      elStatus.textContent = (digits.length && digits.length !== 14) ? 'CNPJ incompleto' : '';
    }
    return;
  }

  // Marca que esse CNPJ foi o último consultado (para não repetir)
  lastCnpjFetched = digits;

  try {
    // Mostra uma mensagem de "carregando" para o usuário
    if (elStatus) elStatus.textContent = 'Consultando…';

    // Faz uma chamada ao PHP passando o CNPJ sem máscara
    // Obs.: o PHP (cnpj_lookup.php) vai consultar a API e devolver um JSON padronizado
    const res = await fetch(`php/cnpj_lookup.php?cnpj=${digits}`);

    // Se a resposta não for 200 OK, consideramos falha
    if (!res.ok) throw new Error('Falha na consulta');

    // Converte a resposta (JSON) em um objeto JS
    const d = await res.json();
    console.log('JSON recebido de cnpj_lookup.php:', d);
    console.log('Chaves:', Object.keys(d));


    // ===== Preenchimento automático dos campos =====
    // Cada linha procura o campo pelo 'name="..."' e coloca o valor retornado
    set(d.razao_social,    'input[name="razao_social"]');
    set(d.nome_fantasia,   'input[name="nome_fantasia"]');
    set(d.telefone,        'input[name="telefone"]');
    set(d.email,           'input[name="email"]');
    set(d.cep,             'input[name="cep"]');
    set(d.logradouro,      'input[name="logradouro"]');
    set(d.numero,          'input[name="numero"]');
    set(d.complemento,     'input[name="complemento"]');
    set(d.bairro,          'input[name="bairro"]');
    set(d.municipio,       'input[name="municipio"]');

    // 'estado' é um <select>, mas também tem .value.
    // Se 'd.uf' vier "SP", por exemplo, o select tenta selecionar a opção "SP".
    set(d.uf,              'select[name="estado"]');

    // País: se a API não trouxer, forçamos "Brasil" como padrão
    set(d.pais || 'Brasil','select[name="pais"]');

    // No SEU HTML atual, "situação" é INPUT (não select). Por isso:
    set(d.situacao,        'input[name="situacao"]');

    // Ramo de atuação: se a API trouxer a descrição do CNAE principal, usamos como sugestão
    if (d.cnae_principal_desc) {
      set(d.cnae_principal_desc, 'input[name="ramo_atuacao"]');
    }

    // ===== Preencher o campo de login com o CNPJ (se ainda estiver vazio) =====
    const elUsuario = document.querySelector('input[name="cnpjs"]');
    
    set(elCnpj.value, 'input[name="cnpjs"]');

      // Escolha 2 (alternativa): usar somente dígitos, descomente a linha abaixo:
      // set(onlyDigits(elCnpj.value), 'input[name="cnpjs"]');
    

    set(d.nome_fantasia,    'input[name="nome_login"]');

    // Se chegou até aqui, deu tudo certo: avisa o usuário
    if (elStatus) elStatus.textContent = 'Dados preenchidos ✔';

  } catch (err) {
    // Qualquer erro (sem internet, SSL, PHP com problema, API fora, etc.)
    console.error(err);
    if (elStatus) elStatus.textContent = 'Não foi possível consultar agora';
  }
});
