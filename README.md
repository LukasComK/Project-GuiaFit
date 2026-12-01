# GuiaFit

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![OpenRouter](https://img.shields.io/badge/IA-OpenRouter-6B4EFF)
![JavaScript](https://img.shields.io/badge/Front--end-JavaScript-F7DF1E?logo=javascript&logoColor=222)

**GuiaFit é uma plataforma web de receitas e comunidade que conecta clientes e nutricionistas.** O produto reúne descoberta de receitas por preferências, publicação profissional com moderação, avaliações e conversas entre usuários, além de um assistente de IA que recebe texto e imagens.

O projeto demonstra um fluxo de produto completo: cadastro e perfis, criação e revisão de conteúdo, descoberta personalizada, participação da comunidade e assistência por texto e imagem com histórico por conta.

## Navegação

- [Visão geral por perfil](#visão-geral-por-perfil)
- [Funcionalidades em detalhe](#funcionalidades-em-detalhe)
- [Diferenciais do projeto](#diferenciais-do-projeto)
- [Fluxo de publicação](#fluxo-de-publicação-de-receitas)
- [Arquitetura e organização](#arquitetura-e-organização)
- [Tecnologias](#tecnologias)
- [Instalação e configuração](#instalação-e-configuração)
- [Segurança e dados](#segurança-e-dados)

## Visão geral por perfil

### Cliente

- Cria uma conta e mantém dados de perfil, telefone, preferências e foto.
- Explora receitas publicadas e pesquisa por título, descrição ou ingredientes.
- Filtra o catálogo por categorias alimentares ou pelas próprias preferências.
- Salva receitas para consultar depois e aplica busca e filtros também na lista de salvas.
- Avalia receitas, comenta nas publicações, responde a comentários e curte comentários.
- Usa o assistente GuiaFit para conversar sobre alimentação, receitas ou imagens de pratos, ingredientes e rótulos.

### Nutricionista

- Cria um perfil profissional com informações como CPF e CRN.
- Publica receitas com título, descrição, ingredientes, modo de preparo, preferências e imagem opcional.
- Acompanha e administra as próprias receitas, incluindo edição e exclusão.
- Envia novas publicações para revisão antes de elas aparecerem no catálogo público.

### Administração

- Acompanha indicadores de usuários, nutricionistas, receitas, comentários e itens pendentes de aprovação.
- Aprova ou recusa receitas; quando recusa, pode registrar o motivo para orientar o autor.
- Consulta, edita e remove usuários, receitas e comentários.
- Gerencia o conteúdo publicado e ajuda a manter a qualidade do catálogo.

## Funcionalidades em detalhe

### Cadastro, autenticação e perfis

O fluxo de cadastro permite escolher entre cliente e nutricionista. Os formulários pedem os dados adequados a cada perfil; o de nutricionista também inclui o registro profissional CRN. O CPF é formatado e validado no formulário e validado novamente no servidor. O sistema também verifica duplicidade de e-mail e CPF e, para nutricionistas, de CRN.

A autenticação usa sessão PHP, <code>password_hash</code> e <code>password_verify</code>, com regeneração do ID da sessão após o login. A área administrativa verifica a sessão e a permissão administrativa antes de liberar seus módulos.

Na área de perfil, o usuário pode revisar seus dados, atualizar informações e foto, alterar a senha após informar a senha atual ou excluir a conta com confirmação de senha.

### Catálogo e descoberta de receitas

O catálogo apresenta receitas publicadas com imagem, título, autor e avaliação média. Há dois caminhos para descobrir conteúdo:

1. **Busca textual:** sugestões pesquisam título, descrição e ingredientes; os resultados priorizam avaliações mais altas e publicações recentes.
2. **Preferências alimentares:** filtros aceitam uma ou mais etiquetas e podem ser aplicados às receitas salvas ou às preferências registradas no perfil.

As etiquetas disponíveis incluem:

- Sem glúten e sem lactose
- Vegetariano e sem oleaginosas
- Pouco carboidrato (Low Carb) e rico em proteína
- Baixo sódio e para diabéticos
- Culinária rápida (até 30 minutos)
- Receitas econômicas, comida conforto e sobremesas fit

Essa combinação ajuda a encontrar receitas pelo que a pessoa procura e pelas características que quer considerar, em vez de depender apenas de uma lista cronológica.

### Criação e revisão de conteúdo profissional

O formulário de receita organiza o conteúdo em campos próprios para título, descrição, ingredientes, preparo e preferências. A imagem é opcional; quando enviada, passa por uma validação centralizada de tipo de arquivo. O editor de conteúdo usa TinyMCE e o recorte de fotos é feito no navegador com CropperJS.

As receitas seguem estados de análise, publicação e recusa. No schema atual, o catálogo público exibe as receitas aprovadas. A administração revisa a publicação e pode anexar uma justificativa à recusa.

#### Fluxo de publicação de receitas

~~~mermaid
flowchart LR
    N[Nutricionista cria receita] --> A[Em análise]
    A -->|Aprovada| P[Publicada no catálogo]
    A -->|Recusada com motivo| R[Retorna ao autor]
    P --> C[Clientes descobrem e interagem]
~~~

Existe também uma ferramenta interna, somente de leitura, que localiza receitas antigas sem preferências e sugere etiquetas a partir do texto. As sugestões são aproximadas e devem ser revisadas antes de serem aplicadas.

### Comunidade e participação

- **Avaliações:** cada usuário pode registrar uma nota para uma receita; uma nova avaliação atualiza a anterior e a média da receita é recalculada.
- **Comentários:** usuários autenticados podem comentar em receitas.
- **Respostas:** comentários podem receber respostas vinculadas ao comentário original.
- **Curtidas:** usuários podem adicionar ou remover curtida de um comentário.
- **Receitas salvas:** o usuário mantém sua própria lista e pode filtrá-la por texto e preferências.

Essas interações formam um ciclo entre publicação profissional e descoberta pela comunidade: as receitas podem ser encontradas, avaliadas, discutidas e salvas.

### Assistente de IA GuiaFit

O chat é especializado em receitas, alimentação saudável e nutrição. Além de mensagens de texto, aceita imagens de pratos, ingredientes e rótulos para análise contextual e sugestões relacionadas a alimentação.

O assistente também pode gerar títulos curtos para conversas. As conversas pertencem à conta autenticada e o histórico oferece ações para criar conversa, consultar conversas e mensagens anteriores, atualizar o título e excluir uma conversa.

Para aumentar a disponibilidade, o serviço tenta o modelo configurado e dispõe de alternativas quando encontra falhas ou limites de uso. A chamada à OpenRouter usa cURL e tem fallback por stream HTTP quando o servidor não dispõe da extensão cURL. As conexões externas validam certificados TLS.

As respostas são orientadas a alimentação e nutrição e lembram o usuário de validar recomendações personalizadas com um nutricionista. A IA é um recurso de apoio; não substitui avaliação profissional.

~~~mermaid
flowchart LR
    U[Usuário envia texto ou imagem] --> C[Endpoint PHP do chat]
    C --> O[OpenRouter]
    O -->|Modelo indisponível ou limite| F[Tenta modelo alternativo]
    O --> R[Resposta em JSON]
    F --> R
    U --> H[API de histórico autenticada]
    H --> D[(MySQL: conversas e mensagens)]
~~~

## Diferenciais do projeto

1. **Dois perfis com responsabilidades distintas:** a experiência de clientes e nutricionistas é separada por cadastro e área funcional, enquanto a administração tem ferramentas próprias de moderação.
2. **Publicação com controle de qualidade:** receitas profissionais passam por uma etapa de análise e podem ser aprovadas ou recusadas com motivo antes de chegar ao catálogo.
3. **Descoberta que considera contexto:** busca textual, etiquetas alimentares, preferências do usuário, avaliações e recência trabalham em conjunto para ajudar a encontrar conteúdo.
4. **IA multimodal com histórico por conta:** o usuário pode enviar texto ou imagem, consultar conversas salvas e gerar títulos automaticamente.
5. **Fallback de modelos e transporte:** a integração tenta modelos alternativos e tem dois caminhos de HTTP, reduzindo dependência de um único modelo ou da extensão cURL.
6. **Ciclo social completo:** avaliação de receita, comentários, respostas, curtidas e receitas salvas dão à comunidade formas concretas de participar.
7. **Validação e segurança aplicadas ao fluxo real:** consultas PDO preparadas, senhas com hash, validação de CPF e de uploads, controle de sessão e credenciais de serviço por ambiente.

## Arquitetura e organização

O GuiaFit é uma aplicação PHP organizada por domínios funcionais. As páginas são renderizadas no servidor, os formulários enviam ações aos respectivos handlers e os módulos usam PDO para consultar o MySQL/MariaDB. O JavaScript apoia interações da interface, busca de sugestões, edição de conteúdo e recorte de imagens.

| Diretório ou arquivo | Responsabilidade |
| --- | --- |
| [index.php](index.php) e [styles.css](styles.css) | Entrada pública e estilos globais |
| [app/login/](app/login/) | Cadastro por perfil, login, logout e gestão da conta |
| [app/receitas/](app/receitas/) | Catálogo, busca, avaliações, comentários e receitas salvas |
| [app/receitas/nutricionista/](app/receitas/nutricionista/) | Criação, edição e remoção de receitas profissionais |
| [app/admin/](app/admin/) | Dashboard e moderação de usuários, receitas e comentários |
| [app/Chat_IA/](app/Chat_IA/) | API do assistente e API do histórico de conversas |
| [app/config/](app/config/) | Conexão PDO, validação de imagens e configuração de IA |
| [app/assets/js/](app/assets/js/) | Comportamentos de interface, editor e recorte de imagens |
| [app/assets/vendor/](app/assets/vendor/) | TinyMCE e CropperJS empacotados com o projeto |
| [database/schema.sql](database/schema.sql) | Definição inicial das tabelas do banco |

### Modelo de dados

O schema organiza as principais entidades da aplicação:

| Tabela | Uso |
| --- | --- |
| usuarios | Conta, tipo de perfil, dados profissionais, preferências, foto e receitas salvas |
| receitas | Conteúdo da receita, autor, imagem, preferências, avaliação média e estado de publicação |
| avaliacoes | Nota de um usuário para uma receita |
| comentarios | Comentários e vínculo entre comentário e resposta |
| comentario_likes | Curtidas de usuários em comentários |
| chat_conversas | Conversas associadas a uma conta |
| chat_mensagens | Mensagens e imagens associadas a cada conversa |

O endpoint do histórico também cria as tabelas do chat com <code>CREATE TABLE IF NOT EXISTS</code> quando necessário. O arquivo <code>database/schema.sql</code> contém estrutura de tabelas, sem contas ou registros de usuários.

## Tecnologias

| Área | Tecnologias e recursos usados |
| --- | --- |
| Back-end | PHP, páginas e handlers organizados por módulo |
| Persistência | MySQL/MariaDB, PDO, consultas preparadas |
| Autenticação | Sessões PHP, password_hash, password_verify |
| IA | OpenRouter API, chat com texto e imagem, seleção e fallback de modelos |
| HTTP | cURL, stream HTTP como alternativa, JSON |
| Front-end | HTML5, CSS3 e JavaScript |
| Conteúdo | TinyMCE para edição rica de receitas |
| Imagens | CropperJS no navegador e validação de tipo de upload no servidor |
| Servidor | Apache com suporte a .htaccess |

## Instalação e configuração

### Requisitos

- PHP com pdo_mysql, json e suporte a sessões.
- cURL recomendado para chamadas à OpenRouter; allow_url_fopen permite o fallback HTTP.
- MySQL ou MariaDB.
- Apache com suporte a .htaccess.
- Uma chave da OpenRouter para habilitar o assistente de IA.

### Passos

1. Configure Apache para servir a pasta do projeto.
2. Crie um banco MySQL/MariaDB e importe database/schema.sql.
3. Cadastre as variáveis DB_* e OPENROUTER_API_KEY no ambiente do PHP/Apache.
4. Opcionalmente, configure o modelo e a URL da OpenRouter.
5. Dê permissão de escrita ao usuário do servidor nos diretórios de upload em app/assets/.
6. Acesse index.php pelo servidor local e crie uma conta pela tela de cadastro.

O arquivo <code>.env.example</code> documenta as variáveis, mas o PHP usa <code>getenv()</code> e não carrega um arquivo <code>.env</code> automaticamente. Configure os valores no VirtualHost, no ambiente da hospedagem ou em um gerenciador de segredos.

| Variável | Uso | Padrão |
| --- | --- | --- |
| DB_HOST | Host do banco | 127.0.0.1 |
| DB_PORT | Porta do banco | 3306 |
| DB_NAME | Banco do GuiaFit | — |
| DB_USER | Usuário do banco | — |
| DB_PASS | Senha do banco | — |
| OPENROUTER_API_KEY | Chave privada da integração de IA | — |
| OPENROUTER_MODEL | Modelo principal | qwen/qwen3.8-27b:free |
| OPENROUTER_BASE_URL | URL base da API | https://openrouter.ai/api/v1 |

## Segurança e dados

- Nunca coloque credenciais reais no código, em .env.example ou em commits.
- A configuração de banco e OpenRouter lê os valores do ambiente.
- Senhas de contas são armazenadas com hash; o login usa password_verify.
- Consultas de cadastro, autenticação, receitas e interações usam parâmetros PDO.
- Uploads de perfil e receitas não são versionados. O repositório contém apenas os diretórios vazios necessários à aplicação.
- Arquivos compactados e dumps de banco são ignorados; apenas o schema sem dados é publicado.
- O .htaccess desabilita listagem de diretórios e bloqueia acesso web ao schema e aos arquivos de configuração protegidos.
- Mensagens e imagens enviadas ao assistente são encaminhadas à OpenRouter para processamento; não envie dados pessoais sensíveis ao chat.

## Licença

Consulte LICENSE, mantida no repositório de destino.
