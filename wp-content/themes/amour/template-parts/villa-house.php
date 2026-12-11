<?php
/**
 * The villa page after its details (design/generators/gen_villa.py, EXTRA_A; boards Villa-v2, Villa-v2-b):
 * Five bedrooms — five arched cards, a row that scrolls with a finger on a phone. Logic: assets/js/villa-page.js.
 * The block "How the house works" is gone: there are no floor plans (Kostiantyn, 11.12; docs/edits-11-12.md).
 * Fields: the villa page → Villa (Bedrooms).
 *
 * @package Amour
 */

defined( 'ABSPATH' ) || exit;

$amour_f    = static fn( $name ) => amour_page_field( $name );
$amour_beds = array_values( array_filter( (array) $amour_f( 'villa_bedrooms' ), static fn( $b ) => ! empty( $b['name'] ) ) );
?>
<?php if ( $amour_beds ) : ?>
	<section class="am-villa-beds" data-villa-beds aria-labelledby="am-villa-beds">
		<div class="am-room__in">
			<div class="am-villa-beds__head">
				<h2 id="am-villa-beds" class="am-room__giant am-villa-beds__title"><?php echo esc_html( $amour_f( 'villa_beds_title' ) ); ?></h2>
				<?php if ( $amour_f( 'villa_beds_text' ) ) : ?>
					<p class="am-villa-beds__text"><?php echo esc_html( $amour_f( 'villa_beds_text' ) ); ?></p>
				<?php endif; ?>
			</div>
			<ul class="am-villa-beds__list" data-dock-avoid data-villa-beds-list aria-label="<?php esc_attr_e( 'Bedrooms', 'amour' ); ?>">
				<?php foreach ( $amour_beds as $amour_i => $amour_bed ) : ?>
					<li class="am-villa-bed" style="--i: <?php echo (int) $amour_i; ?>">
						<span class="am-villa-bed__arch">
							<?php
							if ( ! empty( $amour_bed['photo'] ) ) {
								echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core function escapes.
									(int) $amour_bed['photo'],
									'medium_large',
									false,
									array(
										'sizes'    => '(max-width: 760px) 64vw, 240px',
										'loading'  => 'lazy',
										'decoding' => 'async',
									)
								);
							}
							?>
						</span>
						<h3 class="am-villa-bed__name"><?php echo esc_html( $amour_bed['name'] ); ?></h3>
						<?php if ( ! empty( $amour_bed['text'] ) ) : ?>
							<p class="am-villa-bed__text"><?php echo esc_html( $amour_bed['text'] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>
