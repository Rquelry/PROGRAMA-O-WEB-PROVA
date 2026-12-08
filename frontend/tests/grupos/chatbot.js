import { responder } from '../../public/js/chatbot-respostas.js';
import { afirmar, afirmarContem } from '../assertivas.js';

export async function testeChatbot() {
  afirmarContem('11 dígitos', responder('Como validar meu CPF?'), 'responde dúvidas de CPF');
  afirmarContem('total é calculado', responder('Como registro uma venda?'), 'responde dúvidas de venda');
  afirmarContem('docker compose up --build', responder('Como executar com Docker?'), 'responde dúvidas de execução');
  afirmar(
    'pergunta fora da lista recebe orientação',
    responder('Qual é a previsão do tempo?').includes('Ainda não sei responder'),
  );

  return 4;
}
