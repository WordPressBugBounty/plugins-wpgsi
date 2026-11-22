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
		add_submenu_page('wpgsi', __('Settings','wpgsi' ), __('Settings', 'wpgsi'),'manage_options','wpgsi-settings', array( $this,'wpgsi_settings_view'));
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
				echo"<h1 class='wp-heading-inline'>  Log Page ";
					if(! $logStatusOption  OR $logStatusOption == 'enable'){
						echo"<span onclick='window.location=\"admin.php?page=wpgsi-settings&action=logStatus&_wpnonce=". $logNonce ."\"' ><code>Log status <input type='checkbox' checked=checked ></code></span>&#32;";
					} else {
						echo"<span style='color:red;' onclick='window.location=\"admin.php?page=wpgsi-settings&action=logStatus&_wpnonce=". $logNonce ."\"' ><code>Log status <input type='checkbox' ></code></span>&#32; ";
					}

					echo"<code>Last " . Wpgsi_Store::LOG_LIMIT . " log</code> &#32;&#32; ";
					echo"<code>V". esc_html($this->version) ."</code> &#32;&#32; <code>". esc_html($this->events->wpgsi_integrations()[2]) ." Active Integration</code> &#32;&#32; <code>". esc_html($this->events->wpgsi_integrations()[3]) ." Hold Integration</code>";
				echo"</h1>";
			
				# Retry result
				if(isset($_GET['retry'])){
					if($_GET['retry'] == 'success'){
						echo "<div class='notice notice-success inline'><p>" . esc_html__('Row sent again successfully.', 'wpgsi') . "</p></div>";
					} else {
						echo "<div class='notice notice-error inline'><p>" . esc_html__('Retry failed. See the newest log entry for the reason.', 'wpgsi') . "</p></div>";
					}
				}
				# Filters
				$filterStatus      = (isset($_GET['status']) AND in_array($_GET['status'], array('success', 'error'), TRUE)) ? $_GET['status'] : '';
				$filterIntegration = isset($_GET['integration']) ? absint($_GET['integration']) : 0;
				$filterSearch      = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
				$integrations      = $this->common->wpgsi_getIntegrations();
				echo "<form method='get' style='margin: 12px 0;'>";
					echo "<input type='hidden' name='page' value='wpgsi-settings'><input type='hidden' name='action' value='log'>";
					echo "<select name='status'>";
						echo "<option value=''>" . esc_html__('All entries', 'wpgsi') . "</option>";
						echo "<option value='success'" . selected($filterStatus, 'success', FALSE) . ">" . esc_html__('Success', 'wpgsi') . "</option>";
						echo "<option value='error'" . selected($filterStatus, 'error', FALSE) . ">" . esc_html__('Errors', 'wpgsi') . "</option>";
					echo "</select> ";
					echo "<select name='integration'>";
						echo "<option value='0'>" . esc_html__('All integrations', 'wpgsi') . "</option>";
						if($integrations[0]){
							foreach($integrations[1] as $integration){
								echo "<option value='" . absint($integration['IntegrationID']) . "'" . selected($filterIntegration, (int) $integration['IntegrationID'], FALSE) . ">" . esc_html(get_the_title($integration['IntegrationID'])) . "</option>";
							}
						}
					echo "</select> ";
					echo "<input type='search' name='s' value='" . esc_attr($filterSearch) . "' placeholder='" . esc_attr__('Search the log', 'wpgsi') . "'> ";
					echo "<input type='submit' class='button-secondary' value='" . esc_attr__('Filter', 'wpgsi') . "'> ";
					if($filterStatus OR $filterIntegration OR $filterSearch !== ''){
						echo "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=log')) . "' style='text-decoration: none;'>" . esc_html__('Reset', 'wpgsi') . "</a>";
					}
				echo "</form>";

				# Log entries (own table since 3.9.0), filtered in the database
				Wpgsi_Store::maybe_install();
				$wpgsi_logs = Wpgsi_Store::get_logs(array('status' => $filterStatus, 'integration' => $filterIntegration, 'search' => $filterSearch));
				$shown = 0;
				foreach( $wpgsi_logs as $log ){
					$context = $log->context;
					$shown++;
					if ( $log->code == 200 ) {
						echo"<div class='notice notice-success inline'>";
					} else {
						echo"<div class='notice notice-error inline'>";
					}
					echo"<p><span class='wpgsi-circle'>".esc_html($log->id);
					echo" .</span>";
					echo "<code>" . esc_html($log->code) . "</code>";
					echo "<code>" . esc_html($log->source) . "</code>";
					echo esc_html( $log->message );
					echo" <code>". esc_html($log->created_at)  ."</code>";
					# Failed rows can be sent again
					if($log->code == 536 AND ! empty($context['integration_id']) AND isset($context['row'])){
						echo " <a class='button-secondary button-small' href='" . esc_url(wp_nonce_url(admin_url('admin-post.php?action=wpgsi_retry_log&log=' . $log->id), 'wpgsi_retry_' . $log->id)) . "'>" . esc_html__('Retry', 'wpgsi') . "</a>";
					}
					echo"</p>";
					echo"</div>";
				}
				if(! $shown){
					echo "<p><i>" . esc_html__('No log entries to show.', 'wpgsi') . "</i></p>";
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
			if(! $logStatusOption  OR  $logStatusOption == 'enable'){
				# disabling the log
				update_option( 'wpgsi_logStatus', 'disable' );
				# Deleting All logs
				Wpgsi_Store::clear_logs();
			} else {
				update_option( 'wpgsi_logStatus', 'enable' );
			}
			# redirecting to the log page again;
			wp_redirect(admin_url('/admin.php?page=wpgsi-settings&action=log'));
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
		$yes     = "<span class='dashicons dashicons-yes' style='color: #00a32a;'></span>";
		$no      = "<span class='dashicons dashicons-no' style='color: #d63638;'></span>";
		$hintFor = FALSE;
		echo "<div class='wrap'>";
			echo "<h1 class='wp-heading-inline'>" . esc_html__('Health check', 'wpgsi') . "</h1> ";
			echo "<a class='page-title-action' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=health')) . "'>" . esc_html__('Run again', 'wpgsi') . "</a>";
			echo "<table class='widefat striped' style='margin-top: 15px;'>";
				echo "<thead><tr><td class='row-title'>" . esc_html__('Check', 'wpgsi') . "</td><td class='row-title' style='width: 60px;'>" . esc_html__('Status', 'wpgsi') . "</td><td class='row-title'>" . esc_html__('Details', 'wpgsi') . "</td></tr></thead>";
				echo "<tbody>";
					# Credentials
					$hasCredential = (is_array($credential) AND ! empty($credential['client_email']));
					echo "<tr><td>" . esc_html__('Service account credentials', 'wpgsi') . "</td><td>" . ($hasCredential ? $yes : $no) . "</td><td>" . ($hasCredential ? esc_html($credential['client_email']) : "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings')) . "'>" . esc_html__('Add your credentials on the Settings page.', 'wpgsi') . "</a>") . "</td></tr>";
					# Token
					$token = $hasCredential ? $this->googleSheet->wpgsi_token_validation_checker() : array(FALSE, '');
					echo "<tr><td>" . esc_html__('Google access token', 'wpgsi') . "</td><td>" . ($token[0] ? $yes : $no) . "</td><td>" . ($token[0] ? esc_html__('Valid', 'wpgsi') : esc_html__('Not valid. Remove the credential and save it again.', 'wpgsi')) . "</td></tr>";
					# Send queue
					Wpgsi_Store::maybe_install();
					$queue   = Wpgsi_Store::queue_counts();
					$queueOk = ($queue['failed'] === 0);
					$details = sprintf(esc_html__('%1$d waiting or retrying, %2$d sending, %3$d sent (last 7 days), %4$d failed after all retries.', 'wpgsi'), $queue['pending'], $queue['sending'], $queue['done'], $queue['failed']);
					if($queue['failed']){
						$details .= " <a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=log&status=error&s=536')) . "' style='text-decoration: none;'>" . esc_html__('Failed rows can be retried from the log.', 'wpgsi') . "</a>";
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
							$details = esc_html($integration['Spreadsheet']) . " &#11208; " . esc_html($integration['Worksheet']) . "<br>";
							if(! $result[0]){
								$details .= esc_html($result[1]);
								if(in_array((int) $result[2], array(403, 404), TRUE)){
									$hintFor = TRUE;
								}
							} elseif(! isset($result[3][$integration['WorksheetID']])){
								$details .= esc_html__('The selected worksheet no longer exists. Edit the integration and select it again.', 'wpgsi');
							} else {
								$details .= esc_html__('Google can open this sheet.', 'wpgsi');
							}
							# Last send
							$last = get_post_meta($integration['IntegrationID'], 'wpgsi_last_result', TRUE);
							if(is_array($last) AND ! empty($last['time'])){
								$details .= "<br><i>" . esc_html__('Last send', 'wpgsi') . ": " . esc_html($last['time']) . " — " . ($last['ok'] ? esc_html__('success', 'wpgsi') : esc_html($last['message'])) . "</i>";
								if(! $last['ok']){
									$ok = FALSE;
								}
							}
							$title = esc_html(get_the_title($integration['IntegrationID']));
							if($integration['Status'] != 'publish'){
								$title .= " <i>(" . esc_html__('disabled', 'wpgsi') . ")</i>";
							}
							echo "<tr><td><a href='" . esc_url(admin_url('admin.php?page=wpgsi&action=edit&id=' . absint($integration['IntegrationID']))) . "' style='text-decoration: none;'>" . $title . "</a></td><td>" . ($ok ? $yes : $no) . "</td><td>" . $details . "</td></tr>";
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
		if(isset($_GET['deleteCredential'], $_GET['nonce']) && wp_verify_nonce($_GET['nonce'], 'wpgsi-google-nonce-delete')){
			delete_option( "wpgsi_google_token");
			delete_option( "wpgsi_google_credential");
			wp_redirect( 'admin.php?page=wpgsi-settings&msg=success' );
			exit;
		}
		# check set or not
		$credential = (isset( $_POST['credential']) && !empty($_POST['credential'])) ? json_decode(stripslashes($_POST['credential']), true) : false ;
		# Check & Balance 
		if($credential  &&  wp_verify_nonce( $_POST['nonce'], 'wpgsi-google-nonce')){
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
				wp_redirect( 'admin.php?page=wpgsi-settings&msg=false' );
				exit;
			}
		} else {
			# if credential vitals are empty or Missing
			$this->common->wpgsi_log( get_class($this), __METHOD__, "705", "ERROR: Something missing when you copied the key ! that not JSON.");
			wp_redirect( 'admin.php?page=wpgsi-settings&msg=false' );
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
