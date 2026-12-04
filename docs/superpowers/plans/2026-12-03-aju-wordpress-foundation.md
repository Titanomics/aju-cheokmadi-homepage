# 아주척마디의원 워드프레스 기반 구현 계획

**Goal:** 서울케이플란트 저장소(커밋 `94fbb18`)의 검증된 구조를 가져와 아주척마디의원용 테마·플러그인·도구·원고로 바꾸고, 로컬 워드프레스에서 `pnpm check:all` 종료 0(의료광고 검사·다른 병원 이름 0건 포함)까지 통과시킨다.

**Architecture:** 워드프레스 + 부모 테마 Twenty Twenty-Five 위에 자식 테마 `aju`(디자인·블록 패턴 T1~T6)와 자체 플러그인 `aju-core`(진료시간·구조화 데이터·페이지 메타·권한·주소·301·robots/llms·상담 바로가기·비급여·칼럼 예약 작업·게시 차단)를 얹는다. SEO 는 Rank Math, 원장 승인은 PublishPress Revisions. 원고 시드·검증·배포 묶음은 같은 저장소의 TypeScript 도구. 자동 작업은 워드프레스 안 예약 작업, 완료 증거는 로컬 전체 검사. 로컬은 WordPress Playground CLI.

**Tech Stack:** 서울케이플란트 `package.json` 그대로 — Node ≥22.12 · pnpm · TypeScript(tsx) · vitest · Playwright · `@wp-playground/cli` · Rank Math SEO · PublishPress Revisions.

**Spec:** `docs/superpowers/specs/2026-12-03-aju-geo-multipage-design.md`. 근거: `analysis/aju/content/{hospital-plan,site-survey,photo-inventory,hospital-questions}.md`, `analysis/aju/site-crawl/`.

**범위:** 설계서 §10 의 0·1·2단계(로컬에서 되는 것 전부 — 진료 상세 14쪽 초안 포함). **범위 밖:** 3단계 오픈(카페24·DNS)·4단계 측정·2차 페이지.

## Global Constraints

