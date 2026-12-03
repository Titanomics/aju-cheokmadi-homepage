<?php
/**
 * Title: 홈 — 진료 철학 3가지
 * Slug: aju/home-philosophy
 * Categories: aju
 * Inserter: no
 * Description: 병원 기획안 1장 "3대 핵심 메시지"를 사실 문장으로 옮김(숫자·효과 단정 없음 — 설계서 §3·§6A). 자세한 글은 병원소개.
 */

defined( 'ABSPATH' ) || exit;
$aju_points = array(
	array( '원인을 찾는 진단', '어깨가 아픈데 원인은 목에 있거나, 다리가 저린데 허리에 문제가 있는 경우가 있습니다. 아픈 곳만 보지 않고 진찰로 원인을 먼저 찾습니다.' ),
	array( '화면으로 보는 치료', '초음파·C-arm 영상으로 바늘 끝의 위치를 확인하며 주사합니다. 초음파 화면은 환자분과 함께 보며 설명합니다.' ),
	array( '스스로 관리하도록 안내', '통증이 줄면 스트레칭과 생활 습관까지 안내합니다. 병원에 오래 다니시게 하는 것이 목표가 아닙니다.' ),
);
?>
<!-- wp:group {"tagName":"section","className":"aju-section aju-home-philosophy","layout":{"type":"default"}} -->
<section class="wp-block-group aju-section aju-home-philosophy"><!-- wp:group {"tagName":"div","className":"aju-section__inner","layout":{"type":"default"}} -->
<div class="wp-block-group aju-section__inner"><!-- wp:heading -->
<h2 class="wp-block-heading">아주척마디의원이 진료하는 방식</h2>
<!-- /wp:heading -->

<!-- wp:group {"tagName":"div","className":"aju-philosophy","layout":{"type":"default"}} -->
<div class="wp-block-group aju-philosophy">
<?php foreach ( $aju_points as list( $aju_title, $aju_text ) ) : ?>
<!-- wp:group {"tagName":"div","className":"aju-philosophy__item","layout":{"type":"default"}} -->
<div class="wp-block-group aju-philosophy__item"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $aju_title ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html( $aju_text ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->

<!-- wp:aju/link {"path":"about","label":"병원소개"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
