<?php

/**
 * This Class is Responsible for Displaying the All the Google Sheet to User selected PAGE or POST 
 * This call  has Dependence in googleSheet class for Token Generation 
 * @since      3.7.3
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 * @author     javmah <jaedmah@gmail.com>
 */
class Wpgsi_Show {
    /**
     * Events Children titles .
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    private $plugin_name;

    /**
     * Events Children titles .
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    private $version;

    /**
     * Events Children titles.
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public $googleSheet;

    /**
     * Common methods used in the all the classes 
     * @since    3.7.3
     * @var      object    $version    The current version of this plugin.
     */
    public $adminClass;

    /**
     * Common methods used in the all the classes 
     * @since    3.6.0
     * @var      object    $version    The current version of this plugin.
     */
    public $common;

    /**
     * Sync Frequency array
     * @since    3.7.3
     * @var      object    $version    The current version of this plugin.
     */
    public $syncFrequency = array(
        "manually"         => "Only when I click \"Update now\"",
        "everyTwoHours"    => "Every 2 hours",
        "everyThreeHours"  => "Every 3 hours",
        "everyFiveHours"   => "Every 5 hours",
        "everySevenHours"  => "Every 7 hours",
        "everyTwelveHours" => "Every 12 hours",
        "everyDay"         => "Every day",
    );

    /**
     * Class Constrictors. Setting the class Variables
     * @since    3.7.3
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
     * @since    	 3.7.3
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_show_enqueue_scripts() {
        # Only the new / edit page has the Vue app and needs the list of spreadsheets from Google
        $action = ( (isset( $_GET['action'] ) and is_string( $_GET['action'] )) ? $_GET['action'] : '' );
        if ( !isset( $_GET['page'] ) or $_GET['page'] !== 'wpgsi-show' or !in_array( $action, array('new', 'edit'), TRUE ) ) {
            return;
        }
        $url = plugin_dir_url( __FILE__ ) . 'js/';
        wp_register_script(
            'vue',
            $url . 'vue.js',
            '',
            FALSE,
            FALSE
        );
        wp_register_script(
            'wpgsi-table-core',
            $url . 'wpgsi-table-core.js',
            array(),
            $this->version,
            TRUE
        );
        wp_register_script(
            'wpgsi-form-core',
            $url . 'wpgsi-form-core.js',
            array(),
            $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/wpgsi-form-core.js' ),
            TRUE
        );
        wp_enqueue_script(
            'wpgsi-show',
            $url . 'wpgsi-show.js',
            array('vue', 'wpgsi-table-core', 'wpgsi-form-core'),
            $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/wpgsi-show.js' ),
            TRUE
        );
        # What is saved now, on the edit page
        $saved = array(
            'name'             => '',
            'spreadsheetID'    => '',
            'spreadsheetName'  => '',
            'worksheetID'      => '',
            'worksheetName'    => '',
            'showNumberOfRows' => 10,
            'syncFrequency'    => 'manually',
            'disableColumns'   => array(),
        );
        $show = ( ($action === 'edit' and isset( $_GET['id'] )) ? get_post( absint( $_GET['id'] ) ) : NULL );
        if ( $show and Wpgsi_Rules::post_type_is( $show->post_type, 'wpgsiShow' ) ) {
            $saved['name'] = ( $show->post_title === self::OLD_NAME ? '' : $show->post_title );
            foreach ( array(
                'spreadsheetID',
                'spreadsheetName',
                'worksheetID',
                'worksheetName'
            ) as $key ) {
                $saved[$key] = (string) get_post_meta( $show->ID, $key, true );
            }
            $saved['showNumberOfRows'] = $this->wpgsi_rows_per_page( get_post_meta( $show->ID, 'showNumberOfRows', true ) );
            $saved['syncFrequency'] = $this->wpgsi_frequency( get_post_meta( $show->ID, 'syncFrequency', true ) );
            $saved['disableColumns'] = $this->wpgsi_hidden_columns( $show->ID );
        }
        $list = $this->googleSheet->wpgsi_spreadsheetsAndWorksheets();
        wp_localize_script( 'wpgsi-show', 'showData', array(
            'googleSheetsDetails' => json_encode( ( $list[0] ? $list[1] : array() ) ),
            'error'               => ( $list[0] ? '' : __( 'Your spreadsheets could not be loaded from Google. Check the connection on the Settings page, then use "Refresh list".', 'wpgsi' ) ),
            'saved'               => $saved,
            'wpgsiAJAXurl'        => admin_url( 'admin-ajax.php' ),
            'nonce'               => wp_create_nonce( 'wpgsi_show_nonce' ),
            'text'                => array(
                'loading'         => __( 'Loading from Google…', 'wpgsi' ),
                'refreshing'      => __( 'Asking Google for your spreadsheets…', 'wpgsi' ),
                'refreshed'       => __( 'The list is up to date.', 'wpgsi' ),
                'failed'          => __( 'Request failed. Please try again.', 'wpgsi' ),
                'needSpreadsheet' => __( 'Choose a spreadsheet first.', 'wpgsi' ),
                'needTab'         => __( 'Choose a tab first.', 'wpgsi' ),
                'oneColumn'       => __( 'At least one column must stay.', 'wpgsi' ),
                'hide'            => __( 'Hide', 'wpgsi' ),
                'show'            => __( 'Show', 'wpgsi' ),
                'showing'         => __( 'Rows %1$s to %2$s of %3$s', 'wpgsi' ),
                'sameName'        => __( 'ID ends with %s', 'wpgsi' ),
            ),
        ) );
    }

    /**
     * Every sheet table had this title before 3.9.0, when tables could not be named.
     * @since    3.9.0
     */
    const OLD_NAME = 'WPGSI SHOW';

