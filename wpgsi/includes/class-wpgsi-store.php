<?php
/**
 * The plugin's own database tables:
 * - {prefix}wpgsi_log    : the log (before 3.9.0 the log was stored as wp_posts rows of type wpgsi_log).
 * - {prefix}wpgsi_queue  : rows waiting to be sent to Google Sheets, with retry information.
 * Tables are created on activation and whenever the stored DB version is older (plugin updates).
 * @since      3.9.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 */
class Wpgsi_Store {

	/**
	 * Bump when the table structure changes.
	 * @since    3.9.0
	 */
	const DB_VERSION = '1';

	/**
	 * How many log entries are kept.
	 * @since    3.9.0
	 */
	const LOG_LIMIT = 500;

	public static function log_table(){
		global $wpdb;
		return $wpdb->prefix . 'wpgsi_log';
	}

	public static function queue_table(){
		global $wpdb;
		return $wpdb->prefix . 'wpgsi_queue';
	}

	/**
	 * Creates or updates the tables when needed. Cheap: one autoloaded option read.
	 * @since    3.9.0
	 */
	public static function maybe_install(){
		if(get_option('wpgsi_db_version') !== self::DB_VERSION){
			self::install();
		}
	}

	/**
	 * Creates the tables (dbDelta) and moves old wp_posts logs into the log table.
	 * @since    3.9.0
	 */
	public static function install(){
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$log     = self::log_table();
		$queue   = self::queue_table();
		dbDelta("CREATE TABLE {$log} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(20) NOT NULL DEFAULT '',
			source varchar(191) NOT NULL DEFAULT '',
			message longtext NOT NULL,
			context longtext NULL,
			integration_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY integration_id (integration_id),
			KEY code (code)
		) {$charset};");
		dbDelta("CREATE TABLE {$queue} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			integration_id bigint(20) unsigned NOT NULL DEFAULT 0,
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			row_data longtext NOT NULL,
			event_data longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			attempts int(10) unsigned NOT NULL DEFAULT 0,
			next_attempt bigint(20) unsigned NOT NULL DEFAULT 0,
			last_error text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY status_next (status, next_attempt),
			KEY integration_id (integration_id)
		) {$charset};");
		self::migrate_post_logs();
		update_option('wpgsi_db_version', self::DB_VERSION);
	}

	/**
	 * One-time move of the newest old logs (wp_posts, post_type wpgsi_log) into the log table, then removes them all.
	 * @since    3.9.0
	 */
	private static function migrate_post_logs(){
		global $wpdb;
		$old = $wpdb->get_results($wpdb->prepare("SELECT post_title, post_content, post_excerpt, post_date FROM {$wpdb->posts} WHERE post_type = 'wpgsi_log' ORDER BY ID DESC LIMIT %d", self::LOG_LIMIT));
		foreach(array_reverse((array) $old) as $row){
			$context = json_decode($row->post_excerpt, TRUE);
			$context = is_array($context) ? $context : array();
			self::insert_log((string) $row->post_title, $context, (string) $row->post_content, $row->post_date);
		}
		$wpdb->query("DELETE FROM {$wpdb->posts} WHERE post_type = 'wpgsi_log'");
	}

	# --------------------------------------------------------------------------------
	# Log
	# --------------------------------------------------------------------------------

	/**
	 * @since    3.9.0
	 * @param    string    $code       Status code, 200 = success.
	 * @param    array     $context    file_name, function_name, integration_id, row ...
	 * @param    string    $message
	 * @param    string    $date       MySQL datetime, defaults to now (site time).
	 * @return   bool
	 */
	public static function insert_log($code, $context, $message, $date = ''){
		global $wpdb;
		$source = trim((isset($context['file_name']) ? $context['file_name'] : '') . ' | ' . (isset($context['function_name']) ? $context['function_name'] : ''), ' |');
		return (bool) $wpdb->insert(self::log_table(), array(
			'code'           => substr((string) $code, 0, 20),
			'source'         => substr($source, 0, 191),
			'message'        => (string) $message,
			'context'        => json_encode($context),
			'integration_id' => isset($context['integration_id']) ? absint($context['integration_id']) : 0,
			'created_at'     => $date ? $date : current_time('mysql'),
		), array('%s', '%s', '%s', '%s', '%d', '%s'));
	}

