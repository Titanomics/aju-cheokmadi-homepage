/**
 * `pnpm check:all` — 이 PC 에서 전체 검사를 한 번에(2026-11-29). GitHub Actions 가 결제·지출 한도로 돌지 않아(2026-11-27~) 완료 증거는 이 명령의 결과다.
 * 순서는 예전 CI(.github/workflows/ci.yml)와 같다:
 *   1 단위(vitest) → 2 배포 zip(dev/·tests/ 없음) → 3 KBoard 공식 배포본(sha256) → 4 Playground 기동 → 5 공개 시험 콘텐츠(fixtures)
 *   → 6 PHP 시험(test:php) → 7 E2E(Playwright 전체) → 8 Playground 끄고 새로 기동(e2e 흔적 없는 사이트) → 9 fixtures → 10 크롤러 눈 검증(verify)
 * 한 단계가 실패해도 기다릴 수 있는 다음 단계는 계속 돌리고(서버가 안 뜨면 서버 단계는 건너뜀), 끝에 단계별 표와 종료 코드 하나(전부 통과 = 0, 아니면 1).
 * 포트: AJU_CHECK_PORT(기본 9413). 이미 떠 있는 서버는 쓰지 않는다(시험 흔적이 섞임) — 그 포트가 쓰이고 있으면 실패로 멈춘다.
 * AJU_PG_WORKERS 가 없으면 4(consult.spec 동시 묶음 전제 — ci.yml 과 같은 값). 운영 사이트에는 접속하지 않는다(대상은 127.0.0.1 만).
 */
import { spawn } from 'node:child_process';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { ROOT, startPlayground } from '../dev/start';

export interface StepResult {
  name: string;
  ok: boolean | null; // null = 건너뜀
  seconds: number;
  note?: string;
}

export function summarizeSteps(steps: StepResult[]): { text: string; exitCode: number } {
  const lines = ['', '── pnpm check:all 결과 ──'];
  for (const s of steps) {
    const mark = s.ok === null ? '– 건너뜀' : s.ok ? '✓ 통과' : '✗ 실패';
    lines.push(`${mark}  ${s.name} (${s.seconds.toFixed(0)}초)${s.note ? ` — ${s.note}` : ''}`);
  }
  const failed = steps.filter((s) => s.ok !== true);
  const ok = steps.length > 0 && failed.length === 0;
  lines.push(ok ? `전부 통과 — ${steps.length}단계, 종료 코드 0` : `실패·건너뜀 ${failed.length}단계 — 종료 코드 1`);
  return { text: lines.join('\n'), exitCode: ok ? 0 : 1 };
}

/**
 * 하위 단계를 돌릴 pnpm 명령 — [실행 파일, 앞에 붙일 인자]. pnpm 스크립트 안에서는 npm_execpath 가 지금 실행 중인 pnpm 이다
 * (pnpm 12 = pnpm-native.exe 같은 실행 파일, 예전 판 = pnpm.cjs). 실행 파일이면 그대로, .js 면 `node <그 경로>` 로, 없으면 PATH 의 pnpm.
 * `corepack pnpm check:all` 처럼 pnpm 이 PATH 에 없는 PC 에서도 하위 단계가 돈다.
 */
export function pnpmCommand(env: NodeJS.ProcessEnv, node: string = process.execPath): [string, string[]] {
  const exec = env.npm_execpath?.trim() ?? '';
  if (!/(^|[\\/])pnpm[^\\/]*$/i.test(exec)) return ['pnpm', []];
  return /\.[cm]?js$/i.test(exec) ? [node, [exec]] : [exec, []];
}

/** shell 로 실행할 때(Windows) 공백이 든 경로를 한 인자로 지키게 따옴표로 감싼다. */
export const shellQuote = (arg: string): string => (/[\s&()^]/.test(arg) && !/^".*"$/.test(arg) ? `"${arg}"` : arg);

