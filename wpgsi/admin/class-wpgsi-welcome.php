<?php
/**
 * The list page for new users (three steps to the first row), and the one card under the list: a review request or the
 * Professional version. Rules for the card: only on the plugin's own list, one at a time, and "Do not show again" is final.
 *
 * @since      3.10.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin
 * @author     javmah
 */
class Wpgsi_Welcome {
	/**
	 * User meta: names of the cards the user has closed.
	 * @since    3.10.0
	*/
	const CLOSED = 'wpgsi_closed_cards';

	/**
	 * A review is asked for after this many rows arrived in a sheet, and this many days after the first integration.
	 * @since    3.10.0
	*/
	const REVIEW_ROWS = 10;
	const REVIEW_DAYS = 7;

	/**
	 * Common methods used in the all the classes
	 * @since    3.10.0
	*/
	public $common;

	public function __construct($common){
		$this->common = $common;
	}

	/**
	 * Events that most sites start with, from the events this site has: event ID => name.
	 * @since    3.10.0
	 * @param    array    $events     All events of the site (Wpgsi_Admin::$events).
	 * @param    bool     $hasWoo     WooCommerce is active (its events are in the list without it too).
	 * @return   array
	*/
	public static function starts($events, $hasWoo){
		$starts = array();
		$forms  = 0;
		if($hasWoo AND isset($events['wc-new_order'])){
			$starts['wc-new_order'] = __('New WooCommerce orders', 'wpgsi');
		}
		foreach($events as $id => $name){
			if(strpos($id, 'cf7_') === 0 AND $forms < 3){
				/* translators: %s: name of a Contact Form 7 form */
				$starts[$id] = sprintf(__('Entries of "%s"', 'wpgsi'), trim(preg_replace('/^Contact Form 7 - /', '', $name)));
				$forms++;
			}
		}
		$others = array(
			'wordpress_newUser' => __('New users', 'wpgsi'),
			'wordpress_newPost' => __('New posts', 'wpgsi'),
			'wordpress_comment' => __('New comments', 'wpgsi'),
		);
		foreach($others as $id => $label){
			if(isset($events[$id])){
				$starts[$id] = $label;
			}
		}
		return $starts;
	}

	/**
	 * Active plugins whose data the Professional version sends: names, in a fixed order.
	 * @since    3.10.0
	 * @param    array    $active    Files of the active plugins, like "give/give.php".
	 * @return   array
	*/
	public static function professional_plugins($active){
		$known = array(
			'wpforms-lite' => 'WPForms', 'wpforms' => 'WPForms', 'elementor-pro' => 'Elementor Pro Forms', 'gravityforms' => 'Gravity Forms',
			'ninja-forms' => 'Ninja Forms', 'fluentform' => 'Fluent Forms', 'formidable' => 'Formidable Forms', 'forminator' => 'Forminator',
			'everest-forms' => 'Everest Forms', 'weforms' => 'weForms', 'woocommerce-subscriptions' => 'WooCommerce Subscriptions',
			'easy-digital-downloads' => 'Easy Digital Downloads', 'paid-memberships-pro' => 'Paid Memberships Pro', 'memberpress' => 'MemberPress',
			'ultimate-member' => 'Ultimate Member', 'give' => 'GiveWP', 'sfwd-lms' => 'LearnDash', 'tutor' => 'Tutor LMS', 'ameliabooking' => 'Amelia',
			'advanced-custom-fields' => 'Advanced Custom Fields', 'advanced-custom-fields-pro' => 'Advanced Custom Fields',
		);
		$folders = array_map('dirname', array_filter((array) $active, 'is_string'));
		return array_values(array_unique(array_values(array_intersect_key($known, array_flip($folders)))));
	}

