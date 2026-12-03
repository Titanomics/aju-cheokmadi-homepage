# 가져온 시험 가운데 바꾸거나 지운 것 (2026-12-03)

본보기 저장소(서울케이플란트 `94fbb18`)의 시험을 그대로 가져와, 이 병원 값으로 **기대값만** 바꿨다. 검사 자체를 약하게 만든 곳은 없다.

## 지운 것

| 무엇 | 이유 | 같은 동작을 보는 새 시험 |
|---|---|---|
| `aju-core/tests/hours-dental.test.php`(야간진료 화·목 20:30) | 이 병원은 야간진료가 없다 | `hours-aju.test.php` — 평일 09~19·토 09~14·일·공휴일 휴진·KST 자정·구조화 데이터 주간 명세 11항목 |
| `tools/seed-pages/tests/render.test.ts` 의 "손지현·김혜린 원장 원고" | 원장이 1명 | 같은 파일 "박광호 대표원장 원고"(수련·경력·학회·이수 묶음) |
| 칼럼 견본 `seoulkdent-rss.xml`·글 2편 | 다른 병원 블로그 | 이 병원 블로그 `ajoutntn-rss.xml`(50건)·글 2편(금지어 없는 글 224102670359, 제목에 "정형외과"가 든 글 224113058273) — `golden.json` 다시 만듦 |
| `tests/unit/redirects-csv.test.ts` 의 `/sub/….php` 30개 대조 | 옛 사이트 주소 체계가 다르다(qshop) | 같은 파일 — 옛 사이트맵 21주소 = 그대로 쓰는 4 + 표 17, 짧은 주소 3 |

## 기대값을 바꾼 것(대표적인 것)

- 허브 9개 → 6개(`about`·`guide`·`spine`·`joint`·`injection`·`health`), 진료 상세 24 → 14, 원장 3 → 1, 가이드 2 → 1(`guide/first-visit`).
- 시험이 빌려 쓰던 허브·페이지 경로: `implant`→`spine`, `ortho`→`joint`, `esthetic`·`preserve`·`general`→`injection`, `general/wisdom-tooth`(T2 예시)→`injection/manual-therapy`, `kids/dental-trauma`(T3 예시)→`guide/first-visit`.
- 구조화 데이터: `Dentist` → `MedicalClinic`, `medicalSpecialty`·`postalCode` 없음(빈 값은 내지 않음), `faxNumber` 있음, `sameAs` 5 → 3.
- 병원 정의 문장: "…에 있는 치과입니다" → "…비전동에 있는 척추·관절 통증을 진료하는 의원입니다"(끝말 = `config/clinic.php` `clinicKind`, 동 = `neighborhood`).
- 비급여: 41줄 → 42줄, 범위 금액(`amountMax`)·부가세 `-`(표기 없음) 시험 추가.
- 의료광고 시험 문장(`tests/fixtures/ad-rules/cases.json`): 치과 문장 → 통증 의원 문장 107개(걸림 61·통과 46).
- "○○ 전문" 정규식의 고유 이름 예외: 본보기의 민간 자격명 → 약력의 과정 이름 "근골격초음파전문가 과정" 하나.
