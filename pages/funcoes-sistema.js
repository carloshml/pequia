/**
 * Mostra uma mensagem centralizada por alguns segundos.
 *
 * @param {string} msg  texto exibido
 * @param {string} tipo 'sucesso' (verde, padrão) ou 'erro' (vermelho)
 */
function escreverMensagemNaTela(msg, tipo) {
  const container = document.getElementById('mensagem-upload');

  if (!container) {
    return;
  }

  const erro = tipo === 'erro';
  const icone = erro ? 'fa-exclamation-circle' : 'fa-check-circle';

  container.className = 'text-center ' + (erro ? 'mensagem-erro' : 'mensagem-sucesso');
  container.innerHTML = '<i class="fas ' + icone + '"></i><span></span>';
  container.querySelector('span').textContent = msg;
  container.style.display = 'block';

  clearTimeout(container._timerMensagem);

  container._timerMensagem = setTimeout(function () {
    container.style.display = 'none';
    container.innerHTML = '';
  }, erro ? 4000 : 1800);
}
