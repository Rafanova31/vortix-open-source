# Vortix Open Source

**Conecte a IA que você já usa ao seu WordPress. Ela lê o site, prepara rascunhos e você revisa antes de publicar.**

Skills e ferramentas abertas da Vortix Creative para quem constrói site, loja e automação com IA.

![WordPress](https://img.shields.io/badge/WordPress-6.9%2B-21759B) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4) ![MCP](https://img.shields.io/badge/MCP-OAuth-000000) ![Plugin License](https://img.shields.io/badge/plugin-GPLv2%2B-blue) ![Skill License](https://img.shields.io/badge/skill-MIT-green)

[Começo rápido](#começo-rápido) · [Como funciona](docs/como-funciona.md) · [Segurança](docs/safety.md) · [Exemplos](examples/prompts.md) · [FAQ](docs/faq.md)

![Tela de conexão OAuth da Usina Engine](assets/screenshot-1.png)


## Usina WordPress Operator

Skill para operar um WordPress conectado à Usina Engine com segurança: ler antes de mudar, propor antes de publicar e revisar antes de executar.

A Usina Engine conecta a IA que você já usa ao seu WordPress via MCP, com memória do projeto, contexto da marca e instruções próprias de cada site.

Site: https://usina.vortixcreative.com/

## Começo rápido

Copie a pasta da skill para onde seu agente lê skills:

```bash
git clone https://github.com/Rafanova31/vortix-open-source.git
cp -R vortix-open-source/skills/usina-wordpress-operator ~/.claude/skills/
```

Depois peça ao agente:

```text
Use a skill Usina WordPress Operator. Leia meu site, me mostre o que encontrou e proponha as mudanças antes de publicar qualquer coisa.
```

## O que a skill faz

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

A versão completa, com robô vigiando a loja nos planos pagos, fica no site oficial.

## Contribuir

Veja [CONTRIBUTING.md](CONTRIBUTING.md).

## Licença

MIT. Veja [LICENSE](LICENSE).
