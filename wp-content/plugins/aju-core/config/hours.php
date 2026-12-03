<?php
/**
 * 진료시간 기본값. Aju\Core\Hours\Store::config() 가 관리자 옵션 aju_hours 를 이 위에 깊은 병합한다
 * (공휴일 목록은 config/holidays.php → 설정 키 `holidays`). 화면·구조화 데이터·llms.txt 는 Store::config() 만 쓴다.
 *
 * 근거: 기존 홈페이지 https://www.xn--oy2bo50abofzya69ew4d.com/ 오시는 길 구역(2026-12-03 실측)·5층 입구 안내판 사진 — 같은 값.
 *   평일 09:00~19:00 / 토요일 09:00~14:00(점심 없이 — 병원 블로그 안내서 2025-12-11) / 평일 점심 13:00~14:00 / 일요일·공휴일 휴진.
 *   야간진료는 2025-09·10 공지에만 있었고 지금 사이트에는 없다(병원 질문 Q4 — 답이 오면 관리 화면에서 바꾼다).
 *
 * 키(시간은 Asia/Seoul, 'H:i'):
 *   weekly              ISO 요일(1=월 … 7=일) → list<{from, to}>. 빈 목록 = 그 요일 휴진.
 *   holidayHours        공휴일 진료 세션. 빈 목록 = 공휴일 휴진(이 병원).
 *   closedWeekdays      정기 휴진 요일(ISO 번호 목록).
 *   closeLastSunday     매월 마지막 일요일 휴진 규칙(이 병원은 쓰지 않음 — 일요일 전부 휴진).
 *   mondayHolidayPolicy 휴진 요일인 월요일이 공휴일일 때(이 병원은 해당 없음).
 *   exceptions          'Y-m-d' → list<{from, to}> 또는 {closed: true, reason}. 모든 규칙보다 우선.
 *   doctorsByDate       'Y-m-d' → 담당 의사 표시 문자열.
 *   sundayDoctor        일요일 진료 원장(이 병원은 일요일 휴진 — 빈 값).
 */

defined( 'ABSPATH' ) || exit;

return array(
	'weekly'              => array(
		1 => array( array( 'from' => '09:00', 'to' => '13:00' ), array( 'from' => '14:00', 'to' => '19:00' ) ),
		2 => array( array( 'from' => '09:00', 'to' => '13:00' ), array( 'from' => '14:00', 'to' => '19:00' ) ),
		3 => array( array( 'from' => '09:00', 'to' => '13:00' ), array( 'from' => '14:00', 'to' => '19:00' ) ),
		4 => array( array( 'from' => '09:00', 'to' => '13:00' ), array( 'from' => '14:00', 'to' => '19:00' ) ),
		5 => array( array( 'from' => '09:00', 'to' => '13:00' ), array( 'from' => '14:00', 'to' => '19:00' ) ),
		6 => array( array( 'from' => '09:00', 'to' => '14:00' ) ),
		7 => array(),
	),
	'holidayHours'        => array(),
	'closedWeekdays'      => array( 7 ),
	'closeLastSunday'     => false,
	'mondayHolidayPolicy' => 'closed',
	'exceptions'          => array(),
	'doctorsByDate'       => array(),
	'sundayDoctor'        => '',
);
