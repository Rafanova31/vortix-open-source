# Vitrine Audit: auditoria de loja e design por agente

### Transforme uma loja ou página em um plano de correção que seu agente executa.

**O agente navega na loja, registra evidência de cada problema, fecha a conta da margem e entrega relatório para pessoa e pacote para outro agente corrigir, sem tocar em produção sem aprovação.**

![Node.js](https://img.shields.io/badge/Node.js-22%2B-339933) ![License](https://img.shields.io/badge/license-MIT-blue) ![Agent Skill](https://img.shields.io/badge/agent-skill-black)

[Começo rápido](#começo-rápido) · [Como funciona](#como-funciona) · [O que você recebe](#o-que-você-recebe) · [Segurança](docs/seguranca.md) · [FAQ](#faq)

> Importante: use somente em lojas e páginas que você tem permissão para auditar. O agente nunca finaliza compra, nunca preenche dado pessoal e nunca altera preço sem aprovação do dono.

## Começo rápido

```bash
git clone https://github.com/Rafanova31/vortix-open-source.git
cp -R vortix-open-source/skills/vitrine-audit ~/.claude/skills/
```

Peça ao agente:

```text
Use a skill Vitrine Audit nesta loja. Audite home, produto e checkout.
Não finalize compra e não altere nada. Entregue o relatório e o plano de correção.
```

Scripts diretos, sem dependência, Node.js 22 ou posterior:

```bash
node skills/vitrine-audit/scripts/init-audit.mjs --loja "Minha Loja"
node skills/vitrine-audit/scripts/check-audit.mjs auditoria-minha-loja
node skills/vitrine-audit/scripts/build-report.mjs auditoria-minha-loja
node skills/vitrine-audit/scripts/pack-audit.mjs auditoria-minha-loja
```

## Como funciona

1. Escopo: loja, páginas, objetivo e o que não pode tocar.
2. Ambiente seguro: leitura primeiro, conta de teste se precisar entrar.
3. Mapa: home, categoria, produto, carrinho e checkout.
4. Evidência: print, regra e impacto de cada problema.
5. Conta: preço, taxa, frete, desconto e margem real.
6. Síntese: correções por impacto, título reescrito e plano.
7. Entrega: REPORT.html para pessoa e pacote com BUILD.md para agente.

## O que você recebe

- Inventário de páginas e estados visitados.
- Problemas de leitura em 2 segundos, com evidência.
- Revisão de produto, preço, Pix, frete e checkout.
- Conta de margem com piso e desconto máximo.
- Correções ordenadas por impacto, antes e depois.
- Relatório HTML e pacote de handoff para outro agente.

## FAQ

**Altera minha loja?** Não sem aprovação. Auditoria é leitura. Correção é etapa separada, com antes e depois.

**Precisa da minha senha?** Não. Se precisar entrar, você entra. O agente nunca digita senha.

**Funciona em marketplace?** Sim, para anúncio, título, foto, preço e margem, respeitando as regras da plataforma.

Feita por Rafael Souza, Vortix Creative. MCP para WordPress e automação com IA: https://usina.vortixcreative.com/

Licença MIT.
