<?php
/**
 * Title: 홈 — 원내 사진(둘러보기)
 * Slug: aju/home-tour
 * Categories: aju
 * Inserter: no
 * Description: 병원이 준 원내 사진(웹용 사본 — materials/web/approved.json). 가로 스크롤은 목록 상자 안에서만.
 */

defined( 'ABSPATH' ) || exit;
$aju_tour = array(
	array( 'interior/reception.webp', '접수 데스크와 병원 로고 벽' ),
	array( 'interior/consult-room.webp', '진료실' ),
	array( 'interior/corridor.webp', '초음파실로 가는 복도' ),
	array( 'interior/pt-center-entrance.webp', '물리치료센터 입구' ),
	array( 'interior/manual-therapy-rooms.webp', '도수치료실' ),
	array( 'interior/eswt-room.webp', '충격파 치료실' ),
	array( 'interior/pt-room.webp', '물리치료실' ),
	array( 'interior/exercise-room.webp', '운동치료실' ),
);
?>
<!-- wp:group {"tagName":"section","className":"aju-section aju-home-tour","layout":{"type":"default"}} -->
<section class="wp-block-group aju-section aju-home-tour"><!-- wp:group {"tagName":"div","className":"aju-section__inner","layout":{"type":"default"}} -->
<div class="wp-block-group aju-section__inner"><!-- wp:heading -->
<h2 class="wp-block-heading">아주척마디의원 둘러보기</h2>
<!-- /wp:heading -->

<!-- wp:group {"tagName":"div","className":"aju-tour","layout":{"type":"default"}} -->
<div class="wp-block-group aju-tour">
<?php foreach ( $aju_tour as list( $aju_file, $aju_alt ) ) : ?>
<!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"aju-tour__item"} -->
<figure class="wp-block-image size-full aju-tour__item"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/' . $aju_file ) ); ?>" alt="<?php echo esc_attr( $aju_alt ); ?>"/></figure>
<!-- /wp:image -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->

<!-- wp:aju/link {"path":"about/tour","label":"병원 둘러보기"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