- 본보기 저장소(`Titanomics/seoul-kplant-homepage` 커밋 `94fbb186748393f11d4ecec756d2818e7f6dde16`, `Titanomics/samsung-iwell-homepage`)는 **읽기만**. push·PR 하지 않는다.
- 이 저장소: `Titanomics/aju-cheokmadi-homepage`(비공개). Task 단위로 커밋하고 `main` 에 push. 원본 zip·푼 원본·`.env`·`reports/`·`dist/` 는 git 밖.
- 운영 배포·카페24·공개 미리보기 게시·결제·API 키 사용은 하지 않는다.
- 이름: 테마 폴더 `aju`, 플러그인 폴더 `aju-core`, PHP 네임스페이스 `Aju\Core`, 옵션·메타·훅 접두사 `aju_`, 블록 네임스페이스 `aju/`, 역할 `aju_staff`·`aju_director`·`aju_columnbot`, 배포 zip `dist/aju-theme.zip`·`dist/aju-core.zip`, 로컬 주소 `http://127.0.0.1:9413`(삼성아이웰 9411·서울케이플란트 9412 와 겹치지 않게).
- 병원 기본 정보(출처 조사 §1): 이름 `아주척마디의원` · 대표자 `박광호` · 주소 `경기도 평택시 평남로 941, 우성메디피아 5층 (501·502호)` · 전화 `031-615-4555` · 팩스 `070-7585-4555` · 좌표 `37.004631, 127.10408028` · 네이버 예약 `https://m.booking.naver.com/booking/13/bizes/1365083` · 플레이스 `https://m.place.naver.com/hospital/1534037273` · 블로그 `https://blog.naver.com/ajoutntn` · 인스타그램 `https://www.instagram.com/ajouchuck_clinic` · 대표 주소 `https://www.xn--oy2bo50abofzya69ew4d.com`. 사업자등록번호 `794-94-01758`(네이버 예약 공개 값) · 신고 진료과목 `응급의학과, 가정의학과, 마취통증의학과, 신경외과, 재활의학과, 정형외과`("진료과목" 줄에만). 우편번호·카카오톡 채널·유튜브는 **빈 값**(빈 값이면 화면·구조화 데이터에 내지 않는다).
- 진료시간(조사 §1, `Asia/Seoul`): 월~금 09:00~13:00·14:00~19:00 / 토 09:00~14:00(점심 없이) / 일요일·공휴일·대체공휴일 휴진.
- 1차 허브 6개: `/about/` `/guide/` `/spine/` `/joint/` `/injection/` `/health/`. 게시판형 `/notices/`·`/columns/`. 상담 안내 `/consult/`. 의료진 `/about/doctors/park-kwangho/`. 전체 목록은 설계서 §4.
- **다른 병원 이름 금지 문자열(공개 화면·소스 파일·배포 zip 모두 0건)**: 서울케이플란트 `tools/ad-rules/leak.ts` 의 목록 + `서울케이플란트` `케이플란트` `kplant` `Kplant` `KPLANT` `seoulkplant` `seoulkdent` `강인식` `손지현` `김혜린` `김한영` `계양` `작전동` `작전역` `032-542` `임플란트` `치아교정` `치과` `Dentist`. 예외: `docs/`·`analysis/` 의 출처 표기와 금지 목록을 담은 파일 자신(`tools/ad-rules/leak.ts`·`tests/fixtures/leak/`).
- **의료광고 금지 표현(설계서 §6A)**: 원고·공개 화면·메타·JSON-LD·llms.txt·테마 패턴 기본 문구에서 0건.
- **확정 외부 값**(이 밖의 외부 링크·ID 가 공개 화면·JSON-LD 에 나오면 실패): 네이버 예약 `1365083` · 플레이스 `1534037273` · 블로그 `ajoutntn` · 인스타그램 `ajouchuck_clinic` · 전화 `031-615-4555`. 정본 `tools/ad-rules/identity.json`.
- 사진: `materials/web/approved.json` 에 있는 파일만 테마 `assets/img/` 에 넣는다(해시 대조 시험).
- 원고의 사실 원천: 기획안·조사에 근거가 있는 것만. 일반 의학 설명은 초안으로 넣고 `docs/manuscript-review-notes.md` 에 원장 확인 목록으로 남긴다.
- 팀 규칙: 키·토큰 평문 금지 · 완료는 명령 결과로만 보고 · Codex 교차 검증(설계 뒤 1회, 구현 중간 1회, 끝 1회).

## Review Focus

1. **다른 병원 이름·값 유출** — 복사해 온 파일의 `kplant`·치과 낱말·치과 외부 ID 가 소스·zip·공개 화면에 0건 → Task 1·10.
2. **진료과 표방** — "정형외과·신경외과·통증의학과"가 병원 소개로 나오지 않고, 약력의 고유 이름 4개만 통과 → Task 2.
3. **전문의 표기** — `응급의학과 전문의` 통과, `척추관절 전문`·`전문병원`·`전문가` 차단(과정 이름 "근골격초음파전문가 과정" 예외) → Task 2.
4. **진료시간** — 평일 점심 13~14시, 토요일 점심 없음 14시 마감, 공휴일 휴진, KST 자정 → Task 3.
5. **옛 주소** — `/egffq3z1` 등 7개와 `/blog/…` 가 301, `/spine`·`/joint`·`/injection` 은 301 이 아니라 200(새 허브) → Task 4·7.
6. **부작용 구역 강제·게시 차단** — 가져온 시험이 통증 의원 문장으로도 통과 → Task 2·8.
7. **칼럼** — 허용 분류 글은 바로 게시, "정형외과" 제목 글은 생성 0·기록 1 → Task 9.
8. **구조화 데이터** — `MedicalClinic`, `medicalSpecialty` 없음, 사업자번호·우편번호 빈 값이 화면에 빈 줄로 안 나옴 → Task 5.

## File Structure

서울케이플란트와 같다(`kplant` → `aju`). 병원별로 새로 쓰는 파일:

