<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       javmah.com
 * @since      1.0.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin
 * @author     javmah <jaedmah@gmail.com>
 */
class Wpgsi_Settings {
	/**
	 * The ID of this plugin.
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;
	/**
	 * The events object.
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private  $events;
	/**
	 * The events object's eventsAndTitles array.
	 * @since    1.0.0
	 * @access   private
	 * @var      array    $version    The current version of this plugin.
	 */
	public $eventsAndTitles = array();	
	/**
	 * Google Service Account  client_id 
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version the current version of this plugin.
	 */	
	public $client_id;
	/**
	 * Google Service Account  client_secret 
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version the current version of this plugin.
	 */	
	public $client_secret;
	/**
	 * Google Service Account Credentials  
	 * @since    1.0.0
	 * @access   private
	 * @var      array    $version  the current version of this plugin.
	 */	
	public $credentials = array();
	/**
	 * Google Service Account Credentials client_id 
	 * @since    1.0.0
	 * @access   private
	 * @var      object    $version  the current version of this plugin.
	 */	
	public $googleSheet;

	/**
	 * Common methods used in the all the classes 
	 * @since    3.6.0
	 * @var      object    $version    The current version of this plugin.
	 */	
	public $common;

	/**
	 * Initialize the class and set its properties.
	 * @since      1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version, $eventsObj, $googleSheet, $common ){
		$this->plugin_name 		= $plugin_name;				# Name of the Plugin setting for this Class
		$this->version 			= $version;					# Version of this Plugin setting for this Class
		$this->events 			= $eventsObj;				# Events of This Plugin setting for this Class
		$this->googleSheet 		= $googleSheet;				# Passing $googleSheet object
		$this->common 			= $common;					# Passing common methods object
	}

	# Admin menu init
	public function wpgsi_settings_menu(){
		$hook = add_submenu_page('wpgsi', __('Settings','wpgsi' ), __('Settings', 'wpgsi'),'manage_options','wpgsi-settings', array( $this,'wpgsi_settings_view'));
		add_action('load-' . $hook, array($this, 'wpgsi_settings_early_actions'));
	}

	/**
	 * Switching the log on or off redirects, so it must run before WordPress prints the page.
	 * wpgsi_settings_view() checks the permission and ends the request.
	 * @since    3.9.0
	*/
	public function wpgsi_settings_early_actions(){
		if(isset($_GET['action']) AND $_GET['action'] === 'logStatus'){
			$this->wpgsi_settings_view();
		}
	}

	public function wpgsi_settings_notices(){
		// echo "<pre>";
		// echo "</pre>";
	}

