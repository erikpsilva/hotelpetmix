import { Client } from 'basic-ftp'
import { execFileSync } from 'node:child_process'
import { readFileSync, realpathSync } from 'node:fs'
import { createHash, randomUUID } from 'node:crypto'
import { dirname, resolve, sep, posix } from 'node:path'
import { fileURLToPath } from 'node:url'
import { Writable } from 'node:stream'

const root = realpathSync(dirname(fileURLToPath(import.meta.url)) + '/..')
const args = process.argv.slice(2)
const mode = args.shift() || '--check'
if (!['--preview','--check','--publish'].includes(mode)) throw Error('Modo inválido')
const paths = execFileSync('git',['ls-files','-z','--cached'],{cwd:root,encoding:'utf8'})
  .split('\0').concat('config/db_environment.php').filter(p => ['index.php','.htaccess','app.webmanifest','app-sw.js'].includes(p) ||
    /^(admin|assets|config|images|includes|pages|scripts|styles)\/[\w./-]+\.(php|js|css|svg|png|webp|jpg|ico|woff2?|ttf|eot)$/.test(p)
    && !/(^|\/)\.|(secret|password|\.local\.|\.backup\.)/i.test(p))
if (args.some(p => !paths.includes(p))) throw Error('Arquivo fora da lista permitida.')
const files = [...new Set(args.length ? args : paths)].sort((a,b)=> rank(a)-rank(b))
function rank(p) { return p === '.htaccess' ? -1 : p === 'index.php' ? 2 : p.endsWith('.php') ? 1 : 0 }
function hash(data) { return createHash('sha256').update(data).digest('hex') }
const manifest = files.map(p => {
  const local = resolve(root,p)
  if (!realpathSync(local).startsWith(root+sep) || realpathSync(local)!==local) throw Error('Caminho inválido: '+p)
  const data = readFileSync(local)
  if (p.endsWith('.php')) execFileSync(process.env.PHP_BIN || (process.platform==='win32'?'C:/xampp/php/php.exe':'php'),['-l',local])
  return {p,local,size:data.length,digest:hash(data)}
})
console.log('HotelPetMix | web2f01.uni5.net | /www | '+manifest.length+' arquivos')
if (mode==='--preview') {
  for (const {p} of manifest) console.log(p)
  process.exit(0)
}
const password=process.env.HOTELPETMIX_FTP_PASSWORD
if (!password) throw Error('Use deploy/kinghost.ps1 para informar a senha FTP.')
const ftp=new Client(30000)
async function remoteHash(path) {
  const h=createHash('sha256')
  await ftp.downloadTo(new Writable({write(chunk,enc,done){h.update(chunk);done()}}),path)
  return h.digest('hex')
}
async function login() {
  await ftp.access({host:'web2f01.uni5.net',user:'hotelpetmix',password,secure:true,secureOptions:{minVersion:'TLSv1.2',rejectUnauthorized:true,servername:'web2f01.uni5.net'}})
  await ftp.cd('/www')
  if (await ftp.pwd()!=='/www') throw Error('Pasta de destino inesperada')
}
try {
  await login()
  const dirs=new Map()
  async function list(dir) {
    if (dirs.has(dir)) return dirs.get(dir)
    if (dir!=='/www') {
      const entry=(await list(posix.dirname(dir))).find(e=>e.name===posix.basename(dir))
      if (!entry) return []
      if (!entry.isDirectory || entry.isSymbolicLink) throw Error('Destino inválido: '+dir)
    }
    const entries=await ftp.list(dir)
    dirs.set(dir,entries)
    return entries
  }
  const changes=[]
  let checked=0
  for(const item of manifest) {
    if(checked++ && (checked-1)%30===0) await login()
    const target='/www/'+item.p
    const entry=(await list(posix.dirname(target))).find(e=>e.name===posix.basename(target))
    if(entry && (!entry.isFile || entry.isSymbolicLink)) throw Error('Destino inválido: '+target)
    if(entry && entry.size===item.size && await remoteHash(target)===item.digest) continue
    console.log(entry?'Atualizar':'Criar',target)
    changes.push({...item,target})
  }
  console.log(changes.length+' diferenças')
  let uploaded=0
  if(mode==='--publish') for(const {local,target,digest} of changes) {
    if(uploaded++ % 15===0) await login()
    if(hash(readFileSync(local))!==digest) throw Error('Arquivo mudou durante a publicação: '+target)
    await ftp.ensureDir(posix.dirname(target))
    const tmp=posix.dirname(target)+'/.hpm-'+randomUUID()+posix.extname(target)
    await ftp.uploadFrom(local,tmp)
    try {
      if(await remoteHash(tmp)!==digest) throw Error('Falha de integridade: '+target)
      await ftp.rename(tmp,target)
    } catch(e) { await ftp.remove(tmp,true).catch(()=>{}); throw e }
    console.log('Publicado',target)
  }
} finally { ftp.close() }
