<?php
/**
 * 비급여 진료비 — 관리 화면 `비급여 진료비`(권한 aju_manage_fees: 직원·원장·관리자)에서 고치면 바로 /guide/fees/ 표에 반영된다.
 * 대표 결정(2026-12-03 "비급여표·진료시간·공지는 직원이 바로 고칠 수 있게") — 진료시간·공지처럼 원장 승인 없음.
 *
 * 값: 옵션 aju_fees = { asof: 'Y-m-d', rows: list<{group, item, amount:int, amountMax:int(범위 금액의 위쪽 값, 없으면 0), unit, vat:'포함'|'별도'|'-'(표기 없음), note}> }.
 *     옵션이 없으면 config/fees.php 초기값(기존 홈페이지 비급여 항목 안내 + 심평원 비급여 진료비용 공개 값을 합친 42항목, 기준일 2026-09-03).
 * 화면: 블록 aju/fees-table(서버 렌더) — 표 머리글 분류·항목·금액(원)·단위·부가세·비고, 표 위에 기준일.
 *       검토 허용 목록(Sources::SEALABLE_BLOCKS)·지문 가림(Fingerprint::MASKED)에 넣어, 금액을 고쳐도 그 쪽의 원장 승인이 풀리지 않는다(진료시간 표와 같은 취급).
 * 저장: admin-post aju_fees_save — POST 만 · 권한 · nonce. 한 줄 = "분류 | 항목 | 금액 | 단위 | 부가세 | 비고"(글상자, 직원이 엑셀처럼 고친다).
 *       줄 형식이 틀리거나(금액이 숫자·"숫자~숫자"가 아님·부가세가 포함/별도/- 가 아님) 의료광고 금지 표현(AdRules — 할인·이벤트 등)이 있으면 아무것도 저장하지 않는다.
 */

namespace Aju\Core;

defined( 'ABSPATH' ) || exit;

final class Fees {
	public const OPTION     = 'aju_fees';
	public const CAPABILITY = 'aju_manage_fees';
	public const PAGE       = 'aju-fees';
	public const NONCE      = 'aju_fees_save';
	public const VAT        = array( '포함', '별도', '-' );
	public const HEAD       = array( '분류', '항목', '금액(원)', '단위', '부가세', '비고' );

