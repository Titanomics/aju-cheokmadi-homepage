/**
 * 옛 주소 301 표(aju-core/config/redirects.csv) — 기존 홈페이지(qshop 빌더)의 사이트맵 주소(analysis/aju/site-crawl/crawl-2026-12-03.json oldSitemap, 21개)를
 * 빠짐없이 덮고(같은 주소를 그대로 쓰는 홈·/spine·/joint·/injection 4개는 표에 넣지 않는다), 도착 페이지가 맞는지 본다.
 */
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

const read = (p: string) => readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8');
const rows = read('wp-content/plugins/aju-core/config/redirects.csv')
  .trim()
  .split('\n')
  .slice(1)
  .map((l) => l.split(','))
  .map(([from, query, to]) => ({ from, query, to }));
const crawl = JSON.parse(read('analysis/aju/site-crawl/crawl-2026-12-03.json')) as { oldSitemap: string[] };
const sitemap = JSON.parse(read('content/sitemap.json')) as { pages: { path: string; title: string; kind: string; legacy?: string[] }[] };
const titleOf = (to: string) => sitemap.pages.find((p) => `/${p.path}/` === to)?.title;
/** 새 사이트가 같은 주소로 그대로 받는 옛 주소(허브) — 301 표에 없어야 한다. */
const KEPT = ['/', '/spine', '/joint', '/injection'];
/** 병원 기획안이 새로 쓰자고 한 짧은 주소(인쇄물·블로그에 적힐 수 있어 미리 걸어 둔다). */
const ALIAS = ['/price', '/location', '/news'];

describe('redirects.csv 형식', () => {
  it('머리글·열 3개·옛 주소 중복 없음·대상은 / 로 시작하고 끝난다', () => {
    expect(read('wp-content/plugins/aju-core/config/redirects.csv').split('\n')[0]).toBe('from_path,from_query,to_path');
    expect(new Set(rows.map((r) => r.from)).size).toBe(rows.length);
    for (const r of rows) {
      expect(r.from, r.from).toMatch(/^\/[a-z0-9]+(?:\/[a-z0-9-]+|\/블로그)?$/);
      expect(r.query, r.from).toBe('*');
      expect(r.to, r.from).toMatch(/^\/(?:[a-z0-9-]+\/)*$/);
    }
  });
});

describe('매핑 원천을 빠짐없이 덮는다', () => {
  it('옛 사이트맵 21주소 = 그대로 쓰는 4개 + 표에 있는 17개', () => {
    expect(crawl.oldSitemap).toHaveLength(21);
    const moved = crawl.oldSitemap.filter((p) => !KEPT.includes(p)).sort();
    expect(moved).toHaveLength(17);
    expect(rows.map((r) => r.from).filter((f) => !ALIAS.includes(f)).sort()).toEqual(moved);
  });

  it('그대로 쓰는 주소는 표에 없고, 새 사이트맵에 허브로 있다', () => {
    for (const k of KEPT.slice(1)) {
      expect(rows.find((r) => r.from === k), k).toBeUndefined();
      expect(sitemap.pages.find((p) => `/${p.path}` === k)?.kind, k).toBe('hub');
    }
  });

  it('대상은 사이트맵에 있는 페이지이거나 게시판 목록', () => {
    for (const r of rows) {
      if (['/columns/', '/notices/'].includes(r.to)) continue;
      expect(titleOf(r.to), `${r.from} → ${r.to}`).toBeDefined();
    }
  });

  it('사이트맵 legacy 와 CSV 가 같은 대응이다', () => {
    for (const p of sitemap.pages) for (const l of p.legacy ?? []) expect(rows.find((r) => r.from === l)?.to, l).toBe(`/${p.path}/`);
  });
});

describe('도착 페이지 — 옛 쪽의 내용과 맞는 쪽으로 간다', () => {
  const to = (f: string) => rows.find((r) => r.from === f)?.to;
  it('옛 쪽 제목(조사 §3)과 도착 페이지 제목', () => {
    expect(titleOf(to('/profile')!)).toContain('박광호'); // 병원소개(원장 약력)
    expect(titleOf(to('/egffq3z1')!)).toContain('C-arm'); // C-ARM 주사치료
    expect(titleOf(to('/2fw4zvhl')!)).toContain('도수치료'); // 도수치료클리닉
    expect(titleOf(to('/70vjeqoe')!)).toContain('장비'); // 시설·장비 안내
    expect(titleOf(to('/9vwds7us')!)).toContain('비급여'); // 비급여 항목
    expect(titleOf(to('/15d4k7lc')!)).toContain('오시는 길'); // 오시는길
  });
  it('빌더 견본 글(/blog…)은 칼럼 목록으로, 기획안의 짧은 주소 3개', () => {
    for (const r of rows.filter((x) => x.from.startsWith('/blog'))) expect(r.to, r.from).toBe('/columns/');
    expect(ALIAS.map(to)).toEqual(['/guide/fees/', '/guide/hours/', '/notices/']);
  });
});