    /**
     * The name of a sheet table in lists. Without its own name: "Spreadsheet – Tab".
     * @since    3.9.0
     * @param    WP_Post    $show
     * @return   string     Not escaped.
     */
    public static function wpgsi_show_name( $show ) {
        $name = trim( (string) $show->post_title );
        if ( $name !== '' and $name !== self::OLD_NAME ) {
            return $name;
        }
        $name = trim( get_post_meta( $show->ID, 'spreadsheetName', true ) . ' – ' . get_post_meta( $show->ID, 'worksheetName', true ), ' –' );
        return ( $name !== '' ? $name : __( 'Sheet table', 'wpgsi' ) );
    }

    /**
     * Columns left out on the site as a list of numbers (0 is column A). Professional.
     * @since    3.9.0
     */
    private function wpgsi_hidden_columns( $showID ) {
        return array();
    }

    # One of the offered numbers of rows, 10 when it is something else
    private function wpgsi_rows_per_page( $value ) {
        return ( in_array( (int) $value, array(
            5,
            10,
            25,
            50,
            75,
            100
        ), TRUE ) ? (int) $value : 10 );
    }

    # A known update frequency, "manually" when it is something else
    private function wpgsi_frequency( $value ) {
        return ( (is_string( $value ) and isset( $this->syncFrequency[$value] )) ? $value : 'manually' );
    }

    /**
     * This is a Admin notification function 
     * This Will use for test and Debug 
     * @since    	 3.7.3
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_show_notices() {
        // echo"<pre>";
        // echo"</pre>";
    }

    /**
     * This is a Admin notification function 
     * This Will use for test and Debug 
     * @since    	1.0.0
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_show_menu() {
        $hook = add_submenu_page(
            'wpgsi',
            __( 'Sheet tables', 'wpgsi' ),
            __( 'Sheet tables', 'wpgsi' ),
            'manage_options',
            'wpgsi-show',
            array($this, 'wpgsi_show_view')
        );
        add_action( 'load-' . $hook, array($this, 'wpgsi_show_early_actions') );
    }

    /**
     * Delete, on / off and "Update now" redirect, so they must run before WordPress prints the page.
     * wpgsi_show_view() checks the permission and ends the request.
     * @since    3.9.0
     */
    public function wpgsi_show_early_actions() {
        if ( isset( $_GET['action'] ) and in_array( $_GET['action'], array('delete', 'status', 'sync'), TRUE ) and !empty( $_GET['id'] ) ) {
            $this->wpgsi_show_view();
        }
    }

