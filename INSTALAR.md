# Instalar a Vitrine Audit

Uma skill só, para qualquer agente que leia instruções em Markdown.

## Claude Code

```bash
claude plugin marketplace add Rafanova31/vortix-open-source
claude plugin install vitrine-audit@vortix
```

## Codex

```bash
git clone https://github.com/Rafanova31/vortix-open-source.git
mkdir -p ~/.codex/skills
cp -R vortix-open-source/skills/vitrine-audit ~/.codex/skills/
```

Depois peça: "Use a skill Vitrine Audit nesta loja."

## ChatGPT

Abra `skills/vitrine-audit/SKILL.md`, copie o conteúdo e cole nas instruções do seu GPT personalizado ou no início da conversa. Envie o print ou o link da loja e peça a auditoria.

## Qualquer outro agente

Copie a pasta `skills/vitrine-audit` para onde seu agente lê skills. Sem dependência. Scripts opcionais em Node.js 22 ou posterior.
