<?php
/**
 * This is a Common utility Methods class.
 * All those Methods are used in many classes
 * @link       javmah.com
 * @since      3.6.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin
 * @author     javmah <jaedmah@gmail.com>
 */
class Wpgsi_Common {
	/**
	 * The ID of this plugin.
	 * @since    3.6.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 * @since    3.6.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	*/
	private $version;
	/**
	 * The common object.
	 * @since    3.6.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	*/
	public function __construct($plugin_name, $version){
		$this->plugin_name 	= $plugin_name;				# Name of the Plugin setting for this Class
		$this->version 		= $version;					# Version of this Plugin setting for this Class
	}

	/**
	 * LOG ! For Good , This the log Method 
	 * @since      3.6.0
	 * @param      string    $file_name       	File Name . Use  [ get_class($this) ]
	 * @param      string    $function_name     Function name.	 [  __METHOD__  ]
	 * @param      string    $status_code       The name of this plugin.
	 * @param      string    $status_message    The version of this plugin.
	*/
	public function wpgsi_log($file_name = '', $function_name = '', $status_code = '', $status_message = '', $context = array()){
		# Log status
		$logStatusOption = get_option('wpgsi_logStatus', false);
		# check log status 
		if($logStatusOption  AND  $logStatusOption == 'disable'){
			return  array(FALSE, "ERROR: Log is disable."); 
		} 
		# Check and Balance 
		if(empty($status_code) or empty($status_message)){
			return  array(FALSE, "ERROR: status_code OR status_message is Empty");
		}
		# Optional context, e.g. integration_id and the row, used by the log filters and "Retry"
		$excerpt = array("file_name" => $file_name, "function_name" => $function_name);
		if(is_array($context) AND ! empty($context)){
			$excerpt = array_merge($context, $excerpt);
		}
		# Since 3.9.0 the log has its own table (was wp_posts rows of type wpgsi_log)
		Wpgsi_Store::maybe_install();
		$saved = Wpgsi_Store::insert_log($status_code, $excerpt, $status_message);
		# return coin
		return $saved ? array(TRUE, "SUCCESS: Successfully inserted to the Log") : array(FALSE, "ERROR: could not write the log.");
	}

	/**
     * Testing Common Class; this Method is a variadic Method so it can get all kind of data;
     * @param array  		Data  or Data array optional.
     * @param string  		Data  or Data array optional.
     * @param int  			Data  or Data array optional.
     * @uses 			    Wp Admin Footer Hook
    */
	public function wpgsi_common_test(...$data){
		?>
			<div class="notice notice-success is-dismissible">
				<?php
					if(! empty($data)){
						echo"<pre>";
							print_r($data);
						echo"</pre>";
					}else{	
						echo"<br>Common test function successfully called.<br><br>";
					}
				?>
			</div>
    	<?php
	}

	/**
	 * This Function will create a relation between data and the Integration key || Its a Helper Function 
	 * @since     3.7.0
	 * @return    array   	it will not return  array of relation
	*/
	public function relationToValue($data = [], $relations = []){
		# data array empty check,
		if(empty($data)){
			return array(FALSE, 'ERROR: data array is empty. ' . json_encode($data, TRUE));
		}
		# relations array empty check 
		if(empty($relations)){
			return array(FALSE, 'ERROR: relation array is empty.');
		}
		# Empty Array Holder 
		$rtnArr = array();
		# Looping starts 
		foreach($relations as $key => $value){
			# "--" is what the plugin writes when there is no value, so it changes nothing
			if(isset($data[$value]) AND trim((string) $data[$value]) !== '--'){
				# "{{field}}" and "{{field|format}}" both stand for "field"
				$rtnArr[Wpgsi_Rules::relation_field($key)] = trim((string) $data[$value]);
			}
		}
		# This is The return 
		if(! empty($rtnArr)){
			return array(TRUE, $rtnArr);
		} else {
			return array(FALSE, "Empty array!");
		}
	}

	/**
	 * This is a Helper function to check Table is Exist or Not 
	 * If DB table Exist it will return True if Not it will return False
	 * @since      3.7.0
	 * @param      string    $data_source    Which platform call this function s
	*/
	public function wpgsi_dbTableExists($tableName = null, $prefix = FALSE){
		if(empty($tableName)){
			return FALSE;
		}
		# database Global object 
		global $wpdb;
		# testing Prefix
		if($prefix){
			$r = $wpdb->get_results("SHOW TABLES LIKE '" . $tableName . "'");
		} else {
			$r = $wpdb->get_results("SHOW TABLES LIKE '" . $wpdb->prefix . $tableName . "'");
		}
		
		if($r){
			return TRUE;
		} else {
			return FALSE;
		}
	}
	