    /**
     * This is a Admin notification function 
     * This Will use for test and Debug.
     * @since    	 3.7.3
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_show_view() {
        # URL param
        $action = ( isset( $_GET['action'] ) && !empty( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : false );
        # ID
        $id = ( isset( $_GET['id'] ) && !empty( $_GET['id'] ) ? absint( $_GET['id'] ) : false );
        # Any action on an existing item must target a wpgsiShow post, never an arbitrary post or page
        if ( in_array( $action, array(
            'edit',
            'delete',
            'status',
            'sync'
        ), true ) and !empty( $id ) ) {
            # WordPress stores post types in lowercase (wpgsishow), so compare case-insensitively
            if ( !current_user_can( 'manage_options' ) or !Wpgsi_Rules::post_type_is( get_post_type( $id ), 'wpgsiShow' ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "403",
                    "ERROR: Invalid show ID or insufficient permission. ID " . $id
                );
                wp_die( esc_html__( 'Invalid item or insufficient permission.', 'wpgsi' ), 403 );
            }
        }
        # routing
        if ( $action == 'new' ) {
            # for add new show or edit show view
            require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/wpgsi-showClass-newAndEditShowView.php';
        } else {
            if ( $action == 'edit' and !empty( $id ) ) {
                # Edit the things
                require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/wpgsi-showClass-newAndEditShowView.php';
            } else {
                if ( $action == 'delete' and !empty( $id ) ) {
                    # Capability + nonce (CSRF protection) + post type
                    $this->common->wpgsi_verify_request( 'wpgsi_show_delete_' . $id, array(
                        'post_type' => 'wpgsiShow',
                        'id'        => $id,
                    ) );
                    # Delete the custom show post
                    $deleted = wp_delete_post( $id );
                    # keep a log
                    $this->common->wpgsi_log(
                        get_class( $this ),
                        __METHOD__,
                        ( $deleted ? "200" : "904" ),
                        (( $deleted ? "SUCCESS: sheet table deleted. ID " : "ERROR: sheet table could not be deleted. ID " )) . $id
                    );
                    # redirecting
                    wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=' . (( $deleted ? 'deleted' : 'fail' )) ) );
                    exit;
                } else {
                    if ( $action == 'status' and !empty( $id ) ) {
                        # Capability + nonce + post type
                        $this->common->wpgsi_verify_request( 'wpgsi_status_change_' . $id, array(
                            'post_type' => 'wpgsiShow',
                            'id'        => $id,
                        ) );
                        # Only the status changes. wp_update_post() would also save the sheet data again and could damage it.
                        global $wpdb;
                        $turnOn = get_post_status( $id ) !== 'publish';
                        $saved = $wpdb->update( $wpdb->posts, array(
                            'post_status' => ( $turnOn ? 'publish' : 'pending' ),
                        ), array(
                            'ID' => $id,
                        ) );
                        clean_post_cache( $id );
                        # Keeping Log
                        $this->common->wpgsi_log(
                            get_class( $this ),
                            __METHOD__,
                            ( $saved ? "200" : "904" ),
                            ( $saved ? "SUCCESS: sheet table " . $id . " switched " . (( $turnOn ? "on." : "off." )) : "ERROR: sheet table " . $id . " could not be switched on or off." )
                        );
                        # redirect
                        wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=' . (( $saved ? ( $turnOn ? 'enabled' : 'disabled' ) : 'fail' )) ) );
                        exit;
                    } else {
                        if ( $action == 'sync' and !empty( $id ) ) {
                            # Capability + nonce + post type
                            $this->common->wpgsi_verify_request( 'wpgsi_sync_' . $id, array(
                                'post_type' => 'wpgsiShow',
                                'id'        => $id,
                            ) );
                            # getting spreadsheet ID
                            $spreadsheetID = sanitize_text_field( get_post_meta( $id, 'spreadsheetID', true ) );
                            # getting worksheet Name
                            $worksheetName = (string) get_post_meta( $id, 'worksheetName', true );
                            # getting disable Columns
                            $disableColumns = $this->wpgsi_hidden_columns( $id );
                            # Get the Google  Sheet ID and worksheet name
                            if ( empty( $spreadsheetID ) or empty( $worksheetName ) ) {
                                # keeping log
                                $this->common->wpgsi_log(
                                    get_class( $this ),
                                    __METHOD__,
                                    "901",
                                    "ERROR: spreadsheetID or worksheetName is empty."
                                );
                                # redirect
                                wp_redirect( 'admin.php?page=wpgsi-show&msg=spreadsheetIDorWorksheetNameEmpty' );
                                exit;
                            }
                            # Download the information from Google sheet
                            $googleWorksheetData = $this->googleSheet->wpgsi_googleWorksheetData( $worksheetName, $spreadsheetID, $disableColumns );
                            # check and Balance
                            if ( !$googleWorksheetData[0] or !is_array( $googleWorksheetData[1] ) ) {
                                # keeping log
                                $this->common->wpgsi_log(
                                    get_class( $this ),
                                    __METHOD__,
                                    "902",
                                    "ERROR: Google sheet is empty or returning false."
                                );
                                # redirect
                                wp_redirect( 'admin.php?page=wpgsi-show&msg=googleWorksheetDataError' );
                                exit;
                            }
                            # Now update
                            $r = wp_update_post( array(
                                'ID'            => $id,
                                'post_content'  => ( ($googleWorksheetData[0] and !empty( $googleWorksheetData[1] )) ? addslashes( json_encode( $googleWorksheetData[1] ) ) : "" ),
                                'post_modified' => current_time( 'mysql' ),
                                'meta_input'    => array(
                                    'lastSyncTime' => $this->site_date_time(),
                                ),
                            ) );
                            #
                            if ( $r ) {
                                # keeping log
                                $this->common->wpgsi_log(
                                    get_class( $this ),
                                    __METHOD__,
                                    "200",
                                    "SUCCESS: Google sheet is synced of ID {$id}"
                                );
                                # redirect depends on returns . update the last update number
                                wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=synced' ) );
                                exit;
                            } else {
                                # keeping log
                                $this->common->wpgsi_log(
                                    get_class( $this ),
                                    __METHOD__,
                                    "903",
                                    "ERROR: Google sheet synced Failed of ID {$id}"
                                );
                                # redirect depends on returns . update the last update number
                                wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=error' ) );
                                exit;
                            }
                        } else {
                            # The list of sheet tables
                            require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/wpgsi-showClass-landingView.php';
                        }
                    }
                }
            }
        }
    }

    /**
     * This is a Admin notification function 
     * This Will use for test and Debug 
     * @since    	3.7.3
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_save_google_show() {
        # Capability + nonce; an edit must also target a wpgsiShow post, never an arbitrary post or page
        $editID = ( empty( $_POST['editID'] ) ? false : absint( $_POST['editID'] ) );
        $verify = array(
            'nonce_field' => 'nonce',
        );
        if ( $editID !== false ) {
            $verify['post_type'] = 'wpgsiShow';
            $verify['id'] = $editID;
        }
        $this->common->wpgsi_verify_request( 'wpgsi-googleShow-nonce', $verify );
        # User needs these capabilities too: publish_posts, publish_pages, edit_posts, edit_others_posts
        if ( !(current_user_can( 'administrator' ) && current_user_can( 'publish_posts' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_posts' ) && current_user_can( 'edit_others_posts' )) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'wpgsi' ), 403 );
        }
        # The names of a spreadsheet and a tab can have any character, so they are only cleaned of line breaks and escaped when shown
        $post = array();
        foreach ( array(
            'tableName',
            'spreadsheetID',
            'spreadsheetName',
            'worksheetID',
            'worksheetName',
            'showNumberOfRows',
            'syncFrequency',
            'disableColumns'
        ) as $key ) {
            $post[$key] = ( isset( $_POST[$key] ) ? Wpgsi_Rules::clean_cell( wp_unslash( $_POST[$key] ) ) : '' );
        }
        $spreadsheetID = sanitize_text_field( $post['spreadsheetID'] );
        $spreadsheetName = $post['spreadsheetName'];
        $worksheetID = sanitize_text_field( $post['worksheetID'] );
        $worksheetName = $post['worksheetName'];
        $showNumberOfRows = $this->wpgsi_rows_per_page( $post['showNumberOfRows'] );
        $syncFrequency = $this->wpgsi_frequency( $post['syncFrequency'] );
        $tableName = sanitize_text_field( $post['tableName'] );
        $tableName = ( $tableName !== '' ? $tableName : trim( $spreadsheetName . ' – ' . $worksheetName, ' –' ) );
        # empty Holder
        $disableColumns = array();
        # checking spreadsheet or work sheet is empty or not;
        if ( !$spreadsheetID ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "905",
                "ERROR: spreadsheetID empty."
            );
            # redirecting
            wp_redirect( 'admin.php?page=wpgsi-show&msg=spreadsheetID' );
            exit;
        }
        # checking spreadsheet or work sheet is empty or not;
        if ( $spreadsheetName === '' ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "906",
                "ERROR: spreadsheetName empty."
            );
            # redirecting
            wp_redirect( 'admin.php?page=wpgsi-show&msg=spreadsheetName' );
            exit;
        }
        # checking spreadsheet or work sheet is empty or not;
        if ( $worksheetID === '' ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "907",
                "ERROR: worksheetID empty."
            );
            # redirecting
            wp_redirect( 'admin.php?page=wpgsi-show&msg=worksheetID' );
            exit;
        }
        # checking spreadsheet or work sheet is empty or not;
        if ( $worksheetName === '' ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "908",
                "ERROR: worksheetName empty."
            );
            # redirecting
            wp_redirect( 'admin.php?page=wpgsi-show&msg=worksheetName' );
            exit;
        }
        # getting sheet data
        $googleWorksheetData = $this->googleSheet->wpgsi_googleWorksheetData( $worksheetName, $spreadsheetID, $disableColumns );
        $hasData = ($googleWorksheetData[0] and !empty( $googleWorksheetData[1] ));
        # Never replace the data visitors see now with nothing
        if ( $editID and !$hasData ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "902",
                "ERROR: Google sheet is empty or returning false."
            );
            wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=googleWorksheetDataError' ) );
            exit;
        }
        $show = array(
            'post_title'    => wp_slash( $tableName ),
            'post_content'  => ( $hasData ? wp_slash( json_encode( $googleWorksheetData[1] ) ) : "" ),
            'post_excerpt'  => "",
            'post_modified' => current_time( 'mysql' ),
            'post_type'     => 'wpgsiShow',
            'meta_input'    => array(
                'spreadsheetID'    => $spreadsheetID,
                'spreadsheetName'  => wp_slash( $spreadsheetName ),
                'worksheetID'      => $worksheetID,
                'worksheetName'    => wp_slash( $worksheetName ),
                'showNumberOfRows' => $showNumberOfRows,
                'syncFrequency'    => $syncFrequency,
                'disableColumns'   => $disableColumns,
                'lastSyncTime'     => ( $hasData ? $this->site_date_time() : '' ),
            ),
        );
        # A table that is switched off stays off when it is edited
        $r = ( $editID ? wp_update_post( array(
            'ID' => $editID,
        ) + $show ) : wp_insert_post( array(
            'post_status' => 'publish',
        ) + $show ) );
        if ( $r ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: sheet table saved. ID " . $r
            );
            # redirecting
            wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=' . (( $hasData ? 'success' : 'saved_empty' )) ) );
            exit;
        }
        # keeping log
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "909",
            "ERROR: new sheet show saved error."
        );
        # redirecting
        wp_redirect( admin_url( 'admin.php?page=wpgsi-show&msg=error' ) );
        exit;
    }

    /**
     * Below functor will create shotCode, this shot code will display google sheet table 
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function wpgsi_wpShortCode() {
        add_shortcode( 'wpgsi', array($this, 'wpgsi_shortCodeCallback') );
    }

    /**
     * "Google Sheet Table" block for the block editor. Renders the same output as the [wpgsi] shortcode.
     * Plain JavaScript (no build step) in admin/js/wpgsi-block.js.
     * @since    3.9.0
     */
    public function wpgsi_register_block() {
        if ( !function_exists( 'register_block_type' ) ) {
            return;
        }
        wp_register_script(
            'wpgsi-block',
            plugin_dir_url( __FILE__ ) . 'js/wpgsi-block.js',
            array(
                'wp-blocks',
                'wp-element',
                'wp-components',
                'wp-block-editor',
                'wp-i18n'
            ),
            $this->version,
            TRUE
        );
        register_block_type( 'wpgsi/sheet-table', array(
            'editor_script'   => 'wpgsi-block',
            'render_callback' => array($this, 'wpgsi_block_render'),
            'attributes'      => array(
                'id'      => array(
                    'type'    => 'number',
                    'default' => 0,
                ),
                'layout'  => array(
                    'type'    => 'string',
                    'default' => 'table',
                ),
                'columns' => array(
                    'type'    => 'string',
                    'default' => '',
                ),
                'filter'  => array(
                    'type'    => 'string',
                    'default' => '',
                ),
            ),
        ) );
        # The list of sheet tables is only needed in the editor
        add_action( 'enqueue_block_editor_assets', array($this, 'wpgsi_block_editor_data') );
    }

