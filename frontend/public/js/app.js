import { ApiError, authApi, pessoasApi, vendasApi } from './api.js';
import { validarPessoa } from './validador.js';
import * as ui from './ui.js';
import * as vendasUi from './ui/vendas.js';

/**
 * Trava de envio: a validação roda no cliente, mas o envio é assíncrono,
 * e dois toques no botão (ou Enter repetido) disparariam dois POSTs.
 * Enquanto um envio está em curso, os seguintes são ignorados — não
 * enfileirados — e o botão fica desabilitado para o usuário ver o estado.
 */
let enviando = false;

function tratarErro(erro, mensagemPadrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErros(erro.fields);
    ui.exibirMensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  ui.exibirMensagem(mensagemPadrao, 'erro');
}

async function carregarPessoas() {
  ui.exibirCarregando();

  try {
    const pessoas = await pessoasApi.listar();
    ui.renderizarTabela(pessoas, { aoEditar: iniciarEdicao, aoRemover: excluirPessoa });
  } catch (erro) {
    ui.renderizarTabela([], { aoEditar: iniciarEdicao, aoRemover: excluirPessoa });
    tratarErro(erro, 'Não foi possível carregar os cadastros.');
  }
}

async function carregarVendas() {
  try {
    vendasUi.renderizarVendas(await vendasApi.listarVendas());
  } catch (erro) {
    console.error(erro);
    vendasUi.exibirMensagemVenda('Não foi possível carregar as vendas.', 'erro');
  }
}

async function salvarVenda(evento) {
  evento.preventDefault();
  const botao = document.querySelector('#botao-registrar-venda');

  if (botao.disabled) {
    return;
  }

  botao.disabled = true;

  try {
    await vendasApi.criarVenda(vendasUi.obterDadosVenda());
    vendasUi.limparFormularioVenda();
    vendasUi.exibirMensagemVenda('Venda registrada com sucesso.', 'sucesso');
    await carregarVendas();
  } catch (erro) {
    if (erro instanceof ApiError) {
      const primeiroErro = Object.values(erro.fields)[0];
      vendasUi.exibirMensagemVenda(primeiroErro ?? erro.message, 'erro');
    } else {
      console.error(erro);
      vendasUi.exibirMensagemVenda('Não foi possível registrar a venda.', 'erro');
    }
  } finally {
    botao.disabled = false;
  }
}

async function iniciarEdicao(id) {
  try {
    const pessoa = await pessoasApi.buscar(id);
    ui.iniciarEdicao(pessoa);
    ui.exibirMensagem(`Editando o cadastro de ${pessoa.nome}.`, 'info');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o cadastro.');
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dados = ui.obterDadosFormulario();
  const erros = validarPessoa(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErros(erros);
    ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErros();
  const id = ui.obterIdEmEdicao();

  enviando = true;
  ui.definirEnvioEmAndamento(true);

  try {
    if (id === null) {
      await pessoasApi.criar(dados);
      ui.exibirMensagem('Pessoa cadastrada com sucesso.', 'sucesso');
    } else {
      await pessoasApi.atualizar(id, dados);
      ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    await carregarPessoas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o cadastro.');
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirPessoa(pessoa) {
  const confirmado = window.confirm(`Excluir o cadastro de "${pessoa.nome}"?`);

  if (!confirmado) {
    return;
  }

  try {
    await pessoasApi.remover(pessoa.id);

    if (ui.obterIdEmEdicao() === pessoa.id) {
      ui.limparFormulario();
    }

    ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
    await carregarPessoas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o cadastro.');
  }
}

function iniciarAplicacao() {
  ui.aoSubmeter(salvar);
  ui.aoCancelarEdicao(() => {
    ui.limparFormulario();
    ui.exibirMensagem('Edição cancelada.', 'info');
  });
  ui.configurarEventosDeFormulario();
  vendasUi.aoSubmeterVenda(salvarVenda);
  carregarPessoas();
  carregarVendas();
}

let aplicacaoIniciada = false;

function mostrarLogin(mensagem = '') {
  document.querySelector('#login-screen').hidden = false;
  document.querySelector('#app-conteudo').hidden = true;
  document.querySelector('#chatbot').hidden = true;
  document.querySelector('#botao-sair').hidden = true;
  document.querySelector('#erro-login').textContent = mensagem;
  document.querySelector('#erro-login').hidden = mensagem === '';
}

function mostrarAplicacao() {
  document.querySelector('#login-screen').hidden = true;
  document.querySelector('#app-conteudo').hidden = false;
  document.querySelector('#chatbot').hidden = false;
  document.querySelector('#botao-sair').hidden = false;

  if (!aplicacaoIniciada) {
    aplicacaoIniciada = true;
    iniciarAplicacao();
  }
}

async function carregarCredenciaisDemo() {
  try {
    const credenciais = await authApi.demoCredentials();
    document.querySelector('#login-usuario').textContent = credenciais.username;
    document.querySelector('#login-senha').textContent = credenciais.password;
    document.querySelector('#login-usuario-entrada').value = credenciais.username;
    document.querySelector('#login-senha-entrada').value = credenciais.password;
  } catch (erro) {
    console.error(erro);
    document.querySelector('#login-usuario').textContent = 'indisponível';
    document.querySelector('#login-senha').textContent = 'indisponível';
    mostrarLogin('Não foi possível carregar as credenciais de demonstração.');
  }
}

async function enviarLogin(evento) {
  evento.preventDefault();
  const botao = document.querySelector('#botao-login');
  botao.disabled = true;

  try {
    await authApi.login(
      document.querySelector('#login-usuario-entrada').value,
      document.querySelector('#login-senha-entrada').value,
    );
    mostrarAplicacao();
  } catch (erro) {
    mostrarLogin(erro instanceof ApiError ? erro.message : 'Não foi possível entrar.');
    if (!(erro instanceof ApiError)) console.error(erro);
  } finally {
    botao.disabled = false;
  }
}

async function sair() {
  const botao = document.querySelector('#botao-sair');
  botao.disabled = true;

  try {
    await authApi.logout();
    mostrarLogin();
  } catch (erro) {
    console.error(erro);
    ui.exibirMensagem('Não foi possível encerrar a sessão.', 'erro');
  } finally {
    botao.disabled = false;
  }
}

async function iniciar() {
  document.querySelector('#form-login').addEventListener('submit', enviarLogin);
  document.querySelector('#botao-sair').addEventListener('click', sair);
  globalThis.addEventListener?.('auth:expired', () => {
    mostrarLogin('Sua sessão expirou. Entre novamente para continuar.');
  });

  await carregarCredenciaisDemo();

  try {
    await authApi.session();
    mostrarAplicacao();
  } catch (erro) {
    if (erro instanceof ApiError && erro.status === 401) {
      mostrarLogin();
      return;
    }

    console.error(erro);
    mostrarLogin('Não foi possível verificar a sessão. Confirme se a API está em execução.');
  }
}

iniciar();