```
analysis/aju/…                              조사·기획안·사진·질문
materials/web/{doctors,interior,equipment,logo}/ · approved.json
content/sitemap.json · content/pages/*.md(생성물) · content/rendered.json(생성물) · content/legal/privacy.md
tools/manuscripts/clinic-data.mjs           원고의 사실 원천(사실 쪽 + 진료 상세 14쪽)
wp-content/plugins/aju-core/config/{clinic,hours,fees}.php · redirects.csv · column-sync.json · ad-rules.json
wp-content/themes/aju/assets/img/…          approved.json 의 사진만
tests/e2e/aju.spec.ts                       이 병원 화면 시험
docs/{runbook-cafe24,manuscript-review-notes,ported-tests}.md
```

---

### Task 0: 자료 정리·조사·설계·저장소 (완료 조건: 원격 저장소에 문서 push)

- [x] docx → `analysis/aju/content/hospital-plan.md`, 사진 분류 `photo-inventory.md`, 웹용 사본·허용 목록, 기존 사이트 조사 `site-survey.md`·증거, 병원 질문 `hospital-questions.md`
- [x] 설계서·이 계획
- [x] Codex 교차 검증 → 지적 반영 → 설계서 §13 기록
- [ ] `gh repo create Titanomics/aju-cheokmadi-homepage --private` → push → 대표 중간 보고

### Task 1: 뼈대 가져오기·이름 바꾸기·금지 문자열·관문·로컬 기동

**Files:** 본보기 `94fbb18` 에서 복사 — `package.json` `pnpm-lock.yaml` `pnpm-workspace.yaml` `vitest.config.ts` `playwright.config.ts` `.env.example` `.gitattributes` `.claude/gates.json` `dev/` `wp-content/` `tools/` `tests/` `content/legal/privacy.md` `docs/runbook-cafe24.md` `docs/external-check-2026-12.md`. **가져오지 않음**: `analysis/` `materials/` `content/pages/` `content/rendered.json` `content/sitemap.json`(새로 씀) 테마 `assets/img/` 의 사진 전부, 칼럼 견본(`tools/column-sync/tests/fixtures/*` — 이 병원 블로그로 새로 받음), `docs/` 의 나머지.

