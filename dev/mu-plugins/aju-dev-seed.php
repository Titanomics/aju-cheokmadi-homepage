<?php
/**
 * Plugin Name: aju 홈 예시 시드(로컬 전용)
 * Description: `pnpm dev` 하나로 홈·메뉴·예시 페이지가 보이게 하는 로컬 시드. 배포 대상(wp-content/) 아님 — dev/ 만 Playground 에 마운트된다.
 *
 * dev/blueprint.json 마지막 단계(runPHP)가 aju_dev_seed() 를 한 번 부른다(새 Playground 마다 1회).
 * 원천: content/sitemap.json(Playground 에 /wordpress/wp-content/aju-content 로 마운트 — dev/start.ts).
 *
 * 만드는 것(관리자 계정으로, 이미 있으면 건너뜀):
 *  - sitemap.json 의 페이지: phase 1 은 게시, phase 2(지역 안내·FAQ·용어 사전)는 초안. 허브 6개는 템플릿 page-hub.
 *  - 사실만으로 되는 쪽은 실제 값으로: 병원 소개·의료진 1명·장비·둘러보기·진료시간·오시는 길·비급여 진료비.
 *    출처 = 기존 홈페이지 https://www.xn--oy2bo50abofzya69ew4d.com/ (2026-12-03 실측 — analysis/aju/content/site-survey.md) · 병원 기획안.
 *  - 원고(content/pages/*.md)가 있는 쪽은 그 원고를 그린 결과(content/rendered.json — `pnpm manuscripts`)로 채운다: 진료 상세 14 · 사실 쪽 7.
 *    로컬 시안이라 원장 승인 없이 게시 상태로 넣는다(운영에서는 초안 → 원장 승인).
 *  - /consult/(상담·예약 안내 — 템플릿 page-consult) · 공지 1건.
 * 운영 시드(seed-pages)와 섞지 않는다 — 이 파일은 로컬 Playground 에만 있다.
 */

defined( 'ABSPATH' ) || exit;

if ( 'local' !== wp_get_environment_type() ) {
	return;
}

/** 기존 홈페이지 실측일 — 사실 쪽의 기준일. */
const AJU_DEV_SEED_SOURCE_DATE = '2026-12-03';

