import {readFileSync, writeFileSync} from 'node:fs';
const dir=process.argv[2];
if(!dir){console.error('uso: build-report.mjs <pasta>');process.exit(1)}
const esc=s=>s.replace(/&/g,'&amp;').replace(/</g,'&lt;');
const body=['achados.md','conta-margem.md','plano.md'].map(f=>`<section><h2>${f}</h2><pre>${esc(readFileSync(dir+'/'+f,'utf8'))}</pre></section>`).join('\n');
writeFileSync(dir+'/REPORT.html',`<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Vitrine Audit</title><style>body{font-family:system-ui;max-width:900px;margin:40px auto;padding:0 20px;line-height:1.5}pre{white-space:pre-wrap;background:#f6f6f6;padding:16px;border-radius:12px}</style><h1>Vitrine Audit</h1>${body}</html>`);
console.log(dir+'/REPORT.html');
