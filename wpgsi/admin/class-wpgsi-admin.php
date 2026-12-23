<?php

/**
 * Define the internationalization functionality.
 * Loads and defines the internationalization files for this plugin
 * @since      1.0.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 * @author     javmah <jaedmah@gmail.com>
 */
class Wpgsi_Admin {
    /**
     * Events Children titles .
     * @since    1.0.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    private $plugin_name;

    /**
     * Events Children titles .
     * @since    1.0.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    private $version;

    /**
     * Events Children titles.
     * @since    1.0.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public $googleSheet;

    /**
     * The current Date.
     * @since    1.0.0
     * @access   Public
     * @var      string    $Date    The current version of the plugin.
     */
    public $Date = "";

    /**
     * The current Time.
     * @since    1.0.0
     * @access   Public
     * @var      string    $Time   The current Time.
     */
    public $Time = "";

    /**
     * Events list.
     * @since    1.0.0
     * @access   Public
     * @var      array    $events    Events list.
     */
    public $events = array();

    /**
     * Events Children titles.
     * @since    1.0.0
     * @access   Public
     * @var      array    $eventsAndTitles    Events list.
     */
    public $eventsAndTitles = array();

    # Event Key and Event Title
    /**
     * WooCommerce Order Statuses.
     * @since    1.0.0
     * @access   Public
     * @var      array    $active_plugins     List of active plugins .
     */
    public $wooCommerceOrderStatuses = array();

    /**
     * List of active plugins.
     * @since    1.0.0
     * @access   Public
     * @var      array    $active_plugins     List of active plugins .
     */
    public $active_plugins = array();

    /**
     * Common methods used in the all the classes 
     * @since    3.6.0
     * @var      object    $version    The current version of this plugin.
     */
    public $common;

    /**
     * Events object (Wpgsi_Events), used to send past data (backfill) through the normal event code.
     * Not to be confused with $events above, which is the list of event names.
     * @since    3.9.0
     * @var      object
     */
    public $wpgsi_events;

    /**
     * First steps and the card under the list (Wpgsi_Welcome), set from class-wpgsi.php.
     * @since    3.10.0
     */
    public $welcome;

    /**
     * Extra data sources (see Wpgsi_Sources: Elementor, Jetpack, LearnDash, GiveWP, Amelia ...).
     * @since    3.9.0
     * @var      object
     */
    public $sources;

    /**
     * While sending past data, only this integration receives rows.
     * @since    3.9.0
     * @var      int
     */
    public $backfillIntegrationID = 0;

    /**
     * Integrations whose sheet is updating the site in this request: those changes are not sent back to the sheet.
     * @since    3.10.0
     * @var      array    integration ID => TRUE
     */
    public $syncingIntegrations = array();

    /**
     * The automatic update from the sheet, set in class-wpgsi.php.
     * @since    3.10.0
     * @var      Wpgsi_Sync
     */
    public $sync;

    /**
     * TRUE when this request queued rows, so they are sent at shutdown.
     * @since    3.9.0
     * @var      bool
     */
    public $queueDirty = FALSE;

    # Class Constrictors
    public function __construct(
        $plugin_name,
        $version,
        $googleSheet,
        $common
    ) {
        # Plugin Name
        $this->plugin_name = $plugin_name;
        # WPGSI version
        $this->version = $version;
        # Events
        $this->googleSheet = $googleSheet;
        # Common Methods
        $this->common = $common;
    }

    /**
     * This Function will create Custom post type for saving wpgsi integration and  save wpgsi_ log
     * @since    1.0.0
     */
    public function wpgsi_customPostType() {
        register_post_type( 'wpgsiIntegration' );
    }

