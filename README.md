# Cadastro de Pessoas e Vendas — projeto didático em Docker

Projeto de estudo com CRUD completo (**C**reate, **R**ead, **U**pdate, **D**elete) de pessoas
(`nome`, `cpf`, `rg`, `nome da genitora`), registro/listagem de vendas e um assistente local de perguntas frequentes.

O objetivo é **pedagógico**: mostrar, com o mínimo de ferramentas possível, como um frontend e um backend
separados se comunicam por HTTP/JSON, e como organizar o código em camadas.

**Sem frameworks.** Nada de Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou npm.
Apenas Apache, PHP, JavaScript, HTML, CSS e Docker. (O `frontend/package.json` existe só para
declarar `type: module` e o script `npm test`; não há dependências para instalar.)

---

## 1. Stack e portas

| Camada        | Tecnologia                                 | Endereço                 |
| ------------- | ------------------------------------------ | ------------------------ |
| Frontend      | Apache `httpd:2.4-alpine` + HTML/CSS/JS    | http://localhost:8080    |
| Backend (API) | Apache + PHP 8.3 (imagem `php:8.3-apache`) | http://localhost:8081    |
| Banco         | MariaDB 11 via PDO                         | interno; volume persistente |

```
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP                 │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │
│  HTML + CSS + JS (ESM)   │ ◄───────────────────────  │  Router → Controller →   │
└──────────────────────────┘        JSON / erros       │  Service → Repository    │
                                                       │  → PDO → MariaDB         │
                                                       └──────────────────────────┘
```

Os dois containers são independentes: o frontend **não** executa PHP e a API **não** devolve HTML.
O único contrato entre eles é a API JSON documentada abaixo.

### Login para demonstração

A tela inicial mostra o usuário e a senha definidos no `.env`, como solicitado para a apresentação,
e permite entrar/sair. O backend cria uma sessão PHP e bloqueia as rotas de pessoas e vendas quando
não há sessão. O cookie da sessão é `HttpOnly` e `SameSite=Strict`; para HTTPS, defina
`SESSION_COOKIE_SECURE=1` no `.env`.

**Atenção:** como a senha é deliberadamente mostrada na tela e servida pela rota de configuração,
qualquer visitante consegue descobri-la. Esse login serve apenas para uma demonstração escolar local,
não protege dados em um site público e não deve ser reutilizado como senha pessoal. Para produção,
remova a exibição pública, use contas individuais e armazenamento de senha com hash. Nunca envie o
arquivo `.env` ao GitHub.

---

## 2. Como executar

Pré-requisitos: Docker e Docker Compose.

Antes da primeira execução, crie o arquivo local de configuração:

```powershell
Copy-Item .env.example .env
```

O modelo já vem com as credenciais públicas da demonstração escolar e senhas locais do MariaDB.
O `.env` é ignorado pelo Git; nunca o publique.

```bash
# na raiz do projeto
docker compose up --build
```

Aguarde o backend ficar `healthy` e acesse <http://localhost:8080>.

Para parar:

```bash
docker compose down          # mantém o banco (volume)
docker compose down -v       # apaga também o banco
```

Para ver logs:

```bash
docker compose logs -f backend
docker compose logs -f frontend
```

---

## 3. Estrutura do projeto

