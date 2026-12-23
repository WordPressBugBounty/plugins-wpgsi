<?php

/**
 * List of the sheet tables: Google Sheets shown on the site with a shortcode, block or Elementor widget.
 * @since      3.7.3
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$wpgsiNewUrl = admin_url( 'admin.php?page=wpgsi-show&action=new' );
$wpgsiShows = get_posts( array(
    'post_type'      => 'wpgsiShow',
    'post_status'    => 'any',
    'posts_per_page' => -1,
) );
?>
<div class="wrap wpgsi-list wpgsi-tables">
	<h1 class="wp-heading-inline"><?php 
esc_html_e( 'Sheet tables', 'wpgsi' );
?></h1>
	<a class="page-title-action" href="<?php 
echo esc_url( $wpgsiNewUrl );
?>"><?php 
esc_html_e( 'Add sheet table', 'wpgsi' );
?></a>
	<hr class="wp-header-end">
	<?php 
if ( !get_option( 'wpgsi_google_credential', FALSE ) ) {
    $this->common->wpgsi_no_credential_notice();
}
?>
	<p><?php 
esc_html_e( 'Show a tab of a Google Sheet as a table on your site. Copy the shortcode of a table into a page or post.', 'wpgsi' );
?></p>

	<table class="widefat striped wpgsi-cards">
		<thead>
			<tr>
				<th scope="col"><?php 
esc_html_e( 'Name', 'wpgsi' );
?></th>
				<th scope="col"><?php 
esc_html_e( 'Google Sheet', 'wpgsi' );
?></th>
				<th scope="col"><?php 
esc_html_e( 'Updates from Google', 'wpgsi' );
?></th>
				<th scope="col"><?php 
esc_html_e( 'Shortcode', 'wpgsi' );
?></th>
				<th scope="col"><?php 
esc_html_e( 'Show on site', 'wpgsi' );
?></th>
			</tr>
		</thead>
		<tbody>
			<?php 
if ( !$wpgsiShows ) {
    ?>
				<tr><td colspan="5"><?php 
    esc_html_e( 'No sheet tables yet.', 'wpgsi' );
    ?> <a href="<?php 
    echo esc_url( $wpgsiNewUrl );
    ?>"><?php 
    esc_html_e( 'Add your first sheet table', 'wpgsi' );
    ?></a></td></tr>
			<?php 
}
?>
			<?php 
foreach ( $wpgsiShows as $wpgsiShow ) {
    $showID = absint( $wpgsiShow->ID );
    $name = Wpgsi_Show::wpgsi_show_name( $wpgsiShow );
    $spreadsheet = (string) get_post_meta( $showID, 'spreadsheetID', true );
    $frequency = (string) get_post_meta( $showID, 'syncFrequency', true );
    $lastSync = (string) get_post_meta( $showID, 'lastSyncTime', true );
    $isOn = $wpgsiShow->post_status === 'publish';
    $editUrl = admin_url( 'admin.php?page=wpgsi-show&action=edit&id=' . $showID );
    $syncUrl = wp_nonce_url( admin_url( 'admin.php?page=wpgsi-show&action=sync&id=' . $showID ), 'wpgsi_sync_' . $showID );
    $statusUrl = wp_nonce_url( admin_url( 'admin.php?page=wpgsi-show&action=status&id=' . $showID ), 'wpgsi_status_change_' . $showID );
    $deleteUrl = wp_nonce_url( admin_url( 'admin.php?page=wpgsi-show&action=delete&id=' . $showID ), 'wpgsi_show_delete_' . $showID );
    /* translators: %s: name of the sheet table */
    $question = sprintf( __( 'Delete the sheet table "%s"? Pages that use its shortcode will show nothing there. Your Google Sheet is not changed.', 'wpgsi' ), $name );
    ?>
				<tr>
					<td>
						<strong><a class="row-title" href="<?php 
    echo esc_url( $editUrl );
    ?>"><?php 
    echo esc_html( $name );
    ?></a></strong>
						<div class="row-actions visible">
							<span><a href="<?php 
    echo esc_url( $editUrl );
    ?>"><?php 
    esc_html_e( 'Edit', 'wpgsi' );
    ?></a> | </span>
							<span><a href="<?php 
    echo esc_url( $syncUrl );
    ?>"><?php 
    esc_html_e( 'Update now', 'wpgsi' );
    ?></a> | </span>
							<span class="delete"><a href="<?php 
    echo esc_url( $deleteUrl );
    ?>" onclick="return confirm('<?php 
    echo esc_js( $question );
    ?>');"><?php 
    esc_html_e( 'Delete', 'wpgsi' );
    ?></a></span>
						</div>
					</td>
					<td data-label="<?php 
    esc_attr_e( 'Google Sheet', 'wpgsi' );
    ?>">
						<?php 
    if ( $spreadsheet !== '' ) {
        ?>
							<a href="<?php 
        echo esc_url( 'https://docs.google.com/spreadsheets/d/' . rawurlencode( $spreadsheet ) . '/edit#gid=' . rawurlencode( (string) get_post_meta( $showID, 'worksheetID', true ) ) );
        ?>" target="_blank" rel="noopener noreferrer"><?php 
        echo esc_html( get_post_meta( $showID, 'spreadsheetName', true ) );
        ?></a><br>
							<span class="description"><?php 
        esc_html_e( 'Tab:', 'wpgsi' );
        ?> <?php 
        echo esc_html( get_post_meta( $showID, 'worksheetName', true ) );
        ?></span>
						<?php 
    }
    ?>
					</td>
					<td data-label="<?php 
    esc_attr_e( 'Updates from Google', 'wpgsi' );
    ?>">
						<?php 
    echo esc_html( ( isset( $this->syncFrequency[$frequency] ) ? $this->syncFrequency[$frequency] : $this->syncFrequency['manually'] ) );
    ?>
						<?php 
    if ( $lastSync !== '' ) {
        ?>
							<br><span class="description"><?php 
        esc_html_e( 'Last update:', 'wpgsi' );
        ?> <?php 
        echo esc_html( $lastSync );
        ?></span>
						<?php 
    }
    ?>
					</td>
					<td class="wpgsi-list-shortcode" data-label="<?php 
    esc_attr_e( 'Shortcode', 'wpgsi' );
    ?>"><code>[wpgsi id="<?php 
    echo $showID;
    ?>"]</code> <?php 
    echo $this->common->wpgsi_copy_button();
    ?></td>
					<td data-label="<?php 
    esc_attr_e( 'Show on site', 'wpgsi' );
    ?>">
						<span class="wpgsi-switch-wrap">
							<a class="wpgsi-switch" role="switch" aria-checked="<?php 
    echo ( $isOn ? 'true' : 'false' );
    ?>" aria-label="<?php 
    echo esc_attr( sprintf( __( 'Show %s on the site', 'wpgsi' ), $name ) );
    ?>" href="<?php 
    echo esc_url( $statusUrl );
    ?>"></a>
							<span><?php 
    echo ( $isOn ? esc_html__( 'On', 'wpgsi' ) : esc_html__( 'Off', 'wpgsi' ) );
    ?></span>
						</span>
					</td>
				</tr>
			<?php 
}
?>
		</tbody>
	</table>
	<p class="description">
		<?php 
esc_html_e( 'You can also use the "Google Sheet Table" block or the Elementor widget.', 'wpgsi' );
?>
		<?php 
?>
	</p>
</div>
