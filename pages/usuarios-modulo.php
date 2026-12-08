<?php
require_once __DIR__ . '/../config/auth.php';

// Gerenciamento de usuários: somente administrador.
exigirAdmin();

include_once('componente-login.php');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Pequia - Gerenciamento de Usuários</title>
    <!-- Bootstrap core CSS -->
    <!-- Using Font Awesome CDN instead of local file -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <link href="../assets/css/styles.css?v=8" rel="stylesheet" />
    <script src="../assets/js/script-local.js?v=6"></script>
    <?php echo sessionJs(); ?>
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #6f42c1;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
            --warning-color: #f6c23e;
            --info-color: #36b9cc;
        }

        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .page-header {
            border-bottom: 1px solid #e3e6f0;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }

        .card {
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            border: 1px solid #e3e6f0;
            margin-bottom: 1.5rem;
        }

        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 600;
        }

        .table-container {
            background: white;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            overflow: hidden;
        }

        .table th {
            border-top: none;
            font-weight: 600;
            color: #5a5c69;
            padding: 0.75rem;
            background-color: #f8f9fc;
        }

        .table td {
            padding: 0.75rem;
            vertical-align: middle;
        }

        .btn-table {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
        }

        .btn-new {
            background-color: var(--success-color);
            border-color: var(--success-color);
            font-weight: 600;
        }

        .btn-new:hover {
            background-color: #17a673;
            border-color: #17a673;
        }

        .badge-admin {
            background-color: var(--secondary-color);
        }

        .badge-client {
            background-color: var(--info-color);
        }

        .modal-header {
            background-color: var(--primary-color);
            color: white;
        }

        .control-label {
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .form-control {
            border-radius: 0.35rem;
            padding: 0.5rem 0.75rem;
        }

        .help-inline {
            font-size: 0.85rem;
        }

        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.875rem;
            }

            .btn-table {
                width: 32px;
                height: 32px;
                font-size: 0.875rem;
            }

            .actions-column {
                min-width: 120px;
            }
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-weight: bold;
        }
    </style>
</head>

