# 외부 상태 확인 (2026-12-03 — 서울케이플란트 2026-12-02 확인표를 이어 씀)

판 번호(워드프레스·Rank Math·PublishPress·Playground·Playwright)는 본보기 저장소가 2026-12-02 에 확인한 값이며 이번에 다시 조회하지 않았다(같은 `package.json`·`pnpm-lock.yaml` 을 쓴다). 이 병원에 대해 2026-12-03 에 직접 확인한 것은 아래 "직접(2026-12-03)" 줄이다.

| 항목 | 값 | 출처 | 확인 |
|---|---|---|---|
| 워드프레스 최신판 | 7.1.5 | https://api.wordpress.org/core/version-check/1.7/ | 본보기 2026-12-02 |
| Rank Math SEO | 1.0.283 (2026-11-25 갱신, tested 7.1.5, PHP ≥ 7.4) | wordpress.org 플러그인 API `seo-by-rank-math` | 본보기 2026-12-02 |
| PublishPress Revisions(`revisionary`) | 4.3.6 (2026-11-25 갱신, tested 7.1.5, PHP ≥ 8.2) | wordpress.org 플러그인 API | 본보기 2026-12-02 |
| `@wp-playground/cli` | 최신 3.1.67 (본보기 고정 3.1.64 — 본보기 판으로 시작) | `npm view` | 본보기 2026-12-02 |
| Playwright · vitest · tsx | 최신 1.65.2 · 5.1.2 · 4.23.15 (본보기 1.65.0 · 5.1.0 · 4.23.15) | `npm view` | 본보기 2026-12-02 |
| 이 PC | Node v24.15.0, pnpm 은 PATH 에 없음 → `corepack pnpm`(package.json 의 `packageManager` 판) | 실행 | 직접(2026-12-03 — Node v24.15.0) |
| 도메인 | 기존 사이트 `www.xn--oy2bo50abofzya69ew4d.com`(평택허리통증.com) — qshop 빌더(CloudFront 응답), 비`www`·`http` 는 301. 등록처·DNS 를 누가 쥐고 있는지는 미확인 | `curl -I` | 직접(2026-12-03) |
| 병원 블로그 RSS | 200, 50건(2025-08-28~2026-08-31), 분류 비수술통증치료 23·척추관절 통증치료 12·공지사항 11·그 밖 4. 허용 분류 36건 중 지금 규칙으로 게시되는 글 4건 | https://rss.blog.naver.com/ajoutntn.xml | 직접(2026-12-03) |
| 네이버 플레이스·예약 | 영업시간(월~금 09~19·토 09~14), 신고 진료과목 6개, 사업자등록번호(예약 `bizNumber`) | `analysis/aju/site-crawl/naver-public-2026-12-03.json` | 직접(2026-12-03) |
| 심평원 비급여 진료비용 정보 | 요양기관기호 41393813, 공개 17건(2026-08 공개·2026-09-03 적용) | `analysis/aju/site-crawl/hira-npay-2026-12-03.json`(Playwright 로 화면 조작) | 직접(2026-12-03) |
| 교차 검증 도구 | codex-cli 0.172.0 | `codex --version` | 직접(2026-12-03) |
| 카페24 뉴매니지드 워드프레스(PHP 8.4 신청·무료 SSL·자동 백업 7일·웹방화벽 예외 불가·`DISABLE_WP_CRON`) | 본보기 runbook 의 2026-11-25~29 확인값 | 본보기 `docs/runbook-cafe24.md` §3-1·§6 | **이번에 다시 읽지 않음** — 운영 설치 계획 때 다시 확인 |
| 의료법 56조 ② 각 호 ↔ 설계서 §6A | "표 1→②2호, 2~14→같은 번호, 15→②1호, 포괄 조항 ②15호" | 본보기 저장소의 Codex 교차 검증(2026-12-02, 국가법령정보센터 현행본 대조라고 보고) | **작성자 직접 원문 대조 못 함**(law.go.kr 본문이 스크립트로 그려져 curl 로 안 읽힘) — 오픈 전 사람 확인 |
| 의료법 57조(사전심의) 대상 여부 · 45조(비급여 고지) 게시 항목 | 미확인 | — | **남음** — 오픈 전 확인(병원 자체 홈페이지의 심의 대상 여부, 제증명 수수료 게시) |
