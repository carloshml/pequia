/**
* Decimal adjustment of a number.
*  made by: Mozilla Foundation
*  find on: https://developer.mozilla.org/pt-BR/docs/Web/JavaScript/Reference/Global_Objects/Math/ceil
* @since   18/07/2018
* @param	{String}	type	The type of adjustment.
* @param	{Number}	value	The number.
* @param	{Integer}	exp		The exponent (the 10 logarithm of the adjustment base).
* @returns	{Number}			The adjusted value.
*/
function decimalAdjust(type, value, exp) {
  // If the exp is undefined or zero...
  if (typeof exp === 'undefined' || +exp === 0) {
    return Math[type](value);
  }
  value = +value;
  exp = +exp;
  // If the value is not a number or the exp is not an integer...
  if (isNaN(value) || !(typeof exp === 'number' && exp % 1 === 0)) {
    return NaN;
  }
  // Shift
  value = value.toString().split('e');
  value = Math[type](+(value[0] + 'e' + (value[1] ? (+value[1] - exp) : -exp)));
  // Shift back
  value = value.toString().split('e');
  return +(value[0] + 'e' + (value[1] ? (+value[1] + exp) : exp));
}

// Decimal floor
function floor10(value, exp) {
  return decimalAdjust('floor', value, exp);
}

// Decimal ceil
function ceil10(value, exp) {
  return decimalAdjust('ceil', value, exp);
}
// Decimal trunc
function trunc10(value, exp) {
  return decimalAdjust('trunc', value, exp);
}


/**
 * Dados da sessão, injetados pelo servidor (config/auth.php → sessionJs()).
 * O menu é só aparência: quem decide o acesso é o PHP.
 */
function sessaoAtual() {
  return window.USUARIO_SESSAO || { autenticado: false, tipo: null, nome: null };
}

function nav() {
  const sessao = sessaoAtual();
  const tipo = sessao.tipo || '';
  const logado = !!sessao.autenticado;

  let naveg = '';
  naveg += '<nav class="navbar navbar-expand-lg bg-secondary text-uppercase fixed-top" id="mainNav">';
  naveg += '<div class="container">';
  naveg += ` <a class="navbar-brand" href="../index.php">
                <i class="fas fa-seedling me-2"></i>Pequiá
            </a>`;
  naveg += '<button class="navbar-toggler text-uppercase fw-bold bg-primary text-white rounded" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">';
  naveg += 'Menu <i class="fas fa-bars"></i>';
  naveg += '</button>';
  naveg += '<div class="collapse navbar-collapse" id="navbarResponsive">';
  naveg += '<ul class="navbar-nav ms-auto">';

  if (tipo === 'ADMINISTRADOR') {
    naveg += '<li class="nav-item mx-0 mx-lg-1">';
    naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="home.php">';
    naveg += '<i class="fas fa-home"></i> Home';
    naveg += '</a>';
    naveg += '</li>';

    naveg += '<li class="nav-item mx-0 mx-lg-1">';
    naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="produto-cadastrar.php">';
    naveg += '<i class="fas fa-upload"></i> Publicar';
    naveg += '</a>';
    naveg += '</li>';
  }

  if (tipo === 'CLIENTE') {
    naveg += '<li class="nav-item mx-0 mx-lg-1">';
    naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="compra-listar.php">';
    naveg += '<i class="fas fa-shopping-cart"></i> Minhas Compras';
    naveg += '</a>';
    naveg += '</li>';
  }

  naveg += '<li class="nav-item mx-0 mx-lg-1">';
  naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="loja.php">';
  naveg += '<i class="fas fa-store"></i> Loja';
  naveg += '</a>';
  naveg += '</li>';

  if (logado) {
    naveg += '<li class="nav-item mx-0 mx-lg-1">';
    naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="' + urlSair() + '">';
    naveg += '<i class="fas fa-sign-out-alt"></i> Sair';
    naveg += '</a>';
    naveg += '</li>';
  } else {
    naveg += '<li class="nav-item mx-0 mx-lg-1">';
    naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="#" role="button" data-bs-toggle="modal" data-bs-target="#login-modal">';
    naveg += '            <i class="fas fa-sign-in-alt"></i> Entrar';
    naveg += '</a>';
    naveg += '</li>';
  }

  naveg += '</ul>';
  naveg += '</div>';
  naveg += '</div>';
  naveg += '</nav>';
  naveg += '<div style="padding-top: 8em;"></div>';

  return naveg;
}