	/**
	 * This Function Will return all the Save integrations from database 
	 * @since      3.4.0
	 * @return     array   	 This Function Will return an array 
	*/
	public function wpgsi_getIntegrations() {
		# Setting Empty Array
		$integrationsArray 	 = array();
		# Getting All Posts
		$listOfConnections   = get_posts(array(
			'post_type'   	 => 'wpgsiIntegration',
			'post_status' 	 => array('publish', 'pending'),
			'posts_per_page' => -1
		));

		# integration loop starts
		foreach($listOfConnections as $key => $value){
			# Compiled to JSON String 
			$post_excerpt =@ json_decode($value->post_excerpt, TRUE);
			# if JSON Compiled successfully 
			if(is_array($post_excerpt) AND ! empty($post_excerpt)){
				$integrationsArray[$key]["IntegrationID"] = isset($value->ID)                    ? $value->ID                     : "";
				$integrationsArray[$key]["DataSource"] 	  = isset($post_excerpt["DataSource"])   ? $post_excerpt["DataSource"]    : "";
				$integrationsArray[$key]["DataSourceID"]  = isset($post_excerpt["DataSourceID"]) ? $post_excerpt["DataSourceID"]  : "";
				$integrationsArray[$key]["Worksheet"] 	  = isset($post_excerpt["Worksheet"])    ? $post_excerpt["Worksheet"]     : "";
				$integrationsArray[$key]["WorksheetID"]   = isset($post_excerpt["WorksheetID"])  ? $post_excerpt["WorksheetID"]   : "";
				$integrationsArray[$key]["Spreadsheet"]   = isset($post_excerpt["Spreadsheet"])  ? $post_excerpt["Spreadsheet"]   : "";
				$integrationsArray[$key]["SpreadsheetID"] = isset($post_excerpt["SpreadsheetID"])? $post_excerpt["SpreadsheetID"] : "";
				$integrationsArray[$key]["Status"] 		  = isset($value->post_status)           ? $value->post_status            : "";
			} else {
				# keeping error log 
                $this->wpgsi_log(get_class($this), __METHOD__,"104", "ERROR: invalid JSON string. JSON decode error on post_excerpt, POST ID IS : " . $value->ID);
			}
		}
		# integration loop Ends
		# return  array with First Value as Bool and second one is integrationsArray array
		if(count($integrationsArray)){
			return array(TRUE, $integrationsArray);
		} else {
			return array(FALSE, $integrationsArray);
		}
	}

	/**
	 * Rebuilds the cached list of integrations. The events ask this list whether anything has to be sent,
	 * so call it after every change: save, delete, duplicate, on or off.
	 * @since      3.9.0
	*/
	public function wpgsi_refresh_integrations(){
		$integrations = $this->wpgsi_getIntegrations();
		if($integrations[0]){
			set_transient('wpgsi_integrations', $integrations[1]);
		} else {
			delete_transient('wpgsi_integrations');
		}
	}

	/**
	 * One security check for admin actions: capability + nonce, and optionally that the ID is one of
	 * the plugin's own posts. Stops the request (wp_die, or a JSON error for AJAX) when anything fails.
	 * @since      3.9.0
	 * @param      string    $nonceAction    Nonce action, e.g. 'wpgsi_duplicate_' . $id
	 * @param      array     $args           nonce_field (default _wpnonce), capability (default manage_options),
	 *                                       post_type (wpgsiIntegration | wpgsiShow), id, ajax (bool)
	 * @return     bool      TRUE when allowed (otherwise the request ends).
	*/
	public function wpgsi_verify_request($nonceAction, $args = array()){
		$args  = array_merge(array('nonce_field' => '_wpnonce', 'capability' => 'manage_options', 'post_type' => '', 'id' => 0, 'ajax' => FALSE), $args);
		$nonce = isset($_REQUEST[$args['nonce_field']]) ? sanitize_text_field(wp_unslash($_REQUEST[$args['nonce_field']])) : '';
		# && (not AND): with AND, PHP would assign only the first check to $ok
		$ok    = (function_exists('current_user_can') && current_user_can($args['capability']) && wp_verify_nonce($nonce, $nonceAction));
		if($ok AND $args['post_type'] !== ''){
			$ok = Wpgsi_Rules::post_type_is(get_post_type(absint($args['id'])), $args['post_type']);
		}
		if($ok){
			return TRUE;
		}
		$this->wpgsi_log(get_class($this), __METHOD__, "403", "ERROR: security check failed for '" . $nonceAction . "'.", array('integration_id' => ($args['post_type'] && Wpgsi_Rules::post_type_is($args['post_type'], 'wpgsiIntegration')) ? absint($args['id']) : 0));
		if($args['ajax']){
			wp_send_json(array(FALSE, __('Security check failed. Reload the page and try again.', 'wpgsi')), 403);
		}
		wp_die(esc_html__('Security check failed. Go back, reload the page and try again.', 'wpgsi'), 403);
		return FALSE;
	}

