import { API_BASE_URL } from './config.js';

/**
 * Erro de API com status HTTP e erros por campo (quando houver).
 */
export class ApiError extends Error {
  constructor(message, status, fields = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

async function lerJson(response) {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

/**
 * Cria o cliente HTTP da API.
 *
 * `baseUrl` e `fetchImpl` entram por parâmetro para permitir testes
 * sem rede e sem depender de globais (inversão de dependência).
 */
export function criarPessoasApi({
  baseUrl = API_BASE_URL,
  fetchImpl = (entrada, opcoes) => globalThis.fetch(entrada, opcoes),
} = {}) {
  async function request(path, { method = 'GET', body } = {}) {
    const options = {
      method,
      headers: { Accept: 'application/json' },
    };

    if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    let response;

    try {
      response = await fetchImpl(`${baseUrl}${path}`, { ...options, credentials: 'include' });
    } catch {
      throw new ApiError(
        'Não foi possível conectar ao servidor. Verifique se o backend está em execução.',
        0,
      );
    }

    if (response.status === 204) {
      return null;
    }

    const payload = await lerJson(response);

    if (!response.ok) {
      const erro = payload?.error;

      if (response.status === 401 && !path.startsWith('/auth/')
        && typeof globalThis.dispatchEvent === 'function'
        && typeof CustomEvent === 'function'
      ) {
        globalThis.dispatchEvent(new CustomEvent('auth:expired'));
      }

      throw new ApiError(
        erro?.message ?? `Erro inesperado (HTTP ${response.status}).`,
        response.status,
        erro?.fields ?? {},
      );
    }

    // 2xx sem JSON: um proxy devolvendo HTML, um redirecionamento para a página
    // de login etc. Sem esta checagem, o chamador receberia null e quebraria
    // em "Cannot read properties of null (reading 'data')".
    if (payload === null) {
      throw new ApiError(
        `Resposta inesperada do servidor (HTTP ${response.status}): o corpo não é JSON.`,
        response.status,
      );
    }

    return payload;
  }

  return {
    listar: async () => (await request('/pessoas')).data,

    buscar: async (id) => (await request(`/pessoas/${id}`)).data,

    criar: async (dados) => (await request('/pessoas', { method: 'POST', body: dados })).data,

    atualizar: async (id, dados) => (await request(`/pessoas/${id}`, { method: 'PUT', body: dados })).data,

    remover: async (id) => request(`/pessoas/${id}`, { method: 'DELETE' }),

    listarVendas: async () => (await request('/vendas')).data,

    criarVenda: async (dados) => (await request('/vendas', { method: 'POST', body: dados })).data,

    demoCredentials: async () => (await request('/auth/demo-credentials')).data,

    session: async () => (await request('/auth/session')).data,

    login: async (username, password) => request('/auth/login', {
      method: 'POST',
      body: { username, password },
    }),

    logout: async () => request('/auth/logout', { method: 'POST' }),
  };
}

/** Instância usada pela aplicação, com a configuração padrão. */
export const pessoasApi = criarPessoasApi();
export const vendasApi = criarPessoasApi();
export const authApi = criarPessoasApi();
