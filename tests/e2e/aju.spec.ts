/**
 * 아주척마디의원 전용 화면 시험(계획 Task 11) — 본보기에서 가져온 시험이 다루지 않는 이 병원의 것만.
 *  - 홈: 사이트 이름·구조화 데이터 MedicalClinic(진료과 선언 없음)·원장 1명·오늘 진료 바
 *  - 진료 상세 14쪽: 200 · "부작용과 주의사항" 구역이 펼쳐진 채 80자 이상 · 의료광고 금지 표현 0(정본 config/ad-rules.json)
 *  - 비급여 진료비 표 42줄(범위 금액)·기준일, 직원 관리 화면
 *  - 옛 주소(/profile·/egffq3z1 등) 301, 그대로 쓰는 주소(/spine/ 등) 200
 *  - 게시 검사: 금지 표현·부작용 구역 없는 진료 상세·예약 게시 모두 403
 */
import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { adHits } from '../../tools/ad-rules/rules';
import { login, restDelete, restPost } from './wp';

const RENDERED = JSON.parse(readFileSync('content/rendered.json', 'utf8')) as Record<string, { title: string; kind: string }>;
const CLINIC_PATHS = Object.entries(RENDERED)
  .filter(([, v]) => v.kind === 'clinic')
  .map(([p]) => p);
const RUN = Date.now().toString(36);

/** HTML → 보이는 글자(스크립트·스타일·주석·태그 뺌). */
function visible(html: string): string {
  return html
    .replace(/<!--[\s\S]*?-->/g, ' ')
    .replace(/<(script|style|noscript)\b[\s\S]*?<\/\1>/gi, ' ')
    .replace(/<[^>]+>/g, ' ')
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/\s+/g, ' ');
}

