/**
 * 2026-11-29 — 워드프레스 안 예약 작업(aju-core Jobs): GitHub Actions(column-sync.yml 매시 · consult-retention.yml 매일 03:40) 대신 WP-Cron.
 * - 예약 2개가 등록돼 있다(상담 03:40 KST daily · 칼럼 10:10/22:10 KST twicedaily) — 관리 화면 표에 다음 예정·마지막 실행·결과
 * - 칼럼 미리보기(운영 설정 ajoutntn, 게시 꺼짐): [지금 실행] → 올릴 후보 11건(도구 cli.test 의 같은 사본 결과와 같은 수) · 글 페이지 요청 0
 * - 실제 WP-Cron 경로: 예약을 지금으로 당기고 /wp-cron.php → 칼럼 게시(사본 글 2편, 정형외과 단어 허용) · 다시 돌리면 0(중복 0) · 기록 via = 예약
 * - 수집 판정: RSS 빈 응답·500 이면 "실패"(0건으로 치지 않음)
 * - 칼럼 자동 게시 켜기·끄기(관리 화면) · 직원 알림판 위젯 "자동 작업"(보기만, 설정 화면 403)
 * 네이버 요청은 로컬 전용 dev/mu-plugins/aju-column-fixtures.php 가 사본으로 답한다(실제 네이버 0).
 */
import { expect, test, type Browser, type BrowserContext } from '@playwright/test';
import { login, publicView, restDelete, restGet, restPost, type Actor } from './wp';

test.describe.configure({ mode: 'serial' });

const COLUMNS = 'aju_column_sync';
const kst = (ts: number) => new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Seoul', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(ts * 1000));

let admin: Actor;

async function jobs() {
  const r = await restGet(admin, '/aju-test/v1/jobs');
  expect(r.status, JSON.stringify(r.body)).toBe(200);
  return r.body as { next: Record<string, number | false>; schedule: Record<string, string | false>; status: Record<string, any>; naver: { rss: number; post: number }; cronDisabled: boolean };
}

async function setup(body: Record<string, unknown>) {
  const r = await restPost(admin, '/aju-test/v1/jobs/setup', body);
  expect(r.status, JSON.stringify(r.body)).toBe(200);
}

async function browserLogin(browser: Browser, user: string): Promise<BrowserContext> {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto('/wp-login.php');
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'password');
  await Promise.all([page.waitForURL(/wp-admin/, { timeout: 60_000 }), page.click('#wp-submit')]);
  await page.close();
  return context;
}

/** 관리 화면 [지금 실행] → 알림 문구. */
async function runNow(browser: Browser, button: string): Promise<string> {
  const ctx = await browserLogin(browser, 'admin');
  try {
    const page = await ctx.newPage();
    await page.goto('/wp-admin/options-general.php?page=aju-core-settings');
    await Promise.all([page.waitForEvent('load', { timeout: 200_000 }), page.locator(`#aju-job-run-${button}`).click()]);
    return (await page.locator('#aju-jobs-notice').innerText()).trim();
  } finally {
    await ctx.close();
  }
}

/** 예약을 지금으로 당기고 /wp-cron.php 를 불러 그 작업의 기록이 새로 생길 때까지(다른 요청이 띄운 크론 잠금이면 풀고 다시). */
async function runByCron(baseURL: string, hook: string) {
  const before = (await jobs()).status[hook]?.at ?? 0;
  expect((await restPost(admin, '/aju-test/v1/jobs/due', { hook })).status).toBe(200);
  for (let i = 0; i < 20; i++) {
    await setup({ unlock: true });
    const r = await admin.ctx.get(new URL('/wp-cron.php', baseURL).href, { timeout: 200_000 });
    expect(r.status(), 'wp-cron.php').toBe(200);
    const s = (await jobs()).status[hook];
    if (s?.at && s.at !== before && s.state !== 'running') return s as { state: string; summary: string; via: string };
    await new Promise((done) => setTimeout(done, 1500));
  }
  throw new Error(`${hook} 가 /wp-cron.php 로 돌지 않았다`);
}