	/**
	 * The message for a result code in the address (&rms=... and &msg=...) of one of the plugin's pages.
	 * Every handler that redirects tells the user what happened this way.
	 * @since      3.9.0
	 * @param      string    $page    wpgsi | wpgsi-show | wpgsi-settings
	 * @param      string    $code
	 * @return     array     array(success|warning|error, text), empty for an unknown code.
	*/
	public function wpgsi_notice($page, $code){
		$again   = __('Nothing was saved. Please choose everything again and save.', 'wpgsi');
		$notices = array(
			'wpgsi' => array(
				'success'       => array('success', __('Integration saved.', 'wpgsi')),
				'deleted'       => array('success', __('Integration deleted.', 'wpgsi')),
				'duplicated'    => array('success', __('This is the copy. It is switched off: change what you need, save it, then switch it on in the list.', 'wpgsi')),
				'fail'          => array('error', __('This integration was not found.', 'wpgsi')),
				'fail_delete'   => array('error', __('The integration could not be deleted. Please try again.', 'wpgsi')),
				'fail_insert'   => array('error', __('The integration could not be saved. Please try again.', 'wpgsi')),
				'no_capability' => array('error', __('You do not have permission to do this.', 'wpgsi')),
				'sync_saved'    => array('success', __('Automatic update saved.', 'wpgsi')),
				'sync_condition' => array('error', __('Nothing was saved: a condition is not complete. Fill it in, or remove it.', 'wpgsi')),
				'sync_on'       => array('success', __('Automatic update is on. What you change in the sheet from now on updates this site.', 'wpgsi')),
				'sync_off'      => array('success', __('Automatic update is off.', 'wpgsi')),
				'sync_done'     => array('success', __('Your sheet was checked. The result is below.', 'wpgsi')),
				'sync_failed'   => array('error', __('Your sheet could not be checked. The reason is below.', 'wpgsi')),
				'sync_busy'     => array('warning', __('Another update is running right now. Try again in a minute.', 'wpgsi')),
				'empty_edit_id' => array('error', $again),
				'fail_empty_IntegrationTitle'      => array('error', __('Nothing was saved: the integration needs a name.', 'wpgsi')),
				'fail_empty_DataSource'            => array('error', __('Nothing was saved: choose an event.', 'wpgsi')),
				'fail_empty_DataSourceID'          => array('error', __('Nothing was saved: choose an event.', 'wpgsi')),
				'fail_empty_Worksheet_worksheetID' => array('error', __('Nothing was saved: choose a tab of the spreadsheet.', 'wpgsi')),
				'fail_empty_Spreadsheet'           => array('error', __('Nothing was saved: choose a spreadsheet.', 'wpgsi')),
				'fail_empty_SpreadsheetID'         => array('error', __('Nothing was saved: choose a spreadsheet.', 'wpgsi')),
				'fail_empty_Relation'              => array('error', __('Nothing was saved: fill at least one column.', 'wpgsi')),
				'fail_empty_IntegrationPlatform'   => array('error', __('Nothing was saved: this event is not available any more. Is its plugin still active?', 'wpgsi')),
			),
			'wpgsi-show' => array(
				'success'                           => array('success', __('Sheet table saved.', 'wpgsi')),
				'deleted'                           => array('success', __('Sheet table deleted.', 'wpgsi')),
				'enabled'                           => array('success', __('Sheet table switched on.', 'wpgsi')),
				'disabled'                          => array('success', __('Sheet table switched off. Visitors do not see it.', 'wpgsi')),
				'synced'                            => array('success', __('Sheet table updated with the newest data from Google.', 'wpgsi')),
				'saved_empty'                       => array('warning', __('Sheet table saved, but Google sent no data. Check that the tab is not empty, then use "Update now".', 'wpgsi')),
				'fail'                              => array('error', __('That did not work. Please try again.', 'wpgsi')),
				'error'                             => array('error', __('The sheet table could not be saved. Please try again.', 'wpgsi')),
				'spreadsheetID'                     => array('error', __('Nothing was saved: choose a spreadsheet.', 'wpgsi')),
				'spreadsheetName'                   => array('error', __('Nothing was saved: choose a spreadsheet.', 'wpgsi')),
				'worksheetID'                       => array('error', __('Nothing was saved: choose a tab of the spreadsheet.', 'wpgsi')),
				'worksheetName'                     => array('error', __('Nothing was saved: choose a tab of the spreadsheet.', 'wpgsi')),
				'spreadsheetIDorWorksheetNameEmpty' => array('error', __('This table has no spreadsheet or tab. Edit it, choose them and save.', 'wpgsi')),
				'googleWorksheetDataError'          => array('error', __('Google sent no data, so the table was not changed. Check that the tab is not empty and that the spreadsheet is still shared with your service account.', 'wpgsi')),
			),
			'wpgsi-settings' => array(
				'success'        => array('success', __('Google accepted your key. Now share your spreadsheet with the email address below.', 'wpgsi')),
				'removed'        => array('success', __('The key was removed. Nothing is sent to Google Sheets until you add a key again.', 'wpgsi')),
				'false'          => array('error', __('Google did not accept this key. Make a new key and paste the whole file.', 'wpgsi')),
				'false_file'     => array('error', __('This is not a complete key file. Open the downloaded .json file, copy everything from the first { to the last } and paste it here.', 'wpgsi')),
				'log_on'         => array('success', __('The log is switched on.', 'wpgsi')),
				'log_off'        => array('success', __('The log is switched off and its entries are deleted.', 'wpgsi')),
			),
		);
		return isset($notices[$page][$code]) ? $notices[$page][$code] : array();
	}

