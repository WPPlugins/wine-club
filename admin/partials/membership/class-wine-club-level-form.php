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
	 * Print the shared form fields.
	 *
	 * @param object|null $level Saved tier, or null when adding.
	 */
	public static function fields( $level ) {
		$discount = (int) self::value( 'membershipOrderDiscount', $level, 'orderDiscount', '0' );
		$method   = self::value( 'membershipShippingMethod', $level, 'shippingMethod', '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- redisplay only.
		$checked  = isset( $_POST['wineClubDiscountCategories'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['wineClubDiscountCategories'] ) ) : Wine_Club_Helpers::discountCategoryIds( $level );
		?>
		<fieldset>
			<label for="membershipName"><?php esc_html_e( 'Membership name:', 'wine-club' ); ?></label>
			<input type="text" class="regular-text" id="membershipName" name="membershipName" required value="<?php echo esc_attr( self::value( 'membershipName', $level, 'name' ) ); ?>"/>
		</fieldset>
		<fieldset>
			<label for="membershipOrderDiscount"><?php esc_html_e( 'Member discount:', 'wine-club' ); ?></label>
			<select name="membershipOrderDiscount" id="membershipOrderDiscount" class="regular-text">
				<?php for ( $i = 0; $i <= 100; $i++ ) : ?>
					<option value="<?php echo (int) $i; ?>" <?php selected( $discount, $i ); ?>>
						<?php
						if ( 100 === $i ) {
							esc_html_e( 'Free order', 'wine-club' );
						} elseif ( 0 === $i ) {
							esc_html_e( 'No discount', 'wine-club' );
						} else {
							echo esc_html( $i . ' %' );
						}
						?>
					</option>
				<?php endfor; ?>
			</select>
		</fieldset>
		<fieldset class="section-discount">
			<h3 class="sub-heading"><?php esc_html_e( 'Discount applies to these categories', 'wine-club' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Pick at least one, or the discount applies to nothing.', 'wine-club' ); ?></p>
			<?php
			$all_categories = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'orderby'    => 'name',
					'hide_empty' => false,
				)
			);
			if ( ! is_wp_error( $all_categories ) ) {
				foreach ( $all_categories as $cat ) {
					printf(
						'<label class="wc-checkbox"><input type="checkbox" name="wineClubDiscountCategories[]" value="%1$d" %2$s> %3$s</label>',
						(int) $cat->term_id,
						checked( in_array( (int) $cat->term_id, $checked, true ), true, false ),
						esc_html( $cat->name )
					);
				}
			}
			?>
		</fieldset>
		<fieldset>
			<label for="membershipShippingMethod"><?php esc_html_e( 'Club designated shipping method:', 'wine-club' ); ?></label>
			<select id="membershipShippingMethod" name="membershipShippingMethod" class="regular-text">
				<?php
				foreach ( WC()->shipping()->get_shipping_methods() as $a ) {
					if ( 'yes' === $a->enabled ) {
						printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $a->id ), selected( $method, $a->id, false ), esc_html( $a->method_title ) );
					}
				}
				?>
			</select>
		</fieldset>
		<fieldset class="<?php echo 'flat_rate' !== $method ? 'hideField' : ''; ?>" id="shippingFlatRatePrice">
			<label for="shippingFlatRatePriceInput"><?php esc_html_e( 'Flat rate price', 'wine-club' ); ?> <small><?php esc_html_e( '(without currency)', 'wine-club' ); ?></small>:</label>
			<input type="text" class="regular-text" id="shippingFlatRatePriceInput" name="shippingFlatRatePrice" value="<?php echo esc_attr( self::value( 'shippingFlatRatePrice', $level, 'shippingFlatRatePrice', '0' ) ); ?>" />
		</fieldset>
		<fieldset>
			<label for="membershipDescription"><?php esc_html_e( 'Club description (shown to members in My Account and in the welcome email):', 'wine-club' ); ?></label>
			<textarea name="membershipDescription" id="membershipDescription" rows="8" cols="100"><?php echo esc_textarea( self::value( 'membershipDescription', $level, 'description' ) ); ?></textarea>
		</fieldset>
		<hr class="wine-line">

		<h2 class="sub-heading"><?php esc_html_e( 'Welcome email', 'wine-club' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Sent when a customer joins this level. It uses your store\'s email design from WooCommerce > Settings > Emails.', 'wine-club' ); ?></p>
		<fieldset>
			<label for="emailTitle"><?php esc_html_e( 'Subject and heading:', 'wine-club' ); ?></label>
			<input type="text" class="regular-text" id="emailTitle" name="emailTitle" required value="<?php echo esc_attr( self::value( 'emailTitle', $level, 'emailTitle', __( 'Welcome to the club!', 'wine-club' ) ) ); ?>" />
		</fieldset>
		<fieldset>
			<label for="imageUrl"><?php esc_html_e( 'Image (optional, shown at the top of the email):', 'wine-club' ); ?></label>
			<input type="file" name="imageUrl" id="imageUrl" class="imageUrl" accept="image/jpeg,image/png,image/gif,image/webp">
			<?php if ( $level && $level->imageUrl ) : ?>
				<br><img width="150" src="<?php echo esc_url( $level->imageUrl ); ?>" alt="">
				<br><label><input type="checkbox" name="removeImage" value="1"> <?php esc_html_e( 'Remove image', 'wine-club' ); ?></label>
			<?php endif; ?>
		</fieldset>
		<fieldset>
			<label for="emailText"><?php esc_html_e( 'Message:', 'wine-club' ); ?></label>
			<textarea name="emailText" id="emailText" rows="8" cols="100" required><?php echo esc_textarea( self::value( 'emailText', $level, 'emailText', __( 'Thank you for joining our wine club. Here are the club benefits you now enjoy:', 'wine-club' ) ) ); ?></textarea>
		</fieldset>
		<?php
	}
}
