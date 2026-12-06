<?php
/**
 * Shared save logic and fields for the Add and Edit membership level screens.
 *
 * @package Wine_Club_Connection
 * @since   2.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wine_Club_Level_Form {

	/**
	 * Validate and save the posted level. Returns an error message, or ''
	 * on success. The caller has already verified the nonce.
	 *
	 * @param int $id Existing tier id, or 0 to create.
	 * @return array{0:string,1:int} Error message and saved id.
	 */
	public static function save( $id = 0 ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by the caller.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return array( __( 'You do not have permission to change membership levels.', 'wine-club' ), 0 );
		}

		$name        = isset( $_POST['membershipName'] ) ? sanitize_text_field( wp_unslash( $_POST['membershipName'] ) ) : '';
		$discount    = isset( $_POST['membershipOrderDiscount'] ) ? min( 100, max( 0, absint( $_POST['membershipOrderDiscount'] ) ) ) : 0;
		$method      = isset( $_POST['membershipShippingMethod'] ) ? sanitize_key( wp_unslash( $_POST['membershipShippingMethod'] ) ) : '';
		$flat        = isset( $_POST['shippingFlatRatePrice'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['shippingFlatRatePrice'] ) ) ) : '';
		$description = isset( $_POST['membershipDescription'] ) ? sanitize_textarea_field( wp_unslash( $_POST['membershipDescription'] ) ) : '';
		$emailTitle  = isset( $_POST['emailTitle'] ) ? sanitize_text_field( wp_unslash( $_POST['emailTitle'] ) ) : '';
		$emailText   = isset( $_POST['emailText'] ) ? sanitize_textarea_field( wp_unslash( $_POST['emailText'] ) ) : '';
		$categories  = isset( $_POST['wineClubDiscountCategories'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['wineClubDiscountCategories'] ) ) ) ) : array();
		// phpcs:enable

		if ( '' === $flat ) {
			$flat = '0';
		}

		if ( '' === $name ) {
			return array( __( 'Membership name is required.', 'wine-club' ), 0 );
		}
		if ( ! is_numeric( $flat ) ) {
			return array( __( 'The flat rate price has to be a number.', 'wine-club' ), 0 );
		}
		if ( '' === $emailTitle ) {
			return array( __( 'Email title is required.', 'wine-club' ), 0 );
		}
		if ( '' === $emailText ) {
			return array( __( 'Email message is required.', 'wine-club' ), 0 );
		}

		$existing = $id ? MembershipLevels::find( $id ) : null;
		$imageUrl = $existing ? (string) $existing->imageUrl : '';

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the caller.
		if ( ! empty( $_FILES['imageUrl']['name'] ) ) {
			if ( ! function_exists( 'wp_handle_upload' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			$upload = wp_handle_upload(
				$_FILES['imageUrl'], // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- checked by wp_handle_upload().
				array(
					'test_form' => false,
					'mimes'     => array(
						'jpg|jpeg|jpe' => 'image/jpeg',
						'png'          => 'image/png',
						'gif'          => 'image/gif',
						'webp'         => 'image/webp',
					),
				)
			);
			if ( isset( $upload['error'] ) ) {
				return array( $upload['error'], 0 );
			}
			$imageUrl = $upload['url'];
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the caller.
		if ( ! empty( $_POST['removeImage'] ) ) {
			$imageUrl = '';
		}

		$data = array(
			'name'                  => $name,
			'orderDiscount'         => $discount,
			'shippingMethod'        => $method,
			'shippingFlatRatePrice' => $flat,
			'discountCategories'    => serialize( $categories ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- existing storage format.
			'description'           => $description,
			'emailTitle'            => $emailTitle,
			'imageUrl'              => esc_url_raw( $imageUrl ),
			'emailText'             => $emailText,
		);

		global $wpdb;
		$table = $wpdb->prefix . 'wineClubMembershipLevels';
		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'id' => (int) $existing->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			do_action( 'wineClubNameUpdated', (int) $existing->id, $existing->name, $name );
			return array( '', (int) $existing->id );
		}
		$wpdb->insert( $table, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array( '', (int) $wpdb->insert_id );
	}

	/**
	 * The value to show in a field: what was just posted (after an error), or the saved value.
	 *
	 * @param string      $key   Post key.
	 * @param object|null $level Saved tier.
	 * @param string      $prop  Tier property.
	 * @param string      $def   Default.
	 * @return string
	 */
	public static function value( $key, $level, $prop, $def = '' ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- redisplay only; every output is escaped.
		if ( isset( $_POST[ $key ] ) ) {
			return sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
		}
		// phpcs:enable
		return $level ? (string) $level->$prop : $def;
	}

	/**
	 * Print the shared form, as template cards.
	 *
	 * 2.1.0: grouped into the cards Club Connection Pro 7.0 uses: the club,
	 * shipping, and the welcome email.
	 *
	 * @param object|null $level Saved tier, or null when adding.
	 */
	public static function fields( $level ) {
		$discount = (int) self::value( 'membershipOrderDiscount', $level, 'orderDiscount', '0' );
		$method   = self::value( 'membershipShippingMethod', $level, 'shippingMethod', '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- redisplay only.
		$checked  = isset( $_POST['wineClubDiscountCategories'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['wineClubDiscountCategories'] ) ) : Wine_Club_Helpers::discountCategoryIds( $level );
		$all_categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'orderby'    => 'name',
				'hide_empty' => false,
			)
		);
		?>
		<section class="cc-card" aria-labelledby="cc-club-h">
			<div class="cc-card__head">
				<div>
					<h2 id="cc-club-h"><?php esc_html_e( 'The club', 'wine-club' ); ?></h2>
					<p><?php esc_html_e( 'What members see in My Account, and what they pay.', 'wine-club' ); ?></p>
				</div>
			</div>
			<div class="cc-card__body">
				<div class="cc-field">
					<label for="membershipName"><?php esc_html_e( 'Club name', 'wine-club' ); ?></label>
					<input type="text" id="membershipName" name="membershipName" required value="<?php echo esc_attr( self::value( 'membershipName', $level, 'name' ) ); ?>" placeholder="<?php esc_attr_e( 'Reserve Club', 'wine-club' ); ?>">
				</div>
				<div class="cc-field">
					<label for="membershipOrderDiscount"><?php esc_html_e( 'Member discount', 'wine-club' ); ?></label>
					<select name="membershipOrderDiscount" id="membershipOrderDiscount" aria-describedby="membershipOrderDiscount-help">
						<?php for ( $i = 0; $i <= 100; $i++ ) : ?>
							<option value="<?php echo (int) $i; ?>" <?php selected( $discount, $i ); ?>>
								<?php
								if ( 100 === $i ) {
									esc_html_e( 'Free (100%)', 'wine-club' );
								} elseif ( 0 === $i ) {
									esc_html_e( 'No discount', 'wine-club' );
								} else {
									echo esc_html( $i . '%' );
								}
								?>
							</option>
						<?php endfor; ?>
					</select>
					<span class="cc-help" id="membershipOrderDiscount-help"><?php esc_html_e( 'Off the shelf price, whenever a member shops signed in.', 'wine-club' ); ?></span>
				</div>
				<fieldset class="cc-fieldset" aria-describedby="cc-cats-help">
					<legend class="cc-legend"><?php esc_html_e( 'The discount covers', 'wine-club' ); ?></legend>
					<span class="cc-help" id="cc-cats-help"><?php esc_html_e( 'Pick at least one category, or the discount applies to nothing.', 'wine-club' ); ?></span>
					<div class="cc-cats">
						<?php
						if ( ! is_wp_error( $all_categories ) ) {
							foreach ( $all_categories as $cat ) {
								printf(
									'<label class="cc-check"><input type="checkbox" name="wineClubDiscountCategories[]" value="%1$d" %2$s><span>%3$s</span></label>',
									(int) $cat->term_id,
									checked( in_array( (int) $cat->term_id, $checked, true ), true, false ),
									esc_html( $cat->name )
								);
							}
						}
						?>
					</div>
				</fieldset>
				<div class="cc-field cc-field--wide">
					<label for="membershipDescription"><?php esc_html_e( 'Description', 'wine-club' ); ?></label>
					<textarea class="cc-textarea" name="membershipDescription" id="membershipDescription" rows="4" aria-describedby="membershipDescription-help"><?php echo esc_textarea( self::value( 'membershipDescription', $level, 'description' ) ); ?></textarea>
					<span class="cc-help" id="membershipDescription-help"><?php esc_html_e( 'The club\'s benefits. Members see it in My Account and in their welcome email.', 'wine-club' ); ?></span>
				</div>
			</div>
		</section>

		<section class="cc-card" aria-labelledby="cc-ship-h">
			<div class="cc-card__head">
				<div>
					<h2 id="cc-ship-h"><?php esc_html_e( 'Shipping', 'wine-club' ); ?></h2>
					<p>
						<?php
						printf(
							/* translators: %s: link to Shipping Settings */
							esc_html__( 'Which methods this club sees at checkout is set under %s.', 'wine-club' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=wine-club-connection-shipping-settings' ) ) . '">' . esc_html__( 'Shipping Settings', 'wine-club' ) . '</a>'
						);
						?>
					</p>
				</div>
			</div>
			<div class="cc-card__body">
				<div class="cc-field">
					<label for="membershipShippingMethod"><?php esc_html_e( 'Default shipping method', 'wine-club' ); ?></label>
					<select id="membershipShippingMethod" name="membershipShippingMethod" aria-describedby="membershipShippingMethod-help">
						<?php
						foreach ( WC()->shipping()->get_shipping_methods() as $a ) {
							if ( 'yes' === $a->enabled ) {
								printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $a->id ), selected( $method, $a->id, false ), esc_html( $a->method_title ) );
							}
						}
						?>
					</select>
					<span class="cc-help" id="membershipShippingMethod-help"><?php esc_html_e( 'Club Connection Pro uses it for this club\'s shipments.', 'wine-club' ); ?></span>
				</div>
				<div class="cc-field <?php echo 'flat_rate' !== $method ? 'hideField' : ''; ?>" id="shippingFlatRatePrice">
					<label for="shippingFlatRatePriceInput"><?php esc_html_e( 'Flat rate price', 'wine-club' ); ?></label>
					<input type="text" id="shippingFlatRatePriceInput" name="shippingFlatRatePrice" inputmode="decimal" value="<?php echo esc_attr( self::value( 'shippingFlatRatePrice', $level, 'shippingFlatRatePrice', '0' ) ); ?>" aria-describedby="shippingFlatRatePriceInput-help">
					<span class="cc-help" id="shippingFlatRatePriceInput-help"><?php esc_html_e( 'A number, without the currency sign.', 'wine-club' ); ?></span>
				</div>
			</div>
		</section>

		<section class="cc-card" aria-labelledby="cc-email-h">
			<div class="cc-card__head">
				<div>
					<h2 id="cc-email-h"><?php esc_html_e( 'Welcome email', 'wine-club' ); ?></h2>
					<p><?php esc_html_e( 'Sent when a customer joins. It uses your store\'s email design from WooCommerce > Settings > Emails.', 'wine-club' ); ?></p>
				</div>
			</div>
			<div class="cc-card__body">
				<div class="cc-field cc-field--wide">
					<label for="emailTitle"><?php esc_html_e( 'Subject and heading', 'wine-club' ); ?></label>
					<input type="text" id="emailTitle" name="emailTitle" required value="<?php echo esc_attr( self::value( 'emailTitle', $level, 'emailTitle', __( 'Welcome to the club!', 'wine-club' ) ) ); ?>">
				</div>
				<div class="cc-field cc-field--wide">
					<label for="emailText"><?php esc_html_e( 'Message', 'wine-club' ); ?></label>
					<textarea class="cc-textarea" name="emailText" id="emailText" rows="6" required aria-describedby="emailText-help"><?php echo esc_textarea( self::value( 'emailText', $level, 'emailText', __( 'Thank you for joining our wine club. Here are the club benefits you now enjoy:', 'wine-club' ) ) ); ?></textarea>
					<span class="cc-help" id="emailText-help"><?php esc_html_e( 'Web addresses become links. The club description follows the message.', 'wine-club' ); ?></span>
				</div>
				<div class="cc-field">
					<label for="imageUrl"><?php esc_html_e( 'Image (optional)', 'wine-club' ); ?></label>
					<?php if ( $level && $level->imageUrl ) : ?>
						<img class="cc-email-image" src="<?php echo esc_url( $level->imageUrl ); ?>" alt="">
						<label class="cc-check"><input type="checkbox" name="removeImage" value="1"><span><?php esc_html_e( 'Remove this image', 'wine-club' ); ?></span></label>
					<?php endif; ?>
					<input type="file" name="imageUrl" id="imageUrl" accept="image/jpeg,image/png,image/gif,image/webp" aria-describedby="imageUrl-help">
					<span class="cc-help" id="imageUrl-help"><?php esc_html_e( 'Shown at the top of the email, above the message.', 'wine-club' ); ?></span>
				</div>
			</div>
		</section>
		<?php
	}
}