	public static function register(): void {
		add_action( 'init', array( self::class, 'registerBlock' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_aju_fees_save', array( self::class, 'save' ) );
	}

	public static function registerBlock(): void {
		register_block_type(
			'aju/fees-table',
			array(
				'api_version'     => 3,
				'title'           => '비급여 진료비 표',
				'category'        => 'widgets',
				'supports'        => array( 'html' => false ),
				'render_callback' => array( self::class, 'tableBlock' ),
			)
		);
	}

	/** @return array{asof: string, rows: list<array{group: string, item: string, amount: int, amountMax: int, unit: string, vat: string, note: string}>} */
	public static function data(): array {
		$default = require dirname( __DIR__ ) . '/config/fees.php';
		$saved   = get_option( self::OPTION, null );
		$data    = is_array( $saved ) && isset( $saved['rows'] ) && is_array( $saved['rows'] ) ? $saved : $default;
		$rows    = array();
		foreach ( (array) $data['rows'] as $r ) {
			if ( ! is_array( $r ) || '' === trim( (string) ( $r['item'] ?? '' ) ) ) {
				continue;
			}
			$rows[] = array(
				'group'     => (string) ( $r['group'] ?? '' ),
				'item'      => (string) $r['item'],
				'amount'    => (int) ( $r['amount'] ?? 0 ),
				'amountMax' => max( 0, (int) ( $r['amountMax'] ?? 0 ) ),
				'unit'      => (string) ( $r['unit'] ?? '' ),
				'vat'       => in_array( $r['vat'] ?? '', self::VAT, true ) ? (string) $r['vat'] : '-',
				'note'      => (string) ( $r['note'] ?? '' ),
			);
		}
		$asof = (string) ( $data['asof'] ?? '' );
		return array(
			'asof' => 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $asof ) ? $asof : (string) $default['asof'],
			'rows' => $rows,
		);
	}

	public static function tableBlock(): string {
		$data = self::data();
		$body = '';
		foreach ( $data['rows'] as $r ) {
			$body .= '<tr><td>' . esc_html( $r['group'] ) . '</td><th scope="row">' . esc_html( $r['item'] ) . '</th><td class="aju-fees__amount">' . esc_html( self::amountText( $r ) ) . '</td><td>'
				. esc_html( $r['unit'] ) . '</td><td>' . esc_html( $r['vat'] ) . '</td><td>' . esc_html( $r['note'] ) . '</td></tr>';
		}
		$head = '';
		foreach ( self::HEAD as $h ) {
			$head .= '<th scope="col">' . esc_html( $h ) . '</th>';
		}
		return '<div class="aju-fees"><p class="aju-fees__asof">기준일 ' . esc_html( str_replace( '-', '.', $data['asof'] ) ) . '</p>'
			. '<figure class="wp-block-table aju-table aju-fees__table"><table><caption>비급여 진료비</caption><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></figure></div>';
	}

	/** 금액 칸 글자 — 한 값이면 "10,000", 범위면 "10,000~50,000". */
	public static function amountText( array $r ): string {
		$from = number_format( (int) ( $r['amount'] ?? 0 ) );
		$max  = (int) ( $r['amountMax'] ?? 0 );
		return $max > (int) ( $r['amount'] ?? 0 ) ? $from . '~' . number_format( $max ) : $from;
	}

	/** 글상자 한 줄 형식으로. */
	public static function toText( array $rows ): string {
		$lines = array();
		foreach ( $rows as $r ) {
			$lines[] = implode( ' | ', array( $r['group'], $r['item'], ( $r['amountMax'] ?? 0 ) > $r['amount'] ? $r['amount'] . '~' . $r['amountMax'] : (string) $r['amount'], $r['unit'], $r['vat'], $r['note'] ) );
		}
		return implode( "\n", $lines );
	}

	/**
	 * 글상자 글 → 행. 문제가 있으면 rows 는 빈 배열이고 errors 에 이유(줄 번호).
	 *
	 * @return array{rows: list<array<string, mixed>>, errors: list<string>}
	 */
	public static function parse( string $text ): array {
		$rows   = array();
		$errors = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $i => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$no    = $i + 1;
			$cells = array_map( 'trim', explode( '|', $line ) );
			if ( count( $cells ) < 5 || count( $cells ) > 6 ) {
				$errors[] = "{$no}번째 줄: 칸이 5~6개여야 합니다(분류 | 항목 | 금액 | 단위 | 부가세 | 비고).";
				continue;
			}
			list( $group, $item, $amount, $unit, $vat ) = $cells;
			$note   = $cells[5] ?? '';
			$digits = str_replace( array( ',', '원', ' ' ), '', $amount );
			if ( '' === $item ) {
				$errors[] = "{$no}번째 줄: 항목 이름이 비었습니다.";
			}
			$range = array();
			if ( 1 !== preg_match( '/^(\d{1,9})(?:[~\-](\d{1,9}))?$/', $digits, $range ) ) {
				$errors[] = "{$no}번째 줄: 금액은 숫자만 적습니다(범위는 10000~50000) — \"{$amount}\".";
				$range    = array( '', '0' );
			} elseif ( isset( $range[2] ) && (int) $range[2] <= (int) $range[1] ) {
				$errors[] = "{$no}번째 줄: 범위 금액은 앞 숫자가 더 작아야 합니다 — \"{$amount}\".";
			}
			if ( ! in_array( $vat, self::VAT, true ) ) {
				$errors[] = "{$no}번째 줄: 부가세 칸은 \"포함\"·\"별도\"·\"-\"(표기 없음) 중 하나입니다 — \"{$vat}\".";
			}
			$bad = AdRules::matches( AdRules::plain( implode( "\n", array( $group, $item, $unit, $note ) ) ) );
			if ( array() !== $bad ) {
				$errors[] = "{$no}번째 줄: 의료광고 금지 표현이 있습니다 — " . implode( ', ', $bad ) . '.';
			}
			$rows[] = array(
				'group'     => $group,
				'item'      => $item,
				'amount'    => (int) $range[1],
				'amountMax' => (int) ( $range[2] ?? 0 ),
				'unit'      => $unit,
				'vat'       => $vat,
				'note'      => $note,
			);
		}
		if ( array() === $rows && array() === $errors ) {
			$errors[] = '항목이 하나도 없습니다.';
		}
		return array(
			'rows'   => array() === $errors ? $rows : array(),
			'errors' => $errors,
		);
	}

