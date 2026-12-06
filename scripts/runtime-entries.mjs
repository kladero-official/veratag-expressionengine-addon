import fs from 'node:fs';
import path from 'node:path';
import {entry,filesIn} from './package-add-on.mjs';
export const nativeFiles=['addon.setup.php','upd.veratag.php','mod.veratag.php','ext.veratag.php','mcp.veratag.php','icon.svg','composer.json','LICENSE','TRADEMARKS.md','THIRD_PARTY_NOTICES.txt'];
export const nativeDirs=['src/php','Actions','Commands','Extensions','ControlPanel','database','language'];
export function runtimeEntries(root,development=false){
  const prefix='system/user/addons/veratag';
  const result=nativeFiles.map(n=>entry(path.join(root,n),`${prefix}/${n}`));
  for(const n of nativeDirs)result.push(...filesIn(path.join(root,n),`${prefix}/${n}`));
  for(const n of ['admin','icons','logos','poppins','flags'])result.push(...filesIn(path.join(root,'assets',n),`themes/user/veratag/assets/${n}`));
  if(development)result.push(...filesIn(path.join(root,'mock-data'),`${prefix}/mock-data`));
  for(const item of result){
    if(/\.map$|\.placeholder\.txt$|(?:^|\/)(?:node_modules|vendor|development|dist|\.git)(?:\/|$)/i.test(item.path))throw Error(`Forbidden runtime file: ${item.path}`);
    if(!development&&/\.(?:php|js|css|html|json)$/i.test(item.path)&&/@veratag-dev:|__VERATAG_DEV_TOOLS__|useMockData|cronDebug|FixtureResponder|kladero-dev\.com/i.test(item.bytes.toString('utf8')))throw Error(`Development content in runtime: ${item.path}`);
  }
  for(const name of ['veratag-admin-ui.js','veratag-admin-ui.css'])if(!fs.existsSync(path.join(root,'assets/admin',name)))throw Error(`Missing admin asset ${name}`);
  return result;
}
