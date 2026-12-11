<?php
/**
 * Weddings and gatherings on the villa page (gen_villa.py, section #events; HANDOFF, section 6: "Long tables,
 * long evenings": праздники и свадьбы, «Plan a gathering», WhatsApp). Since 11.12 on a flat panel with the dinner
 * at sunset in an arch, like the villa block on the Rooms page (components/arch-panel.css; Kostiantyn: the photo
 * under a blue shade looked weak). Once in view the heading rises line by line and the rest fades up
 * (assets/js/villa-page.js); the arch rises with the scroll.
 * The address #gatherings is where "Weddings and gatherings" links lead (home page, villa footer).
 * Fields: the villa page → Villa → Weddings and gatherings; WhatsApp: Hotel settings.
 *
 * @package Amour
 */

defined( 'ABSPATH' ) || exit;

$amour_f     = static fn( $name ) => amour_page_field( $name );
$amour_title = trim( (string) $amour_f( 'villa_events_title' ) );
if ( '' === $amour_title ) {
	return;
}
$amour_lines    = preg_split( '/\R/', $amour_title );
$amour_button   = $amour_f( 'villa_events_button' );
$amour_whatsapp = amour_contacts()['whatsapp'];
$amour_photo    = (int) $amour_f( 'villa_events_photo' );
$amour_facts    = array_filter( (array) $amour_f( 'villa_events_facts' ), static fn( $row ) => ! empty( $row['label'] ) );
?>
<section id="gatherings" class="am-ap am-villa-events" data-villa-events data-dock-avoid aria-labelledby="am-villa-events">
	<div class="am-ap__panel" data-tone="dark">
		<div class="am-ap__text am-villa-events__text">
			<?php if ( $amour_f( 'villa_events_label' ) ) : ?>
				<p class="am-eyebrow am-villa-events__fade"><?php echo esc_html( $amour_f( 'villa_events_label' ) ); ?></p>
			<?php endif; ?>
			<h2 id="am-villa-events" class="am-ap__title am-villa-events__title">
				<?php foreach ( $amour_lines as $amour_i => $amour_line ) : ?>
					<span class="am-villa-events__ln" style="--i: <?php echo (int) $amour_i; ?>"><span><?php echo esc_html( $amour_line ); ?></span></span>
				<?php endforeach; ?>
			</h2>
			<?php if ( $amour_f( 'villa_events_text' ) ) : ?>
				<p class="am-ap__line am-villa-events__fade"><?php echo esc_html( $amour_f( 'villa_events_text' ) ); ?></p>
			<?php endif; ?>
			<?php if ( $amour_facts ) : ?>
				<dl class="am-ap__facts am-villa-events__fade" data-n="<?php echo (int) count( $amour_facts ); ?>">
					<?php foreach ( $amour_facts as $amour_fact ) : ?>
						<div>
							<dt><?php echo esc_html( $amour_fact['label'] ); ?></dt>
							<dd><?php echo esc_html( $amour_fact['value'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
			<div class="am-villa-events__fade"><?php get_template_part( 'template-parts/villa-offer', null, array( 'stay' => true ) ); ?></div>
			<div class="am-ap__actions am-villa-events__fade">
				<?php if ( is_array( $amour_button ) && ! empty( $amour_button['url'] ) ) : ?>
					<a class="am-btn am-ap__go" href="<?php echo esc_url( $amour_button['url'] ); ?>"><?php echo esc_html( $amour_button['title'] ); ?></a>
				<?php endif; ?>
				<?php if ( $amour_whatsapp['url'] ) : ?>
					<a class="am-ap__wa am-villa-events__wa" href="<?php echo esc_url( $amour_whatsapp['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Write on WhatsApp', 'amour' ); ?></a>
				<?php elseif ( '' !== amour_or_placeholder( '', 'x' ) ) : ?>
					<span class="am-ap__wa am-villa-events__wa"><?php echo esc_html( '[' . __( 'Write on WhatsApp', 'amour' ) . ']' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $amour_photo ) : ?>
			<figure class="am-ap__fig">
				<span class="am-ap__arch am-villa-events__arch">
					<?php
					echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core function escapes.
						$amour_photo,
						'large',
						false,
						array(
							'sizes'    => '(max-width: 760px) 440px, (max-width: 1100px) 560px, 760px', // held 1.45× closer (villa.css)
							'loading'  => 'lazy',
							'decoding' => 'async',
						)
					);
					?>
				</span>
				<?php if ( $amour_f( 'villa_events_caption' ) ) : ?>
					<figcaption class="am-villa-events__fade"><?php echo esc_html( $amour_f( 'villa_events_caption' ) ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</div>
</section>
