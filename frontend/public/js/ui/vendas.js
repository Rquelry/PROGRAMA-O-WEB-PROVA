function elemento(seletor) {
  return document.querySelector(seletor);
}

export function obterDadosVenda() {
  return {
    cliente: elemento('#venda-cliente').value.trim(),
    produto: elemento('#venda-produto').value.trim(),
    quantidade: elemento('#venda-quantidade').value,
    valor_unitario: elemento('#venda-valor').value,
  };
}

export function aoSubmeterVenda(handler) {
  elemento('#form-venda').addEventListener('submit', handler);
}

export function limparFormularioVenda() {
  elemento('#form-venda').reset();
  elemento('#venda-quantidade').value = '1';
}

export function exibirMensagemVenda(texto, tipo) {
  const mensagem = elemento('#mensagem-venda');
  mensagem.textContent = texto;
  mensagem.className = `mensagem mensagem--${tipo}`;
  mensagem.hidden = false;
}

export function renderizarVendas(vendas) {
  const corpo = elemento('#corpo-vendas');
  corpo.replaceChildren();

  vendas.forEach((venda) => {
    const linha = document.createElement('tr');
    [
      venda.cliente,
      venda.produto,
      String(venda.quantidade),
      formatarMoeda(venda.valor_unitario),
      formatarMoeda(venda.total),
    ].forEach((valor) => {
      const celula = document.createElement('td');
      celula.textContent = valor;
      linha.append(celula);
    });
    corpo.append(linha);
  });

  elemento('#vendas-vazias').hidden = vendas.length > 0;
}

function formatarMoeda(valor) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(valor));
}
