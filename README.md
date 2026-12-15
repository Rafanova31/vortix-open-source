# Vortix Open Source

Skills e ferramentas abertas da Vortix Creative para quem constrói site, loja e automação com IA.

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

Instale o ZIP em `releases/usina-engine-free-1.0.0.zip`, ative **Usina Engine**, copie a URL do servidor MCP na tela do plugin e conecte seu cliente com OAuth.

Código-fonte em `plugin/usina-engine-free/`. Licença GPLv2 ou posterior.

![Tela de conexão OAuth](assets/screenshot-1.png)

![Dados do site recebidos pelo cliente MCP](assets/screenshot-2.png)

![Rascunho de página pronto para revisão](assets/screenshot-3.png)

A versão completa, com robô vigiando a loja nos planos pagos, fica no site oficial.

## Contribuir

Veja [CONTRIBUTING.md](CONTRIBUTING.md).

## Licença

MIT. Veja [LICENSE](LICENSE).
