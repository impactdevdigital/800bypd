// Builds guide.html from guide.src.html + shots/shots.json, then prints 800byPD-Admin-Guide.pdf with Chrome.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath, pathToFileURL } from 'node:url';

const dir = path.dirname(fileURLToPath(import.meta.url));
const shots = fs.readFileSync(path.join(dir, 'shots/shots.json'), 'utf8');
const src = fs.readFileSync(path.join(dir, 'guide.src.html'), 'utf8');
if (/[\u2013\u2014]/.test(src)) throw new Error('Dash characters found: use commas, colons or hyphens instead.');
fs.writeFileSync(path.join(dir, 'guide.html'), src.replace('/*SHOTS*/{}', shots.trim()));

const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const pdf = path.join(dir, '800byPD-Admin-Guide.pdf');
execFileSync(chrome, ['--headless=new', '--disable-gpu', '--no-pdf-header-footer', '--virtual-time-budget=10000',
  `--print-to-pdf=${pdf}`, pathToFileURL(path.join(dir, 'guide.html')).href], { stdio: 'ignore' });
console.log('built', pdf, (fs.statSync(pdf).size / 1e6).toFixed(1) + ' MB');
