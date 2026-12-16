import { spawn, execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, writeFileSync } from 'node:fs';
import { resolve, join } from 'node:path';
import { randomBytes } from 'node:crypto';
import { setTimeout as pause } from 'node:timers/promises';
import axe from 'axe-core';
import puppeteer from 'puppeteer-core';
import assert from 'node:assert/strict';

const output = resolve(process.env.REVIEW_OUTPUT || 'docs/apex/screens');
mkdirSync(output, {recursive: true});
assert(!existsSync('bootstrap/cache/config.php') && !existsSync('public/hot'), 'Clear cached config and stop Vite dev server first.');
mkdirSync(resolve('storage/framework/testing'), {recursive: true});
const root = mkdtempSync(resolve('storage/framework/testing/review-'));
const db = join(root, 'review.sqlite');
writeFileSync(db, '', {flag: 'wx'});
const port = 21000 + Math.floor(Math.random() * 20000);
const host = '127.0.0.1:' + port;
const url = 'http://' + host;
const env = {...process.env, APP_ENV:'local', APP_DEBUG:'false', APP_URL:url,
    APP_KEY:'base64:' + randomBytes(32).toString('base64'), DB_CONNECTION:'sqlite',
    DB_DATABASE:db, DB_URL:'null', SESSION_DRIVER:'database', SESSION_CONNECTION:'sqlite',
    SESSION_SECURE_COOKIE:'false', CACHE_STORE:'array', MAIL_MAILER:'array', QUEUE_CONNECTION:'sync'};
