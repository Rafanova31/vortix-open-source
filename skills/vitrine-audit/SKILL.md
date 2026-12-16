---
name: vitrine-audit
description: Audita loja virtual, página de produto, checkout e peça de design pelo navegador, com evidência, conta de margem e plano de correção. Use quando a loja está bonita mas não vende, quando a promoção pode dar prejuízo ou antes de redesenhar.
---

# Vitrine Audit

Auditoria de vitrine por agente. Ler antes de mudar, provar antes de afirmar, aprovar antes de executar.

## Fases

1. **Escopo.** Loja, URL, páginas, objetivo, proibições. Sem permissão, não audita.
2. **Ambiente seguro.** Leitura primeiro. Nunca finalizar compra, nunca dado pessoal, nunca senha. Carrinho só para ver checkout, sem avançar para pagamento.
3. **Mapa.** Home, categoria, produto, carrinho, checkout. Registre URL, estado e print de cada tela.
4. **Leitura em 2 segundos.** O que é, para quem é, o que fazer. Título é gancho. Imagem grande e real. Respiro. Uma chamada só. Teste no celular.
5. **Produto e checkout.** Foto, preço, Pix, parcela, estoque, frete, prazo, campo desnecessário e confiança.
6. **Conta de margem.** Preço, taxa, custo, embalagem, frete, desconto e piso. Sem número, pergunta. Nunca inventa taxa.
7. **Síntese.** Problemas por impacto, correção antes e depois, título reescrito com gancho.
8. **Entrega.** REPORT.html para pessoa, BUILD.md e pacote para agente. Nada executado sem aprovação.

## Evidência

Toda afirmação carrega marca: [obs] visto na tela, [print] imagem salva, [conta] cálculo mostrado, [inf] inferência com pergunta aberta.

## Scripts

- scripts/init-audit.mjs cria a pasta da auditoria.
- scripts/check-audit.mjs confere se falta arquivo obrigatório.
- scripts/build-report.mjs gera REPORT.html a partir de achados.md.
- scripts/pack-audit.mjs gera o pacote de handoff em pasta pronta para zipar.

## Regras duras

- Sem travessão no relatório. Frase curta e direta.
- Sem métrica inventada, sem depoimento inventado.
- Correção de preço, página ou anúncio só com aprovação do dono.
- Dado pessoal e credencial fora do relatório e do pacote.