    /**
     * Sheet tables list for the block's select box.
     * @since    3.9.0
     */
    public function wpgsi_block_editor_data() {
        $isPro = FALSE;
        wp_localize_script( 'wpgsi-block', 'wpgsiBlock', array(
            'shows' => $this->wpgsi_show_options(),
            'isPro' => ( $isPro ? '1' : '' ),
        ) );
    }

    /**
     * Block render callback.
     * @since    3.9.0
     */
    public function wpgsi_block_render( $attributes ) {
        if ( empty( $attributes['id'] ) ) {
            return '';
        }
        return $this->wpgsi_shortCodeCallback( array(
            'id'      => absint( $attributes['id'] ),
            'layout'  => ( isset( $attributes['layout'] ) ? $attributes['layout'] : 'table' ),
            'columns' => ( isset( $attributes['columns'] ) ? $attributes['columns'] : '' ),
            'filter'  => ( isset( $attributes['filter'] ) ? $attributes['filter'] : '' ),
        ) );
    }

    /**
     * Elementor widget "Google Sheet Table". Renders the [wpgsi] shortcode.
     * @since    3.9.0
     */
    public function wpgsi_register_elementor_widget( $widgets_manager ) {
        if ( !class_exists( '\\Elementor\\Widget_Base' ) or !is_object( $widgets_manager ) or !method_exists( $widgets_manager, 'register' ) ) {
            return;
        }
        require_once plugin_dir_path( __FILE__ ) . 'class-wpgsi-elementor-widget.php';
        $widgets_manager->register( new Wpgsi_Elementor_Widget() );
    }