<body id="page-top">
    <!-- Navigation-->
    <script>
        const a = document.getElementById('page-top').innerHTML;
        document.getElementById('page-top').innerHTML = nav() + a;
    </script>

    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">
                <div class="page-header mt-4">
                    <div class="row align-items-center">
                        <div class="col">
                            <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-users me-2"></i>Gerenciamento de Usuários
                            </h1>
                        </div>
                        <div class="col-auto">
                            <button id="btn_abrir_modal_para_inserir" type="button" class="btn btn-new"
                                data-bs-toggle="modal" data-bs-target="#meu_modal">
                                <i class="fas fa-plus me-2"></i>Novo Usuário
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">Lista de Usuários</h6>
                        <div class="input-group" style="width: 250px;">
                            <input type="text" class="form-control" placeholder="Pesquisar..." aria-label="Search">
                            <button class="btn btn-primary" type="button">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <div class="table-responsive">
                                <table class="table table-hover" id="contactsTable">
                                    <thead>
                                        <tr>
                                            <th scope="col">ID</th>
                                            <th scope="col">Usuário</th>
                                            <th scope="col">Login</th>
                                            <th scope="col">Endereço</th>
                                            <th scope="col">Contato</th>
                                            <th scope="col">Tipo</th>
                                            <th scope="col" class="actions-column">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody id="todo_contatos">
                                        <!-- os contatos aqui são gerado dinamicamente com a função atualizarContatos(); -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <nav class="mt-3" aria-label="Paginação de usuários">
                            <ul class="pagination pagination-sm justify-content-center mb-0" id="paginacao_usuarios"></ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JS -->
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"></script>
    <script src="../assets/bootstrap-5.3.3-dist/js/bootstrap.bundle.min.js"></script>

    <script type="text/javascript">
        // Your JavaScript code remains the same, just updating the table row generation
        function definirTexto(id, texto) {
            const elemento = document.getElementById(id);

            if (elemento) {
                elemento.textContent = texto || '';
            }
        }

        function definirValor(id, valor) {
            const elemento = document.getElementById(id);

            if (elemento) {
                elemento.value = valor === null || valor === undefined ? '' : valor;
            }
        }

        let paginaUsuarios = 1;
        let paginasUsuarios = 1;

        function renderizarPaginacaoUsuarios() {
            const lista = document.getElementById('paginacao_usuarios');

            if (!lista) {
                return;
            }

            if (paginasUsuarios <= 1) {
                lista.innerHTML = '';
                return;
            }

            const item = function (pagina, rotulo, ativo, desabilitado) {
                return '<li class="page-item' + (ativo ? ' active' : '') + (desabilitado ? ' disabled' : '') + '">' +
                    '<a class="page-link" href="#" data-pagina="' + pagina + '"' +
                    (desabilitado ? ' tabindex="-1" aria-disabled="true"' : '') + '>' + rotulo + '</a></li>';
            };

            let html = item(paginaUsuarios - 1, '&laquo;', false, paginaUsuarios <= 1);

            for (let numero = 1; numero <= paginasUsuarios; numero++) {
                html += item(numero, String(numero), numero === paginaUsuarios, false);
            }

            html += item(paginaUsuarios + 1, '&raquo;', false, paginaUsuarios >= paginasUsuarios);
            lista.innerHTML = html;
        }

        async function atualizarContatos(pagina = paginaUsuarios) {
            try {
                const resposta = await fetch(
                    '../controllers/usuarios-controller.php?atulizar-usuarios=true&pagina=' + encodeURIComponent(pagina)
                );
                const dados = await resposta.json();
                const usuarios = dados.usuarios || [];

                paginaUsuarios = dados.pagina || 1;
                paginasUsuarios = dados.paginas || 1;

                if (usuarios.length === 0 && paginaUsuarios > 1) {
                    await atualizarContatos(paginaUsuarios - 1);
                    return;
                }

                let textoUsu = '';

                usuarios.forEach(function (usuario) {
                    const nomeIniciais = usuario.nome.split(' ').map(function (n) {
                        return n[0];
                    }).join('').toUpperCase();
                    const tipoBadge = usuario.tipo === 'ADMINISTRADOR'
                        ? '<span class="badge badge-admin">ADMIN</span>'
                        : '<span class="badge badge-client">CLIENTE</span>';
                    const pendenteBadge = usuario.precisa_trocar_senha
                        ? ' <span class="badge bg-warning text-dark" title="Troca de senha pendente">senha</span>'
                        : '';

                    textoUsu += '<tr>';
                    textoUsu += '<td>' + usuario.id + '</td>';
                    textoUsu += '<td><div class="user-avatar">' + nomeIniciais.substring(0, 2) + '</div>' + usuario.nome + '</td>';
                    textoUsu += '<td>' + usuario.login + '</td>';
                    textoUsu += '<td>' + (usuario.endereco || '-') + '</td>';
                    textoUsu += '<td><div>' + (usuario.telefone || '-') + '</div><small class="text-muted">' + usuario.email + '</small></td>';
                    textoUsu += '<td>' + tipoBadge + pendenteBadge + '</td>';
                    textoUsu += '<td>';
                    textoUsu += '<a class="btn btn-info btn-table btn_ler_contato" id="btnrd_' + usuario.id + '" data-bs-toggle="modal" data-bs-target="#modal_read" title="Visualizar"><i class="fas fa-eye"></i></a>';
                    textoUsu += '<a class="btn btn-warning btn-table btn_update_contato" id="btnupdt_' + usuario.id + '" data-bs-toggle="modal" data-bs-target="#modal_update" title="Editar"><i class="fas fa-edit"></i></a>';
                    textoUsu += '<a class="btn btn-danger btn-table btn_apaga_contato" id="btndlt_' + usuario.id + '" data-bs-toggle="modal" data-bs-target="#modal_delete" title="Excluir"><i class="fas fa-trash"></i></a>';
                    textoUsu += '</td>';
                    textoUsu += '</tr>';
                });

                document.getElementById('todo_contatos').innerHTML = textoUsu;
                renderizarPaginacaoUsuarios();
            } catch (erro) {
                console.error('Erro ao listar usuários', erro);
            }
        }

        async function carregarUsuario(id, modo) {
            try {
                const resposta = await fetch('../controllers/usuarios-controller.php?id=' + encodeURIComponent(id), {
                    headers: { 'Accept': 'application/json' }
                });
                const usuario = await resposta.json();

                if (modo === 'read') {
                    definirTexto('rd_nome_contato', usuario.nome);
                    definirTexto('rd_endereco_contato', usuario.endereco);
                    definirTexto('rd_telefone_contato', usuario.telefone);
                    definirTexto('rd_email_contato', usuario.email);
                    definirTexto('rd_sexo_contato', usuario.sexo);
                    definirTexto('rd_login_contato', usuario.login);
                    return;
                }

                definirValor('input_id_contato', id);
                document.getElementById('btn_concluir_update_contato').setAttribute('data-id', id);
                definirValor('input_nome_contato', usuario.nome);
                definirValor('input_login_contato', usuario.login);
                definirValor('input_endereco_contato', usuario.endereco);
                definirValor('input_telefone_contato', usuario.telefone);
                definirValor('input_email_contato', usuario.email);
                definirValor('select_tipo_contato', usuario.tipo || 'CLIENTE');
                document.getElementById('sexo_M').checked = usuario.sexo === 'M';
                document.getElementById('sexo_F').checked = usuario.sexo === 'F';
            } catch (erro) {
                console.error('Erro ao carregar usuário', erro);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const corpoTabela = document.querySelector('#contactsTable tbody');

            corpoTabela.addEventListener('click', function (evento) {
                const apagar = evento.target.closest('.btn_apaga_contato');

                if (apagar) {
                    document.getElementById('btn-deletar-contato-concluir')
                        .setAttribute('idDeletar', apagar.id.split('_')[1]);
                    return;
                }

                const ler = evento.target.closest('.btn_ler_contato');

                if (ler) {
                    carregarUsuario(ler.id.split('_')[1], 'read');
                    return;
                }

                const editar = evento.target.closest('.btn_update_contato');

                if (editar) {
                    carregarUsuario(editar.id.split('_')[1], 'edit');
                }
            });

            document.getElementById('btn-deletar-contato-concluir').addEventListener('click', async function () {
                const idContato = this.getAttribute('idDeletar');

                if (!idContato) {
                    return;
                }

                try {
                    const resposta = await enviarPost('../controllers/delete.php', {
                        id: idContato,
                        csrf_token: sessaoAtual().csrfToken
                    });

                    fecharModal('modal_delete');

                    if (resposta.json && resposta.json.ok) {
                        atualizarContatos();
                    } else {
                        alert((resposta.json && resposta.json.erro) || 'Não foi possível excluir o usuário.');
                    }
                } catch (erro) {
                    alert('Não foi possível excluir o usuário.');
                }
            });

            document.getElementById('btn_abrir_modal_para_inserir').addEventListener('click', function () {
                ['in_m_c_nome', 'in_m_c_endereco', 'in_m_c_telefone', 'in_m_c_email', 'in_m_c_senha', 'in_m_c_senha2', 'in_m_c_login']
                    .forEach(function (id) { definirValor(id, ''); });

                ['erro_nome', 'erro_endereco', 'erro_telefone', 'erro_email1', 'erro_email2', 'erro_sexo', 'erro_senha', 'erro_senha2', 'erro_login']
                    .forEach(function (id) { definirTexto(id, ''); });

                document.getElementById('sexoM').checked = true;
            });

            document.getElementById('btn_concluir_update_contato').addEventListener('click', async function () {
                const idContato = document.getElementById('input_id_contato').value || this.getAttribute('data-id');
                const dados = new FormData(document.getElementById('form_contato_update'));

                if (idContato) {
                    dados.append('id', idContato);
                }

                try {
                    const resposta = await enviarPost('../controllers/update-usuario.php', dados);
                    const retorno = resposta.json || {};

                    if (retorno.valido) {
                        fecharModal('modal_update');
                        atualizarContatos();
                        return;
                    }

                    const erros = retorno.erros || {};
                    const campos = {
                        'erro_nomeup': 'nome',
                        'erro_enderecoup': 'endereco',
                        'erro_telefoneup': 'telefone',
                        'erro_email1up': 'email',
                        'erro_sexoup': 'sexo',
                        'erro_loginup': 'login',
                        'erro_tipoup': 'tipo'
                    };

                    Object.keys(campos).forEach(function (id) {
                        definirTexto(id, erros[campos[id]] || '');
                    });
                } catch (erro) {
                    alert('Não foi possível atualizar o usuário.');
                }
            });

            document.getElementById('btn_forcar_troca_senha').addEventListener('click', async function () {
                const idContato = document.getElementById('input_id_contato').value;

                if (!idContato) {
                    return;
                }

                if (!confirm('Exigir que este usuário troque a senha no próximo login? As sessões abertas serão encerradas.')) {
                    return;
                }

                try {
                    const resposta = await enviarPost('../controllers/usuario-forcar-troca-senha.php', {
                        id: idContato,
                        csrf_token: sessaoAtual().csrfToken
                    });

                    if (resposta.json && resposta.json.ok) {
                        alert('Troca de senha exigida. O usuário precisará definir uma nova senha no próximo login.');
                        atualizarContatos();
                    } else {
                        alert((resposta.json && resposta.json.erro) || 'Não foi possível forçar a troca de senha.');
                    }
                } catch (erro) {
                    alert('Não foi possível forçar a troca de senha.');
                }
            });

            document.getElementById('btn_salvar_contato').addEventListener('click', async function () {
                const dados = new FormData(document.getElementById('form_contato'));

                try {
                    const resposta = await enviarPost('../controllers/usuarios-controller.php', dados);
                    const retorno = resposta.json || {};
                    const validacao = retorno.error || [];

                    if (validacao[0] && validacao[0].valido !== 'false') {
                        fecharModal('meu_modal');
                        atualizarContatos(1);
                        return;
                    }

                    const erros = {
                        'erro_nome': 1,
                        'erro_endereco': 2,
                        'erro_telefone': 3,
                        'erro_email1': 4,
                        'erro_email2': 5,
                        'erro_sexo': 6,
                        'erro_senha': 7,
                        'erro_senha2': 8,
                        'erro_login': 9
                    };

                    Object.keys(erros).forEach(function (id) {
                        definirTexto(id, '');
                    });

                    Object.keys(erros).forEach(function (id) {
                        const item = validacao[erros[id]];

                        if (item && item.temErro) {
                            definirTexto(id, item.motivo);
                        }
                    });
                } catch (erro) {
                    alert('Não foi possível cadastrar o usuário.');
                }
            });

            const paginacaoUsuarios = document.getElementById('paginacao_usuarios');

            if (paginacaoUsuarios) {
                paginacaoUsuarios.addEventListener('click', function (evento) {
                    const link = evento.target.closest('a[data-pagina]');

                    if (!link || link.closest('.disabled')) {
                        return;
                    }

                    evento.preventDefault();
                    const pagina = parseInt(link.getAttribute('data-pagina'), 10);

                    if (pagina >= 1 && pagina <= paginasUsuarios && pagina !== paginaUsuarios) {
                        atualizarContatos(pagina);
                    }
                });
            }

            atualizarContatos();
        });    </script>

