/**
 * Mostra uma mensagem centralizada por alguns segundos.
 *
 * @param {string} msg  texto exibido
 * @param {string} tipo 'sucesso' (verde, padrão) ou 'erro' (vermelho)
 */
function escreverMensagemNaTela(msg, tipo) {
  const container = $('#mensagem-upload');
  const cor = tipo === 'erro' ? 'text-danger' : 'text-success';
  const duracao = tipo === 'erro' ? 3500 : 1500;

  container.html('<span class="' + cor + '">' + msg + '</span>');
  container.fadeIn(300);
  setTimeout(() => {
    container.fadeOut(300, function () {
      container.html('');
    });
  }, duracao);
}