test.beforeAll(async ({ baseURL }) => {
  admin = await login(baseURL!, 'admin');
  await setup({ reset: true, config: null, publish: false, fail: null, reschedule: true });
});

test.afterAll(async () => {
  await setup({ reset: true, config: null, publish: false, fail: null, reschedule: true });
});

test('예약 1개 — 칼럼 twicedaily 10:10/22:10 KST · 관리 화면 표에 한 줄(다음 예정)', async ({ browser }) => {
  const j = await jobs();
  expect(j.schedule).toEqual({ [COLUMNS]: 'twicedaily' });
  expect(['10:10', '22:10']).toContain(kst(j.next[COLUMNS] as number));
  expect(j.cronDisabled, '로컬은 WP-Cron 켜짐').toBe(false);
  const ctx = await browserLogin(browser, 'admin');
  const page = await ctx.newPage();
  await page.goto('/wp-admin/options-general.php?page=aju-core-settings');
  await expect(page.locator('#aju-jobs-table tbody tr')).toHaveCount(1);
  await expect(page.locator('#aju-jobs-table tr[data-job="columns"]')).toContainText('칼럼 자동 등록');
  await expect(page.locator('#aju-column-publish')).not.toBeChecked();
  await ctx.close();
});

test('칼럼 미리보기(운영 설정 ajoutntn · 게시 꺼짐) — [지금 실행] → 올릴 후보 34건 · RSS 1회 · 글 페이지 요청 0 · 글 0', async ({ browser }) => {
  const notice = await runNow(browser, 'columns');
  expect(notice).toContain('성공');
  expect(notice).toContain('미리보기(게시 안 함): 올릴 후보 34건');
  expect(notice).toContain('칼럼 자동 게시 꺼짐');
  const j = await jobs();
  expect(j.naver).toEqual({ rss: 1, post: 0 });
  expect(j.status[COLUMNS]).toMatchObject({ state: 'ok', via: 'manual' });
});

test('WP-Cron 경로 — 예약을 지금으로 당기고 /wp-cron.php → 사본 있는 글 게시(사본 없는 글은 실패 기록) · 다시 돌리면 새 글 0 · /columns/ 에 보임', async ({ baseURL }) => {
  test.setTimeout(400_000);
  const sourceIds = ['224102670359', '224113058273'];
  try {
    // 운영의 허용 분류를 그대로 쓰고 한도·대기만 바꾼다. 사본 2편은 서로 다른 분류다.
    await setup({ reset: true, config: { runLimit: 40, runPauseMs: 0 }, publish: true });
    const first = await runByCron(baseURL!, COLUMNS);
    expect(first.via).toBe('cron');
    // 12/4 결정: '정형외과'가 든 제목도 허용해 사본 2편 모두 게시한다. 다른 금지 표현 검사는 유지한다.
    expect(first.summary, first.summary).toContain('새로 올림 2');
    expect(first.summary).toMatch(/실패 [1-9]\d*/);
    expect(first.state, '실패한 글이 있으면 결과 = 실패(화면에 빨리 보이게)').toBe('fail');
    const posts = await restGet(admin, `/wp/v2/posts?per_page=100&context=edit&status=publish,draft,pending`);
    const made = (posts.body as any[]).filter((p) => sourceIds.includes(p.meta?.aju_naver_log_no));
    expect(made.map(p => p.meta.aju_naver_log_no).sort(), '정형외과 제목을 포함한 사본 글 2편').toEqual(sourceIds);
    const list = await publicView(baseURL!, new URL('/columns/', baseURL!).href);
    for (const p of made) {
      expect(list.html).toContain(new URL(p.link).pathname);
      const detail = await publicView(baseURL!, p.link);
      expect(detail.status).toBe(200);
      expect(detail.html, '네이버 사진 주소 직접 연결 0').not.toMatch(/pstatic\.net/);
    }

    const second = await runByCron(baseURL!, COLUMNS);
    expect(second.summary, second.summary).toContain('새로 올림 0');
    expect(second.state, '실패 글은 24시간 안 다시 묻지 않음 → 이번엔 실패 0').toBe('ok');
    const again = await restGet(admin, `/wp/v2/posts?per_page=100&context=edit&status=publish,draft,pending`);
    expect((again.body as any[]).filter((p) => sourceIds.includes(p.meta?.aju_naver_log_no))).toHaveLength(2);
    const next = (await jobs()).next[COLUMNS] as number;
    expect(next, '돈 뒤 다음 예약은 미래(12시간 뒤)').toBeGreaterThan(Date.now() / 1000);
  } finally {
    // 앞쪽 검증이 실패해도 이 시험이 올린 글을 남기지 않는다.
    const left = await restGet(admin, `/wp/v2/posts?per_page=100&context=edit&status=publish,draft,pending`);
    expect(left.status).toBe(200);
    for (const p of (left.body as any[]).filter((p) => sourceIds.includes(p.meta?.aju_naver_log_no))) {
      expect((await restDelete(admin, `/wp/v2/posts/${p.id}?force=true`)).status).toBe(200);
    }
    await setup({ reset: true, config: null, publish: false, reschedule: true });
  }
});