- [ ] **Step 1:** 복사 → 파일·폴더 이름과 내용의 `kplant-core`→`aju-core`, `Kplant\`→`Aju\`, `kplant_`→`aju_`, `kplant/`→`aju/`, `kplant-`→`aju-`, `KPLANT_`→`AJU_`, 남은 `kplant`→`aju`, 포트 9412→9413.
- [ ] **Step 2:** `tools/ad-rules/leak.ts` 금지 목록에 Global Constraints 의 치과·서울케이플란트 문자열을 더하고 `tests/fixtures/leak/sample.txt` 에 견본을 넣는다. `tools/ad-rules/identity.json` 을 이 병원 값으로.
- [ ] **Step 3:** `pnpm install` → `pnpm test tests/unit/leak.test.ts` 가 **FAIL**(치과 낱말 수백 건)인 것을 확인 — 이 목록이 Task 2~9 의 할 일 목록이다.
- [ ] **Step 4:** `.claude/gates.json`·`tools/gate-target.mjs` 를 `aju-(theme|core)` zip·포트 9413·대표 주소로. `pnpm test tests/unit/gates.test.ts tests/unit/gate-target.test.ts` PASS.
- [ ] **Step 5:** Commit `chore: 서울케이플란트 뼈대 가져오기·이름 바꾸기·관문`

### Task 2: 의료광고 규칙 — 통증 의원판

**Files:** `aju-core/config/ad-rules.json`, `tests/fixtures/ad-rules/cases.json`(+ 플러그인 시험 사본), `tests/unit/ad-rules.test.ts`, `aju-core/tests/ad-rules.test.php`

- [ ] **Step 1: 실패하는 시험**(cases.json — TS·PHP 가 같이 읽는다)
  - 걸려야 함: `척추관절 전문병원` · `비수술치료 전문` · `척추관절 치료를 전문으로 하는 의원` · `통증 전문가` · `평택 정형외과` · `비전동 통증의학과` · `신경외과 진료` · `대학병원급 첨단 의료장비` · `첨단장비를 사용하여` · `불필요한 과잉진료는 없습니다` · `안전하고 치료효과가 뛰어납니다` · `인체에 안전한 주사약제` 의 `안전한 주사` · `부작용이 적어 안정성이 매우 높음` · `손상된 조직을 재생시키고` · `DNA 재생주사` · `풍부한 노하우` · `10,000례 이상` · `이벤트` · `무료 주차` · `치료 후기` · `통증을 완전히 없애` · `완치` · `부작용이 없습니다`
  - 안 걸려야 함: `응급의학과 전문의` · `응급의학과 전문의 박광호 원장` · `前 평택코끼리마취통증의학과 진료원장` · `시리악스 정형외과연구회 회원` · `대한척추신경외과학회 회원` · `대한신경외과학회 통증유발점주사(TPI) 과정 이수` · `대한근골격초음파학회 근골격초음파전문가 과정 이수` · `치료` · `의료진` · `재료` · `진료` · `부작용이 없다고 할 수 없습니다` · `통증이 없지는 않습니다` · `부기와 통증은 2~3일째 최고조에 이를 수 있습니다` · `수술이 필요한지 먼저 확인합니다` · `재활 운동`(재생 아님) · `손상된 조직의 회복을 돕기 위한 주사치료`
- [ ] **Step 2:** `pnpm test tests/unit/ad-rules.test.ts` FAIL
- [ ] **Step 3:** `ad-rules.json` 수정 — 전문의 과목은 금지어 `과 전문의`(예외 `응급의학과 전문의`)로 막는다(검사기는 규칙 파일만 읽는다 — 교차 검증 1차), 진료과 금지어 + 약력 구절 예외, `재생주사`·`재생 주사`·`재생시키`, `첨단`, `과잉진료`, `례 이상`, 치과 전용 항목 삭제.
- [ ] **Step 4:** `pnpm test tests/unit/ad-rules.test.ts` PASS. PHP 쪽은 Task 10 의 전체 검사에서 같은 cases 로 확인.
- [ ] **Step 5:** Commit `feat(ad-rules): 통증 의원 의료광고 금지 규칙(진료과 표방·전문병원·재생 표현)`

### Task 3: 병원 설정·진료시간·비급여

**Files:** `aju-core/config/clinic.php`·`hours.php`·`fees.php`·`column-sync.json`, 진료시간 시험(`tests/hours-*.test.php` — 치과 값 시험 `hours-dental.test.php` 를 `hours-aju.test.php` 로), `tests/e2e/hours.spec.ts`

- [ ] **Step 1: 실패하는 시험:** 2026-12-07(월) → `[09:00–13:00, 14:00–19:00]` / 12-12(토) → `[09:00–14:00]` 한 세션 / 12-13(일) → 휴진 `정기 휴진(일요일)` / 12-25(금) → `공휴일 휴진` / `today(UTC 2026-12-07 15:30)` → 12-08 / 표 HTML 에 `월~금`·`19:00`·`점심시간 13:00~14:00`·`일요일·공휴일 휴진` / 상단 바 `오늘 진료 09:00~19:00`(야간 문구 없음).
- [ ] **Step 2:** `clinic.php`(Global Constraints 값, `medicalSpecialty` 빈 값, `businessNumber`·`postalCode` 빈 값), `hours.php`, `fees.php`(기존 사이트 39항목 + 심평원 공개 값 대조 반영 = 42항목·기준일 2026-09-03·분류 5개, "무료"는 금액 0), `column-sync.json`(`ajoutntn`, 허용 분류 3개).
- [ ] **Step 3:** Commit `feat(config): 아주척마디의원 기본 정보·진료시간·비급여 39항목`

### Task 4: 사이트맵·허브·메뉴·주소·301 (1차 32주소 — 홈 1·고정 페이지 28·상담 1·게시판 2)

**Files:** `content/sitemap.json`, `aju-core/config/redirects.csv`, `src/Nav.php`·`Routes.php`·`Redirects.php`(허브 목록·게시판 소속), `tests/unit/redirects-csv.test.ts`, `aju-core/tests/{nav,routes,redirects}.test.php`

- [ ] **Step 1:** `sitemap.json` — 설계서 §4 의 phase 1 고정 페이지 28개(허브 6·사실 쪽 7·진료 14·가이드 1 — 여기에 `/consult/`·`/notices/`·`/columns/`·홈을 더하면 32주소) + phase 2 5개, `kind`(hub·clinic·entity·info·guide), `legacy`.
- [ ] **Step 2:** `redirects.csv` — `/profile`→`/about/doctors/park-kwangho/`, `/egffq3z1`→`/injection/c-arm-nerve-block/`, `/2fw4zvhl`→`/injection/manual-therapy/`, `/70vjeqoe`→`/about/equipment/`, `/9vwds7us`→`/guide/fees/`, `/15d4k7lc`→`/guide/hours/`, `/blog`·`/blog/블로그`·견본 글 9개→`/columns/`, `/price`→`/guide/fees/`, `/location`→`/guide/hours/`, `/news`→`/notices/`. 시험: 각 행 301 + 도착 쪽 제목, `/spine/`·`/joint/`·`/injection/` 은 200.
- [ ] **Step 3:** Commit `feat(nav): 사이트맵 32주소·허브 6개·옛 주소 301`

### Task 5: 구조화 데이터 — MedicalClinic·Person

**Files:** `aju-core/src/Schema/Graph.php`, `tests/schema.test.php`, `tests/e2e/schema.spec.ts`

- [ ] **Step 1: 실패하는 시험:** 홈 `@graph` 에 `@type` `MedicalClinic`(이름·주소·좌표·전화·팩스·`openingHoursSpecification` 월~금 2세션·토 1세션), `medicalSpecialty`·`priceRange`·`aggregateRating`·`award` 없음, `sameAs` = 확정값 4개. 원장 쪽 `Person`(`jobTitle` 대표원장, `hasCredential` 응급의학과 전문의, `worksFor`). 진료 상세 `MedicalWebPage.reviewedBy` = 박광호.
- [ ] **Step 2:** 구현 → PASS
- [ ] **Step 3:** Commit `feat(schema): MedicalClinic·원장 Person`

### Task 6: 테마 — 색·로고·홈·패턴·사진

**Files:** `themes/aju/theme.json`·`assets/css/site.css`(색 토큰), `assets/img/**`(approved 만), `assets/img/brand/logo.svg`·`og.png`, `patterns/home-*.php`·`entity-*.php`, `inc/class-blocks.php`(홈 고민 6칸·클리닉 카드·둘러보기·장비 카드), `parts/*.html`

- [ ] **Step 1:** 색 남색 `#142C52`·청록 `#288491`. 로고 SVG(심벌 도형 + 글자). 복사해 온 이미지 0, approved 22파일(사진·로고 21 + 공유 그림 1) 중 쓰는 것만 복사 → `tests/unit/leak.test.ts` 의 해시 대조 PASS.
- [ ] **Step 2:** 홈(T1): 히어로 문구·고민 6칸·철학 3가지·의료진 1명·클리닉 카드 3·둘러보기·오시는 길. 문구는 §6A 검사 통과(`tests/unit/templates-copy.test.ts`).
- [ ] **Step 3:** Commit `feat(theme): 아주척마디의원 색·로고·홈·사진`

### Task 7: robots·llms·사이트맵·처리방침·시드 값

**Files:** `aju-core/config/robots.txt`, `src/Crawl.php`, `content/legal/privacy.md`, `dev/mu-plugins/aju-dev-seed.php`, `tools/setup-site.ts`·`fixtures.ts`

- [ ] **Step 1:** llms.txt 병원 요약(진료과 이름 없이)·진료시간·페이지 목록. 처리방침: 상호·보호책임자(대표자)·수탁사 카페24, 받는 개인정보 없음.
- [ ] **Step 2:** 로컬 시드(시험 콘텐츠)의 치과·소아과 흔적을 이 병원 값으로.
- [ ] **Step 3:** Commit `feat(crawl): robots·llms·처리방침·로컬 시드`

### Task 8: 원고 — 사실 쪽 + 진료 상세 14쪽

**Files:** `tools/manuscripts/clinic-data.mjs`·`build.mjs`, 생성물 `content/pages/*.md`·`content/rendered.json`, `docs/manuscript-review-notes.md`

- [ ] **Step 1:** 사실 쪽: 병원소개(진료 철학 3가지·인사말), 의료진(약력 전부 — 출처 `/profile`), 장비 14종 표, 둘러보기 10장, 진료시간·오시는 길·주차, 비급여, 상담 안내, 허브 6개 소개 글.
- [ ] **Step 2:** 진료 상세 14쪽(척추 4·관절 5·비수술 5): 구역마다 근거를 적는다(`기획안 9장 C` 등). 원문에 없는 과정·부작용·관리·보험은 일반 사실 초안 + 검토 메모. 모든 쪽에 `부작용과 주의사항` 80자 이상, FAQ 3~5.
- [ ] **Step 3:** `pnpm manuscripts` — 금지 표현·부작용 구역 검사를 통과해야 생성된다. 통과할 때까지 문장을 고친다.
- [ ] **Step 4:** Commit `content: 사실 쪽·진료 상세 14쪽 초안(의료광고 검사 통과)`

### Task 9: 칼럼 — 병원 블로그 연결

**Files:** `aju-core/config/column-sync.json`, `tools/column-sync/tests/fixtures/*`(이 병원 블로그 RSS·글 2건으로 새로 받음)·`golden.json`, `aju-core/tests/columns-*.test.php`

- [ ] **Step 1:** 견본 받기: `rss.blog.naver.com/ajoutntn.xml` 과 허용 분류 글 2건(금지어 없는 글 1, 제목에 "정형외과"가 든 글 1). `pnpm column-sync:golden` 으로 기대값 다시 만들기.
- [ ] **Step 2:** 시험: 허용 분류 글 → 바로 게시, 금지어 글 → 생성 0·기록 1(걸린 낱말 표시), 공지 분류 → 대상 아님.
- [ ] **Step 3:** Commit `feat(columns): 병원 블로그(ajoutntn) 연결·금지어 글 건너뛰기`

### Task 10: 시험 기대값 옮기기·전체 검사·교차 검증

**Files:** `tests/unit/*`·`tests/e2e/*`·`aju-core/tests/*`·`tools/*/tests/*`(치과 기대값 → 이 병원 값), `tests/e2e/aju.spec.ts`(kplant.spec 대체), `docs/ported-tests.md`, `docs/runbook-cafe24.md`, `README.md`

- [ ] **Step 1:** `pnpm test`(단위) PASS — leak 0건 포함.
- [ ] **Step 2:** `pnpm check:all` 을 돌려 단계별로 실패를 고친다(PHP 시험 → e2e → verify). 병원 고유라 뜻이 없어진 시험은 지우고 `docs/ported-tests.md` 에 파일·이유를 적는다. **시험을 통과시키려고 검사를 약하게 만들지 않는다.**
- [ ] **Step 3:** Codex 교차 검증(중간) → 반영 → `pnpm check:all` 종료 0.
- [ ] **Step 4:** `pnpm dev` 로 로컬 미리보기, `node tools/shot.mjs reports` 화면 캡처(reports/ 는 git 밖).
- [ ] **Step 5:** Codex 교차 검증(끝) → 반영 → 설계서 §13 기록 → Commit·push → 대표 최종 보고.

## 자체 점검 (작성자)

- 설계서 §4 의 주소 32개(홈 포함 — 교차 검증 뒤 T3 가이드 `guide/first-visit` 1쪽을 더함)가 Task 4·6·7·8 에 모두 있다(홈 1 — Task 6 · 허브 6 · 사실 쪽 6 + 처리방침 1 — Task 7·8 · 진료 14 · 처음 오시는 분 1 · 상담 1 · 게시판 2 = 32).
- 설계서 §6A 의 이 병원 고유 규칙(진료과 표방·전문의 1개·재생)이 Task 2 시험 문장에 있다.
- 병원 질문은 Q3(심평원에 없는 비급여 25항목) 하나만 남았다 — 기본값이 Task 3 에 있다.
- 운영 쓰기·결제가 필요한 단계는 없다.