<!-- Modal Create -->
<div class="modal fade" id="meu_modal" tabindex="-1" role="dialog" aria-labelledby="Modais" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="Modais">Adicionar Usuário</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar">
                    </button>
            </div>
            <div class="modal-body">
                <div class="container">
                    <div clas="span10 offset1">
                        <div class="card">
                            <div class="card-body">
                                <form id="form_contato" class="form-horizontal">
                                    <!-- action="index.php" method="post" -->
                                    <div class="control-group">
                                        <label class="control-label">Nome</label>
                                        <div class="controls">
                                            <input id="in_m_c_nome" size="50" class="form-control" name="nome"
                                                type="text" placeholder="Nome" required="" value="">
                                            <span id="erro_nome" class="help-inline text-warning"></span>
                                        </div>
                                    </div>
                                    <div class="control-group">
                                        <label class="control-label">Login</label>
                                        <div class="controls">
                                            <input id="in_m_c_login" size="50" autocomplete="off" class="form-control"
                                                name="login" type="text" placeholder="login" required="" value="">
                                            <span id="erro_login" class="help-inline text-warning"></span>
                                        </div>
                                    </div>
                                    <div class="control-group ">
                                        <label class="control-label">Endereço</label>
                                        <div class="controls">
                                            <input id="in_m_c_endereco" size="80" class="form-control" name="endereco"
                                                type="text" placeholder="Endereço" required="" value="">
                                            <span id="erro_endereco" class="help-inline text-warning"></span>
                                        </div>
                                    </div>
                                    <div class="control-group ">
                                        <label class="control-label">Tipo:</label>
                                        <div class="controls">
                                            <select class="form-select" aria-label="Tipo de cliente" name="tipo" id="">
                                                <option value="CLIENTE"> CLIENTE </option>
                                                <option value="ADMINISTRADOR"> ADMINISTRADOR </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col">
                                            <div class="control-group ">
                                                <label class="control-label">Telefone</label>
                                                <div class="controls">
                                                    <input id="in_m_c_telefone" size="35" class="form-control"
                                                        name="telefone" type="text" placeholder="Telefone" required=""
                                                        value="">
                                                    <span id="erro_telefone" class="help-inline text-warning"></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="control-group ">
                                                <label class="control-label">Email</label>
                                                <div class="controls">
                                                    <input id="in_m_c_email" size="40" class="form-control" name="email"
                                                        type="text" placeholder="Email" required="" value="">
                                                    <span id="erro_email1" class="help-inline text-warning"></span>
                                                    <span id="erro_email2" class="help-inline text-warning"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col">
                                            <div class="control-group ">
                                                <label class="control-label">Senha</label>
                                                <div class="controls">
                                                    <input id="in_m_c_senha" size="80" class="form-control" name="senha"
                                                        type="password" placeholder="senha" required="true" value="">

                                                </div>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <div class="control-group ">
                                                <label class="control-label">Repita a Senha</label>
                                                <div class="controls">
                                                    <input id="in_m_c_senha2" size="80" class="form-control"
                                                        name="senha2" type="password" placeholder="senha"
                                                        required="true" value="">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <span id="erro_senha" class="help-inline text-warning"></span>
                                    <span id="erro_senha2" class="help-inline text-warning"></span>
                                    <div class="control-group ">
                                        <label class="control-label">Sexo</label>
                                        <span id="erro_sexo" class="help-inline text-warning"></span>
                                        <div class="controls">
                                            <div class="form-check">
                                                <p class="form-check-label">
                                                    <input class="form-check-input" type="radio" name="sexo" id="sexoM"
                                                        value="M" /> Masculino
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="sexo" id="sexoF"
                                                    value="F" /> Feminino
                                            </div>
                                            </p>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button id="btn_salvar_contato" class="btn btn-success">Adicionar</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal  Delete-->
