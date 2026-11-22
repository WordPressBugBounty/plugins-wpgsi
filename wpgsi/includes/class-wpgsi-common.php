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
			if(isset($data[$value])){
				# "{{field}}" and "{{field|format}}" both stand for "field"
				$rtnArr[Wpgsi_Rules::relation_field($key)] = ($data[$value] == '--' )? '' : trim($data[$value] );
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
	 * "Share your sheet with ..." hint with a copy button. Shown wherever Google can't open a sheet.
	 * @since      3.9.0
	 * @return     string    HTML, empty when no credential is saved.
	*/
	public function wpgsi_share_hint(){
		$credential = get_option('wpgsi_google_credential', FALSE);
		if(! is_array($credential) OR empty($credential['client_email'])){
			return '';
		}
		$email = esc_attr($credential['client_email']);
		$html  = "<span class='wpgsi-share-hint'>";
		$html .= esc_html__('Share your spreadsheet (as Editor) with', 'wpgsi') . " <code>" . esc_html($credential['client_email']) . "</code> ";
		$html .= "<button type='button' class='button-secondary button-small' onclick='navigator.clipboard.writeText(\"" . $email . "\"); this.innerText=\"" . esc_attr__('Copied', 'wpgsi') . "\";'>" . esc_html__('Copy', 'wpgsi') . "</button>";
		# The spreadsheet list is cached for 5 minutes, so offer a refresh after sharing
		if(is_admin() AND isset($_GET['page']) AND $_GET['page'] === 'wpgsi'){
			$html .= " <a href='" . esc_url(add_query_arg('wpgsi_refresh', '1')) . "' style='text-decoration: none;'>" . esc_html__('Refresh list', 'wpgsi') . "</a>";
		}
		$html .= "</span>";
		return $html;
	}

	# class ends
}
