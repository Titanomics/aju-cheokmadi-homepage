/**
 * `node tools/manuscripts/build.mjs` — 원고 자료(clinic-data.mjs + 이 파일의 사실 쪽)를 content/pages/*.md 로 쓴다.
 * 원고의 정본은 자료 파일이다(md 를 손으로 고치지 않는다 — 고칠 때는 자료를 고치고 다시 만든다).
 * 쓴 뒤에는 `pnpm test`(tools/seed-pages 의 parseSource 가 실제 원고 전부를 읽어 의료광고 금지 표현·부작용 구역을 검사한다).
 */
import { mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { CLINIC, GUIDES } from './clinic-data.mjs';

const ROOT = fileURLToPath(new URL('../../', import.meta.url));
const OUT = `${ROOT}content/pages/`;
const ASOF = '2026-12-03';
const BASE = 'https://www.xn--oy2bo50abofzya69ew4d.com';
const NAME = '아주척마디의원';
const TAIL = `평택 비전동 ${NAME}`;
const PHONE = '031-615-4555';

const yamlStr = (s) => (/[:#\[\]{}&*!|>'"%@`,]|^\s|\s$|^-/.test(s) ? JSON.stringify(s) : s);
const fileName = (path) => `${path.split('/').join('__')}.md`;
const cut = (s, n) => ([...s].length <= n ? s : `${[...s].slice(0, n - 1).join('')}…`);
/** 설명문 후보 가운데 n자 안에서 가장 긴 것(없으면 마지막 후보를 자른다) — 말줄임표로 끊긴 설명문을 피한다. */
const fit = (n, ...cands) => cands.filter((c) => [...c].length <= n).sort((x, y) => [...y].length - [...x].length)[0] ?? cut(cands[cands.length - 1], n);

function front(o) {
  const lines = ['---', `path: ${o.path}`, `title: ${yamlStr(o.title)}`, `kind: ${o.kind}`];
  if (o.photo) lines.push(`photo: {src: ${o.photo.src}, alt: ${o.photo.alt}}`);
  if (o.question) lines.push(`question: ${yamlStr(o.question)}`, `answer: ${yamlStr(o.answer)}`);
  if (o.topic) lines.push(`topic: ${o.topic}`);
  lines.push(`data_asof: ${ASOF}`);
  if (o.hoursTable) lines.push('hours_table: true');
  if (o.feesTable) lines.push('fees_table: true');
  if (o.sources?.length) {
    lines.push('sources:');
    for (const s of o.sources) lines.push(`  - title: ${yamlStr(s.title)}`, `    url: ${s.url}`, `    accessed: ${ASOF}`);
  } else lines.push('sources: []');
  if (o.faq?.length) {
    lines.push('faq:');
    for (const [q, a] of o.faq) lines.push(`  - q: ${yamlStr(q)}`, `    a: ${yamlStr(a)}`);
  } else lines.push('faq: []');
  lines.push(`seo_title: ${yamlStr(o.seoTitle)}`, `seo_description: ${yamlStr(o.seoDescription)}`);
  for (const n of o.notes ?? []) lines.push(`# ${n}`);
  lines.push('---', '');
  return lines.join('\n');
}
const table = (head, rows) => [`| ${head.join(' | ')} |`, `| ${head.map(() => '---').join(' | ')} |`, ...rows.map((r) => `| ${r.join(' | ')} |`)].join('\n');
const ul = (items) => items.map((i) => `- ${i}`).join('\n');
const ol = (items) => items.map((i, k) => `${k + 1}. ${i}`).join('\n');

const pages = [];

// ── 진료 상세(T2)
for (const c of CLINIC) {
  let body = `## 원리\n\n${c.principle.join('\n\n')}\n\n## 과정\n\n${ol(c.process)}\n\n`;
  if (c.compare) body += `## 비교\n\n${c.compare.caption}\n\n${table(c.compare.head, c.compare.rows)}\n\n${c.compare.notes.join('\n\n')}${c.compare.notes.length ? '\n\n' : ''}`;
  if (c.audience) body += `## 이런 분께\n\n${ul(c.audience)}\n\n`;
  body += `## 부작용과 주의사항\n\n${c.side.join('\n\n')}\n\n`;
  if (c.care?.length) body += `## 치료 후 관리\n\n${ul(c.care)}\n\n`;
  body += `## 정보표\n\n${ul(c.info.map(([k, v]) => `${k}: ${v}`))}\n`;
  pages.push({
    file: fileName(c.path),
    text:
      front({
        path: c.path, title: c.title, kind: 'clinic', question: c.question, answer: c.answer, faq: c.faq,
        topic: c.path.startsWith('spine/') || c.path.startsWith('joint/') ? 'disease' : undefined,
        sources: c.sources,
        seoTitle: fit(60, `${c.title} — ${c.question} | ${TAIL}`, `${c.title} — ${c.question} | ${NAME}`, `${c.title} | ${TAIL}`),
        seoDescription: fit(
          160,
          `${c.answer} ${TAIL}의 ${c.title} 안내입니다. 진료 과정, 부작용과 주의사항, 자주 묻는 질문을 정리했습니다. 전화 ${PHONE}.`,
          `${c.answer} ${TAIL}의 ${c.title} 안내입니다. 진료 과정과 부작용·주의사항을 정리했습니다. 전화 ${PHONE}.`,
          `${c.answer} ${TAIL}의 ${c.title} 안내입니다. 과정과 주의사항을 정리했습니다. 전화 ${PHONE}.`,
          `${c.answer} ${TAIL}의 ${c.title} 안내입니다. 전화 ${PHONE}.`,
        ),
        notes: [
          `초안 — 원장 승인 전에는 공개되지 않는다. 검토 담당: ${c.reviewer}(편집기 "의학 정보" 패널의 검토자는 승인한 원장으로 자동 기록).`,
          '사실의 원천: 기존 홈페이지 해당 쪽(2026-12-03 실측)과 병원 기획안의 병원 제공 시술·장비 목록(2026-11-18). 홍보 문장은 옮기지 않았다.',
          ...(c.review ? [`원장 검토 필요: ${c.review}`] : []),
        ],
      }) + body,
  });
}

// ── 가이드(T3)
for (const g of GUIDES) {
  let body = `## 근거\n\n${g.basisCaption}\n\n${table(g.basisHead, g.basis)}\n\n`;
  if (g.questions.length) body += `## 하위 질문\n\n${g.questions.map(([q, a]) => `### ${q}\n\n${a.join('\n\n')}`).join('\n\n')}\n\n`;
  body += `## 이럴 땐 바로 병원\n\n${g.urgentIntro ? `${g.urgentIntro}\n\n` : ''}${ul(g.urgent)}\n`;
  pages.push({
    file: fileName(g.path),
    text:
      front({
        path: g.path, title: g.title, kind: 'guide', question: g.question, answer: g.answer, faq: [],
        sources: g.sources,
        seoTitle: fit(60, `${g.title} — ${g.question} | ${TAIL}`, `${g.title} — ${g.question}`, `${g.title} | ${TAIL}`),
        seoDescription: fit(160, ...(g.seoDescription ? [`${g.seoDescription} ${TAIL}. 전화 ${PHONE}.`] : []), `${g.answer} ${TAIL}의 안내입니다. 전화 ${PHONE}.`),
        notes: ['초안 — 원장 승인 전에는 공개되지 않는다.', '사실의 원천: 병원 기획안의 치료 과정·진료안내(준비물), 기존 홈페이지 오시는 길, 병원 블로그 안내서(접수 마감). "이럴 땐 바로 병원"은 척추 원고의 응급 신호 문장과 같은 일반 안내 — 원장 확인.'],
      }) + body,
  });
}

// ── 사실 쪽(병원소개·진료안내) — 출처: 기존 홈페이지(2026-12-03 실측 — analysis/aju/content/site-survey.md)·병원 기획안
const DOCTORS = [
  {
    slug: 'park-kwangho', name: '박광호', role: '대표원장', specialty: '응급의학과 전문의', edu: '아주대학교 의과대학 졸업',
    photo: 'park-kwangho-coat.webp',
    groups: [
      ['수련·경력', ['분당차병원 응급의학과 전공의', '분당차병원 외래교수', '前 국군대전병원 응급의료센터 과장', '前 경기도의료원 안성병원 응급의료기관 응급실장', '前 평택코끼리마취통증의학과 진료원장']],
      ['학회', ['대한일차진료학회 정회원', '대한초음파통증연구회(KUPA) 정회원', '대한근골격초음파학회 정회원', '시리악스 정형외과연구회 회원', '대한임상통증학회 회원', '대한척추신경외과학회 회원', '대한충격파치료학회 회원']],
      ['이수', ['대한일차진료학회 통증아카데미 이수', '대한근골격초음파학회 근골격초음파전문가 과정 이수', '대한초음파통증연구회(KUPA) 통증치료과정 이수', '대한신경외과학회 통증유발점주사(TPI) 과정 이수']],
    ],
  },
];
const PARKING = '우성메디피아 지하 1·2층 주차장을 이용하실 수 있으며, 우리타워(고메스퀘어) 주차장 이용도 지원합니다.';
const ADDRESS = '경기도 평택시 평남로 941, 우성메디피아 5층 (501·502호)';

pages.push({
  file: 'about.md',
  text:
    front({
      path: 'about', title: '병원소개', kind: 'entity',
      seoTitle: cut(`${NAME} 소개 — 통증, 원인부터 찾습니다 | 경기도 평택시 비전동`, 60),
      seoDescription: cut(`${NAME}은 ${ADDRESS}에 있는, 척추·관절 통증을 진료하는 의원입니다. 응급의학과 전문의 박광호 대표원장이 진찰과 초음파·C-arm 영상으로 원인을 확인하고 진료합니다. 전화 ${PHONE}.`, 160),
      notes: ['출처: 기존 홈페이지 첫 화면 원장 인사·바닥글·병원소개(/profile), 병원 기획안 1장 "3대 핵심 메시지"(숫자·효과 단정은 빼고 옮김 — 설계서 §3).', '진료과목 줄 = 신고 진료과목(네이버 플레이스의 심평원 병원 정보 2026-12-03 — 전문의는 응급의학과 1명). "진료과목" 줄 밖에서는 이 과 이름들을 쓰지 않는다(설계서 §6A-9).'],
    }) +
    `## 병원 정보\n\n${ul([`상호: ${NAME}`, '대표원장: 박광호', '진료과목: 응급의학과, 가정의학과, 마취통증의학과, 신경외과, 재활의학과, 정형외과', `전화: ${PHONE}`, '팩스: 070-7585-4555', `주소: ${ADDRESS}`, `주차: ${PARKING}`])}\n\n## 병원 소개\n\n통증, 원인부터 찾습니다.\n\n${NAME}을 찾는 분들은 모두 일상에서 통증으로 불편을 겪고 계십니다. 그 불편을 조금이라도 덜고 평온한 생활로 돌아가실 수 있게 돕고자 합니다. 수술이 아닌 치료를 먼저 살피고, 꼭 필요한 진단과 치료를 함께 정합니다.\n\n원인을 찾는 진단 — 어깨가 아픈데 원인은 목에 있거나, 다리가 저린데 허리에 문제가 있는 경우가 있습니다. 아픈 곳만 보지 않고 진찰로 원인을 먼저 찾습니다.\n\n화면으로 보는 치료 — 초음파·C-arm 영상으로 바늘 끝의 위치를 확인하며 주사합니다. 초음파 화면은 환자분과 함께 보며 어디가 문제인지 설명합니다.\n\n스스로 관리하도록 안내 — 통증이 줄면 스트레칭과 생활 습관까지 안내합니다. 병원에 오래 다니시게 하는 것이 목표가 아닙니다.\n\n진료, 초음파 검사, 치료 계획, 시술을 대표원장이 직접 합니다.\n`,
});
pages.push({
  file: 'about__doctors.md',
  text:
    front({
      path: 'about/doctors', title: '의료진 소개', kind: 'entity',
      seoTitle: cut(`의료진 소개 — 박광호 대표원장(응급의학과 전문의) | ${TAIL}`, 60),
      seoDescription: cut(`${NAME} 의료진을 소개합니다. 박광호 대표원장(응급의학과 전문의)이 진료, 초음파 검사, 시술을 직접 합니다. ${ADDRESS}. 전화 ${PHONE}.`, 160),
      notes: ['원장 카드는 템플릿(doctor-cards)이 게시된 원장 쪽에서 메뉴 순서대로 그린다(원장 1명).'],
    }) +
    `## 의료진 안내\n\n${NAME}은 박광호 대표원장(응급의학과 전문의)이 진료합니다.\n\n진료, 초음파 검사, 치료 계획, 시술을 대표원장이 직접 합니다.\n`,
});
for (const d of DOCTORS) {
  pages.push({
    file: `about__doctors__${d.slug}.md`,
    text:
      front({
        path: `about/doctors/${d.slug}`, title: `${d.name} ${d.role}`, kind: 'entity',
        photo: { src: `assets/img/doctors/${d.photo}`, alt: `${d.name} ${d.role}` },
        sources: [{ title: `${NAME} 기존 홈페이지 — 병원소개(이력 출처)`, url: `${BASE}/profile` }],
        seoTitle: cut(`${d.name} ${d.role} — ${d.specialty} 이력 | ${TAIL}`, 60),
        seoDescription: cut(`${NAME} ${d.name} ${d.role}을 소개합니다. ${d.specialty}, ${d.edu}. 수련·경력, 학회 활동, 이수 과정을 안내합니다. ${ADDRESS}. 전화 ${PHONE}.`, 160),
        notes: ['이력(경력·학회·이수)은 기존 홈페이지 병원소개(/profile, 2026-12-03 실측)에 적힌 표기 그대로다(대표 결정 2026-12-03 — 학회 표기는 사실 그대로). 사이트에 두 번 적힌 "대한근골격초음파학회"는 정회원 한 줄로 합쳤다.', '응급실 근무 기간(기획안 "7년"·블로그 "10년 이상")은 자료가 어긋나 숫자를 쓰지 않았다(조사 §5).'],
      }) +
      `## 이력\n\n${ul([`직함: ${d.role}`, `전문의: ${d.specialty}`, `학력: ${d.edu}`])}\n\n${d.groups.map(([g, items]) => `### ${g}\n\n${ul(items)}`).join('\n\n')}\n`,
  });
}
const EQUIP = [
  ['영상 진단', '초음파', '알피니언 X-CUBE 70 with Elite', '근골격계 초음파 검사, 초음파 유도 주사·시술'],
  ['영상 진단', '초음파', 'E-CUBE 8 Diamond', '근골격계 초음파 검사, 초음파 유도 주사·시술'],
  ['영상 진단', 'X-ray', '에코레이 EXON 40', '뼈·관절 기본 검사'],
  ['영상 진단', 'C-arm', '제노레이 2090 Pro', 'C-arm 유도 신경차단술'],
  ['영상 진단', '골밀도검사기', 'Osteosys EXCELLUS', '골밀도 검사'],
  ['치료', '충격파', 'ZEUS Wave', '체외충격파 치료'],
  ['치료', '고주파치료기', '윈백 BACK3SE', '고주파 치료'],
  ['치료', '의료용 저온기', 'Cryo One', '저온 치료'],
  ['치료', '의료용 이온도입기', '크라이온(CRYiON)', '이온도입 치료'],
  ['치료', '자기장치료기', 'TESLA-3000', '자기장 치료'],
  ['기본 물리치료', '간섭파치료기(ICT)', '한일 HM', '물리치료'],
  ['기본 물리치료', '저주파자극기(TENS)', '한일 H-3000', '물리치료'],
  ['기본 물리치료', '극초단파자극기(Microwave)', 'HM-801', '물리치료'],
  ['기본 물리치료', '레이저조사기', 'HLA-250', '물리치료'],
];
pages.push({
  file: 'about__equipment.md',
  text:
    front({
      path: 'about/equipment', title: '장비 소개', kind: 'info',
      sources: [{ title: `${NAME} 기존 홈페이지 — 시설·장비 안내`, url: `${BASE}/70vjeqoe` }],
      seoTitle: cut(`장비 소개 — 초음파·C-arm·X-ray·골밀도·충격파 | ${TAIL}`, 60),
      seoDescription: cut(`${NAME}이 쓰는 장비를 안내합니다. 초음파 2대, X-ray, C-arm, 골밀도검사기와 충격파·고주파·자기장 치료기, 기본 물리치료 장비의 쓰임을 표로 정리했습니다. 전화 ${PHONE}.`, 160),
      notes: ['출처: 병원 기획안 5장 S1 "보유 장비 목록(병원 제공, 2026-11-18)" 14종 — 기존 홈페이지 시설·장비 안내(5종, 모델이 일부 다름)보다 날짜가 늦어 이 목록을 따랐다(조사 §5). 이름·모델·쓰임만 옮겼다(효능·비교 문구 없음).'],
    }) +
    `## 표\n\n${NAME}이 쓰는 영상 진단·치료 장비\n\n${table(['구분', '장비', '모델', '쓰임'], EQUIP)}\n\n## 주석\n\n초음파 검사 화면은 환자분과 함께 보며 설명합니다. C-arm 과 X-ray 는 X선을 쓰는 장비라, 임신 중이거나 임신 가능성이 있으면 검사·시술 전에 알려 주세요.\n\n문의: ${PHONE}\n`,
});
pages.push({
  file: 'about__tour.md',
  text:
    front({
      path: 'about/tour', title: '병원 둘러보기', kind: 'info',
      seoTitle: cut(`병원 둘러보기 — 진료실·초음파실·물리치료센터·도수치료실 | ${TAIL}`, 60),
      seoDescription: cut(`${NAME} 원내 공간을 안내합니다. 우성메디피아 5층에 접수·대기실, 진료실, 초음파실, 물리치료센터, 도수치료실, 운동치료실, 충격파 치료실이 있습니다. ${ADDRESS}.`, 160),
      notes: ['출처: 병원이 준 원내 사진(2026-12 — analysis/aju/content/photo-inventory.md)의 공간 이름표. 사진은 원고 형식에 자리가 없어 표만 담는다 — 사진은 편집기에서 넣는다(로컬 시안은 dev 시드가 넣음).'],
    }) +
    `## 표\n\n원내 공간(우성메디피아 5층)\n\n${table(['공간', '하는 일'], [['접수·대기실', '접수와 대기'], ['진료실', '문진과 진찰'], ['초음파실', '근골격계 초음파 검사와 초음파 유도 주사·시술'], ['물리치료센터', '물리치료'], ['도수치료실 1·2', '도수치료'], ['운동치료실', '운동 안내와 재활 운동'], ['충격파 치료실', '체외충격파 치료']])}\n\n## 주석\n\n${NAME}은 ${ADDRESS}에 있습니다.\n\n진료시간과 오시는 길은 진료시간·오시는 길·주차 페이지에서 안내합니다. 문의: ${PHONE}\n`,
});
pages.push({
  file: 'guide__hours.md',
  text:
    front({
      path: 'guide/hours', title: '진료시간·오시는 길·주차', kind: 'info', hoursTable: true,
      sources: [{ title: `${NAME} 기존 홈페이지 — 오시는 길`, url: `${BASE}/15d4k7lc` }],
      seoTitle: cut(`진료시간·오시는 길·주차 — 평일 19시, 토요일 14시까지 | ${TAIL}`, 60),
      seoDescription: cut(`${NAME}은 평일 09:00~19:00, 토요일 09:00~14:00에 진료합니다. 평일 점심 13:00~14:00, 일요일·공휴일 휴진. 비전동 이곡사거리 우성메디피아 5층, ${ADDRESS}. 전화 ${PHONE}.`, 160),
      notes: ['표는 원고에 글로 쓰지 않고 진료시간 설정 표 블록(hours_table: true)이 그린다 — 홈 진료시간 표와 같은 값.', '출처: 기존 홈페이지 첫 화면 진료시간·오시는 길(/15d4k7lc), 접수 마감·토요일 점심 없음은 병원 블로그 안내서(2025-12-11 — 조사 §1).'],
    }) +
    `## 주석\n\n평일은 19:00까지 진료하며 접수는 18:50에 마감합니다. 토요일은 점심시간 없이 14:00까지 진료하고 접수는 13:50에 마감합니다. 일요일·공휴일은 휴진합니다.\n\n오시는 길: ${ADDRESS}입니다. 비전동 이곡사거리 우성메디피아 5층으로, 소사벌 리더스하임 맞은편입니다.\n\n버스: 810, 1000, 1108, 1199, 1353번을 타고 리더스하임후문·비전고교사거리 방면 정류소에서 내립니다.\n\n주차: ${PARKING}\n\n이용 안내: 무선 인터넷을 쓸 수 있고, 화장실은 남녀가 나뉘어 있습니다.\n\n진료 문의: ${PHONE}\n`,
});
pages.push({
  file: 'guide__fees.md',
  text:
    front({
      path: 'guide/fees', title: '비급여 진료비', kind: 'info', feesTable: true,
      sources: [{ title: `${NAME} 기존 홈페이지 — 비급여 항목 안내`, url: `${BASE}/9vwds7us` }, { title: '건강보험심사평가원 비급여 진료비용 정보', url: 'https://www.hira.or.kr/npay/index.do?pgmid=HIRAA030009000000' }],
      seoTitle: cut(`비급여 진료비 — 초음파·도수치료·충격파·제증명 수수료 | ${TAIL}`, 60),
      seoDescription: cut(`${NAME}의 비급여 진료비입니다. 근골격계 초음파, 증식치료, 도수치료, 체외충격파치료, 예방접종, 약제, 치료재료, 제증명 수수료를 항목별 표로 안내합니다. 전화 ${PHONE}.`, 160),
      notes: ['표는 원고에 글로 쓰지 않고 비급여 설정 표 블록(fees_table: true — aju/fees-table)이 그린다. 금액은 관리 화면 "비급여 진료비"에서 직원이 고친다(대표 결정 2026-12-03).', '초기값 = 기존 홈페이지 비급여 항목 안내(2024.04.30. 기준 39항목)에 심평원 비급여 진료비용 공개 값(2026-09-03 적용 17건)을 덮어 합친 42항목 — aju-core/config/fees.php 머리말. 심평원에 없는 항목이 지금도 같은지는 병원 질문 Q3.'],
    }) +
    `## 주석\n\n치료 부위와 범위, 시간에 따라 비용이 달라질 수 있습니다. 진찰 뒤에 안내해 드립니다.\n\n금액이 "10,000~50,000"처럼 범위로 적힌 항목은 단위 칸의 기준(부위·시간·타수 등)에 따라 달라집니다.\n\n문의: ${PHONE}\n`,
});

// ── 쓰기(예전 원고는 지우고 다시 — _sample.md 는 둔다)
mkdirSync(OUT, { recursive: true });
for (const f of readdirSync(OUT)) if (f.endsWith('.md') && f !== '_sample.md') rmSync(OUT + f);
for (const p of pages) writeFileSync(OUT + p.file, p.text, 'utf8');
console.log(`원고 ${pages.length}개를 썼다 → content/pages/ (진료 상세 ${CLINIC.length} · 가이드 ${GUIDES.length} · 사실 쪽 ${pages.length - CLINIC.length - GUIDES.length})`);
void readFileSync;