    # Register the stylesheets for the admin area.
    public function wpgsi_enqueue_styles() {
        # Version by file time, so an update never serves the old file from the browser cache
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url( __FILE__ ) . 'css/wpgsi-admin.css',
            array(),
            $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'css/wpgsi-admin.css' ),
            'all'
        );
    }

    # Register the JavaScript for the admin area.
    public function wpgsi_enqueue_scripts() {
        # ============================= 3.4.0 starts =================================
        # Limit The Code only For WPGSI Page So that It will Not slow the Process
        if ( get_current_screen()->id == 'toplevel_page_wpgsi' ) {
            # +++++++++++++++++++++++++++++++ Below code should Fix ++++++++++++++++++++++++++++++++++++++++++++
            # There are come Default function for This, So Why Custom  Thing
            # Set date
            # Current Date
            $date_format = get_option( 'date_format' );
            $this->Date = ( $date_format ? current_time( $date_format ) : current_time( 'd/m/Y' ) );
            # Current Time
            $time_format = get_option( 'time_format' );
            $this->Time = ( $date_format ? current_time( $time_format ) : current_time( 'g:i a' ) );
            # Active Plugins, Checking Active And Inactive Plugin
            $this->active_plugins = get_option( 'active_plugins' );
            # ++++++++++++++++++++++++++++++ below Code also Should Change as you see Custom Order Status will not Display +++++++++++++++++++
            # WooCommerce order Statuses
            if ( function_exists( "wc_get_order_statuses" ) ) {
                $woo_order_statuses = wc_get_order_statuses();
                # for Woocommerce New orders;
                $this->wooCommerceOrderStatuses['wc-new_order'] = 'WooCommerce New Order (checkout)';
                # For Default Status
                foreach ( $woo_order_statuses as $key => $value ) {
                    $this->wooCommerceOrderStatuses[$key] = 'WooCommerce Order ' . $value;
                }
            } else {
                # If Function didn't exist do it
                $this->wooCommerceOrderStatuses = array(
                    "wc-new_order"  => "WooCommerce New Order (checkout)",
                    "wc-pending"    => "WooCommerce Order Pending payment",
                    "wc-processing" => "WooCommerce Order Processing",
                    "wc-on-hold"    => "WooCommerce Order On-hold",
                    "wc-completed"  => "WooCommerce Order Completed",
                    "wc-cancelled"  => "WooCommerce Order Cancelled",
                    "wc-refunded"   => "WooCommerce Order Refunded",
                    "wc-failed"     => "WooCommerce Order Failed",
                );
            }
            # User Starts
            # wordpress user events
            $wordpressUserEvents = array(
                "wordpress_newUser"           => 'WordPress New User',
                "wordpress_UserProfileUpdate" => 'WordPress User Profile Update',
                "wordpress_deleteUser"        => 'WordPress Delete User',
                "wordpress_userLogin"         => 'WordPress User Login',
                "wordpress_userLogout"        => 'WordPress User Logout',
            );
            # Inserting User Events to All Events
            $this->events += $wordpressUserEvents;
            # New Code for User
            foreach ( $wordpressUserEvents as $key => $value ) {
                # This is For Free User
                $this->eventsAndTitles[$key] = array(
                    "userID"               => "User ID",
                    "userName"             => "User Name",
                    "firstName"            => "User First Name",
                    "lastName"             => "User Last Name",
                    "nickname"             => "User Nickname",
                    "displayName"          => "User Display Name",
                    "eventName"            => "Event Name",
                    "description"          => "User Description",
                    "userEmail"            => "User Email",
                    "userRegistrationDate" => "User Registration Date",
                    "userRole"             => "User Role",
                    "userPassword"         => "User Password",
                    "site_time"            => "Site Time",
                    "site_date"            => "Site Date",
                );
                if ( $key == 'wordpress_userLogin' ) {
                    $this->eventsAndTitles[$key]["userLogin"] = "Logged in ";
                    $this->eventsAndTitles[$key]["userLoginTime"] = "Logged in Time";
                    $this->eventsAndTitles[$key]["userLoginDate"] = "Logged in Date";
                }
                if ( $key == 'wordpress_userLogout' ) {
                    $this->eventsAndTitles[$key]["userLogout"] = "User Logout";
                    $this->eventsAndTitles[$key]["userLogoutTime"] = "Logout Time";
                    $this->eventsAndTitles[$key]["userLogoutDate"] = "Logout Date";
                }
            }
            # Post Event array
            $wordpressPostEvents = array(
                'wordpress_newPost'    => 'WordPress New Post',
                'wordpress_editPost'   => 'WordPress Edit Post',
                'wordpress_deletePost' => 'WordPress Delete Post',
                'wordpress_page'       => 'WordPress Page',
            );
            # Inserting WP Post Events to All Events
            $this->events += $wordpressPostEvents;
            # post loop
            foreach ( $wordpressPostEvents as $key => $value ) {
                # setting wordpress_page profile update events
                if ( $key != 'wordpress_page' ) {
                    # This is For Free User
                    $this->eventsAndTitles[$key] = array(
                        "postID"              => "Post ID",
                        "post_authorID"       => "Post Author ID",
                        "authorUserName"      => "Post Author User name",
                        "authorDisplayName"   => "Post Author Display Name",
                        "authorEmail"         => "Post Author Email",
                        "authorRole"          => "Post Author Role",
                        "post_title"          => "Post Title",
                        "post_date"           => "Post Date",
                        "post_date_gmt"       => "Post Date GMT",
                        "site_time"           => "Site Time",
                        "site_date"           => "Site Date",
                        "post_date_year"      => "Post on Year",
                        "post_date_month"     => "Post on Month",
                        "post_date_date"      => "Post on Date",
                        "post_date_time"      => "Post on Time",
                        "post_content"        => "Post Content",
                        "post_excerpt"        => "Post Excerpt",
                        "post_status"         => "Post Status",
                        "eventName"           => "Event Name",
                        "comment_status"      => "Comment Status",
                        "ping_status"         => "Ping Status",
                        "post_password"       => "Post Password",
                        "post_name"           => "Post Name",
                        "to_ping"             => "To Ping",
                        "pinged"              => "Pinged",
                        "post_modified"       => "Post Modified Date",
                        "post_modified_gmt"   => "Post Modified GMT",
                        "post_modified_year"  => "Post modified Year",
                        "post_modified_month" => "Post modified Month",
                        "post_modified_date"  => "Post modified Date",
                        "post_modified_time"  => "Post modified Time",
                        "category"            => "Post Categories",
                        "post_parent"         => "Post Parent",
                        "guid"                => "Guid",
                        "menu_order"          => "Menu Order",
                        "post_type"           => "Post Type",
                        "post_mime_type"      => "Post Mime Type",
                        "comment_count"       => "Comment Count",
                        "filter"              => "Filter",
                    );
                }
                if ( $key == 'wordpress_page' ) {
                    $this->eventsAndTitles[$key] = array(
                        "postID"              => "Page ID",
                        "post_authorID"       => "Page Author ID",
                        "authorUserName"      => "Page Author User name",
                        "authorDisplayName"   => "Page Author Display Name",
                        "authorEmail"         => "Page Author Email",
                        "authorRole"          => "Page Author Role",
                        "post_title"          => "Page Title",
                        "post_date"           => "Page Date",
                        "post_date_gmt"       => "Page Date GMT",
                        "site_time"           => "Site Time",
                        "site_date"           => "Site Date",
                        "post_date_year"      => "Page on Year",
                        "post_date_month"     => "Page on Month",
                        "post_date_date"      => "Page on Date",
                        "post_date_time"      => "Page on Time",
                        "post_content"        => "Page Content",
                        "post_excerpt"        => "Page Excerpt",
                        "post_status"         => "Page Status",
                        "eventName"           => "Event Name",
                        "comment_status"      => "Comment Status",
                        "ping_status"         => "Ping Status",
                        "post_password"       => "Page Password",
                        "post_name"           => "Page Name",
                        "to_ping"             => "To Ping",
                        "pinged"              => "Pinged",
                        "post_modified"       => "Page Modified",
                        "post_modified_gmt"   => "Page Modified GMT",
                        "post_modified_year"  => "Page modified Year",
                        "post_modified_month" => "Page modified Month",
                        "post_modified_date"  => "Page modified Date",
                        "post_modified_time"  => "Page modified Time",
                        "post_parent"         => "Page Parent",
                        "guid"                => "Guid",
                        "menu_order"          => "Menu Order",
                        "post_type"           => "Page Type",
                        "post_mime_type"      => "Page Mime Type",
                        "comment_count"       => "Comment Count",
                        "filter"              => "Filter",
                    );
                }
            }
            # Loop Ends
            # Comment Starts
            $wordpressCommentEvents = array(
                'wordpress_comment'      => 'WordPress Comment',
                'wordpress_edit_comment' => 'WordPress Edit Comment',
            );
            # Inserting comment Events to All Events
            $this->events += $wordpressCommentEvents;
            # setting wordpress comments events
            foreach ( $wordpressCommentEvents as $key => $value ) {
                # For Free User
                $this->eventsAndTitles[$key] = array(
                    "comment_ID"           => "Comment ID",
                    "comment_post_ID"      => "Comment Post ID",
                    "comment_author"       => "Comment Author",
                    "comment_author_email" => "Comment Author Email",
                    "comment_author_url"   => "Comment Author Url",
                    "comment_content"      => "Comment Content",
                    "comment_type"         => "Comment Type",
                    "user_ID"              => "Comment User ID",
                    "comment_author_IP"    => "Comment Author IP",
                    "comment_agent"        => "Comment Agent",
                    "comment_date"         => "Comment Date",
                    "comment_date_gmt"     => "Comment Date GMT",
                    "filtered"             => "Filtered",
                    "comment_approved"     => "Comment Approved",
                    "site_time"            => "Site Time",
                    "site_date"            => "Site Date",
                );
            }
            # Woocommerce
            if ( in_array( 'woocommerce/woocommerce.php', $this->active_plugins ) ) {
                # Woo product  Starts
                # WooCommerce Product Event Array
                $wooCommerceProductEvents = array(
                    'wc-new_product'    => 'WooCommerce New Product',
                    'wc-edit_product'   => 'WooCommerce Update Product',
                    'wc-delete_product' => 'WooCommerce Delete Product',
                );
                # Inserting WooCommerce product Events to All Events
                $this->events += $wooCommerceProductEvents;
                # WooCommerce Products
                foreach ( $wooCommerceProductEvents as $key => $value ) {
                    # Default fields
                    $this->eventsAndTitles[$key] = array(
                        "productID"         => "Product ID",
                        "type"              => "Product Type",
                        "post_type"         => "Post Type",
                        "name"              => "Name",
                        "slug"              => "Slug",
                        "date_created"      => "Date created",
                        "date_modified"     => "Date modified",
                        "weight"            => "Weight",
                        "length"            => "Length",
                        "width"             => "Width",
                        "height"            => "Height",
                        "tag_ids"           => "Tag ids",
                        "category_ids"      => "Category ids",
                        "image_id"          => "Image id",
                        "gallery_image_ids" => "Gallery image ids",
                        "site_time"         => "Site Time",
                        "site_date"         => "Site Date",
                    );
                }
                # Inserting WooCommerce Order Events to All Events
                $this->events += $this->wooCommerceOrderStatuses;
                # +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
                #(1) Product Meta's
                #(2) Product Info
                #(3) Product Details
                #(4) Empty Product Place Holder
                # +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
                # WooCommerce Orders
                foreach ( $this->wooCommerceOrderStatuses as $key => $value ) {
                    # Default fields
                    $this->eventsAndTitles[$key] = array(
                        "orderID"             => "Order ID",
                        "billing_first_name"  => "Billing first name",
                        "billing_last_name"   => "Billing last name",
                        "billing_company"     => "Billing company",
                        "billing_address_1"   => "Billing address 1",
                        "billing_address_2"   => "Billing address 2",
                        "billing_city"        => "Billing city",
                        "billing_state"       => "Billing state",
                        "billing_postcode"    => "Billing postcode",
                        "shipping_first_name" => "Shipping first name",
                        "shipping_last_name"  => "Shipping last name",
                        "shipping_company"    => "Shipping company",
                        "shipping_address_1"  => "Shipping address 1",
                        "shipping_address_2"  => "Shipping address 2",
                        "shipping_city"       => "Shipping city",
                        "shipping_state"      => "Shipping state",
                        "shipping_postcode"   => "Shipping postcode",
                        "site_time"           => "Site Time",
                        "site_date"           => "Site Date",
                        "status"              => "Status",
                        "eventName"           => "Event name",
                    );
                }
            }
            # Below are Contact forms
            # Contact Form 7
            $cf7 = $this->cf7_forms_and_fields();
            if ( $cf7[0] ) {
                foreach ( $cf7[1] as $form_id => $form_name ) {
                    $this->events[$form_id] = $form_name;
                }
                foreach ( $cf7[2] as $form_id => $fields_array ) {
                    $this->eventsAndTitles[$form_id] = $fields_array;
                }
            }
            # For Ninja Form
            $ninja = $this->ninja_forms_and_fields();
            if ( $ninja[0] ) {
                foreach ( $ninja[1] as $form_id => $form_name ) {
                    $this->events[$form_id] = $form_name;
                }
                foreach ( $ninja[2] as $form_id => $fields_array ) {
                    $this->eventsAndTitles[$form_id] = $fields_array;
                }
            }
            # formidable form
            $formidable = $this->formidable_forms_and_fields();
            if ( $formidable[0] ) {
                foreach ( $formidable[1] as $form_id => $form_name ) {
                    $this->events[$form_id] = $form_name;
                }
                foreach ( $formidable[2] as $form_id => $fields_array ) {
                    $this->eventsAndTitles[$form_id] = $fields_array;
                }
            }
            # wpforms-lite/wpforms.php
            $wpforms = $this->wpforms_forms_and_fields();
            if ( $wpforms[0] ) {
                foreach ( $wpforms[1] as $form_id => $form_name ) {
                    $this->events[$form_id] = $form_name;
                }
                foreach ( $wpforms[2] as $form_id => $fields_array ) {
                    $this->eventsAndTitles[$form_id] = $fields_array;
                }
            }
            # weforms/weforms.php
            $weforms = $this->weforms_forms_and_fields();
            if ( $weforms[0] ) {
                foreach ( $weforms[1] as $form_id => $form_name ) {
                    $this->events[$form_id] = $form_name;
                }
                foreach ( $weforms[2] as $form_id => $fields_array ) {
                    $this->eventsAndTitles[$form_id] = $fields_array;
                }
            }
            # gravity forms/gravity forms.php
            $gravityForms = $this->gravity_forms_and_fields();
            if ( $gravityForms[0] ) {
                foreach ( $gravityForms[1] as $form_id => $form_name ) {
                    $this->events[$form_id] = $form_name;
                }
                foreach ( $gravityForms[2] as $form_id => $fields_array ) {
                    $this->eventsAndTitles[$form_id] = $fields_array;
                }
            }
        }
        # toplevel_page_wpgsi ends Here
        # ============================= 3.4.0 ends ==================================
        # Passing the Data To WPGSI Page
        $pageAction = ( (isset( $_GET['action'] ) and is_string( $_GET['action'] )) ? $_GET['action'] : '' );
        if ( get_current_screen()->id == 'toplevel_page_wpgsi' and !in_array( $pageAction, array(
            'new',
            'edit',
            'remoteUpdate',
            'backfill'
        ), TRUE ) ) {
            # The list: a small script. The form's data (every field of every event) is only for the form
            wp_enqueue_script(
                'wpgsi-list',
                plugin_dir_url( __FILE__ ) . 'js/wpgsi-list.js',
                array(),
                $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/wpgsi-list.js' ),
                TRUE
            );
            wp_localize_script( 'wpgsi-list', 'wpgsiList', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'wpgsi_ajax_nonce' ),
                'text'    => array(
                    'on'            => __( 'On', 'wpgsi' ),
                    'off'           => __( 'Off', 'wpgsi' ),
                    'sending'       => __( 'Sending…', 'wpgsi' ),
                    'failed'        => __( 'Request failed. Reload the page and try again.', 'wpgsi' ),
                    'confirmTest'   => __( 'Add one row of example data to your Google Sheet?', 'wpgsi' ),
                    'confirmTitles' => __( 'Add a row with the names of the fields to your Google Sheet? It goes below the last row.', 'wpgsi' ),
                    'confirmDelete' => __( 'Delete "%s"? This cannot be undone. Your Google Sheet is not changed.', 'wpgsi' ),
                    'confirmBulk'   => __( 'Delete the selected integrations (%s)? This cannot be undone. Your Google Sheets are not changed.', 'wpgsi' ),
                ),
            ) );
        }
        if ( get_current_screen()->id == 'toplevel_page_wpgsi' and in_array( $pageAction, array('new', 'edit'), TRUE ) ) {
            wp_register_script(
                'vue',
                plugin_dir_url( __FILE__ ) . 'js/vue.js',
                '',
                FALSE,
                FALSE
            );
            wp_register_script(
                'wpgsi-form-core',
                plugin_dir_url( __FILE__ ) . 'js/wpgsi-form-core.js',
                array(),
                $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/wpgsi-form-core.js' ),
                TRUE
            );
            wp_enqueue_script(
                'wpgsi-admin',
                plugin_dir_url( __FILE__ ) . 'js/wpgsi-admin.js',
                array('vue', 'wpgsi-form-core'),
                $this->version . '.' . filemtime( plugin_dir_path( __FILE__ ) . 'js/wpgsi-admin.js' ),
                TRUE
            );
            if ( isset( $_GET["action"], $_GET["id"] ) ) {
                # getting the integration
                $Integration = $this->wpgsi_getIntegration( sanitize_text_field( $_GET["id"] ) );
                # if There is a integration
                if ( $Integration[0] ) {
                    $frontEnd = array(
                        "ajaxUrl"               => admin_url( 'admin-ajax.php' ),
                        "CurrentPage"           => 'edit',
                        "DataSourceTitles"      => json_encode( $this->events ),
                        "DataSourceFields"      => json_encode( $this->eventsAndTitles ),
                        "IntegrationTitle"      => ( isset( $Integration[1]["IntegrationTitle"] ) ? $Integration[1]["IntegrationTitle"] : '' ),
                        "DataSource"            => ( isset( $Integration[1]["DataSource"] ) ? $Integration[1]["DataSource"] : '' ),
                        "DataSourceID"          => ( isset( $Integration[1]["DataSourceID"] ) ? $Integration[1]["DataSourceID"] : '' ),
                        "Worksheet"             => ( isset( $Integration[1]["Worksheet"] ) ? $Integration[1]["Worksheet"] : '' ),
                        "WorksheetID"           => ( isset( $Integration[1]["WorksheetID"] ) ? $Integration[1]["WorksheetID"] : '' ),
                        "Spreadsheet"           => ( isset( $Integration[1]["Spreadsheet"] ) ? $Integration[1]["Spreadsheet"] : '' ),
                        "SpreadsheetID"         => ( isset( $Integration[1]["SpreadsheetID"] ) ? $Integration[1]["SpreadsheetID"] : '' ),
                        "WorksheetColumnsTitle" => ( isset( $Integration[1]["WorksheetColumnsTitle"] ) ? $Integration[1]["WorksheetColumnsTitle"] : '' ),
                        "Relations"             => ( isset( $Integration[1]["Relations"] ) ? $Integration[1]["Relations"] : '' ),
                        "GoogleSpreadsheets"    => json_encode( $this->wpgsi_GoogleSpreadsheets()[1] ),
                        'nonce'                 => wp_create_nonce( 'wpgsiProNonce' ),
                        "Options"               => json_encode( $this->wpgsi_integration_options( absint( $_GET["id"] ) ) ),
                        "FormatLabels"          => json_encode( $this->wpgsi_format_labels() ),
                        "FieldFormats"          => $this->wpgsi_field_formats_enabled(),
                        "Text"                  => json_encode( $this->wpgsi_form_texts() ),
                        "IntegrationID"         => absint( $_GET["id"] ),
                        "testNonce"             => wp_create_nonce( 'wpgsi_ajax_nonce' ),
                    );
                }
            } else {
                $frontEnd = array(
                    "ajaxUrl"            => admin_url( 'admin-ajax.php' ),
                    "CurrentPage"        => 'new',
                    "DataSourceTitles"   => json_encode( $this->events ),
                    "DataSourceFields"   => json_encode( $this->eventsAndTitles ),
                    "GoogleSpreadsheets" => json_encode( $this->wpgsi_GoogleSpreadsheets()[1] ),
                    'nonce'              => wp_create_nonce( 'wpgsiProNonce' ),
                    "Options"            => json_encode( Wpgsi_Rules::default_options() ),
                    "FormatLabels"       => json_encode( $this->wpgsi_format_labels() ),
                    "FieldFormats"       => $this->wpgsi_field_formats_enabled(),
                    "Text"               => json_encode( $this->wpgsi_form_texts() ),
                    "StartEvent"         => ( (isset( $_GET['event'] ) and is_string( $_GET['event'] )) ? sanitize_text_field( wp_unslash( $_GET['event'] ) ) : '' ),
                );
            }
            # Localizing js data to the script
            if ( isset( $frontEnd ) && !empty( $frontEnd ) ) {
                wp_localize_script( 'wpgsi-admin', 'frontEnd', $frontEnd );
            } else {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "500",
                    "ERROR: frontEnd array is empty ! wp_localize_script has no data to Pass."
                );
            }
        }
    }

    /**
     * Admin menu init
     * @since    	1.0.0
     * @return 	   	array    Integrations details  .
     */
    public function wpgsi_admin_menu() {
        $hook = add_menu_page(
            __( 'Spreadsheet Integrations', 'wpgsi' ),
            __( 'Spreadsheet Integrations', 'wpgsi' ),
            'manage_options',
            'wpgsi',
            array($this, 'wpgsi_requestDispatcher'),
            'dashicons-media-spreadsheet'
        );
        add_action( 'load-' . $hook, array($this, 'wpgsi_early_actions') );
        # The same name as the heading of the page
        add_submenu_page(
            "wpgsi",
            __( 'Integrations', 'wpgsi' ),
            __( 'Integrations', 'wpgsi' ),
            "manage_options",
            "wpgsi",
            array($this, 'wpgsi_requestDispatcher')
        );
        // https://wordpress.stackexchange.com/questions/98226/admin-menus-name-menu-different-from-first-submenu
    }

    /**
     * Deleting redirects to the list, so it must run before WordPress prints the page.
     * wpgsi_delete_connection() checks the permission and ends the request.
     * @since    3.9.0
     */
    public function wpgsi_early_actions() {
        if ( isset( $_GET['action'] ) and $_GET['action'] === 'delete' and !empty( $_GET['id'] ) and !is_array( $_GET['id'] ) ) {
            $this->wpgsi_requestDispatcher();
        }
    }

    /**
     * URL routers for main landing Page
     * @since    	1.0.0
     * @return 	   	array 	Integrations details.
     */
    public function wpgsi_requestDispatcher() {
        // Check user capabilities, to access the routes user need those capabilities ; publish_posts, publish_pages, edit_posts, edit_others_posts
        if ( function_exists( 'current_user_can' ) && current_user_can( 'administrator' ) && current_user_can( 'publish_posts' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_posts' ) && current_user_can( 'edit_others_posts' ) ) {
            # getting acton
            $action = ( isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list' );
            # getting IntegrationID
            $IntegrationID = ( isset( $_GET['id'] ) ? intval( sanitize_text_field( $_GET['id'] ) ) : 0 );
            # routing to the Pages
            switch ( $action ) {
                case 'new':
                    $this->wpgsi_new_integration();
                    break;
                case 'edit':
                    ( $IntegrationID ? $this->wpgsi_edit_integration( $IntegrationID ) : $this->wpgsi_new_integration() );
                    break;
                case 'delete':
                    ( $IntegrationID ? $this->wpgsi_delete_connection( $IntegrationID ) : $this->wpgsi_connections() );
                    break;
                case 'remoteUpdate':
                    ( $IntegrationID ? $this->wpgsi_remoteUpdate( $IntegrationID ) : $this->wpgsi_connections() );
                    break;
                case 'backfill':
                    ( $IntegrationID ? $this->wpgsi_backfill_view( $IntegrationID ) : $this->wpgsi_connections() );
                    break;
                default:
                    $this->wpgsi_connections();
                    break;
            }
        } else {
            echo "<h3>To Access those endpoints you need, publish_posts, publish_pages, edit_posts, edit_others_posts capabilities & current_user_can func.</h3>";
        }
    }

    /**
     * Tells the user what the last action did (result codes in the address, see Wpgsi_common::wpgsi_notice()).
     * @since    3.9.0
     */
    public function wpgsi_admin_notices() {
        $page = ( (isset( $_GET['page'] ) and is_string( $_GET['page'] )) ? sanitize_key( $_GET['page'] ) : '' );
        foreach ( array('rms', 'msg') as $key ) {
            $notice = ( (isset( $_GET[$key] ) and is_string( $_GET[$key] )) ? $this->common->wpgsi_notice( $page, sanitize_text_field( wp_unslash( $_GET[$key] ) ) ) : array() );
            if ( $notice ) {
                echo "<div class='notice notice-" . esc_attr( $notice[0] ) . " is-dismissible'><p>" . esc_html( $notice[1] ) . "</p></div>";
            }
        }
    }

    /**
     * WordPress takes these result codes out of the address after showing the message, so a reload does not repeat it.
     * @since    3.9.0
     */
    public function wpgsi_removable_query_args( $args ) {
        if ( isset( $_GET['page'] ) and is_string( $_GET['page'] ) and strpos( $_GET['page'], 'wpgsi' ) === 0 ) {
            array_push(
                $args,
                'rms',
                'msg',
                'retry'
            );
        }
        return $args;
    }

    /**
     * Third party plugin :
     * Checkout Field Editor (Checkout Manager) for WooCommerce
     * BETA testing;
     * @since    2.0.0
     */
    public function wpgsi_woo_checkout_field_editor_pro_fields() {
        $active_plugins = get_option( 'active_plugins' );
        $woo_checkout_field_editor_pro = array();
        if ( in_array( 'woo-checkout-field-editor-pro/checkout-form-designer.php', $active_plugins ) ) {
            $a = get_option( "wc_fields_billing" );
            $b = get_option( "wc_fields_shipping" );
            $c = get_option( "wc_fields_additional" );
            if ( $a ) {
                foreach ( $a as $key => $field ) {
                    if ( isset( $field['custom'] ) && $field['custom'] == 1 ) {
                        $woo_checkout_field_editor_pro[$key]['type'] = $field['type'];
                        $woo_checkout_field_editor_pro[$key]['name'] = $field['name'];
                        $woo_checkout_field_editor_pro[$key]['label'] = $field['label'];
                    }
                }
            }
            if ( $b ) {
                foreach ( $b as $key => $field ) {
                    if ( isset( $field['custom'] ) && $field['custom'] == 1 ) {
                        $woo_checkout_field_editor_pro[$key]['type'] = $field['type'];
                        $woo_checkout_field_editor_pro[$key]['name'] = $field['name'];
                        $woo_checkout_field_editor_pro[$key]['label'] = $field['label'];
                    }
                }
            }
            if ( $c ) {
                foreach ( $c as $key => $field ) {
                    if ( isset( $field['custom'] ) && $field['custom'] == 1 ) {
                        $woo_checkout_field_editor_pro[$key]['type'] = $field['type'];
                        $woo_checkout_field_editor_pro[$key]['name'] = $field['name'];
                        $woo_checkout_field_editor_pro[$key]['label'] = $field['label'];
                    }
                }
            }
        } else {
            return array(FALSE, "ERROR : Checkout Field Editor aka Checkout Manager for WooCommerce is not INSTALLED.");
        }
        if ( empty( $woo_checkout_field_editor_pro ) ) {
            return array(FALSE, "ERROR : Checkout Field Editor aka Checkout Manager for WooCommerce is EMPTY no Custom Field.");
        } else {
            return array(TRUE, $woo_checkout_field_editor_pro);
        }
    }

    /**
     * Main Landing Page . List of Integrations
     * @since    	1.0.0
     * @return 	   	
     */
    public function wpgsi_connections() {
        # Adding List table
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-wpgsi-list-table.php';
        $credential = get_option( 'wpgsi_google_credential', FALSE );
        # Bulk actions run here, before anything is printed about them
        $wpgsi_table = new Wpgsi_List_Table($this->eventsAndTitles, $this->common, $this->events);
        $wpgsi_table->prepare_items();
        # Creating view Page layout
        echo "<div class='wrap'>";
        echo "<h1 class='wp-heading-inline'>" . esc_html__( 'Integrations', 'wpgsi' ) . "</h1> ";
        echo "<a href='" . esc_url( admin_url( 'admin.php?page=wpgsi&action=new' ) ) . "' class='page-title-action'>" . esc_html__( 'Add integration', 'wpgsi' ) . "</a>";
        echo "<hr class='wp-header-end'>";
        # if credentials is empty; Show this message to create credential.
        $first = (is_object( $this->welcome ) and !$wpgsi_table->get_pagination_arg( 'total_items' ));
        if ( !$credential and !$first ) {
            $this->common->wpgsi_no_credential_notice();
        }
        if ( $wpgsi_table->deleted ) {
            echo "<div class='notice notice-success is-dismissible'><p>" . esc_html( sprintf( _n(
                '%d integration deleted.',
                '%d integrations deleted.',
                $wpgsi_table->deleted,
                'wpgsi'
            ), $wpgsi_table->deleted ) ) . "</p></div>";
        }
        # No integration yet: the first steps instead of an empty table
        if ( $first ) {
            $this->welcome->wpgsi_steps( $this->events );
            echo "</div>";
            $this->common->wpgsi_refresh_integrations();
            return;
        }
        # Results of the switches and of "Send test row" (admin/js/wpgsi-list.js)
        echo "<div id='wpgsi-list-message' class='notice inline' role='status' hidden><p></p></div>";
        # Forms are NOT created automatically, so you need to wrap the table in one to use features like bulk actions
        echo "<form id='newIntegration' class='wpgsi-list' method='get'>";
        # For plugins, we also need to ensure that the form posts back to our current page
        echo "<input type='hidden' name='page' value='wpgsi' />";
        echo "<input type='hidden' name='wpgsi_nonce' value='" . wp_create_nonce( 'wpgsi_nonce_bulk_action' ) . "' />";
        $wpgsi_table->display();
        echo "</form>";
        if ( is_object( $this->welcome ) ) {
            $this->welcome->wpgsi_card();
        }
        echo "</div>";
        $this->common->wpgsi_refresh_integrations();
    }

    /**
     * wpgsi Add new Connections  view page 
     * @since    	1.0.0
     * @return 	   	array 		Integrations details.
     */
    public function wpgsi_new_integration() {
        # No fsockopen() test any more (since 3.9.0); a failed spreadsheet list is reported instead
        $this->wpgsi_spreadsheets_notice();
        require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/wpgsi-new-integration-display.php';
    }

    /**
     * Labels of the per-column value formats, used by the format select and the row preview.
     * Keys must match Wpgsi_Rules::format_value().
     * @since    	3.9.0
     * @return 	   	array 		format key => label
     */
    public function wpgsi_format_labels() {
        return array(
            'trim'     => __( 'Trim spaces', 'wpgsi' ),
            'upper'    => __( 'UPPERCASE', 'wpgsi' ),
            'lower'    => __( 'lowercase', 'wpgsi' ),
            'title'    => __( 'Title Case', 'wpgsi' ),
            'number'   => __( 'Number', 'wpgsi' ),
            'money'    => __( 'Money (0.00)', 'wpgsi' ),
            'date_ymd' => __( 'Date YYYY-MM-DD', 'wpgsi' ),
            'date_dmy' => __( 'Date DD/MM/YYYY', 'wpgsi' ),
            'date_mdy' => __( 'Date MM/DD/YYYY', 'wpgsi' ),
            'datetime' => __( 'Date and time', 'wpgsi' ),
            'text'     => __( 'Plain text (keep as typed)', 'wpgsi' ),
        );
    }

    /**
     * Texts used by the script of the new / edit integration page (admin/js/wpgsi-admin.js).
     * @since    	3.9.0
     * @return 	   	array 		key => text
     */
    public function wpgsi_form_texts() {
        return array(
            'chooseEvent'        => __( 'choose an event', 'wpgsi' ),
            'chooseSpreadsheet'  => __( 'choose a spreadsheet', 'wpgsi' ),
            'searchEvents'       => __( 'Search events', 'wpgsi' ),
            'searchSpreadsheets' => __( 'Search spreadsheets', 'wpgsi' ),
            'searchFields'       => __( 'Search fields', 'wpgsi' ),
            'nothingFound'       => __( 'Nothing found.', 'wpgsi' ),
            'other'              => __( 'Other', 'wpgsi' ),
            'database'           => __( 'Database tables', 'wpgsi' ),
            'namedBy'            => __( 'named by', 'wpgsi' ),
            'barHint'            => __( 'Type text, or click a field', 'wpgsi' ),
            'pickField'          => __( 'Pick a field', 'wpgsi' ),
            'leftBlank'          => __( 'Left blank', 'wpgsi' ),
            'blank'              => __( 'blank', 'wpgsi' ),
            'example'            => __( 'Example', 'wpgsi' ),
            'skipped'            => __( 'Skipped', 'wpgsi' ),
            'hintEvent'          => __( 'Choose an event to see the data it can send.', 'wpgsi' ),
            'hintSheet'          => __( 'Choose a spreadsheet, then put these in its columns.', 'wpgsi' ),
            'hintInsert'         => __( 'Click a field to put it in %s, or drag it to a cell. The values are examples.', 'wpgsi' ),
            'filled'             => __( '%1$s of %2$s columns filled', 'wpgsi' ),
            'nothingWritten'     => __( 'Nothing is written to your sheet while you edit here', 'wpgsi' ),
            'noTitles'           => __( 'Row 1 of this tab is empty. Add column titles in Google Sheets, then use "Reload titles".', 'wpgsi' ),
            'notSaved'           => __( 'Not saved yet', 'wpgsi' ),
            'saveFirst'          => __( 'Save first: the test uses the saved integration', 'wpgsi' ),
            'matched'            => __( 'Columns filled: %s. Check them before saving.', 'wpgsi' ),
            'eventKept'          => __( 'Columns kept: %1$s, cleared: %2$s. Check the row and the rules.', 'wpgsi' ),
            'matchedNone'        => __( 'No empty column has a title that fits a field.', 'wpgsi' ),
            'needEvent'          => __( 'Choose an event first.', 'wpgsi' ),
            'needSpreadsheet'    => __( 'Choose a spreadsheet first.', 'wpgsi' ),
            'needTitle'          => __( 'Give the integration a name.', 'wpgsi' ),
            'needTitles'         => __( 'The columns are not loaded yet. Use "Reload titles".', 'wpgsi' ),
            'needRow'            => __( 'Fill at least one column in row 2.', 'wpgsi' ),
            'noTabs'             => __( 'This spreadsheet has no tabs.', 'wpgsi' ),
            'loadingTabs'        => __( 'Loading the tabs of this spreadsheet…', 'wpgsi' ),
            'titlesFailed'       => __( 'Could not read this tab. Remove hidden spaces or special characters from its name in Google Sheets, then reload this page.', 'wpgsi' ),
            'requestFailed'      => __( 'Request failed. Please try again.', 'wpgsi' ),
            'sending'            => __( 'Sending…', 'wpgsi' ),
            'customTypes'        => __( 'Custom post types', 'wpgsi' ),
            'sameName'           => __( 'ID ends with %s', 'wpgsi' ),
            'groupMain'          => __( 'Main fields', 'wpgsi' ),
            'groupBilling'       => __( 'Billing', 'wpgsi' ),
            'groupShipping'      => __( 'Shipping', 'wpgsi' ),
            'groupItems'         => __( 'Items of the order', 'wpgsi' ),
            'groupDates'         => __( 'Dates and times', 'wpgsi' ),
            'groupMeta'          => __( '%s: custom fields', 'wpgsi' ),
            'unknownField'       => __( 'This event does not have this field. Remove it, or choose another field.', 'wpgsi' ),
            'needCondition'      => __( 'A condition has no field. Choose one or remove the condition.', 'wpgsi' ),
            'needRouting'        => __( 'Choose the field that names the tab.', 'wpgsi' ),
            'refreshing'         => __( 'Asking Google for your spreadsheets…', 'wpgsi' ),
            'refreshed'          => __( 'The list is up to date. Spreadsheets: %s', 'wpgsi' ),
        );
    }

    /**
     * Notice when the spreadsheet list could not be loaded from Google (no internet, bad credentials).
     * @since    	3.9.0
     */
    private function wpgsi_spreadsheets_notice() {
        $spreadsheets = $this->wpgsi_GoogleSpreadsheets();
        if ( !$spreadsheets[0] ) {
            echo "<div class='notice notice-error inline' style='margin: 15px 20px 0 0;'><p>" . esc_html__( 'Could not load your spreadsheets from Google. Check the internet connection and the health check on the Settings page.', 'wpgsi' ) . "</p></div>";
        }
    }

    /**
     * Edit a Connection view page  
     * @since    	1.0.0
     * @return 	   	array 		Integrations details  .
     */
    public function wpgsi_edit_integration( $id = '' ) {
        # No fsockopen() test any more (since 3.9.0); a failed spreadsheet list is reported instead
        $this->wpgsi_spreadsheets_notice();
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/wpgsi-edit-integration-display.php';
    }

    /**
     * Getting Google Spreadsheets 
     * @since    	1.0.0
     * @return 	   	array    Integrations details.
     */
    public function wpgsi_GoogleSpreadsheets() {
        # getting spreadsheets and Worksheets (cached; no fsockopen() test since 3.9.0)
        $r = $this->googleSheet->wpgsi_spreadsheetsAndWorksheets();
        if ( isset( $r[0] ) && $r[0] ) {
            return $r;
        } else {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "505",
                "ERROR: from wpgsi_spreadsheetsAndWorksheets func. " . json_encode( $r )
            );
            return array(FALSE, array());
        }
    }

    /**
     * Change connection status;
     * @since    	3.7.4
     * @return 	   	array 		Integrations details  .
     */
    public function wpgsi_changeIntegrationStatus() {
        #
        if ( function_exists( 'current_user_can' ) && current_user_can( 'administrator' ) && current_user_can( 'publish_posts' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_posts' ) && current_user_can( 'edit_others_posts' ) ) {
            # Capability + nonce + only integration posts
            $this->common->wpgsi_verify_request( 'wpgsi_ajax_nonce', array(
                'nonce_field' => 'wpgsi_nonce',
                'post_type'   => 'wpgsiIntegration',
                'id'          => ( isset( $_POST['integrationID'] ) ? absint( $_POST['integrationID'] ) : 0 ),
                'ajax'        => TRUE,
            ) );
            # getting integration ID
            $integrationID = absint( $_POST['integrationID'] );
            # The switch sends the state it wants; without it the status is turned around
            $enable = ( isset( $_POST['enabled'] ) ? $_POST['enabled'] === '1' : get_post_status( $integrationID ) != 'publish' );
            # Only the status column: wp_update_post() would save the JSON again and take its backslashes off
            global $wpdb;
            $changed = $wpdb->update( $wpdb->posts, array(
                'post_status' => ( $enable ? 'publish' : 'pending' ),
            ), array(
                'ID' => $integrationID,
            ) );
            clean_post_cache( $integrationID );
            # The events look at this list, so it must know the new status right away
            $this->common->wpgsi_refresh_integrations();
            if ( $changed === FALSE ) {
                wp_send_json( array(FALSE, __( 'The status could not be changed. Please try again.', 'wpgsi' )) );
            }
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: Integration " . $integrationID . " switched " . (( $enable ? "on" : "off" )) . ".",
                array(
                    "integration_id" => $integrationID,
                )
            );
            wp_send_json( array(TRUE, ( $enable ? __( 'Integration switched on.', 'wpgsi' ) : __( 'Integration switched off. It sends nothing until you switch it on again.', 'wpgsi' ) )) );
        } else {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "530",
                "ERROR : User capability is sort for changing the Integration Status."
            );
            wp_send_json( array(FALSE, __( 'You do not have permission to do this.', 'wpgsi' )) );
        }
    }

    /**
     * Change remote Update Status;
     * @since    	3.7.4
     * @return 	   	array 		Integrations details  .
     */
    public function wpgsi_changeRemoteUpdateStatus( $id = '' ) {
        #
        if ( function_exists( 'current_user_can' ) && current_user_can( 'administrator' ) && current_user_can( 'publish_posts' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_posts' ) && current_user_can( 'edit_others_posts' ) ) {
            # Capability + nonce + only integration posts
            $this->common->wpgsi_verify_request( 'wpgsi_ajax_nonce', array(
                'nonce_field' => 'wpgsi_nonce',
                'post_type'   => 'wpgsiIntegration',
                'id'          => ( isset( $_POST['integrationID'] ) ? absint( $_POST['integrationID'] ) : 0 ),
                'ajax'        => TRUE,
            ) );
            # getting integration ID
            $integrationID = absint( $_POST['integrationID'] );
            # The switch sends the state it wants; without it the status is turned around
            $enable = ( isset( $_POST['enabled'] ) ? $_POST['enabled'] === '1' : !get_post_meta( $integrationID, "remoteUpdateStatus", TRUE ) );
            update_post_meta( $integrationID, "remoteUpdateStatus", $enable );
            # Keeping Log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: updates from the sheet switched " . (( $enable ? "on" : "off" )) . " for Integration " . $integrationID . ".",
                array(
                    "integration_id" => $integrationID,
                )
            );
            wp_send_json( array(TRUE, ( $enable ? __( 'Changes in the sheet may now update this site. Use "Set up" if you have not added the code to your sheet yet.', 'wpgsi' ) : __( 'Changes in the sheet no longer update this site.', 'wpgsi' ) )) );
        } else {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "530",
                "ERROR : User capability is sort for changing the Integration Status."
            );
            wp_send_json( array(FALSE, __( 'You do not have permission to do this.', 'wpgsi' )) );
        }
    }

    /**
     * Creating Google sheet Column titles; aka first row with names 
     * @since    	3.7.7
     * @return 	   	array 		Integrations details  .
     */
    public function wpgsi_createSheetColumnTitles() {
        if ( function_exists( 'current_user_can' ) && current_user_can( 'administrator' ) && current_user_can( 'publish_posts' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_posts' ) && current_user_can( 'edit_others_posts' ) ) {
            # Capability + nonce + only integration posts
            $this->common->wpgsi_verify_request( 'wpgsi_ajax_nonce', array(
                'nonce_field' => 'wpgsi_nonce',
                'post_type'   => 'wpgsiIntegration',
                'id'          => ( isset( $_POST['integrationID'] ) ? absint( $_POST['integrationID'] ) : 0 ),
                'ajax'        => TRUE,
            ) );
            # Checking  SpreadsheetID is set or not
            if ( !isset( $_POST['integrationID'], $_POST['eventsAndTitles'] ) or !is_numeric( $_POST['integrationID'] ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "531",
                    "ERROR : integrationID or eventsAndTitles is not set."
                );
                wp_send_json( array(FALSE, __( 'Something is missing. Reload the page and try again.', 'wpgsi' )) );
            }
            # converting eventsAndTitles
            $eventsAndTitles = @json_decode( base64_decode( $_POST['eventsAndTitles'] ), true );
            # check and balance
            if ( empty( $eventsAndTitles ) or !is_array( $eventsAndTitles ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "531",
                    "ERROR : eventsAndTitles is empty or not array."
                );
                wp_send_json( array(FALSE, __( 'The fields of this event are not available. Is its plugin still active?', 'wpgsi' )) );
            }
            # getting integration ID
            $integrationID = sanitize_text_field( $_POST['integrationID'] );
            # get the post with Post ID
            $post = get_post( $integrationID );
            # Check & balance if there is a Post
            if ( $post ) {
                # Converting to PHP array from JSON
                $post_content = json_decode( $post->post_content, TRUE );
                $post_excerpt = json_decode( $post->post_excerpt );
                # Replacing Sheet ABC With Event Titles;
                $newArray = array();
                foreach ( $eventsAndTitles as $key => $value ) {
                    $newArray["{{" . $key . "}}"] = $value;
                }
                # holders
                $FinalArray = array();
                foreach ( $post_content[1] as $key => $value ) {
                    # {{field|format}} shows the field title too
                    $FinalArray[$key] = Wpgsi_Rules::safe_cell( strip_tags( Wpgsi_Rules::replace_placeholders( $value, $newArray, function ( $field ) use($eventsAndTitles) {
                        return ( isset( $eventsAndTitles[$field] ) ? $eventsAndTitles[$field] : NULL );
                    } ) ) );
                }
                #
                $returns = $this->googleSheet->wpgsi_append_row( $post_excerpt->SpreadsheetID, $post_excerpt->WorksheetID, $FinalArray );
                # Redirect The User With message
                if ( $returns[0] ) {
                    $this->common->wpgsi_log(
                        get_class( $this ),
                        __METHOD__,
                        "200",
                        "SUCCESS: Google spreadsheet column title created, " . json_encode( $returns )
                    );
                    wp_send_json( array(TRUE, __( 'The titles row was added below the last row of the sheet.', 'wpgsi' )) );
                } else {
                    $this->common->wpgsi_log(
                        get_class( $this ),
                        __METHOD__,
                        "512",
                        "ERROR: Google spreadsheet column title didn't created " . json_encode( array(
                            "ret"           => $returns,
                            "SpreadsheetID" => $post_excerpt->SpreadsheetID,
                            "WorksheetID"   => $post_excerpt->WorksheetID,
                            "FinalArray"    => $FinalArray,
                        ) )
                    );
                    wp_send_json( array(FALSE, sprintf( __( 'The titles row was not added. %s', 'wpgsi' ), ( is_string( $returns[1] ) ? $returns[1] : '' ) )) );
                }
            }
        } else {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "530",
                "ERROR : User capability is sort for changing the Integration Status."
            );
            wp_send_json( array(FALSE, __( 'You do not have permission to do this.', 'wpgsi' )) );
        }
        #
        exit;
    }

    /**
     * Adding a settings link at Plugin page after activate deactivate links.
     * @since    3.7.4
     */
    public function wpgsi_action_link( $links_array, $plugin_file_name ) {
        # This plugin, whatever its folder is called (the Professional version has another one)
        if ( $plugin_file_name === plugin_basename( dirname( __DIR__ ) . '/wpgsi.php' ) ) {
            array_unshift( $links_array, '<a href="' . esc_url( admin_url( 'admin.php?page=wpgsi' ) ) . '">' . esc_html__( 'Integrations', 'wpgsi' ) . '</a>', '<a href="' . esc_url( admin_url( 'admin.php?page=wpgsi-settings' ) ) . '">' . esc_html__( 'Settings', 'wpgsi' ) . '</a>' );
        }
        return $links_array;
    }

    /**
     * Help and Code for remote update. 
     * This Function Will generate Google App script code For Remote Update.
     * This Function also Show step-by-step help to stepup google App script 
     * @since    	3.6.0
     * @return 	   	array 		Integrations details.
     */
    public function wpgsi_remoteUpdate( $id = '' ) {
        # Getting Integrations
        $Integrations = get_post( $id );
        # Check and Balance
        if ( $Integrations ) {
            # Remote Update Help.
            # Check to see  wp_get_current_user() is exist or not;
            if ( !function_exists( 'wp_get_current_user' ) ) {
                echo "ERROR: wp_get_current_user() is not exist.";
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "508",
                    "ERROR: wp_get_current_user() is not exist."
                );
            }
            # Check to see  current_user_can() is exist or not;
            if ( !function_exists( 'current_user_can' ) ) {
                echo "ERROR: current_user_can() is not exist.";
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "508",
                    "ERROR: current_user_can() is not exist."
                );
            }
            # is current user is administrator check
            if ( !current_user_can( 'administrator' ) ) {
                echo "ERROR: current user is not administrator.";
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "508",
                    "ERROR: current_user_can() is not exist."
                );
            }
            # getting Current user Details.
            $current_user = wp_get_current_user();
            # Check and Balance.
            if ( !isset( $current_user->data->ID, $current_user->data->user_email ) or empty( $current_user->data->user_email ) ) {
                echo "ERROR: user ID or user Email is not set or empty.";
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "509",
                    "ERROR: user ID or User Email is not set or empty."
                );
            }
            # Setting array value.
            $userBase64TokenArr = array();
            # Integration ID
            $userBase64TokenArr['ID'] = $id;
            # User ID
            $userBase64TokenArr['UID'] = $current_user->data->ID;
            # User Email
            $userBase64TokenArr['email'] = $current_user->data->user_email;
            # Creating token;
            # Fix: Base64 encode the payload to prevent dots in JSON interfering with structural dot separator
            $payload = base64_encode( json_encode( $userBase64TokenArr ) );
            $signature = hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
            $userToken = base64_encode( $payload . '.' . $signature );
            # Check and Balance.
            if ( !empty( $userToken ) ) {
                $sheetData = @json_decode( $Integrations->post_excerpt, TRUE );
                $integrationsTitle = esc_html( $Integrations->post_title );
                $Worksheet = esc_html( $sheetData['Worksheet'] );
                $Spreadsheet = esc_html( $sheetData['Spreadsheet'] );
                $WorksheetID = esc_html( $sheetData['WorksheetID'] );
                $SpreadsheetID = esc_html( $sheetData['SpreadsheetID'] );
                $DataSourceID = esc_html( $sheetData['DataSourceID'] );
                $lock = TRUE;
                # Check and Balance for Free and professional version
                if ( in_array( $DataSourceID, array(
                    'wordpress_newPost',
                    'wordpress_editPost',
                    'wordpress_deletePost',
                    'wordpress_page'
                ) ) ) {
                    #  including the View File;
                    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/wpgsi-remoteUpdate.php';
                } else {
                }
                # weaning message
                if ( $lock and !in_array( $DataSourceID, array(
                    'wordpress_newPost',
                    'wordpress_editPost',
                    'wordpress_deletePost',
                    'wordpress_page'
                ) ) ) {
                    echo "<br><b><i>We are very sorry. All default WordPress Posts and Pages remote updates are FREE.<br> WooCommerce and Custom post types are in the Professional version. Hope you understand our situation. Thank you for using the Plugin. </i></b>";
                }
            } else {
                echo "ERROR: json_encode or base64_encode error.";
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "510",
                    "ERROR: json_encode or base64_encode error."
                );
            }
        } else {
            # Keeping Log.
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "511",
                "ERROR: No Integration on  this ID " . $id
            );
            #
            wp_redirect( admin_url( '/admin.php?page=wpgsi&rms=fail' ) );
            #
            exit;
        }
    }

    /**
     * Delete the Connection;
     * @since    	1.0.0
     * @return 	   	array 		Integrations details  .
     */
    public function wpgsi_delete_connection( $id = '' ) {
        if ( function_exists( 'current_user_can' ) && current_user_can( 'administrator' ) && current_user_can( 'publish_posts' ) && current_user_can( 'publish_pages' ) && current_user_can( 'edit_posts' ) && current_user_can( 'edit_others_posts' ) ) {
            # Capability + nonce + only integration posts, never an arbitrary post or page
            $id = absint( $id );
            $this->common->wpgsi_verify_request( 'wpgsi_delete_relation_nonce', array(
                'post_type' => 'wpgsiIntegration',
                'id'        => $id,
            ) );
            # Delete
            $deleted = wp_delete_post( $id );
            # insert log
            if ( $deleted ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "200",
                    "SUCCESS: Integration Deleted Successfully. ID " . $id
                );
            } else {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "530",
                    "ERROR: Integration " . $id . " could not be deleted."
                );
            }
            $this->common->wpgsi_refresh_integrations();
            # Redirect
            wp_redirect( admin_url( '/admin.php?page=wpgsi&rms=' . (( $deleted ? 'deleted' : 'fail_delete' )) ) );
            exit;
        } else {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "530",
                "ERROR : User capability is sort for delete the Integration Status."
            );
            echo "ERROR : User capability is sort for delete the Integration Status.";
            exit;
        }
    }

    /**
     * Save getIntegration Data to Database , New getIntegration and Edit getIntegration use This Function;
     * @since    	1.0.0
     * @return 	   	array 		Integrations details.
     */
    public function wpgsi_save_integration() {
        #
        if ( !function_exists( 'current_user_can' ) or !current_user_can( 'administrator' ) or !current_user_can( 'edit_posts' ) or !current_user_can( 'publish_posts' ) ) {
            # Inserting on log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "524",
                "ERROR : User capability is short for saving the Integrations."
            );
            # redirecting
            wp_redirect( admin_url( '/admin.php?page=wpgsi&rms=no_capability' ) );
            #
            exit;
        }
        # Capability + nonce; an edit must also target an integration, never an arbitrary post or page
        $verify = array(
            'nonce_field' => 'wpgsi_nonce',
        );
        if ( isset( $_POST['status'] ) and $_POST['status'] == "edit_Integration" and !empty( $_POST['ID'] ) ) {
            $verify['post_type'] = 'wpgsiIntegration';
            $verify['id'] = absint( $_POST['ID'] );
        }
        $this->common->wpgsi_verify_request( 'wpgsi_save_integration_action', $verify );
        # When something is missing, go back to the form the user came from
        $formPage = ( isset( $verify['id'] ) ? '/admin.php?page=wpgsi&action=edit&id=' . $verify['id'] : '/admin.php?page=wpgsi&action=new' );
        # Setting ERROR status
        $errorStatus = TRUE;
        # Check and Balance
        if ( !isset( $_POST['IntegrationTitle'] ) or empty( $_POST['IntegrationTitle'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "513",
                "ERROR: IntegrationTitle is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_IntegrationTitle' ) );
            exit;
        }
        if ( !isset( $_POST['DataSource'] ) or empty( $_POST['DataSource'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "516",
                "ERROR: DataSource name is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_DataSource' ) );
            exit;
        }
        if ( !isset( $_POST['DataSourceID'] ) or empty( $_POST['DataSourceID'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "517",
                "ERROR: DataSourceID is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_DataSourceID' ) );
            exit;
        }
        if ( empty( $_POST['Worksheet'] ) or is_null( $_POST['WorksheetID'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "518",
                "ERROR: Worksheet or WorksheetID is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_Worksheet_worksheetID' ) );
            exit;
        }
        if ( empty( $_POST['Spreadsheet'] ) or empty( $_POST['Spreadsheet'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "519",
                "ERROR: Spreadsheet is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_Spreadsheet' ) );
            exit;
        }
        if ( !isset( $_POST['SpreadsheetID'] ) or empty( $_POST['SpreadsheetID'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "520",
                "ERROR: SpreadsheetID is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_SpreadsheetID' ) );
            exit;
        }
        if ( $_POST['status'] == "edit_Integration" and empty( $_POST['ID'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "521",
                "ERROR: edit_Integration ID is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=empty_edit_id' ) );
            exit;
        }
        if ( empty( $_POST['Relation'] ) or empty( $_POST['Relation'] ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "522",
                "ERROR: Relations is Empty."
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_Relation' ) );
            exit;
        }
        # Empty integration Platform holder
        $IntegrationPlatform = "";
        # for user
        if ( in_array( $_POST['DataSourceID'], array(
            'wordpress_newUser',
            'wordpress_UserProfileUpdate',
            'wordpress_deleteUser',
            'wordpress_userLogin',
            'wordpress_userLogout'
        ) ) ) {
            $IntegrationPlatform = "wpUser";
        }
        # for Post and Page
        if ( in_array( $_POST['DataSourceID'], array(
            'wordpress_newPost',
            'wordpress_editPost',
            'wordpress_deletePost',
            'wordpress_page'
        ) ) ) {
            $IntegrationPlatform = "wpPost";
        }
        # For Comment
        if ( in_array( $_POST['DataSourceID'], array('wordpress_comment', 'wordpress_edit_comment') ) ) {
            $IntegrationPlatform = "wpComment";
        }
        # For WooCommerce product
        if ( in_array( $_POST['DataSourceID'], array('wc-new_product', 'wc-edit_product', 'wc-delete_product') ) ) {
            $IntegrationPlatform = "wcProduct";
        }
        # For WooCommerce Order
        $orderStatuses = ( function_exists( 'wc_get_order_statuses' ) ? array_keys( wc_get_order_statuses() ) : array() );
        # also Draft and custom statuses
        if ( in_array( $_POST['DataSourceID'], array_merge( $orderStatuses, array(
            "wc-new_order",
            "wc-pending",
            "wc-processing",
            "wc-on-hold",
            "wc-completed",
            "wc-cancelled",
            "wc-refunded",
            "wc-failed"
        ) ), TRUE ) ) {
            $IntegrationPlatform = "wcOrder";
        }
        # For Contact form 7
        if ( $this->cf7_forms_and_fields()[0] and isset( $this->cf7_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "cf7";
        }
        # For ninja form
        if ( $this->ninja_forms_and_fields()[0] and isset( $this->ninja_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "ninjaForm";
        }
        # For ninja form
        if ( $this->formidable_forms_and_fields()[0] and isset( $this->formidable_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "formidableForm";
        }
        # For WP Form
        if ( $this->wpforms_forms_and_fields()[0] and isset( $this->wpforms_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "wpForm";
        }
        # For we form
        if ( $this->weforms_forms_and_fields()[0] and isset( $this->weforms_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "weForm";
        }
        # For Gravity Form
        if ( $this->gravity_forms_and_fields()[0] and isset( $this->gravity_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "gravityForm";
        }
        # For Forminator
        if ( $this->forminator_forms_and_fields()[0] and isset( $this->forminator_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "forminatorForm";
        }
        # For  fluent form
        if ( $this->fluent_forms_and_fields()[0] and isset( $this->fluent_forms_and_fields()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "fluentForm";
        }
        # For Custom Post type
        if ( $this->wpgsi_allCptEvents()[0] and isset( $this->wpgsi_allCptEvents()[2][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "customPostType";
        }
        # For database
        if ( $this->database_tables_and_columns()[0] and isset( $this->database_tables_and_columns()[1][$_POST['DataSourceID']] ) ) {
            $IntegrationPlatform = "database";
        }
        # For the extra sources, see Wpgsi_Sources
        if ( empty( $IntegrationPlatform ) and is_object( $this->sources ) ) {
            $extraSources = $this->sources->wpgsi_sources();
            if ( isset( $extraSources[3][$_POST['DataSourceID']] ) ) {
                $IntegrationPlatform = $extraSources[3][$_POST['DataSourceID']];
            }
        }
        # check the integration platform
        if ( empty( $IntegrationPlatform ) ) {
            $errorStatus = FALSE;
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "523",
                "ERROR: There is no Integration Platform. DataSourceID is : " . sanitize_text_field( $_POST['DataSourceID'] )
            );
            wp_redirect( admin_url( $formPage . '&rms=fail_empty_IntegrationPlatform' ) );
            exit;
        }
        # Cells and titles keep every character (<, & and % are normal text in a sheet); escape them when showing them.
        # $_POST arrives with extra backslashes, so take those off first
        $cells = function ( $key ) {
            $list = array();
            foreach ( ( (isset( $_POST[$key] ) and is_array( $_POST[$key] )) ? wp_unslash( $_POST[$key] ) : array() ) as $column => $value ) {
                if ( preg_match( '/^[A-Z]{1,3}$/', (string) $column ) ) {
                    $list[$column] = Wpgsi_Rules::clean_cell( wp_check_invalid_utf8( (string) (( is_scalar( $value ) ? $value : '' )) ) );
                }
            }
            return $list;
        };
        $ColumnTitle = $cells( 'ColumnTitle' );
        $Relation = $cells( 'Relation' );
        # The chosen event and sheet
        $settings = array(
            "DataSource"    => sanitize_text_field( wp_unslash( $_POST['DataSource'] ) ),
            "DataSourceID"  => sanitize_text_field( wp_unslash( $_POST['DataSourceID'] ) ),
            "Worksheet"     => Wpgsi_Rules::clean_cell( wp_unslash( $_POST['Worksheet'] ) ),
            "WorksheetID"   => sanitize_text_field( wp_unslash( $_POST['WorksheetID'] ) ),
            "Spreadsheet"   => Wpgsi_Rules::clean_cell( wp_unslash( $_POST['Spreadsheet'] ) ),
            "SpreadsheetID" => sanitize_text_field( wp_unslash( $_POST['SpreadsheetID'] ) ),
        );
        $customPost = array(
            'post_type'    => 'wpgsiIntegration',
            'post_title'   => sanitize_text_field( wp_unslash( $_POST['IntegrationTitle'] ) ),
            'post_status'  => 'publish',
            'post_content' => Wpgsi_Rules::to_json( array($ColumnTitle, $Relation) ),
            'post_excerpt' => Wpgsi_Rules::to_json( $settings ),
            'meta_input'   => array_merge( $settings, array(
                'IntegrationPlatform' => $IntegrationPlatform,
                'ColumnTitle'         => Wpgsi_Rules::to_json( $ColumnTitle ),
                'Relation'            => Wpgsi_Rules::to_json( $Relation ),
            ) ),
        );
        # empty post ID  holder
        $post_id = '';
        # Save new integration. wp_slash() because WordPress takes one level of backslashes off again
        if ( $_POST['status'] == "new_Integration" and $errorStatus ) {
            $post_id = wp_insert_post( wp_slash( $customPost ) );
        }
        # Save edited Integration
        if ( $_POST['status'] == "edit_Integration" and !empty( $_POST['ID'] ) and $errorStatus ) {
            $customPost['ID'] = absint( $_POST['ID'] );
            # the same value the post type check used
            # An edit stays on or off, like it was
            $customPost['post_status'] = ( get_post_status( $customPost['ID'] ) === 'pending' ? 'pending' : 'publish' );
            $post_id = wp_update_post( wp_slash( $customPost ) );
        }
        # if There is a Post Id , That Means Post is success fully saved
        if ( $post_id and $errorStatus ) {
            # inserting on log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: Integration saved."
            );
            $this->common->wpgsi_refresh_integrations();
            # Redirecting
            wp_redirect( admin_url( '/admin.php?page=wpgsi&rms=success' ) );
            // Redirect User With SUCCESS Note is not With ERROR Note
            exit;
        } else {
            # Inserting on log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "524",
                "ERROR: Integration didn't saved. Integration insert fail. "
            );
            # redirecting
            wp_redirect( admin_url( $formPage . '&rms=fail_insert' ) );
            exit;
        }
    }

    /**
     * Get getIntegration Data from Database  by there id
     * @since    	1.0.0
     * @param     	int    		Integration id      .
     * @return 	   	array 		Integrations details  .
     */
    public function wpgsi_getIntegration( $IntegrationID = '' ) {
        # Check IntegrationID is empty or not
        if ( empty( $IntegrationID ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "525",
                "ERROR: IntegrationID id is Empty."
            );
            // Check Data is Any returns or Not
            return array(FALSE, "ERROR: IntegrationID id is Empty.");
        }
        # Check IntegrationID is numeric or not
        if ( !is_numeric( $IntegrationID ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "526",
                "ERROR: IntegrationID id is not numeric."
            );
            // Check Data is Any returns or Not
            return array(FALSE, "ERROR: IntegrationID id is not numeric.");
        }
        # getting the integration
        $post_data = get_post( $IntegrationID );
        // Check There is a Data in the Database !
        if ( empty( $post_data ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "527",
                "ERROR: Nothing in the Database on this ID or Empty Data or ID is Wrong !"
            );
            // Check Data is Any returns or Not
            return array(FALSE, "Nothing in the Database on this ID or Empty Data or ID is Wrong !");
        }
        $data = json_decode( $post_data->post_excerpt, TRUE );
        // Getting Data from WP server
        $return_array = array();
        $return_array['IntegrationTitle'] = sanitize_text_field( $post_data->post_title );
        $return_array['DataSource'] = sanitize_text_field( $data['DataSource'] );
        $return_array['DataSourceID'] = sanitize_text_field( $data['DataSourceID'] );
        $return_array['Worksheet'] = sanitize_text_field( $data['Worksheet'] );
        $return_array['WorksheetID'] = sanitize_text_field( $data['WorksheetID'] );
        $return_array['Spreadsheet'] = sanitize_text_field( $data['Spreadsheet'] );
        $return_array['SpreadsheetID'] = sanitize_text_field( $data['SpreadsheetID'] );
        $post_content = json_decode( $post_data->post_content, TRUE );
        $return_array['WorksheetColumnsTitle'] = $post_content[0];
        $return_array['Relations'] = $post_content[1];
        $return_array['Status'] = $post_data->post_status;
        return array(TRUE, $return_array);
    }

    /**
     * AJAX: the list of spreadsheets, asked from Google again ("Refresh list" after sharing a new spreadsheet).
     * The page stays open, so nothing the user typed is lost.
     * @since    	3.9.0
     */
    public function wpgsi_spreadsheetList() {
        $nonce = ( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '' );
        $action = ( wp_verify_nonce( $nonce, 'wpgsi_show_nonce' ) ? 'wpgsi_show_nonce' : 'wpgsiProNonce' );
        $this->common->wpgsi_verify_request( $action, array(
            'nonce_field' => 'nonce',
            'ajax'        => TRUE,
        ) );
        $spreadsheets = $this->googleSheet->wpgsi_spreadsheetsAndWorksheets( TRUE );
        wp_send_json( ( (isset( $spreadsheets[0] ) and $spreadsheets[0]) ? $spreadsheets : array(FALSE, __( 'Could not load your spreadsheets from Google. Check the internet connection and the health check on the Settings page.', 'wpgsi' )) ) );
    }

    /**
     * AJAX: the tabs of one spreadsheet, for spreadsheets whose tabs did not come with the list (big accounts).
     * Used by the integration form and by the sheet table form, each with its own nonce.
     * @since    	3.9.0
     */
    public function wpgsi_worksheetList() {
        $nonce = ( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '' );
        $action = ( wp_verify_nonce( $nonce, 'wpgsi_show_nonce' ) ? 'wpgsi_show_nonce' : 'wpgsiProNonce' );
        $this->common->wpgsi_verify_request( $action, array(
            'nonce_field' => 'nonce',
            'ajax'        => TRUE,
        ) );
        $spreadsheetID = ( isset( $_POST['SpreadsheetID'] ) ? sanitize_text_field( wp_unslash( $_POST['SpreadsheetID'] ) ) : '' );
        $worksheets = $this->googleSheet->wpgsi_worksheets( $spreadsheetID );
        wp_send_json( ( $worksheets[0] ? $worksheets : array(FALSE, __( 'Could not read the tabs of this spreadsheet.', 'wpgsi' )) ) );
    }

    /**
     * AJAX events  function for New integration and edit integration , This will supply worksheet column titles
     * @since    	1.0.0
     * @param     	string    	$SpreadsheetID       The name of this plugin.
     * @param      	string    	$Worksheet    The version of this plugin.
     * @return 	   	string 		This will return json string ,of column titles .
     */
    public function wpgsi_WorksheetColumnsTitle() {
        # Capability + nonce
        $this->common->wpgsi_verify_request( 'wpgsiProNonce', array(
            'nonce_field' => 'nonce',
            'ajax'        => TRUE,
        ) );
        # Checking  Worksheet is set or not
        if ( !isset( $_POST['Worksheet'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "529",
                "ERROR : Worksheet is not set."
            );
            json_encode( array(
                "status"  => FALSE,
                "message" => "ERROR: Worksheet is not set.",
            ), TRUE );
            exit;
        }
        # Checking  SpreadsheetID is set or not
        if ( !isset( $_POST['SpreadsheetID'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "530",
                "ERROR : SpreadsheetID is not set."
            );
            json_encode( array(
                "status"  => FALSE,
                "message" => "ERROR: SpreadsheetID is not set.",
            ), TRUE );
            exit;
        }
        # Checking  Worksheet is empty or not
        if ( empty( $_POST['Worksheet'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "531",
                "ERROR : Worksheet is empty !"
            );
            json_encode( array(
                "status"  => FALSE,
                "message" => "ERROR: Worksheet is empty !",
            ), TRUE );
        }
        # Checking  SpreadsheetID is empty or not
        if ( empty( $_POST['SpreadsheetID'] ) ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "532",
                "ERROR : SpreadsheetID is empty !"
            );
            json_encode( array(
                "status"  => FALSE,
                "message" => "ERROR: SpreadsheetID is empty !",
            ), TRUE );
        }
        $WorksheetName = Wpgsi_Rules::clean_cell( wp_unslash( $_POST['Worksheet'] ) );
        $SpreadsheetID = sanitize_text_field( $_POST['SpreadsheetID'] );
        $google_token = get_option( 'wpgsi_google_token', FALSE );
        $columnTitle = $this->googleSheet->wpgsi_columnTitle( $WorksheetName, $SpreadsheetID, $google_token );
        # Printing, not returning
        echo json_encode( $columnTitle );
        exit;
    }

    /**
     * Using custom hook sending data to Google spreadsheet 
     * @since    1.0.0
     * @param    string    	$plugin_name    The name of this plugin.
     * @param    string    	$version    	The version of this plugin.
     * @return 	 array 		$columns 		Array of all the list table columns.
     */
    public function wpgsi_SendToGS(
        $Evt_DataSource,
        $Evt_DataSourceID,
        $data_array,
        $id
    ) {
        # No more fsockopen() connection test on every event (since 3.9.0): rows go to the queue,
        # and a failed send (no internet, Google down) is retried later.
        # getting all integration.
        $integrations = get_posts( array(
            'post_type'      => 'wpgsiIntegration',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ) );
        # Looping the integrations
        foreach ( $integrations as $integration ) {
            # Backfill sends only to the integration being backfilled
            if ( $this->backfillIntegrationID and $integration->ID != $this->backfillIntegrationID ) {
                continue;
            }
            # The change comes from the sheet of this integration
            if ( isset( $this->syncingIntegrations[$integration->ID] ) ) {
                continue;
            }
            #
            $post_content = json_decode( $integration->post_content, TRUE );
            $post_excerpt = json_decode( $integration->post_excerpt, TRUE );
            if ( !is_array( $post_content ) or !is_array( $post_excerpt ) or !isset( $post_content[1], $post_excerpt["DataSourceID"] ) ) {
                continue;
            }
            # Only integrations of this event (backfill already picked its integration)
            if ( !$this->backfillIntegrationID and $Evt_DataSourceID != $post_excerpt["DataSourceID"] ) {
                continue;
            }
            # Integration options: conditions, formats, routing, update existing row (Professional)
            $options = $this->wpgsi_integration_options( $integration->ID );
            # Conditions
            if ( !Wpgsi_Rules::check_conditions( $data_array, $options ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "537",
                    "SKIPPED: conditions not met for Integration " . $integration->ID . ".",
                    array(
                        "integration_id" => $integration->ID,
                    )
                );
                continue;
            }
            # Build the row from the column relations
            $dataWithRelationKey = Wpgsi_Rules::build_row(
                $post_content[1],
                $data_array,
                $options['formats'],
                $this->wpgsi_field_formats_enabled()
            );
            # dualSubmission Prevention
            # Atomically claim this exact row for this integration BEFORE sending. Only one request can win the claim,
            # even when two requests arrive at the same moment, so the same row is never sent twice inside the window.
            $duplicateWindow = (int) apply_filters( 'wpgsi_duplicate_window', 60, $integration->ID );
            if ( !$this->wpgsi_claim_send( $integration->ID, $dataWithRelationKey, $duplicateWindow ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "535",
                    "SKIPPED: the same row was already sent by Integration " . $integration->ID . " less than " . $duplicateWindow . " seconds ago. " . json_encode( $dataWithRelationKey ),
                    array(
                        "integration_id" => $integration->ID,
                    )
                );
                continue;
            }
            # Queue the row; it is sent right after this request finishes, and retried if Google fails.
            # The claim is kept even on failure: a timeout can still mean Google appended the row, so releasing it could cause a duplicate.
            if ( Wpgsi_Store::enqueue(
                $integration->ID,
                $dataWithRelationKey,
                $data_array,
                $id
            ) ) {
                $this->queueDirty = TRUE;
            } else {
                # Queue table not available: send now, like before 3.9.0
                $ret = $this->wpgsi_deliver_row(
                    $integration->ID,
                    $post_excerpt,
                    $post_content[0],
                    $dataWithRelationKey,
                    $data_array,
                    $options
                );
                $this->wpgsi_record_result( $integration->ID, $ret, $dataWithRelationKey );
                if ( $ret[0] ) {
                    $this->wpgsi_mark_synced( $integration->ID, $id );
                }
            }
        }
    }

    /**
     * shutdown: send what this request queued. On PHP-FPM the visitor's page is finished first,
     * so they don't wait for Google.
     * @since      3.9.0
     */
    public function wpgsi_queue_shutdown() {
        if ( !$this->queueDirty ) {
            return;
        }
        $this->queueDirty = FALSE;
        if ( function_exists( 'fastcgi_finish_request' ) ) {
            fastcgi_finish_request();
        }
        $this->wpgsi_queue_run( 10 );
    }

    /**
     * WP-Cron (every minute): send queued rows that are due, including retries.
     * @since      3.9.0
     */
    public function wpgsi_queue_cron() {
        Wpgsi_Store::maybe_install();
        if ( Wpgsi_Store::has_due() ) {
            $this->wpgsi_queue_run( 25 );
        }
        if ( mt_rand( 1, 30 ) === 1 ) {
            Wpgsi_Store::cleanup_queue();
        }
    }

    /**
     * Every-minute schedule for the queue cron.
     * @since      3.9.0
     */
    public function wpgsi_queue_cron_schedule( $schedules ) {
        $schedules['wpgsi_every_minute'] = array(
            'interval' => 60,
            'display'  => __( 'Every minute (Spreadsheet Integration queue)', 'wpgsi' ),
        );
        return $schedules;
    }

    /**
     * Makes sure the queue cron is scheduled.
     * @since      3.9.0
     */
    public function wpgsi_queue_schedule() {
        if ( function_exists( 'wp_next_scheduled' ) and !wp_next_scheduled( 'wpgsi_queue_cron' ) ) {
            wp_schedule_event( time() + 60, 'wpgsi_every_minute', 'wpgsi_queue_cron' );
        }
    }

    /**
     * Sends due queued rows. Each item is claimed first, so two workers never send the same row.
     * @since      3.9.0
     * @param      int    $limit    Max rows in this run.
     * @return     int    Rows processed.
     */
    public function wpgsi_queue_run( $limit = 10 ) {
        $items = Wpgsi_Store::claim_due( $limit );
        foreach ( $items as $item ) {
            $integration = $this->wpgsi_integration_post( $item->integration_id );
            $content = ( $integration ? json_decode( $integration->post_content, TRUE ) : NULL );
            $excerpt = ( $integration ? json_decode( $integration->post_excerpt, TRUE ) : NULL );
            $row = json_decode( $item->row_data, TRUE );
            $data = json_decode( (string) $item->event_data, TRUE );
            if ( !$integration or !is_array( $content ) or !is_array( $excerpt ) or !is_array( $row ) ) {
                # Integration deleted or damaged: nothing to retry
                $item->attempts = 99;
                Wpgsi_Store::finish( $item, FALSE, 'Integration deleted or damaged.' );
                continue;
            }
            $options = $this->wpgsi_integration_options( $integration->ID );
            $ret = $this->wpgsi_deliver_row(
                $integration->ID,
                $excerpt,
                ( isset( $content[0] ) ? $content[0] : array() ),
                $row,
                ( is_array( $data ) ? $data : array() ),
                $options
            );
            $status = Wpgsi_Store::finish( $item, $ret[0], ( $ret[0] ? '' : $ret[1] ) );
            if ( $ret[0] or $status === 'failed' ) {
                # Success, or the last try failed (logged with the row so it can be retried from the log)
                $this->wpgsi_record_result( $integration->ID, $ret, $row );
            } else {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "538",
                    "ERROR: sending for Integration " . $integration->ID . " failed, will retry (try " . ((int) $item->attempts + 1) . "). " . $ret[1],
                    array(
                        "integration_id" => $integration->ID,
                    )
                );
                update_post_meta( $integration->ID, 'wpgsi_last_result', array(
                    'ok'      => 0,
                    'time'    => current_time( 'mysql' ),
                    'message' => $ret[1] . ' ' . __( '(will retry)', 'wpgsi' ),
                    'code'    => ( isset( $ret[2] ) ? (int) $ret[2] : 0 ),
                ) );
            }
            if ( $ret[0] ) {
                $this->wpgsi_mark_synced( $integration->ID, $item->object_id );
                # The automatic update must not see this row as a change made in the sheet
                if ( $this->sync ) {
                    $this->sync->wpgsi_row_sent( $excerpt, $item->object_id );
                }
            }
        }
        return count( $items );
    }

    /**
     * Two-way sync bookkeeping (Professional): remembers when a WordPress item was last synced with the sheet.
     * Used by the conflict check when the sheet updates WordPress.
     * @since      3.9.0
     */
    public function wpgsi_mark_synced( $integrationID, $objectID ) {
        $objectID = absint( $objectID );
        if ( !$objectID ) {
            return;
        }
    }

    /**
     * Atomically claims the right to send one row to one integration (duplicate-send prevention).
     * See Wpgsi_Rules::claim_send().
     * @since      3.8.5
     * @return     bool     TRUE if this request may send the row, FALSE if it is a duplicate.
     */
    private function wpgsi_claim_send( $integrationID, $row, $window = 60 ) {
        global $wpdb;
        return Wpgsi_Rules::claim_send(
            $wpdb,
            $integrationID,
            $row,
            $window,
            time()
        );
    }

    /**
     * {{field|format}} formats inside a cell are Professional. The free version sends the plain field value.
     * @since      3.9.0
     * @return     bool
     */
    public function wpgsi_field_formats_enabled() {
        $enabled = FALSE;
        return $enabled;
    }

    /**
     * Options of one integration (Professional), defaults otherwise.
     * @since      3.9.0
     * @param      int      $integrationID
     * @return     array
     */
    public function wpgsi_integration_options( $integrationID ) {
        $options = Wpgsi_Rules::default_options();
        return $options;
    }

    /**
     * Sends one built row to Google Sheets: picks the worksheet (routing), then updates the matching row or appends.
     * @since      3.9.0
     * @param      int      $integrationID
     * @param      array    $excerpt         Integration settings (SpreadsheetID, WorksheetID, Worksheet ...).
     * @param      array    $columnTitles    Column letter => title, used as header for new tabs.
     * @param      array    $row             Column letter => value.
     * @param      array    $data            Event data (for routing by field).
     * @param      array    $options         Integration options.
     * @param      bool     $again           TRUE for the second try after the tab was renamed.
     * @return     array    array(bool, message, http code, worksheet name)
     */
    public function wpgsi_deliver_row(
        $integrationID,
        $excerpt,
        $columnTitles,
        $row,
        $data,
        $options,
        $again = FALSE
    ) {
        $spreadsheetID = ( isset( $excerpt["SpreadsheetID"] ) ? $excerpt["SpreadsheetID"] : '' );
        $worksheetID = ( isset( $excerpt["WorksheetID"] ) ? $excerpt["WorksheetID"] : '' );
        # Current worksheet name (the tab may have been renamed since the integration was saved)
        $worksheets = $this->googleSheet->wpgsi_worksheets( $spreadsheetID );
        if ( $worksheets[0] and !isset( $worksheets[1][$worksheetID] ) ) {
            # The cached list may be old: ask Google once more
            $worksheets = $this->googleSheet->wpgsi_worksheets( $spreadsheetID, TRUE );
        }
        if ( $worksheets[0] and isset( $worksheets[1][$worksheetID] ) ) {
            $baseName = $worksheets[1][$worksheetID];
        } elseif ( !$worksheets[0] ) {
            $code = 0;
            $decoded = json_decode( $worksheets[1], TRUE );
            if ( isset( $decoded['response']['code'] ) ) {
                $code = (int) $decoded['response']['code'];
            }
            return array(
                FALSE,
                "ERROR: " . $this->googleSheet->wpgsi_error_text( $code, NULL ),
                $code,
                ''
            );
        } else {
            return array(
                FALSE,
                "ERROR: the selected worksheet no longer exists in this spreadsheet. Edit the integration and select it again.",
                404,
                ''
            );
        }
        # Routing: monthly tab or tab named by a field value
        $target = Wpgsi_Rules::worksheet_name(
            $baseName,
            $options,
            $data,
            current_time( 'timestamp' )
        );
        if ( $target !== $baseName ) {
            $ensured = $this->googleSheet->wpgsi_ensure_worksheet( $spreadsheetID, $target, ( is_array( $columnTitles ) ? array_values( $columnTitles ) : array() ) );
            if ( !$ensured[0] ) {
                return array(
                    FALSE,
                    $ensured[1],
                    ( isset( $ensured[2] ) ? $ensured[2] : 0 ),
                    $target
                );
            }
        }
        # Update existing row: match on the key column, update it when found
        if ( !empty( $options['upsertKey'] ) and isset( $row[$options['upsertKey']] ) and trim( $row[$options['upsertKey']] ) !== '' ) {
            # The apostrophe that keeps a value as text is not part of what the sheet shows (Wpgsi_Rules::safe_cell)
            $found = $this->googleSheet->wpgsi_find_row(
                $spreadsheetID,
                $target,
                $options['upsertKey'],
                preg_replace( "/^'/", '', $row[$options['upsertKey']] )
            );
            if ( !$found[0] ) {
                if ( !$again and $this->wpgsi_tab_renamed(
                    $spreadsheetID,
                    $worksheetID,
                    $baseName,
                    $found
                ) ) {
                    return $this->wpgsi_deliver_row(
                        $integrationID,
                        $excerpt,
                        $columnTitles,
                        $row,
                        $data,
                        $options,
                        TRUE
                    );
                }
                # Lookup failed: don't append, it could create a duplicate of an existing row
                return array(
                    FALSE,
                    $found[1],
                    ( isset( $found[2] ) ? $found[2] : 0 ),
                    $target
                );
            }
            if ( $found[1] > 0 ) {
                $updated = $this->googleSheet->wpgsi_update_row(
                    $spreadsheetID,
                    $target,
                    $found[1],
                    $row
                );
                $updated[3] = $target;
                return $updated;
            }
        }
        # Append a new row
        $appended = $this->googleSheet->wpgsi_append_values( $spreadsheetID, $target, $row );
        if ( !$appended[0] and !$again and $this->wpgsi_tab_renamed(
            $spreadsheetID,
            $worksheetID,
            $baseName,
            $appended
        ) ) {
            return $this->wpgsi_deliver_row(
                $integrationID,
                $excerpt,
                $columnTitles,
                $row,
                $data,
                $options,
                TRUE
            );
        }
        $appended[3] = $target;
        return $appended;
    }

    /**
     * Was the tab renamed after the list of tabs was cached? Google answers 400 to the old name, and nothing was written then,
     * so the row can safely be sent once more. Reads the list again.
     * @since      3.10.0
     * @param      array    $ret      Failed answer: array(FALSE, message, http code).
     * @return     bool
     */
    private function wpgsi_tab_renamed(
        $spreadsheetID,
        $worksheetID,
        $oldName,
        $ret
    ) {
        if ( !isset( $ret[2] ) or (int) $ret[2] !== 400 ) {
            return FALSE;
        }
        $worksheets = $this->googleSheet->wpgsi_worksheets( $spreadsheetID, TRUE );
        return $worksheets[0] and isset( $worksheets[1][$worksheetID] ) and $worksheets[1][$worksheetID] !== $oldName;
    }

    /**
     * Logs a send result and keeps the last result on the integration (shown in the health check).
     * Failed rows are logged with the row, so they can be retried from the log page.
     * @since      3.9.0
     */
    public function wpgsi_record_result( $integrationID, $ret, $row ) {
        if ( $ret[0] ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "200",
                "SUCCESS: Integration " . $integrationID . " sent to '" . (( isset( $ret[3] ) ? $ret[3] : '' )) . "'. " . json_encode( $row ),
                array(
                    "integration_id" => $integrationID,
                )
            );
        } else {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "536",
                "ERROR: on sending data for Integration " . $integrationID . ". " . $ret[1],
                array(
                    "integration_id" => $integrationID,
                    "row"            => $row,
                )
            );
        }
        update_post_meta( $integrationID, 'wpgsi_last_result', array(
            'ok'      => ( $ret[0] ? 1 : 0 ),
            'time'    => current_time( 'mysql' ),
            'message' => ( $ret[0] ? '' : (string) $ret[1] ),
            'code'    => ( isset( $ret[2] ) ? (int) $ret[2] : 0 ),
        ) );
    }

    /**
     * The integration post when it exists and is a wpgsiIntegration, else FALSE.
     * @since      3.9.0
     */
    private function wpgsi_integration_post( $id ) {
        $post = get_post( absint( $id ) );
        # WordPress stores post types in lowercase (wpgsiintegration)
        return ( ($post and Wpgsi_Rules::post_type_is( $post->post_type, 'wpgsiIntegration' )) ? $post : FALSE );
    }

    /**
     * Admin capability check used by the new handlers (same as the rest of the plugin).
     * @since      3.9.0
     */
    private function wpgsi_user_can_manage() {
        return function_exists( 'current_user_can' ) and current_user_can( 'administrator' ) and current_user_can( 'publish_posts' ) and current_user_can( 'edit_posts' ) and current_user_can( 'edit_others_posts' );
    }

    /**
     * AJAX: "Send test row". Sends sample data through the integration (routing, formats, update row),
     * skipping conditions and duplicate prevention, and reports what Google said.
     * @since      3.9.0
     */
    public function wpgsi_sendTestRow() {
        $id = ( isset( $_POST['integrationID'] ) ? absint( $_POST['integrationID'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_ajax_nonce', array(
            'nonce_field' => 'wpgsi_nonce',
            'post_type'   => 'wpgsiIntegration',
            'id'          => $id,
            'ajax'        => TRUE,
        ) );
        $integration = $this->wpgsi_integration_post( $id );
        $content = json_decode( $integration->post_content, TRUE );
        $excerpt = json_decode( $integration->post_excerpt, TRUE );
        if ( !is_array( $content ) or !is_array( $excerpt ) or !isset( $content[1] ) ) {
            wp_send_json( array(FALSE, __( 'This integration is damaged. Open it, check the settings and save it again.', 'wpgsi' )) );
        }
        $options = $this->wpgsi_integration_options( $integration->ID );
        $data = Wpgsi_Rules::sample_data( $content[1] );
        $row = Wpgsi_Rules::build_row(
            $content[1],
            $data,
            $options['formats'],
            $this->wpgsi_field_formats_enabled()
        );
        $ret = $this->wpgsi_deliver_row(
            $integration->ID,
            $excerpt,
            $content[0],
            $row,
            $data,
            $options
        );
        $this->wpgsi_record_result( $integration->ID, $ret, $row );
        if ( $ret[0] ) {
            wp_send_json( array(TRUE, sprintf( __( 'Test row sent to "%s". Check your Google Sheet.', 'wpgsi' ), ( isset( $ret[3] ) ? $ret[3] : '' ) )) );
        }
        $message = $ret[1];
        if ( isset( $ret[2] ) and in_array( (int) $ret[2], array(403, 404), TRUE ) ) {
            $email = $this->googleSheet->wpgsi_service_account_email();
            if ( $email ) {
                $message .= "\n\n" . sprintf( __( 'Share the spreadsheet (as Editor) with: %s', 'wpgsi' ), $email );
            }
        }
        wp_send_json( array(FALSE, $message) );
    }

    /**
     * admin-post: duplicate an integration (title + " (copy)", disabled until you enable it).
     * @since      3.9.0
     */
    public function wpgsi_duplicate_integration() {
        $id = ( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_duplicate_' . $id, array(
            'post_type' => 'wpgsiIntegration',
            'id'        => $id,
        ) );
        $integration = $this->wpgsi_integration_post( $id );
        $newID = wp_insert_post( wp_slash( array(
            'post_title'   => $integration->post_title . ' ' . __( '(copy)', 'wpgsi' ),
            'post_content' => $integration->post_content,
            'post_excerpt' => $integration->post_excerpt,
            'post_status'  => 'pending',
            'post_type'    => 'wpgsiIntegration',
        ) ) );
        if ( !$newID or is_wp_error( $newID ) ) {
            wp_redirect( admin_url( 'admin.php?page=wpgsi&rms=fail_insert' ) );
            exit;
        }
        # Copy the integration meta, but not the last result
        foreach ( array(
            'IntegrationPlatform',
            'ColumnTitle',
            'Relation',
            'DataSource',
            'DataSourceID',
            'Worksheet',
            'WorksheetID',
            'Spreadsheet',
            'SpreadsheetID',
            'wpgsi_options'
        ) as $key ) {
            $value = get_post_meta( $integration->ID, $key, TRUE );
            if ( $value !== '' ) {
                update_post_meta( $newID, $key, wp_slash( $value ) );
            }
        }
        $this->common->wpgsi_refresh_integrations();
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "200",
            "SUCCESS: Integration " . $integration->ID . " duplicated as " . $newID . ".",
            array(
                "integration_id" => $newID,
            )
        );
        wp_redirect( admin_url( 'admin.php?page=wpgsi&action=edit&id=' . $newID . '&rms=duplicated' ) );
        exit;
    }

    /**
     * admin-post: retry a failed row from the log page. Skips conditions and duplicate prevention.
     * @since      3.9.0
     */
    public function wpgsi_retry_log() {
        $logID = ( isset( $_GET['log'] ) ? absint( $_GET['log'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_retry_' . $logID );
        $log = Wpgsi_Store::get_log( $logID );
        $context = ( $log ? $log->context : NULL );
        $back = admin_url( 'admin.php?page=wpgsi-settings&action=log' );
        if ( !is_array( $context ) or empty( $context['integration_id'] ) or !isset( $context['row'] ) or !is_array( $context['row'] ) ) {
            wp_redirect( add_query_arg( 'retry', 'invalid', $back ) );
            exit;
        }
        $integration = $this->wpgsi_integration_post( $context['integration_id'] );
        if ( !$integration ) {
            wp_redirect( add_query_arg( 'retry', 'missing', $back ) );
            exit;
        }
        $content = json_decode( $integration->post_content, TRUE );
        $excerpt = json_decode( $integration->post_excerpt, TRUE );
        $options = $this->wpgsi_integration_options( $integration->ID );
        $ret = $this->wpgsi_deliver_row(
            $integration->ID,
            (array) $excerpt,
            ( isset( $content[0] ) ? $content[0] : array() ),
            $context['row'],
            array(),
            $options
        );
        $this->wpgsi_record_result( $integration->ID, $ret, $context['row'] );
        wp_redirect( add_query_arg( 'retry', ( $ret[0] ? 'success' : 'fail' ), $back ) );
        exit;
    }

    /**
     * Backfill page: send past users, posts, products, orders or comments to the sheet. Professional only.
     * @since      3.9.0
     */
    public function wpgsi_backfill_view( $id = '' ) {
        $integration = $this->wpgsi_integration_post( $id );
        if ( !$integration ) {
            echo "<div class='wrap'><h3>" . esc_html__( 'Integration not found.', 'wpgsi' ) . "</h3></div>";
            return;
        }
        $platform = get_post_meta( $integration->ID, 'IntegrationPlatform', TRUE );
        $supported = in_array( $platform, array(
            'wpUser',
            'wpPost',
            'customPostType',
            'wpComment',
            'wcProduct',
            'wcOrder'
        ), TRUE );
        $nonce = wp_create_nonce( 'wpgsi_backfill_' . $integration->ID );
        echo "<div class='wrap'>";
        echo "<h1 class='wp-heading-inline'>" . esc_html__( 'Send past data', 'wpgsi' ) . "</h1> ";
        echo "<a class='page-title-action' href='" . esc_url( admin_url( 'admin.php?page=wpgsi' ) ) . "'>&larr; " . esc_html__( 'All integrations', 'wpgsi' ) . "</a>";
        echo "<hr class='wp-header-end'>";
        /* translators: %s: name of the integration */
        echo "<p>" . esc_html( sprintf( __( 'For the integration "%s".', 'wpgsi' ), $integration->post_title ) ) . "</p>";
        if ( !$supported ) {
            echo "<div class='notice notice-warning inline'><p>" . esc_html__( 'Sending past data works for WordPress users, posts, pages, custom post types, comments and WooCommerce products and orders. Form plugins don\'t keep past entries in a way this plugin can read.', 'wpgsi' ) . "</p></div>";
        } else {
            echo "<p>" . esc_html__( 'Sends existing items created in the date range below, through this integration (conditions, formats and update row apply). Items already sent in the last minute are skipped.', 'wpgsi' ) . "</p>";
            echo "<table class='form-table' role='presentation'><tbody>";
            echo "<tr><th scope='row'><label for='wpgsiBackfillFrom'>" . esc_html__( 'From', 'wpgsi' ) . "</label></th><td><input type='date' id='wpgsiBackfillFrom' value='" . esc_attr( date( 'Y-m-d', strtotime( '-30 days', current_time( 'timestamp' ) ) ) ) . "'></td></tr>";
            echo "<tr><th scope='row'><label for='wpgsiBackfillTo'>" . esc_html__( 'To', 'wpgsi' ) . "</label></th><td><input type='date' id='wpgsiBackfillTo' value='" . esc_attr( current_time( 'Y-m-d' ) ) . "'></td></tr>";
            echo "</tbody></table>";
            echo "<p><button type='button' class='button button-primary' id='wpgsiBackfillStart'>" . esc_html__( 'Count items', 'wpgsi' ) . "</button> <span id='wpgsiBackfillStatus' role='status'></span></p>";
            echo "<p class='description'>" . esc_html__( 'This first counts the items. Nothing is sent until you say yes.', 'wpgsi' ) . "</p>";
            ?>
				<script>
					document.getElementById('wpgsiBackfillStart').addEventListener('click', function(){
						var button = this, status = document.getElementById('wpgsiBackfillStatus');
						// Read once, so the count and the sending use the same dates
						var from = document.getElementById('wpgsiBackfillFrom').value, to = document.getElementById('wpgsiBackfillTo').value;
						if(from && to && from > to){
							status.innerText = '<?php 
            echo esc_js( __( 'The "From" date is after the "To" date.', 'wpgsi' ) );
            ?>';
							return;
						}
						button.disabled = true;
						function ask(offset, countOnly, next){
							var data = {
								action: 'wpgsi_backfill',
								integrationID: <?php 
            echo (int) $integration->ID;
            ?>,
								from: from,
								to: to,
								offset: offset,
								wpgsi_nonce: '<?php 
            echo esc_js( $nonce );
            ?>'
							};
							if(countOnly){ data.countOnly = '1'; }
							fetch('<?php 
            echo esc_url( admin_url( 'admin-ajax.php' ) );
            ?>', {
								method: 'post',
								headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
								body: new URLSearchParams(data).toString()
							}).then(function(r){ return r.json(); }).then(function(r){
								if(! r[0]){ status.innerText = r[1]; button.disabled = false; return; }
								next(r[1]);
							}).catch(function(){ status.innerText = '<?php 
            echo esc_js( __( 'Request failed. Try again.', 'wpgsi' ) );
            ?>'; button.disabled = false; });
						}
						function step(result){
							status.innerText = '<?php 
            echo esc_js( __( 'Processed', 'wpgsi' ) );
            ?> ' + result.next + ' / ' + result.total;
							if(result.next < result.total){ ask(result.next, false, step); return; }
							status.innerText += ' — <?php 
            echo esc_js( __( 'done. The rows are now being sent; the log shows each one.', 'wpgsi' ) );
            ?>';
							button.disabled = false;
						}
						status.innerText = '<?php 
            echo esc_js( __( 'Counting…', 'wpgsi' ) );
            ?>';
						ask(0, true, function(result){
							button.disabled = false;
							if(! result.total){
								status.innerText = '<?php 
            echo esc_js( __( 'There are no items in this date range.', 'wpgsi' ) );
            ?>';
								return;
							}
							/* translators: %s: number of items */
							if(! confirm('<?php 
            echo esc_js( __( 'Items found: %s. Send them to your Google Sheet now?', 'wpgsi' ) );
            ?>'.replace('%s', result.total))){
								status.innerText = '<?php 
            echo esc_js( __( 'Items found: %s. Nothing was sent.', 'wpgsi' ) );
            ?>'.replace('%s', result.total);
								return;
							}
							button.disabled = true;
							status.innerText = '<?php 
            echo esc_js( __( 'Starting…', 'wpgsi' ) );
            ?>';
							ask(0, false, step);
						});
					});
				</script>
				<?php 
        }
        echo "</div>";
    }

    /**
     * AJAX: one backfill batch (20 items). Professional only.
     * @since      3.9.0
     */
    public function wpgsi_backfill() {
        $id = ( isset( $_POST['integrationID'] ) ? absint( $_POST['integrationID'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_backfill_' . $id, array(
            'nonce_field' => 'wpgsi_nonce',
            'post_type'   => 'wpgsiIntegration',
            'id'          => $id,
            'ajax'        => TRUE,
        ) );
        $allowed = FALSE;
        $integration = $this->wpgsi_integration_post( $id );
        if ( !$allowed or !$integration or !is_object( $this->wpgsi_events ) ) {
            wp_send_json( array(FALSE, __( 'Sending past data is not available.', 'wpgsi' )) );
        }
        $excerpt = json_decode( $integration->post_excerpt, TRUE );
        $source = ( isset( $excerpt['DataSourceID'] ) ? $excerpt['DataSourceID'] : '' );
        $platform = get_post_meta( $integration->ID, 'IntegrationPlatform', TRUE );
        $from = ( (isset( $_POST['from'] ) and preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $_POST['from'] )) ? $_POST['from'] : '1970-01-01' );
        $to = ( (isset( $_POST['to'] ) and preg_match( '/^\\d{4}-\\d{2}-\\d{2}$/', $_POST['to'] )) ? $_POST['to'] : current_time( 'Y-m-d' ) );
        $offset = ( isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0 );
        $batch = 20;
        $dates = array(array(
            'after'     => $from . ' 00:00:00',
            'before'    => $to . ' 23:59:59',
            'inclusive' => TRUE,
        ));
        $ids = array();
        $total = 0;
        # Find the items of this batch
        if ( $platform == 'wpUser' ) {
            $query = new WP_User_Query(array(
                'fields'      => 'ID',
                'number'      => $batch,
                'offset'      => $offset,
                'orderby'     => 'registered',
                'order'       => 'ASC',
                'date_query'  => $dates,
                'count_total' => TRUE,
            ));
            $ids = $query->get_results();
            $total = (int) $query->get_total();
        } elseif ( in_array( $platform, array('wpPost', 'customPostType', 'wcProduct'), TRUE ) ) {
            $postType = 'post';
            $status = ( ($source == 'wordpress_deletePost' or strpos( $source, 'cpt_delete_' ) === 0 or $source == 'wc-delete_product') ? 'trash' : 'publish' );
            if ( $source == 'wordpress_page' ) {
                $postType = 'page';
            } elseif ( $platform == 'wcProduct' ) {
                $postType = 'product';
            } elseif ( $platform == 'customPostType' ) {
                $postType = preg_replace( '/^cpt_(new|update|delete)_/', '', $source );
            }
            $query = new WP_Query(array(
                'post_type'      => $postType,
                'post_status'    => $status,
                'fields'         => 'ids',
                'posts_per_page' => $batch,
                'offset'         => $offset,
                'orderby'        => 'date',
                'order'          => 'ASC',
                'date_query'     => $dates,
                'no_found_rows'  => FALSE,
            ));
            $ids = $query->posts;
            $total = (int) $query->found_posts;
        } elseif ( $platform == 'wpComment' ) {
            $args = array(
                'date_query' => $dates,
                'orderby'    => 'comment_date',
                'order'      => 'ASC',
            );
            $total = (int) get_comments( array_merge( $args, array(
                'count' => TRUE,
            ) ) );
            $ids = get_comments( array_merge( $args, array(
                'fields' => 'ids',
                'number' => $batch,
                'offset' => $offset,
            ) ) );
        } elseif ( $platform == 'wcOrder' and function_exists( 'wc_get_orders' ) ) {
            $status = ( $source == 'wc-new_order' ? array_keys( wc_get_order_statuses() ) : array(substr( $source, 3 )) );
            $args = array(
                'status'       => $status,
                'date_created' => $from . '...' . $to,
                'orderby'      => 'date',
                'order'        => 'ASC',
                'return'       => 'ids',
            );
            $total = count( wc_get_orders( array_merge( $args, array(
                'limit' => -1,
            ) ) ) );
            $ids = wc_get_orders( array_merge( $args, array(
                'limit'  => $batch,
                'offset' => $offset,
            ) ) );
        } else {
            wp_send_json( array(FALSE, __( 'This data source does not support sending past data.', 'wpgsi' )) );
        }
        # Only counting: the page tells how many items there are and asks before anything is sent
        if ( !empty( $_POST['countOnly'] ) ) {
            wp_send_json( array(TRUE, array(
                'sent'  => 0,
                'next'  => 0,
                'total' => $total,
            )) );
        }
        # Send them through the normal event code, to this integration only
        $this->backfillIntegrationID = $integration->ID;
        $this->wpgsi_events->wpgsi_force = TRUE;
        foreach ( $ids as $itemID ) {
            if ( $platform == 'wpUser' ) {
                $this->wpgsi_events->wpgsi_wordpress_newUser( $itemID );
            } elseif ( $platform == 'wpComment' ) {
                $comment = get_comment( $itemID, ARRAY_A );
                if ( $comment ) {
                    $this->wpgsi_events->wpgsi_wordpress_comment( $itemID, $comment['comment_approved'], $comment );
                }
            } elseif ( $platform == 'wcProduct' ) {
                $post = get_post( $itemID );
                if ( $post ) {
                    $this->wpgsi_events->wpgsi_woocommerce_product( $post->post_status, 'new', $post );
                }
            } elseif ( $platform == 'wcOrder' ) {
                $order = wc_get_order( $itemID );
                if ( $order ) {
                    $this->wpgsi_events->wpgsi_woocommerce_order_status_changed( $itemID, '', $order->get_status() );
                }
            } else {
                $post = get_post( $itemID );
                if ( $post ) {
                    $this->wpgsi_events->wpgsi_wordpress_post( $itemID, $post, TRUE );
                }
            }
        }
        $this->backfillIntegrationID = 0;
        $this->wpgsi_events->wpgsi_force = FALSE;
        # An empty batch ends the run, even if the total changed in between
        $next = ( empty( $ids ) ? $total : min( $total, $offset + count( $ids ) ) );
        wp_send_json( array(TRUE, array(
            'sent'  => count( $ids ),
            'next'  => $next,
            'total' => $total,
        )) );
    }

    /**
     * This Function will return [wordPress Pages] Meta keys.
     * @since      3.3.0
     * @return     array    This array has two vale First one is Bool and Second one is meta key array.
     */
    public function wpgsi_pages_metaKeys() {
        # Global Db object
        global $wpdb;
        # Query
        $query = "SELECT DISTINCT( {$wpdb->postmeta}.meta_key ) \r\n\t\t\t\t\tFROM {$wpdb->posts} \r\n\t\t\t\t\tLEFT JOIN {$wpdb->postmeta} \r\n\t\t\t\t\tON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id \r\n\t\t\t\t\tWHERE {$wpdb->posts}.post_type = 'page' \r\n\t\t\t\t\tAND {$wpdb->postmeta}.meta_key != '' ";
        # execute Query
        $meta_keys = $wpdb->get_col( $query );
        # return Depend on the Query result
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'ERROR: Empty! No Meta key exist of the Post type page.');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     * This Function will return [wordPress Posts] Meta keys.
     * @since      3.3.0
     * @return     array    This array has two vale First one is Bool and Second one is meta key array.
     */
    public function wpgsi_posts_metaKeys() {
        # Global Db object
        global $wpdb;
        # Query
        $query = "SELECT  DISTINCT( {$wpdb->postmeta}.meta_key ) \r\n\t\t\t\t  \tFROM {$wpdb->posts} \r\n\t\t\t\t\tLEFT JOIN {$wpdb->postmeta} \r\n\t\t\t\t\tON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id \r\n\t\t\t\t\tWHERE {$wpdb->posts}.post_type = 'post' \r\n\t\t\t\t\tAND {$wpdb->postmeta}.meta_key != '' ";
        # execute Query
        $meta_keys = $wpdb->get_col( $query );
        # return Depend on the Query result
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'ERROR: Empty! No Meta key exist of the Post.');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     * This Function will return [wordPress Users] Meta keys.
     * @since      3.3.0
     * @return     array    This array has two vale First one is Bool and Second one is meta key array.
     */
    public function wpgsi_users_metaKeys() {
        # Global Db object
        global $wpdb;
        # Query
        $query = "SELECT  DISTINCT( {$wpdb->usermeta}.meta_key ) FROM {$wpdb->usermeta} ";
        # execute Query
        $meta_keys = $wpdb->get_col( $query );
        # return Depend on the Query result
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'ERROR: Empty! No Meta key exist of users.');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     * This Function will return [wordPress Users] Meta keys.
     * @since      3.3.0
     * @return     array    This array has two vale First one is Bool and Second one is meta key array.
     */
    public function wpgsi_comments_metaKeys() {
        # Global Db object
        global $wpdb;
        # Query
        $query = "SELECT  DISTINCT( {$wpdb->commentmeta}.meta_key ) FROM {$wpdb->commentmeta} ";
        # execute Query
        $meta_keys = $wpdb->get_col( $query );
        # return Depend on the Query result
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'ERROR: Empty! No Meta key exist on comment meta.');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     * * *
     * wpgsi_wooCommerce_new_order_metaKeys, this function will come after new high performance order storage HPOS
     * this will collect all the new meta keys.
     * * *
     */
    public function wpgsi_wooCommerce_new_order_metaKeys() {
        # Global Db object.
        global $wpdb;
        #
        if ( !isset( $wpdb ) ) {
            return array(FALSE, 'ERROR: $wpdb not defined.');
        }
        # New Code Starts.
        $meta_keys = $wpdb->get_col( "SELECT DISTINCT meta_key FROM {$wpdb->prefix}wc_orders_meta" );
        # return Depend on the Query result.
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'EMPTY ! No Meta key exist of the Post type X');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     * This Function will return [WooCommerce Order] Meta keys.
     * @since      3.3.0
     * @return     array    This array has two vale First one is Bool and Second one is meta key array.
     */
    public function wpgsi_wooCommerce_order_metaKeys() {
        # Global Db object
        global $wpdb;
        # Query
        $query = "SELECT  DISTINCT( {$wpdb->postmeta}.meta_key ) \r\n\t\t\t\t\tFROM {$wpdb->posts} \r\n\t\t\t\t\tLEFT JOIN {$wpdb->postmeta} \r\n\t\t\t\t\tON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id \r\n\t\t\t\t\tWHERE {$wpdb->posts}.post_type = 'shop_order' \r\n\t\t\t\t\tAND {$wpdb->postmeta}.meta_key != '' ";
        # execute Query
        $meta_keys = $wpdb->get_col( $query );
        # return Depend on the Query result
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'ERROR: Empty! No Meta key exist of the post type WooCommerce Order.');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     * This Function will return [WooCommerce product] Meta keys.
     * @since      3.3.0
     * @return     array    This array has two vale First one is Bool and Second one is meta key array.
     */
    public function wpgsi_wooCommerce_product_metaKeys() {
        # Global Db object
        global $wpdb;
        # Query
        $query = "SELECT  DISTINCT( {$wpdb->postmeta}.meta_key ) \r\n\t\t\t\t\tFROM {$wpdb->posts} \r\n\t\t\t\t\tLEFT JOIN {$wpdb->postmeta} \r\n\t\t\t\t\tON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id \r\n\t\t\t\t\tWHERE {$wpdb->posts}.post_type = 'product' \r\n\t\t\t\t\tAND {$wpdb->postmeta}.meta_key != '' ";
        # execute Query
        $meta_keys = $wpdb->get_col( $query );
        # return Depend on the Query result
        if ( empty( $meta_keys ) ) {
            return array(FALSE, 'ERROR: Empty! No Meta key exist of the Post type WooCommerce Product.');
        } else {
            return array(TRUE, $meta_keys);
        }
    }

    /**
     *  Contact form 7,  form  fields 
     *  @since    3.1.0
     */
    public function cf7_forms_and_fields() {
        # is there CF7
        if ( !in_array( 'contact-form-7/wp-contact-form-7.php', get_option( "active_plugins" ) ) or !$this->common->wpgsi_dbTableExists( 'posts' ) ) {
            return array(FALSE, "ERROR:  Contact form 7 is Not installed or DB Table is Not Exist  ");
        }
        $cf7forms = array();
        $fieldsArray = array();
        global $wpdb;
        $cf7Forms = $wpdb->get_results( "SELECT * FROM {$wpdb->posts} INNER JOIN {$wpdb->postmeta} ON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id WHERE {$wpdb->posts}.post_type = 'wpcf7_contact_form' AND {$wpdb->postmeta}.meta_key = '_form'" );
        # Looping the Forms
        foreach ( $cf7Forms as $form ) {
            # Inserting Fields 																			# Loop the Custom Post ;
            $cf7forms["cf7_" . $form->ID] = "Contact Form 7 - " . $form->post_title;
            # Getting Fields Meta
            $formFieldsMeta = get_post_meta( $form->ID, '_form', true );
            # Replacing Quoted string
            $formFieldsMeta = preg_replace( '/"((?:""|[^"])*)"/', "", $formFieldsMeta );
            # Removing : txt
            $formFieldsMeta = preg_replace( '/\\w+:\\w+/', "", $formFieldsMeta );
            # Removing submit
            $formFieldsMeta = preg_replace( '/\\bsubmit\\b/', "", $formFieldsMeta );
            # if txt is Not empty
            if ( !empty( $formFieldsMeta ) ) {
                # Getting Only [] txt
                $bracketTxt = array();
                # Separating bracketed txt and inserting theme to  $bracketTxt array
                preg_match_all( '/\\[(.*?)\\]/', $formFieldsMeta, $bracketTxt );
                # Check is set & not empty
                if ( isset( $bracketTxt[1] ) && !empty( $bracketTxt[1] ) ) {
                    # Field Loop
                    foreach ( $bracketTxt[1] as $txt ) {
                        # Divide the TXT after every space
                        $tmpArr = explode( ' ', $txt );
                        # taking Only the second Element of every array || first one is Field type || Second One is Field key
                        $singleItem = array_slice( $tmpArr, 1, 1 );
                        # Remove Submit Empty Array || important i am removing submit
                        if ( isset( $singleItem[0] ) && !empty( $singleItem[0] ) ) {
                            $fieldsArray["cf7_" . $form->ID][$singleItem[0]] = $singleItem[0];
                        }
                    }
                }
            }
        }
        return array(TRUE, $cf7forms, $fieldsArray);
    }

    /**
     *  Ninja  form  fields 
     *  @param     int     $user_id     username
     *  @param     int     $old_user_data     username
     *  @since     1.0.0
     */
    public function ninja_forms_and_fields() {
        # if ninja form is installed
        if ( !in_array( 'ninja-forms/ninja-forms.php', get_option( "active_plugins" ) ) or !$this->common->wpgsi_dbTableExists( 'nf3_forms' ) ) {
            return array(FALSE, "ERROR:  Ninja form 7 is Not Installed ");
        }
        global $wpdb;
        $FormArray = array();
        # Empty Array for Value Holder
        $fieldsArray = array();
        $ninjaForms = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}nf3_forms", ARRAY_A );
        foreach ( $ninjaForms as $form ) {
            $FormArray["ninja_" . $form["id"]] = "Ninja - " . $form["title"];
            $ninjaFields = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}nf3_fields where parent_id = " . absint( $form["id"] ), ARRAY_A );
            foreach ( $ninjaFields as $field ) {
                $field_list = array("textbox", "textarea", "number");
                if ( in_array( $field["type"], $field_list ) ) {
                    $fieldsArray["ninja_" . $form["id"]][$field["key"]] = $field["label"];
                }
            }
        }
        return array(TRUE, $FormArray, $fieldsArray);
    }

    /**
     *  formidable form  fields 
     *  @since    1.0.0
     */
    public function formidable_forms_and_fields() {
        # check and balance
        if ( !in_array( 'formidable/formidable.php', get_option( "active_plugins" ) ) or !$this->common->wpgsi_dbTableExists( 'frm_forms' ) ) {
            return array(FALSE, "ERROR: formidable form  is Not Installed OR DB table is Not Exist");
        }
        # Global database object
        global $wpdb;
        $FormArray = array();
        # Empty Array for Value Holder
        $fieldsArray = array();
        # Empty Array for Holder
        $frmForms = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}frm_forms" );
        # Getting  Forms Database
        foreach ( $frmForms as $form ) {
            $FormArray["frm_" . $form->id] = "Formidable - " . $form->name;
            # Inserting ARRAY title
            # Getting Meta Fields || maybe i don't Know ;-D
            $fields = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}frm_fields WHERE form_id = " . absint( $form->id ) . " ORDER BY field_order" );
            # Getting  Data from Database
            foreach ( $fields as $field ) {
                # Default fields
                $field_list = array("text", "textarea", "number");
                if ( in_array( $field->type, $field_list ) ) {
                    $fieldsArray["frm_" . $form->id][$field->id] = $field->name;
                }
            }
        }
        return array(TRUE, $FormArray, $fieldsArray);
        # Inserting Data to the Main [$eventsAndTitles ] Array
    }

    /**
     *  wpforms fields 
     *  @since    1.0.0
     */
    public function wpforms_forms_and_fields() {
        # Check and Balance
        if ( !count( array_intersect( get_option( "active_plugins" ), array('wpforms-lite/wpforms.php', 'wpforms/wpforms.php') ) ) or !$this->common->wpgsi_dbTableExists( 'posts' ) ) {
            return array(FALSE, "ERROR:  wp form is Not Installed OR DB Table is Not Exist  ");
        }
        # Empty holder
        $FormArray = array();
        $fieldsArray = array();
        # Getting Data from Database
        global $wpdb;
        $wpforms = $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_type = 'wpforms'  " );
        foreach ( $wpforms as $wpform ) {
            $FormArray["wpforms_" . $wpform->ID] = "WPforms - " . $wpform->post_title;
            $post_content = json_decode( $wpform->post_content );
            foreach ( $post_content->fields as $field ) {
                # Default fields
                $field_list = array("name", "text", "textarea");
                if ( in_array( $field->type, $field_list ) ) {
                    $fieldsArray["wpforms_" . $wpform->ID][$field->id] = $field->label;
                }
            }
        }
        return array(TRUE, $FormArray, $fieldsArray);
    }

    # FIXME:
    # do it after Upload || last off all forms
    /**
     *  WE forms fields 
     *  @since    1.0.0
     */
    public function weforms_forms_and_fields() {
        # check and balance
        if ( !in_array( 'weforms/weforms.php', get_option( "active_plugins" ) ) or !$this->common->wpgsi_dbTableExists( 'posts' ) ) {
            return array(FALSE, "ERROR:  weForms  is Not Active  OR DB is not exist.");
        }
        # empty holders
        $FormArray = array();
        $fieldsArray = array();
        $fieldTypeArray = array();
        # Global database object
        global $wpdb;
        $weforms = $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_type = 'wpuf_contact_form' " );
        $weFields = $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE post_type = 'wpuf_input' " );
        # create the list
        foreach ( $weforms as $weform ) {
            if ( isset( $weform->ID, $weform->post_title ) ) {
                $FormArray["we_" . $weform->ID] = 'weForms - ' . $weform->post_title;
            }
        }
        foreach ( $weFields as $Field ) {
            foreach ( $FormArray as $weformID => $weformTitle ) {
                if ( isset( $Field->post_parent ) and $weformID == "we_" . $Field->post_parent ) {
                    $content_arr = unserialize( $Field->post_content, array(
                        'allowed_classes' => FALSE,
                    ) );
                    if ( isset( $content_arr['name'], $content_arr['label'], $content_arr['template'] ) ) {
                        $fieldsArray[$weformID][$content_arr['name']] = $content_arr['label'];
                        $fieldTypeArray[$weformID][$content_arr['name']] = $content_arr['template'];
                    }
                }
            }
        }
        #
        return array(
            TRUE,
            $FormArray,
            $fieldsArray,
            $fieldTypeArray
        );
    }

    /**
     * 	Under Construction 
     *  gravity forms fields 
     *  @since    1.0.0
     */
    public function gravity_forms_and_fields() {
        # check to see active
        if ( !in_array( 'gravityforms/gravityforms.php', get_option( "active_plugins" ) ) ) {
            return array(FALSE, "ERROR:  gravity forms  is Not Active  OR DB is not exist");
        }
        #
        if ( !class_exists( 'GFAPI' ) ) {
            return array(FALSE, "ERROR:  gravityForms class GFAPI is not exist");
        }
        $gravityForms = GFAPI::get_forms();
        #check and Test
        if ( !empty( $gravityForms ) ) {
            # Empty array holder Declared
            $FormArray = array();
            # Empty Array for Value Holder
            $fieldsArray = array();
            $fieldTypeArray = array();
        } else {
            return array(
                FALSE,
                array(),
                array(),
                array()
            );
        }
        return array(
            TRUE,
            $FormArray,
            $fieldsArray,
            $fieldTypeArray
        );
    }

    /**
     * forminator forms fields 
     * @since      3.6.0
     * @return     array   First one is CPS and Second one is CPT's Field source.
     */
    public function forminator_forms_and_fields() {
        # check to see Plugin is active
        if ( !in_array( 'forminator/forminator.php', get_option( "active_plugins" ) ) ) {
            return array(FALSE, "ERROR: forminator form  is Not Installed OR no integration Exist");
        }
        $FormArray = array();
        # Empty Array for Value Holder
        $fieldsArray = array();
        return array(TRUE, $FormArray, $fieldsArray);
    }

    /**
     * fluent forms fields 
     * @since      3.6.0
     * @return     array   First one is CPS and Second one is CPT's Field source.
     */
    public function fluent_forms_and_fields() {
        # check to see plugin is active or not
        if ( !in_array( 'fluentform/fluentform.php', get_option( "active_plugins" ) ) ) {
            return array(FALSE, "ERROR: fluentform form  is Not Installed OR no integration Exist");
        }
        $FormArray = array();
        $fieldsArray = array();
        $fluentForms = fluentFormApi( 'forms' )->forms( array(
            'sort_by' => 'DESC',
        ), TRUE );
        return array(TRUE, $FormArray, $fieldsArray);
    }

    /**
     * This Function will All Custom Post types wit associative  data 
     * This function will check global $wp_post_types;  OR  get_post_types() if not found or not exist then it will return false and error message  
     * 
     * @since      3.7.2
     * @return     array   First one is CPS and Second one is CPT's Field source.
     */
    ################################################################################################################################
    # this function has a error ! structural error, $eventDataFields outsource should not contain event field and meta field on same array
    # *** this is not a Error, All the meta data function returns  this way.
    ################################################################################################################################
    public function wpgsi_allCptEvents() {
        # declaring global post type
        global $wp_post_types;
        # Custom post type empty holder
        $customPostTypes = array();
        # remove array
        $removeArray = array(
            "post",
            "page",
            "wpforms",
            "acf-field-group",
            "acf-field",
            "product",
            "product_variation",
            "shop_order",
            "shop_order_refund",
            "wpgsiintegration",
            "wpgsishow"
        );
        # if global $wp_post_types; is set and not empty
        if ( isset( $wp_post_types ) and !empty( $wp_post_types ) ) {
            foreach ( $wp_post_types as $postKey => $PostValue ) {
                # if Post type is Not Default
                if ( isset( $PostValue->_builtin ) and !$PostValue->_builtin ) {
                    # Look is it on remove list, if not insert
                    if ( !in_array( $postKey, $removeArray ) ) {
                        # Pre populate $cpts array
                        if ( isset( $PostValue->label ) and !empty( $PostValue->label ) ) {
                            $customPostTypes[$postKey] = $PostValue->label . " (" . $postKey . ")";
                        } else {
                            $customPostTypes[$postKey] = $postKey;
                        }
                    }
                }
            }
            #  if get_post_types() function is exist and not empty
        } elseif ( function_exists( 'get_post_types' ) and !empty( get_post_types( array(
            '_builtin' => false,
        ), 'names', 'and' ) ) ) {
            foreach ( get_post_types( array(
                '_builtin' => false,
            ), 'names', 'and' ) as $key => $value ) {
                if ( !in_array( $key, $removeArray ) ) {
                    $customPostTypes[$key] = $value;
                }
            }
        } else {
            # Keeping Log
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "507",
                "ERROR: global wp_post_types or  get_post_types() are empty."
            );
            # return
            return array(FALSE, "ERROR: global wp_post_types or  get_post_types() are empty.");
        }
        # check $ customPostTypes is empty or not
        if ( !empty( $customPostTypes ) ) {
            # Looping for Creating Extra Events Like Update and Delete
            foreach ( $customPostTypes as $key => $value ) {
                $cptEvents['cpt_new_' . $key] = 'CPT New ' . $value;
                $cptEvents['cpt_update_' . $key] = 'CPT Update ' . $value;
                $cptEvents['cpt_delete_' . $key] = 'CPT Delete ' . $value;
            }
            # Now setting default Event data Source Fields; Those events data source  are common in all WordPress Post type
            $eventDataFields = array(
                "postID"            => "ID",
                "post_authorID"     => "post author_ID",
                "authorUserName"    => "author User Name",
                "authorDisplayName" => "author Display Name",
                "authorEmail"       => "author Email",
                "authorRole"        => "author Role",
                "post_title"        => "post title",
                "post_date"         => "post date",
                "post_date_gmt"     => "post date gmt",
                "site_time"         => "Site Time",
                "site_date"         => "Site Date",
                "post_content"      => "post content",
                "post_excerpt"      => "post excerpt",
                "post_status"       => "post status",
                "comment_status"    => "comment status",
                "ping_status"       => "ping status",
                "post_password"     => "post password",
                "post_name"         => "post name",
                "to_ping"           => "to ping",
                "pinged"            => "pinged",
                "post_modified"     => "post modified date",
                "post_modified_gmt" => "post modified date GMT",
                "post_parent"       => "post parent",
                "guid"              => "guid",
                "menu_order"        => "menu order",
                "post_type"         => "post type",
                "post_mime_type"    => "post mime type",
                "comment_count"     => "comment count",
                "filter"            => "filter",
            );
            # Global Db object
            global $wpdb;
            # Query for getting Meta keys
            $query = "SELECT  DISTINCT( {$wpdb->postmeta}.meta_key ) \r\n\t\t\t\t\t\tFROM {$wpdb->posts} \r\n\t\t\t\t\t\tLEFT JOIN {$wpdb->postmeta} \r\n\t\t\t\t\t\tON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id \r\n\t\t\t\t\t\tWHERE {$wpdb->posts}.post_type != 'post' \r\n\t\t\t\t\t\tAND {$wpdb->posts}.post_type   != 'page' \r\n\t\t\t\t\t\tAND {$wpdb->posts}.post_type   != 'product' \r\n\t\t\t\t\t\tAND {$wpdb->posts}.post_type   != 'shop_order' \r\n\t\t\t\t\t\tAND {$wpdb->posts}.post_type   != 'shop_order_refund' \r\n\t\t\t\t\t\tAND {$wpdb->posts}.post_type   != 'product_variation' \r\n\t\t\t\t\t\tAND {$wpdb->posts}.post_type \t != 'wpforms' \r\n\t\t\t\t\t\tAND {$wpdb->postmeta}.meta_key != '' ";
            # execute Query for getting the Post meta key it will use for event data source
            $meta_keys = $wpdb->get_col( $query );
            # Inserting Meta keys to Main $eventDataFields Array;
            if ( !empty( $meta_keys ) and is_array( $meta_keys ) ) {
                foreach ( $meta_keys as $value ) {
                    if ( !isset( $eventDataFields[$value] ) ) {
                        $eventDataFields[$value] = "CPT Meta " . $value;
                    }
                }
            } else {
                # insert to the log but don't return
                # ERROR:  Meta keys  are empty;
            }
            # Everything seems ok, Now send the CPT events and Related Data source;
            return array(
                TRUE,
                $customPostTypes,
                $cptEvents,
                $eventDataFields,
                $meta_keys
            );
        } else {
            return array(FALSE, "ERROR: custom Post type Array is Empty.");
        }
    }

    /**
     * database table and columns 
     * @since      3.6.0
     * @return     array   First one is CPS and Second one is CPT's Field source.
     */
    public function database_tables_and_columns() {
        # Empty holder
        $tables = array();
        $tableColumn = array();
        # Global database instance
        global $wpdb;
        # Database Query
        $result = $wpdb->get_results( "SELECT DISTINCT TABLE_NAME, COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema = '" . $wpdb->dbname . "'", ARRAY_A );
        # if not empty
        if ( isset( $result ) and !empty( $result ) ) {
            # Looping the Table and Columns
            foreach ( $result as $row_array ) {
                $tables[$row_array['TABLE_NAME']] = "Database Table " . $row_array['TABLE_NAME'];
                $tableColumn[$row_array['TABLE_NAME']][$row_array['COLUMN_NAME']] = "Column " . $row_array['COLUMN_NAME'];
            }
            # return true and data
            return array(TRUE, $tables, $tableColumn);
        } else {
            # return false and empty array()
            return array(FALSE, array(), array());
        }
    }

    /**
     * database migrations 
     * @since     3.7.0
     * @return    array   	it will not return  array of relation
     */
    public function wpgsi_db_migration() {
        $current_version = "3.7.0";
        if ( !in_array( $current_version, array(
            "3.6.0",
            "3.5.0",
            "3.3.0",
            "3.2.0",
            "3.1.0",
            "3.0.0"
        ) ) ) {
            # getting all wpgsiIntegration post;
            $listOfConnections = get_posts( array(
                'post_type'      => 'wpgsiIntegration',
                'post_status'    => array('publish', 'pending'),
                'posts_per_page' => -1,
            ) );
            # Holder array
            $integrationsArray = array();
            # integration loop starts
            foreach ( $listOfConnections as $key => $value ) {
                # Compiled to JSON String
                $post_content = @json_decode( $value->post_content, TRUE );
                $post_excerpt = @json_decode( $value->post_excerpt, TRUE );
                # if JSON Compiled SUCCESSfully
                if ( is_array( $post_content ) and is_array( $post_excerpt ) ) {
                    $integrationsArray[$value->ID]["IntegrationID"] = $value->ID;
                    $integrationsArray[$value->ID]["IntegrationTitle"] = $value->post_title;
                    $integrationsArray[$value->ID]["ColumnTitle"] = json_encode( $post_content[0] );
                    $integrationsArray[$value->ID]["Relation"] = json_encode( $post_content[1] );
                    $integrationsArray[$value->ID]["DataSource"] = $post_excerpt["DataSource"];
                    $integrationsArray[$value->ID]["DataSourceID"] = $post_excerpt["DataSourceID"];
                    $integrationsArray[$value->ID]["Worksheet"] = $post_excerpt["Worksheet"];
                    $integrationsArray[$value->ID]["WorksheetID"] = $post_excerpt["WorksheetID"];
                    $integrationsArray[$value->ID]["Spreadsheet"] = $post_excerpt["Spreadsheet"];
                    $integrationsArray[$value->ID]["SpreadsheetID"] = $post_excerpt["SpreadsheetID"];
                    $integrationsArray[$value->ID]["Status"] = $value->post_status;
                }
            }
            # Now Run The Update
            foreach ( $integrationsArray as $ID => $valueArray ) {
                if ( isset( 
                    $valueArray['IntegrationID'],
                    $valueArray['IntegrationTitle'],
                    $valueArray['DataSource'],
                    $valueArray['DataSourceID']
                 ) ) {
                    # stor before unset
                    $IntegrationID = $valueArray['IntegrationID'];
                    $IntegrationTitle = $valueArray['IntegrationTitle'];
                    $DataSource = $valueArray['DataSource'];
                    $DataSourceID = $valueArray['DataSourceID'];
                    # unset unnecessary array items
                    unset($valueArray['IntegrationID']);
                    unset($valueArray['IntegrationTitle']);
                    unset($valueArray['Status']);
                    unset($valueArray['DataSource']);
                    unset($valueArray['DataSourceID']);
                    # Now Run Update Function
                    $customPost = array(
                        'ID'           => $IntegrationID,
                        'post_title'   => $IntegrationTitle,
                        'post_content' => $DataSource,
                        'post_excerpt' => $DataSourceID,
                        'post_type'    => 'wpgsiIntegration',
                        'meta_input'   => $valueArray,
                    );
                    # Updating Custom Post Type
                    // $post_id = wp_update_post($customPost);
                    print_r( $customPost );
                }
            }
            # Now Run the update
            // print_r($integrationsArray);
        }
    }

    # END of CLASS Wpgsi_Admin
}

#==================================  TO DO 3.7.0  ==================================
# change the Plugin with New Data database structure
# Database Migration  run on Plugin Update
# change the Database to G sheet Code according to the new Database structure
# Change All database dependant things
# Free up memory
# Code harmony
# ==================================  Thought  ==================================
# DataSource should be common Like
# database, wordpressPost, wordpressPage, wordpressComment, wordpressUser, customPostType,
# cf7, formidable, wpForm, ninjaForm, weForm,