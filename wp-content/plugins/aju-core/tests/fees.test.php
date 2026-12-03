<?php
/**
 * Fees — 비급여 진료비: 초기값 42항목(범위 금액 포함)·글상자 형식 검사·의료광고 금지 표현·표 블록·권한(대표 결정 2026-12-03: 직원이 바로 고친다).
 */

use Aju\Core\Fees;

test(
	'Fees::data — 저장 전에는 초기값(기존 홈페이지 39항목 + 심평원 공개 값 대조 = 42항목, 범위 금액, 부가세 표기 없음)',
	function () {
		delete_option( Fees::OPTION );
		$d = Fees::data();
		assert_same( 42, count( $d['rows'] ) );
		assert_same( '2026-09-03', $d['asof'] );
		assert_same( array( '-' ), array_values( array_unique( array_column( $d['rows'], 'vat' ) ) ), '원본에 부가세 표기 없음' );
		assert_same( array( '치료·검사', '예방접종', '약제', '치료재료', '제증명 수수료' ), array_values( array_unique( array_column( $d['rows'], 'group' ) ) ) );
		assert_same( array( '근골격계 초음파', 20000, 50000, '부위당' ), array( $d['rows'][0]['item'], $d['rows'][0]['amount'], $d['rows'][0]['amountMax'], $d['rows'][0]['unit'] ) );
		$by = static fn( string $item ): array => array_values( array_filter( $d['rows'], static fn( array $r ): bool => $item === $r['item'] ) )[0];
		assert_same( array( 70000, 0 ), array( $by( '도수치료' )['amount'], $by( '도수치료' )['amountMax'] ), '심평원 공개 값' );
		assert_same( 90000, $by( '증식치료(척추부위)' )['amount'] );
		assert_same( 3000, $by( '진료확인서' )['amount'], '심평원 공개 값(기존 홈페이지 1,000)' );
		assert_same( 0, $by( '진료의뢰서' )['amount'], '원본 "무료" → 0' );
		assert_same( '20,000~50,000', Fees::amountText( $d['rows'][0] ) );
		assert_same( '0', Fees::amountText( $by( '진료의뢰서' ) ) );
		assert_same( array(), Aju\Core\AdRules::hits( wp_strip_all_tags( Fees::tableBlock() ) ), '표에 금지 표현 없음' );
	}
);

test(
	'Fees::parse — 줄 형식·금액·부가세·금지 표현',
	function () {
		$ok = Fees::parse( "치료·검사 | 도수치료 | 1,000,000 | | 포함 |\n\n치료재료 | 복대 | 50000원 | 개당 | 별도 | 진찰 뒤 안내" );
		assert_same( array(), $ok['errors'] );
		assert_same( array( 1000000, 50000 ), array_column( $ok['rows'], 'amount' ) );
		assert_same( '개당', $ok['rows'][1]['unit'] );
		$range = Fees::parse( "치료·검사 | 근골격계 초음파 | 20,000~50,000 | 부위당 | - |" );
		assert_same( array(), $range['errors'] );
		assert_same( array( 20000, 50000, '-' ), array( $range['rows'][0]['amount'], $range['rows'][0]['amountMax'], $range['rows'][0]['vat'] ) );
		assert_same( true, str_contains( Fees::parse( '치료·검사 | 초음파 | 50000~20000 | | - |' )['errors'][0], '앞 숫자가 더 작아야' ) );

		$bad = Fees::parse( "치료·검사 | 도수치료 | 백만원 | | 포함 |" );
		assert_same( array(), $bad['rows'] );
		assert_same( true, str_contains( $bad['errors'][0], '금액은 숫자만' ) );
		assert_same( true, str_contains( Fees::parse( '치료·검사 | 도수치료 | 1000 | | 면제 |' )['errors'][0], '부가세 칸' ) );
		assert_same( true, str_contains( Fees::parse( '치료·검사 | 도수치료 | 1000' )['errors'][0], '칸이 5~6개' ) );
		assert_same( true, str_contains( Fees::parse( '치료·검사 | 도수치료 | 900000 | | 포함 | 12월 할인 이벤트' )['errors'][0], '의료광고 금지 표현' ) );
		assert_same( true, str_contains( Fees::parse( "\n \n" )['errors'][0], '항목이 하나도 없습니다' ) );
	}
);

test(
	'Fees — toText ↔ parse 왕복, 저장하면 표 블록에 바로 반영(기준일·머리글·금액 쉼표)',
	function () {
		delete_option( Fees::OPTION );
		$rows = Fees::data()['rows'];
		assert_same( $rows, Fees::parse( Fees::toText( $rows ) )['rows'], '왕복' );
		$rows[0]['amount'] = 1234000;
		update_option( Fees::OPTION, array( 'asof' => '2027-01-05', 'rows' => $rows ), false );
		$html = Fees::tableBlock();
		assert_same( true, str_contains( $html, '기준일 2027.01.05' ) );
		assert_same( true, str_contains( $html, '<td class="aju-fees__amount">1,234,000</td>' ) );
		foreach ( Fees::HEAD as $h ) {
			assert_same( true, str_contains( $html, '<th scope="col">' . esc_html( $h ) . '</th>' ), $h );
		}
		assert_same( 42, substr_count( $html, '<th scope="row">' ) );
		assert_same( true, str_contains( do_blocks( '<!-- wp:aju/fees-table /-->' ), 'aju-fees__table' ), '블록 등록' );
		delete_option( Fees::OPTION );
	}
);

test(
	'Fees — 권한 aju_manage_fees: 직원·원장·관리자는 있고 칼럼 계정은 없다',
	function () {
		foreach ( array( 'staff1' => true, 'director1' => true, 'admin' => true, 'columnbot' => false ) as $login => $want ) {
			$user = get_user_by( 'login', $login );
			assert_same( $want, user_can( $user, Fees::CAPABILITY ), $login );
		}
	}
);