	/**
	 * Newest log entries, filtered.
	 * @since    3.9.0
	 * @param    array    $filters    status: success|error|skipped, integration: id, search: text, limit, offset
	 * @return   array    rows as objects (id, code, source, message, context array, integration_id, created_at)
	 */
	public static function get_logs($filters = array()){
		global $wpdb;
		list($where, $args) = self::log_where($filters);
		$args[] = isset($filters['limit']) ? absint($filters['limit']) : self::LOG_LIMIT;
		$args[] = isset($filters['offset']) ? absint($filters['offset']) : 0;
		$sql    = "SELECT * FROM " . self::log_table() . " WHERE " . $where . " ORDER BY id DESC LIMIT %d OFFSET %d";
		$rows   = $wpdb->get_results($wpdb->prepare($sql, $args));
		foreach((array) $rows as $row){
			$row->context = json_decode((string) $row->context, TRUE);
			$row->context = is_array($row->context) ? $row->context : array();
		}
		return (array) $rows;
	}

	/**
	 * How many log entries match the filters (see get_logs).
	 * @since    3.9.0
	 */
	public static function count_logs($filters = array()){
		global $wpdb;
		list($where, $args) = self::log_where($filters);
		$sql = "SELECT COUNT(*) FROM " . self::log_table() . " WHERE " . $where;
		return (int) $wpdb->get_var($args ? $wpdb->prepare($sql, $args) : $sql);
	}

	/**
	 * Codes of rows that were left out on purpose: sent twice (535), conditions not met (537). They are not errors.
	 * @since    3.9.0
	 */
	public static function skipped_codes(){
		return array('535', '537');
	}

	/**
	 * WHERE part of the log filters: array(sql, arguments).
	 * @since    3.9.0
	 */
	private static function log_where($filters){
		global $wpdb;
		$where   = array('1=1');
		$args    = array();
		$skipped = "'" . implode("','", self::skipped_codes()) . "'";
		if(! empty($filters['status']) AND $filters['status'] == 'success'){
			$where[] = "code = '200'";
		} elseif(! empty($filters['status']) AND $filters['status'] == 'error'){
			$where[] = "code <> '200' AND code NOT IN ({$skipped})";
		} elseif(! empty($filters['status']) AND $filters['status'] == 'skipped'){
			$where[] = "code IN ({$skipped})";
		}
		if(! empty($filters['integration'])){
			$where[] = 'integration_id = %d';
			$args[]  = absint($filters['integration']);
		}
		if(isset($filters['search']) AND $filters['search'] !== ''){
			$like    = '%' . $wpdb->esc_like($filters['search']) . '%';
			$where[] = '(message LIKE %s OR code LIKE %s OR source LIKE %s OR context LIKE %s)';
			array_push($args, $like, $like, $like, $like);
		}
		return array(implode(' AND ', $where), $args);
	}