```
.
├── docker-compose.yml          # serviços da aplicação + perfis de teste
├── .env.example                # modelo local de configuração, sem credenciais reais
├── backend/
│   ├── Dockerfile              # php:8.3-apache + PDO MySQL + mbstring
│   ├── Dockerfile.tests        # PHP CLI + SQLite/mbstring para testes unitários
│   ├── bin/init-db.php         # cria as tabelas na subida do container
│   ├── database/               # DDL MariaDB e SQLite (testes)
│   ├── docker/
│   │   ├── apache-vhost.conf   # DocumentRoot -> public/
│   │   ├── php.ini
│   │   └── entrypoint.sh       # inicializa o banco e sobe o Apache
│   ├── public/
│   │   ├── index.php           # front controller (único arquivo acessível)
│   │   └── .htaccess           # encaminha tudo para index.php
│   ├── tests/                  # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php         # unidade/contrato, sem rede
│   │   ├── rodar.php           # suíte HTTP contra o container
│   │   ├── contrato.php        # 17 promessas de PessoaRepository, rodadas 2×
│   │   ├── repositorioEmMemoria.php # dublê que prova o contrato sem SQL
│   │   ├── assertivas.php      # micro-runner (afirmar, afirmarIgual, capturar)
│   │   ├── http.php            # cliente HTTP mínimo (sem curl)
│   │   ├── apoioHttp.php       # pedido à API, CPF novo, pessoa descartável
│   │   ├── grupos/             # CPF, validação, vendas, serviço e erros
│   │   └── casos/              # HTTP: CRUD, vendas e protocolo
│   └── src/
│       ├── autoload.php        # autoload PSR-4 sem Composer
│       ├── Bootstrap.php       # composition root (monta as dependências)
│       ├── Routes.php          # tabela de rotas da API
│       ├── Config/             # variáveis de ambiente
│       ├── Database/           # fábrica de conexão PDO
│       ├── Domain/             # Pessoa, Cpf, ValidationResult, validador + interface
│       ├── Repository/         # interface + implementação PDO
│       ├── Service/            # regras de negócio (CPF único etc.)
│       ├── Controller/         # tradução HTTP <-> serviço
│       ├── Http/               # Request, Response, Router, Cors, ErrorHandler, Presenter
│       └── Exception/          # erros com semântica HTTP (sem JSON)
├── frontend/
│   ├── Dockerfile              # httpd:2.4-alpine
│   ├── package.json            # só metadados + script de teste (sem dependências)
│   ├── tests/                  # suíte do navegador, sem npm install
│   │   ├── rodar.js            # runner: CPF, validação, API, chatbot e máscara
│   │   ├── assertivas.js       # micro-runner (afirmar, afirmarIgual, capturar)
│   │   └── grupos/             # cpf, validação, api, chatbot e formulário
│   └── public/
│       ├── index.html
│       ├── css/style.css
│       └── js/
│           ├── config.js       # endereço da API
│           ├── api.js          # cliente HTTP (fetch injetável)
│           ├── cpf.js          # máscara e validação de CPF
│           ├── validador.js    # validação dos campos no navegador
│           ├── ui.js           # fachada da apresentação
│           ├── ui/
│           │   ├── formulario.js  # campos, erros e eventos
│           │   ├── tabela.js      # listagem, carregamento e ações
│           │   └── mensagens.js   # feedback ao usuário
│           ├── app.js          # orquestração dos eventos
│           ├── chatbot.js      # assistente local (sem serviço externo)
│           ├── chatbot-respostas.js # respostas FAQ testáveis sem DOM
│           └── ui/vendas.js    # formulário e listagem de vendas
└── scripts/smoke-test.sh       # teste de fumaça do CRUD com curl
```

**Por que essa divisão?** Cada arquivo tem uma responsabilidade (SRP):

- `Domain/Pessoa` não conhece HTTP nem SQL; `PessoaValidator` devolve um `ValidationResult` (dados + erros);
- `Controller` só converte HTTP em chamadas de serviço;
- `Service` aplica regras (validação, CPF único) e depende de `PessoaRepository` e `PessoaValidatorInterface`;
- `Repository` separa contratos e persistência; os repositórios PDO usam MariaDB no Docker
  e SQLite em memória nos testes.
- `Http/ErrorHandler` é o único lugar que transforma exceções em JSON de erro;
- `Http/PessoaPresenter` é o único lugar que define o formato de saída de uma pessoa.

---

## 4. API

Base: `http://localhost:8081`

O mesmo contrato que o livro documenta no capítulo 3 e implementa no capítulo 10. Lá os caminhos
ganham o prefixo `/api` porque o mesmo processo também serve o site em HTML; aqui a API é o sistema
inteiro, então as rotas ficam na raiz.

| Método   | Rota            | Descrição            | Sucesso |
| -------- | --------------- | -------------------- | ------- |
| `GET`    | `/health`       | Verificação de saúde | `200`   |
| `GET`    | `/auth/demo-credentials` | Credenciais públicas de demonstração | `200` |
| `POST`   | `/auth/login`   | Inicia sessão        | `200`   |
| `GET`    | `/auth/session` | Consulta sessão      | `200`/`401` |
| `POST`   | `/auth/logout`  | Encerra sessão       | `204`   |
| `GET`    | `/pessoas`      | Lista pessoas        | `200`   |
| `GET`    | `/pessoas/{id}` | Busca uma pessoa     | `200`   |
| `POST`   | `/pessoas`      | Cadastra pessoa      | `201`   |
| `PUT`    | `/pessoas/{id}` | Atualiza pessoa      | `200`   |
| `DELETE` | `/pessoas/{id}` | Remove pessoa        | `204`   |
| `GET`    | `/vendas`       | Lista vendas         | `200`   |
| `POST`   | `/vendas`       | Registra venda       | `201`   |