execFileSync('php', ['artisan','migrate','--seed','--no-interaction'], {env, stdio:'inherit'});
execFileSync('php', ['tests/Browser/fixtures.php'], {env, stdio:'inherit'});
const server = spawn('php', ['-S',host,resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
    {cwd:resolve('public'),env,stdio:['ignore','pipe','pipe']});
server.stdout.resume();
if (process.env.REVIEW_TRACE) server.stderr.pipe(process.stderr);
else server.stderr.resume();
let browser;
try {
    browser = await puppeteer.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    await pause(250);
    assert.equal(server.exitCode, null);
    const page = await browser.newPage();
    if (process.env.REVIEW_TRACE) {
        page.on('request', req => console.log(req.method(), req.url()));
        page.on('response', res => console.log(res.status(), res.url()));
        page.on('console', msg => console.log(msg.text()));
    }
    page.setDefaultNavigationTimeout(15000);
    const issues = [];
    page.on('requestfailed', request => { if (request.failure()?.errorText !== 'net::ERR_ABORTED') issues.push(new URL(request.url()).pathname); });

    const scans = [];
    page.on('pageerror', error => issues.push(error.message));
    page.on('response', response => {if (response.status() >= 400) issues.push(response.status() + ' ' + response.url())});
    page.on('console', msg => {if (msg.type() === 'error') issues.push(msg.text())});
    const go = async path => {
        const response = await page.goto(url + path, {waitUntil:'load'});
        assert.equal(response.status(), 200, path);
    };
    const capture = async (name, width=1280, fullPage=false) => {
        await page.setViewport({width,height:850});
        await pause(250);
        await page.screenshot({path:join(output, name+'.png'), fullPage});
        if (!await page.evaluate(() => !!window.axe)) {
            await page.evaluate(axe.source);
        }
        const violations = await page.evaluate(async () => (await axe.run({runOnly:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']})).violations.map(v=>[v.id,v.nodes.length,v.nodes.map(n=>[n.target,n.failureSummary.slice(0,150)])]));
        if (violations.length) scans.push(name);
        console.log(name, JSON.stringify(violations));
    };

    const activate = async selector => {
        await page.waitForSelector(selector, {visible:true, timeout:4000});
        await page.focus(selector);
        assert(await page.$eval(selector, el => document.activeElement === el), selector);
        await page.$eval(selector, el => el.click());
    };
    const submit = async selector => {
        await Promise.all([page.waitForNavigation({waitUntil:'load'}), activate(selector)]);
        assert(await page.$('main'), selector);
    };
    const fill = async (selector, value) => {
        await page.waitForSelector(selector, {visible:true, timeout:4000});
        await page.$eval(selector, (el, text) => {
            el.focus();
            el.value = text;
            el.dispatchEvent(new Event('input', {bubbles:true}));
        }, value);
        assert.equal(await page.$eval(selector, el => el.value), value);
    };
    const scanWidths = async path => {
        for (const width of [320,375,390,768,1024,1280,1440,1920]) {
            await page.setViewport({width,height:850});
            const extra = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
            if (extra > 1) {
                const elements = await page.evaluate(() => [...document.querySelectorAll('main *')]
                    .filter(el => el.getBoundingClientRect().right > innerWidth + 1)
                    .slice(0, 5).map(el => el.tagName + '.' + el.getAttribute('class')));
                issues.push([path,width,'overflow',extra,elements]);
            }
        }
    };
    await go('/');
    await capture('home',1280,true);
    await capture('home-mobile',390,true);
    await page.focus('.home-card summary');
    await page.keyboard.press('Enter');
    assert(await page.$('.home-card details[open]'));
    await page.focus('.home-faq summary');
    await page.keyboard.press('Space');
    assert(await page.$('.home-faq details[open]'));
    await scanWidths('expanded-home');
    await go('/');
    await page.emulateMediaFeatures([{name:'prefers-color-scheme',value:'light'},{name:'prefers-reduced-motion',value:'reduce'}]);
    await page.waitForFunction(() => document.documentElement.dataset.theme === 'light');
    await capture('home-light',1440,true);
    await fill('.home-search input', 'binary');
    await submit('.home-search button');
    assert.equal(new URL(page.url()).searchParams.get('q'), 'binary');
    assert(await page.$('main a[href$="/questions/2"]'));
    await go('/ready');
    assert(JSON.parse(await page.$eval('body',el=>el.innerText)).ready);
    await go('/');
    await scanWidths('home');
    await page.keyboard.down('Control');
    await page.keyboard.press('k');
    await page.keyboard.up('Control');
    assert(await page.$('dialog[open] input:focus'));
    await page.keyboard.press('ArrowDown');
    assert(await page.$('dialog nav a:focus'));
    await page.keyboard.press('Escape');
    await page.waitForFunction(() => !document.querySelector('dialog').open);
    await activate('[data-appearance] summary');
    await activate('[data-mode=light]');
    await page.keyboard.press('Escape');
    await go('/questions');
    await capture('feed');
    await capture('mobile',375);
    await scanWidths('feed');
    const motion = '[data-podium-motion]';
    const effects = () => page.$eval('main', main => main.getAnimations({subtree:true})
        .filter(animation => animation instanceof CSSAnimation).map(animation => animation.animationName));
    await page.emulateMediaFeatures([{name:'prefers-reduced-motion',value:'no-preference'}]);
    await go('/leaderboard');
    assert.deepEqual(await page.$$eval('.podium-card__name', names => names.map(el => el.textContent.trim())),
        ['Demo Peer','Demo Student','Farid Karimov']);
    assert((await effects()).includes('crown-float'));
    assert((await effects()).includes('leader-reflection'));
    await page.focus(motion);
    assert(await page.$('[data-podium-motion]:focus'));
    await page.keyboard.press('Space');
    await page.waitForSelector('main:not(.podium-running) [data-podium-motion]', {timeout:3000});
    assert.deepEqual(await effects(), []);
    await go('/leaderboard?period=month');
    assert(await page.$eval(motion, button => button.getAttribute('aria-label') === button.dataset.resume));
    assert.deepEqual(await effects(), []);
    await page.focus(motion);
    await page.keyboard.press('Enter');
    await page.waitForSelector('main.podium-running [data-podium-motion]', {timeout:3000});
    assert(await page.$eval(motion, button => button.getAttribute('aria-label') === button.dataset.pause));
    assert((await effects()).includes('crown-float'));
    await page.emulateMediaFeatures([{name:'prefers-reduced-motion',value:'reduce'}]);
    await go('/register');
    await capture('register',375);
    await go('/login');
    await capture('login',390);
    await page.type('[name=email]', 'student@example.com');
    await page.type('[name=password]', 'password');
    await Promise.all([page.waitForNavigation({waitUntil:'load'}), page.click('main button[type=submit]')]);
    assert(page.url().endsWith('/student/dashboard'));
    await capture('workspace');
    await go('/atlas?topic=1');
    await capture('atlas');
    await scanWidths('atlas');
    await page.setViewport({width:1280,height:850});
    await submit('form[action*="/follow"] button');
    assert(await page.$('form[action*="/follow"] input[value=DELETE]'));
    await go('/paths');
    await capture('paths');
    await submit('button[name=completed]');
    assert(await page.$('button[name=completed][value="2"]'));
    await go('/notifications');
    await activate('main details summary');
    await capture('notifications',390);
    await go('/profile');
    await capture('profile',390);
    await scanWidths('profile');
    await go('/leaderboard?period=week');
    assert(await page.$eval(motion, button => !button.getClientRects().length));
    assert.deepEqual(await effects(), []);
    await capture('weekly',1280,true);
    await capture('weekly-mobile',320,true);
    await scanWidths('weekly');
    await page.setViewport({width:320,height:850});
    await go('/leaderboard?period=week');
    await fill('#leaderboard-search','Missing');
    await submit('.leaderboard-search button');
    assert.equal(new URL(page.url()).hash, '#ranking-title');
    await submit('.leaderboard-empty a');
    assert.equal(new URL(page.url()).search, '?period=week');
    assert(await page.$('.leaderboard-mobile-card'));
    await page.setViewport({width:390,height:850});
    await go('/questions/1');
    await capture('thread');
    await activate('[data-reading]');
    assert(await page.$('html.reading'));
    await activate('[data-reading]');
    await scanWidths('thread');
    await page.setViewport({width:1280,height:850});
    await submit('#answer-1 form[action*="/study/questions/"] button');
    await go('/study');
    await scanWidths('library');
    await page.setViewport({width:1280,height:850});
    await activate('main details summary');
    await fill('[name=folder]', 'PHP');
    await fill('[name=note]', 'Keep the original keys.');
    await fill('[name=prompt]', 'Which PHP sort keeps the keys?');
    await fill('[name=solution]', 'asort()');
    await submit('.study-form button');
    assert.equal(await page.$eval('main blockquote', el => el.textContent), 'Keep the original keys.');
    await capture('library');
    await go('/study/review');
    await activate('main details summary');
    await capture('review',390);
    await submit('button[value=remembered]');
    assert.equal(await page.$('main details'), null);
    await go('/ask');
    await fill('[name=title]', 'How do I sort a list by its value?');
    await fill('#post-body', '**Test** example of a short explanation.');
    await activate('[data-toggle-preview]');
    await page.waitForSelector('[data-result] strong',{timeout:4000});
    await capture('composer');
    await activate('[data-toggle-preview]');
    await activate('[data-opt-in]');
    assert(await page.evaluate(() => Object.keys(sessionStorage).some(k => k.startsWith('student-qa-draft-'))));
    await activate('[data-discard]');
    await scanWidths('composer');

    page.on('dialog', async dialog => dialog.accept());
    for (const locale of ['tj','en','ru']) {
        await page.setViewport({width:1280,height:850});
        await activate('[data-language] summary');
        await submit('button[name=locale][value='+locale+']');
        await go('/questions');
        await scanWidths(locale);
        await capture('feed-'+locale,locale === 'tj' ? 390 : 1280);
        await go('/leaderboard');
        await scanWidths('leaderboard-'+locale);
        if (locale === 'ru') {
            await capture('leaderboard-dark',768,true);
            await capture('leaderboard-dark-mobile',320,true);
        }
        if (locale === 'en') {
            await page.setViewport({width:1280,height:850});
            await activate('[data-appearance] summary');
            await activate('[data-mode=dark]');
            await page.keyboard.press('Escape');
            await go('/study');
            await capture('library-dark',375);
            await go('/questions/2');
            await capture('solved-dark');
            assert.equal(await page.$eval('.answer-accepted', el => getComputedStyle(el).backgroundImage), 'none');
            await scanWidths('solved');
        }
    }
    for (const [account,path] of [['moderator','/moderator/queue'],['admin','/admin']]) {
        await page.setViewport({width:1280,height:850});
        console.log('Switch role', account, new URL(page.url()).pathname);
        const logout = '.study-header details.study-desktop form[action$="/logout"] button';
        await page.$eval(logout, button => {
            const menu = button.closest('details');
            if (!menu.open) menu.querySelector('summary').click();
        });
        await submit(logout);
        assert.equal(new URL(page.url()).pathname, '/');
        await go('/login');
        await page.waitForSelector('.auth-panel form');
        const invalid = await page.$eval('.auth-panel form', (form, role) => {
            form.elements.email.value = role+'@example.com';
            form.elements.password.value = 'password';
            return [...form.querySelectorAll(':invalid')].map(input => input.name);
        }, account);
        assert.deepEqual(invalid, []);
        await submit('.auth-panel form button[type=submit]');
        assert.equal(new URL(page.url()).pathname.replace(/\/$/,''), '/'+account, account);
        await go(path);
        await capture(account);
        await scanWidths(account);
        if (account === 'moderator') {
            await page.setViewport({width:1280,height:850});
            const history = await page.$eval('main a[href$="/revisions"]', link => link.pathname);
            await go(history);
            assert((await page.content()).includes('original numeric keys'));
            await capture('revisions');
            await scanWidths('revisions');
            await page.setViewport({width:1280,height:850});
            await go(path);
            await submit('main form[action$="/approve"] button');
            assert.equal(new URL(page.url()).pathname, path);
            assert(await page.$('main [role="status"]'));
            assert.equal(await page.$('main form[action$="/approve"]'), null);
        }
        if (account === 'admin') {
            await go('/admin?from=2020-01-01&to=2099-01-01');
            await capture('analytics',1024);
            await scanWidths('analytics');
            await go('/admin/users');
            await capture('admin-users');
            await scanWidths('admin-users');
        }
    }
    console.log('Browser errors', issues);
    assert.deepEqual(issues, []);
    assert.deepEqual(scans, []);
} finally {
    await browser?.close();
    server.kill();
}
