<?php
/**
 * Title: 병원 소개(T5)
 * Slug: aju/entity-clinic
 * Categories: aju
 * Post Types: page
 * Description: 병원 엔티티 페이지. H1 → 사실 표(상호·대표원장·전화·주소·주차 — 진료과목은 값이 있을 때만) → 소개 문단. 사실 표의 상호·대표원장·전화·주소 기본값 = 병원 정보 설정(구조화 데이터 MedicalClinic 과 같은 원천) — 바뀌면 함께 고친다.
 */

defined( 'ABSPATH' ) || exit;

$aju_clinic = Aju_Theme_Blocks::clinic();

echo aju_t5_clinic_markup( // phpcs:ignore WordPress.Security.EscapeOutput -- 함수 안에서 글자마다 esc_html.
	array(
		'title' => $aju_clinic['name'],
		'facts' => array_values( array_filter( array(
			array( '상호', $aju_clinic['name'] ),
			array( '대표원장', (string) ( $aju_clinic['representative'] ?? '' ) ),
			array( '진료과목', Aju_Theme_Blocks::SPECIALTY ),
			array( '전화', $aju_clinic['telephone'] ),
			array( '주소', $aju_clinic['addressText'] ),
			array( '주차', Aju_Theme_Blocks::PARKING ),
		), static fn( array $row ): bool => '' !== (string) $row[1] ) ),
		'intro' => array( '[병원 소개 문단 — 병원 자료 원문]' ),
	)
);
