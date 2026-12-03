<?php
/**
 * Title: 홈 — 오늘 진료·진료시간
 * Slug: aju/home-hours
 * Categories: aju
 * Inserter: no
 * Description: 진료시간 설정에서 계산하는 블록(aju/today-bar·aju/hours-table)만 쓴다 — 시간을 글로 다시 쓰지 않는다.
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","className":"aju-section aju-home-hours is-tint","layout":{"type":"default"}} -->
<section class="wp-block-group aju-section aju-home-hours is-tint"><!-- wp:group {"tagName":"div","className":"aju-section__inner","layout":{"type":"default"}} -->
<div class="wp-block-group aju-section__inner"><!-- wp:heading -->
<h2 class="wp-block-heading">오늘 진료·진료시간</h2>
<!-- /wp:heading -->

<!-- wp:group {"tagName":"div","className":"aju-hours-grid","layout":{"type":"default"}} -->
<div class="wp-block-group aju-hours-grid"><!-- wp:group {"tagName":"div","className":"aju-hours-today","layout":{"type":"default"}} -->
<div class="wp-block-group aju-hours-today"><!-- wp:paragraph {"className":"aju-eyebrow"} -->
<p class="aju-eyebrow">오늘</p>
<!-- /wp:paragraph -->

<!-- wp:aju/today-bar /-->

<!-- wp:aju/cta {"variant":"inline"} /-->

<!-- wp:aju/link {"path":"guide/hours","label":"진료시간·오시는 길·주차 자세히"} /--></div>
<!-- /wp:group -->

<!-- wp:aju/hours-table /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
