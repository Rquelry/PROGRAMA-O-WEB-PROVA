import { responder } from './chatbot-respostas.js';

function adicionarMensagem(texto, classe) {
  const mensagem = document.createElement('p');
  mensagem.className = `mensagem-chatbot ${classe}`;
  mensagem.textContent = texto;
  document.querySelector('#mensagens-chatbot').append(mensagem);
  mensagem.scrollIntoView({ block: 'nearest' });
}

const botao = document.querySelector('#botao-chatbot');
const painel = document.querySelector('#painel-chatbot');
const formulario = document.querySelector('#form-chatbot');
const entrada = document.querySelector('#pergunta-chatbot');

botao.addEventListener('click', () => {
  const aberto = botao.getAttribute('aria-expanded') === 'true';
  botao.setAttribute('aria-expanded', String(!aberto));
  painel.hidden = aberto;
  if (!aberto) entrada.focus();
});

formulario.addEventListener('submit', (evento) => {
  evento.preventDefault();
  const pergunta = entrada.value.trim();
  if (pergunta === '') return;
  adicionarMensagem(pergunta, 'mensagem-chatbot--usuario');
  adicionarMensagem(responder(pergunta), 'mensagem-chatbot--assistente');
  formulario.reset();
  entrada.focus();
});
