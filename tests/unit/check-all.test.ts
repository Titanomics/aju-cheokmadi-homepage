// 2026-11-29 — `pnpm check:all` 결과 표·종료 코드(GitHub CI 대신 로컬 전체 검사가 완료 증거).
import { describe, expect, it } from 'vitest';
import { pnpmCommand, shellQuote, summarizeSteps } from '../../tools/check-all';

describe('check:all 집계', () => {
  it('전부 통과 → 0', () => {
    const r = summarizeSteps([{ name: 'a', ok: true, seconds: 1 }, { name: 'b', ok: true, seconds: 2 }]);
    expect(r.exitCode).toBe(0);
    expect(r.text).toContain('전부 통과 — 2단계, 종료 코드 0');
  });
  it('하나라도 실패·건너뜀 → 1', () => {
    expect(summarizeSteps([{ name: 'a', ok: true, seconds: 1 }, { name: 'b', ok: false, seconds: 2 }]).exitCode).toBe(1);
    expect(summarizeSteps([{ name: 'a', ok: true, seconds: 1 }, { name: 'b', ok: null, seconds: 0, note: '서버가 뜨지 않음' }]).exitCode).toBe(1);
  });
  it('단계가 없으면 1', () => {
    expect(summarizeSteps([]).exitCode).toBe(1);
  });
});

describe('check:all 하위 단계의 pnpm — PATH 에 pnpm 이 없어도(corepack pnpm check:all) 돈다', () => {
  it('npm_execpath 가 pnpm 실행 파일이면 그 파일을 그대로', () => {
    const exe = 'C:\\Users\\x\\AppData\\Local\\node\\corepack\\v1\\pnpm\\12.14.0\\pnpm-native.exe';
    expect(pnpmCommand({ npm_execpath: exe })).toEqual([exe, []]);
    expect(pnpmCommand({ npm_execpath: '/usr/local/bin/pnpm' })).toEqual(['/usr/local/bin/pnpm', []]);
  });
  it('npm_execpath 가 pnpm.cjs 면 node 로 실행', () => {
    expect(pnpmCommand({ npm_execpath: '/opt/corepack/pnpm/dist/pnpm.cjs' }, '/usr/bin/node')).toEqual(['/usr/bin/node', ['/opt/corepack/pnpm/dist/pnpm.cjs']]);
  });
  it('npm_execpath 가 없거나 pnpm 이 아니면(npm·yarn) PATH 의 pnpm', () => {
    expect(pnpmCommand({})).toEqual(['pnpm', []]);
    expect(pnpmCommand({ npm_execpath: '/usr/lib/node_modules/npm/bin/npm-cli.js' })).toEqual(['pnpm', []]);
  });
  it('shellQuote — 공백이 든 경로만 따옴표, 이미 감싼 것·보통 인자는 그대로', () => {
    expect(shellQuote('C:\\Program Files\\nodejs\\node.exe')).toBe('"C:\\Program Files\\nodejs\\node.exe"');
    expect(shellQuote('"C:\\Program Files\\x"')).toBe('"C:\\Program Files\\x"');
    expect(shellQuote('test:php')).toBe('test:php');
    expect(shellQuote('http://127.0.0.1:9413')).toBe('http://127.0.0.1:9413');
  });
});