<div class="modal fade" id="modal_delete" tabindex="-1" role="dialog" aria-labelledby="Modais" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="Modais">Deseja Deletar</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar">
                    </button>
            </div>
            <div class="modal-body">
                <div class="container">
                    <div clas="span10 offset1">

                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                <button id="btn-deletar-contato-concluir" class="btn btn-danger">deletar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal  informacao-->
<div class="modal fade" id="modal_read" tabindex="-1" role="dialog" aria-labelledby="Modais" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="Modais">Informações do Usuário</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar">
                    </button>
            </div>
            <div class="modal-body">
                <div class="container">
                    <div class="span10 offset1">
                        <div class="card">

                            <div class="container">
                                <div class="form-horizontal">
                                    <div class="control-group">
                                        <label class="control-label">Nome</label>
                                        <div class="controls">
                                            <label class="carousel-inner" id="rd_nome_contato"> </label>
                                        </div>
                                    </div>

                                    <div class="control-group">
                                        <label class="control-label">login</label>
                                        <div class="controls">
                                            <label class="carousel-inner" id="rd_login_contato"> </label>
                                        </div>
                                    </div>

                                    <div class="control-group">
                                        <label class="control-label">Endereço</label>
                                        <div class="controls">
                                            <label class="carousel-inner" id="rd_endereco_contato"> </label>
                                        </div>
                                    </div>

                                    <div class="control-group">
                                        <label class="control-label">Telefone</label>
                                        <div class="controls">
                                            <label class="carousel-inner" id="rd_telefone_contato"> </label>
                                        </div>
                                    </div>

                                    <div class="control-group">
                                        <label class="control-label">Email</label>
                                        <div class="controls">
                                            <label class="carousel-inner" id="rd_email_contato"> </label>
                                        </div>
                                    </div>

                                    <div class="control-group">
                                        <label class="control-label">Sexo</label>
                                        <div class="controls">
                                            <label class="carousel-inner" id="rd_sexo_contato"> </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal  Update-->
