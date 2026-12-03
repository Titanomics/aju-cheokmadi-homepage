import { describe, expect, it } from 'vitest';
import { internalLinks } from '../src/checks';
import { oldUrls } from '../src/cli';
import { runVerify } from '../src/crawl';
import { BASE, buildSite, fakeFetch, type Resp, type Seen } from './fixtures/site';

describe('head 링크 검사', () => {
  it('RSS·Atom·canonical·next·prev를 수집하고 스타일·API·외부 주소는 제외한다', () => {
    const html = `<head>
      <link rel="alternate" type="application/rss+xml" href="/notices/feed/">
      <link rel="alternate" type="application/atom+xml" href="/columns/feed/atom/">
      <link rel="canonical" href="/notices/">
      <link rel="next" href="/notices/page/2/">
      <link rel="prev" href="/notices/page/1/">
      <link rel="stylesheet" href="/style.css">
      <link rel="alternate" type="application/json" href="/wp-json/">
      <link rel="EditURI" type="application/rsd+xml" href="/xmlrpc.php?rsd">
      <link rel="alternate" type="application/rss+xml" href="https://other.test/feed/">
      </head><body><a href="/about/">소개</a></body>`;
    expect(internalLinks(html, `${BASE}/notices/`, BASE).sort()).toEqual([
      '/notices/feed/', '/columns/feed/atom/', '/notices/', '/notices/page/2/', '/notices/page/1/', '/about/',
    ].map((p) => BASE + p).sort());
  });

  it.each([200, 301, 404])('head에만 있는 RSS HTTP %i도 검사한다', async (status) => {
    const site = buildSite({ override: { '/notices/feed/': { status, type: 'application/rss+xml', body: '<rss/>' } } });
    const page = site.get('/notices/')!;
    page.body = page.body.replace('</head>', '<link rel="alternate" type="application/rss+xml" href="/notices/feed/"></head>');
    const r = await runVerify(BASE, { fetchImpl: fakeFetch(site) });
    expect(r.links.find((l) => l.url === `${BASE}/notices/feed/`)?.status).toBe(status);
    expect(r.issues.filter((i) => i.level === 'fail').map((i) => i.check)).toEqual(status === 200 ? [] : ['link']);
  });
});

describe('옛 주소 검사', () => {
  it('아주척마디 CSV 20개를 모두 읽고 한글 주소도 유지한다', () => {
    const urls = oldUrls();
    expect(urls).toHaveLength(20);
    expect(new Set(urls).size).toBe(20);
    expect(urls).toContain('/blog/블로그');
    expect(urls).toContain('/news');
    expect(urls).toContain('/profile');
  });

  const run = (response: Partial<Resp>, seen: Seen[] = []) => runVerify(BASE, {
    fetchImpl: fakeFetch(buildSite({ override: {
      '/old?board=notice': { status: 301, type: 'text/html', body: '', location: '/notices/', ...response },
    } }), seen),
    redirects: ['/old?board=notice'],
  });

  it('사이트맵·메뉴에 없는 옛 주소도 쿼리를 유지해 301 → 200인지 검사한다', async () => {
    const seen: Seen[] = [];
    const r = await run({}, seen);
    expect(r.issues.filter((i) => i.level === 'fail')).toEqual([]);
    expect(seen.some((s) => s.url === `${BASE}/old?board=notice`)).toBe(true);
  });

  it.each([
    { status: 200 }, { status: 302 }, { status: 404 },
    { location: '/missing/' }, { location: '/old?board=notice' },
    { location: 'https://other.test/' }, { location: '' }, { location: 'http://[invalid' },
  ])('잘못된 리다이렉트 %j는 old-url 실패다', async (response) => {
    const r = await run(response);
    expect(r.issues.filter((i) => i.level === 'fail').map((i) => i.check)).toEqual(['old-url']);
  });
});