	/**
	 * Three steps to the first row, shown while there is no integration.
	 * @since    3.10.0
	 * @param    array    $events    All events of the site.
	*/
	public function wpgsi_steps($events){
		$connected = (bool) $this->common->wpgsi_share_hint();
		$guide     = admin_url('admin.php?page=wpgsi-settings&action=service-account-help');
		$starts    = self::starts($events, class_exists('WooCommerce'));
		echo "<div class='wpgsi-box wpgsi-welcome'>";
			echo "<h2>" . esc_html__('Three steps to your first row', 'wpgsi') . "</h2>";
			echo "<ol>";
				# 1. The key
				echo "<li class='" . ($connected ? 'is-done' : 'is-next') . "'><h3>" . esc_html__('Connect Google', 'wpgsi') . "</h3>";
				if($connected){
					echo "<p>" . esc_html__('Done. Your key is saved.', 'wpgsi') . "</p>";
				} else {
					echo "<p>" . esc_html__('You make a free robot account at Google, once. It only sees the spreadsheets you share with it.', 'wpgsi') . "</p>";
					echo "<p><a class='button button-primary' href='" . esc_url($guide) . "'>" . esc_html__('Show me each step', 'wpgsi') . "</a> <a class='button' href='" . esc_url(admin_url('admin.php?page=wpgsi-settings')) . "'>" . esc_html__('I have a key', 'wpgsi') . "</a></p>";
				}
				echo "</li>";
				# 2. Sharing
				echo "<li" . ($connected ? " class='is-next'" : '') . "><h3>" . esc_html__('Share your spreadsheet', 'wpgsi') . "</h3>";
				if($connected){
					echo "<p>" . $this->common->wpgsi_share_hint() . "</p>";
					echo "<p class='description'>" . esc_html__('In your Google Sheet click Share, paste the address and choose Editor. Write the titles of your columns in row 1.', 'wpgsi') . "</p>";
				} else {
					echo "<p>" . esc_html__('With the address of the robot account, like you share it with a colleague.', 'wpgsi') . "</p>";
				}
				echo "</li>";
				# 3. The first integration
				echo "<li" . ($connected ? " class='is-next'" : '') . "><h3>" . esc_html__('Choose what to send', 'wpgsi') . "</h3>";
				if($connected){
					echo "<p class='wpgsi-welcome-starts'>";
					foreach($starts as $id => $label){
						echo "<a class='button' href='" . esc_url(admin_url('admin.php?page=wpgsi&action=new&event=' . rawurlencode($id))) . "'>" . esc_html($label) . "</a> ";
					}
					echo "<a href='" . esc_url(admin_url('admin.php?page=wpgsi&action=new')) . "'>" . esc_html__('Something else', 'wpgsi') . "</a></p>";
				} else {
					echo "<p>" . esc_html(implode(', ', $starts)) . " " . esc_html__('and more.', 'wpgsi') . "</p>";
				}
				echo "</li>";
			echo "</ol>";
			echo "<p class='description'>" . esc_html__('Stuck? The health check on the Settings page tells you what is missing.', 'wpgsi') . " <a href='https://wordpress.org/support/plugin/wpgsi/' target='_blank' rel='noopener noreferrer'>" . esc_html__('Or ask in the forum', 'wpgsi') . "</a></p>";
		echo "</div>";
	}

	/**
	 * Which card is shown under the list: review | professional | '' (none).
	 * @since    3.10.0
	 * @return   string
	*/
	public function wpgsi_card_name(){
		$closed = get_user_meta(get_current_user_id(), self::CLOSED, TRUE);
		$closed = is_array($closed) ? $closed : array();
		if(! in_array('review', $closed, TRUE) AND $this->works_well()){
			return 'review';
		}
		if(! in_array('professional', $closed, TRUE) AND ! wpgsi_fs()->can_use_premium_code()){
			return 'professional';
		}
		return '';
	}

