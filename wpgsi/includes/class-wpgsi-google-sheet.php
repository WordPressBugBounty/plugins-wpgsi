<?php
/**
 * Fired during plugin deactivation.
 * This class defines all code necessary to run during the plugin's deactivation.
 * @since      1.0.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 * @author     javmah <jaedmah@gmail.com>
*/

# This  Google System Will RUN on GOOGLE SERVICE ACCOUNT SO PREVIOUS SYSTEM OF OAUTH2 WILL STOP FROM NOW ON .
# Composer Auto Loads
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/vendor/autoload.php';
use \Firebase\JWT\JWT;

class Wpgsi_Google_Sheet {

	/**
	 * The ID of this plugin.
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name     The ID of this plugin.
	*/
	private $plugin_name;

	/**
	 * The version of this plugin.
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version   The version of this plugin.
	*/
	private $version;

	/**
	 * The events of this plugin.
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $events    The version of this plugin.
	*/
	private $events;

	/**
	 * Private_key_id of  Google Service Account Credentials  
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $private_key_id   Private_key_id of  Google Service Account Credentials  
	 */				
	public $private_key_id;	

	/**
	 * private_key Google Service Account Credentials  
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $private_key    Private_key Google Service Account Credentials  .
	 */		
	public $private_key;	

	/**
	 * Google Service Account Credentials  client_email aka service account email
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $client_email    Google Service Account Credentials  client_email aka service account email
	*/			
	public $client_email;

	/**
	 * Google Service Account Credentials client id 
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $client_id    Google Service Account Credentials client id 
	*/	
	public $client_id;
	
	/**
	 * Common methods used in the all the classes 
	 * @since    3.6.0
	 * @var      object    $version    The current version of this plugin.
	*/	
	public $common;

	/**
	 * construct of this class 
	 * @since    3.6.0
	 * @var      object    $version    The current version of this plugin.
	*/	
	public function __construct($plugin_name, $version, $common){
		# setting Plugin name 
		$this->plugin_name 	= $plugin_name;
		# setting version 
		$this->version 		= $version;
		# Common function
		$this->common 		= $common;
		# getting Gkeys from Saved Options ;
		$gkey 				= get_option('wpgsi_google_credential');
		# Assigned the Class Variables Value ;
		if($gkey AND isset($gkey['private_key_id'], $gkey['private_key'], $gkey['client_email'], $gkey['client_id'])){
			# setting values from saved meta Data
			$this->private_key_id 	= $gkey['private_key_id'];
			$this->private_key 		= $gkey['private_key'];
			$this->client_email 	= $gkey['client_email'];
			$this->client_id 		= $gkey['client_id'];
		}
	}

	/**
     * This is a Testing method for "Wpgsi_Google_Sheet" class, call it to see Functionality      	
     */
	public function wpgsi_google_test(){
		# Log 
		$this->common->wpgsi_log( get_class($this), __METHOD__, "200", "SUCCESS: This is testing; From GOOGLE Class. Check the log.");
	}

	/**
     * Creating google API tokens & Getting tokens from Google                      		
     * @param string|array  $credential Google Service account token.
     * @note Some error On This Function || When There is No Internat it Show error. 
     * @uses 
    */
	public function wpgsi_generatingTokenByCredential(){
		# google credential
	  	$credential   = get_option('wpgsi_google_credential', FALSE);
		# Check is Token array or not
		if(! is_array( $credential )  ){
			$this->common->wpgsi_log(get_class($this),__METHOD__, "300", "ERROR: credential is Not Array." . $credential);
			return array( FALSE, "ERROR: credential is Not Array !" );
		}
		# Check  client_email is set or not 
		if(! isset($credential['client_email'])){
			$this->common->wpgsi_log(get_class( $this ),__METHOD__,"301", "ERROR: client_email not set.");
			return array( FALSE, array('ERROR:'=> 420 , 'Message' => 'ERROR: client_email not set.'));
		}
		#  check client_email is empty or not
		if( empty($credential['client_email'])){
			$this->common->wpgsi_log(get_class( $this ), __METHOD__, "302", "ERROR: client_email is Empty.");
			return array( FALSE, array('ERROR:'=> 420 , 'Message' => "ERROR: client_email is Empty."));
		}
		# Check private_key is set or not
		if(! isset($credential['private_key'])){
			$this->common->wpgsi_log(get_class( $this ),__METHOD__,"303", "ERROR: private_key not set.");
			return array( FALSE, array('ERROR:'=> 420 , 'Message' => "ERROR: private_key not set."));
		}
		# Check private_key is Empty or not
		if(empty($credential['private_key'])){
			$this->common->wpgsi_log(get_class( $this ), __METHOD__, "304", "ERROR: private_key is Empty.");
			return array(FALSE, array('ERROR:'=> 420 , 'Message' => "ERROR: private_key is Empty."));
		}
		# Creating payload
		$payload = array(
		    "iss" 	=>  $credential['client_email'],
		    "scope"	=> 'https://www.googleapis.com/auth/drive',
		    "aud" 	=> 'https://oauth2.googleapis.com/token',
		    "exp"	=>	time()+3600,
		    "iat" 	=> 	time(),
		);

		$jwt  = JWT::encode($payload, $credential['private_key'], 'RS256');

		$args = array(
		    'headers' => array(),
		    'body'    => array(
	            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
	            'assertion'  => $jwt,
	        )
		);
		# Token url Remote request 
		$returns  =  wp_remote_post('https://oauth2.googleapis.com/token', $args);
		# Check & Balance 
		if(is_wp_error($returns) OR !is_array($returns) OR !isset($returns['body'])){
			# Inserting error log 
			$this->common->wpgsi_log( get_class($this),__METHOD__,"305","ERROR:  on token Creation." . json_encode($returns, TRUE));
			return array(FALSE, "ERROR :  on token Creation." . json_encode($returns, TRUE));
		} else {
			# inserting SUCCESS log
			$this->common->wpgsi_log(get_class($this),__METHOD__,"200","SUCCESS: Successfully token created.");
			return array(TRUE, json_decode($returns['body'], TRUE));
		}
	}
	
