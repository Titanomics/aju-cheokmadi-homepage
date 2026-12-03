<?php
/**
 * 병원 기본 정보 — 이 파일 한 곳에서만 정한다. 화면·구조화 데이터·llms.txt 는 Aju\Core\Schema\Graph::clinicInfo() 로만 읽는다.
 * 출처: 기존 홈페이지 https://www.xn--oy2bo50abofzya69ew4d.com/ (바닥글·오시는 길, 2026-12-03 실측 — analysis/aju/content/site-survey.md §1),
 *       병원 기획안(analysis/aju/content/hospital-plan.md).
 *
 * 키:
 *   name · legalName   화면 이름 · 의료기관 명칭(처리방침·바닥글 상호).
 *   clinicKind         병원 정의 문장의 끝말("…에 있는 {clinicKind}입니다"). 진료과 이름을 쓰지 않는다(설계서 §6A-9 — 신고 진료과목 확인 전).
 *   address            region · locality · neighborhood(동 — 정의 문장에만) · street · country · postalCode(자료에 없어 빈 값).
 *                      화면 한 줄 = region + ' ' + locality + ' ' + street.
 *   geo                위도·경도(기존 홈페이지 오시는 길의 길찾기 링크 값).
 *   telephone · fax    화면 표기 그대로(빈 값이면 화면·구조화 데이터에 내지 않는다).
 *   medicalSpecialty   schema.org 값. 빈 값 — 구조화 데이터에 내지 않는다(전문의 과목은 응급의학과 하나, 나머지는 신고 진료과목일 뿐이라 병원 분야로 선언하지 않는다).
 *   subjects           신고 진료과목(네이버 플레이스의 병원 정보 = 심평원 데이터, 2026-12-03 — 응급의학과만 전문의 1명). 화면 "진료과목" 줄에만 쓴다.
 *   representative · businessNumber · email  바닥글 사업자 정보(화면 전용). 사업자등록번호 = 네이버 예약 사업자 정보의 bizNumber(7949401758, 검증 숫자 맞음
 *                      — analysis/aju/site-crawl/naver-public-2026-12-03.json). 이메일은 자료에 없어 빈 값.
 *   columnAuthor · columnAuthorTitle  칼럼 글 작성자 표시(병원 블로그 ajoutntn 원문).
 *   blog · instagram · youtube        바로가기(값 있는 것만 단추).
 *   sameAs             구조화 데이터 sameAs(기존 홈페이지가 거는 바깥 주소).
 *   parking · transit  오시는 길 안내 글(기존 홈페이지 오시는 길 쪽 문장).
 */

defined( 'ABSPATH' ) || exit;

return array(
	'name'              => '아주척마디의원',
	'legalName'         => '아주척마디의원',
	'clinicKind'        => '척추·관절 통증을 진료하는 의원',
	'address'           => array(
		'region'       => '경기도',
		'locality'     => '평택시',
		'neighborhood' => '비전동',
		'street'       => '평남로 941, 우성메디피아 5층 (501·502호)',
		'country'      => 'KR',
		'postalCode'   => '',
	),
	'geo'               => array( 'latitude' => 37.004631, 'longitude' => 127.10408028 ),
	'telephone'         => '031-615-4555',
	'fax'               => '070-7585-4555',
	'medicalSpecialty'  => '',
	'subjects'          => '응급의학과, 가정의학과, 마취통증의학과, 신경외과, 재활의학과, 정형외과',
	'representative'    => '박광호',
	'businessNumber'    => '794-94-01758',
	'email'             => '',
	'columnAuthor'      => '아주척마디의원',
	'columnAuthorTitle' => '',
	'youtube'           => '',
	'blog'              => 'https://blog.naver.com/ajoutntn',
	'instagram'         => 'https://www.instagram.com/ajouchuck_clinic',
	'sameAs'            => array(
		'https://www.instagram.com/ajouchuck_clinic',
		'https://blog.naver.com/ajoutntn',
		'https://m.place.naver.com/hospital/1534037273/home',
	),
	'parking'           => '우성메디피아 지하 1·2층 주차장을 이용하실 수 있습니다. 우리타워(고메스퀘어) 주차장 이용도 지원합니다.',
	'transit'           => array(
		'위치' => '비전동 이곡사거리 우성메디피아 5층 (소사벌 리더스하임 맞은편)',
		'버스' => '「리더스하임후문」·「비전고교사거리」 방면 정류소 하차 (810, 1000, 1108, 1199, 1353)',
	),
);
