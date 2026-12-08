/**
 * Mostra uma mensagem centralizada por alguns segundos.
 *
 * @param {string} msg  texto exibido
 * @param {string} tipo 'sucesso' (verde, padrão) ou 'erro' (vermelho)
 */
function escreverMensagemNaTela(msg, tipo) {
  const container = $('#mensagem-upload');
  const ehErro = tipo === 'erro';
  const duracao = ehErro ? 4000 : 1800;
  const icone = ehErro ? 'fa-exclamation-circle' : 'fa-check-circle';

  container
    .stop(true, true)
    .removeClass('mensagem-erro mensagem-sucesso')
    .addClass(ehErro ? 'mensagem-erro' : 'mensagem-sucesso')
    .attr({
      role: ehErro ? 'alert' : 'status',
      'aria-live': ehErro ? 'assertive' : 'polite'
    })
    .html('<i class="fas ' + icone + '"></i><span>' + msg + '</span>')
    .fadeIn(200);

  setTimeout(() => {
    container.fadeOut(200, function () {
      container.html('');
    });
  }, duracao);
}
