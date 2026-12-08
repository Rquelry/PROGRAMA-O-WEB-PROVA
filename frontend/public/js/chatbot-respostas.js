const respostas = [
  {
    palavras: ['cpf'],
    texto: 'O CPF deve ter 11 dígitos válidos e não pode ser repetido. Digite-o com ou sem pontuação.',
  },
  {
    palavras: ['venda', 'produto', 'preco', 'valor'],
    texto: 'Para registrar uma venda, informe cliente, produto, quantidade e valor unitário. O total é calculado automaticamente.',
  },
  {
    palavras: ['cadastro', 'pessoa', 'cliente'],
    texto: 'Use o formulário Nova pessoa para cadastrar. Os dados são validados no navegador e novamente pela API.',
  },
  {
    palavras: ['docker', 'executar', 'rodar', 'iniciar'],
    texto: 'Na pasta do projeto, execute: docker compose up --build. Depois abra http://localhost:8080.',
  },
];

function normalizar(texto) {
  return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
}

export function responder(pergunta) {
  const texto = normalizar(pergunta);
  const correspondencia = respostas.find(({ palavras }) => palavras.some((palavra) => texto.includes(palavra)));

  return correspondencia?.texto
    ?? 'Ainda não sei responder isso. Posso ajudar com CPF, cadastro de pessoas, vendas ou execução com Docker.';
}
