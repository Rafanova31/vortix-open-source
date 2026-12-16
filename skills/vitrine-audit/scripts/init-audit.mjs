import {mkdirSync, writeFileSync, existsSync} from 'node:fs';
const args=process.argv.slice(2);
const i=args.indexOf('--loja');
const loja=i>=0?args[i+1]:'loja';
const slug='auditoria-'+loja.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
for(const d of [slug,slug+'/prints']) mkdirSync(d,{recursive:true});
const files={'STATUS.md':`# Status\n\nLoja: ${loja}\nFase: escopo\n`,'achados.md':'# Achados\n','conta-margem.md':'# Conta de margem\n','plano.md':'# Plano de correção\n','BUILD.md':'# BUILD\n\nLeia achados.md, conta-margem.md e plano.md. Corrija por impacto, com aprovação.\n'};
for(const [f,c] of Object.entries(files)) if(!existsSync(slug+'/'+f)) writeFileSync(slug+'/'+f,c);
console.log(slug);
