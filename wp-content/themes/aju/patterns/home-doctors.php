<?php
/**
 * Title: 홈 — 의료진
 * Slug: aju/home-doctors
 * Categories: aju
 * Inserter: no
 * Description: 원장 1명(이름·직함·전문의 과목·학력 — 기존 홈페이지 병원소개 표기 그대로). 자세한 이력은 원장 페이지.
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","className":"aju-section aju-home-doctors","layout":{"type":"default"}} -->
<section class="wp-block-group aju-section aju-home-doctors"><!-- wp:group {"tagName":"div","className":"aju-section__inner","layout":{"type":"default"}} -->
<div class="wp-block-group aju-section__inner"><!-- wp:heading -->
<h2 class="wp-block-heading">의료진</h2>
<!-- /wp:heading -->

<!-- wp:group {"tagName":"div","className":"aju-doctors","layout":{"type":"default"}} -->
<div class="wp-block-group aju-doctors"><!-- wp:group {"tagName":"div","className":"aju-doctor","layout":{"type":"default"}} -->
<div class="wp-block-group aju-doctor"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"aju-doctor__photo"} -->
<figure class="wp-block-image size-full aju-doctor__photo"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/img/doctors/park-kwangho-coat.webp' ) ); ?>" alt="박광호 대표원장"/></figure>
<!-- /wp:image -->

<!-- wp:group {"tagName":"div","className":"aju-doctor__text","layout":{"type":"default"}} -->
<div class="wp-block-group aju-doctor__text"><!-- wp:paragraph {"className":"aju-doctor__role"} -->
<p class="aju-doctor__role">대표원장</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3,"className":"aju-doctor__name"} -->
<h3 class="wp-block-heading aju-doctor__name">박광호</h3>
<!-- /wp:heading -->

<!-- wp:list {"className":"aju-doctor__creds"} -->
<ul class="wp-block-list aju-doctor__creds"><!-- wp:list-item -->
<li>응급의학과 전문의</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>아주대학교 의과대학 졸업</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>분당차병원 응급의학과 전공의</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:aju/link {"path":"about/doctors/park-kwangho","label":"박광호 대표원장 소개"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
