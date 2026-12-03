<?php
/**
 * 비급여 진료비 초기값 — 관리 화면 `비급여 진료비`에서 저장하기 전까지 쓰는 값(Aju\Core\Fees::data).
 * 출처 두 가지를 합쳤다(2026-12-03):
 *  ① 기존 홈페이지 https://www.xn--oy2bo50abofzya69ew4d.com/9vwds7us "비급여 항목 안내" 이미지(39항목, "2024.04.30. 기준")
 *     — analysis/aju/content/hospital-plan.md 9장 G, 다시 받아 대조(site-survey.md §3).
 *  ② 건강보험심사평가원 비급여 진료비용 정보(병·의원으로 조회, 요양기관기호 41393813 — 2026-08 공개, 적용 2026-09-03~, 17건)
 *     — analysis/aju/site-crawl/hira-npay-2026-12-03.json. 병원이 심평원에 보고한 더 새 값이다.
 * 합친 방법: 심평원에 있는 항목은 심평원 값(①과 다른 것: 증식치료 10,000~50,000 → 부위별 50,000·70,000·90,000 / 진료확인서 1,000 → 3,000 /
 *   근골격계 초음파 최소 10,000 → 20,000 / 도수치료 70,000~140,000 → 70,000 / 체외충격파 50,000~120,000 → 100,000, 새 항목: Tdap 예방접종 60,000),
 *   심평원에 없는 항목(리포라제·성장검사·약제 7·치료재료 11·나머지 제증명)은 ① 그대로. 기준일은 심평원 적용 시작일.
 *   ① 값이 지금도 맞는지는 병원 확인(hospital-questions.md Q3) — 직원이 관리 화면에서 바로 고친다.
 * 금액: 범위는 amount(아래)~amountMax(위). 원본의 "무료"(진료의뢰서)는 0 으로 적는다(금지 표현을 화면에 내지 않는다).
 * 부가세: 원본에 표기가 없어 '-'(표기 없음). 단위: 원본 "비고" 칸(부위당·2분·인치별·장당)을 단위 칸에 옮겼다.
 */

defined( 'ABSPATH' ) || exit;

return array(
	'asof' => '2026-09-03',
	'rows' => array(
		array( 'group' => '치료·검사', 'item' => '근골격계 초음파', 'amount' => 20000, 'amountMax' => 50000, 'unit' => '부위당', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '증식치료(사지관절부위)', 'amount' => 70000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '증식치료(척추부위)', 'amount' => 90000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '증식치료(악관절부위)', 'amount' => 50000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '리포라제(유착방지제)', 'amount' => 100000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '도수치료', 'amount' => 70000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '체외충격파치료(근골격계질환)', 'amount' => 100000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '신장분사치료', 'amount' => 20000, 'amountMax' => 0, 'unit' => '2분', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료·검사', 'item' => '성장검사', 'amount' => 70000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '예방접종', 'item' => 'Tdap 예방접종(아다셀프리필드시린지)', 'amount' => 60000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '본디업주(콜레칼시페롤)', 'amount' => 40000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '비비에스주', 'amount' => 40000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '리릭스주', 'amount' => 40000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '지타코주', 'amount' => 40000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '구치온주', 'amount' => 40000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '파노펜주', 'amount' => 50000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '약제', 'item' => '라이넥주', 'amount' => 30000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '소프트칼라', 'amount' => 10000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '복대', 'amount' => 5000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '팔걸이', 'amount' => 5000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '멀티핑거', 'amount' => 10000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '손목보호대', 'amount' => 20000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '발목보호대', 'amount' => 20000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '무릎보호대', 'amount' => 20000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '목발 1조', 'amount' => 20000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '캐스트슈 1짝', 'amount' => 10000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '쿨밴드', 'amount' => 15000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '치료재료', 'item' => '코반', 'amount' => 2000, 'amountMax' => 10000, 'unit' => '인치별', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '통원확인서(진단명 포함)', 'amount' => 3000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '진료확인서', 'amount' => 3000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '일반진단서', 'amount' => 15000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '일반진단서(영문)', 'amount' => 20000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '근로능력평가용진단서', 'amount' => 10000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '상해진단서(3주 미만)', 'amount' => 100000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '상해진단서(3주 이상)', 'amount' => 150000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '진료기록사본 1~5매', 'amount' => 1000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '진료기록사본 6매 이상', 'amount' => 100, 'amountMax' => 0, 'unit' => '장당', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '초진차트', 'amount' => 1000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '진료의뢰서', 'amount' => 0, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '소견서', 'amount' => 15000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '진료기록영상(CD)', 'amount' => 10000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
		array( 'group' => '제증명 수수료', 'item' => '제증명서사본', 'amount' => 1000, 'amountMax' => 0, 'unit' => '', 'vat' => '-', 'note' => '' ),
	),
);