function run(cmd: string, args: string[], env: NodeJS.ProcessEnv): Promise<number> {
  return new Promise((done) => {
    const shell = process.platform === 'win32';
    const child = spawn(shell ? shellQuote(cmd) : cmd, shell ? args.map(shellQuote) : args, { cwd: ROOT, env, stdio: 'inherit', shell });
    child.once('exit', (code) => done(code ?? 1));
    child.once('error', () => done(1));
  });
}

async function main(): Promise<number> {
  const port = Number(process.env.AJU_CHECK_PORT ?? 9413);
  if (!Number.isInteger(port) || port <= 0) throw new Error('AJU_CHECK_PORT 는 포트 번호여야 한다.');
  const url = `http://127.0.0.1:${port}`;
  const env: NodeJS.ProcessEnv = { ...process.env, WP_URL: url, AJU_PG_WORKERS: process.env.AJU_PG_WORKERS?.trim() || '4' };
  process.env.AJU_PG_WORKERS = env.AJU_PG_WORKERS;
  const steps: StepResult[] = [];
  const step = async (name: string, fn: () => Promise<boolean>, note?: () => string | undefined) => {
    const t = Date.now();
    console.log(`\n▶ ${name}`);
    let ok = false;
    try {
      ok = await fn();
    } catch (e) {
      console.error(e instanceof Error ? e.message : e);
    }
    steps.push({ name, ok, seconds: (Date.now() - t) / 1000, note: note?.() });
    return ok;
  };
  const skip = (name: string, note: string) => steps.push({ name, ok: null, seconds: 0, note });
  // pnpm 이 PATH 에 없는 PC(`corepack pnpm check:all` 로 실행)에서도 돌게, 지금 이 스크립트를 실행한 pnpm(npm_execpath)을 그대로 쓴다.
  const pnpm = (...args: string[]) => async () => {
    const [cmd, pre] = pnpmCommand(process.env);
    return (await run(cmd, [...pre, ...args], env)) === 0;
  };

  await step('단위 시험(pnpm test)', pnpm('test'));
  await step('배포 zip(pnpm build-zip)', pnpm('build-zip'));

  let server: { stop(): Promise<void> } | null = null;
  const up = await step(`Playground 기동(${url})`, async () => {
    server = await startPlayground({ port });
    return true;
  });
  if (up) {
    await step('공개 시험 콘텐츠(pnpm fixtures)', pnpm('fixtures'));
    await step('PHP 시험(pnpm test:php)', pnpm('test:php'));
    await step('E2E 전체(pnpm e2e)', pnpm('e2e'));
    await step('Playground 끄기', async () => (await server!.stop(), (server = null), true));
    const fresh = await step('검증용 Playground 새로 기동(e2e 흔적 없음)', async () => {
      server = await startPlayground({ port });
      return true;
    });
    if (fresh) {
      await step('공개 시험 콘텐츠(검증용 사이트)', pnpm('fixtures'));
      await step('크롤러 눈 검증(pnpm verify)', pnpm('verify', url));
    } else {
      for (const n of ['공개 시험 콘텐츠(검증용 사이트)', '크롤러 눈 검증(pnpm verify)']) skip(n, '검증용 서버가 뜨지 않음');
    }
    if (server) await (server as { stop(): Promise<void> }).stop();
  } else {
    for (const n of ['공개 시험 콘텐츠(pnpm fixtures)', 'PHP 시험(pnpm test:php)', 'E2E 전체(pnpm e2e)', '크롤러 눈 검증(pnpm verify)']) skip(n, '서버가 뜨지 않음');
  }
  const { text, exitCode } = summarizeSteps(steps);
  console.log(text);
  return exitCode;
}

if (process.argv[1] && fileURLToPath(import.meta.url) === resolve(process.argv[1])) {
  main()
    .then((code) => {
      process.exitCode = code;
    })
    .catch((e) => {
      console.error(e instanceof Error ? e.message : e);
      process.exitCode = 1;
    });
}
