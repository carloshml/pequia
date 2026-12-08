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
  naveg += '<button class="navbar-toggler navbar-toggler-right text-uppercase font-weight-bold bg-primary text-white rounded" type="button" data-toggle="collapse" data-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">';
  naveg += 'Menu <i class="fas fa-bars"></i>';
  naveg += '</button>';
  naveg += '<div class="collapse navbar-collapse" id="navbarResponsive">';
  naveg += '<ul class="navbar-nav ml-auto">';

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
    naveg += '<a class="nav-link py-3 px-0 px-lg-3 rounded js-scroll-trigger" href="#" role="button" data-toggle="modal" data-target="#login-modal">';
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
 * Encerra a sessão no servidor (controllers/sair.php apaga a sessão do banco).
 */
function sair() {
  window.location.href = urlSair();
}
