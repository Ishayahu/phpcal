const { chromium } = require('playwright');
const { AxeBuilder } = require('@axe-core/playwright');
const { HtmlValidate } = require('html-validate');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  const browser = await chromium.launch();
  const validator = new HtmlValidate({extends:['html-validate:recommended'],rules:{'no-inline-style':'off','require-sri':'off'}});
  const findings = [];
  try {
    for (const theme of ['classic','modern','accessible']) for (const lang of ['ru','he','en']) for (const width of [320,1280]) {
      const context = await browser.newContext({viewport:{width,height:900}});
      const page = await context.newPage();
      for (const date of ['2027-01-01','2027-04-22',new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Moscow'}).format(new Date())]) {
        const url = 'http://127.0.0.1:8000/index.php?date='+date+'&lang='+lang+'&theme='+theme;
        const response = await page.goto(url);
        assert.equal(response.status(),200);
        const html = await response.text();
        const validation = await validator.validateString(html);
        if (!validation.valid) console.log('HTML errors', JSON.stringify(validation.results.flatMap(r=>r.messages)));
        if (theme !== 'accessible') {
          const link = page.locator('#access-switch a');
          const button = page.locator('#access-switch button');
          await page.evaluate(()=>localStorage.removeItem('phpcal.accessCollapsed'));
          await page.reload();
          assert.equal(await link.count(),1);
          await page.keyboard.press('Tab');
          assert.equal(await link.evaluate(e=>e===document.activeElement),true);
          for (const control of [link,button]) {
            const rect=await control.boundingBox();
            assert.ok(rect.width>=44 && rect.height>=44);
          }
          const entryAudit=await new AxeBuilder({page}).include('#access-switch').withRules(['color-contrast-enhanced','target-size','button-name','link-name']).analyze();
          if(entryAudit.violations.length) findings.push({theme,lang,width,date,entryAudit:entryAudit.violations});
          await button.click();
          assert.equal(await page.locator('footer #access-switch').count(),1);
          await page.reload();
          assert.equal(await page.locator('footer #access-switch').count(),1);
          await button.click();
          assert.equal(await page.locator('footer #access-switch').count(),0);
          await link.click();
          assert.equal(await page.locator('body').getAttribute('data-theme'),'accessible');
          if(!validation.valid) findings.push({theme,lang,width,date,html:validation.results.flatMap(r=>r.messages)});
          continue;
        }
        const axe = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
        // Additional AAA rules for visual and motor accessibility supported by axe.
        const aaa = await new AxeBuilder({page}).withRules(['color-contrast-enhanced']).analyze();
        axe.violations.push(...aaa.violations);
        const undersized = await page.locator('a[href],button,input:not([type=hidden])').evaluateAll(nodes=>nodes.filter(n=>n.getClientRects().length).filter(n=>{const r=n.getBoundingClientRect();return r.width<44||r.height<44}).map(n=>n.outerHTML));
        if(undersized.length) findings.push({theme,lang,width,date,undersized});
        const keyboard = await page.locator('a[href], input:not([type=hidden]), button').evaluateAll(nodes=>nodes.filter(n=>n.getClientRects().length).length);
        await page.evaluate(()=>document.activeElement.blur());
        const visited = new Set();
        for(let i=0;i<keyboard;i++){
          await page.keyboard.press('Tab');
          const focus = await page.evaluate(()=>{const e=document.activeElement,s=getComputedStyle(e),r=e.getBoundingClientRect();return {key:e.outerHTML,visible:r.width>0&&r.height>0,outline:s.outlineStyle};});
          visited.add(focus.key);
          if(!focus.visible || focus.outline==='none') findings.push({theme,lang,width,date,keyboard:focus});
        }
        if(visited.size!==keyboard) findings.push({theme,lang,width,date,keyboardCount:{expected:keyboard,actual:visited.size}});
        if(!validation.valid || axe.violations.length) findings.push({theme,lang,width,date,html:validation.results.flatMap(r=>r.messages),axe:axe.violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}))});
        console.log(theme,lang,width,date,'HTML',validation.valid,'axe',axe.violations.map(v=>v.id).join(',')||'OK');
      }
      await context.close();
    }
  } finally { await browser.close(); fs.writeFileSync('accessibility-report.json',JSON.stringify(findings,null,2)); }
  console.log(JSON.stringify(findings.map(f=>({theme:f.theme,lang:f.lang,width:f.width,date:f.date,axe:f.axe,keyboard:f.keyboard,undersized:f.undersized})),null,2));
  assert.equal(findings.length,0,'Accessibility findings: see report artifact');
})().catch(e=>{console.error(e);process.exitCode=1;});