<div class="modal fade" id="modal_update" tabindex="-1" role="dialog" aria-labelledby="Modais" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="Modais">Atualizar Usuário</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar">
                    </button>
            </div>
            <div class="modal-body">
                <div class="container">
                    <div clas="span10 offset1">
                        <div class="card">
                            <div class="card-body">
                                <form id="form_contato_update" class="form-horizontal">
                                    <div class="row">
                                        <div class="mb-3 col-md-3">
                                            <label class="control-label" for="input_id_contato">Cód</label>
                                            <input disabled id="input_id_contato" class="form-control" name="codigo"
                                                type="text" placeholder="Cód">
                                        </div>
                                        <div class="mb-3 col-md-9">
                                            <label class="control-label" for="input_nome_contato">Nome</label>
                                            <input id="input_nome_contato" class="form-control" name="nome" type="text"
                                                placeholder="Nome" required>
                                            <span id="erro_nomeup" class="help-inline text-warning"></span>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="control-label" for="input_login_contato">Login</label>
                                        <input id="input_login_contato" class="form-control" name="login" type="text"
                                            placeholder="Login" required>
                                        <span id="erro_loginup" class="help-inline text-warning"></span>
                                    </div>

                                    <div class="mb-3">
                                        <label class="control-label" for="input_endereco_contato">Endereço</label>
                                        <input id="input_endereco_contato" class="form-control" name="endereco"
                                            type="text" placeholder="Endereço" required>
                                        <span id="erro_enderecoup" class="help-inline text-warning"></span>
                                    </div>

                                    <div class="row">
                                        <div class="mb-3 col-md-6">
                                            <label class="control-label" for="input_telefone_contato">Telefone</label>
                                            <input id="input_telefone_contato" class="form-control" name="telefone"
                                                type="text" placeholder="Telefone" required>
                                            <span id="erro_telefoneup" class="help-inline text-warning"></span>
                                        </div>
                                        <div class="mb-3 col-md-6">
                                            <label class="control-label" for="input_email_contato">Email</label>
                                            <input id="input_email_contato" class="form-control" name="email" type="text"
                                                placeholder="Email" required>
                                            <span id="erro_email1up" class="help-inline text-warning"></span>
                                            <span id="erro_email2up" class="help-inline text-warning"></span>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="mb-3 col-md-6">
                                            <label class="control-label" for="select_tipo_contato">Tipo</label>
                                            <select id="select_tipo_contato" name="tipo" class="form-control">
                                                <option value="CLIENTE">CLIENTE</option>
                                                <option value="ADMINISTRADOR">ADMINISTRADOR</option>
                                            </select>
                                            <span id="erro_tipoup" class="help-inline text-warning"></span>
                                        </div>
                                        <div class="mb-3 col-md-6">
                                            <label class="control-label">Sexo</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="sexo" value="M"
                                                    id="sexo_M">
                                                <label class="form-check-label" for="sexo_M">Masculino</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="sexo" value="F"
                                                    id="sexo_F">
                                                <label class="form-check-label" for="sexo_F">Feminino</label>
                                            </div>
                                            <span id="erro_sexoup" class="help-inline text-warning"></span>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button id="btn_forcar_troca_senha" type="button" class="btn btn-warning me-auto">Forçar troca de senha</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                    <button id="btn_concluir_update_contato" type="button" class="btn btn-success">Atualizar</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