test('수집 판정 — RSS 빈 응답·500 이면 [지금 실행] 결과 "실패"(0건으로 치지 않음) · 화면 표에도 실패', async ({ browser }) => {
  await setup({ fail: 'rss-empty' });
  expect(await runNow(browser, 'columns')).toContain('실패: RSS 항목 0개');
  await setup({ fail: 'rss-500' });
  expect(await runNow(browser, 'columns')).toContain('실패: RSS HTTP 500');
  expect((await jobs()).status[COLUMNS].state).toBe('fail');
  await setup({ fail: null });
});

test('칼럼 자동 게시 켜기·끄기(관리 화면 체크 → 저장)', async ({ browser }) => {
  const ctx = await browserLogin(browser, 'admin');
  try {
    const page = await ctx.newPage();
    await page.goto('/wp-admin/options-general.php?page=aju-core-settings');
    await page.locator('#aju-column-publish').check();
    await Promise.all([page.waitForEvent('load'), page.locator('#aju-column-publish-save').click()]);
    await expect(page.locator('#aju-jobs-notice')).toContainText('칼럼 자동 게시를 켰습니다');
    await expect(page.locator('#aju-column-publish')).toBeChecked();
    await page.locator('#aju-column-publish').uncheck();
    await Promise.all([page.waitForEvent('load'), page.locator('#aju-column-publish-save').click()]);
    await expect(page.locator('#aju-jobs-notice')).toContainText('칼럼 자동 게시를 껐습니다');
    await expect(page.locator('#aju-column-publish')).not.toBeChecked();
  } finally {
    await ctx.close();
  }
});

test('직원 알림판 위젯 "자동 작업" — 두 작업의 마지막 실행·다음 예정이 보이고 [지금 실행]은 없음 · 설정 화면은 403', async ({ browser }) => {
  const ctx = await browserLogin(browser, 'staff1');
  try {
    const page = await ctx.newPage();
    await page.goto('/wp-admin/index.php');
    const widget = page.locator('#aju-jobs-widget');
    await expect(widget.locator('li')).toHaveCount(1);
    await expect(widget).toContainText('칼럼 자동 등록');
    await expect(widget).toContainText('다음');
    // 상자 본문(.inside)에 단추·양식 없음(머리의 옮기기·접기 단추는 워드프레스 알림판 기본)
    await expect(page.locator('#aju_jobs_widget .inside button, #aju_jobs_widget .inside form')).toHaveCount(0);
    const res = await page.goto('/wp-admin/options-general.php?page=aju-core-settings');
    expect(res?.status()).toBe(403);
  } finally {
    await ctx.close();
  }
});
