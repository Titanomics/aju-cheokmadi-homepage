<?php
/**
 * 진료시간 — 아주척마디의원 규칙(config/hours.php): 월~금 09:00~19:00 / 토 09:00~14:00(점심 없이) /
 * 평일 점심 13:00~14:00 / 일요일·공휴일·대체공휴일 휴진. 야간진료 없음. 출처: 기존 홈페이지 첫 화면·네이버 플레이스 영업시간(2026-12-03).
 */

use Aju\Core\Hours\Render;
use Aju\Core\Hours\Rules;
use Aju\Core\Hours\Store;
use Aju\Core\Schema\Graph;

function aju_hd_day( string $ymd, ?array $config = null ): array {
	return Rules::forDate( new DateTimeImmutable( $ymd . ' 10:00:00', new DateTimeZone( 'Asia/Seoul' ) ), $config ?? Store::config() );
}

const AJU_HD_DAY = array( array( 'from' => '09:00', 'to' => '13:00' ), array( 'from' => '14:00', 'to' => '19:00' ) );
const AJU_HD_SAT = array( array( 'from' => '09:00', 'to' => '14:00' ) );

test(
	'기본 설정 — 요일별 세션·휴진 요일·공휴일 휴진·마지막주 일요일 규칙 없음·일요일 진료 원장 없음',
	function () {
		$c = Store::config();
		foreach ( array( 1, 2, 3, 4, 5 ) as $n ) {
			assert_same( AJU_HD_DAY, $c['weekly'][ $n ], "요일 $n" );
		}
		assert_same( AJU_HD_SAT, $c['weekly'][6] );
		assert_same( array(), $c['weekly'][7] );
		assert_same( array( 7 ), $c['closedWeekdays'] );
		assert_same( array(), $c['holidayHours'] );
		assert_same( false, $c['closeLastSunday'] );
		assert_same( '', $c['sundayDoctor'] );
		assert_same( true, isset( $c['holidays']['2026-12-25'] ) );
	}
);

test(
	'2026-12-07(월)~12-11(금) 09:00~13:00·14:00~19:00(야간진료 없음) · 12-12(토) 한 세션 09:00~14:00',
	function () {
		assert_same( array( true, AJU_HD_DAY ), array( aju_hd_day( '2026-12-07' )['open'], aju_hd_day( '2026-12-07' )['sessions'] ) );
		foreach ( array( '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11' ) as $ymd ) {
			assert_same( AJU_HD_DAY, aju_hd_day( $ymd )['sessions'], $ymd );
		}
		assert_same( AJU_HD_SAT, aju_hd_day( '2026-12-12' )['sessions'] );
	}
);

test(
	'일요일 전부 휴진 — 12-13·12-20·12-27(마지막 일요일도 같은 사유 "정기 휴진(일요일)")',
	function () {
		foreach ( array( '2026-12-13', '2026-12-20', '2026-12-27' ) as $ymd ) {
			$d = aju_hd_day( $ymd );
			assert_same( array( false, '정기 휴진(일요일)', array() ), array( $d['open'], $d['reason'], $d['sessions'] ), $ymd );
		}
	}
);

test(
	'공휴일·대체공휴일 휴진 — 평일 공휴일(2026-12-25 금), 화·목요일 공휴일, 대체공휴일, 토요일 공휴일',
	function () {
		$holidays = Store::config()['holidays'];
		$d        = aju_hd_day( '2026-12-25' );
		assert_same( false, $d['open'] );
		assert_same( true, str_starts_with( (string) $d['reason'], '공휴일 휴진(' ), (string) $d['reason'] );
		$night = $sat = $sub = null;
		foreach ( $holidays as $ymd => $name ) {
			$n = (int) ( new DateTimeImmutable( $ymd, new DateTimeZone( 'Asia/Seoul' ) ) )->format( 'N' );
			if ( null === $night && in_array( $n, array( 2, 4 ), true ) ) {
				$night = $ymd;
			}
			if ( null === $sat && 6 === $n ) {
				$sat = $ymd;
			}
			if ( null === $sub && str_contains( (string) $name, '대체' ) ) {
				$sub = $ymd;
			}
		}
		assert_same( true, null !== $night && null !== $sat && null !== $sub, '공휴일 목록에 화·목 공휴일·토요일 공휴일·대체공휴일이 있다' );
		foreach ( array( $night, $sat, $sub ) as $ymd ) {
			assert_same( false, aju_hd_day( (string) $ymd )['open'], (string) $ymd );
		}
	}
);