/**
 * Raiz web do projeto a partir da URL atual.
 *
 * Usada só como reserva: o normal é o servidor mandar `sairUrl` pronto em
 * window.USUARIO_SESSAO. Serve para o caso de a página ter sido servida sem
 * esse dado — "/pequia/index.php" e "/pequia/pages/loja.php" resultam em
 * "/pequia", nunca em "/controllers/...".
 */
function raizDoProjeto() {
  const partes = window.location.pathname.split('/').filter(Boolean);

  if (partes.length && /\.[a-z0-9]+$/i.test(partes[partes.length - 1])) {
    partes.pop(); // nome do arquivo (index.php, loja.php, ...)
  }

  const pasta = partes[partes.length - 1];

  if (pasta === 'pages' || pasta === 'controllers') {
    partes.pop();
  }

  return partes.length ? '/' + partes.join('/') : '';
}

/**
 * URL de logout. Prefere a que o PHP mandou; senão, deriva da URL atual.
 */
function urlSair() {
  return sessaoAtual().sairUrl || (raizDoProjeto() + '/controllers/sair.php');
}

/**
 * POST de formulário via fetch. Devolve { ok, status, json, texto }.
 *
 * @param {string} url
 * @param {FormData|Object|URLSearchParams} dados
 */
async function enviarPost(url, dados) {
  const corpo = dados instanceof FormData || dados instanceof URLSearchParams
    ? dados
    : new URLSearchParams(dados);
  const opcoes = { method: 'POST', body: corpo };

  if (corpo instanceof URLSearchParams) {
    opcoes.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
  }

  const resposta = await fetch(url, opcoes);
  const texto = await resposta.text();
  let json = null;

  try {
    json = texto ? JSON.parse(texto) : null;
  } catch (erro) {
    json = null;
  }

  return { ok: resposta.ok, status: resposta.status, json, texto };
}

function abrirModal(id) {
  const elemento = document.getElementById(id);

  if (elemento && window.bootstrap) {
    bootstrap.Modal.getOrCreateInstance(elemento).show();
  }
}

function fecharModalForcado(elemento) {
  elemento.classList.remove('show');
  elemento.style.display = 'none';
  elemento.setAttribute('aria-hidden', 'true');
  document.body.classList.remove('modal-open');
  document.body.style.removeProperty('overflow');
  document.body.style.removeProperty('padding-right');
  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.remove();
  });
}

function fecharModal(id) {
  const elemento = document.getElementById(id);

  if (!elemento || !window.bootstrap) {
    return;
  }

  bootstrap.Modal.getOrCreateInstance(elemento).hide();

  // Em alguns casos o Bootstrap deixa _isTransitioning preso e o hide() não
  // conclui. Se o modal ainda estiver aberto depois da transição, força o
  // fechamento e limpa o backdrop.
  window.setTimeout(function () {
    if (elemento.classList.contains('show')) {
      fecharModalForcado(elemento);
    }
  }, 300);
}

// Fallback para os botões data-bs-dismiss="modal": se o Bootstrap não concluir
// a transição, fecha o modal e remove o backdrop.
document.addEventListener('click', function (evento) {
  const botao = evento.target.closest('[data-bs-dismiss="modal"]');

  if (!botao) {
    return;
  }

  const modal = botao.closest('.modal');

  if (!modal) {
    return;
  }

  window.setTimeout(function () {
    if (modal.classList.contains('show')) {
      fecharModalForcado(modal);
    }
  }, 300);
});

/**
 * Encerra a sessão no servidor (controllers/sair.php apaga a sessão do banco).
 */
function sair() {
  window.location.href = urlSair();
}
