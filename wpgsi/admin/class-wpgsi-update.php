<?php

/**
 * This is new remote update class, This call will update wordPress From google Sheet.
 * This call  has Dependence in googleSheet class for Token Generation 
 * @since      3.6.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 * @author     javmah <jaedmah@gmail.com>
 */
class Wpgsi_Update {
    /**
     * Events Children titles .
     * @since   3.7.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    private $plugin_name;

    /**
     * Product fields WooCommerce saves itself => the custom field they are kept in.
     * @since    3.10.0
     */
    const PRODUCT_FIELDS = array(
        'sku'                => '_sku',
        'price'              => '_price',
        'regular_price'      => '_regular_price',
        'sale_price'         => '_sale_price',
        'manage_stock'       => '_manage_stock',
        'stock_quantity'     => '_stock',
        'stock_status'       => '_stock_status',
        'backorders'         => '_backorders',
        'sold_individually'  => '_sold_individually',
        'weight'             => '_weight',
        'length'             => '_length',
        'width'              => '_width',
        'height'             => '_height',
        'tax_status'         => '_tax_status',
        'tax_class'          => '_tax_class',
        'purchase_note'      => '_purchase_note',
        'virtual'            => '_virtual',
        'featured'           => '_featured',
        'catalog_visibility' => '_visibility',
    );

    const PRODUCT_NUMBERS = array(
        'price',
        'regular_price',
        'sale_price',
        'stock_quantity',
        'weight',
        'length',
        'width',
        'height'
    );

    /**
     * Events Children titles .
     * @since    3.7.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    private $version;

    /**
     * Events Children titles.
     * @since    3.7.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public $googleSheet;

    /**
     * Common methods used in the all the classes 
     * @since    3.6.0
     * @var      object    $version    The current version of this plugin.
     */
    public $common;

    /**
     * Common methods used in the all the classes 
     * @since    3.7.0
     * @var      object    $version    The current version of this plugin.
     */
    public $adminClass;