### Corpo de entrada (POST/PUT)

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva"
}
```

O CPF pode ser enviado com ou sem máscara: a API guarda apenas os 11 dígitos.

### Resposta de sucesso

```json
{
  "data": {
    "id": 1,
    "nome": "Maria da Silva",
    "cpf": "52998224725",
    "rg": "12.345.678-9",
    "nome_genitora": "Ana da Silva"
  }
}
```

A listagem inclui `meta.total`. O `POST` devolve também o cabeçalho `Location: /pessoas/{id}`.

### Vendas

`POST /vendas` recebe `cliente`, `produto`, `quantidade` e `valor_unitario`; o backend valida os
campos, calcula o total em centavos e persiste a venda. `GET /vendas` devolve as vendas mais recentes.
O cliente e o produto são campos de texto livres, sem vínculo automático com os cadastros de pessoas.
Exemplo:

```json
{
  "cliente": "Ana Souza",
  "produto": "Caderno",
  "quantidade": 2,
  "valor_unitario": "12.50"
}
```

O assistente na tela responde perguntas frequentes sobre CPF, cadastro, vendas e inicialização
do projeto. Ele funciona localmente com respostas fixas; não usa IA ou envia mensagens para terceiros.

### Resposta de erro

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "cpf": "O CPF informado é inválido."
    }
  }
}
```

Os códigos são `validation_error`, `not_found`, `route_not_found`, `method_not_allowed`,
`invalid_json`, `unsupported_media_type`, `cpf_conflict`, `integrity_conflict` e `internal_error`.

| Status | Quando acontece                                       |
| ------ | ----------------------------------------------------- |
| `400`  | JSON malformado                                       |
| `404`  | Rota ou pessoa inexistente                            |
| `405`  | Método não permitido na rota (responde `Allow`)       |
| `409`  | CPF duplicado ou outra restrição de integridade        |
| `415`  | Corpo enviado sem `Content-Type: application/json`    |
| `422`  | Validação de campos (inclusive CPF duplicado)         |
| `500`  | Erro inesperado (detalhes apenas no log do container) |

### Exemplos com curl

```bash
curl http://localhost:8081/pessoas
curl http://localhost:8081/vendas

curl -X POST http://localhost:8081/pessoas \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

curl -X PUT http://localhost:8081/pessoas/1 \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria Santos","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

curl -X DELETE http://localhost:8081/pessoas/1

curl -X POST http://localhost:8081/vendas \
  -H 'Content-Type: application/json' \
  -d '{"cliente":"Ana Souza","produto":"Caderno","quantidade":2,"valor_unitario":"12.50"}'
```

---

## 5. Regras de validação

| Campo           | Regra                                                                |
| --------------- | -------------------------------------------------------------------- |
| `nome`          | Obrigatório, 3–120 caracteres, letras/espaços/apóstrofo/ponto/hífen  |
| `cpf`           | Obrigatório, 11 dígitos, dígitos verificadores válidos e **único**    |
| `rg`            | Obrigatório, 4–20 caracteres (letras, números, `.`, `/`, `-`, espaço) |
| `nome_genitora` | Mesmas regras do `nome`                                              |

A validação existe **nos dois lados**, de propósito:

- no navegador (`js/validador.js`) para dar retorno rápido ao usuário;
- na API (`Domain/PessoaValidator.php`), que é a **fonte da verdade**.

Nunca confie apenas na validação do frontend: qualquer pessoa pode chamar a API diretamente.

### CORS

Como o frontend (`:8080`) e a API (`:8081`) são origens diferentes, o navegador bloqueia as chamadas
`fetch` sem autorização. A classe `Http/Cors.php` responde com:

- `Access-Control-Allow-Origin` apenas para as origens listadas em `CORS_ALLOWED_ORIGINS`
  (padrão: `http://localhost:8080` e `http://127.0.0.1:8080`);
- `Access-Control-Allow-Credentials: true` para transportar o cookie da sessão apenas entre
  essas origens explicitamente permitidas;
