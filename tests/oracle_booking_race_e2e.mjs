import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { createRequire } from 'node:module';
import { createServer } from 'node:net';
import { setTimeout as delay } from 'node:timers/promises';

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const env = { ...process.env, APP_ENV:'testing', APP_KEY:'base64:'+randomBytes(32).toString('base64'),
    DB_URL:'', SESSION_DRIVER:'database', MAIL_MAILER:'array', CACHE_STORE:'array', QUEUE_CONNECTION:'sync' };
if (env.DB_CONNECTION !== 'mysql' || env.DB_HOST !== '127.0.0.1' || !env.DB_DATABASE?.endsWith('_race_test')) {
    throw new Error('Use a seeded, isolated loopback MySQL *_race_test database.');
}
const php = code => execFileSync('php',['-r',
    "require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();"+code],
    { env, encoding:'utf8' }).trim();
const fixture = JSON.parse(php(`
$v=App\\Models\\Venue::where('slug','gosport-arena-cau-giay')->firstOrFail();
$c=$v->courts()->orderBy('id')->firstOrFail();
$date=today()->addDays((int)(getenv('RACE_DAYS_AHEAD') ?: 2))->toDateString();
echo json_encode(['court'=>$c->id,'venue'=>$v->id,'date'=>$date,'server'=>Illuminate\\Support\\Facades\\DB::selectOne('select @@version_comment as v')->v]);`));
assert.match(fixture.server,/MySQL Community Server/);
const count = () => Number(php(`echo App\\Models\\Booking::whereDate('booking_date','${fixture.date}')->whereHas('items',fn($q)=>$q->where('court_id',${Number(fixture.court)})->where('start_time','10:00:00'))->count();`));
assert.equal(count(),0,'Choose an unused RACE_DAYS_AHEAD.');
const bothOnline = process.env.RACE_CHANNEL_PAIR === 'online-online';
const secondEmail = 'race-'+randomBytes(8).toString('hex')+'@example.test';
const secondPassword = randomBytes(16).toString('hex');
if (bothOnline) php(`App\\Models\\User::create(['name'=>'Race client','email'=>'${secondEmail}','password'=>'${secondPassword}','role'=>'client']);`);
const servers=[];
async function serve() {
    const socket=createServer();
    socket.listen(0,'127.0.0.1'); await once(socket,'listening');
    const {port}=socket.address(); await new Promise(resolve=>socket.close(resolve));
    const origin='http://127.0.0.1:'+port;
    servers.push(spawn('php',['-S','127.0.0.1:'+port,'-t','.','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'], {env:{...env,APP_URL:origin},cwd:'public',windowsHide:true,stdio:'ignore'}));
    for(let i=0;i<80;i++){try {if((await fetch(origin+'/up')).ok)return origin;}catch{} await delay(100);}
    throw new Error('Isolated server did not start');
}
let browser;
try {
    const origins=await Promise.all([serve(),serve()]);
    browser=await chromium.launch({executablePath:process.env.CHROME_PATH || undefined,headless:true});
    const [online,desk]=await Promise.all(origins.map(async(origin,index)=>{
        const context=await browser.newContext();
        await context.route('**/*', r=>r.request().url().startsWith(origin+'/')?r.continue():r.abort());
        const page=await context.newPage();
        page.setDefaultTimeout(8000);
        await page.goto(origin+'/login');
        const login=page.locator('form[action$="/login"]');
        await login.locator('[name=email]').fill(index ? (bothOnline ? secondEmail : 'manager@gosport.vn') : 'customer@gosport.vn');
        await login.locator('[name=password]').fill(index && bothOnline ? secondPassword : 'password123');
        await login.locator('button[type=submit]').click();
        await page.waitForURL(index && !bothOnline ? '**/admin*' : origin+'/');
        return page;
    }));
    async function prepareOnline(page, origin) {
        await page.goto(origin+'/venues/gosport-arena-cau-giay?date='+fixture.date);
        await page.locator(`[data-slot-button][data-court-id="${fixture.court}"][data-start-time^="10:00"]`).click();
        await page.locator('[name=payment_mode][value=full]').check();
        await page.locator('[name=payment_method][value=cash]').check();
        return page.locator('#booking-form button[type=submit]');
    }
    const firstSubmit = await prepareOnline(online,origins[0]);
    let secondSubmit;
    if (bothOnline) secondSubmit = await prepareOnline(desk,origins[1]);
    else {
    await desk.goto(origins[1]+'/staff');
    const walk=desk.locator('form[action$="/walk-in"]');
    await walk.locator('[name=venue_id]').selectOption(String(fixture.venue));
    await walk.locator('[name=court_id]').selectOption(String(fixture.court));
    await walk.locator('[name=booking_date]').fill(fixture.date);
    await walk.locator('[name=start_time]').fill('10:00');
    await walk.locator('[name=end_time]').fill('11:00');
    await walk.locator('[name=customer_name]').fill('Khách thử đồng thời');
    await walk.locator('[name=customer_phone]').fill('0900000011');
        secondSubmit = walk.getByRole('button',{name:/Tạo đơn và giữ sân/});
    }
    let ready=0, release;
    const gate=new Promise(resolve=>{release=resolve;});
    async function sendTogether(route){ready++;if(ready===2)release();await gate;await route.continue();}
    await online.route('**/booking/submit',sendTogether);
    await desk.route(bothOnline?'**/booking/submit':'**/bookings/walk-in',sendTogether);
    await Promise.all([online.waitForNavigation(), desk.waitForNavigation(), firstSubmit.click(), secondSubmit.click()]);
    assert.equal(ready,2);
    const messages=await Promise.all([online,desk].map(p=>p.locator('body').innerText()));
    assert.equal(messages.filter(m=>m.includes('vừa có người đặt')).length,1,
        JSON.stringify({ persisted: count(), outcomes: messages.map(m=>m.split('\n').filter(l=>/lỗi|trùng|khả dụng|SQLSTATE|thành công|Deadlock|error|Exception|chọn.*sân/i.test(l)).map(l=>l.slice(0,240)).slice(0,8)) }));
    assert.equal(messages.filter(m=>m.includes('Đặt sân thành công!')||m.includes('Đã tạo đơn tại quầy')).length,1);
    assert.equal(count(),1);
    console.log('PASS Chrome '+(bothOnline?'online/online':'online/desk')+'; one success, one conflict, one Oracle MySQL booking.');
} finally {
    await browser?.close();
    for(const server of servers) server.kill();
}