	# Rows arrived for a while, and the newest ones did too
	private function works_well(){
		$first = get_posts(array('post_type' => 'wpgsiIntegration', 'post_status' => array('publish', 'pending'), 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC'));
		if(! $first OR strtotime($first[0]->post_date_gmt . ' UTC') > time() - self::REVIEW_DAYS * DAY_IN_SECONDS){
			return FALSE;
		}
		$newest = Wpgsi_Store::get_logs(array('limit' => 1));
		return ($newest AND $newest[0]->code === '200' AND Wpgsi_Store::count_logs(array('status' => 'success')) >= self::REVIEW_ROWS);
	}

	/**
	 * The card under the list.
	 * @since    3.10.0
	*/
	public function wpgsi_card(){
		$name = $this->wpgsi_card_name();
		if($name === ''){
			return;
		}
		$link = function($to) use ($name){
			return wp_nonce_url(admin_url('admin-post.php?action=wpgsi_close_card&card=' . $name . '&to=' . $to), 'wpgsi_close_card');
		};
		echo "<div class='wpgsi-box wpgsi-card'>";
		if($name === 'review'){
			echo "<h2>" . esc_html__('Your rows arrive. How do you like the plugin?', 'wpgsi') . "</h2>";
			echo "<p>" . esc_html__('A short, honest review helps other people to decide, and tells us what to do better.', 'wpgsi') . "</p>";
			echo "<p><a class='button' target='_blank' rel='noopener noreferrer' href='" . esc_url($link('review')) . "'>" . esc_html__('Write a review', 'wpgsi') . "</a> ";
			echo "<a class='button' target='_blank' rel='noopener noreferrer' href='https://wordpress.org/support/plugin/wpgsi/'>" . esc_html__('Something is missing', 'wpgsi') . "</a> ";
		} else {
			$plugins = self::professional_plugins(get_option('active_plugins', array()));
			echo "<h2>" . esc_html__('More from your sheets', 'wpgsi') . "</h2>";
			if($plugins){
				/* translators: %s: names of plugins, like "WPForms, GiveWP" */
				echo "<p>" . esc_html(sprintf(__('This site also uses %s. The Professional version sends their data to Google Sheets too.', 'wpgsi'), implode(', ', array_slice($plugins, 0, 4)))) . "</p>";
			}
			echo "<p>" . ($plugins
				? esc_html__('It also updates the same row when an order changes, sends the orders and users you already have, and makes a tab for every month.', 'wpgsi')
				: esc_html__('The Professional version updates the same row when an order changes, sends the orders and users you already have, and makes a tab for every month.', 'wpgsi')) . "</p>";
			echo "<p><a class='button' href='" . esc_url($this->upgrade_url()) . "'>" . esc_html($this->upgrade_label()) . "</a> ";
		}
		echo "<a class='wpgsi-card-close' href='" . esc_url($link('list')) . "'>" . esc_html__('Do not show again', 'wpgsi') . "</a></p>";
		echo "</div>";
	}

	/**
	 * Closes a card for good (for this user), then goes to the review page or back to the list.
	 * @since    3.10.0
	*/
	public function wpgsi_close_card(){
		$this->common->wpgsi_verify_request('wpgsi_close_card');
		$card = (isset($_GET['card']) AND is_string($_GET['card'])) ? sanitize_key($_GET['card']) : '';
		if(in_array($card, array('review', 'professional'), TRUE)){
			$closed = get_user_meta(get_current_user_id(), self::CLOSED, TRUE);
			$closed = is_array($closed) ? $closed : array();
			update_user_meta(get_current_user_id(), self::CLOSED, array_values(array_unique(array_merge($closed, array($card)))));
		}
		$toReview = (isset($_GET['to']) AND $_GET['to'] === 'review');
		wp_redirect($toReview ? 'https://wordpress.org/support/plugin/wpgsi/reviews/#new-post' : admin_url('admin.php?page=wpgsi'));
		exit;
	}

	/**
	 * Link and text to the Professional version: the trial, unless it was used already.
	 * @since    3.10.0
	*/
	public function upgrade_url(){
		return wpgsi_fs()->is_trial_utilized() ? wpgsi_fs()->get_upgrade_url() : wpgsi_fs()->get_trial_url();
	}

	public function upgrade_label(){
		return wpgsi_fs()->is_trial_utilized() ? __('See the Professional version', 'wpgsi') : __('Try it for 7 days', 'wpgsi');
	}
}