	/**
     * AKA URL routers , And Settings And Log page view Page , Related to menu , menu Page.
     * @uses  wpgsi_settings_menu function.
     */
	public function wpgsi_settings_view(){
		# Change the Code  || it should be Not like This Way 
		# No fsockopen() test any more (since 3.9.0): the log must stay readable even without internet
		# URL param 
		$action = (isset($_GET['action']) && ! empty($_GET['action'])) ? $_GET['action'] : false ;
		# Getting Google Service account credential
		$credential 	 = get_option( 'wpgsi_google_credential', false );
		# Change the log display status
		$logStatusOption = get_option( 'wpgsi_logStatus', false );
		# Routing Starts
		# if it is log then User Will Go this True side, to see the log 
		if($action == 'log'){
			$logNonce = wp_create_nonce('wpgsi_log_status_nonce');
			# For Log Page 
			echo"<div class='wrap'>";
				$logOn     = (! $logStatusOption  OR $logStatusOption == 'enable');
				$logSwitch = admin_url('admin.php?page=wpgsi-settings&action=logStatus&_wpnonce=' . $logNonce);
				$counts    = $this->events->wpgsi_integrations();
				echo"<h1 class='wp-heading-inline'>" . esc_html__('Log', 'wpgsi') . "</h1> ";
				echo"<a class='page-title-action' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings')) . "'>&larr; " . esc_html__('Settings', 'wpgsi') . "</a> ";
				echo"<a class='page-title-action' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=health')) . "'>" . esc_html__('Health check', 'wpgsi') . "</a> ";
				# Switching off deletes every entry, so ask first
				echo"<a class='page-title-action' href='" . esc_url($logSwitch) . "'" . ($logOn ? " onclick='return confirm(" . esc_attr(json_encode(__('Switch the log off? All its entries are deleted, and failed rows can no longer be sent again from here.', 'wpgsi'))) . ")'" : "") . ">" . ($logOn ? esc_html__('Switch log off', 'wpgsi') : esc_html__('Switch log on', 'wpgsi')) . "</a>";
				echo"<hr class='wp-header-end'>";
				if(! $logOn){
					echo"<div class='notice notice-warning inline'><p>" . esc_html__('The log is switched off, so nothing new is written here.', 'wpgsi') . "</p></div>";
				}
				echo"<p class='description'>" . esc_html(sprintf(__('The newest %1$d entries are kept. Integrations: %2$d switched on, %3$d switched off. Version %4$s.', 'wpgsi'), Wpgsi_Store::LOG_LIMIT, $counts[2], $counts[3], $this->version)) . "</p>";

				# Retry result
				if(isset($_GET['retry'])){
					if($_GET['retry'] == 'success'){
						echo "<div class='notice notice-success inline'><p>" . esc_html__('Row sent again successfully.', 'wpgsi') . "</p></div>";
					} else {
						echo "<div class='notice notice-error inline'><p>" . esc_html__('Retry failed. See the newest log entry for the reason.', 'wpgsi') . "</p></div>";
					}
				}
				# Filters
				$filterStatus      = (isset($_GET['status']) AND in_array($_GET['status'], array('success', 'error', 'skipped'), TRUE)) ? $_GET['status'] : '';
				$filterIntegration = isset($_GET['integration']) ? absint($_GET['integration']) : 0;
				$filterSearch      = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
				$integrations      = $this->common->wpgsi_getIntegrations();
				echo "<form method='get' class='wpgsi-log-filters'>";
					echo "<input type='hidden' name='page' value='wpgsi-settings'><input type='hidden' name='action' value='log'>";
					echo "<select name='status' aria-label='" . esc_attr__('Kind of entry', 'wpgsi') . "'>";
						echo "<option value=''>" . esc_html__('All entries', 'wpgsi') . "</option>";
						echo "<option value='success'" . selected($filterStatus, 'success', FALSE) . ">" . esc_html__('Success', 'wpgsi') . "</option>";
						echo "<option value='error'" . selected($filterStatus, 'error', FALSE) . ">" . esc_html__('Errors', 'wpgsi') . "</option>";
						echo "<option value='skipped'" . selected($filterStatus, 'skipped', FALSE) . ">" . esc_html__('Skipped', 'wpgsi') . "</option>";
					echo "</select> ";
					echo "<select name='integration' aria-label='" . esc_attr__('Integration', 'wpgsi') . "'>";
						echo "<option value='0'>" . esc_html__('All integrations', 'wpgsi') . "</option>";
						if($integrations[0]){
							foreach($integrations[1] as $integration){
								echo "<option value='" . absint($integration['IntegrationID']) . "'" . selected($filterIntegration, (int) $integration['IntegrationID'], FALSE) . ">" . esc_html(get_the_title($integration['IntegrationID'])) . "</option>";
							}
						}
					echo "</select> ";
					echo "<input type='search' name='s' value='" . esc_attr($filterSearch) . "' placeholder='" . esc_attr__('Search the log', 'wpgsi') . "'> ";
					echo "<button type='submit' class='button'>" . esc_html__('Filter', 'wpgsi') . "</button> ";
					if($filterStatus OR $filterIntegration OR $filterSearch !== ''){
						echo "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=log')) . "'>" . esc_html__('Reset', 'wpgsi') . "</a>";
					}
				echo "</form>";

				# Log entries (own table since 3.9.0), filtered in the database
				Wpgsi_Store::maybe_install();
				$perPage    = 50;
				$filters    = array('status' => $filterStatus, 'integration' => $filterIntegration, 'search' => $filterSearch);
				$total      = Wpgsi_Store::count_logs($filters);
				$pages      = max(1, (int) ceil($total / $perPage));
				$paged      = min($pages, isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1);
				$wpgsi_logs = Wpgsi_Store::get_logs($filters + array('limit' => $perPage, 'offset' => ($paged - 1) * $perPage));
				foreach( $wpgsi_logs as $log ){
					$context = $log->context;
					# Rows left out on purpose are not errors
					$kind = ($log->code == 200) ? 'success' : (in_array((string) $log->code, Wpgsi_Store::skipped_codes(), TRUE) ? 'info' : 'error');
					echo"<div class='notice notice-" . $kind . " inline wpgsi-log'>";
					echo"<time>" . esc_html($log->created_at) . "</time><div>";
					# Long entries (rows, answers from Google) open on a click
					$message = (string) $log->message;
					$short   = function_exists('mb_substr') ? mb_substr($message, 0, 220) : substr($message, 0, 220);
					if($short === $message){
						echo esc_html($message);
					} else {
						echo"<details><summary>" . esc_html($short) . "…</summary>" . esc_html($message) . "</details>";
					}
					# Failed rows can be sent again
					if($log->code == 536 AND ! empty($context['integration_id']) AND isset($context['row'])){
						echo " <a class='button wpgsi-small' href='" . esc_url(wp_nonce_url(admin_url('admin-post.php?action=wpgsi_retry_log&log=' . $log->id), 'wpgsi_retry_' . $log->id)) . "'>" . esc_html__('Send again', 'wpgsi') . "</a>";
					}
					# "Class | Class::method" says the class twice
					$source = preg_replace('/^(\w+) \| (?=\1::)/i', '', (string) $log->source);
					echo"</div><div class='wpgsi-log-source'>#" . esc_html($log->id) . " &middot; " . esc_html(sprintf(__('code %s', 'wpgsi'), $log->code)) . " &middot; " . esc_html($source) . "</div>";
					echo"</div>";
				}
				if(! $wpgsi_logs){
					echo "<p><i>" . esc_html__('No log entries to show.', 'wpgsi') . "</i></p>";
				}
				if($pages > 1){
					echo"<div class='tablenav'><div class='tablenav-pages'><span class='displaying-num'>" . esc_html(sprintf(_n('%s entry', '%s entries', $total, 'wpgsi'), number_format_i18n($total))) . "</span> ";
					echo paginate_links(array('base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $paged, 'total' => $pages));
					echo"</div></div>";
				}
			echo"</div>";
		} elseif ( $action == 'health' ){
			$this->wpgsi_health_check($credential);
		} elseif ( $action == 'service-account-help' ){
			# for service-account-help slug !
			require_once plugin_dir_path(dirname(__FILE__)).'admin/partials/wpgsi-service-ac-help-display.php';
		} elseif ( $action == 'logStatus' ){
			$this->common->wpgsi_verify_request('wpgsi_log_status_nonce');
			#
			$switchOff = (! $logStatusOption  OR  $logStatusOption == 'enable');
			if($switchOff){
				# disabling the log
				update_option( 'wpgsi_logStatus', 'disable' );
				# Deleting All logs
				Wpgsi_Store::clear_logs();
			} else {
				update_option( 'wpgsi_logStatus', 'enable' );
			}
			# redirecting to the log page again;
			wp_redirect(admin_url('/admin.php?page=wpgsi-settings&action=log&msg=' . ($switchOff ? 'log_off' : 'log_on')));
			exit;
		} else {
			# For Settings View , If Not log or Help || Default 
			require_once plugin_dir_path(dirname(__FILE__)).'admin/partials/wpgsi-settings-display.php';
		}
	}

	/**
	 * Health check page: credentials, token, and for every integration whether Google can open its sheet,
	 * whether the worksheet still exists, and the last send result.
	 * @since      3.9.0
	 * @param      array    $credential    Saved service account credential.
	*/
	public function wpgsi_health_check($credential){
		$yes     = "<span class='dashicons dashicons-yes' aria-hidden='true'></span><span class='screen-reader-text'>" . esc_html__('OK', 'wpgsi') . "</span>";
		$no      = "<span class='dashicons dashicons-no' aria-hidden='true'></span><span class='screen-reader-text'>" . esc_html__('Problem', 'wpgsi') . "</span>";
		$hintFor = FALSE;
		echo "<div class='wrap'>";
			echo "<h1 class='wp-heading-inline'>" . esc_html__('Health check', 'wpgsi') . "</h1> ";
			echo "<a class='page-title-action' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings')) . "'>&larr; " . esc_html__('Settings', 'wpgsi') . "</a> ";
			echo "<a class='page-title-action' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=log')) . "'>" . esc_html__('Log', 'wpgsi') . "</a> ";
			echo "<a class='page-title-action' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=health')) . "'>" . esc_html__('Run again', 'wpgsi') . "</a>";
			echo "<hr class='wp-header-end'>";
			echo "<table class='widefat striped wpgsi-health'>";
				echo "<thead><tr><th scope='col'>" . esc_html__('Check', 'wpgsi') . "</th><th scope='col' class='column-state'>" . esc_html__('Status', 'wpgsi') . "</th><th scope='col'>" . esc_html__('Details', 'wpgsi') . "</th></tr></thead>";
				echo "<tbody>";
					# Credentials
					$hasCredential = (is_array($credential) AND ! empty($credential['client_email']));
					echo "<tr><td>" . esc_html__('Key of the service account', 'wpgsi') . "</td><td>" . ($hasCredential ? $yes : $no) . "</td><td>" . ($hasCredential ? esc_html($credential['client_email']) : "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings')) . "'>" . esc_html__('Add your key on the Settings page.', 'wpgsi') . "</a>") . "</td></tr>";
					# Token
					$token = $hasCredential ? $this->googleSheet->wpgsi_token_validation_checker() : array(FALSE, '');
					echo "<tr><td>" . esc_html__('Google access token', 'wpgsi') . "</td><td>" . ($token[0] ? $yes : $no) . "</td><td>" . ($token[0] ? esc_html__('Valid', 'wpgsi') : esc_html__('Not valid. Remove the key on the Settings page and add it again.', 'wpgsi')) . "</td></tr>";
					# Send queue
					Wpgsi_Store::maybe_install();
					$queue   = Wpgsi_Store::queue_counts();
					$queueOk = ($queue['failed'] === 0);
					$details = sprintf(esc_html__('%1$d waiting or retrying, %2$d sending, %3$d sent (last 7 days), %4$d failed after all retries.', 'wpgsi'), $queue['pending'], $queue['sending'], $queue['done'], $queue['failed']);
					if($queue['failed']){
						$details .= " <a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=log&status=error&s=536')) . "'>" . esc_html__('Failed rows can be sent again from the log.', 'wpgsi') . "</a>";
					}
					if(! wp_next_scheduled('wpgsi_queue_cron')){
						$queueOk  = FALSE;
						$details .= " " . esc_html__('The retry schedule (WP-Cron) is not running.', 'wpgsi');
					}
					echo "<tr><td>" . esc_html__('Send queue', 'wpgsi') . "</td><td>" . ($queueOk ? $yes : $no) . "</td><td>" . $details . "</td></tr>";
					# Integrations
					$integrations = $this->common->wpgsi_getIntegrations();
					if(! $integrations[0]){
						echo "<tr><td colspan='3'><i>" . esc_html__('No integrations yet.', 'wpgsi') . "</i></td></tr>";
					} elseif($token[0]){
						$access = array();
						foreach($integrations[1] as $integration){
							$spreadsheetID = $integration['SpreadsheetID'];
							if(! isset($access[$spreadsheetID])){
								$access[$spreadsheetID] = $this->googleSheet->wpgsi_spreadsheet_access($spreadsheetID);
							}
							$result  = $access[$spreadsheetID];
							$ok      = ($result[0] && isset($result[3][$integration['WorksheetID']]));
							$details = esc_html($integration['Spreadsheet']) . " &rsaquo; " .esc_html($integration['Worksheet']) . "<br>";
							if(! $result[0]){
								$details .= esc_html($result[1]);
								if(in_array((int) $result[2], array(403, 404), TRUE)){
									$hintFor = TRUE;
								}
							} elseif(! isset($result[3][$integration['WorksheetID']])){
								$details .= esc_html__('The chosen tab no longer exists. Edit the integration and choose it again.', 'wpgsi');
							} else {
								$details .= esc_html__('Google can open this sheet.', 'wpgsi');
							}
							# Last send
							$last = get_post_meta($integration['IntegrationID'], 'wpgsi_last_result', TRUE);
							if(is_array($last) AND ! empty($last['time'])){
								$details .= "<br><span class='description'>" . esc_html__('Last send', 'wpgsi') . ": " . esc_html($last['time']) . " — " . ($last['ok'] ? esc_html__('success', 'wpgsi') : esc_html($last['message'])) . "</span>";
								if(! $last['ok']){
									$ok = FALSE;
								}
							}
							# Automatic update from the sheet
							if(Wpgsi_Sync::is_on($integration['IntegrationID'])){
								$sync     = Wpgsi_Sync::last_result($integration['IntegrationID']);
								$details .= "<br><span class='description'>" . esc_html__('Automatic update from the sheet', 'wpgsi') . ": " . esc_html(Wpgsi_Sync::when_text($integration['IntegrationID'])) . ($sync ? " — " . esc_html($sync['message']) : '') . "</span>";
								if($sync AND ! $sync['ok']){
									$ok = FALSE;
								}
							}
							$title = "<a href='" . esc_url(admin_url('admin.php?page=wpgsi&action=edit&id=' . absint($integration['IntegrationID']))) . "'>" . esc_html(get_the_title($integration['IntegrationID'])) . "</a>";
							if($integration['Status'] != 'publish'){
								$title .= "<br><span class='description'>" . esc_html__('Switched off', 'wpgsi') . "</span>";
							}
							echo "<tr><td>" . $title . "</td><td>" . ($ok ? $yes : $no) . "</td><td>" . $details . "</td></tr>";
						}
					}
				echo "</tbody>";
			echo "</table>";
			if($hintFor){
				echo "<p>" . $this->common->wpgsi_share_hint() . "</p>";
			}
		echo "</div>";
	}

	/**
	 * this is a Form submission call back function
	 * Below function will save Settings form.
     * Saving Settings Form Submission, Creating token and other Works.
     * @uses 	Settings Page 
    */
	public function wpgsi_google_settings(){
		# Delete Credential from option Table (Remove Credential link). Handled first, because it arrives without a credential POST
		if(isset($_GET['deleteCredential'])){
			# Capability + nonce
			$this->common->wpgsi_verify_request('wpgsi-google-nonce-delete', array('nonce_field' => 'nonce'));
			delete_option( "wpgsi_google_token");
			delete_option( "wpgsi_google_credential");
			wp_redirect( 'admin.php?page=wpgsi-settings&msg=removed' );
			exit;
		}
		# Capability + nonce
		$this->common->wpgsi_verify_request('wpgsi-google-nonce', array('nonce_field' => 'nonce'));
		# check set or not
		$credential = (isset( $_POST['credential']) && !empty($_POST['credential'])) ? json_decode(stripslashes($_POST['credential']), true) : false ;
		# Check & Balance
		if($credential){
			# check for vitals
			if(isset($credential['private_key'], $credential['client_email'])){
				# saving the Google Credentials on the site option
				update_option( 'wpgsi_google_credential',	$credential );
				# Creating token by service account credentials 
				$token = $this->googleSheet->wpgsi_generatingTokenByCredential();
				if( $token[0] ){
					update_option( 'wpgsi_google_token', $token[1] );
				} else {
					$this->common->wpgsi_log( get_class($this), __METHOD__, "702", "ERROR: false credential ! Google said so ;-D ." . json_encode( $token ) );
					wp_redirect( 'admin.php?page=wpgsi-settings&msg=false' );
					exit;
				}
			} else {
				# if credential vitals are empty or Missing
				$this->common->wpgsi_log( get_class($this), __METHOD__, "703", "ERROR:  private_key or client_email is Not set !");
				wp_redirect( 'admin.php?page=wpgsi-settings&msg=false_file' );
				exit;
			}
		} else {
			# if credential vitals are empty or Missing
			$this->common->wpgsi_log( get_class($this), __METHOD__, "705", "ERROR: Something missing when you copied the key ! that not JSON.");
			wp_redirect( 'admin.php?page=wpgsi-settings&msg=false_file' );
			exit;
		}
		# redirecting
		wp_redirect( 'admin.php?page=wpgsi-settings&msg=success' );
		exit;
	}

	/**
     * Removing Logs From Database after 200 
     * @param array  		No        	Data array.
     * @uses 			    Wp Admin Footer Hook
    */
	public function wpgsi_remove_log(){
		# Keep the newest entries only (own log table since 3.9.0). Only on the plugin's pages, not on every admin page.
		$screen = function_exists('get_current_screen') ? get_current_screen() : NULL;
		if($screen AND strpos((string) $screen->id, 'wpgsi') !== FALSE){
			Wpgsi_Store::prune_logs();
		}
	}

}
