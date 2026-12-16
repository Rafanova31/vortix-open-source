import {cpSync, mkdirSync} from 'node:fs';
const dir=process.argv[2];
if(!dir){console.error('uso: pack-audit.mjs <pasta>');process.exit(1)}
const out=dir+'-handoff';
mkdirSync(out,{recursive:true});
for(const f of ['achados.md','conta-margem.md','plano.md','BUILD.md','REPORT.html']) { try{cpSync(dir+'/'+f,out+'/'+f)}catch{} }
console.log(out);
