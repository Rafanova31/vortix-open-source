import {existsSync} from 'node:fs';
const dir=process.argv[2];
if(!dir){console.error('uso: check-audit.mjs <pasta>');process.exit(1)}
const req=['STATUS.md','achados.md','conta-margem.md','plano.md','BUILD.md'];
const missing=req.filter(f=>!existsSync(dir+'/'+f));
if(missing.length){console.error('faltando: '+missing.join(', '));process.exit(1)}
console.log('ok: '+dir);
