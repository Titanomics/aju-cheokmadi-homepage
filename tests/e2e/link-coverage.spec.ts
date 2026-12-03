import { expect, test } from '@playwright/test';

test('PC·모바일 메뉴와 head RSS·canonical 링크는 모두 200', async ({ browser, request, baseURL }) => {
  test.setTimeout(600_000);
  const origin = new URL(baseURL!).origin;
  const found = new Set<string>();
  const collect = (hrefs: string[]) => {
    for (const href of hrefs) {
      const u = new URL(href);
      if (u.origin !== origin) continue;
      u.hash = '';
      found.add(u.href);
    }
  };
  for (const [width, height] of [[1440, 900], [390, 844]]) {
    const page = await browser.newPage({ viewport: { width, height } });
    try {
      await page.goto('/');
      const menu = width === 1440 ? '.aju-gnb' : '.aju-drawer';
      if (width === 1440) {
        await page.locator('.aju-gnb__hub').first().hover();
        await expect(page.locator('.aju-mega')).toBeVisible();
      } else {
        await page.locator('.aju-drawer summary').click();
      }
      const menuLinks = page.locator(`${menu} a:visible`);
      expect(await menuLinks.count(), `${width}px 메뉴 링크 수`).toBeGreaterThan(20);
      collect(await menuLinks.evaluateAll((links) => links.map((a) => (a as HTMLAnchorElement).href)));
      if (width === 390) await page.locator('.aju-drawer summary').click();
      collect(await page.locator('footer a:visible, .aju-quick-bar a:visible, .aju-bottom-bar a:visible')
        .evaluateAll((links) => links.map((a) => (a as HTMLAnchorElement).href)));
    } finally {
      await page.close();
    }
  }
  const headPage = await browser.newPage();
  try {
    for (const path of ['/', '/notices/', '/columns/']) {
      const res = await headPage.goto(path);
      expect(res?.status(), path).toBe(200);
      collect(await headPage.locator('head link[rel="canonical"], head link[rel="alternate"][type="application/rss+xml"], head link[rel="alternate"][type="application/atom+xml"]')
        .evaluateAll((links) => links.map((l) => (l as HTMLLinkElement).href)));
    }
  } finally {
    await headPage.close();
  }
  expect([...found]).toContain(`${origin}/notices/feed/`);
  expect([...found]).toContain(`${origin}/columns/feed/`);
  const bad: string[] = [];
  for (const href of found) {
    const res = await request.get(href, { maxRedirects: 0 });
    if (res.status() !== 200) bad.push(`${res.status()} ${href}`);
  }
  console.log(`메뉴·head 링크 ${found.size}개 검사`);
  expect(bad).toEqual([]);
});

test('공지·칼럼 RSS와 Atom 주소는 XML 200', async ({ request }) => {
  test.setTimeout(120_000);
  for (const board of ['notices', 'columns']) {
    for (const format of ['', 'rss2/', 'atom/']) {
      const path = `/${board}/feed/${format}`;
      const res = await request.get(path, { maxRedirects: 0 });
      expect(res.status(), path).toBe(200);
      expect(res.headers()['content-type'], path).toMatch(/(?:rss|atom)\+xml/i);
      expect(await res.text(), path).toMatch(/<(?:rss|feed)\b/);
    }
  }
});