	public function wpgsi_token(){
		# getting google token 
		$google_token = get_option('wpgsi_google_token', FALSE);
		# Checking Token Validation
		if($google_token  &&  time() > $google_token['expires_in']){
			# if Credentials & Not empty
			$new_token = $this->wpgsi_generatingTokenByCredential();
			# Check & Balance
			if($new_token[0]){
				# Change The Token Info
				$new_token[1]['expires_in'] = time() + $new_token[1]['expires_in'];
				# coping The Token
				$google_token = $new_token[1];
				# Save in Options
				update_option('wpgsi_google_token', $new_token[1]);
			}else{
				# ERROR : false credential ! Google said so ;-D ;
				$this->common->wpgsi_log(get_class($this), __METHOD__,"504", "ERROR: false credential ! Google said so ;-D. from  wpgsi_GoogleSpreadsheets func. " . json_encode($new_token));
				# return the valid token;
				return false;
			}
		}
		# return the valid token;
		return $google_token;
	}

	/**
     * Token Validation Checking , GET request to google server to know detail information on google token.                        		
     * @param array  $token  Google Service account token.
     * @note Some ERROR On This Function || When There is No Internat it Show ERROR. 
     * @uses 
    */
	public function wpgsi_token_validation_checker(){
		# Check access_token elements is set or not;
		if(! isset($this->wpgsi_token()['access_token']) OR empty($this->wpgsi_token()['access_token'])){
			$this->common->wpgsi_log( get_class($this),__METHOD__, "307", "ERROR: access_token elements is_not_set OR access_token is empty !");
			return array( FALSE, "ERROR: access_token elements is_not_set OR access_token is empty !" );
		}
		# If passed parameter is Array and Not String  || Creating Query URL
		$request = wp_remote_get( "https://www.googleapis.com/oauth2/v1/tokeninfo?access_token=" . $this->wpgsi_token()['access_token']);
		# is_wp_error()
		if(is_wp_error($request) OR ! isset($request['response']['code'])  OR $request['response']['code'] != 200){
			$this->common->wpgsi_log(get_class($this),__METHOD__, "309", "ERROR: Token Validation Checked, Invalid token [x]. Response is : " . json_encode($request));
			return array(FALSE,  json_encode($request));
		} else {
			$this->common->wpgsi_log(get_class($this), __METHOD__, "200", "SUCCESS: Token Validation Checked, Valid Token [ok].");
			return  array(TRUE, $request['body']);
		}
	}
	
