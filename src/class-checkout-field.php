<?php
/**
 * Checkout field: renders, validates and saves the delivery note.
 *
 * @package DeliveryNotes
 */

namespace DeliveryNotes;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates the delivery note with the classic WooCommerce checkout.
 */
final class Checkout_Field {

	public const FIELD_KEY = 'dnwc_delivery_note';
	public const META_KEY  = '_dnwc_delivery_note';
	public const NONCE     = 'dnwc_delivery_note_nonce';

	/**
	 * Registers hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_after_order_notes', array( self::class, 'render' ) );
		add_action( 'woocommerce_after_checkout_validation', array( self::class, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( self::class, 'save' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( self::class, 'render_admin' ) );
		add_action( 'woocommerce_email_after_order_table', array( self::class, 'render_email' ), 10, 3 );
	}

	/**
	 * Prints the textarea and a nonce on the checkout page.
	 *
	 * @param \WC_Checkout $checkout Checkout object.
	 */
	public static function render( $checkout ): void {
		woocommerce_form_field(
			self::FIELD_KEY,
			array(
				'type'              => 'textarea',
				'class'             => array( 'form-row-wide' ),
				'label'             => __( 'Delivery instructions', 'delivery-notes-for-woocommerce' ),
				'placeholder'       => __( 'Gate code, best time to deliver, landmarks…', 'delivery-notes-for-woocommerce' ),
				'required'          => false,
				'custom_attributes' => array( 'maxlength' => (string) Note_Sanitizer::MAX_LENGTH ),
			),
			$checkout->get_value( self::FIELD_KEY )
		);
		wp_nonce_field( 'dnwc_save_note', self::NONCE );
	}

	/**
	 * Validates nonce and length before the order is created.
	 *
	 * @param array     $data   Posted checkout data.
	 * @param \WP_Error $errors Validation errors.
	 */
	public static function validate( $data, $errors ): void {
		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'dnwc_save_note' ) ) {
			$errors->add( 'dnwc_nonce', __( 'Your session expired. Please reload the checkout and try again.', 'delivery-notes-for-woocommerce' ) );
			return;
		}

		$raw = isset( $_POST[ self::FIELD_KEY ] ) ? wp_unslash( $_POST[ self::FIELD_KEY ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by Note_Sanitizer.
		if ( Note_Sanitizer::is_too_long( $raw ) ) {
			$errors->add(
				'dnwc_too_long',
				sprintf(
					/* translators: %d: maximum number of characters. */
					__( 'Delivery instructions can be at most %d characters.', 'delivery-notes-for-woocommerce' ),
					Note_Sanitizer::MAX_LENGTH
				)
			);
		}
	}

	/**
	 * Stores the clean note on the order through the CRUD API (works with HPOS).
	 *
	 * @param \WC_Order $order Order being created.
	 * @param array     $data  Posted checkout data.
	 */
	public static function save( $order, $data ): void {
		// Nonce already verified in validate(), which runs before order creation.
		$raw  = isset( $_POST[ self::FIELD_KEY ] ) ? wp_unslash( $_POST[ self::FIELD_KEY ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- See validate().
		$note = Note_Sanitizer::clean( $raw );

		if ( '' !== $note ) {
			$order->update_meta_data( self::META_KEY, $note );
		}
	}

	/**
	 * Shows the note under the shipping address in the order screen.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function render_admin( $order ): void {
		$note = (string) $order->get_meta( self::META_KEY );
		if ( '' === $note ) {
			return;
		}
		printf(
			'<p><strong>%s</strong><br>%s</p>',
			esc_html__( 'Delivery instructions:', 'delivery-notes-for-woocommerce' ),
			esc_html( $note )
		);
	}

	/**
	 * Adds the note to order emails.
	 *
	 * @param \WC_Order $order         Order.
	 * @param bool      $sent_to_admin Whether the email goes to the admin.
	 * @param bool      $plain_text    Whether the email is plain text.
	 */
	public static function render_email( $order, $sent_to_admin, $plain_text ): void {
		$note = (string) $order->get_meta( self::META_KEY );
		if ( '' === $note ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Delivery instructions:', 'delivery-notes-for-woocommerce' ) . ' ' . esc_html( $note ) . "\n";
			return;
		}
		printf(
			'<h2>%s</h2><p>%s</p>',
			esc_html__( 'Delivery instructions', 'delivery-notes-for-woocommerce' ),
			esc_html( $note )
		);
	}
}