function aju_dev_seed( string $sitemap_path ): array {
	if ( 'local' !== wp_get_environment_type() ) {
		throw new RuntimeException( 'aju_dev_seed: 로컬 전용' );
	}
	$raw  = is_file( $sitemap_path ) ? file_get_contents( $sitemap_path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
	$data = false === $raw ? null : json_decode( $raw, true );
	if ( ! is_array( $data ) || ! isset( $data['pages'] ) || ! is_array( $data['pages'] ) ) {
		throw new RuntimeException( "aju_dev_seed: sitemap 을 읽지 못함 ($sitemap_path)" );
	}
	$admin = get_user_by( 'login', 'admin' );
	if ( ! $admin ) {
		throw new RuntimeException( 'aju_dev_seed: admin 계정 없음' );
	}
	wp_set_current_user( $admin->ID );

	$pages = $data['pages'];
	usort( $pages, static fn( array $a, array $b ): int => substr_count( $a['path'], '/' ) <=> substr_count( $b['path'], '/' ) );
	$ids    = array();
	$result = array(
		'created' => array(),
		'skipped' => array(),
	);
	foreach ( $pages as $p ) {
		$path = trim( (string) $p['path'], '/' );
		$ids[ $path ] = aju_dev_seed_page(
			$path,
			(string) $p['title'],
			null === $p['parent'] ? 0 : (int) ( $ids[ trim( (string) $p['parent'], '/' ) ] ?? 0 ),
			2 === (int) ( $p['phase'] ?? 1 ) ? 'draft' : 'publish',
			(int) $p['menu_order'],
			'hub' === $p['kind'] ? 'page-hub' : '',
			aju_dev_seed_content( $path, (string) $p['kind'] ),
			$result
		);
	}
	aju_dev_seed_page( 'consult', '상담·예약 안내', 0, 'publish', 0, '', '', $result );
	aju_dev_seed_notice( $result );
	// 상담 바로가기 초기값(기존 홈페이지 단추와 같은 주소 — 로컬 예시).
	if ( class_exists( 'Aju\Core\Consult\Links' ) && false === get_option( Aju\Core\Consult\Links::OPTION, false ) ) {
		update_option(
			Aju\Core\Consult\Links::OPTION,
			array(
				'naver_booking' => 'https://booking.naver.com/booking/13/bizes/1365083',
				'naver_talk'    => '',
				'kakao_channel' => '',
			),
			false
		);
	}
	$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
	if ( $sample instanceof WP_Post ) {
		wp_delete_post( $sample->ID, true );
		$result['created'][] = '(sample-page 삭제)';
	}
	return $result;
}

function aju_dev_seed_page( string $path, string $title, int $parent, string $status, int $menu_order, string $template, string $content, array &$result ): int {
	$found = get_page_by_path( $path, OBJECT, 'page' );
	if ( $found instanceof WP_Post ) {
		$result['skipped'][] = $path;
		return (int) $found->ID;
	}
	$slug = basename( $path );
	// wp_insert_post 는 받은 값을 wp_unslash 한다 → 블록 속성 JSON 의 역슬래시가 지워지지 않게 wp_slash.
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'page',
				'post_status'   => $status,
				'post_title'    => $title,
				'post_name'     => $slug,
				'post_parent'   => $parent,
				'menu_order'    => $menu_order,
				'post_content'  => $content,
				'page_template' => $template,
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( "aju_dev_seed: $path — " . $id->get_error_message() );
	}
	foreach ( aju_dev_seed_meta( $path ) as $key => $value ) {
		update_post_meta( (int) $id, $key, $value );
	}
	$result['created'][] = $path;
	return (int) $id;
}