    /**
     * Fetching the user spreadsheets , That had shared With Service Account Email.                      		
     * @param array  $token       Google Service account token.
     * @note This Function Should Need To Check , Is it a fawo function or use full . 
     * @uses 
     */
	public function wpgsi_spreadsheets(){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			$this->common->wpgsi_log(get_class($this),__METHOD__,"312","ERROR: spreadsheets returns failed. No access token.");
			return array(FALSE, "ERROR: no access token.");
		}
		# Google sends the list in pages (100 files unless asked for more); pageToken asks for the next one
		$url = "https://www.googleapis.com/drive/v3/files?access_token=" . $token['access_token'] . "&pageSize=1000"
				. "&q=" . rawurlencode("mimeType='application/vnd.google-apps.spreadsheet'")
				. "&fields=" . rawurlencode("nextPageToken,files(id,name,mimeType)");
		$spreadsheets = array();
		$pageToken    = '';
		$pages        = 0;
		do {
			$returns = wp_remote_get($url . ($pageToken !== '' ? "&pageToken=" . rawurlencode($pageToken) : ""));
			# Check and Balance the $returns
			if(is_wp_error($returns) OR !isset($returns['response']['code']) OR $returns['response']['code'] != 200){
				$this->common->wpgsi_log(get_class($this),__METHOD__,"312","ERROR: spreadsheets returns failed. Response is : " . json_encode($returns));
				return array(FALSE, json_encode($returns));
			}
			$body = json_decode($returns['body'], TRUE);
			foreach((isset($body['files']) ? $body['files'] : array()) as $file){
				if($file['mimeType'] == "application/vnd.google-apps.spreadsheet"){
					$spreadsheets[$file['id']] = $file['name'];
				}
			}
			$pageToken = isset($body['nextPageToken']) ? (string) $body['nextPageToken'] : '';
			$pages++;
		} while($pageToken !== '' AND $pages < 50);
		return array(TRUE, $spreadsheets);
	}

	/**
     * List of Google worksheets of a given spreadsheet.                       		
     * @param string  		$spreadsheet_id     Google Spreadsheet ID.
     * @param array  		$token        		Google Service account token.
     * @note This Function Should Need To Check , Is it a fawo function or use full . 
     * @uses 
     */
	public function wpgsi_worksheets($spreadsheet_id = '', $fresh = FALSE){
		# Cached for 10 minutes (since 3.9.0): every send used to ask Google for the worksheet list
		$cacheKey = 'wpgsi_ws_' . md5((string) $spreadsheet_id);
		if(! $fresh AND ! $this->wpgsi_refresh_requested()){
			if(isset(self::$memoryCache[$cacheKey])){
				return self::$memoryCache[$cacheKey];
			}
			$cached = get_transient($cacheKey);
			if(is_array($cached) AND ! empty($cached[0])){
				return self::$memoryCache[$cacheKey] = $cached;
			}
		}
		$result = $this->wpgsi_worksheets_uncached($spreadsheet_id);
		unset(self::$memoryCache[$cacheKey]);
		if($result[0]){
			self::$memoryCache[$cacheKey] = $result;
			set_transient($cacheKey, $result, 10 * MINUTE_IN_SECONDS);
		}
		return $result;
	}

	/**
	 * In-request copy of the cached lists (so a page asks the database once).
	 * @since    3.9.0
	 */
	private static $memoryCache = array();

	/**
	 * Forget the cached worksheet list of a spreadsheet (after a tab is created): stored and in-request copy.
	 * @since    3.9.0
	 */
	public function wpgsi_forget_worksheets($spreadsheet_id = ''){
		$cacheKey = 'wpgsi_ws_' . md5((string) $spreadsheet_id);
		unset(self::$memoryCache[$cacheKey]);
		delete_transient($cacheKey);
	}

	/**
	 * Forget every cached spreadsheet / worksheet list kept in this request (used by tests and after big changes).
	 * @since    3.9.0
	 */
	public static function wpgsi_forget_memory_cache(){
		self::$memoryCache = array();
	}

	/**
	 * "Refresh list" link on the integration form (?wpgsi_refresh=1), admins only.
	 * @since    3.9.0
	 */
	public function wpgsi_refresh_requested(){
		return is_admin() AND isset($_GET['wpgsi_refresh']) AND function_exists('current_user_can') AND current_user_can('manage_options');
	}

	/**
	 * The worksheet list straight from Google (see wpgsi_worksheets for the cached version).
	 * @since    3.9.0
	 */
	private function wpgsi_worksheets_uncached($spreadsheet_id = ''){
		# Check spreadsheet_id is empty or not
		if(! is_string($spreadsheet_id)){
			$this->common->wpgsi_log(get_class($this),__METHOD__, "313", "ERROR: spreadsheet_id is not string.");
			return array(FALSE, "ERROR: spreadsheet_id is not string.");
		}
		# Check spreadsheet_id is empty or not
		if(empty($spreadsheet_id)){
			$this->common->wpgsi_log(get_class($this),__METHOD__, "314", "ERROR: spreadsheet_id id is empty!");
			return array(FALSE, "ERROR: spreadsheet_id id is empty!");
		}
		
		# If passed parameter is Array and Not String  || Creating Query URL
		$returns = (isset($this->wpgsi_token()['access_token'])) ? wp_remote_get("https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheet_id . "/?access_token=" . $this->wpgsi_token()['access_token']) : FALSE;
		
		# Response Status Check 
		if(is_wp_error($returns) OR ! isset($returns['response']['code']) OR $returns['response']['code'] != 200){
			$this->common->wpgsi_log(get_class($this), __METHOD__, "318", "ERROR: on getting spreadsheets. " . json_encode($returns));
			return array(FALSE, json_encode($returns));
		}

		# Empty Holder;
		$sheets = array();
		# Body JSON TO ARRAY;
		$body 	= json_decode($returns['body'], TRUE);
		#
		foreach ($body['sheets'] as $value){
			$sheets[$value['properties']['sheetId']] = $value['properties']['title'];
		}
		# returns the worksheets array; 
		return array( TRUE, $sheets );
	}
	
	/**
     * Google spreadsheets and worksheets combine for a relational data structure . 
     * SpreadsheetsID:{"1st worksheetsName":"1st worksheetsKey" ,"2nd worksheetsName":"2nd worksheetsKey"}                             		
     * @param array  $token   Google Service account token.
     * @uses 		 class method's to get the data 
    */
	public function wpgsi_spreadsheetsAndWorksheets($fresh = FALSE){
		# Cached for 5 minutes (since 3.9.0): this asks Google once per spreadsheet, and pages called it twice
		if(! $fresh AND ! $this->wpgsi_refresh_requested()){
			if(isset(self::$memoryCache['wpgsi_sheets_list'])){
				return self::$memoryCache['wpgsi_sheets_list'];
			}
			$cached = get_transient('wpgsi_sheets_list');
			if(is_array($cached) AND ! empty($cached[0])){
				return self::$memoryCache['wpgsi_sheets_list'] = $cached;
			}
		}
		$result = $this->wpgsi_spreadsheetsAndWorksheets_uncached();
		unset(self::$memoryCache['wpgsi_sheets_list']);
		if($result[0]){
			self::$memoryCache['wpgsi_sheets_list'] = $result;
			set_transient('wpgsi_sheets_list', $result, 5 * MINUTE_IN_SECONDS);
		}
		return $result;
	}

	/**
	 * How many spreadsheets get their tabs together with the list. Google allows 60 reads a minute per account,
	 * so in a big account the tabs of the others are loaded when one is chosen (wpgsi_worksheetList).
	 * @since    3.9.0
	 */
	const TABS_WITH_LIST = 40;

	/**
	 * Spreadsheets and worksheets straight from Google (see wpgsi_spreadsheetsAndWorksheets for the cached version).
	 * @since    3.9.0
	 * @return   array    array(TRUE, array(spreadsheet ID => array(name, tabs))), tabs are NULL when they are not loaded.
	 */
	private function wpgsi_spreadsheetsAndWorksheets_uncached(){
		$spreadsheets = $this->wpgsi_spreadsheets();
		if(! $spreadsheets[0]){
			return $spreadsheets;
		}
		$list    = array();
		$asked   = 0;
		$loaded  = 0;
		$failed  = 0;			# in a row
		$error   = '';
		foreach($spreadsheets[1] as $spreadsheetID => $name){
			$tabs = NULL;
			# After 3 failures in a row Google is down or busy: don't keep the page waiting
			if($asked < self::TABS_WITH_LIST AND $failed < 3){
				$asked++;
				$worksheets = $this->wpgsi_worksheets_uncached((string) $spreadsheetID);
				if($worksheets[0]){
					$tabs   = $worksheets[1];
					$failed = 0;
					$loaded++;
				} else {
					$error  = $worksheets[1];
					$failed++;
				}
			}
			$list[$spreadsheetID] = array($name, $tabs);
		}
		if($asked AND ! $loaded){
			return array(FALSE, $error);
		}
		return array(TRUE, $list);
	}

	/**
     * Read Google worksheet 1st row for relation purpose .
     * @param string		$worksheet_name    	Google spreadsheet ID.
     * @param string        $spreadsheets_id    Google worksheet ID.                            		
     * @param array  		$token        		Google Service account token.
     * @uses 
    */
	public function wpgsi_columnTitle($worksheet_name = '',  $spreadsheets_id = ''){
		# check worksheet_name is empty or not  
		if(empty($worksheet_name)){
			return array( FALSE, "ERROR: worksheet_name is Empty. from  wpgsi_columnTitle func");
		}
		# Check spreadsheets_id is empty or not
		if(empty($spreadsheets_id)){
			return array( FALSE, "ERROR: spreadsheets_id is Empty. from  wpgsi_columnTitle func");
		}
		# If passed parameter is Array and Not String  || Creating Query URL
		$request = (isset($this->wpgsi_token()['access_token'])) ? wp_remote_get( 'https://sheets.googleapis.com/v4/spreadsheets/' . $spreadsheets_id . '/values/' . rawurlencode($worksheet_name) . '!A1:YZ1?access_token=' . $this->wpgsi_token()['access_token']) : FALSE;
		
		# If Not response code is not 200 then return ERROR with ERROR code 
		if(is_wp_error($request) OR ! isset($request['response']['code']) OR $request['response']['code'] != 200){
			$this->common->wpgsi_log(get_class( $this ), __METHOD__, "327", "ERROR: on getting worksheet column title || worksheet name '" . $worksheet_name . "', Response is : " . json_encode($request));
			return array( FALSE, json_encode( $request) );
		}

		# Converting json body into PHP array 
		$responseBody = json_decode($request['body'], TRUE);
		# If There are no column title or First ROW is Empty Then Send a Arry with key without value 
		if(! isset($responseBody['values'][0])){
        	return array(TRUE, array("A"=>"","B"=>"","C"=>"","D"=>"","E"=>"","F"=>"","G"=>"","H"=>"","I"=>"","J"=>"","K"=>"","L"=>"","M"=>"","N"=>"","O"=>"","P"=>"","Q"=>"","R"=>"","S"=>"","T"=>"","U"=>"","V"=>"","W"=>"","X"=>"","Y"=>"","Z"=>""));
		}

		# this code is after 3.5.0, This will solve ERROR: invalid JSON string. Please delete this integration & create new one.
		# removing Single quotes &#39;
		$responseBody['values'][0] = str_replace('\'', '&#39;', $responseBody['values'][0]);
		# removing Double quotes  &#34;
		$responseBody['values'][0] = str_replace('"',  '&#34;', $responseBody['values'][0]);
		# Below Are vary Funny Code Just See IT .
		# What A Marka Mara Code ( funny Code as you know it is not int , so how come ) || LOL  || garbage code ...........! Like PHP , Its a BUG of PHP or So called Spacial features. -javmah , Dhaka , Bangladesh . 
		$key_array = array();
		for($i = "A"; $i < 'ZZ' ; $i++ ){
			array_push($key_array, $i);
		}

		# Combining arrays for return 
		$columnKeyTitle  = array_combine(array_slice($key_array, 0, count($responseBody['values'][0])), $responseBody['values'][0]);
		# 
		return array(TRUE, $columnKeyTitle);
	}

	/**
     * Read Google worksheet and process and send that data.
     * @param string		$worksheet_name    	Google spreadsheet ID.
     * @param string        $spreadsheets_id    Google worksheet ID.                            		
     * @param array  		$token        		Google Service account token.
	 * @since    			3.7.3
     * @uses 
    */
	public function wpgsi_googleWorksheetData($worksheet_name = '',  $spreadsheets_id = '', $disableColumns = ""){
		# check worksheet_name is empty or not  
		if(empty($worksheet_name)){
			return array( FALSE, "ERROR: worksheet_name is Empty.");
		}
		# Check spreadsheets_id is empty or not
		if(empty($spreadsheets_id)){
			return array( FALSE, "ERROR: spreadsheets_id is Empty.");
		}
		# If passed parameter is Array and Not String  || Creating Query URL
		$request = (isset($this->wpgsi_token()['access_token'])) ? wp_remote_get( 'https://sheets.googleapis.com/v4/spreadsheets/' . $spreadsheets_id . '/values/' . rawurlencode($worksheet_name) . '?access_token=' . $this->wpgsi_token()['access_token']) : FALSE;
		# If Not response code is not 200 then return ERROR with ERROR code 
		if(is_wp_error($request) OR ! isset($request['response']['code']) OR $request['response']['code'] != 200){
			$this->common->wpgsi_log(get_class( $this ), __METHOD__, "327", "ERROR: on getting worksheet data || worksheet name '" . $worksheet_name . "', Response is : " . json_encode($request));
			return array( FALSE, json_encode( $request) );
		}
		# Converting json body into PHP array 
		$responseBody =@ json_decode($request['body'], TRUE);
		# check error in the body, if error 
		if( empty( $responseBody) OR ! is_array($responseBody) ){
			return array(FALSE, "ERROR: responseBody is empty or not array.");
		}
		# 
		if(! isset($responseBody['values']) AND empty($responseBody['values'])){
			return array(FALSE, "ERROR: google sheet rows are empty.");
		} else {
			# copying values workSheet
			$workSheet = $responseBody['values'];
			#Unsettling  the responseBody
			unset($responseBody);
		}
		# changing data 
		foreach ( $workSheet as $rowID => $row) {
			$cells = array();
			foreach ($row as $cellID => $cellValue) {
				# Hidden columns are left out; the others move up, so every row stays a plain list
				if(is_array($disableColumns) AND in_array((string) $cellID, array_map('strval', $disableColumns), TRUE)){
					continue;
				}
				# Encoded for HTML
				$cells[] = htmlentities((string) $cellValue, ENT_QUOTES, 'UTF-8');
			}
			$workSheet[$rowID] = $cells;
		}
		# main 
		return array(TRUE, $workSheet);
	}

	/**
     * Insert data into Google  spreadsheets 
     * @param string		$spreadsheetID    	Google Spreadsheet ID.
     * @param string        $worksheetsID     	Google worksheet ID.
     *         				If the algorithm used is asymmetric, this is the private key
     * @param array  		$dataArray        	Data array.
     * @uses 				Custom Hooks , like wpgsi_kattas
     */
	public  function wpgsi_append_row($spreadsheetID = '', $worksheetsID = '', $dataArray = ''){
		# error_log( print_r("writing error log to log file ", true) );
		# Check & Balance if spreadsheetID is Empty
		if(empty($spreadsheetID)){
			$this->common->wpgsi_log(get_class($this),__METHOD__,"328", 'ERROR: spreadsheetID is Empty. from wpgsi_append_row func');
			return array( FALSE, "ERROR: spreadsheetID is Empty.");  							//	Should be in ERROR log
		}
		# Check & Balance if worksheetsID is Empty *** carefully if use empty() it will show error on first Sheet
		if(is_null($worksheetsID)){
			$this->common->wpgsi_log(get_class($this),__METHOD__,"329", 'ERROR: worksheetsID is Empty. worksheetsID is : ' . $worksheetsID);
			return array( FALSE, "ERROR: worksheetsID is Empty.");								//	Should be in ERROR log
		}
		# Check & Balance if Data Array is Empty
		if(empty($dataArray)){
			$this->common->wpgsi_log(get_class($this),__METHOD__,"330", 'ERROR: dataArray is Empty.');
			return array( FALSE, "ERROR: dataArray is Empty.");									//	Should be in ERROR log
		}
		# Check & Balance if Data Array is not an array or a Object
		if(! is_array($dataArray)){
			$this->common->wpgsi_log(get_class($this),__METHOD__,"331", 'ERROR: dataArray should be Array.');
			return array( FALSE, "ERROR: dataArray should be Array.");
		}
		
		# getting worksheet Name || because google sheet API need a worksheet name NOT worksheet Id so ;
		$worksheets = $this->wpgsi_worksheets($spreadsheetID);
		# Check & Balance 
		if($worksheets[0] AND isset($worksheets[1][$worksheetsID])){
			$worksheetName = $worksheets[1][$worksheetsID];
		} else {
			$this->common->wpgsi_log(get_class($this),__METHOD__, "335", "ERROR : " . json_encode($worksheets));
			return array(FALSE,  "ERROR: " . json_encode($worksheets));
		}
		# Append by worksheet name
		return $this->wpgsi_append_values($spreadsheetID, $worksheetName, $dataArray);
	}

	/**
	 * Appends one row to a worksheet by its name.
	 * Google's HTTP status is checked, so a 403 (sheet not shared) or 404 is reported as an error, not as success.
	 * @since    3.9.0
	 * @param    string    $spreadsheetID
	 * @param    string    $worksheetName
	 * @param    array     $dataArray      column letter => value
	 * @return   array     array(bool, message, http code)
	 */
	public function wpgsi_append_values($spreadsheetID = '', $worksheetName = '', $dataArray = array()){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "ERROR: no valid Google token. Check the Settings page.", 0);
		}
		# Request link
		$url  = "https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "/values/" . rawurlencode($worksheetName . "!A:A") . ":append?valueInputOption=USER_ENTERED";
		# Argument Array
		$args = array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token['access_token'],
				'Content-Type'  => 'application/json',
			),
			'body'    => json_encode(array("range" => $worksheetName . "!A:A", "majorDimension" => "ROWS", "values" => array(array_values($dataArray)))),
			'timeout' => 20,
		);
		# instantiate the Request
		$return = wp_remote_post($url, $args);
		return $this->wpgsi_response($return, __METHOD__, "336", json_encode(array_values($dataArray)));
	}

	/**
	 * Overwrites one existing row (used by "update existing row").
	 * @since    3.9.0
	 * @param    string    $spreadsheetID
	 * @param    string    $worksheetName
	 * @param    int       $rowNumber      1-based sheet row number.
	 * @param    array     $dataArray      column letter => value
	 * @return   array     array(bool, message, http code)
	 */
	public function wpgsi_update_row($spreadsheetID = '', $worksheetName = '', $rowNumber = 0, $dataArray = array()){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "ERROR: no valid Google token. Check the Settings page.", 0);
		}
		$range = $worksheetName . "!A" . (int) $rowNumber;
		$url   = "https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
		$args  = array(
			'method'  => 'PUT',
			'headers' => array(
				'Authorization' => 'Bearer ' . $token['access_token'],
				'Content-Type'  => 'application/json',
			),
			'body'    => json_encode(array("range" => $range, "majorDimension" => "ROWS", "values" => array(array_values($dataArray)))),
			'timeout' => 20,
		);
		$return = wp_remote_request($url, $args);
		return $this->wpgsi_response($return, __METHOD__, "337", "row " . (int) $rowNumber . " updated " . json_encode(array_values($dataArray)));
	}

	/**
	 * Finds the first row whose cell in $columnLetter equals $value.
	 * @since    3.9.0
	 * @return   array    array(TRUE, row number or 0 when not found) | array(FALSE, error message, http code)
	 */
	public function wpgsi_find_row($spreadsheetID = '', $worksheetName = '', $columnLetter = 'A', $value = ''){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "ERROR: no valid Google token. Check the Settings page.", 0);
		}
		$columnLetter = preg_replace('/[^A-Z]/', '', strtoupper($columnLetter));
		$url     = "https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "/values/" . rawurlencode($worksheetName . "!" . $columnLetter . ":" . $columnLetter) . "?majorDimension=COLUMNS";
		$request = wp_remote_get($url, array('headers' => array('Authorization' => 'Bearer ' . $token['access_token']), 'timeout' => 20));
		$code    = (! is_wp_error($request) AND isset($request['response']['code'])) ? (int) $request['response']['code'] : 0;
		if($code != 200){
			$this->common->wpgsi_log(get_class($this), __METHOD__, "338", "ERROR: could not read column " . $columnLetter . " of '" . $worksheetName . "'. " . json_encode($request));
			return array(FALSE, "ERROR: could not read column " . $columnLetter . " of '" . $worksheetName . "'.", $code);
		}
		$body   = json_decode($request['body'], TRUE);
		$values = isset($body['values'][0]) ? $body['values'][0] : array();
		foreach($values as $index => $cell){
			if(trim((string) $cell) === trim((string) $value)){
				return array(TRUE, $index + 1);
			}
		}
		return array(TRUE, 0);
	}

	/**
	 * Makes sure a worksheet (tab) exists. Creates it with the header row when it is missing.
	 * @since    3.9.0
	 * @param    string    $spreadsheetID
	 * @param    string    $worksheetName
	 * @param    array     $headerRow       Column titles written as the first row of a new tab.
	 * @return   array     array(bool, message)
	 */
	public function wpgsi_ensure_worksheet($spreadsheetID = '', $worksheetName = '', $headerRow = array()){
		$worksheets = $this->wpgsi_worksheets($spreadsheetID);
		if(! $worksheets[0]){
			return array(FALSE, "ERROR: could not list worksheets. " . $worksheets[1]);
		}
		if(in_array($worksheetName, $worksheets[1], TRUE)){
			return array(TRUE, "exists");
		}
		# Not in the cached list: ask Google again before creating it (someone may have added it meanwhile)
		$worksheets = $this->wpgsi_worksheets($spreadsheetID, TRUE);
		if($worksheets[0] AND in_array($worksheetName, $worksheets[1], TRUE)){
			return array(TRUE, "exists");
		}
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "ERROR: no valid Google token. Check the Settings page.");
		}
		$return = wp_remote_post("https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . ":batchUpdate", array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token['access_token'],
				'Content-Type'  => 'application/json',
			),
			'body'    => json_encode(array("requests" => array(array("addSheet" => array("properties" => array("title" => $worksheetName)))))),
			'timeout' => 20,
		));
		$created = $this->wpgsi_response($return, __METHOD__, "339", "worksheet '" . $worksheetName . "' created.");
		if(! $created[0]){
			return $created;
		}
		# The cached worksheet lists are out of date now
		$this->wpgsi_forget_worksheets($spreadsheetID);
		unset(self::$memoryCache['wpgsi_sheets_list']);
		delete_transient('wpgsi_sheets_list');
		# Header row on the new tab
		$headerRow = array_filter((array) $headerRow, 'strlen');
		if($headerRow){
			$this->wpgsi_append_values($spreadsheetID, $worksheetName, array_map('html_entity_decode', (array) $headerRow));
		}
		return array(TRUE, "created");
	}

	/**
	 * Can the service account open this spreadsheet? Used by the health check.
	 * @since    3.9.0
	 * @return   array    array(bool, message, http code, worksheets array)
	 */
	public function wpgsi_spreadsheet_access($spreadsheetID = ''){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "No valid Google token.", 0, array());
		}
		$request = wp_remote_get("https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "?fields=sheets.properties", array('headers' => array('Authorization' => 'Bearer ' . $token['access_token']), 'timeout' => 20));
		$code    = (! is_wp_error($request) AND isset($request['response']['code'])) ? (int) $request['response']['code'] : 0;
		if($code != 200){
			return array(FALSE, $this->wpgsi_error_text($code, $request), $code, array());
		}
		$body   = json_decode($request['body'], TRUE);
		$sheets = array();
		if(isset($body['sheets']) AND is_array($body['sheets'])){
			foreach($body['sheets'] as $sheet){
				$sheets[$sheet['properties']['sheetId']] = $sheet['properties']['title'];
			}
		}
		return array(TRUE, "OK", 200, $sheets);
	}

	/**
	 * Reads a tab, or a part of it, as plain texts: numbers without thousands separators or currency, dates as shown.
	 * Not encoded for HTML (wpgsi_googleWorksheetData() is, for tables on the site).
	 * @since    3.10.0
	 * @param    string    $spreadsheetID
	 * @param    string    $worksheetName
	 * @param    string    $cells           For example "A5:F5", empty for the whole tab.
	 * @return   array     array(TRUE, rows) | array(FALSE, error message, http code)
	 */
	public function wpgsi_read_rows($spreadsheetID = '', $worksheetName = '', $cells = ''){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "ERROR: no valid Google token. Check the Settings page.", 0);
		}
		$range   = "'" . str_replace("'", "''", $worksheetName) . "'" . ($cells !== '' ? "!" . $cells : '');
		$url     = "https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "/values/" . rawurlencode($range) . "?valueRenderOption=UNFORMATTED_VALUE&dateTimeRenderOption=FORMATTED_STRING";
		$request = wp_remote_get($url, array('headers' => array('Authorization' => 'Bearer ' . $token['access_token']), 'timeout' => 20));
		$code    = (! is_wp_error($request) AND isset($request['response']['code'])) ? (int) $request['response']['code'] : 0;
		$body    = ($code == 200) ? json_decode($request['body'], TRUE) : NULL;
		if(! is_array($body)){
			return array(FALSE, "ERROR: " . $this->wpgsi_error_text($code, $request), $code);
		}
		$rows = array();
		foreach((isset($body['values']) AND is_array($body['values'])) ? $body['values'] : array() as $row){
			$rows[] = array_map(function($cell){
				return is_bool($cell) ? ($cell ? 'TRUE' : 'FALSE') : (string) $cell;
			}, $row);
		}
		return array(TRUE, $rows);
	}

	/**
	 * Language and country of a spreadsheet, like en_US: it decides if 05/06/2026 is 5 June or May 6. Remembered for a day.
	 * @since    3.10.0
	 * @return   string    '' when Google does not answer.
	 */
	public function wpgsi_sheet_locale($spreadsheetID = ''){
		$key    = 'wpgsi_locale_' . md5($spreadsheetID);
		$locale = get_transient($key);
		if($locale !== FALSE){
			return $locale;
		}
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return '';
		}
		$request = wp_remote_get("https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "?fields=properties.locale", array('headers' => array('Authorization' => 'Bearer ' . $token['access_token']), 'timeout' => 20));
		$body    = (wp_remote_retrieve_response_code($request) == 200) ? json_decode(wp_remote_retrieve_body($request), TRUE) : NULL;
		if(! isset($body['properties']['locale'])){
			return '';
		}
		set_transient($key, $body['properties']['locale'], DAY_IN_SECONDS);
		return $body['properties']['locale'];
	}

	/**
	 * Writes one cell, for example the ID of an item that was made from a row.
	 * @since    3.10.0
	 * @return   array     array(bool, message, http code)
	 */
	public function wpgsi_write_cell($spreadsheetID = '', $worksheetName = '', $cell = '', $value = ''){
		$token = $this->wpgsi_token();
		if(! isset($token['access_token'])){
			return array(FALSE, "ERROR: no valid Google token. Check the Settings page.", 0);
		}
		$range  = "'" . str_replace("'", "''", $worksheetName) . "'!" . $cell;
		$return = wp_remote_request("https://sheets.googleapis.com/v4/spreadsheets/" . $spreadsheetID . "/values/" . rawurlencode($range) . "?valueInputOption=RAW", array(
			'method'  => 'PUT',
			'headers' => array('Authorization' => 'Bearer ' . $token['access_token'], 'Content-Type' => 'application/json'),
			'body'    => json_encode(array("range" => $range, "majorDimension" => "ROWS", "values" => array(array($value)))),
			'timeout' => 20,
		));
		return $this->wpgsi_response($return, __METHOD__, "343", "cell " . $cell . " is now " . $value);
	}

	/**
	 * Turns a Google response into array(bool, message, http code) and logs errors.
	 * @since    3.9.0
	 */
	private function wpgsi_response($return, $method, $errorCode, $successText){
		$code = (! is_wp_error($return) AND isset($return['response']['code'])) ? (int) $return['response']['code'] : 0;
		if($code >= 200 AND $code < 300){
			$this->common->wpgsi_log(get_class($this), $method, "200", "SUCCESS: " . $successText);
			return array(TRUE, $successText, $code);
		}
		$message = $this->wpgsi_error_text($code, $return);
		$this->common->wpgsi_log(get_class($this), $method, $errorCode, "ERROR: " . $message . " " . json_encode($return));
		return array(FALSE, "ERROR: " . $message, $code);
	}

	/**
	 * Short, readable reason for a failed Google request.
	 * @since    3.9.0
	 */
	public function wpgsi_error_text($code, $return = NULL){
		if($code == 403 OR $code == 404){
			return "Google can't open this spreadsheet (HTTP " . $code . "). Share the spreadsheet with your service account email.";
		}
		if($code == 401){
			return "Google rejected the token (HTTP 401). Re-save the service account credentials.";
		}
		if($code == 429){
			return "Google rate limit reached (HTTP 429). Try again in a minute.";
		}
		if(is_wp_error($return)){
			return "Request failed: " . $return->get_error_message();
		}
		$body = (is_array($return) AND isset($return['body'])) ? json_decode($return['body'], TRUE) : NULL;
		if(isset($body['error']['message'])){
			return $body['error']['message'] . " (HTTP " . $code . ")";
		}
		return "Unexpected response (HTTP " . $code . ").";
	}

	/**
	 * The service account email, used in the "share your sheet" hints.
	 * @since    3.9.0
	 * @return   string
	 */
	public function wpgsi_service_account_email(){
		$credential = get_option('wpgsi_google_credential', FALSE);
		return (is_array($credential) AND isset($credential['client_email'])) ? (string) $credential['client_email'] : '';
	}
}
// SELECT * FROM `wp_posts` WHERE ID = 2272;
// [["ID"," user name ","test data"],["1"," hmm show error","1720012412\\+  &#039;&#039;  \/\/  \\\\\\ &#039; "]]