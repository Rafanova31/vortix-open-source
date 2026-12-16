# MCP WordPress Usina

**Conecte a IA que você já usa ao seu WordPress. Ela lê o site, prepara rascunhos e você revisa antes de publicar.**

Plugin WordPress aberto da Vortix Creative. MCP para WordPress, automação com IA, Claude no WordPress, ChatGPT no WordPress e Codex no WordPress, com revisão antes de publicar.

![WordPress](https://img.shields.io/badge/WordPress-6.9%2B-21759B) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4) ![MCP](https://img.shields.io/badge/MCP-OAuth-000000) ![Plugin License](https://img.shields.io/badge/plugin-GPLv2%2B-blue) 

[Começo rápido](#começo-rápido) · [Como funciona](docs/como-funciona.md) · [Segurança](docs/safety.md) · [Exemplos](examples/prompts.md) · [FAQ](docs/faq.md)

![Tela de conexão OAuth da Usina Engine](assets/screenshot-1.png)


## Começo rápido

Baixe o ZIP na release, instale no WordPress em Plugins, Adicionar novo, Enviar plugin, e ative.

Depois conecte seu cliente de IA na URL MCP que o plugin mostra e peça:

```text
Leia meu site, me mostre o que encontrou e proponha as mudanças antes de publicar qualquer coisa.
```

## O que o plugin faz

- Lê o site antes de propor mudança.
- Separa leitura, proposta e execução.
- Mostra antes e depois para aprovação.
- Respeita modo somente leitura quando ele estiver ligado.
- Não inventa preço, estoque, prazo ou promessa comercial.

## Segurança

- Nunca publique sem aprovação do dono do site.
- Nunca altere preço, estoque ou pedido sem confirmação explícita.
- Nunca peça senha, chave ou token no chat.
- Use somente em sites que você tem permissão para operar.

Detalhes em [docs/safety.md](docs/safety.md).

## Exemplos

Veja [examples/prompts.md](examples/prompts.md) com pedidos prontos para copiar.

## Plugin Usina Engine Free

Conecte um cliente MCP ao seu WordPress para ler informações do site e preparar rascunhos para revisão. A versão Free roda no seu próprio WordPress, sem conta Vortix e sem depender de servidor externo.

Baixe o ZIP da versão Free, instale e ative **Usina Engine**, copie a URL do servidor MCP na tela do plugin e conecte seu cliente com OAuth.

Código-fonte em `plugin/usina-engine-free/`, em PHP. Licença GPLv2 ou posterior.

![Dados do site recebidos pelo cliente MCP](assets/screenshot-2.png)

![Rascunho de página pronto para revisão](assets/screenshot-3.png)

## MCP para WordPress: Free ou Pro?

A Free conecta sua IA ao WordPress via MCP para ler o site e criar rascunhos com revisão. É o começo para automatizar WordPress com Claude, ChatGPT, Codex e outros clientes MCP.

No plano Pro da Usina Engine, a automação vai além: memória do projeto, contexto da marca, WooCommerce, SEO, diagnósticos e robô vigiando a loja nos planos pagos, chamando o agente quando importa. Pedido novo, estoque acabando, pergunta de cliente.

Comece grátis aqui. Quando quiser a Usina trabalhando no seu site todo dia, conheça o Pro: https://usina.vortixcreative.com/

## Vitrine Audit, agent skill gratuita

Auditoria de loja e design por agente, no padrão tecnológico: fases, evidência, conta de margem, relatório HTML e pacote de handoff para outro agente corrigir com aprovação.

Skill em `skills/vitrine-audit/`, scripts Node sem dependência, modelo de segurança em `docs/seguranca.md` e exemplo em `examples/loja-exemplo/`.

```bash
claude plugin marketplace add Rafanova31/vortix-open-source
claude plugin install vitrine-audit@vortix
```

Universal: Claude Code, Codex, ChatGPT e qualquer agente que leia Markdown. Passo a passo em [INSTALAR.md](INSTALAR.md). Para outros agentes que leem skills da pasta:

```bash
cp -R vortix-open-source/skills/vitrine-audit ~/.claude/skills/
```

## Contribuir

Veja [CONTRIBUTING.md](CONTRIBUTING.md).

## Licença

MIT. Veja [LICENSE](LICENSE).