	/**
	 * One log entry by id.
	 * @since    3.9.0
	 */
	public static function get_log($id){
		global $wpdb;
		$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::log_table() . " WHERE id = %d", absint($id)));
		if($row){
			$row->context = json_decode((string) $row->context, TRUE);
			$row->context = is_array($row->context) ? $row->context : array();
		}
		return $row;
	}

	/**
	 * Keeps only the newest LOG_LIMIT entries.
	 * @since    3.9.0
	 */
	public static function prune_logs(){
		global $wpdb;
		$table = self::log_table();
		$cut   = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} ORDER BY id DESC LIMIT 1 OFFSET %d", self::LOG_LIMIT));
		if($cut){
			$wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE id <= %d", $cut));
		}
	}

	public static function clear_logs(){
		global $wpdb;
		$wpdb->query("DELETE FROM " . self::log_table());
	}

	# --------------------------------------------------------------------------------
	# Queue
	# --------------------------------------------------------------------------------

	/**
	 * Adds a row to the send queue.
	 * @since    3.9.0
	 * @return   int    queue id, 0 on failure
	 */
	public static function enqueue($integrationID, $row, $eventData = array(), $objectID = 0){
		global $wpdb;
		$ok = $wpdb->insert(self::queue_table(), array(
			'integration_id' => absint($integrationID),
			'object_id'      => absint($objectID),
			'row_data'       => json_encode($row),
			'event_data'     => json_encode($eventData),
			'status'         => 'pending',
			'attempts'       => 0,
			'next_attempt'   => time(),
			'created_at'     => current_time('mysql'),
		), array('%d', '%d', '%s', '%s', '%s', '%d', '%d', '%s'));
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Claims up to $limit due items for this worker. An item is claimed by moving it from pending to sending
	 * with a conditional UPDATE, so two workers never send the same item.
	 * @since    3.9.0
	 * @return   array   queue rows (objects) this worker now owns
	 */
	public static function claim_due($limit = 10){
		global $wpdb;
		$table = self::queue_table();
		$now   = time();
		# Items stuck in "sending" for 10 minutes (worker died) go back to pending
		$wpdb->query($wpdb->prepare("UPDATE {$table} SET status = 'pending' WHERE status = 'sending' AND next_attempt < %d", $now - 600));
		$ids     = $wpdb->get_col($wpdb->prepare("SELECT id FROM {$table} WHERE status = 'pending' AND next_attempt <= %d ORDER BY id ASC LIMIT %d", $now, absint($limit)));
		$claimed = array();
		foreach($ids as $id){
			# next_attempt is reused as "claimed at" while sending
			if($wpdb->query($wpdb->prepare("UPDATE {$table} SET status = 'sending', next_attempt = %d WHERE id = %d AND status = 'pending'", $now, $id)) === 1){
				$claimed[] = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
			}
		}
		return array_filter($claimed);
	}

	/**
	 * Marks an item sent, or schedules the next try / gives up (see Wpgsi_Rules::retry_delay).
	 * @since    3.9.0
	 * @return   string  done | pending | failed
	 */
	public static function finish($item, $ok, $error = ''){
		global $wpdb;
		$attempts = (int) $item->attempts + 1;
		if($ok){
			$status = 'done';
			$next   = time();
		} else {
			$delay  = Wpgsi_Rules::retry_delay($attempts);
			$status = $delay === FALSE ? 'failed' : 'pending';
			$next   = time() + (int) $delay;
		}
		$wpdb->update(self::queue_table(), array('status' => $status, 'attempts' => $attempts, 'next_attempt' => $next, 'last_error' => (string) $error), array('id' => (int) $item->id), array('%s', '%d', '%d', '%s'), array('%d'));
		return $status;
	}

	/**
	 * Counts per status, for the health check.
	 * @since    3.9.0
	 */
	public static function queue_counts(){
		global $wpdb;
		$counts = array('pending' => 0, 'sending' => 0, 'done' => 0, 'failed' => 0);
		foreach((array) $wpdb->get_results("SELECT status, COUNT(*) AS n FROM " . self::queue_table() . " GROUP BY status") as $row){
			$counts[$row->status] = (int) $row->n;
		}
		return $counts;
	}

	/**
	 * Is anything waiting to be sent now?
	 * @since    3.9.0
	 */
	public static function has_due(){
		global $wpdb;
		return (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::queue_table() . " WHERE status = 'pending' AND next_attempt <= %d LIMIT 1", time()));
	}

	/**
	 * Removes sent items older than 7 days and failed items older than 30 days.
	 * @since    3.9.0
	 */
	public static function cleanup_queue(){
		global $wpdb;
		$table = self::queue_table();
		$wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE status = 'done' AND created_at < %s", date('Y-m-d H:i:s', current_time('timestamp') - 7 * DAY_IN_SECONDS)));
		$wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE status = 'failed' AND created_at < %s", date('Y-m-d H:i:s', current_time('timestamp') - 30 * DAY_IN_SECONDS)));
	}
}