- `Vary: Origin` em todas as respostas, inclusive quando a origem é negada;
- resposta `204` para o *preflight* `OPTIONS`.

A classe `Http/Cors.php` não chama `header()`: devolve um mapa de cabeçalhos que o
`Bootstrap` anexa à `Response` (`withHeaders`). Assim a decisão fica testável,
separada do efeito de escrita na saída.

Para permitir outra origem, altere a variável no `docker-compose.yml` e recrie o backend:

```yaml
environment:
  CORS_ALLOWED_ORIGINS: "http://localhost:8080,http://localhost:3000"
```

O CORS é uma regra **do navegador**. `curl` e Postman ignoram esse bloqueio.

---

## 6. Banco de dados

O ambiente Docker usa **MariaDB 11** em um serviço separado, com dados persistidos no volume
`database-data`. O backend acessa o banco por **PDO e prepared statements**. O schema é criado
automaticamente ao subir a API e cria as tabelas `pessoas` e `vendas`. As credenciais do Compose são apenas para desenvolvimento local; troque-as antes de qualquer implantação real.

Os testes de unidade usam SQLite em memória para não depender de rede nem de um MariaDB ativo.
O `DB_DSN` permite configurar outro DSN PDO. O arquivo `backend/database/schema.mysql.sql` é usado
no Docker e `backend/database/schema.sql` fica como schema SQLite para os testes.

Se já existia dado no volume SQLite da versão anterior, ele **não é convertido automaticamente**.
O MariaDB inicia com um volume novo; exporte/import seus dados separadamente se precisar preservá-los.

### O que foi melhorado e o que estava faltando

- Antes, o cadastro de pessoas era a única funcionalidade de negócio; não havia registro de vendas
  nem persistência associada a vendas. Agora há formulário, listagem, validação, API e tabela de vendas.
- O ambiente usava um arquivo SQLite local ao backend; isso não exercitava um servidor de banco separado.
  O Compose agora sobe MariaDB, aguarda o banco ficar saudável e só então inicia a API.
- Não havia ajuda contextual na aplicação; foi adicionado um chatbot de FAQ local, sem credenciais,
  integrações externas ou dependência de serviço pago.
- O site não tinha login nem controle de acesso. Agora a API valida a sessão no backend, protege
  cadastros/vendas e permite encerrar a sessão. As credenciais ficam no `.env` local e não no código;
  sua exibição é intencional e exclusiva para a entrega escolar.
- O CPF segue validado no navegador e no backend: remoção de pontuação, cálculo dos dois dígitos
  verificadores, recusa de sequências repetidas e prevenção de CPF duplicado. A máscara também preserva
  a posição do cursor ao editar no meio do campo. Também são rejeitados caracteres alheios à forma
  numérica ou formatada, em vez de descartá-los silenciosamente e aceitar os dígitos restantes.
- A documentação agora explica o que cada serviço faz, o que os formulários aceitam, os testes e a
  diferença entre o banco MariaDB de execução e o SQLite em memória dos testes.

As melhorias priorizam funcionalidade, validação e controle de acesso. Não foi feita uma medição
comparativa de velocidade; portanto, não há alegação de aumento numérico de desempenho. A checagem de
saúde do Docker também não abre sessão PHP, evitando trabalho e arquivos de sessão desnecessários.

---

## 7. Testando

### 7.1 Suítes automatizadas (sem PHPUnit)

```bash
docker compose --profile testes run --rm unidade           # unidade + contratos, sem rede
docker compose --profile testes run --rm testes            # API HTTP, incluindo vendas
docker compose --profile testes run --rm frontend-testes   # navegador/API/chatbot, sem npm install
```

O GitHub Actions executa o build do Compose e essas três suítes em cada push para `main` e pull request.

Ou direto na máquina, se houver `php` e `node`:

```bash
php backend/tests/unidade.php                      # unidade + contrato
APP_URL=http://localhost:8081 php backend/tests/rodar.php
cd frontend && node tests/rodar.js                 # ou: bun tests/rodar.js
```

