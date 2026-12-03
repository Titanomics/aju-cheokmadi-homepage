/**
 * Task 9 — pnpm fixtures 는 로컬 전용(계획: 127.0.0.1 이 아니면 거부). 시험 계정(admin/password)으로 공개 콘텐츠를 만드는 도구라
 * 운영·다른 호스트·localhost 별칭(~/.ssh/config·hosts 재정의 가능)은 모두 거부한다.
 */
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { assertLocalTarget, main } from '../../tools/fixtures';

// main 은 인자 → 프로세스 환경 변수 WP_URL → .env 순으로 읽는다. CI 는 작업 전체에 WP_URL=http://127.0.0.1:9413 을 두므로
// (.github/workflows/ci.yml), .env 판정을 보는 시험은 프로세스 WP_URL 을 비우고 시작한다 — 안 비우면 CI 에서만 로컬 주소로 요청이 나간다(2026-11-23 CI 실측).
afterEach(() => {
  vi.unstubAllEnvs();
});

describe('assertLocalTarget — http://127.0.0.1(:포트) 만', () => {
  it.each([
    ['http://127.0.0.1:9413', 'http://127.0.0.1:9413'],
    ['http://127.0.0.1:9414/', 'http://127.0.0.1:9414'],
    ['http://127.0.0.1', 'http://127.0.0.1'],
  ])('%s 통과', (input, out) => {
    expect(assertLocalTarget(input)).toBe(out);
  });

  it.each([
    'http://localhost:9413',
    'https://127.0.0.1:9413',
    'http://127.0.0.1.nip.io:9413',
    'http://127.0.0.1@www.xn--oy2bo50abofzya69ew4d.com',
    'http://admin:password@127.0.0.1:9413',
    'http://127.0.0.2:9413',
    'http://[::1]:9413',
    'https://www.xn--oy2bo50abofzya69ew4d.com',
    '127.0.0.1:9413',
    'http://127.0.0.1:9413/wp',
    '',
  ])('%s 거부', (input) => {
    expect(() => assertLocalTarget(input)).toThrow('127.0.0.1');
  });
});

/** Task 9 수정 1 — Codex T9-C05(P2): 거부 오류는 받은 주소를 그대로 찍지 않는다(user:pass@ 가림, 스킴·호스트·포트만). */
describe('T9-C05 — 거부 오류·스택에 주소 속 비밀번호 0', () => {
  const SENTINEL = 'T9SENTINELpw7731';
  it.each([
    `http://user:${SENTINEL}@host`,
    `http://admin:${SENTINEL}@127.0.0.1:9413`,
    `http://127.0.0.1:${SENTINEL}@evil.test`,
    `https://admin:${SENTINEL}@www.xn--oy2bo50abofzya69ew4d.com/wp?x=1#y`,
    `http://admin:${SENTINEL}@127.0.0.1:99999`,
    `admin:${SENTINEL}@127.0.0.1:9413`,
    `${SENTINEL}`,
  ])('%s 거부 — 오류·스택에 감시 문자열 없음', (input) => {
    let err: unknown;
    try {
      assertLocalTarget(input);
    } catch (e) {
      err = e;
    }
    expect(err, '거부').toBeInstanceOf(Error);
    const text = `${(err as Error).message}\n${(err as Error).stack ?? ''}`;
    expect(text).toContain('127.0.0.1');
    expect(text).not.toContain(SENTINEL);
  });

  it('주소로 읽히면 스킴·호스트·포트만(사용자 정보 ***@, 경로·쿼리 없음)', () => {
    expect(() => assertLocalTarget(`https://admin:${SENTINEL}@www.xn--oy2bo50abofzya69ew4d.com:8443/wp?x=1`)).toThrow(/받은 값 https:\/\/\*\*\*@www\.xn--oy2bo50abofzya69ew4d\.com:8443\)/);
    expect(() => assertLocalTarget('https://www.xn--oy2bo50abofzya69ew4d.com/wp')).toThrow(/받은 값 https:\/\/www\.xn--oy2bo50abofzya69ew4d\.com\)/);
  });

  it('CLI 인자·.env WP_URL 의 감시 문자열도 출력 0', async () => {
    vi.stubEnv('WP_URL', undefined);
    const cwd = mkdtempSync(join(tmpdir(), 'aju-fixtures-'));
    for (const [argv, env] of [
      [[`http://admin:${SENTINEL}@www.xn--oy2bo50abofzya69ew4d.com`], ''],
      [[], `WP_URL=http://admin:${SENTINEL}@127.0.0.1:9413\n`],
    ] as [string[], string][]) {
      writeFileSync(join(cwd, '.env'), env);
      const fetchImpl = vi.fn();
      const out: string[] = [];
      const code = await main(argv, { cwd, log: (s) => out.push(s), error: (s) => out.push(s), fetchImpl: fetchImpl as unknown as typeof fetch });
      expect(code).toBe(1);
      expect(fetchImpl).not.toHaveBeenCalled();
      expect(out.join('\n')).not.toContain(SENTINEL);
    }
  });
});

describe('CLI main — 로컬이 아니면 요청 없이 1', () => {
  it('인자·.env 의 WP_URL 모두 같은 판정', async () => {
    vi.stubEnv('WP_URL', undefined);
    const cwd = mkdtempSync(join(tmpdir(), 'aju-fixtures-'));
    for (const [argv, env] of [
      [['https://www.xn--oy2bo50abofzya69ew4d.com'], ''],
      [['http://localhost:9413'], ''],
      [[], 'WP_URL=https://www.xn--oy2bo50abofzya69ew4d.com\n'],
    ] as [string[], string][]) {
      writeFileSync(join(cwd, '.env'), env);
      const fetchImpl = vi.fn();
      const out: string[] = [];
      const code = await main(argv, { cwd, log: (s) => out.push(s), error: (s) => out.push(s), fetchImpl: fetchImpl as unknown as typeof fetch });
      expect(code, `${argv.join(' ')} ${env}`).toBe(1);
      expect(fetchImpl).not.toHaveBeenCalled();
      expect(out.join('\n')).toContain('127.0.0.1');
    }
  });

  it('프로세스 환경 변수 WP_URL 도 같은 판정(.env 보다 먼저 — .env 가 로컬이어도 운영 주소면 요청 없이 1)', async () => {
    const cwd = mkdtempSync(join(tmpdir(), 'aju-fixtures-'));
    writeFileSync(join(cwd, '.env'), 'WP_URL=http://127.0.0.1:9413\n');
    vi.stubEnv('WP_URL', 'https://www.xn--oy2bo50abofzya69ew4d.com');
    const fetchImpl = vi.fn();
    const out: string[] = [];
    const code = await main([], { cwd, log: (s) => out.push(s), error: (s) => out.push(s), fetchImpl: fetchImpl as unknown as typeof fetch });
    expect(code).toBe(1);
    expect(fetchImpl).not.toHaveBeenCalled();
    expect(out.join('\n')).toContain('127.0.0.1');
  });
});
