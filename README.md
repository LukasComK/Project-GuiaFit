# GuiaFit

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![OpenRouter](https://img.shields.io/badge/IA-OpenRouter-6B4EFF)
![JavaScript](https://img.shields.io/badge/Front--end-JavaScript-F7DF1E?logo=javascript&logoColor=222)

Plataforma web de receitas e comunidade que aproxima clientes e nutricionistas. O GuiaFit combina catálogo e publicação de receitas, interação social, gestão de perfis e um assistente de IA capaz de receber texto e imagens.

## O que o projeto oferece

- Cadastro e login para clientes e nutricionistas, com validação de dados e perfis próprios.
- Catálogo de receitas com busca, sugestões, avaliações, comentários, respostas e curtidas.
- Área do nutricionista para criar, editar e gerenciar receitas.
- Receitas salvas e páginas de perfil para acompanhar conteúdo e atividade.
- Painel administrativo para moderar usuários, receitas, comentários e aprovações.
- Assistente de IA integrado à OpenRouter, com entrada de texto e imagem.
- Histórico de conversas associado à conta autenticada.
- Edição de conteúdo com TinyMCE e recorte de fotos no navegador com CropperJS.

## Tecnologias

| Camada | Tecnologias e práticas |
| --- | --- |
| Back-end | PHP, sessões, organização por módulos funcionais |
| Banco de dados | MySQL/MariaDB, PDO, consultas preparadas |
| IA e HTTP | OpenRouter API, cURL e fallback por stream HTTP |
| Interface | HTML5, CSS3, JavaScript |
| Componentes | TinyMCE, CropperJS |
| Segurança | Segredos por variáveis de ambiente, validação de uploads, autenticação por sessão |

## Estrutura

```text
.
├── app/
│   ├── admin/          # Administração e moderação
│   ├── assets/         # CSS, JavaScript e bibliotecas de interface
│   ├── Chat_IA/        # Assistente IA e histórico de conversas
│   ├── config/         # Conexão PDO e configuração do OpenRouter
│   ├── login/          # Cadastro, autenticação e perfil
│   └── receitas/       # Catálogo, interações e ferramentas do nutricionista
├── database/
│   └── schema.sql      # Estrutura inicial do banco, sem registros de usuários
├── index.php           # Página inicial
└── styles.css          # Estilos globais
```

Uploads de perfil e de receitas são dados de execução e ficam fora do Git. Os diretórios necessários são mantidos com arquivos `.gitkeep`.

## Requisitos

- PHP com `pdo_mysql`, `json` e suporte a sessões.
- cURL habilitado para chamadas à OpenRouter. O assistente também oferece fallback por `allow_url_fopen`.
- MySQL ou MariaDB.
- Apache com suporte a `.htaccess` para aplicar as regras de proteção do projeto.
- Chave da OpenRouter para habilitar o assistente de IA.

## Instalação local

1. Configure o Apache para servir a pasta do projeto.
2. Crie um banco MySQL/MariaDB e importe [`database/schema.sql`](database/schema.sql).
3. Cadastre as variáveis de ambiente do banco e da OpenRouter no PHP/Apache.
4. Garanta permissão de escrita para o usuário do servidor nos diretórios de upload em `app/assets/`.
5. Abra o projeto pelo servidor local e crie uma conta pela tela de cadastro.

O arquivo [`.env.example`](.env.example) serve como referência para as variáveis; o PHP usa `getenv()` e não carrega arquivos `.env` automaticamente. Configure os valores no ambiente do servidor, no VirtualHost ou no painel da hospedagem. Não coloque chaves reais no código nem em commits.

| Variável | Finalidade |
| --- | --- |
| `DB_HOST` | Host do banco; padrão local `127.0.0.1` |
| `DB_PORT` | Porta do banco; padrão `3306` |
| `DB_NAME` | Nome do banco GuiaFit |
| `DB_USER` / `DB_PASS` | Usuário e senha do banco |
| `OPENROUTER_API_KEY` | Chave privada usada pelo assistente de IA |
| `OPENROUTER_MODEL` | Modelo usado; padrão `qwen/qwen3.8-27b:free` |
| `OPENROUTER_BASE_URL` | Endpoint da API; padrão `https://openrouter.ai/api/v1` |

## Segurança e dados

- Nunca versione `.env`, chaves de API, credenciais de banco ou arquivos de configuração com segredos.
- `app/config/openrouter_config.php` lê a chave do ambiente e não contém uma chave embutida.
- Dumps com registros de usuários, arquivos compactados e fotos enviadas por usuários são excluídos do repositório.
- O schema publicado contém apenas definições de tabelas; não inclui contas nem dados pessoais.
- O assistente usa validação TLS ao chamar serviços externos.

## Licença

Consulte [`LICENSE`](LICENSE), mantida no repositório de destino.
