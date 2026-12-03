<?php
/**
 * Title: 홈 — 히어로(사진 + 병원 이름·슬로건·사실 3개·버튼)
 * Slug: aju/home-hero
 * Categories: aju
 * Inserter: no
 * Description: 글자 이미지 없이 HTML 글자. 첫 줄 = H1(병원 이름), 다음 = 병원 정의 한 문장(aju/clinic-definition — config/clinic.php). 슬로건·뒷모습 상담 사진 = 2026-12-04 대표 승인(얼굴·개인정보 없음, A27A2680 원본 그대로).
 */

defined( 'ABSPATH' ) || exit;
$aju_img = esc_url( get_theme_file_uri( 'assets/img/doctors/park-kwangho-consultation.jpg' ) );
?>
<!-- wp:group {"tagName":"section","className":"aju-section aju-home-hero","layout":{"type":"default"}} -->
<section class="wp-block-group aju-section aju-home-hero"><!-- wp:group {"tagName":"div","className":"aju-hero","layout":{"type":"default"}} -->
<div class="wp-block-group aju-hero"><!-- wp:group {"tagName":"div","className":"aju-hero__text","layout":{"type":"default"}} -->
<div class="wp-block-group aju-hero__text"><!-- wp:heading {"level":1,"className":"aju-hero__title"} -->
<h1 class="wp-block-heading aju-hero__title">아주척마디의원</h1>
<!-- /wp:heading -->

<!-- wp:aju/clinic-definition /-->

<!-- wp:paragraph {"className":"aju-hero__lead"} -->
<p class="aju-hero__lead">통증, 원인부터 찾습니다</p>
<!-- /wp:paragraph -->

<!-- wp:group {"tagName":"div","className":"aju-hero__facts","layout":{"type":"default"}} -->
<div class="wp-block-group aju-hero__facts"><!-- wp:aju/topbar-note /-->

<!-- wp:paragraph -->
<p>초음파 화면을 함께 보며 설명합니다</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>비전동 이곡사거리 우성메디피아 5층</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:aju/cta {"variant":"hero"} /--></div>
<!-- /wp:group -->

<!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"aju-hero__media"} -->
<figure class="wp-block-image size-full aju-hero__media"><img src="<?php echo $aju_img; // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url 위 ?>" alt="환자에게 자료를 보며 설명하는 박광호 대표원장"/></figure>
<!-- /wp:image --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