	/**
	 * "Connect Google first" message with a link to the guide, for sites without a service account key.
	 * @since      3.9.0
	*/
	public function wpgsi_no_credential_notice(){
		echo "<div class='notice notice-warning inline'><p>" . esc_html__('This site is not connected to Google yet, so nothing can be sent or shown.', 'wpgsi') . " <a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=service-account-help')) . "'>" . esc_html__('Connect it with the step-by-step guide', 'wpgsi') . "</a></p></div>";
	}

	/**
	 * "Share your sheet with ..." hint with a copy button. Shown wherever Google can't open a sheet.
	 * @since      3.9.0
	 * @param      string    $refreshAttributes    Attributes of a "Refresh list" button (fixed text from the form, never user data); no button without them.
	 * @return     string    HTML, empty when no credential is saved.
	*/
	public function wpgsi_share_hint($refreshAttributes = ''){
		$credential = get_option('wpgsi_google_credential', FALSE);
		if(! is_array($credential) OR empty($credential['client_email'])){
			return '';
		}
		$html  = "<span class='wpgsi-share-hint'>";
		$html .= esc_html__('Share your spreadsheet (as Editor) with', 'wpgsi') . " <code>" . esc_html($credential['client_email']) . "</code> " . $this->wpgsi_copy_button();
		# The spreadsheet list is cached for 5 minutes, so offer a refresh after sharing
		if($refreshAttributes !== ''){
			$html .= " <button type='button' class='button wpgsi-small' " . $refreshAttributes . ">" . esc_html__('Refresh list', 'wpgsi') . "</button>";
		}
		$html .= "</span>";
		return $html;
	}

	/**
	 * A "Copy" button for the element right before it, like <code>text</code>.
	 * Browsers have navigator.clipboard only on https and localhost; on other sites the text is selected and copied the old way.
	 * @since      3.9.0
	 * @return     string    HTML
	*/
	public function wpgsi_copy_button(){
		$script = 'var c = this.previousElementSibling; if(navigator.clipboard){ navigator.clipboard.writeText(c.textContent); } else { getSelection().selectAllChildren(c); document.execCommand("copy"); } this.innerText = this.getAttribute("data-copied");';
		return "<button type='button' class='button wpgsi-small' data-copied='" . esc_attr__('Copied', 'wpgsi') . "' onclick='" . $script . "'>" . esc_html__('Copy', 'wpgsi') . "</button>";
	}

	# class ends
}
