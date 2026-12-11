<?php
/**
 * The villa's price and Booking.com score in one line (the arch panels: Rooms page, Weddings and gatherings).
 * The price from the villa page, the score and its page from Hotel settings (amour_villa_offer()).
 * $args['stay']: say that the price is for the stay (in the gatherings, so it is not read as the event's price).
 *
 * @package Amour
 */

defined( 'ABSPATH' ) || exit;

$amour_offer = amour_villa_offer();
$amour_stay  = ! empty( $args['stay'] );
if ( '' === $amour_offer['price'] && '' === $amour_offer['score'] ) {
	return;
}
?>
<p class="am-ap__offer">
	<?php if ( '' !== $amour_offer['price'] ) : ?>
		<span class="am-ap__price">
			<?php
			echo esc_html(
				sprintf(
					$amour_stay
						/* translators: %s: price in euros. */
						? __( 'Stay from €%s a night for the whole villa', 'amour' )
						/* translators: %s: price in euros. */
						: __( 'From €%s a night for the whole villa', 'amour' ),
					$amour_offer['price']
				)
			);
			?>
		</span>
	<?php endif; ?>
	<?php
	if ( '' !== $amour_offer['score'] ) :
		/* translators: %s: score out of 10, e.g. 9.5 */
		$amour_score = sprintf( __( '%s out of 10 on Booking.com', 'amour' ), $amour_offer['score'] );
		?>
		<?php if ( $amour_offer['url'] ) : ?>
			<a href="<?php echo esc_url( $amour_offer['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $amour_score ); ?></a>
		<?php else : ?>
			<span><?php echo esc_html( $amour_score ); ?></span>
		<?php endif; ?>
	<?php endif; ?>
</p>