    /**
     * Published sheet tables as array(id => title), for the block and the Elementor widget.
     * @since    3.9.0
     */
    public function wpgsi_show_options() {
        $options = array();
        foreach ( get_posts( array(
            'post_type'      => 'wpgsiShow',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ) ) as $show ) {
            $options[] = array(
                'value' => $show->ID,
                'label' => self::wpgsi_show_name( $show ) . ' (#' . $show->ID . ')',
            );
        }
        return $options;
    }

    /**
     * This is the callback function of wpgsi_wpShortCode() this will generate table from JSON data in frontend 
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function wpgsi_shortCodeCallback( $atts ) {
        #  adding our parameters to the global attributes
        # columns, filter and layout are Professional options
        $a = shortcode_atts( array(
            'id'      => '',
            'columns' => '',
            'filter'  => '',
            'layout'  => 'table',
        ), $atts, 'wpgsi' );
        #
        if ( empty( $a['id'] ) or !is_numeric( $a['id'] ) ) {
            return $this->wpgsi_owner_message( __( 'This shortcode has no ID. Copy the shortcode again from Spreadsheet Integrations > Sheet tables.', 'wpgsi' ) );
        }
        # getting post data
        $showPost = get_post( $a['id'] );
        # if there is no sheet table on this id just return
        if ( !$showPost or !Wpgsi_Rules::post_type_is( $showPost->post_type, 'wpgsiShow' ) ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "910",
                "ERROR: No show on this id in the database."
            );
            return $this->wpgsi_owner_message( __( 'This sheet table does not exist any more.', 'wpgsi' ) );
        }
        # if post status is disable aka not publish than return empty
        if ( $showPost->post_status != 'publish' ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "911",
                "ERROR: google sheet table is not published."
            );
            # displaying to page or Post content
            return $this->wpgsi_owner_message( __( 'This sheet table is switched off. Switch it on under Spreadsheet Integrations > Sheet tables.', 'wpgsi' ) );
        }
        # getting  showNumberOfRows
        $showNumberOfRows = absint( get_post_meta( $showPost->ID, 'showNumberOfRows', true ) );
        # Create table with the data
        $googleSheetData = json_decode( $showPost->post_content, TRUE );
        # check and Balance
        if ( !is_array( $googleSheetData ) or empty( $googleSheetData ) ) {
            return $this->wpgsi_owner_message( __( 'This sheet table has no data yet. Use "Update now" under Spreadsheet Integrations > Sheet tables.', 'wpgsi' ) );
        }
        # Professional: pick columns, filter rows, cards or list layout
        $layout = 'table';
        return $this->wpgsi_render_sheet( $googleSheetData, ( $showNumberOfRows ? $showNumberOfRows : 25 ), $layout );
    }

    /**
     * Escaped address of a script or style in admin/. It changes with the file: the markup and an old script
     * from the browser cache do not fit together, and the table would stay empty.
     * @since    3.9.0
     */
    private function wpgsi_file_url( $file ) {
        return esc_url( plugin_dir_url( __FILE__ ) . $file . '?ver=' . $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . $file ) );
    }

    /**
     * Why a table is not shown. Only for people who can fix it; visitors see nothing.
     * @since    3.9.0
     */
    private function wpgsi_owner_message( $text ) {
        if ( !current_user_can( 'manage_options' ) ) {
            return '';
        }
        return '<p><em>' . esc_html( $text ) . ' ' . esc_html__( '(Only administrators see this message.)', 'wpgsi' ) . '</em></p>';
    }

    /**
     * Front-end markup for a sheet table. Vue (with wpgsi-table-core.js) does search, sort and pagination.
     * Rows are already HTML-entity encoded when they are synced, so v-html shows them as plain text.
     * @since    3.9.0
     * @param    array     $rows       All rows, first row is the header.
     * @param    int       $perPage    Rows per page.
     * @param    string    $layout     table | cards | list
     * @return   string
     */
    public function wpgsi_render_sheet( $rows, $perPage = 25, $layout = 'table' ) {
        static $instance = 0;
        $instance++;
        $elementId = 'wpgsi-show-' . $instance;
        $html = '';
        $vueUrl = esc_url( plugin_dir_url( __FILE__ ) . 'js/vue.min.js' );
        $coreUrl = $this->wpgsi_file_url( 'js/wpgsi-table-core.js' );
        # Every table brings the style, the first one also the scripts. The first one can be further down (blocks are rendered before
        # shortcodes) or not on the page at all (a plugin rendered the content before): then the table script loads them itself.
        $html .= '<link rel="stylesheet" type="text/css" href="' . $this->wpgsi_file_url( 'css/wpgsi-show-frontend.css' ) . '">';
        if ( $instance === 1 ) {
            $html .= '<script type="text/javascript" src="' . $vueUrl . '"></script>';
            $html .= '<script type="text/javascript" src="' . $coreUrl . '"></script>';
        }
        $html .= '<div class="wpgsi-show wpgsi-layout-' . esc_attr( $layout ) . '" id="' . esc_attr( $elementId ) . '">';
        # Toolbar: rows per page, sort (cards & list), search
        $html .= '<div class="wpgsi-toolbar">';
        $html .= '<span>';
        $html .= esc_html__( 'Rows:', 'wpgsi' ) . ' <select v-model.number="perPage" class="wpgsi-input" aria-label="' . esc_attr__( 'Rows per page', 'wpgsi' ) . '">';
        foreach ( array(
            5,
            10,
            25,
            50,
            75,
            100
        ) as $number ) {
            $html .= '<option value="' . $number . '">' . $number . '</option>';
        }
        $html .= '</select> ';
        if ( $layout !== 'table' ) {
            $html .= '<select v-model.number="sortColumn" class="wpgsi-input" aria-label="' . esc_attr__( 'Sort by', 'wpgsi' ) . '">';
            $html .= '<option :value="-1">' . esc_html__( 'Sort by…', 'wpgsi' ) . '</option>';
            $html .= '<option v-for="(title, column) in titles" :value="column" v-html="title"></option>';
            $html .= '</select> ';
            $html .= '<a href="#" class="wpgsi-sort" @click.prevent="toggleDirection()" v-if="isSorted" v-text="sortArrow"></a>';
        }
        $html .= '</span>';
        $html .= '<input type="search" v-model="search" class="wpgsi-input wpgsi-search" placeholder="' . esc_attr__( 'Search', 'wpgsi' ) . '" aria-label="' . esc_attr__( 'Search', 'wpgsi' ) . '">';
        $html .= '</div>';
        # Rows
        if ( $layout === 'cards' ) {
            $html .= '<div class="wpgsi-cards">';
            $html .= '<div class="wpgsi-card" v-for="row in pageInfo.rows">';
            $html .= '<div class="wpgsi-card-row" v-for="(title, column) in titles" v-if="hasValue(row, column)"><span class="wpgsi-card-label" v-html="title"></span><span v-html="cell(row, column)"></span></div>';
            $html .= '</div>';
            $html .= '</div>';
        } elseif ( $layout === 'list' ) {
            $html .= '<ul class="wpgsi-list">';
            $html .= '<li v-for="row in pageInfo.rows"><strong v-html="cell(row, 0)"></strong> <span class="wpgsi-list-meta"><template v-for="(title, column) in titles"><span v-if="showMeta(row, column)"> &middot; <span v-html="cell(row, column)"></span></span></template></span></li>';
            $html .= '</ul>';
        } else {
            $html .= '<div style="overflow-x: auto;">';
            $html .= '<table class="wpgsi-table">';
            $html .= '<thead><tr><th v-for="(title, column) in titles" class="wpgsi-sortable" @click="sortBy(column)"><span v-html="title"></span> <span class="wpgsi-sort" v-if="sortColumn === column" v-text="sortArrow"></span></th></tr></thead>';
            $html .= '<tbody><tr v-for="row in pageInfo.rows"><td v-for="(title, column) in titles" :class="cellClass(row, column)" v-html="cell(row, column)"></td></tr></tbody>';
            $html .= '</table>';
            $html .= '</div>';
        }
        $html .= '<div class="wpgsi-empty" v-if="! pageInfo.rows.length">' . esc_html__( 'No matching rows.', 'wpgsi' ) . '</div>';
        # Footer: showing x to y, previous / next
        $html .= '<div class="wpgsi-footer">';
        $html .= '<span v-html="navText"></span>';
        $html .= '<span class="wpgsi-pager" v-if="hasPages"><a href="#" :class="previousClass" @click.prevent="previous()">&lsaquo; ' . esc_html__( 'Previous', 'wpgsi' ) . '</a> &nbsp;|&nbsp; <a href="#" :class="nextClass" @click.prevent="next()">' . esc_html__( 'Next', 'wpgsi' ) . ' &rsaquo;</a></span>';
        $html .= '</div>';
        $html .= '</div>';
        # Data as JSON (safe inside a script tag), then the table script for this instance
        $html .= '<script type="application/json" id="' . esc_attr( $elementId ) . '-data">' . wp_json_encode( array_values( $rows ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
        $html .= '<script type="text/javascript" data-wpgsi="' . esc_attr( $elementId ) . '" data-vue="' . $vueUrl . '" data-core="' . $coreUrl . '" data-rows="' . absint( $perPage ) . '" data-showing="' . esc_attr__( 'Showing %1$s to %2$s of %3$s rows', 'wpgsi' ) . '" src="' . $this->wpgsi_file_url( 'js/wpgsi-show-frontend.js' ) . '"></script>';
        return $html;
    }

    /**
     * This Function will fetch data from the certain google sheet 
     * @since    3.7.3
     * @return 	 array 	Integrations details.
     */
    public function wpgsi_ajaxWorksheetData() {
        # Capability + nonce
        $this->common->wpgsi_verify_request( 'wpgsi_show_nonce', array(
            'nonce_field' => 'nonce',
            'ajax'        => TRUE,
        ) );
        # spreadsheetID is set and empty check
        if ( !isset( $_POST['spreadsheetID'] ) or empty( $_POST['spreadsheetID'] ) ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "914",
                "ERROR: spreadsheetID is not set or empty."
            );
            wp_send_json( array(FALSE, __( 'Choose a spreadsheet first.', 'wpgsi' )) );
        }
        # worksheetID is set and empty check
        if ( !isset( $_POST['worksheetName'] ) or empty( $_POST['worksheetName'] ) ) {
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "915",
                "ERROR: worksheetName is not set or empty."
            );
            wp_send_json( array(FALSE, __( 'Choose a tab first.', 'wpgsi' )) );
        }
        # A tab name can have any character
        $worksheetName = Wpgsi_Rules::clean_cell( wp_unslash( $_POST['worksheetName'] ) );
        # spreadsheetID
        $spreadsheetID = sanitize_text_field( wp_unslash( $_POST['spreadsheetID'] ) );
        # getting data
        $googleWorksheetData = $this->googleSheet->wpgsi_googleWorksheetData( $worksheetName, $spreadsheetID );
        # check balance  is not true or is empty
        if ( !$googleWorksheetData[0] or empty( $googleWorksheetData[1] ) ) {
            wp_send_json( array(FALSE, __( 'Google sent no data. Check that the tab is not empty and that the spreadsheet is still shared with your service account.', 'wpgsi' )) );
        }
        # sending data to the frontend
        wp_send_json( array(TRUE, array_values( $googleWorksheetData[1] )) );
    }

    /**
     * Adding our crone's to the site cron lists 
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function wpgsi_add_cron_schedule( $schedules ) {
        $schedules['wpgsi_every_two_hours'] = array(
            'interval' => 7200,
            'display'  => __( 'wpgsi_every_two_hours' ),
        );
        $schedules['wpgsi_every_three_hours'] = array(
            'interval' => 10800,
            'display'  => __( 'wpgsi_every_three_hours' ),
        );
        $schedules['wpgsi_every_five_hours'] = array(
            'interval' => 18000,
            'display'  => __( 'wpgsi_every_five_hours' ),
        );
        $schedules['wpgsi_every_seven_hours'] = array(
            'interval' => 25200,
            'display'  => __( 'wpgsi_every_seven_hours' ),
        );
        $schedules['wpgsi_every_twelve_hours'] = array(
            'interval' => 43200,
            'display'  => __( 'wpgsi_every_twelve_hours' ),
        );
        $schedules['wpgsi_every_day'] = array(
            'interval' => 86400,
            'display'  => __( 'wpgsi_every_day' ),
        );
        return $schedules;
    }

    /**
     * this function will schedule and register Crone, it  will create crone Hook 
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function wpgsi_wp_next_scheduled() {
        if ( !wp_next_scheduled( 'wpgsi_every_two_hours' ) ) {
            wp_schedule_event( time(), 'wpgsi_every_two_hours', 'wpgsi_every_two_hours' );
        }
        if ( !wp_next_scheduled( 'wpgsi_every_three_hours' ) ) {
            wp_schedule_event( time(), 'wpgsi_every_three_hours', 'wpgsi_every_three_hours' );
        }
        if ( !wp_next_scheduled( 'wpgsi_every_five_hours' ) ) {
            wp_schedule_event( time(), 'wpgsi_every_five_hours', 'wpgsi_every_five_hours' );
        }
        if ( !wp_next_scheduled( 'wpgsi_every_seven_hours' ) ) {
            wp_schedule_event( time(), 'wpgsi_every_seven_hours', 'wpgsi_every_seven_hours' );
        }
        if ( !wp_next_scheduled( 'wpgsi_every_twelve_hours' ) ) {
            wp_schedule_event( time(), 'wpgsi_every_twelve_hours', 'wpgsi_every_twelve_hours' );
        }
        if ( !wp_next_scheduled( 'wpgsi_every_day' ) ) {
            wp_schedule_event( time(), 'wpgsi_every_day', 'wpgsi_every_day' );
        }
    }

    public function wpgsi_every_5_minutes_cron() {
    }

    public function wpgsi_every_10_minutes_cron() {
    }

    public function wpgsi_every_15_minutes_cron() {
    }

    public function wpgsi_every_30_minutes_cron() {
    }

    public function wpgsi_every_hour_cron() {
    }

    public function wpgsi_every_two_hours_cron() {
        # sync data from google sheet
        $this->wpgsi_sync_show( 'everyTwoHours' );
    }

    public function wpgsi_every_three_hours_cron() {
        # sync data from google sheet
        $this->wpgsi_sync_show( 'everyThreeHours' );
    }

    public function wpgsi_every_five_hours_cron() {
        # sync data from google sheet
        $this->wpgsi_sync_show( 'everyFiveHours' );
    }

    public function wpgsi_every_seven_hours_cron() {
        # sync data from google sheet
        $this->wpgsi_sync_show( 'everySevenHours' );
    }

    public function wpgsi_every_twelve_hours_cron() {
        # sync data from google sheet
        $this->wpgsi_sync_show( 'everyTwelveHours' );
    }

    public function wpgsi_every_day_cron() {
        # sync data from google sheet
        $this->wpgsi_sync_show( 'everyDay' );
    }

    /**
     * this function sync the Google sheet and Update the custom post type content field, aka show data 
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function wpgsi_sync_show( $syncFrequency = "" ) {
        # if empty
        if ( empty( $syncFrequency ) ) {
            return array(false, "ERROR: syncFrequency is empty.");
        }
        # database object
        global $wpdb;
        # getting data
        $showPosts = $wpdb->get_results( "SELECT \r\n\t\t\t\t\t\t\t\t\t\t\t{$wpdb->posts}.ID, {$wpdb->posts}.post_type, {$wpdb->posts}.post_status, {$wpdb->postmeta}.meta_id, {$wpdb->postmeta}.meta_value\r\n\t\t\t\t\t\t\t\t\t\tFROM \r\n\t\t\t\t\t\t\t\t\t\t\t{$wpdb->posts}, {$wpdb->postmeta} \r\n\t\t\t\t\t\t\t\t\t\tWHERE \r\n\t\t\t\t\t\t\t\t\t\t\t{$wpdb->posts}.ID = {$wpdb->postmeta}.post_id \r\n\t\t\t\t\t\t\t\t\t\tAND \r\n\t\t\t\t\t\t\t\t\t\t\t{$wpdb->posts}.post_type = 'wpgsiShow' \r\n\t\t\t\t\t\t\t\t\t\tAND \r\n\t\t\t\t\t\t\t\t\t\t\t{$wpdb->posts}.post_status = 'publish' \r\n\t\t\t\t\t\t\t\t\t\tAND \r\n\t\t\t\t\t\t\t\t\t\t\t{$wpdb->postmeta}.meta_value = '" . esc_sql( sanitize_text_field( $syncFrequency ) ) . "' AND {$wpdb->postmeta}.meta_key = 'syncFrequency' ", ARRAY_A );
        # check to see the length of database return
        if ( !is_array( $showPosts ) or count( $showPosts ) == 0 ) {
            return array(false, "INFO: No show in the database.");
        }
        # loop the shows
        foreach ( $showPosts as $key => $show ) {
            # post id
            $postID = ( isset( $show['ID'] ) && !empty( $show['ID'] ) ? sanitize_text_field( $show['ID'] ) : "" );
            # check there is a Post on this id
            if ( empty( $postID ) or get_post_status( $postID ) === FALSE ) {
                # keeping log
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "916",
                    "ERROR: No post on database with this id {$postID}."
                );
                # hmm
                continue;
            }
            # spreadsheet id
            $spreadsheetID = sanitize_text_field( get_post_meta( $postID, 'spreadsheetID', true ) );
            # worksheet name
            $worksheetName = (string) get_post_meta( $postID, 'worksheetName', true );
            # getting disable Columns
            $disableColumns = $this->wpgsi_hidden_columns( $postID );
            # now check and see noting is Empty
            if ( empty( $spreadsheetID ) or empty( $worksheetName ) ) {
                # keeping log
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "917",
                    "ERROR: spreadsheetID or worksheetName is empty."
                );
                # hmm
                continue;
            }
            # Download the information from Google sheet
            $googleWorksheetData = $this->googleSheet->wpgsi_googleWorksheetData( $worksheetName, $spreadsheetID, $disableColumns );
            # check and Balance
            if ( !$googleWorksheetData[0] or !is_array( $googleWorksheetData[1] ) ) {
                # keeping log
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "918",
                    "ERROR: googleWorksheetData[0] is false or googleWorksheetData[1] is empty."
                );
                # hmm
                continue;
            }
            # Now update
            $r = wp_update_post( array(
                'ID'            => $postID,
                'post_content'  => ( ($googleWorksheetData[0] and !empty( $googleWorksheetData[1] )) ? addslashes( json_encode( $googleWorksheetData[1] ) ) : "" ),
                'post_modified' => current_time( 'mysql' ),
                'meta_input'    => array(
                    'lastSyncTime' => $this->site_date_time(),
                ),
            ) );
            # keeping log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: Google sheet is synced of ID {$postID} in crone " . $syncFrequency
            );
        }
        #
        return;
    }

    #
    # Place below site_date_time() to Common class and share this to all other timing functions
    #
    /**
     *This will generate time and date according to site date & time formate 
     * @since    3.7.3
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public function site_date_time() {
        $date_format = get_option( 'date_format' );
        $time_format = get_option( 'time_format' );
        // set default
        $date_format = ( $date_format ? $date_format : 'F j, Y' );
        $time_format = ( $time_format ? $time_format : 'g:i a' );
        // Creating date time string
        $date = date( "{$date_format} {$time_format}", current_time( 'timestamp' ) );
        return $date;
    }

}
