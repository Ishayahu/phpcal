const { chromium, firefox, webkit } = require('playwright');
const assert = require('node:assert/strict');
(async () => {
  for (const engine of [chromium, firefox, webkit]) {
    const browser = await engine.launch();
    try {
      for (const theme of ['classic', 'modern']) {
        const page = await browser.newPage({timezoneId: 'America/New_York'});
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.clock.install({time: new Date('2026-12-29T12:53:00+03:00')});
        // Align the PHP-rendered test page with the simulated date, independently of CI date.
        await page.route('**/index.php?**', async route => {
          const response = await route.fetch();
          const html = (await response.text()).replace(/data-today="[01]"/, 'data-today="1"');
          await route.fulfill({response, body: html});
        });
        await page.goto('http://127.0.0.1:8000/index.php?date=2026-12-29&lang=ru&theme='+theme);
        const row = page.locator('#minchaKetana');
        const time = await row.locator('time').getAttribute('datetime');
        const before = new Date('2026-12-29T'+time+':00+03:00').getTime()-1000;
        await page.clock.setSystemTime(before);
        await page.clock.runFor(0);
        await page.evaluate(() => window.dispatchEvent(new Event('focus')));
        assert.equal(await row.evaluate(el => el.classList.contains('past')), false);
        await page.clock.runFor(2000);
        assert.equal(await row.evaluate(el => el.classList.contains('past')), true);
        assert.equal(await row.locator('s').count(), 2);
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
    } finally { await browser.close(); }
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
