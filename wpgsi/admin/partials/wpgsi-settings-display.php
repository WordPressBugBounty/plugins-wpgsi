<?php

/**
 * Settings page: the Google service account key, and links to the health check, the log and the guide.
 * Included by Wpgsi_Settings::wpgsi_settings_view(), which sets $credential.
 */
$wpgsiConnected = (is_array( $credential ) and !empty( $credential['client_email'] ));
$wpgsiGuide = admin_url( 'admin.php?page=wpgsi-settings&action=service-account-help' );
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php 
esc_html_e( 'Settings', 'wpgsi' );
?></h1>
	<a class="page-title-action" href="<?php 
echo esc_url( admin_url( 'admin.php?page=wpgsi-settings&action=health' ) );
?>"><?php 
esc_html_e( 'Health check', 'wpgsi' );
?></a>
	<a class="page-title-action" href="<?php 
echo esc_url( admin_url( 'admin.php?page=wpgsi-settings&action=log' ) );
?>"><?php 
esc_html_e( 'Log', 'wpgsi' );
?></a>
	<a class="page-title-action" href="<?php 
echo esc_url( $wpgsiGuide );
?>"><?php 
esc_html_e( 'Step-by-step guide', 'wpgsi' );
?></a>
	<hr class="wp-header-end">

	<h2><?php 
esc_html_e( 'Connection to Google', 'wpgsi' );
?></h2>
	<?php 
if ( $wpgsiConnected ) {
    ?>
		<?php 
    $wpgsiToken = $this->googleSheet->wpgsi_token_validation_checker();
    ?>
		<?php 
    if ( $wpgsiToken[0] ) {
        ?>
			<div class="notice notice-success inline"><p><b><?php 
        esc_html_e( 'Connected.', 'wpgsi' );
        ?></b> <?php 
        esc_html_e( 'Google accepts the saved key.', 'wpgsi' );
        ?></p></div>
		<?php 
    } else {
        ?>
			<div class="notice notice-error inline"><p><b><?php 
        esc_html_e( 'Not connected.', 'wpgsi' );
        ?></b> <?php 
        esc_html_e( 'Google does not accept the saved key, or it cannot be reached. Check the internet connection. If it stays like this, remove the key and add a new one.', 'wpgsi' );
        ?></p></div>
		<?php 
    }
    ?>
		<p><?php 
    echo $this->common->wpgsi_share_hint();
    ?></p>
		<p class="description"><?php 
    esc_html_e( 'The plugin only sees spreadsheets that are shared with this address.', 'wpgsi' );
    ?></p>
		<p>
			<a class="button" id="wpgsi-remove-key" href="<?php 
    echo esc_url( admin_url( 'admin-post.php?action=google_settings&deleteCredential=1&nonce=' . wp_create_nonce( 'wpgsi-google-nonce-delete' ) ) );
    ?>"><?php 
    esc_html_e( 'Remove key', 'wpgsi' );
    ?></a>
		</p>
		<script>
			document.getElementById('wpgsi-remove-key').addEventListener('click', function(event){
				if(! window.confirm('<?php 
    echo esc_js( __( 'Remove the key? All integrations and sheet tables stop working until you add a key again.', 'wpgsi' ) );
    ?>')){ event.preventDefault(); }
			});
		</script>
	<?php 
} else {
    ?>
		<form method="POST" action="<?php 
    echo esc_url( admin_url( 'admin-post.php' ) );
    ?>">
			<input type="hidden" name="action" value="google_settings">
			<input type="hidden" name="nonce" value="<?php 
    echo esc_attr( wp_create_nonce( 'wpgsi-google-nonce' ) );
    ?>">
			<p><?php 
    esc_html_e( 'The plugin talks to Google with a service account: a robot account that only sees the spreadsheets you share with it. You make one once, and it is free.', 'wpgsi' );
    ?>
			<a href="<?php 
    echo esc_url( $wpgsiGuide );
    ?>"><?php 
    esc_html_e( 'Show me how, step by step', 'wpgsi' );
    ?></a></p>
			<p><label for="credential"><b><?php 
    esc_html_e( 'Key of the service account', 'wpgsi' );
    ?></b></label></p>
			<textarea id="credential" name="credential" rows="8" class="large-text code" spellcheck="false" required aria-describedby="wpgsi-key-help" placeholder="{ &quot;type&quot;: &quot;service_account&quot;, ... }"></textarea>
			<p class="description" id="wpgsi-key-help"><?php 
    esc_html_e( 'Open the .json file you downloaded from Google, copy all of it and paste it here.', 'wpgsi' );
    ?></p>
			<p><input type="submit" class="button button-primary" name="save_btn" value="<?php 
    esc_attr_e( 'Save key', 'wpgsi' );
    ?>"></p>
		</form>
	<?php 
}
?>

	<h2><?php 
esc_html_e( 'If something does not work', 'wpgsi' );
?></h2>
	<ul class="ul-disc">
		<li><?php 
echo "<a href='" . esc_url( admin_url( 'admin.php?page=wpgsi-settings&action=health' ) ) . "'>" . esc_html__( 'Run the health check', 'wpgsi' ) . "</a>. " . esc_html__( 'It tests the connection and every integration, and tells you what to do.', 'wpgsi' );
?></li>
		<li><?php 
echo "<a href='" . esc_url( admin_url( 'admin.php?page=wpgsi-settings&action=log' ) ) . "'>" . esc_html__( 'Open the log', 'wpgsi' ) . "</a>. " . esc_html__( 'It shows every row that was sent, and why a row was not sent. Failed rows can be sent again from there.', 'wpgsi' );
?></li>
		<li><?php 
esc_html_e( 'Your spreadsheet is not in the list? Share it, as Editor, with the address of your service account.', 'wpgsi' );
?></li>
	</ul>

	<h2><?php 
esc_html_e( 'Good to know', 'wpgsi' );
?></h2>
	<ul class="ul-disc">
		<li><?php 
esc_html_e( 'A Google Sheet can also update your site: posts, pages and custom post types, users, products, orders and database tables. When the ID column is empty, a new item is made. Posts and pages are free, the rest is in the Professional version.', 'wpgsi' );
?></li>
		<li><?php 
esc_html_e( 'Events of WordPress, Contact Form 7 and WooCommerce (the main fields) are free. Events of other plugins are in the Professional version, and you can try it for 7 days.', 'wpgsi' );
?></li>
		<li><?php 
esc_html_e( 'No other service is in between: your site talks to Google directly.', 'wpgsi' );
?></li>
	</ul>

	<p>
		<?php 
?>
		<?php 
if ( wpgsi_fs()->is_trial() || wpgsi_fs()->is_not_paying() ) {
    ?>
			<a href="<?php 
    echo esc_url( wpgsi_fs()->get_upgrade_url() );
    ?>"><?php 
    esc_html_e( 'See the Professional version', 'wpgsi' );
    ?></a> &middot;
		<?php 
}
?>
		<a href="https://wordpress.org/support/plugin/wpgsi/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php 
esc_html_e( 'Leave a review', 'wpgsi' );
?></a> &middot;
		<?php 
if ( !wpgsi_fs()->can_use_premium_code() ) {
    ?>
			<a href="https://wordpress.org/support/plugin/wpgsi/" target="_blank" rel="noopener noreferrer"><?php 
    esc_html_e( 'Ask in the support forum', 'wpgsi' );
    ?></a> &middot;
		<?php 
}
?>
		<a href="<?php 
echo esc_url( admin_url( 'admin.php?page=wpgsi-contact' ) );
?>"><?php 
esc_html_e( 'Ask a question', 'wpgsi' );
?></a>
	</p>
</div>