/** content/rendered.json(원고를 그린 결과 — tools/manuscripts/render-json.ts). 없으면 빈 배열. */
function aju_dev_seed_rendered(): array {
	static $data = null;
	if ( null === $data ) {
		$file = WP_CONTENT_DIR . '/aju-content/rendered.json';
		$raw  = is_file( $file ) ? file_get_contents( $file ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$json = false === $raw ? null : json_decode( $raw, true );
		$data = is_array( $json ) ? $json : array();
	}
	return $data;
}

function aju_dev_seed_paragraphs( array $lines ): string {
	return implode(
		"\n\n",
		array_map( static fn( string $l ): string => "<!-- wp:paragraph -->\n<p>" . esc_html( $l ) . "</p>\n<!-- /wp:paragraph -->", $lines )
	);
}

/** 의료진 1명(기존 홈페이지 병원소개 /profile — 표기 그대로). */
function aju_dev_seed_doctors(): array {
	return array(
		'park-kwangho' => array(
			'name'      => '박광호',
			'jobTitle'  => '대표원장',
			'specialty' => '응급의학과 전문의',
			'education' => '아주대학교 의과대학 졸업',
			'alumniOf'  => array( '아주대학교 의과대학' ),
			'photo'     => 'park-kwangho-coat.webp',
			'history'   => array(
				array( '수련·경력', array( '분당차병원 응급의학과 전공의', '분당차병원 외래교수', '前 국군대전병원 응급의료센터 과장', '前 경기도의료원 안성병원 응급의료기관 응급실장', '前 평택코끼리마취통증의학과 진료원장' ) ),
				array( '학회', array( '대한일차진료학회 정회원', '대한초음파통증연구회(KUPA) 정회원', '대한근골격초음파학회 정회원', '시리악스 정형외과연구회 회원', '대한임상통증학회 회원', '대한척추신경외과학회 회원', '대한충격파치료학회 회원' ) ),
				array( '이수', array( '대한일차진료학회 통증아카데미 이수', '대한근골격초음파학회 근골격초음파전문가 과정 이수', '대한초음파통증연구회(KUPA) 통증치료과정 이수', '대한신경외과학회 통증유발점주사(TPI) 과정 이수' ) ),
			),
		),
	);
}

/** 장비 사진 4장 — [이름, 쓰임, 파일]. 이름·쓰임만(병원 제공 장비 목록 2026-11-18. 효능·비교 문구는 옮기지 않는다 — 설계서 §6A). 표 14종은 원고(about/equipment)가 그린다. */
function aju_dev_seed_equipment(): array {
	return array(
		array( '초음파 조작부', '근골격계 초음파 검사, 초음파 유도 주사·시술', 'ultrasound.webp' ),
		array( 'C-arm', 'C-arm 유도 신경차단술', 'c-arm.webp' ),
		array( '골밀도검사기', '골밀도 검사', 'bone-density.webp' ),
		array( '충격파 치료기', '체외충격파 치료', 'eswt.webp' ),
	);
}

/** 비급여 진료비(원고가 없을 때만 쓰는 대체 표) — 설정 초기값(aju-core config/fees.php)과 같은 값. [분류, 항목, 금액, 단위]. */
function aju_dev_seed_fees(): array {
	$f = array();
	foreach ( \Aju\Core\Fees::data()['rows'] as $r ) {
		$f[] = array( $r['group'], $r['item'], \Aju\Core\Fees::amountText( $r ), $r['unit'] );
	}
	return $f;
}

/** 페이지 글 — 사실 쪽은 실제 값, 나머지는 자리 표시. */
function aju_dev_seed_content( string $path, string $kind ): string {
	if ( ! function_exists( 'aju_t3_markup' ) || ! class_exists( 'Aju_Theme_Blocks' ) ) {
		return '';
	}
	$c   = Aju_Theme_Blocks::clinic();
	$img = static fn( string $file ): string => get_theme_file_uri( 'assets/img/' . $file );
	$fig = static fn( string $file, string $alt ): string => "<!-- wp:image {\"sizeSlug\":\"full\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"" . esc_url( $img( $file ) ) . '" alt="' . esc_attr( $alt ) . "\"/></figure>\n<!-- /wp:image -->\n\n";
	// 원고(content/pages/*.md)를 그린 결과가 있으면 그것을 쓴다 — 운영 초안과 같은 원고·같은 렌더(content/rendered.json, `pnpm manuscripts`).
	$rendered = aju_dev_seed_rendered();
	if ( isset( $rendered[ $path ] ) ) {
		$html = str_replace( 'https://theme.invalid/aju', untrailingslashit( get_stylesheet_directory_uri() ), (string) $rendered[ $path ]['html'] );
		if ( 'about/tour' === $path ) {
			foreach ( aju_dev_seed_tour() as $t ) {
				$html .= "\n\n" . $fig( 'interior/' . $t[0], $t[1] );
			}
		}
		if ( 'about/equipment' === $path ) {
			foreach ( aju_dev_seed_equipment() as $e ) {
				$html .= "\n\n" . $fig( 'equipment/' . $e[2], $e[0] );
			}
		}
		if ( 'guide/hours' === $path ) {
			$html = "<!-- wp:aju/today-bar /-->\n\n" . $html . "\n\n<!-- wp:heading {\"anchor\":\"map\"} -->\n<h2 class=\"wp-block-heading\" id=\"map\">오시는 길</h2>\n<!-- /wp:heading -->\n\n<!-- wp:aju/location /-->";
		}
		return $html;
	}
	$doctors = aju_dev_seed_doctors();
	if ( str_starts_with( $path, 'about/doctors/' ) && isset( $doctors[ basename( $path ) ] ) ) {
		$d = $doctors[ basename( $path ) ];
		return aju_t5_doctor_markup(
			array(
				'title'      => $d['name'] . ' ' . $d['jobTitle'],
				'photo'      => array(
					'src' => $img( 'doctors/' . $d['photo'] ),
					'alt' => $d['name'] . ' ' . $d['jobTitle'],
				),
				'career'     => array(
					array( '직함', $d['jobTitle'] ),
					array( '전문의', $d['specialty'] ),
					array( '학력', $d['education'] ),
				),
				'history'    => $d['history'],
				'philosophy' => array(),
			)
		) . "\n\n" . aju_dev_seed_paragraphs( array( '이력 출처: 아주척마디의원 기존 홈페이지 병원소개(2026-12-03 기준).' ) );
	}
	switch ( $path ) {
		case 'about':
			return aju_t5_clinic_markup(
				array(
					'title' => $c['name'],
					'facts' => array_values(
						array_filter(
							array(
								array( '상호', (string) ( $c['legalName'] ?? $c['name'] ) ),
								array( '대표원장', (string) ( $c['representative'] ?? '' ) ),
								array( '진료과목', Aju_Theme_Blocks::SPECIALTY ),
								array( '전화', $c['telephone'] ),
								array( '팩스', (string) ( $c['fax'] ?? '' ) ),
								array( '주소', $c['addressText'] ),
								array( '주차', Aju_Theme_Blocks::PARKING ),
							),
							static fn( array $row ): bool => '' !== (string) $row[1]
						)
					),
					// 기존 홈페이지 원장 인사와 병원 기획안 "3대 핵심 메시지"에서 사실·다짐 문장만(비교·보장 표현은 옮기지 않음).
					'intro' => array(
						'통증, 원인부터 찾습니다.',
						'아픈 곳만 보지 않고 진찰로 원인을 먼저 찾습니다.',
						'초음파·C-arm 영상으로 바늘 끝의 위치를 확인하며 주사하고, 초음파 화면은 환자분과 함께 보며 설명합니다.',
						'통증이 줄면 스트레칭과 생활 습관까지 안내합니다.',
					),
				)
			);
		case 'about/doctors':
			return aju_t5_team_markup(
				array(
					'title' => '의료진 소개',
					'intro' => array(
						'아주척마디의원은 박광호 대표원장(응급의학과 전문의)이 진료합니다.',
						'진료, 초음파 검사, 치료 계획, 시술을 대표원장이 직접 합니다.',
					),
				)
			);
		case 'about/equipment':
			$rows = array();
			foreach ( aju_dev_seed_equipment() as $e ) {
				$rows[] = array( $e[0], $e[1] );
			}
			$pics = '';
			foreach ( aju_dev_seed_equipment() as $e ) {
				$pics .= $fig( 'equipment/' . $e[2], $e[0] );
			}
			return aju_t4_markup(
				array(
					'table'   => array(
						'caption' => '아주척마디의원이 쓰는 영상 진단·치료 장비',
						'head'    => array( '장비', '쓰는 곳' ),
						'rows'    => $rows,
					),
					'notes'   => array( '초음파 검사 화면은 환자분과 함께 보며 설명합니다.' ),
					'contact' => '문의 ' . $c['telephone'],
				)
			) . "\n\n" . $pics;
		case 'about/tour':
			$out = '';
			foreach ( aju_dev_seed_tour() as $t ) {
				$out .= $fig( 'interior/' . $t[0], $t[1] );
			}
			return $out;
		case 'guide/hours':
			$transit = '';
			foreach ( (array) ( $c['transit'] ?? array() ) as $label => $text ) {
				$transit .= "<!-- wp:paragraph -->\n<p><strong>" . esc_html( $label ) . '</strong> ' . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->\n\n";
			}
			return "<!-- wp:aju/today-bar /-->\n\n<!-- wp:aju/hours-table /-->\n\n"
				. aju_dev_seed_paragraphs( array( '토요일은 점심시간 없이 14:00까지 진료하고, 일요일·공휴일은 휴진합니다.' ) ) . "\n\n"
				. "<!-- wp:heading {\"anchor\":\"map\"} -->\n<h2 class=\"wp-block-heading\" id=\"map\">오시는 길</h2>\n<!-- /wp:heading -->\n\n<!-- wp:aju/location /-->\n\n"
				. $transit
				. "<!-- wp:paragraph -->\n<p><strong>주차</strong> " . esc_html( Aju_Theme_Blocks::PARKING ) . "</p>\n<!-- /wp:paragraph -->";
		case 'guide/fees':
			return aju_t4_markup(
				array(
					'table'   => array(
						'caption' => '비급여 진료비(원)',
						'head'    => array( '분류', '항목', '금액(원)', '단위' ),
						'rows'    => aju_dev_seed_fees(),
					),
					'notes'   => array( '치료 부위와 범위, 시간에 따라 비용이 달라질 수 있습니다. 진찰 뒤에 안내해 드립니다.' ),
					'contact' => '문의 ' . $c['telephone'],
				)
			);
		case 'injection/manual-therapy':
			return function_exists( 'aju_t2_markup' ) ? aju_t2_markup( aju_dev_seed_t2() ) : '';
		case 'guide/first-visit':
			return aju_t3_markup( aju_dev_seed_t3() );
	}
	if ( 'hub' === $kind ) {
		$line = Aju_Theme_Blocks::CLINIC_LINES[ $path ] ?? '';
		return '' !== $line ? aju_dev_seed_paragraphs( array( $line ) ) : '';
	}
	return aju_dev_seed_paragraphs( array( '[원고 준비 중 — 로컬 시안용 자리 표시입니다. 진료 원고는 공신력 있는 출처 확인과 원장 검토를 거쳐 채웁니다.]' ) );
}

/** 둘러보기 10장 — [파일, 대체 글자]. 원천 = 병원이 준 원내 사진(materials/web/approved.json — analysis/aju/content/photo-inventory.md). */
function aju_dev_seed_tour(): array {
	$out = array();
	foreach ( array(
		'reception.webp'            => '접수 데스크와 병원 로고 벽',
		'consult-room.webp'         => '진료실',
		'corridor.webp'             => '초음파실로 가는 복도',
		'pt-center-entrance.webp'   => '물리치료센터 입구',
		'pt-room.webp'              => '물리치료실',
		'pt-room-2.webp'            => '물리치료실 치료 침대',
		'manual-therapy-rooms.webp' => '도수치료실',
		'exercise-room.webp'        => '운동치료실',
		'eswt-room.webp'            => '충격파 치료실',
		'building.webp'             => '우성메디피아 건물 외관',
	) as $file => $place ) {
		$out[] = array( $file, '아주척마디의원 ' . $place );
	}
	return $out;
}

/** T2 예시(원고가 없을 때만) — 도수치료(기존 홈페이지 도수치료클리닉의 과정·대상. 원고에 없는 칸은 비운다). */
function aju_dev_seed_t2(): array {
	return array(
		'title'     => '도수치료는 어떤 순서로 하나요?',
		'answer'    => array(
			'의사가 진찰해 도수치료가 맞는 상태인지 확인한 뒤, 도수치료사가 자세와 움직임을 평가하고 치료합니다.',
			'치료 뒤에는 자세 교육과 운동을 안내합니다.',
			'치료 뒤 하루 이틀 근육통이나 뻐근함이 생길 수 있습니다.',
		),
		'headings'  => array(
			'principle' => '도수치료란',
			'process'   => '치료 과정',
			'compare'   => '도수치료와 신장분사치료',
			'info'      => '진료 정보',
		),
		'principle' => array(
			'도수치료는 도수치료사가 손으로 관절과 근육을 다루는 치료입니다.',
		),
		'process'   => array(
			'의사 진찰 — 진찰과 검사로 도수치료가 맞는 상태인지 확인합니다.',
			'치료사 평가 — 자세와 움직임을 평가합니다.',
			'도수치료 — 손으로 관절과 근육을 다룹니다.',
			'운동 안내 — 자세 교육과 운동을 안내합니다.',
		),
		'compare'   => array(
			'caption' => '기존 홈페이지 기준',
			'head'    => array( '항목', '도수치료', '신장분사치료' ),
			'rows'    => array(
				array( '방법', '치료사가 손으로 관절과 근육을 다룸', '근육을 냉각 스프레이로 식히며 늘림' ),
			),
			'notes'   => array( '치료 반응과 필요한 횟수는 사람마다 다릅니다.' ),
		),
		'sideEffects' => array(
			'치료 뒤 하루 이틀 근육통이나 뻐근함, 피로감이 생길 수 있습니다. 통증이 심해지거나 저림·어지러움이 생기면 치료사나 의사에게 바로 알려 주세요.',
			'골절·염증이 의심되거나 신경 증상이 뚜렷한 경우에는 도수치료를 하지 않거나 방법을 바꿉니다. 치료 반응과 필요한 횟수는 사람마다 다릅니다.',
		),
		'aftercare'   => array( '치료 당일에는 무리한 운동을 피합니다.', '안내받은 운동과 자세를 집에서도 이어 갑니다.', '달라진 점을 다음 치료 때 알려 주세요.' ),
		'info'      => array(
			array( '치료 공간', '도수치료실, 운동치료실' ),
			array( '건강보험', '비급여 진료입니다' ),
			array( '비용', '진찰 뒤 안내 (비급여 진료비 표 참고)' ),
		),
		'faq'       => array(
			array( '도수치료는 누가 하나요?', '도수치료사가 합니다. 치료 전에 의사가 진찰해 도수치료가 맞는 상태인지 확인합니다.' ),
			array( '치료 뒤 아플 수 있나요?', '하루 이틀 근육통이나 뻐근함이 생길 수 있습니다. 통증이 심해지면 알려 주세요.' ),
			array( '비용은 어디서 보나요?', '비급여 진료비 표에서 확인하실 수 있습니다.' ),
		),
	);
}

/** T3 예시(2차 지역 안내 쪽 자리 — 초안) — 허리가 아플 때 바로 병원에 가야 하는 증상(원고 척추 3쪽의 응급 신호 문장). */
function aju_dev_seed_t3(): array {
	return array(
		'title'     => '허리가 아플 때 바로 병원에 가야 하는 증상은 무엇인가요?',
		'answer'    => '다리에 힘이 빠지거나 대소변을 보기 어려워지면 미루지 말고 바로 진료를 받으세요.',
		'basis'     => array(
			'caption' => '진료 원고(허리디스크·척추관협착증)의 응급 신호',
			'head'    => array( '증상', '할 일' ),
			'rows'    => array(
				array( '팔다리에 힘이 빠진다', '바로 진료' ),
				array( '감각이 둔해지는 범위가 넓어진다', '바로 진료' ),
				array( '대소변을 보기 어렵다', '바로 진료' ),
			),
		),
		'questions' => array(),
		'urgent'    => array(
			'intro' => '',
			'items' => array( '다리에 힘이 빠지거나 대소변을 보기 어려워지면 수술이 가능한 병원의 진료가 필요할 수 있습니다.' ),
		),
	);
}

/** 공지 1건 — 진료시간 안내(진료시간 설정과 같은 값). 이미 있으면 건너뜀. */
function aju_dev_seed_notice( array &$result ): void {
	$title = '진료시간 안내 — 평일 19시, 토요일 14시까지';
	$cat   = get_term_by( 'slug', 'notices', 'category' );
	if ( ! $cat ) {
		throw new RuntimeException( 'aju_dev_seed: 공지 카테고리(notices) 없음' );
	}
	$existing = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'title'          => $title,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( array() !== $existing ) {
		$result['skipped'][] = 'notice#hours';
		return;
	}
	$id = wp_insert_post(
		array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_title'    => $title,
			'post_name'     => 'hours-guide',
			'post_date'     => '2026-12-03 09:00:00',
			'post_category' => array( (int) $cat->term_id ),
			'post_content'  => aju_dev_seed_paragraphs(
				array(
					'평일 09:00~19:00 / 토요일 09:00~14:00(점심시간 없이 진료)',
					'평일 점심시간 13:00~14:00',
					'일요일·공휴일은 휴진합니다.',
				)
			),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( 'aju_dev_seed: 공지 — ' . $id->get_error_message() );
	}
	$result['created'][] = 'notice#hours';
}

/** 경로 → 페이지 메타(만들 때 한 번). */
function aju_dev_seed_meta( string $path ): array {
	$rendered = aju_dev_seed_rendered();
	if ( isset( $rendered[ $path ]['meta'] ) && is_array( $rendered[ $path ]['meta'] ) ) {
		return $rendered[ $path ]['meta'] + ( 'clinic' === ( $rendered[ $path ]['kind'] ?? '' ) ? array( 'aju_kind' => 'clinic' ) : array() );
	}
	$doctors = aju_dev_seed_doctors();
	if ( str_starts_with( $path, 'about/doctors/' ) && isset( $doctors[ basename( $path ) ] ) ) {
		$d = $doctors[ basename( $path ) ];
		return array(
			'aju_physician' => array(
				'name'             => $d['name'],
				'jobTitle'         => $d['jobTitle'],
				'medicalSpecialty' => 'Emergency',
				'alumniOf'         => $d['alumniOf'],
			),
		);
	}
	if ( in_array( $path, array( 'about/equipment', 'guide/fees', 'guide/hours', 'injection/manual-therapy', 'guide/first-visit' ), true ) ) {
		return array( 'aju_data_asof' => AJU_DEV_SEED_SOURCE_DATE );
	}
	return array();
}

/**
 * Rank Math 설정 병합(Task 9, 로컬 전용) — dev/rank-math-settings.json(블루프린트가 /wordpress/wp-content 로 복사)의 키만 기존 값 위에 덮는다.
 * modules.on/off = 켤·끌 모듈, general·titles·sitemap = 바꿀 키만. Rank Math '설정 가져오기'는 묶음을 통째로 바꿔 쓰므로 쓰지 않는다.
 *
 * @return array{modules: list<string>, changed: list<string>}
 */
function aju_dev_rank_math_settings( string $path ): array {
	if ( 'local' !== wp_get_environment_type() ) {
		throw new RuntimeException( 'aju_dev_rank_math_settings: 로컬 전용' );
	}
	$raw  = is_file( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
	$data = false === $raw ? null : json_decode( $raw, true );
	if ( ! is_array( $data ) || ! isset( $data['modules']['on'], $data['modules']['off'] ) ) {
		throw new RuntimeException( "aju_dev_rank_math_settings: 설정 파일을 읽지 못함 ($path)" );
	}
	$modules = array_values( array_diff( (array) get_option( 'rank_math_modules', array() ), (array) $data['modules']['off'] ) );
	$modules = array_values( array_unique( array_merge( $modules, (array) $data['modules']['on'] ) ) );
	update_option( 'rank_math_modules', $modules );
	$changed = array();
	foreach ( array( 'general', 'titles', 'sitemap' ) as $group ) {
		if ( empty( $data[ $group ] ) || ! is_array( $data[ $group ] ) ) {
			continue;
		}
		$option = 'rank-math-options-' . $group;
		update_option( $option, array_merge( (array) get_option( $option, array() ), $data[ $group ] ) );
		foreach ( array_keys( $data[ $group ] ) as $key ) {
			$changed[] = "$group.$key";
		}
	}
	return array(
		'modules' => $modules,
		'changed' => $changed,
	);
}
