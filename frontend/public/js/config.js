/**
 * Endereço da API.
 * Frontend e backend são aplicações separadas (portas diferentes),
 * por isso o endereço completo é declarado em um lugar só.
 */
const apiHost = globalThis.location?.hostname || 'localhost';

export const API_BASE_URL = `http://${apiHost}:8081`;