test(
	'예외 날짜 — 임시 휴진(사유 그대로)·그날만 다른 시간, 옵션에 예외만 넣어도 요일 기본값은 유지',
	function () {
		$saved = get_option( 'aju_hours', null );
		update_option(
			'aju_hours',
			array(
				'exceptions' => array(
					'2026-12-31' => array( 'closed' => true, 'reason' => '연말 휴진' ),
					'2026-12-24' => array( array( 'from' => '09:00', 'to' => '13:00' ) ),
				),
			),
			false
		);
		$c = Store::config();
		assert_same( AJU_HD_DAY, $c['weekly'][2], '기본값 유지' );
		assert_same( array( false, '연말 휴진' ), array( aju_hd_day( '2026-12-31', $c )['open'], aju_hd_day( '2026-12-31', $c )['reason'] ) );
		assert_same( array( array( 'from' => '09:00', 'to' => '13:00' ) ), aju_hd_day( '2026-12-24', $c )['sessions'] );
		if ( null === $saved ) {
			delete_option( 'aju_hours' );
		} else {
			update_option( 'aju_hours', $saved, false );
		}
	}
);

test(
	'시간대 — 서버가 UTC 여도 KST 자정 직후의 "오늘": UTC 2026-12-12 15:30(토) = KST 12-13(일) → 휴진, UTC 2026-12-07 15:30 = KST 12-08(화)',
	function () {
		$utc = new DateTimeImmutable( '2026-12-07 15:30:00', new DateTimeZone( 'UTC' ) );
		assert_same( '2026-12-08', Rules::today( $utc )->format( 'Y-m-d' ) );
		assert_same( AJU_HD_DAY, Rules::forDate( $utc, Store::config() )['sessions'] );
		$sat = new DateTimeImmutable( '2026-12-12 15:30:00', new DateTimeZone( 'UTC' ) );
		assert_same( '2026-12-13', Rules::today( $sat )->format( 'Y-m-d' ) );
		assert_same( false, Rules::forDate( $sat, Store::config() )['open'], 'UTC 로는 토요일이지만 서울은 일요일 — 휴진' );
	}
);

test(
	'표 — 월~금 / 토 / 휴진 줄(매주 일요일 · 공휴일), 점심 표기, 블록 서버 렌더',
	function () {
		$rows = Render::tableRows( Store::config() );
		assert_same(
			array(
				array( '월~금', '09:00~19:00 (점심 13:00~14:00)' ),
				array( '토', '09:00~14:00' ),
				array( '휴진', '매주 일요일 · 공휴일' ),
			),
			array_map( static fn( array $r ): array => array( (string) $r[0], (string) $r[1] ), $rows )
		);
		$html = do_blocks( '<!-- wp:aju/hours-table /-->' );
		foreach ( array( '월~금', '19:00', '점심 13:00~14:00', '매주 일요일 · 공휴일' ) as $text ) {
			assert_same( true, str_contains( $html, $text ), $text );
		}
		assert_same( null, Render::sundayDoctorRow( Store::config() ), '일요일 진료 원장 줄 없음' );
	}
);