test('홈 — 사이트 이름·MedicalClinic 구조화 데이터·원장 1명·오늘 진료 바·금지 표현 0', async ({ request }) => {
  const res = await request.get('/');
  expect(res.status()).toBe(200);
  const html = await res.text();
  expect(html).toMatch(/<title>[^<]*아주척마디의원/);
  expect(html).not.toContain('My WordPress Website');
  const ld = [...html.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map((m) => JSON.stringify(JSON.parse(m[1]))).join('\n');
  expect(ld).toContain('"@type":"MedicalClinic"');
  expect(ld).toContain('031-615-4555');
  expect(ld).toContain('평남로 941');
  expect(ld).toContain('070-7585-4555');
  const nodes = [...html.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].flatMap((m) => (JSON.parse(m[1])['@graph'] ?? [JSON.parse(m[1])]) as Record<string, unknown>[]);
  const clinic = nodes.find((n) => n['@type'] === 'MedicalClinic')!;
  expect(clinic, '병원 노드').toBeTruthy();
  expect('medicalSpecialty' in clinic, '병원 노드에 진료과 선언 없음(전문의 과목은 응급의학과뿐 — 원장 Person 의 전문 과목은 원장 쪽 구조화 데이터)').toBe(false);
  expect('postalCode' in (clinic.address as object), '빈 우편번호는 내지 않는다').toBe(false);
  expect((html.match(/aju-doctor__name[" ]/g) ?? []).length, '원장 1명').toBe(1);
  expect(html).toContain('박광호');
  expect(visible(html), '12/4 확정 홈 슬로건').toContain('통증, 원인부터 찾습니다');
  expect(html, '12/4 승인 뒷모습 상담 사진').toContain('assets/img/doctors/park-kwangho-consultation.jpg');
  expect(visible(html), '병원 정의 문장').toContain('아주척마디의원은 경기도 평택시 비전동에 있는 척추·관절 통증을 진료하는 의원입니다.');
  expect(visible(html), '바닥글 사업자등록번호').toContain('794-94-01758');
  expect(html).toMatch(/aju-today-bar__text">[^<]+/);
  expect(adHits(visible(html)).map((h) => h.match), '홈 금지 표현').toEqual([]);
});

test('진료 상세 14쪽 — 200 · 부작용 구역 펼쳐진 채 80자 이상 · 금지 표현 0', async ({ request }) => {
  test.setTimeout(600_000);
  expect(CLINIC_PATHS.length).toBe(14);
  for (const path of CLINIC_PATHS) {
    const res = await request.get(`/${path}/`);
    expect(res.status(), path).toBe(200);
    const html = await res.text();
    const main = html.slice(html.indexOf('<main'), html.indexOf('</main>'));
    const at = main.search(/<h2\b[^>]*>\s*부작용과 주의사항\s*<\/h2>/);
    expect(at, `${path}: 부작용 구역 제목`).toBeGreaterThan(-1);
    const rest = main.slice(at).replace(/^<h2\b[^>]*>[\s\S]*?<\/h2>/, '');
    const next = rest.search(/<h2\b/);
    const section = next < 0 ? rest : rest.slice(0, next);
    expect(section, `${path}: 접기·숨김 없음`).not.toMatch(/<details\b|\shidden[\s=>]|display\s*:\s*none/i);
    expect(visible(section).replace(/\s/g, '').length, `${path}: 부작용 구역 글자 수`).toBeGreaterThanOrEqual(80);
    expect(main, `${path}: 빈 "이런 분께" 제목 없음`).not.toMatch(/<h2\b[^>]*>[^<]*<\/h2>\s*<h2\b/);
    expect(adHits(visible(main)).map((h) => h.match), `${path}: 금지 표현`).toEqual([]);
  }
});

test('비급여 진료비 — 표 42줄·범위 금액·기준일, 직원은 관리 화면이 열리고 칼럼 봇은 막힌다', async ({ request, baseURL }) => {
  const html = await (await request.get('/guide/fees/')).text();
  expect((html.match(/class="aju-fees__amount/g) ?? []).length).toBe(42);
  expect(visible(html), '범위 금액').toContain('20,000~50,000');
  expect(visible(html), '금지 표현(무료) 대신 0').not.toContain('무료');
  expect(visible(html)).toMatch(/기준일 \d{4}\.\d{2}\.\d{2}/);
  const staff = await login(baseURL!, 'staff1');
  const page = await staff.ctx.get('/wp-admin/admin.php?page=aju-fees');
  expect(page.status(), '직원 · 비급여 관리 화면').toBe(200);
  expect(await page.text()).toContain('aju_fees_rows');
  const bot = await login(baseURL!, 'columnbot');
  expect((await bot.ctx.get('/wp-admin/admin.php?page=aju-fees')).status(), '칼럼 봇').toBe(403);
});

test('옛 주소(qshop 빌더 주소) → 301 새 주소(같은 사이트) → 200, 그대로 쓰는 /spine/·/joint/·/injection/ 은 200', async ({ request, baseURL }) => {
  test.setTimeout(600_000);
  const rows = readFileSync('wp-content/plugins/aju-core/config/redirects.csv', 'utf8').trim().split('\n').slice(1).map((l) => l.split(','));
  expect(rows.length).toBe(20);
  for (const [from, query, rawTo] of rows) {
    const to = rawTo.trim();
    const res = await request.get(from + (query === '*' || !query ? '' : `?${query}`), { maxRedirects: 0 });
    expect(res.status(), from).toBe(301);
    const location = new URL(res.headers()['location'], baseURL);
    expect(location.origin, from).toBe(new URL(baseURL!).origin);
    expect((await request.get(location.href, { maxRedirects: 0 })).status(), from).toBe(200);
    // 빈 게시판은 공개 허브나 홈으로 간다. 목적지가 공개돼 있으면 그 주소로 바로 가야 한다.
    if ((await request.get(to, { maxRedirects: 0 })).status() === 200) expect(location.pathname, from).toBe(to);
  }
  for (const kept of ['/spine/', '/joint/', '/injection/']) expect((await request.get(kept, { maxRedirects: 0 })).status(), kept).toBe(200);
  for (const noSlash of ['/spine', '/joint', '/injection']) {
    const res = await request.get(noSlash, { maxRedirects: 0 });
    expect(res.status(), `${noSlash} → 끝 슬래시`).toBe(301);
    expect(new URL(res.headers()['location'], baseURL).pathname).toBe(`${noSlash}/`);
  }
});

test('게시 검사 — 금지 표현·부작용 구역 없는 진료 상세·예약 게시는 403, 초안은 저장된다', async ({ baseURL }) => {
  const director = await login(baseURL!, 'director1');
  const admin = await login(baseURL!, 'admin');
  const p = (text: string) => `<!-- wp:paragraph -->\n<p>${text}</p>\n<!-- /wp:paragraph -->`;

  const bad = await restPost(director, '/wp/v2/pages', { title: `게시 검사 ${RUN}`, content: p('통증 없이 치료합니다.'), status: 'publish' });
  expect(bad.status, JSON.stringify(bad.body).slice(0, 300)).toBe(403);
  expect(bad.body.code).toBe('aju_publish_blocked');

  const later = await restPost(director, '/wp/v2/pages', { title: `예약 검사 ${RUN}`, content: p('척추관절 전문 병원입니다.'), status: 'future', date: '2099-01-01T00:00:00' });
  expect(later.status, '예약 게시도 같은 검사').toBe(403);

  const faq = `<!-- wp:aju/faq {"items":[{"q":"아픈가요?","a":"통증 없이 치료합니다."}]} /-->`;
  const attr = await restPost(director, '/wp/v2/pages', { title: `속성 검사 ${RUN}`, content: faq, status: 'publish' });
  expect(attr.status, '블록 속성 안 글자도 검사').toBe(403);

  const t2 = `<!-- wp:group {"className":"aju-t2"} -->\n<div class="wp-block-group aju-t2">${p('치료 설명입니다.')}</div>\n<!-- /wp:group -->`;
  const noSide = await restPost(director, '/wp/v2/pages', { title: `부작용 검사 ${RUN}`, content: t2, status: 'publish' });
  expect(noSide.status, '부작용 구역 없는 진료 상세').toBe(403);
  expect(JSON.stringify(noSide.body.data?.problems ?? [])).toContain('부작용 구역');

  const draft = await restPost(director, '/wp/v2/pages', { title: `초안 검사 ${RUN}`, content: p('통증 없이 치료합니다.'), status: 'draft' });
  expect(draft.status, '초안은 저장').toBe(201);
  const publish = await restPost(director, `/wp/v2/pages/${draft.body.id}`, { status: 'publish' });
  expect(publish.status, '그 초안을 게시하려 하면').toBe(403);
  expect((await restDelete(admin, `/wp/v2/pages/${draft.body.id}?force=true`)).status).toBe(200);
});