    /**
     * Class Constrictors. Setting the class Variables
     * @since    3.7.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function __construct(
        $plugin_name,
        $version,
        $googleSheet,
        $adminClass,
        $common
    ) {
        # Plugin Name
        $this->plugin_name = $plugin_name;
        # WPGSI version
        $this->version = $version;
        # Events
        $this->googleSheet = $googleSheet;
        # Events
        $this->adminClass = $adminClass;
        # Events
        $this->common = $common;
    }

    /**
     * This is a Admin notification function 
     * This Will use for test and Debug 
     * @since    	3.7.0
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_update_notices() {
        // echo"<pre>";
        // echo"</pre>";
    }

    /**
     * REST API end Point creator, This Function Will create two rest end point one for data acceptance and another for Update data
     * Request will be POST
     * Payload will be <token> and Sheet JSON data 
     * END POINT WILL BE : http://localhost/office/wp-json/wpgsi/update/ 
     * @since    	3.6.0
     * @return 	   	array 	Integrations details.
     */
    /**
     * Two-way sync (Professional): may this sheet row overwrite the WordPress item?
     * Uses the integration's conflict setting (sheet | wordpress | newest), see Wpgsi_Rules::conflict_decision().
     * Skipped rows are logged.
     * @since    3.9.0
     * @param    int      $integrationID
     * @param    string   $type         post | user
     * @param    int      $objectID
     * @param    array    $row          The saved row (mainData, metaData, sheetTime).
     * @return   bool     TRUE = apply the row.
     */
    public function wpgsi_sheet_may_update(
        $integrationID,
        $type,
        $objectID,
        $row
    ) {
        $mode = 'sheet';
        if ( $mode === 'sheet' ) {
            return TRUE;
        }
        $objectID = absint( $objectID );
        if ( $type === 'user' ) {
            $syncedAt = (int) get_user_meta( $objectID, '_wpgsi_synced_at', TRUE );
            $wpChangedAt = (int) get_user_meta( $objectID, '_wpgsi_modified_at', TRUE );
        } else {
            $syncedAt = (int) get_post_meta( $objectID, '_wpgsi_synced_at', TRUE );
            $modified = get_post_field( 'post_modified_gmt', $objectID );
            $wpChangedAt = ( ($modified and $modified !== '0000-00-00 00:00:00') ? (int) strtotime( $modified . ' UTC' ) : 0 );
        }
        $sheetChangedAt = ( isset( $row['sheetTime'] ) ? (int) $row['sheetTime'] : 0 );
        if ( Wpgsi_Rules::conflict_decision(
            $mode,
            $syncedAt,
            $wpChangedAt,
            $sheetChangedAt
        ) === 'apply' ) {
            return TRUE;
        }
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "340",
            "SKIPPED: " . $type . " " . $objectID . " changed in WordPress after the last sync, so the sheet row was not applied (conflict setting: " . (( $mode === 'wordpress' ? 'WordPress wins' : 'newest change wins' )) . ").",
            array(
                "integration_id" => $integrationID,
            )
        );
        return FALSE;
    }

    /**
     * Remembers that a WordPress item was just updated from the sheet (two-way sync bookkeeping).
     * @since    3.9.0
     */
    public function wpgsi_sheet_synced( $type, $objectID ) {
    }

    /**
     * Text of a cell. Tags are cleaned; text without tags stays as it was typed ("&" in a link or SKU, the number 0).
     * @since    3.10.0
     */
    private function wpgsi_clean( $value ) {
        $value = ( is_scalar( $value ) ? (string) $value : '' );
        return ( strpbrk( $value, '<>' ) === FALSE ? wp_kses_no_null( $value ) : wp_kses_post( $value ) );
    }

    /**
     * Saves one row of the sheet in a database table: a number in the primary key updates that row, an empty one makes a new row.
     * Cells of columns the table does not have are left out, and so is a row with text where the number should be (the titles).
     * @since    3.10.0
     * @return   int|false    Rows changed, FALSE when the database refused it.
     */
    private function wpgsi_save_table_row( $table, $primaryKey, $row ) {
        global $wpdb;
        $types = array();
        foreach ( (array) $wpdb->get_results( "SHOW COLUMNS FROM `" . str_replace( '`', '', $table ) . "`", ARRAY_A ) as $column ) {
            $types[$column['Field']] = $column['Type'];
        }
        $row = array_filter( array_intersect_key( (array) $row, $types ), 'is_scalar' );
        $key = ( isset( $row[$primaryKey] ) ? trim( (string) $row[$primaryKey] ) : '' );
        if ( $key === '' or $key === '0' ) {
            unset($row[$primaryKey]);
            return ( $row ? $wpdb->insert( $table, $row ) : 0 );
        }
        if ( is_numeric( $key ) ) {
            unset($row[$primaryKey]);
            return ( $row ? $wpdb->update( $table, $row, array(
                $primaryKey => $key,
            ) ) : 0 );
        }
        return ( stripos( $types[$primaryKey], 'int' ) === FALSE ? $wpdb->insert( $table, $row ) : 0 );
    }

    # "News, Food" or "News,Food" => array('News', 'Food')
    private function wpgsi_names( $text ) {
        return array_values( array_filter( array_map( 'trim', explode( ',', (string) $text ) ), 'strlen' ) );
    }

    # Statuses a sheet may use: status => name
    public static function post_statuses() {
        $statuses = wp_list_pluck( get_post_stati( array(), 'objects' ), 'label' );
        return array_diff_key( $statuses, array(
            'auto-draft' => 1,
            'inherit'    => 1,
        ) );
    }

    /**
     * Date of a post from a cell, in the time of the site.
     * @since    3.10.0
     * @param    string   $text
     * @param    int      $postID      A date without a time keeps the time when the day is the same.
     * @param    bool     $dayFirst    05/06/2026 is 5 June.
     * @return   string   Y-m-d H:i:s, '' when it is not a date.
     */
    public static function post_date( $text, $postID = 0, $dayFirst = NULL ) {
        $text = trim( (string) $text );
        # Date cells sent by the script of the sheet: 2026-01-05T14:30:00.000Z
        if ( preg_match( '/^([0-9]{4}-[0-9]{2}-[0-9]{2})T([0-9:]{8})(\\.[0-9]+)?Z$/D', $text, $found ) ) {
            return get_date_from_gmt( $found[1] . ' ' . $found[2] );
        }
        $dayFirst = ( $dayFirst === NULL ? self::day_first() : $dayFirst );
        $date = Wpgsi_Rules::sync_date( $text, current_datetime(), $dayFirst );
        if ( !$date ) {
            return '';
        }
        $old = ( $postID ? (string) get_post_field( 'post_date', $postID, 'raw' ) : '' );
        if ( !$date[1] and substr( $old, 0, 10 ) === $date[0]->format( 'Y-m-d' ) ) {
            return $old;
        }
        return $date[0]->format( ( $date[1] ? 'Y-m-d H:i:s' : 'Y-m-d 00:00:00' ) );
    }

    # 05/06/2026 is 5 June in the date format of this site
    public static function day_first() {
        return (bool) preg_match( '/^[^mnFM]*[dj]/', (string) get_option( 'date_format' ) );
    }

    /**
     * Saves a row as a post, page, product or custom post. An empty title, status, date or type means "as it is".
     * @since    3.10.0
     * @return   int|WP_Error
     */
    private function wpgsi_save_post( $data ) {
        $id = ( isset( $data['ID'] ) ? absint( $data['ID'] ) : 0 );
        if ( !$id and !empty( $data['ID'] ) ) {
            return new WP_Error('wpgsi_id', sprintf( __( '"%s" is not an ID.', 'wpgsi' ), $data['ID'] ));
        }
        foreach ( array(
            'post_title',
            'post_status',
            'post_date',
            'post_type',
            'comment_status'
        ) as $field ) {
            if ( isset( $data[$field] ) and trim( $data[$field] ) === '' ) {
                unset($data[$field]);
            }
        }
        if ( isset( $data['post_status'] ) ) {
            $status = Wpgsi_Rules::post_status( $data['post_status'], self::post_statuses() );
            if ( $status === '' ) {
                return new WP_Error('wpgsi_status', sprintf( __( '"%s" is not a status. Use publish, draft, pending or private.', 'wpgsi' ), $data['post_status'] ) . (( $id ? " ID: " . $id : '' )));
            }
            $data['post_status'] = $status;
        }
        if ( isset( $data['post_date'] ) ) {
            $date = self::post_date( $data['post_date'], $id );
            if ( $date === '' ) {
                return new WP_Error('wpgsi_date', sprintf( __( '"%s" is not a date.', 'wpgsi' ), $data['post_date'] ) . (( $id ? " ID: " . $id : '' )));
            }
            $data['post_date'] = $date;
            $data['post_date_gmt'] = get_gmt_from_date( $date );
            $data['edit_date'] = TRUE;
        }
        if ( !$id ) {
            return wp_insert_post( wp_slash( $data ), TRUE );
        }
        # The trash remembers the old status, so the item can be put back
        if ( isset( $data['post_status'] ) and $data['post_status'] === 'trash' ) {
            return ( (get_post_status( $id ) === 'trash' or wp_trash_post( $id )) ? $id : new WP_Error('wpgsi_trash', sprintf( __( 'ID %d could not be moved to the trash.', 'wpgsi' ), $id )) );
        }
        return wp_update_post( wp_slash( $data ), TRUE );
    }

    /**
     * Saves prices, stock and other WooCommerce fields of a product, so the selling price, the stock status and the shop list follow.
     * What can't be used is in the log, the rest is saved.
     * @since    3.10.0
     * @param    int      $productID
     * @param    array    $fields       field => text (PRODUCT_FIELDS)
     */
    private function wpgsi_save_product( $productID, $fields ) {
        clean_post_cache( $productID );
        $product = ( ($fields and function_exists( 'wc_get_product' )) ? wc_get_product( $productID ) : FALSE );
        if ( !$product ) {
            return;
        }
        $problems = array();
        $fields = array_map( 'trim', $fields );
        # "Price" is what the customer pays: the sale price while the product is on sale, otherwise the regular price
        if ( isset( $fields['price'] ) ) {
            if ( !isset( $fields['regular_price'] ) and !isset( $fields['sale_price'] ) ) {
                $fields[( $product->is_on_sale( 'edit' ) ? 'sale_price' : 'regular_price' )] = $fields['price'];
            }
            unset($fields['price']);
        }
        if ( isset( $fields['stock_quantity'] ) and is_numeric( $fields['stock_quantity'] ) and !isset( $fields['manage_stock'] ) ) {
            $product->set_manage_stock( TRUE );
        }
        $choices = array(
            'stock_status'       => wc_get_product_stock_status_options(),
            'backorders'         => wc_get_product_backorder_options(),
            'catalog_visibility' => wc_get_product_visibility_options(),
            'tax_status'         => array(
                'taxable'  => 'taxable',
                'shipping' => 'shipping',
                'none'     => 'none',
            ),
        );
        foreach ( $fields as $field => $value ) {
            # An empty cell only means something for what a product can do without
            if ( $value === '' and !in_array( $field, array(
                'sale_price',
                'sku',
                'weight',
                'length',
                'width',
                'height',
                'purchase_note',
                'tax_class'
            ), TRUE ) ) {
                continue;
            }
            if ( $value !== '' and in_array( $field, self::PRODUCT_NUMBERS, TRUE ) and !is_numeric( $value ) ) {
                $problems[] = sprintf( __( '"%s" is not a number.', 'wpgsi' ), $value ) . " (" . $field . ")";
                continue;
            }
            if ( isset( $choices[$field] ) ) {
                $choice = Wpgsi_Rules::post_status( $value, $choices[$field] );
                if ( $choice === '' ) {
                    $problems[] = sprintf( __( '"%s" is not possible here.', 'wpgsi' ), $value ) . " (" . $field . ")";
                    continue;
                }
                $value = $choice;
            }
            if ( in_array( $field, array(
                'manage_stock',
                'featured',
                'virtual',
                'sold_individually'
            ), TRUE ) ) {
                $value = wc_string_to_bool( strtolower( $value ) );
            }
            try {
                $product->{'set_' . $field}( $value );
            } catch ( Exception $error ) {
                $problems[] = $error->getMessage() . " (" . $field . ": " . $value . ")";
            }
        }
        $product->save();
        if ( $problems ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "326",
                "ERROR: product " . $productID . ": " . implode( ' ', $problems )
            );
        }
    }

    /**
     * profile_update: users have no "modified" date in WordPress, so keep one for the conflict check.
     * @since    3.9.0
     */
    public function wpgsi_user_modified( $userID ) {
    }

    public function wpgsi_register_rest_route() {
        # For receiving data and saving that to option table
        register_rest_route( 'wpgsi', '/accept', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'wpgsi_callBackFuncAccept'),
            'permission_callback' => array($this, 'wpgsi_permission_check'),
            'args'                => array(
                'token' => array(
                    'required' => true,
                    'type'     => 'string',
                ),
            ),
        ) );
        # For updating data site data
        register_rest_route( 'wpgsi', '/update', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'wpgsi_callBackFuncUpdate'),
            'permission_callback' => array($this, 'wpgsi_permission_check'),
            'args'                => array(
                'token' => array(
                    'required' => true,
                    'type'     => 'string',
                ),
            ),
        ) );
    }

    /**
     * Permission callback for REST routes
     */
    public function wpgsi_permission_check( $request ) {
        $token = $request->get_param( 'token' );
        // Fallback: Check JSON body explicitly if get_param fails
        if ( empty( $token ) ) {
            $json_params = $request->get_json_params();
            if ( !empty( $json_params ) && isset( $json_params['token'] ) ) {
                $token = $json_params['token'];
            }
        }
        if ( empty( $token ) ) {
            // Try getting from headers if not in params - just in case
            $token = $request->get_header( 'x-wpgsi-token' );
            if ( empty( $token ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "401",
                    "ERROR: Token not provided in request params (param/json/header)."
                );
                return new WP_Error('rest_forbidden', 'Token missing from request', array(
                    'status' => 401,
                ));
            }
        }
        $decoded = base64_decode( $token );
        if ( false === $decoded || strpos( $decoded, '.' ) === false ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "401",
                "ERROR: Token decode failed or format invalid."
            );
            return new WP_Error('rest_forbidden', 'Invalid token format', array(
                'status' => 401,
            ));
        }
        // Update the wpgsi_permission_check to match the new format
        list( $payload, $signature ) = explode( '.', $decoded, 2 );
        $expected_signature = hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
        # NOTE: $payload is now Base64(JSON). This fixes the "dot in JSON" bug.
        if ( hash_equals( $expected_signature, $signature ) ) {
            return true;
        }
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "401",
            "ERROR: Token signature mismatch. Payload: " . $payload
        );
        return new WP_Error('rest_forbidden', 'Signature Mismatch.', array(
            'status' => 401,
        ));
    }

    /**
     * This is the callback function of register_rest_route() Function
     * This Function get the Request data & handel the Request and return the response 
     * *** IMPORTANT  if you use *** POST MAN *** mast use data as JSON ***
     * @param       $Request data 
     * @since    	3.6.0
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_callBackFuncAccept( $data ) {
        # Check & Balance; Check to see data <token> is empty or not
        if ( !isset( $data['token'] ) or empty( $data['token'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "300",
                "ERROR: update error from Google Sheet. token is empty."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: update error from Google Sheet. token is empty.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # converting data from base64 string
        $decoded = base64_decode( $data['token'] );
        if ( strpos( $decoded, '.' ) !== false ) {
            list( $b64Payload, $signature ) = explode( '.', $decoded, 2 );
            $jsonString = base64_decode( $b64Payload );
            // Fix: Decode payload to get JSON
        } else {
            $jsonString = "";
            // Fail
        }
        # encoding JSON string to PHP array
        $updateInfo = json_decode( $jsonString, TRUE );
        # User information validation;  $updateInfo array and isset( ) check for ID, UID, email
        if ( !is_array( $updateInfo ) or !isset( $updateInfo['ID'], $updateInfo['UID'], $updateInfo['email'] ) ) {
            echo "DANGER: update error from Google Sheet. Not array or ID, UID, email, URL is not set !";
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "301",
                "ERROR: update error from Google Sheet. Not array or ID, UID, email, URL is not set !"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: update error from Google Sheet. token is empty.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # integration Id
        if ( empty( $updateInfo['ID'] ) or !is_numeric( $updateInfo['ID'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "302",
                "ERROR: update error from Google Sheet. integration ID is empty."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: update error from Google Sheet. integration ID is empty.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Getting the ID
        $integrationID = wp_kses_post( $updateInfo['ID'] );
        # getting user data
        $userData = get_userdata( wp_kses_post( $updateInfo['UID'] ) );
        # User ID check see user
        if ( !is_array( $userData ) and $updateInfo['UID'] != $userData->data->ID ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "303",
                "ERROR: update error from Google Sheet. user id is not correct or no user."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: update error from Google Sheet. user id is not correct or no user.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Check User Role If User role is not administrator or editor STOP. send a 400 response
        $user_roles = $userData->roles;
        if ( !in_array( 'administrator', $user_roles, true ) and !in_array( 'editor', $user_roles, true ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "304",
                "ERROR: sorry user didn't have permission to do this task. User role is not administrator or editor"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: sorry user didn't have permission to do this task. User role is not OK",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Email Check
        if ( empty( $updateInfo['email'] ) or $updateInfo['email'] != $userData->data->user_email ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "305",
                "ERROR: update error from Google Sheet. user email address is not correct."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: update error from Google Sheet. user email address is not correct.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # getting the remote Update Status.
        $remoteUpdateStatus = get_post_meta( $integrationID, "remoteUpdateStatus", TRUE );
        # remote Update Status check
        if ( $remoteUpdateStatus ) {
            # Keeping Log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: remote update from google sheet is initiated. Integration ID : " . $integrationID . " User email : " . $updateInfo['email']
            );
        } else {
            # Keeping Log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "306",
                "ERROR:  Integration ID: " . $integrationID . " remote update status to DISABLED! Request for Update is received."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR:  Integration ID: " . $integrationID . " remote update status to DISABLED! Request for Update is received.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Global database instance
        global $wpdb;
        #Product List Empty Array
        $updatePostList = array();
        # Getting the integration
        $Integration = get_post( $integrationID );
        # Post Content
        $post_content = json_decode( $Integration->post_content, TRUE );
        # valid JSON check
        if ( !isset( $post_content[0], $post_content[1] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "307",
                "ERROR: Saved Relation array is Not Set or JSON parse ERROR or Wrong Post ID of wpgsiintegration !"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: Saved Relation array is Not Set or JSON parse ERROR or Wrong Post ID of wpgsiintegration !",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Empty Check Empty or not
        if ( empty( $post_content[0] ) and empty( $post_content[1] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "308",
                "ERROR: Saved Relation array is EMPTY !"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: Saved Relation array is EMPTY !",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Converting The Content to array
        $post_excerpt = ( !empty( $Integration->post_content ) ? json_decode( $Integration->post_excerpt, TRUE ) : array() );
        # Empty check, if empty then return the ERROR message
        if ( !isset( $post_excerpt['Worksheet'] ) or empty( $post_excerpt['Worksheet'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "309",
                "ERROR: Worksheet Name or Worksheet is empty!"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: Worksheet Name or Worksheet is empty!",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Empty check, if empty then return the ERROR message
        if ( !isset( $post_excerpt['SpreadsheetID'] ) or empty( $post_excerpt['SpreadsheetID'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "310",
                "ERROR: Worksheet Name or SpreadsheetID is empty!"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: Worksheet Name or SpreadsheetID is empty!",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Integration Platform check
        if ( !isset( $post_excerpt['DataSourceID'] ) or empty( $post_excerpt['DataSourceID'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "311",
                "ERROR: DataSourceID is Empty! its means integration Platform is not present."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: DataSourceID is Empty! its means integration Platform is not present.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # get the integration platform
        $IntegrationPlatform = get_post_meta( $Integration->ID, "IntegrationPlatform", TRUE );
        # check to see is the Platform is empty or not
        if ( empty( $IntegrationPlatform ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "312",
                "ERROR: There is no Integration Platform saved. Please Open the Integration and re-save it again."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: There is no Integration Platform saved. Please Open the Integration and re-save it again.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # is the Platform is Editable via update
        if ( !in_array( $IntegrationPlatform, array(
            'wpPost',
            'wcProduct',
            'wcOrder',
            'wpUser',
            'customPostType',
            'database'
        ) ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "313",
                "ERROR: SORRY not this time : This integration platform is not supported !"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: SORRY not this time : This integration platform is not supported !",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # BLOCKING Professional Version STARTS
        $lock = TRUE;
        # Check and Balance for Free and professional version
        if ( in_array( $post_excerpt['DataSourceID'], array(
            'wordpress_newPost',
            'wordpress_editPost',
            'wordpress_deletePost',
            'wordpress_page'
        ) ) ) {
            #  including the View File;
            $lock = FALSE;
        } else {
        }
        # Open for professional version
        if ( $lock ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "314",
                " information : We are very sorry for your unexpected experience. All default WordPress Posts and Pages remote updates are FREE.<br> WooCommerce and Custom post types along with user's are in the Professional version. Thank you for using the Plugin."
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: We are very sorry for your unexpected experience. All default WordPress Posts and Pages remote updates are FREE. WooCommerce and Custom post types are in the Professional version. Thank you for using the Plugin.!",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # BLOCKING Professional Version ENDS
        # getting post content
        $post_content = ( !empty( $Integration->post_content ) ? json_decode( $Integration->post_content, TRUE ) : array() );
        if ( !isset( $post_content[1] ) or empty( $post_content[1] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "315",
                "ERROR: Relation is Empty!"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: Relation is Empty!",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Processing the relation
        $relations = array_flip( array_filter( array_values( $post_content[1] ) ) );
        $spreadsheets_id = $post_excerpt['SpreadsheetID'];
        $worksheet_name = $post_excerpt['Worksheet'];
        # Check & balance,
        if ( !isset( $data['sheetData'] ) or empty( $data['sheetData'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "316",
                "ERROR: sheetData is not array or sheetData is Empty!"
            );
            echo "ERROR: sheetData is not array or sheetData is Empty!";
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: update error from Google Sheet. token is empty.",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Json encoding the response Data
        $dataArray = ( (isset( $data['sheetData'] ) and !empty( $data['sheetData'] )) ? $data['sheetData'] : array() );
        # Check and Balance >> is array and not empty
        if ( !is_array( $dataArray ) or empty( $dataArray ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "317",
                "ERROR: dataArray is not array or dataArray is Empty!"
            );
            # http Response
            $response_data = array(
                'status'  => TRUE,
                'message' => "ERROR: dataArray is not array or dataArray is Empty!",
                'code'    => "400",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 400 );
            return $response;
        }
        # Looping the Spreadsheet data that got From Google Sheet
        foreach ( $dataArray as $key => $rowData ) {
            # match the value with the Relation
            $relatedData = $this->common->relationToValue( $rowData, $relations );
            # Now Update the Product to Store The Things
            $mainData = array();
            # Now Update to the Product Meta
            $metaData = array();
            # Select the integration  platform is it - WP post - CPT - WC product - WP user
            if ( in_array( $post_excerpt['DataSourceID'], array('wordpress_newUser', 'wordpress_UserProfileUpdate', 'wordpress_deleteUser') ) ) {
            } elseif ( in_array( $post_excerpt['DataSourceID'], array(
                'wordpress_newPost',
                'wordpress_editPost',
                'wordpress_deletePost',
                'wordpress_page'
            ) ) ) {
                # wp default post and page create and update
                # For Post ID
                if ( isset( $relatedData[1]['postID'] ) ) {
                    $mainData['ID'] = $this->wpgsi_clean( $relatedData[1]['postID'] );
                }
                # Assigning one-to-one relations
                # post_date relation,
                if ( isset( $relatedData[1]['post_date'] ) ) {
                    $mainData['post_date'] = $this->wpgsi_clean( $relatedData[1]['post_date'] );
                }
                # Modified Date
                # Need to add this
                # Product Description relation || Content
                if ( isset( $relatedData[1]['post_content'] ) ) {
                    $mainData['post_content'] = $this->wpgsi_clean( $relatedData[1]['post_content'] );
                }
                # Product post_title relation || Title
                if ( isset( $relatedData[1]['post_title'] ) ) {
                    $mainData['post_title'] = $this->wpgsi_clean( $relatedData[1]['post_title'] );
                }
                # Product post_excerpt relation || Short description
                if ( isset( $relatedData[1]['post_excerpt'] ) ) {
                    $mainData['post_excerpt'] = $this->wpgsi_clean( $relatedData[1]['post_excerpt'] );
                }
                # Product post_status relation || post status
                if ( isset( $relatedData[1]['post_status'] ) ) {
                    $mainData['post_status'] = $this->wpgsi_clean( $relatedData[1]['post_status'] );
                }
                # Product post_status relation  || comment status
                if ( isset( $relatedData[1]['comment_status'] ) ) {
                    $mainData['comment_status'] = $this->wpgsi_clean( $relatedData[1]['comment_status'] );
                }
                # Product post_type relation || Post type
                if ( isset( $relatedData[1]['post_type'] ) ) {
                    $mainData['post_type'] = $this->wpgsi_clean( $relatedData[1]['post_type'] );
                }
                # Product menu_order relation || Menu order
                if ( isset( $relatedData[1]['menu_order'] ) ) {
                    $mainData['menu_order'] = $this->wpgsi_clean( $relatedData[1]['menu_order'] );
                }
                # post Categories.
                if ( isset( $relatedData[1]['category'] ) ) {
                    $mainData['category'] = $this->wpgsi_clean( $relatedData[1]['category'] );
                }
                #--------------------------------------------------------   For meta data for post/page   -----------------------------------------------------------------
                # The metaKeys functions return array(FALSE, "error text") when there are no keys, so check for an array
                $metaKeys = ( $post_excerpt['DataSourceID'] == 'wordpress_page' ? $this->adminClass->wpgsi_pages_metaKeys() : $this->adminClass->wpgsi_posts_metaKeys() );
                if ( !$metaKeys[0] or !is_array( $metaKeys[1] ) ) {
                    # no meta keys on this site
                } elseif ( $post_excerpt['DataSourceID'] == 'wordpress_page' ) {
                    foreach ( $metaKeys[1] as $metaKey ) {
                        if ( isset( $relatedData[1][$metaKey] ) ) {
                            $metaData[$metaKey] = $this->wpgsi_clean( $relatedData[1][$metaKey] );
                        }
                    }
                } else {
                    foreach ( $metaKeys[1] as $metaKey ) {
                        if ( isset( $relatedData[1][$metaKey] ) ) {
                            $metaData[$metaKey] = $this->wpgsi_clean( $relatedData[1][$metaKey] );
                        }
                    }
                }
            } elseif ( in_array( $post_excerpt['DataSourceID'], array('wc-new_product', 'wc-edit_product', 'wc-delete_product') ) ) {
            } elseif ( in_array( $post_excerpt['DataSourceID'], array(
                'wc-new_order',
                'wc-pending',
                'wc-processing',
                'wc-on-hold',
                'wc-completed',
                'wc-cancelled',
                'wc-refunded',
                'wc-failed'
            ) ) ) {
            } elseif ( isset( $this->adminClass->wpgsi_allCptEvents()[2][$post_excerpt['DataSourceID']] ) ) {
            } elseif ( isset( $this->adminClass->database_tables_and_columns()[2][$post_excerpt['DataSourceID']] ) ) {
            } else {
                # ola banana don't do anything,  Although code will not come this Fur,
            }
            # Row 1 with the titles, or a line like "Total": there is text where the ID should be
            if ( isset( $mainData['ID'] ) and $mainData['ID'] !== '' and !is_numeric( $mainData['ID'] ) ) {
                continue;
            }
            # Adding Every Row Data to Main POST ARRAY
            $processedData[] = array(
                "mainData"  => $mainData,
                "metaData"  => $metaData,
                "sheetTime" => ( (isset( $data['rowTimes'][$key] ) and is_numeric( $data['rowTimes'][$key] )) ? (int) $data['rowTimes'][$key] : 0 ),
            );
        }
        # Separate Post Default Data And Meta Data
        # Setting Update List on the Site Option cache *** important without saving it will n
        update_option( 'wpgsi_remote_data', $processedData );
        update_option( 'wpgsi_integrationID', $Integration->ID );
        # The automatic update (Wpgsi_Sync) waits while the menu of the sheet is updating the site
        update_option( 'wpgsi_remote_time', time(), FALSE );
        # Fix: Save original status to restore it correctly after update
        # Save current status if original status hasn't been saved yet for this update cycle.
        $existing_original_status = get_option( 'wpgsi_integration_original_status' );
        if ( empty( $existing_original_status ) ) {
            update_option( 'wpgsi_integration_original_status', $Integration->post_status );
        } else {
            # If we already have a status saved, and the current status is publish, update it.
            # This handles the case where a previous run crashed but the user re-enabled the integration manually.
            if ( $Integration->post_status == 'publish' ) {
                update_option( 'wpgsi_integration_original_status', 'publish' );
            }
        }
        # After Update to the Array Unset The Variable For Memory management || clear the Memory
        unset($data);
        unset($updateInfo);
        unset($processedData);
        unset($dataArray);
        # Keeping data accept log
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "200",
            "SUCCESS: getting data from remote Google Sheet. Integration ID : " . $Integration->ID
        );
        # setting the WP REST response.
        $response_data = array(
            'status'  => TRUE,
            'message' => 'SUCCESS: getting data from remote Google Sheet. DataSourceID : ' . $post_excerpt['DataSourceID'],
            'code'    => "200",
        );
        $response = new WP_REST_Response($response_data);
        $response->set_status( 201 );
        return $response;
    }

    /**
     * This is the callback function of register_rest_route() Function
     * This Function get the Request data & handel the Request and return the response 
     * This is the updater function it will update Post Types to database.
     * After getting data from the site Option DB Table It Will Update the post and WooCommerce  product .
     * It will Update 13 Product at a time, A frontend Ajax Function will run this Function After every 20 second 
     * @param       $Request data
     * @since    	3.6.0
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_callBackFuncUpdate() {
        # getting integration ID. If integration is Active make it Pending First;
        $integration_id = wp_kses_post( get_option( 'wpgsi_integrationID' ) );
        # if ID Present proceed on.
        if ( empty( $integration_id ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "318",
                "ERROR: Not Implemented, No integration ID on the SITE Option DB table."
            );
            $response_data = array(
                'status'  => TRUE,
                'message' => 'ERROR: Not Implemented, No integration ID on the SITE Option DB table.',
                'code'    => "501",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 501 );
            return $response;
        } else {
            # getting the Integration.
            $post = get_post( $integration_id );
            # if Post is Publish, Stop the Post by making it Pending.
            # Only do this if we haven't already saved the status for this update cycle.
            if ( $post->post_status == 'publish' ) {
                # If we are here, it means we are catching an integration that is still published.
                # This could be the FIRST batch of an update.
                # We should ensure we saved its state.
                update_option( 'wpgsi_integration_original_status', 'publish' );
                $update_post = array(
                    'ID'          => $integration_id,
                    'post_status' => 'pending',
                );
                wp_update_post( $update_post, true );
            }
        }
        # Getting Integration platform
        $IntegrationPlatform = get_post_meta( $integration_id, "IntegrationPlatform", TRUE );
        if ( empty( $IntegrationPlatform ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "319",
                "ERROR: Integration platform is empty. Open edit the Integration and re-save it."
            );
            $response_data = array(
                'status'  => TRUE,
                'message' => 'ERROR: Integration platform is empty. Open edit the Integration and re-save it.',
                'code'    => "502",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 501 );
            return $response;
        }
        # Getting Integration platform
        $DataSourceID = get_post_meta( $integration_id, "DataSourceID", TRUE );
        if ( empty( $DataSourceID ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "320",
                "ERROR: DataSourceID is empty. Open edit the Integration and re-save it."
            );
            $response_data = array(
                'status'  => TRUE,
                'message' => 'ERROR: DataSourceID is empty. Open edit the Integration and re-save it.',
                'code'    => "502",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 501 );
            return $response;
        }
        # let's see saved data is full or empty;
        $savedData = get_option( 'wpgsi_remote_data' );
        # check save data is empty or not if empty send error message
        if ( empty( $savedData ) ) {
            # getting  integration ID
            $post = get_post( $integration_id );
            # Restore original status logic
            $original_status = get_option( 'wpgsi_integration_original_status' );
            # Only re-enable if it was originally 'publish'
            if ( $original_status === 'publish' ) {
                # Logic: Always try to restore to publish if original was publish,
                # regardless of current status, to ensure consistency.
                $update_post = array(
                    'ID'          => $integration_id,
                    'post_status' => 'publish',
                );
                wp_update_post( $update_post, true );
            }
            # Clean up original status option
            delete_option( 'wpgsi_integration_original_status' );
            # Delete Product cache Too || no garbage
            delete_option( 'wpgsi_remote_data' );
            # Delete wpgsi_integrationID
            delete_option( 'wpgsi_integrationID' );
            # Keeping update log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: Post update successfully. Integration ID : " . $integration_id
            );
            # response
            $response_data = array(
                'status'  => TRUE,
                'message' => "SUCCESS: done ...!",
                'code'    => "202",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 202 );
            return $response;
        }
        # Updating / Creating user information
        if ( $IntegrationPlatform == 'wpUser' ) {
            # user list loop counter
            $u = 0;
            # Looping the list
            foreach ( $savedData as $key => $dataArray ) {
                # increment the Counter;
                $u++;
                # Checking is there any USER on the Given ID
                if ( isset( $dataArray['mainData']['ID'] ) and !empty( $dataArray['mainData']['ID'] ) ) {
                    # get user by user id
                    $user = get_user_by( 'id', $dataArray['mainData']['ID'] );
                    # if ID is not set or empty then DELETE existing ID ***
                    if ( !isset( $user->ID ) or empty( $user->ID ) ) {
                        // $dataArray['mainData']['ID'] = ""
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "321",
                            "ERROR: there is no  user on the site  with this id: " . $dataArray['mainData']['ID']
                        );
                        # skip this entry, and remove it so the next /update call doesn't try it again
                        unset($savedData[$key]);
                        continue;
                    }
                }
                # unset the inserted array item.
                unset($savedData[$key]);
                # Break the Loop after 13
                if ( $u == 13 ) {
                    break;
                }
            }
            # loop ends here
            # Update Product list cache with remaining list item
            update_option( 'wpgsi_remote_data', $savedData );
            # Preparing response
            $response_data = array(
                'status'  => TRUE,
                'message' => "SUCCESS: user is created / updated ...! remaining " . count( $savedData ),
                'code'    => "201",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 201 );
            return $response;
        }
        # Updating / Creating WordPress Post or WooCommerce product / Order
        if ( in_array( $IntegrationPlatform, array('wpPost', 'wcOrder') ) ) {
            # Loop the Option Saved Product list.
            $p = 0;
            # Looping the lists
            foreach ( $savedData as $key => $dataArray ) {
                # increment the Counter;
                $p++;
                # tag txt to array
                $categoryNamesArr = [];
                # if tag is set than get the text and place that to the Holder
                if ( isset( $dataArray["mainData"]['category'] ) ) {
                    if ( !empty( $dataArray["mainData"]['category'] ) ) {
                        $categoryNamesArr = $this->wpgsi_names( $dataArray["mainData"]['category'] );
                    }
                    unset($dataArray["mainData"]['category']);
                }
                # Defining  post type
                if ( !isset( $dataArray['mainData']['post_type'] ) or !empty( $dataArray['mainData']['post_type'] ) ) {
                    # matching for new post event
                    if ( in_array( $DataSourceID, array('wc-new_product', 'wc-edit_product', 'wc-delete_product') ) ) {
                        $dataArray['mainData']['post_type'] = 'product';
                    }
                    # matching for update post
                    if ( in_array( $DataSourceID, array(
                        "wc-new_order",
                        "wc-pending",
                        "wc-processing",
                        "wc-on-hold",
                        "wc-completed",
                        "wc-cancelled",
                        "wc-refunded",
                        "wc-failed"
                    ) ) ) {
                        $dataArray['mainData']['post_type'] = 'shop_order';
                    }
                }
                # Checking is there any post on the Given ID
                if ( isset( $dataArray['mainData']['ID'] ) and !empty( $dataArray['mainData']['ID'] ) and is_numeric( $dataArray['mainData']['ID'] ) ) {
                    # getting post by post ID
                    $post = get_post( $dataArray['mainData']['ID'], ARRAY_A );
                    # if ID is not set or empty then DELETE existing ID ***
                    if ( !isset( $post['ID'] ) or empty( $post['ID'] ) ) {
                        // $dataArray['mainData']['ID'] = "";
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "325",
                            "ERROR: there is no  Post on the site with this id: " . $dataArray['mainData']['ID']
                        );
                        # skip this entry, and remove it so the next /update call doesn't try it again
                        unset($savedData[$key]);
                        continue;
                    }
                }
                # if ID set and not empty than update the user # if ID is not set or empty.
                if ( isset( $dataArray['mainData']['ID'] ) and !empty( $dataArray['mainData']['ID'] ) ) {
                    # Two-way sync: skip when the item changed in WordPress since the last sync (conflict setting)
                    if ( !$this->wpgsi_sheet_may_update(
                        $integration_id,
                        'post',
                        $dataArray['mainData']['ID'],
                        $dataArray
                    ) ) {
                        unset($savedData[$key]);
                        continue;
                    }
                    # updating existing post
                    $r = $this->wpgsi_save_post( $dataArray['mainData'] );
                    if ( is_wp_error( $r ) ) {
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "326",
                            "ERROR: post is not updated. " . $r->get_error_message()
                        );
                    } else {
                        $this->wpgsi_sheet_synced( 'post', $dataArray['mainData']['ID'] );
                        # user profile is updated now update the meta data
                        foreach ( $dataArray['metaData'] as $meta_key => $meta_value ) {
                            update_post_meta( $dataArray['mainData']['ID'], $meta_key, wp_slash( $meta_value ) );
                        }
                        # Adding or Updating Categories
                        if ( !empty( $categoryNamesArr ) && function_exists( 'get_term_by' ) && function_exists( 'wp_set_post_terms' ) ) {
                            # Initialize an array to hold category IDs
                            $category_ids = array();
                            # Loop through each category name
                            foreach ( $categoryNamesArr as $category_name ) {
                                // Get the category by name
                                $category = get_term_by( 'name', $category_name, 'category' );
                                // Check if the category was found
                                if ( $category ) {
                                    // Get the category ID and add it to the array
                                    $category_ids[] = $category->term_id;
                                }
                            }
                            # If any valid categories were found, assign them to the post
                            if ( !empty( $category_ids ) ) {
                                // Assign categories using their IDs
                                wp_set_post_terms( $dataArray['mainData']['ID'], $category_ids, 'category' );
                            }
                        }
                    }
                } else {
                    # check the argument list for creating a new user,
                    $r = $this->wpgsi_save_post( $dataArray['mainData'] );
                    # check is there any error
                    if ( is_wp_error( $r ) ) {
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "327",
                            "ERROR: post is not created . " . $r->get_error_message()
                        );
                    } else {
                        $post = get_post( $r );
                        # insert user meta data
                        foreach ( $dataArray['metaData'] as $meta_key => $meta_value ) {
                            update_post_meta( $post->ID, $meta_key, wp_slash( $meta_value ) );
                        }
                        # Adding or Updating Categories
                        if ( !empty( $categoryNamesArr ) && function_exists( 'get_term_by' ) && function_exists( 'wp_set_post_terms' ) ) {
                            # Initialize an array to hold category IDs
                            $category_ids = array();
                            # Loop through each category name
                            foreach ( $categoryNamesArr as $category_name ) {
                                // Get the category by name
                                $category = get_term_by( 'name', $category_name, 'category' );
                                // Check if the category was found
                                if ( $category ) {
                                    // Get the category ID and add it to the array
                                    $category_ids[] = $category->term_id;
                                }
                            }
                            # If any valid categories were found, assign them to the post
                            if ( !empty( $category_ids ) ) {
                                // Assign categories using their IDs
                                wp_set_post_terms( $post->ID, $category_ids, 'category' );
                            }
                        }
                    }
                }
                # unset the inserted array item.
                unset($savedData[$key]);
                # Break the Loop after 13
                if ( $p == 13 ) {
                    break;
                }
            }
            # Update Product list cache with remaining list item
            update_option( 'wpgsi_remote_data', $savedData );
            # Preparing response
            $response_data = array(
                'status'  => TRUE,
                'message' => "SUCCESS: Post is created / updated ...! remaining " . count( $savedData ),
                'code'    => "201",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 201 );
            return $response;
        }
        # Updating / Creating  WooCommerce product
        if ( $IntegrationPlatform == 'wcProduct' ) {
            # Loop the Option Saved Product list.
            $wcp = 0;
            # Looping the lists
            foreach ( $savedData as $key => $dataArray ) {
                # increment the Counter;
                $wcp++;
                # tags text placeholder
                $tagsTxt = "";
                # if tag is set than get the text and place that to the Holder
                if ( isset( $dataArray["mainData"]['tags'] ) ) {
                    $tagsTxt = $dataArray["mainData"]['tags'];
                    unset($dataArray["mainData"]['tags']);
                }
                # tag txt to array
                $tagsArr = [];
                if ( !empty( $tagsTxt ) || $tagsTxt != "" ) {
                    $tagsArr = $this->wpgsi_names( $tagsTxt );
                }
                $productFields = ( isset( $dataArray["mainData"]['wc'] ) ? $dataArray["mainData"]['wc'] : array() );
                unset($dataArray["mainData"]['wc']);
                # attributes text placeholder
                $productAttributeArray = [];
                if ( function_exists( 'wc_get_attribute_taxonomies' ) && function_exists( 'wc_get_product_terms' ) ) {
                    foreach ( wc_get_attribute_taxonomies() as $attribute ) {
                        $productAttributeArray['pa_' . $attribute->attribute_name] = ( !empty( $dataArray["mainData"]['pa_' . $attribute->attribute_name] ) ? $this->wpgsi_names( $dataArray["mainData"]['pa_' . $attribute->attribute_name] ) : [] );
                        unset($dataArray["mainData"]['pa_' . $attribute->attribute_name]);
                    }
                }
                # updating product category // Define an array of product category names
                $product_category_names = [];
                # if tag is set than get the text and place that to the Holder
                if ( isset( $dataArray["mainData"]['category'] ) ) {
                    if ( !empty( $dataArray["mainData"]['category'] ) ) {
                        $product_category_names = $this->wpgsi_names( $dataArray["mainData"]['category'] );
                    }
                    unset($dataArray["mainData"]['category']);
                }
                # Defining  post type
                if ( !isset( $dataArray['mainData']['post_type'] ) or !empty( $dataArray['mainData']['post_type'] ) ) {
                    # matching for new post event
                    if ( in_array( $DataSourceID, array('wc-new_product', 'wc-edit_product', 'wc-delete_product') ) ) {
                        $dataArray['mainData']['post_type'] = 'product';
                    }
                    # matching for update post
                    if ( in_array( $DataSourceID, array(
                        "wc-new_order",
                        "wc-pending",
                        "wc-processing",
                        "wc-on-hold",
                        "wc-completed",
                        "wc-cancelled",
                        "wc-refunded",
                        "wc-failed"
                    ) ) ) {
                        $dataArray['mainData']['post_type'] = 'shop_order';
                    }
                }
                # Checking is there any post on the Given ID
                if ( isset( $dataArray['mainData']['ID'] ) and !empty( $dataArray['mainData']['ID'] ) and is_numeric( $dataArray['mainData']['ID'] ) ) {
                    # getting post by post ID
                    $post = get_post( $dataArray['mainData']['ID'], ARRAY_A );
                    # if ID is not set or empty then DELETE existing ID ***
                    if ( !isset( $post['ID'] ) or empty( $post['ID'] ) ) {
                        // $dataArray['mainData']['ID'] = "";
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "325",
                            "ERROR: there is no  Post on the site with this id: " . $dataArray['mainData']['ID']
                        );
                        # skip this entry, and remove it so the next /update call doesn't try it again
                        unset($savedData[$key]);
                        continue;
                    }
                }
                # if ID set and not empty than update the user # if ID is not set or empty.
                if ( isset( $dataArray['mainData']['ID'] ) and !empty( $dataArray['mainData']['ID'] ) ) {
                    # Two-way sync: skip when the item changed in WordPress since the last sync (conflict setting)
                    if ( !$this->wpgsi_sheet_may_update(
                        $integration_id,
                        'post',
                        $dataArray['mainData']['ID'],
                        $dataArray
                    ) ) {
                        unset($savedData[$key]);
                        continue;
                    }
                    # updating existing post
                    $r = $this->wpgsi_save_post( $dataArray['mainData'] );
                    if ( is_wp_error( $r ) ) {
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "326",
                            "ERROR: post is not updated. " . $r->get_error_message()
                        );
                    } else {
                        $this->wpgsi_sheet_synced( 'post', $dataArray['mainData']['ID'] );
                        # user profile is updated now update the meta data
                        foreach ( $dataArray['metaData'] as $meta_key => $meta_value ) {
                            update_post_meta( $dataArray['mainData']['ID'], $meta_key, wp_slash( $meta_value ) );
                        }
                        $this->wpgsi_save_product( $dataArray['mainData']['ID'], $productFields );
                    }
                    // Insert the tags
                    if ( !empty( $tagsArr ) ) {
                        wp_set_object_terms(
                            $dataArray['mainData']['ID'],
                            $tagsArr,
                            'product_tag',
                            true
                        );
                        // 'true' ensures tags are appended, not overwritten
                    }
                    // Inserting attributes term
                    foreach ( $productAttributeArray as $attribute_slug => $attribute_value_array ) {
                        if ( is_array( $attribute_value_array ) && !empty( $attribute_value_array ) ) {
                            foreach ( $attribute_value_array as $term_name ) {
                                // Insert attribute || Check if the term exists in the attribute taxonomy
                                $term = term_exists( $term_name, $attribute_slug );
                                // If the term doesn't exist, create it
                                if ( !$term ) {
                                    $term = wp_insert_term( $term_name, $attribute_slug );
                                }
                                // Get the term ID
                                $term_id = ( is_array( $term ) ? $term['term_id'] : $term );
                                // Assign the term to the product
                                wp_set_object_terms(
                                    $dataArray['mainData']['ID'],
                                    (int) $term_id,
                                    $attribute_slug,
                                    true
                                );
                                // Clear WooCommerce cache for the product to ensure changes are reflected immediately
                                wc_delete_product_transients( $dataArray['mainData']['ID'] );
                            }
                        }
                    }
                    # Adding product category
                    # Initialize an array to hold product category IDs
                    $product_category_ids = array();
                    # Loop through each product category name
                    foreach ( $product_category_names as $product_category_name ) {
                        # Get the product category by name from the 'product_cat' taxonomy
                        $category = get_term_by( 'name', $product_category_name, 'product_cat' );
                        # Check if the category was found
                        if ( $category ) {
                            # Get the category ID and add it to the array
                            $product_category_ids[] = $category->term_id;
                        }
                    }
                    # If any valid product categories were found, assign them to the product
                    if ( !empty( $product_category_ids ) ) {
                        # Assign product categories using their IDs
                        $result = wp_set_post_terms( $dataArray['mainData']['ID'], $product_category_ids, 'product_cat' );
                    }
                } else {
                    # check the argument list for creating a new user,
                    $r = $this->wpgsi_save_post( $dataArray['mainData'] );
                    # check is there any error
                    if ( is_wp_error( $r ) ) {
                        # Keeping the Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            "327",
                            "ERROR: post is not created . " . $r->get_error_message()
                        );
                    } else {
                        $post = get_post( $r );
                        # insert user meta data
                        foreach ( $dataArray['metaData'] as $meta_key => $meta_value ) {
                            update_post_meta( $post->ID, $meta_key, wp_slash( $meta_value ) );
                        }
                        $this->wpgsi_save_product( $post->ID, $productFields );
                        # Insert the tags
                        if ( !empty( $tagsArr ) ) {
                            wp_set_object_terms(
                                $post->ID,
                                $tagsArr,
                                'product_tag',
                                true
                            );
                            // 'true' ensures tags are appended, not overwritten
                        }
                        # Inserting attributes term
                        foreach ( $productAttributeArray as $attribute_slug => $attribute_value_array ) {
                            if ( is_array( $attribute_value_array ) && !empty( $attribute_value_array ) ) {
                                foreach ( $attribute_value_array as $term_name ) {
                                    // Insert attribute || Check if the term exists in the attribute taxonomy
                                    $term = term_exists( $term_name, $attribute_slug );
                                    // If the term doesn't exist, create it
                                    if ( !$term ) {
                                        $term = wp_insert_term( $term_name, $attribute_slug );
                                    }
                                    // Get the term ID
                                    $term_id = ( is_array( $term ) ? $term['term_id'] : $term );
                                    // Assign the term to the product
                                    wp_set_object_terms(
                                        $post->ID,
                                        (int) $term_id,
                                        $attribute_slug,
                                        true
                                    );
                                    // Clear WooCommerce cache for the product to ensure changes are reflected immediately
                                    wc_delete_product_transients( $post->ID );
                                }
                            }
                        }
                        # Adding product category
                        # Initialize an array to hold product category IDs
                        $product_category_ids = array();
                        # Loop through each product category name
                        foreach ( $product_category_names as $product_category_name ) {
                            # Get the product category by name from the 'product_cat' taxonomy
                            $category = get_term_by( 'name', $product_category_name, 'product_cat' );
                            # Check if the category was found
                            if ( $category ) {
                                # Get the category ID and add it to the array
                                $product_category_ids[] = $category->term_id;
                            }
                        }
                        # If any valid product categories were found, assign them to the product
                        if ( !empty( $product_category_ids ) ) {
                            # Assign product categories using their IDs
                            $result = wp_set_post_terms( $post->ID, $product_category_ids, 'product_cat' );
                        }
                    }
                }
                # unset the inserted array item.
                unset($savedData[$key]);
                # Break the Loop after 13
                if ( $wcp == 13 ) {
                    break;
                }
            }
            # Update Product list cache with remaining list item
            update_option( 'wpgsi_remote_data', $savedData );
            # Preparing response
            $response_data = array(
                'status'  => TRUE,
                'message' => "SUCCESS: Product is created / updated ...! remaining " . count( $savedData ),
                'code'    => "201",
            );
            $response = new WP_REST_Response($response_data);
            $response->set_status( 201 );
            return $response;
        }
        # Updating / Creating WordPress [Custom Post Type]
        if ( $IntegrationPlatform == 'customPostType' ) {
        }
        # Updating or Creating database row
        if ( $IntegrationPlatform == 'database' ) {
        }
    }

    # the ENDs of class update
}
