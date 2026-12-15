# Como a Usina Engine Free funciona

A versão Free roda dentro do seu WordPress. Ela não depende de conta Vortix nem de servidor externo para ler o site e preparar rascunhos.

## Fluxo

1. Você instala e ativa o plugin no WordPress.
2. O plugin mostra a URL do servidor MCP do seu site.
3. Seu cliente de IA conecta nessa URL com OAuth.
4. Você aprova a conexão logado no WordPress.
5. A IA lê o site e cria rascunhos.
6. Você revisa e publica quando quiser.

## O que a Free faz

- Conecta a IA via MCP.
- Lê informações do site e conteúdo permitido.
- Cria e edita rascunhos de posts e páginas.

## O que a Free não faz

- Não publica sozinha.
- Não executa PHP nem código arbitrário.
- Não instala plugin.
- Não altera tema, configurações, usuários ou banco de dados.

## Linguagem e requisitos

- Plugin em PHP, para WordPress 6.9 ou posterior.
- PHP 8.0 ou posterior.
- Skill em Markdown, para agentes que leem skills de pasta.
- Licença do plugin: GPLv2 ou posterior.
- Licença da skill e da documentação: MIT.