test(
	'오늘 진료 바 — 평일·토요일·휴진 문구(야간 문구 없음)',
	function () {
		assert_same( '오늘 진료 09:00~19:00 (점심 13:00~14:00)', Render::todayText( aju_hd_day( '2026-12-07' ) ) );
		assert_same( '오늘 진료 09:00~19:00 (점심 13:00~14:00)', Render::todayText( aju_hd_day( '2026-12-08' ) ) );
		assert_same( '오늘 진료 09:00~14:00', Render::todayText( aju_hd_day( '2026-12-12' ) ) );
		assert_same( true, str_starts_with( Render::todayText( aju_hd_day( '2026-12-13' ) ), '오늘 휴진' ) );
	}
);

test(
	'요약(맨 위 띠) — "매주 일요일 휴진" 이 들어간다',
	function () {
		assert_same( true, str_contains( Render::summary( Store::config() ), '일요일 휴진' ), Render::summary( Store::config() ) );
	}
);

test(
	'구조화 데이터 — 주간 명세: 일요일 없음·평일 둘째 세션 19:00·토요일 한 세션 14:00, 공휴일은 00:00~00:00',
	function () {
		$weekly = Graph::weekly( Store::config() );
		$flat   = array();
		foreach ( $weekly as $spec ) {
			foreach ( (array) $spec['dayOfWeek'] as $day ) {
				$flat[] = basename( (string) $day ) . ' ' . $spec['opens'] . '-' . $spec['closes'];
			}
		}
		assert_same( false, (bool) array_filter( $flat, static fn( string $s ): bool => str_starts_with( $s, 'Sunday' ) ), 'Sunday 없음' );
		assert_same( true, in_array( 'Tuesday 14:00-19:00', $flat, true ), implode( ', ', $flat ) );
		assert_same( true, in_array( 'Thursday 09:00-13:00', $flat, true ) );
		assert_same( true, in_array( 'Monday 14:00-19:00', $flat, true ) );
		assert_same( true, in_array( 'Saturday 09:00-14:00', $flat, true ) );
		assert_same( 11, count( $flat ), '평일 5일 × 2세션 + 토요일 1세션' );
		$special = Graph::special( Store::config(), new DateTimeImmutable( '2026-12-08', new DateTimeZone( 'Asia/Seoul' ) ) );
		$xmas    = array_values( array_filter( $special, static fn( array $s ): bool => '2026-12-25' === ( $s['validFrom'] ?? '' ) ) );
		assert_same( 1, count( $xmas ), '12-25 항목' );
		assert_same( array( '00:00', '00:00' ), array( $xmas[0]['opens'], $xmas[0]['closes'] ) );
	}
);

test(
	'구조화 데이터 — 병원 노드: MedicalClinic · 진료과 선언 없음 · 주소·팩스·좌표·sameAs 3개, 빈 우편번호·가격·평점·수상 속성 없음, 금지 표현 없음',
	function () {
		$c = Graph::clinic();
		assert_same( 'MedicalClinic', $c['@type'] );
		assert_same( '아주척마디의원', $c['name'] );
		assert_same( '031-615-4555', $c['telephone'] );
		assert_same( '070-7585-4555', $c['faxNumber'] );
		assert_same( array( '평남로 941, 우성메디피아 5층 (501·502호)', '평택시', '경기도' ), array( $c['address']['streetAddress'], $c['address']['addressLocality'], $c['address']['addressRegion'] ) );
		assert_same( 3, count( $c['sameAs'] ) );
		assert_same( true, abs( (float) $c['geo']['latitude'] - 37.0046 ) < 0.001 && abs( (float) $c['geo']['longitude'] - 127.1041 ) < 0.001 );
		$json = (string) wp_json_encode( $c, JSON_UNESCAPED_UNICODE );
		foreach ( array( 'priceRange', 'aggregateRating', 'review', 'award', 'medicalSpecialty', 'postalCode' ) as $key ) {
			assert_same( false, str_contains( $json, '"' . $key . '"' ), $key );
		}
		assert_same( array(), Aju\Core\AdRules::hits( $json ) );
	}
);
