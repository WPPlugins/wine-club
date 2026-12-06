<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$membershipLevels = MembershipLevels::getAll();
?>
<?php if ( count( $membershipLevels ) ) : ?>
<table class="widefat striped">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Level', 'wine-club' ); ?></th>
			<th><?php esc_html_e( 'Member discount', 'wine-club' ); ?></th>
			<th><?php esc_html_e( 'Members', 'wine-club' ); ?></th>
			<th></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ( $membershipLevels as $membershipLevel ) : ?>
		<tr>
			<td class="row-title"><?php echo esc_html( $membershipLevel->name ); ?></td>
			<td><?php echo $membershipLevel->orderDiscount > 0 ? esc_html( wc_format_localized_decimal( $membershipLevel->orderDiscount ) . '%' ) : '&mdash;'; ?></td>
			<td><a href="<?php echo esc_url( admin_url( 'users.php?wineClubMembershipLevel[]=' . (int) $membershipLevel->id ) ); ?>"><?php echo (int) MembershipLevels::memberCount( $membershipLevel->id ); ?></a></td>
			<td>
				<a class="button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection&tab=editMembershipLevel&id=' . (int) $membershipLevel->id ) ); ?>"><?php esc_html_e( 'Edit level', 'wine-club' ); ?></a>
				<a class="button-secondary button-delete" href="<?php echo esc_url( Wine_Club_Admin::deleteUrl( $membershipLevel->id ) ); ?>"><?php esc_html_e( 'Delete level', 'wine-club' ); ?></a>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php else : ?>
	<h2><?php esc_html_e( 'There are no membership levels yet.', 'wine-club' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection&tab=addMembershipLevel' ) ); ?>"><?php esc_html_e( 'Create your first one.', 'wine-club' ); ?></a></h2>
<?php endif; ?>
<br>
<a class="button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection&tab=addMembershipLevel' ) ); ?>"><?php esc_html_e( 'Add new membership level', 'wine-club' ); ?></a>

<?php $wine_club_n = Wine_Club_Admin::totalMembers(); ?>
<?php if ( count( $membershipLevels ) ) : ?>
<div class="wcc-pro-strip">
	<p><strong><?php esc_html_e( 'Shipment day', 'wine-club' ); ?></strong></p>
	<p>
		<?php
		if ( $wine_club_n > 0 ) {
			/* translators: %d: number of club members */
			echo esc_html( sprintf( _n( 'Your %d member\'s next shipment can be one click: Club Connection Pro builds every order with the tier discount and shipping applied, previews it in a dry run, then charges the cards on file.', 'Your %d members\' next shipment can be one click: Club Connection Pro builds every order with the tier discount and shipping applied, previews it in a dry run, then charges the cards on file.', $wine_club_n, 'wine-club' ), $wine_club_n ) );
		} else {
			esc_html_e( 'When your members\' first shipment comes around, Club Connection Pro builds every order with the tier discount and shipping applied, previews it in a dry run, then charges the cards on file.', 'wine-club' );
		}
		?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wine-club-connection-bach-orders' ) ); ?>"><?php esc_html_e( 'How it works', 'wine-club' ); ?></a>
	</p>
</div>
<?php endif; ?>
