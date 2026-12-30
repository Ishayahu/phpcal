const { chromium, firefox, webkit } = require('playwright');
const assert = require('node:assert/strict');
(async () => {
  for (const engine of [chromium, firefox, webkit]) {
    const browser = await engine.launch();
    const parentServer = require('node:http').createServer((req, res) => {
      const theme = new URL(req.url, 'http://127.0.0.1:8001').searchParams.get('theme') === 'classic' ? 'classic' : 'modern';
      res.writeHead(200, {'Content-Type':'text/html; charset=utf-8'});
      res.end('<iframe title="Calendar" style="width:320px;height:760px;border:0" src="http://127.0.0.1:8000/index.php?date=2027-01-01&lang=he&theme='+theme+'"></iframe>');
    });
    await new Promise(resolve => parentServer.listen(8001, '127.0.0.1', resolve));
    try {
      for (const theme of ['classic', 'modern']) {
        const page = await browser.newPage({timezoneId: 'America/New_York'});
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.clock.install({time: new Date('2026-12-29T12:53:00+03:00')});
        // Align the PHP-rendered test page with the simulated date, independently of CI date.
        await page.route('**/index.php?**', async route => {
          const response = await route.fetch();
          const html = (await response.text()).replace(/data-today="[01]"/, 'data-today="1"')
            .replace(/<section id="prayers"(?: data-today)?>/, '<section id="prayers" data-today>');
          await route.fulfill({response, body: html});
        });
        await page.goto('http://127.0.0.1:8000/index.php?date=2026-12-29&lang=ru&theme='+theme);
        const row = page.locator('#minchaKetana');
        const initialStrikeCount = await row.locator('s').count();
        const time = await row.locator('time').getAttribute('datetime');
        const before = new Date('2026-12-29T'+time+':00+03:00').getTime()-1000;
        await page.clock.setSystemTime(before);
        await page.clock.runFor(0);
        await page.evaluate(() => window.dispatchEvent(new Event('focus')));
        assert.equal(await row.evaluate(el => el.classList.contains('past')), false);
        await page.clock.runFor(2000);
        assert.equal(await row.evaluate(el => el.classList.contains('past')), true);
        assert.equal(await row.locator('s').count(), initialStrikeCount);
        const jewish = page.locator('#jewish-date');
        const boundary = await jewish.getAttribute('data-evening-start');
        const dayText = await jewish.getAttribute('data-daytime');
        const nightText = await jewish.getAttribute('data-evening');
        assert.notEqual(dayText, nightText);
        assert.match(boundary, /^\d{2}:\d{2}$/);
        const classicText = await jewish.textContent();
        const classicStates = await page.locator('#daytime, #evening').evaluateAll(nodes => nodes.map(n => n.classList.contains('past')));
        await page.clock.setSystemTime(new Date('2026-12-29T'+boundary+':00+03:00').getTime()-1000);
        await page.evaluate(() => window.dispatchEvent(new Event('focus')));
        const checkNext = async () => {
          const rows = await page.locator('#prayers tr:not(.past)').evaluateAll(nodes => nodes.map(n => ({id:n.id,time:n.querySelector('time').dateTime,background:getComputedStyle(n).backgroundColor})));
          const highlighted = rows.filter(n => n.background === 'rgb(232, 239, 248)');
          assert.equal(highlighted.length, rows.length ? 1 : 0);
          if (rows.length) assert.equal(highlighted[0].time, rows.map(n => n.time).sort()[0]);
        };
        if (theme === 'modern') {
          assert.equal(await jewish.textContent(), dayText);
          assert.equal(await page.locator('#daytime.past').count(), 0);
          assert.equal(await page.locator('#evening.past').count(), 1);
          await checkNext();
        } else {
          assert.equal(await page.locator('script[src*="modern.js"]').count(), 0);
        }
        await page.clock.runFor(2000);
        if (theme === 'modern') {
          assert.equal(await jewish.textContent(), nightText);
          assert.equal(await page.locator('#daytime.past').count(), 1);
          assert.equal(await page.locator('#evening.past').count(), 0);
          await checkNext();
        } else {
          assert.equal(await jewish.textContent(), classicText);
          assert.deepEqual(await page.locator('#daytime, #evening').evaluateAll(nodes => nodes.map(n => n.classList.contains('past'))), classicStates);
        }
        await page.clock.setSystemTime(new Date('2026-12-29T23:59:59+03:00'));
        await page.route('**/index.php?lang=ru&theme='+theme, route => route.fulfill({body:'new day'}));
        const navigation = page.waitForURL('**/index.php?lang=ru&theme='+theme);
        await page.clock.runFor(2000);
        await navigation;
        assert.equal(new URL(page.url()).searchParams.has('date'), false);
        assert.deepEqual(errors, []);
        await page.close();
        const historical = await browser.newPage();
        await historical.goto('http://127.0.0.1:8000/index.php?date=2025-01-01&theme='+theme);
        assert.equal(await historical.locator('body').getAttribute('data-today'), '0');
        assert.equal(await historical.locator('#prayers .past, #zmanim .past').count(), 0);
        await historical.close();
        console.log(engine.name(), theme, 'OK');
      }
      // Separate origin parent, narrow iframe, both themes and RTL.
      for (const theme of ['classic','modern']) {
        const embedded = await browser.newPage({viewport:{width:390,height:844}});
        const parentUrl = 'http://127.0.0.1:8001/?theme='+theme;
        embedded.on('console', msg => { if (msg.type() === 'error') console.log(engine.name(), theme, msg.text()); });
        embedded.on('requestfailed', req => console.log(engine.name(), theme, req.url(), req.failure()));
        await embedded.goto(parentUrl);
        const frame = embedded.frameLocator('iframe');
        await frame.locator('#prayers').waitFor();
        assert.equal(await frame.locator('html').getAttribute('dir'),'rtl');
        assert.equal(await frame.locator('body').getAttribute('data-theme'),theme);
        assert.ok(await frame.locator('html').evaluate(el => el.scrollWidth <= el.clientWidth+1), 'iframe horizontal overflow: '+theme);
        await frame.locator('a[data-preference="lang"][data-value="en"]').click();
        await frame.locator('html[lang="en"]').waitFor();
        assert.equal(embedded.url(),parentUrl);
        await embedded.close();
      }
      const preferences = await browser.newPage();
      const base = 'http://127.0.0.1:8000/index.php';
      await preferences.goto(base+'?date=2025-01-01&lang=ru&theme=modern');
      await preferences.locator('a[data-preference="theme"][data-value="classic"]').click();
      await preferences.waitForURL('**theme=classic');
      assert.equal(await preferences.locator('body').getAttribute('data-theme'), 'classic');
      await preferences.locator('a[data-preference="lang"][data-value="he"]').click();
      await preferences.waitForURL('**lang=he&theme=classic');
      assert.equal(await preferences.locator('html').getAttribute('lang'), 'he');
      assert.equal(new URL(preferences.url()).searchParams.get('date'), '2025-01-01');
      await preferences.goto(base+'?date=2025-01-01');
      await preferences.waitForURL('**lang=he&theme=classic');
      assert.equal(await preferences.locator('html').getAttribute('lang'), 'he');
      await preferences.goto(base+'?date=2025-01-01&lang=en&theme=modern');
      assert.equal(await preferences.locator('html').getAttribute('lang'), 'en');
      assert.equal(await preferences.locator('body').getAttribute('data-theme'), 'modern');
      assert.deepEqual(await preferences.evaluate(() => [localStorage.getItem('phpcal.lang'), localStorage.getItem('phpcal.theme')]), ['he','classic']);
      await preferences.close();
      const noJS = await browser.newPage({javaScriptEnabled:false});
      await noJS.goto(base+'?date=2025-01-01&lang=ru&theme=modern');
      await noJS.locator('a[data-preference="theme"][data-value="classic"]').click();
      assert.equal(await noJS.locator('body').getAttribute('data-theme'), 'classic');
      await noJS.locator('a[data-preference="lang"][data-value="en"]').click();
      assert.equal(await noJS.locator('html').getAttribute('lang'), 'en');
      await noJS.close();
      console.log(engine.name(), 'preferences OK');
    } finally { await browser.close(); await new Promise(resolve => parentServer.close(resolve)); }
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