| Grupo | O que prova |
| ----- | ----------- |
| `cpf` | máscara, dígitos verificadores, sequências repetidas, entradas inválidas |
| `validação` | aceita e normaliza; uma mensagem por campo |
| `resultado` | `ValidationResult` é imutável e preserva o primeiro erro do campo |
| `rotas` | `{id:int}` só casa com número; fábrica adia a criação dos controllers |
| `serviço` | CPF único, 404 antes de validar, atualizar sem trocar o próprio CPF |
| `vendas` | validação, precisão em centavos, persistência e apresentação do total |
| `erros` | status HTTP, `fields`, `Allow`, `UNIQUE` de CPF e integridade do banco |
| `contrato` | as mesmas promessas passam no `PdoPessoaRepository` e no dublê em memória |

A suíte HTTP (`rodar.php`) cobre health, pessoas, vendas, validação e protocolo:
422 por campo, CPF repetido, busca, atualização, exclusão (204 e 404 depois), rota inexistente,
405 com `Allow`, JSON quebrado, `Content-Type` que não é JSON (415), `Content-Type` com caixa
diferente (`Application/JSON` é aceito), id não numérico (404 da rota, sem tocar no banco),
CORS (preflight, origem permitida e origem estranha), `Content-Type`/`nosniff` e a criação/listagem
de vendas. Os casos de pessoas criam um CPF válido e inédito e o removem no fim; o caso de vendas
deixa um registro de demonstração no banco.

O contrato é o motivo de existir o dublê: as duas implementações passam pelos mesmos 17 casos,
o que transforma "respeita a interface" em algo verificado, e não apenas afirmado.

A suíte do frontend importa os módulos ES reais (`cpf.js`, `validador.js`, `api.js`,
`chatbot-respostas.js`) no Node, sem DOM e sem rede: `fetch` é injetado e a máscara recebe um objeto
com `value`/`selectionStart`. Cobre CPF, validação, rotas da API, respostas do FAQ, erros HTTP
e a máscara preservando o cursor. A orquestração de `app.js`
e o DOM não são exercitados automaticamente — ficam no checklist manual abaixo.

### 7.2 Teste de fumaça

Com a stack no ar:

```bash
./scripts/smoke-test.sh
```

O script verifica: health check, frontend, preflight CORS, cadastro, CPF duplicado, CPF inválido,
listagem, busca, atualização, `404` ao atualizar/excluir id inexistente, `405` com `Allow`,
exclusão, `404` após exclusão e rota inexistente.

### 7.3 Checklist manual

1. cadastrar uma pessoa válida → aparece na tabela;
2. tentar CPF repetido → mensagem no campo CPF;
3. editar → formulário entra em modo edição e salva com `PUT`;
4. excluir → confirmação e remoção da tabela;
5. recarregar a página → dados continuam lá (persistidos no volume);
6. clicar duas vezes em "Cadastrar" → botão desabilita e só um `POST` sai na aba Network;
7. corrigir um dígito no meio do CPF → o cursor fica onde estava, não pula para o fim.
8. cadastrar uma venda → total em reais aparece na lista após recarregar a página;
9. abrir Ajuda e perguntar sobre CPF, vendas e Docker → respostas aparecem sem recarregar.

---

## 8. Decisões didáticas

- **Autoload próprio** em vez de Composer: mostra o que o `spl_autoload_register` faz.
- **`public/index.php` como único ponto de entrada**: `src/` e `database/` não são acessíveis pela web
  (teste: `http://localhost:8081/src/Domain/Pessoa.php` devolve `404`).
- **ES Modules nativos** (`<script type="module">`): separação de arquivos sem bundler.
- **`textContent` em vez de `innerHTML`** ao montar a tabela: evita XSS.
- **Camadas explícitas** (Controller → Service → Repository): cada uma pode ser lida isoladamente.
- **Erros padronizados em JSON** com erros por campo, permitindo que o frontend destaque o input certo.
- **Sem container de injeção**: o `Bootstrap` monta o grafo de dependências à mão
  (~15 linhas) — mais fácil de ler do que uma biblioteca de DI em um projeto deste tamanho.
- **Rota com tipo** (`/pessoas/{id:int}`): `GET /pessoas/abc` responde `404` no roteador, sem abrir
  conexão nem consultar o banco. Tipo desconhecido (`{id:uuid}`) falha na inicialização, não em produção.
- **`Content-Type` sem caixa**: `Request::exigirJson()` usa `stripos`, então `Application/JSON`
  com `charset` funciona como o RFC 9110 manda (o valor do cabeçalho é *case-insensitive*).
- **CPF duplicado convive com os outros erros**: se o `cpf` é válido mas já existe, o `422` traz
  `fields.cpf` junto com os demais campos inválidos — o usuário corrige tudo de uma vez.