	public static function menu(): void {
		add_menu_page( '비급여 진료비', '비급여 진료비', self::CAPABILITY, self::PAGE, array( self::class, 'page' ), 'dashicons-money-alt', 31 );
	}

	public static function save(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( '허용하지 않는 요청입니다.', '', array( 'response' => 405 ) );
		}
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
		$text   = isset( $_POST['aju_fees_rows'] ) ? (string) wp_unslash( $_POST['aju_fees_rows'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parse 가 칸마다 검사, 출력은 esc_html.
		$asof   = isset( $_POST['aju_fees_asof'] ) ? sanitize_text_field( wp_unslash( $_POST['aju_fees_asof'] ) ) : '';
		$parsed = self::parse( $text );
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $asof ) ) {
			$parsed['errors'][] = '기준일은 2026-12-03 같은 날짜 형식입니다.';
		}
		if ( array() !== $parsed['errors'] ) {
			set_transient( 'aju_fees_errors_' . get_current_user_id(), array( 'errors' => $parsed['errors'], 'text' => $text, 'asof' => $asof ), 300 );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=0' ) );
			exit;
		}
		$rows = array();
		foreach ( $parsed['rows'] as $r ) {
			$rows[] = array_map( static fn( $v ) => is_string( $v ) ? sanitize_text_field( $v ) : $v, $r );
		}
		// 저장될 값(태그·인코딩을 정리한 뒤)으로 한 번 더 검사한다 — 정리 과정에서 낱말이 이어 붙는 경우.
		$flat = array();
		array_walk_recursive(
			$rows,
			static function ( $v ) use ( &$flat ): void {
				if ( is_string( $v ) ) {
					$flat[] = $v;
				}
			}
		);
		$bad = AdRules::matches( AdRules::plain( implode( "\n", $flat ) ) );
		if ( array() !== $bad ) {
			set_transient( 'aju_fees_errors_' . get_current_user_id(), array( 'errors' => array( '의료광고 금지 표현: ' . implode( ', ', array_slice( $bad, 0, 5 ) ) ), 'text' => $text, 'asof' => $asof ), 300 );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=0' ) );
			exit;
		}
		update_option( self::OPTION, array( 'asof' => $asof, 'rows' => $rows ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=1' ) );
		exit;
	}

	public static function page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.' ), 403 );
		}
		$data   = self::data();
		$text   = self::toText( $data['rows'] );
		$asof   = $data['asof'];
		$failed = get_transient( 'aju_fees_errors_' . get_current_user_id() );
		echo '<div class="wrap"><h1>비급여 진료비</h1>';
		if ( isset( $_GET['saved'] ) && '1' === $_GET['saved'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success" id="aju-fees-status"><p>저장했습니다 — 홈페이지 비급여 진료비 표에 바로 반영됩니다.</p></div>';
		} elseif ( is_array( $failed ) ) {
			delete_transient( 'aju_fees_errors_' . get_current_user_id() );
			echo '<div class="notice notice-error" id="aju-fees-status"><p>저장하지 않았습니다 — 아래를 고쳐 다시 저장해 주세요.</p><ul>';
			foreach ( (array) $failed['errors'] as $e ) {
				echo '<li>' . esc_html( (string) $e ) . '</li>';
			}
			echo '</ul></div>';
			$text = (string) $failed['text'];
			$asof = (string) $failed['asof'];
		}
		echo '<p>한 줄에 한 항목씩 적습니다: <code>분류 | 항목 | 금액 | 단위 | 부가세 | 비고</code> — 금액은 숫자만(범위는 <code>10000~50000</code>), 부가세는 <code>포함</code>·<code>별도</code>·<code>-</code>(표기 없음). 저장하면 승인 없이 바로 홈페이지에 나갑니다.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::NONCE );
		echo '<input type="hidden" name="action" value="aju_fees_save">';
		echo '<p><label>기준일 <input type="text" name="aju_fees_asof" value="' . esc_attr( $asof ) . '" size="12" required></label></p>';
		echo '<p><textarea name="aju_fees_rows" rows="30" cols="110" class="large-text code" id="aju-fees-rows">' . esc_textarea( $text ) . '</textarea></p>';
		submit_button( '비급여 진료비 저장' );
		echo '</form></div>';
	}
}
