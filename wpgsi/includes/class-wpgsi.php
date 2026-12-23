<?php
/**
 * The core plugin class.
 * This is used to define internationalization, admin-specific hooks, and public-facing site hooks.
 * Also maintains the unique identifier of this plugin as well as the current version of the plugin.
 *
 * @since      1.0.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 * @author     javmah <jaedmah@gmail.com>
 */
class Wpgsi {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power the plugin.
	 * @since    1.0.0
	 * @access   protected
	 * @var      Wpgsi_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 * @since   1.0.0
	 */
	public function __construct() {
		if(defined('WPGSI_VERSION')){
			$this->version = WPGSI_VERSION;
		} else {
			$this->version = '3.10.0';
		}

		$this->plugin_name = 'wpgsi';

		$this->load_dependencies();

		$this->set_locale();

		$this->define_admin_hooks();

		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 * Include the following files that make up the plugin:
	 * - Wpgsi_Loader. Orchestrates the hooks of the plugin.
	 * - Wpgsi_i18n. Defines internationalization functionality.
	 * - Wpgsi_Admin. Defines all hooks for the admin area.
	 * - Wpgsi_Public. Defines all hooks for the public side of the site.
	 *
	 * @since    1.0.0
	 * @access   private
	*/
	private function load_dependencies(){
		/**
		 * The class for common methods that are used in many different Classes.
		*/ 
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-common.php';

		/**
		 * Pure helper rules: conditions, formats, routing, row building, sheet filters, duplicate claim.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-rules.php';

		/**
		 * The plugin's own tables: log and send queue.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-store.php';

		/**
		 * Extra data sources: Elementor, Jetpack, Everest Forms, MemberPress, LearnDash, EDD, WooCommerce Subscriptions,
		 * GiveWP, Ultimate Member, Tutor LMS, Amelia, Paid Memberships Pro.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-sources.php';

		/**
		 * The class responsible for orchestrating the actions and filters of the core plugin.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-loader.php';

		/**
		 * The class responsible for defining internationalization functionality of the plugin.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-events.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-admin.php';

		/**
		 * First steps for new users, and the card under the list (review request, Professional version).
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-welcome.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-settings.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-update.php';

		/**
		 * Automatic update: the Google Sheet updates the site on a schedule.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-sync.php';

		/**
		 * This Class is Responsible for Displaying the All the Google Sheet to User selected PAGE or POST 
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'admin/class-wpgsi-show.php';

		/**
		 * The class responsible for defining all actions that occur in the Inclued Google .
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'includes/class-wpgsi-google-sheet.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing side of the site.
		*/
		require_once plugin_dir_path(dirname( __FILE__ )) . 'public/class-wpgsi-public.php';
		
		$this->loader = new Wpgsi_Loader();
	}
	

	/**
	 * Define the locale for this plugin for internationalization.
	 * Uses the Wpgsi_i18n class in order to set the domain and to register the hook with WordPress.
	 * @since    1.0.0
	 * @access   private
	*/
	private function set_locale(){
		$plugin_i18n = new Wpgsi_i18n();
		$this->loader->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
	}

	/**
	 * Register all of the hooks related to the admin area functionality of the plugin.
	 * @since    1.0.0
	 * @access   private
	*/
	private function define_admin_hooks(){
		$common 	  	= new Wpgsi_common($this->get_plugin_name(), $this->get_version());																    # Common class object 
		$googleSheet    = new Wpgsi_Google_Sheet($this->get_plugin_name(), $this->get_version(), $common); 													# GOOGLE Service Account and Sheet API 
		
		$wpgsi_events 	= new Wpgsi_Events($this->get_plugin_name(), $this->get_version(), $common);														# Event class object 												    
		$this->loader->add_action('user_register', 	 	 		  				$wpgsi_events, 'wpgsi_wordpress_newUser', 300, 1);							# New User Event [user_register]
		$this->loader->add_action('profile_update',		 		  				$wpgsi_events, 'wpgsi_wordpress_profileUpdate', 300, 2);					# Update User Event [profile_update]
		$this->loader->add_action('delete_user', 			 		  			$wpgsi_events, 'wpgsi_wordpress_deleteUser', 300, 1);  						# Delete User Event [delete_user]
		$this->loader->add_action('wp_login', 			   	 		  			$wpgsi_events, 'wpgsi_wordpress_userLogin', 300, 2);						# User Logged In  [wp_login]
		$this->loader->add_action('clear_auth_cookie', 	 		  				$wpgsi_events, 'wpgsi_wordpress_userLogout', 300, 1);						# User Logged Out [wp_logout] 
		$this->loader->add_action('save_post', 			 		  				$wpgsi_events, 'wpgsi_wordpress_post', 300, 3);								# Wordpress Post  || Fires once a post has been saved. || 3 param 1.post_id 2.post 3.updates
		$this->loader->add_action('comment_post', 			 		  			$wpgsi_events, 'wpgsi_wordpress_comment', 300, 3);							# Wordpress comment_post  || Fires once a comment_post has been saved TO DB.
		$this->loader->add_action('edit_comment', 			 		  			$wpgsi_events, 'wpgsi_wordpress_edit_comment', 300, 2);						# Wordpress comment_post  || Fires once a comment_post has been saved TO DB.
		$this->loader->add_action('transition_post_status', 		  			$wpgsi_events, 'wpgsi_woocommerce_product_changed', 300, 3);				# WooCommerce  Product saved: remembered until its prices are saved too
		$this->loader->add_action('shutdown',									$wpgsi_events, 'wpgsi_woocommerce_products_send', 290);						# WooCommerce  Products of this request (before the queue is sent at 400)
		$this->loader->add_action('woocommerce_order_status_changed',			$wpgsi_events, 'wpgsi_woocommerce_order_status_changed', 300, 3);			# Woocommerce Order Status Changed
		$this->loader->add_action('woocommerce_new_order', 	 	  				$wpgsi_events, 'wpgsi_woocommerce_new_order_admin', 300, 1);				# WooCommerce New Order
		$this->loader->add_action('woocommerce_thankyou', 	 	  				$wpgsi_events, 'wpgsi_woocommerce_new_order_checkout', 300, 1);				# WooCommerce New Order
		$this->loader->add_action('woocommerce_order_status_changed',			$wpgsi_events, 'wpgsi_woocommerce_checkout_order_placed', 300, 3);			# Checkout order placed or paid: check in 5 minutes that it was sent
		$this->loader->add_action('wpgsi_checkout_order_check',					$wpgsi_events, 'wpgsi_woocommerce_new_order_checkout', 10, 1);				# WP-Cron: the thank-you page was never opened
		$this->loader->add_action('wpcf7_before_send_mail',		  			$wpgsi_events, 'wpgsi_cf7_submission');										# CF7 Submission a New Form 
		$this->loader->add_action('ninja_forms_after_submission',    			$wpgsi_events, 'wpgsi_ninja_forms_after_submission', 300, 1);				# Ninja form Submission a New Form 
		$this->loader->add_action('frm_after_create_entry', 		  			$wpgsi_events, 'wpgsi_formidable_after_save', 30, 2);						# formidable after create form data entry to DB
		$this->loader->add_action('wpforms_process', 		  		  			$wpgsi_events, 'wpgsi_wpforms_process', 30, 3);								# formidable after create form data entry to DB
		$this->loader->add_action('weforms_entry_submission', 		    		$wpgsi_events, 'wpgsi_weforms_entry_submission', 100, 4);					# weforms after create form data entry to DB				
		$this->loader->add_action('gform_after_submission', 		    		$wpgsi_events, 'wpgsi_gravityForms_after_submission', 100, 2);				# gravityForms after form submission			
		$this->loader->add_action('forminator_custom_form_submit_field_data', 	$wpgsi_events, 'wpgsi_forminator_custom_form_submit_field_data', 10, 2);	# forminator custom form submit field data		
		$this->loader->add_action('fluentform_before_submission_confirmation', 	$wpgsi_events, 'wpgsi_fluentform_before_submission_confirmation', 20, 3);	# fluent form submit field data	
		$this->loader->add_action('admin_notices',  							$wpgsi_events, 'wpgsi_event_notices');	
		# Fire the Database
		$this->loader->add_action('shutdown',  									$wpgsi_events, 'wpgsi_database_data_update', 300);

		# Extra data sources (Professional)
		$wpgsi_sources = new Wpgsi_Sources($common, $wpgsi_events);
		$this->loader->add_action('elementor_pro/forms/new_record', 			$wpgsi_sources, 'wpgsi_elementor_new_record', 30, 2);						# Elementor Pro form submission
		$this->loader->add_action('grunion_after_feedback_post_inserted', 		$wpgsi_sources, 'wpgsi_jetpack_feedback', 30, 4);							# Jetpack form submission
		$this->loader->add_action('everest_forms_process_complete', 			$wpgsi_sources, 'wpgsi_everest_complete', 30, 4);							# Everest Forms submission
		$this->loader->add_action('mepr-event-member-signup-completed', 		$wpgsi_sources, 'wpgsi_mepr_signup', 30, 1);								# MemberPress new member
		$this->loader->add_action('mepr-event-transaction-completed', 			$wpgsi_sources, 'wpgsi_mepr_transaction', 30, 1);							# MemberPress transaction
		$this->loader->add_action('mepr-event-subscription-stopped', 			$wpgsi_sources, 'wpgsi_mepr_cancelled', 30, 1);								# MemberPress subscription cancelled
		$this->loader->add_action('learndash_update_course_access', 			$wpgsi_sources, 'wpgsi_ld_course_access', 30, 4);							# LearnDash enrolled
		$this->loader->add_action('learndash_course_completed', 				$wpgsi_sources, 'wpgsi_ld_course_completed', 30, 1);						# LearnDash course completed
		$this->loader->add_action('learndash_lesson_completed', 				$wpgsi_sources, 'wpgsi_ld_lesson_completed', 30, 1);						# LearnDash lesson completed
		$this->loader->add_action('learndash_quiz_completed', 					$wpgsi_sources, 'wpgsi_ld_quiz_completed', 30, 2);							# LearnDash quiz completed
		$this->loader->add_action('edd_complete_purchase', 						$wpgsi_sources, 'wpgsi_edd_purchase', 30, 1);								# Easy Digital Downloads purchase
		$this->loader->add_action('woocommerce_subscription_status_updated', 	$wpgsi_sources, 'wpgsi_wcs_status', 30, 3);									# WooCommerce Subscriptions status
		$this->loader->add_action('give_insert_payment',                          	$wpgsi_sources, 'wpgsi_give_new', 30, 1);	# GiveWP new donation
		$this->loader->add_action('give_complete_donation',                       	$wpgsi_sources, 'wpgsi_give_completed', 30, 1);	# GiveWP donation completed
		$this->loader->add_action('give_update_payment_status',                   	$wpgsi_sources, 'wpgsi_give_status', 30, 3);	# GiveWP donation status
		$this->loader->add_action('um_registration_complete',                     	$wpgsi_sources, 'wpgsi_um_registration', 30, 3);	# Ultimate Member registration (before its redirect at 100)
		$this->loader->add_action('um_user_after_updating_profile',               	$wpgsi_sources, 'wpgsi_um_profile', 30, 2);	# Ultimate Member profile
		$this->loader->add_action('um_after_user_account_updated',                	$wpgsi_sources, 'wpgsi_um_account', 30, 1);	# Ultimate Member account page
		$this->loader->add_action('um_after_user_status_is_changed',              	$wpgsi_sources, 'wpgsi_um_status', 30, 3);	# Ultimate Member account status
		$this->loader->add_action('tutor_after_enrolled',                         	$wpgsi_sources, 'wpgsi_tutor_enrolled', 30, 3);	# Tutor LMS enrolled
		$this->loader->add_action('tutor_lesson_completed_after',                 	$wpgsi_sources, 'wpgsi_tutor_lesson', 30, 2);	# Tutor LMS lesson completed
		$this->loader->add_action('tutor_course_complete_after',                  	$wpgsi_sources, 'wpgsi_tutor_course_completed', 30, 2);	# Tutor LMS course completed
		$this->loader->add_action('tutor_quiz/attempt_ended',                     	$wpgsi_sources, 'wpgsi_tutor_quiz', 30, 1);	# Tutor LMS quiz finished
		$this->loader->add_action('tutor_quiz_timeout',                           	$wpgsi_sources, 'wpgsi_tutor_quiz', 30, 1);	# Tutor LMS quiz: time is up
		$this->loader->add_action('tutor_quiz/attempt/graded',                    	$wpgsi_sources, 'wpgsi_tutor_quiz_reviewed', 30, 1);	# Tutor LMS quiz reviewed
		$this->loader->add_action('amelia_after_booking_added',                   	$wpgsi_sources, 'wpgsi_amelia_booked', 30, 1);	# Amelia booking on the website
		$this->loader->add_action('amelia_after_appointment_added',               	$wpgsi_sources, 'wpgsi_amelia_appointment_added', 30, 1);	# Amelia appointment added by the staff
		$this->loader->add_action('amelia_after_appointment_updated',             	$wpgsi_sources, 'wpgsi_amelia_appointment_updated', 30, 2);	# Amelia appointment form saved
		$this->loader->add_action('amelia_after_appointment_status_updated',      	$wpgsi_sources, 'wpgsi_amelia_appointment_status', 30, 2);	# Amelia status of an appointment
		$this->loader->add_action('amelia_after_booking_canceled',                	$wpgsi_sources, 'wpgsi_amelia_canceled', 30, 1);	# Amelia booking canceled
		$this->loader->add_action('amelia_after_booking_approved',                	$wpgsi_sources, 'wpgsi_amelia_status', 30, 1);	# Amelia booking status
		$this->loader->add_action('amelia_after_booking_pending',                 	$wpgsi_sources, 'wpgsi_amelia_status', 30, 1);	# Amelia booking status
		$this->loader->add_action('amelia_after_booking_rejected',                	$wpgsi_sources, 'wpgsi_amelia_status', 30, 1);	# Amelia booking status
		$this->loader->add_action('amelia_after_booking_no-show',                 	$wpgsi_sources, 'wpgsi_amelia_status', 30, 1);	# Amelia booking status
		$this->loader->add_action('amelia_after_booking_waiting',                 	$wpgsi_sources, 'wpgsi_amelia_status', 30, 1);	# Amelia booking status
		$this->loader->add_action('amelia_after_booking_rescheduled',             	$wpgsi_sources, 'wpgsi_amelia_rescheduled', 30, 2);	# Amelia booking moved
		$this->loader->add_action('pmpro_after_checkout',                         	$wpgsi_sources, 'wpgsi_pmpro_checkout', 30, 2);	# Paid Memberships Pro checkout
		$this->loader->add_action('pmpro_subscription_payment_completed',         	$wpgsi_sources, 'wpgsi_pmpro_payment', 30, 1);	# Paid Memberships Pro recurring payment
		$this->loader->add_action('pmpro_subscription_payment_failed',            	$wpgsi_sources, 'wpgsi_pmpro_failed', 30, 1);	# Paid Memberships Pro failed payment
		$this->loader->add_action('pmpro_order_status_refunded',                  	$wpgsi_sources, 'wpgsi_pmpro_refunded', 30, 1);	# Paid Memberships Pro refund
		$this->loader->add_action('pmpro_after_change_membership_level',          	$wpgsi_sources, 'wpgsi_pmpro_level', 30, 3);	# Paid Memberships Pro level given, cancelled, expired
		$this->loader->add_action('shutdown',                                     	$wpgsi_sources, 'wpgsi_send_new', 295);	# New GiveWP donations and Ultimate Member registrations of this request (before the queue is sent at 400)

		$plugin_admin = new Wpgsi_Admin($this->get_plugin_name(), $this->get_version(), $googleSheet, $common);
		$plugin_admin->wpgsi_events = $wpgsi_events;
		$plugin_admin->sources = $wpgsi_sources;
		$plugin_admin->welcome = new Wpgsi_Welcome($common);
		$this->loader->add_action('admin_post_wpgsi_close_card', 				$plugin_admin->welcome, 'wpgsi_close_card');								# "Do not show again" of the card under the list
		$this->loader->add_action('init', 										$plugin_admin, 'wpgsi_customPostType');										# creating custom post type on wpgsiIntegration
		$this->loader->add_action('admin_enqueue_scripts', 						$plugin_admin, 'wpgsi_enqueue_styles',	50);								# enqueue style sheet 
		$this->loader->add_action('admin_enqueue_scripts', 						$plugin_admin, 'wpgsi_enqueue_scripts',	50);								# enqueue_scripts Javascript 
		$this->loader->add_action('admin_menu', 								$plugin_admin, 'wpgsi_admin_menu');											# Menu Page
		$this->loader->add_action('admin_post_wpgsi_Integration', 				$plugin_admin, 'wpgsi_save_integration');									# save integration
		$this->loader->add_action('wp_ajax_wpgsi_WorksheetColumnsTitle',		$plugin_admin, 'wpgsi_WorksheetColumnsTitle');								# AJAX  || function name is [ wpgsi_ajax ] this Will Handle 2nd Part of Connection Form 
		$this->loader->add_action('wp_ajax_wpgsi_worksheetList',				$plugin_admin, 'wpgsi_worksheetList');										# AJAX  || tabs of one spreadsheet
		$this->loader->add_action('wp_ajax_wpgsi_changeIntegrationStatus',		$plugin_admin, 'wpgsi_changeIntegrationStatus');							# AJAX  || change Integration Status >> 
		$this->loader->add_action('wp_ajax_wpgsi_changeRemoteUpdateStatus',		$plugin_admin, 'wpgsi_changeRemoteUpdateStatus');							# AJAX  || change Remote Update Status >> 
		$this->loader->add_action('wp_ajax_wpgsi_createSheetColumnTitles',		$plugin_admin, 'wpgsi_createSheetColumnTitles');							# AJAX  || change Remote Update Status >> 
		$this->loader->add_filter('plugin_action_links',						$plugin_admin, 'wpgsi_action_link', 10, 2);									# plugin action links	

		$this->loader->add_filter('removable_query_args',						$plugin_admin, 'wpgsi_removable_query_args');								# Result codes leave the address after the message
		$this->loader->add_action('wp_ajax_wpgsi_spreadsheetList',				$plugin_admin, 'wpgsi_spreadsheetList');									# AJAX  || newest list of spreadsheets, asked from Google
		$this->loader->add_action('wp_ajax_wpgsi_sendTestRow',					$plugin_admin, 'wpgsi_sendTestRow');										# AJAX  || Send test row
		$this->loader->add_action('wp_ajax_wpgsi_backfill',						$plugin_admin, 'wpgsi_backfill');											# AJAX  || Send past data, one batch
		$this->loader->add_action('admin_post_wpgsi_duplicate',					$plugin_admin, 'wpgsi_duplicate_integration');								# Duplicate integration
		$this->loader->add_action('admin_post_wpgsi_retry_log',					$plugin_admin, 'wpgsi_retry_log');											# Retry a failed row from the log

		# Log & queue tables (created / updated when the plugin version needs it)
		$this->loader->add_action('plugins_loaded',								'Wpgsi_Store', 'maybe_install', 5);
		# Send queue: right after the request, plus a 1-minute cron for retries
		$this->loader->add_action('shutdown',									$plugin_admin, 'wpgsi_queue_shutdown', 400);								# after wpgsi_database_data_update (300), which can queue rows
		$this->loader->add_filter('cron_schedules',								$plugin_admin, 'wpgsi_queue_cron_schedule');
		$this->loader->add_action('init',										$plugin_admin, 'wpgsi_queue_schedule');
		$this->loader->add_action('wpgsi_queue_cron',							$plugin_admin, 'wpgsi_queue_cron');

		$this->loader->add_action('wpgsi_khatas',  								$plugin_admin, 'wpgsi_SendToGS', 10, 4);									# Core event Function
		$this->loader->add_action('admin_notices',  							$plugin_admin, 'wpgsi_admin_notices');										# Admin notice For test And Debug 
		
		$wpgsi_update = new Wpgsi_Update($this->get_plugin_name(), $this->get_version(), $googleSheet, $plugin_admin, $common);							    # POST type update
		$this->loader->add_action('profile_update',  							$wpgsi_update, 'wpgsi_user_modified', 10, 1);								# Two-way sync: users have no modified date of their own
		$this->loader->add_action('rest_api_init',  							$wpgsi_update, 'wpgsi_register_rest_route');								# Registering REST END Point, This Hook Will register Two Hooks, Two End point.  -accept -updates
		$this->loader->add_action('admin_notices',  							$wpgsi_update, 'wpgsi_update_notices');										# Admin notice  For test And Debug 	
		# Automatic update: the sheet updates the site on a schedule
		$wpgsi_sync = new Wpgsi_Sync($googleSheet, $wpgsi_update, $plugin_admin, $common);
		$plugin_admin->sync = $wpgsi_sync;
		$this->loader->add_action('init',										$wpgsi_sync, 'wpgsi_sync_schedule');
		$this->loader->add_action('wpgsi_sheet_sync',							$wpgsi_sync, 'wpgsi_sync_cron');											# WP-Cron, every minute: integrations whose time has come
		$this->loader->add_action('admin_post_wpgsi_save_sync',					$wpgsi_sync, 'wpgsi_save_sync');											# Save the schedule
		$this->loader->add_action('admin_post_wpgsi_sync_now',					$wpgsi_sync, 'wpgsi_sync_now');												# "Check now"
		$this->loader->add_action('wp_ajax_wpgsi_test_conditions',				$wpgsi_sync, 'wpgsi_test_conditions');										# AJAX  || which rows of the sheet fit the conditions
		
		$wpgsi_show = new Wpgsi_Show($this->get_plugin_name(), $this->get_version(), $googleSheet, $plugin_admin, $common);							        # POST type update
		$this->loader->add_action('admin_enqueue_scripts', 						$wpgsi_show, 'wpgsi_show_enqueue_scripts',50);								# enqueue_scripts Javascript 
		$this->loader->add_action('admin_notices',	 							$wpgsi_show, 'wpgsi_show_notices');											# Admin notice  For test And Debug 	
		$this->loader->add_action('admin_menu', 					 			$wpgsi_show, 'wpgsi_show_menu');											# Sub-Menu Page
		$this->loader->add_action('admin_post_save_google_show',	 			$wpgsi_show, 'wpgsi_save_google_show');									
		$this->loader->add_action('wp_ajax_wpgsi_ajaxWorksheetData',	 		$wpgsi_show, 'wpgsi_ajaxWorksheetData');																	
		$this->loader->add_action('init',	 									$wpgsi_show, 'wpgsi_wpShortCode');
		$this->loader->add_action('init',	 									$wpgsi_show, 'wpgsi_register_block');										# Gutenberg block
		$this->loader->add_action('elementor/widgets/register',	 				$wpgsi_show, 'wpgsi_register_elementor_widget');							# Elementor widget
		# wpgsi cron events 
		$this->loader->add_action('cron_schedules',  							$wpgsi_show, 'wpgsi_add_cron_schedule');									
		$this->loader->add_action('init',	 									$wpgsi_show, 'wpgsi_wp_next_scheduled');	
		$this->loader->add_action('wpgsi_every_5_minutes',	 					$wpgsi_show, 'wpgsi_every_5_minutes_cron');																
		$this->loader->add_action('wpgsi_every_10_minutes',	 					$wpgsi_show, 'wpgsi_every_10_minutes_cron');																
		$this->loader->add_action('wpgsi_every_15_minutes',	 					$wpgsi_show, 'wpgsi_every_15_minutes_cron');																
		$this->loader->add_action('wpgsi_every_30_minutes',	 					$wpgsi_show, 'wpgsi_every_30_minutes_cron');																
		$this->loader->add_action('wpgsi_every_hour',	 						$wpgsi_show, 'wpgsi_every_hour_cron');																
		$this->loader->add_action('wpgsi_every_two_hours',	 					$wpgsi_show, 'wpgsi_every_two_hours_cron');																
		$this->loader->add_action('wpgsi_every_three_hours',	 				$wpgsi_show, 'wpgsi_every_three_hours_cron');																
		$this->loader->add_action('wpgsi_every_five_hours',	 					$wpgsi_show, 'wpgsi_every_five_hours_cron');																
		$this->loader->add_action('wpgsi_every_seven_hours',	 				$wpgsi_show, 'wpgsi_every_seven_hours_cron');																
		$this->loader->add_action('wpgsi_every_twelve_hours',	 				$wpgsi_show, 'wpgsi_every_twelve_hours_cron');																
		$this->loader->add_action('wpgsi_every_day',	 						$wpgsi_show, 'wpgsi_every_day_cron');																
		
		$wpgsi_settings = new Wpgsi_Settings($this->get_plugin_name(), $this->get_version(), $wpgsi_events, $googleSheet, $common);
		$this->loader->add_action('admin_menu', 					 			$wpgsi_settings, 'wpgsi_settings_menu');									# Sub-Menu Page
		$this->loader->add_action('admin_post_google_settings',	 				$wpgsi_settings, 'wpgsi_google_settings');									# Settings Form Submission || Save google Forms  ||
		$this->loader->add_action('admin_footer',  				 				$wpgsi_settings, 'wpgsi_remove_log');										# Removing Loge From Database || After 100 
		$this->loader->add_action('admin_notices',  							$wpgsi_settings, 'wpgsi_settings_notices');									# Admin notice  For test And Debug 
	}
	/**
	 * Register all of the hooks related to the public-facing functionality of the plugin.
	 * @since    1.0.0
	 * @access   private
	*/
	private function define_public_hooks(){
		$plugin_public = new Wpgsi_Public($this->get_plugin_name(), $this->get_version());
		$this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
		$this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 * @since    1.0.0
	*/
	public function run(){
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	*/
	public function get_plugin_name(){
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 * @since     1.0.0
	 * @return    Wpgsi_Loader   Orchestrates the hooks of the plugin.
	*/
	public function get_loader(){
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	*/
	public function get_version(){
		return $this->version;
	}
}