- **`23000` interpretado com cuidado**: `ErrorHandler` só culpa o CPF quando a mensagem do driver
  cita `cpf` **e** `unique`/`duplicate`; qualquer outra violação de integridade vira
  `409 integrity_conflict`, então um `NOT NULL` nunca aparece como "CPF já cadastrado".
- **Exceções de domínio sem HTTP**: `NotFoundException`/`ValidationException` estendem
  `RuntimeException`; só `HttpException` carrega status. O `ErrorHandler` é o único tradutor.
- **PDO preguiçoso**: `Bootstrap` passa uma fábrica de controller para o `Router`, então `/health`
  e rotas inexistentes respondem sem tocar no banco (rota errada não derruba a API se o banco cair).
- **No navegador**: trava de envio (clique duplo dispara um `POST` só), `2xx` sem JSON vira
  `ApiError` em vez de `null`, e a máscara de CPF preserva o cursor ao editar no meio do número.

### Aderência ao SOLID

| Princípio | Onde aparece                                              |
| --------- | --------------------------------------------------------- |
| **SRP**   | `Controller` (HTTP ↔ serviço), `Service` (regras), `Repository` (SQL), `Http/ErrorHandler` (exceções → JSON), `Http/PessoaPresenter` (entidade → contrato), `Routes` (tabela de rotas); no frontend, `ui/formulario.js`, `ui/tabela.js` e `ui/mensagens.js` |
| **OCP**   | `Router::map()` aceita qualquer verbo (novo verbo não exige editar o roteador); hierarquia de `Exception` extensível; `PessoaRepository` aceita novas implementações |
| **LSP**   | `PessoaRepository` tem duas implementações — `PdoPessoaRepository` e o dublê `PessoaRepositoryEmMemoria` — que passam no mesmo `tests/contrato.php` (17 casos cada, incluindo ordenação e CPF único); `MethodNotAllowedException` só acrescenta dados ao contrato de `HttpException` |
| **ISP**   | `PessoaValidatorInterface` expõe só `validar()`; `PessoaRepository` expõe só as operações usadas pelo serviço — o dublê de teste implementa a interface inteira em ~80 linhas, sem stub vazio |
| **DIP**   | `Service` depende de `PessoaValidatorInterface` + `PessoaRepository`; `Cors` apenas **devolve** cabeçalhos (quem escreve é o `ResponseEmitter`); no frontend, `criarPessoasApi({ baseUrl, fetchImpl })` permite injetar o `fetch` |

O `Bootstrap` é o **composition root**: único lugar que instancia implementações concretas.
`Config` é um adaptador de variáveis de ambiente usado apenas por ele e pelo script
`bin/init-db.php` — por isso é estático e não recebe interface.

Uma divergência conhecida em relação ao livro: o `ErrorHandler` monta o payload por `instanceof`
(`ValidationException` acrescenta `fields`, `MethodNotAllowedException` acrescenta `Allow`), então
um **novo** formato de erro exige editar o handler. No livro (cap. 10), `ErroHttp` já carrega
`campos` na classe base e `traduzir()` pergunta uma única vez. O comportamento atual está fixado
em `backend/tests/grupos/erros.php` — se o handler mudar, o teste avisa.

---

## 9. Limitações (importante)

- Projeto **didático**: não há autenticação, autorização, HTTPS, rate limit nem paginação.
- CPF/RG são dados pessoais; use apenas dados fictícios (LGPD).
- `display_errors` está desligado no container; detalhes vão para `docker compose logs backend`.
- Não use em produção sem adicionar autenticação, HTTPS, backups e *hardening* do Apache/PHP.

---

## 10. Solução de problemas

| Sintoma                                 | Causa provável / solução                                     |
| --------------------------------------- | ------------------------------------------------------------ |
| `Não foi possível conectar ao servidor` | backend parado ou porta 8081 ocupada (`docker compose ps`)   |
| Erro de CORS no console                 | origem fora de `CORS_ALLOWED_ORIGINS`                        |
| Porta 8080/8081 em uso                  | altere o mapeamento no `docker-compose.yml` e `js/config.js` |
| Alterações não aparecem                 | rebuild: `docker compose up --build`                         |
| Quero começar com banco vazio           | `docker compose down -v && docker compose up --build`        |
