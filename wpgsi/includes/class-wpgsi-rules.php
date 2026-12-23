<?php
/**
 * Pure helper rules used by integrations and the sheet display.
 * No WordPress calls in here, so everything can be unit tested on its own.
 * - Integration options: conditions, value formatting, worksheet routing, upsert key (Professional).
 * - Row building, sample (test) data, shortcode column & row filters.
 * - Atomic duplicate-send claim (takes the $wpdb object as a parameter).
 * @since      3.9.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 */
class Wpgsi_Rules {
	const SYNC_NEW = 20;	# New items the automatic update makes in one check

	/**
	 * Allowed condition operators.
	 * @since    3.9.0
	 */
	public static $operators = array('equals', 'not_equals', 'contains', 'not_contains', 'empty', 'not_empty', 'greater', 'less');

	/**
	 * Allowed column formats.
	 * @since    3.9.0
	 */
	public static $formats = array('upper', 'lower', 'title', 'trim', 'number', 'money', 'date_ymd', 'date_dmy', 'date_mdy', 'datetime', 'text');

	/**
	 * Allowed worksheet routing modes. Empty string means the selected worksheet.
	 * @since    3.9.0
	 */
	public static $routings = array('', 'monthly', 'field');

	/**
	 * Default integration options.
	 * @since    3.9.0
	 * @return   array
	 */
	public static function default_options(){
		return array(
			'upsertKey'    => '',        # Column letter to match on. Empty = always append a new row.
			'match'        => 'all',     # all | any
			'conditions'   => array(),   # list of array(field, operator, value)
			'formats'      => array(),   # column letter => format
			'routing'      => '',        # '' | monthly | field
			'routingField' => '',        # event field used when routing = field
			'conflict'     => 'sheet',   # Two-way sync: sheet | wordpress | newest
		);
	}

	/**
	 * Cleans options coming from the integration form. Unknown keys, operators and formats are dropped.
	 * @since    3.9.0
	 * @param    mixed    $raw          Decoded options array from the form.
	 * @param    array    $columnKeys   Allowed column letters (the relation keys).
	 * @return   array
	 */
	public static function sanitize_options($raw, $columnKeys = array()){
		$options = self::default_options();
		if(! is_array($raw)){
			return $options;
		}
		$columnKeys = array_map('strval', (array) $columnKeys);
		# Upsert key must be one of the columns
		if(isset($raw['upsertKey']) AND in_array((string) $raw['upsertKey'], $columnKeys, TRUE)){
			$options['upsertKey'] = (string) $raw['upsertKey'];
		}
		# Match
		if(isset($raw['match']) AND in_array($raw['match'], array('all', 'any'), TRUE)){
			$options['match'] = $raw['match'];
		}
		# Conditions
		if(isset($raw['conditions']) AND is_array($raw['conditions'])){
			foreach($raw['conditions'] as $condition){
				if(! is_array($condition) OR ! isset($condition['field'], $condition['operator'])){
					continue;
				}
				$field = self::clean_text($condition['field']);
				if($field === '' OR ! in_array($condition['operator'], self::$operators, TRUE)){
					continue;
				}
				$options['conditions'][] = array(
					'field'    => $field,
					'operator' => $condition['operator'],
					'value'    => isset($condition['value']) ? self::clean_text($condition['value']) : '',
				);
			}
		}
		# Formats
		if(isset($raw['formats']) AND is_array($raw['formats'])){
			foreach($raw['formats'] as $column => $format){
				if(in_array((string) $column, $columnKeys, TRUE) AND in_array($format, self::$formats, TRUE)){
					$options['formats'][(string) $column] = $format;
				}
			}
		}
		# Routing
		if(isset($raw['routing']) AND in_array($raw['routing'], self::$routings, TRUE)){
			$options['routing'] = $raw['routing'];
		}
		if(isset($raw['routingField'])){
			$options['routingField'] = self::clean_text($raw['routingField']);
		}
		if($options['routing'] == 'field' AND $options['routingField'] === ''){
			$options['routing'] = '';
		}
		# Two-way sync conflicts
		if(isset($raw['conflict']) AND in_array($raw['conflict'], array('sheet', 'wordpress', 'newest'), TRUE)){
			$options['conflict'] = $raw['conflict'];
		}
		return $options;
	}

	/**
	 * Checks the event data against the integration conditions.
	 * @since    3.9.0
	 * @param    array    $data       Event data (field => value).
	 * @param    array    $options    Integration options.
	 * @return   bool     TRUE when the row should be sent.
	 */
	public static function check_conditions($data, $options){
		if(empty($options['conditions']) OR ! is_array($options['conditions'])){
			return TRUE;
		}
		$any = (isset($options['match']) AND $options['match'] == 'any');
		foreach($options['conditions'] as $condition){
			$value  = (is_array($data) AND isset($data[$condition['field']])) ? self::to_string($data[$condition['field']]) : '';
			$result = self::compare($value, $condition['operator'], isset($condition['value']) ? (string) $condition['value'] : '');
			if($any AND $result){
				return TRUE;
			}
			if(! $any AND ! $result){
				return FALSE;
			}
		}
		return ! $any;
	}

	/**
	 * Compares one value with an operator.
	 * @since    3.9.0
	 * @return   bool
	 */
	public static function compare($value, $operator, $expected){
		$value    = trim((string) $value);
		$expected = trim((string) $expected);
		switch($operator){
			case 'equals':
				return strtolower($value) === strtolower($expected);
			case 'not_equals':
				return strtolower($value) !== strtolower($expected);
			case 'contains':
				return $expected === '' OR stripos($value, $expected) !== FALSE;
			case 'not_contains':
				return $expected !== '' AND stripos($value, $expected) === FALSE;
			case 'empty':
				return $value === '';
			case 'not_empty':
				return $value !== '';
			case 'greater':
				return is_numeric(self::to_number($value)) AND is_numeric(self::to_number($expected)) AND (float) self::to_number($value) > (float) self::to_number($expected);
			case 'less':
				return is_numeric(self::to_number($value)) AND is_numeric(self::to_number($expected)) AND (float) self::to_number($value) < (float) self::to_number($expected);
		}
		return FALSE;
	}

	/**
	 * Formats one cell value.
	 * @since    3.9.0
	 * @param    mixed     $value
	 * @param    string    $format    One of self::$formats.
	 * @return   string
	 */
	public static function format_value($value, $format){
		$value = self::to_string($value);
		switch($format){
			case 'upper':
				return function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
			case 'lower':
				return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
			case 'title':
				return function_exists('mb_convert_case') ? mb_convert_case($value, MB_CASE_TITLE, 'UTF-8') : ucwords(strtolower($value));
			case 'trim':
				return trim(preg_replace('/\s+/', ' ', $value));
			case 'number':
				$number = self::to_number($value);
				return is_numeric($number) ? $number : $value;
			case 'money':
				$number = self::to_number($value);
				return is_numeric($number) ? number_format((float) $number, 2, '.', '') : $value;
			case 'date_ymd':
				return self::format_date($value, 'Y-m-d');
			case 'date_dmy':
				return self::format_date($value, 'd/m/Y');
			case 'date_mdy':
				return self::format_date($value, 'm/d/Y');
			case 'datetime':
				return self::format_date($value, 'Y-m-d H:i');
		}
		return $value;
	}

	/**
	 * A placeholder with formats: {{field|format}} or {{field|format|format}}, like {{displayName|upper}}.
	 * Plain {{field}} placeholders are not matched; they keep working exactly as before 3.9.0.
	 * @since    3.9.0
	 */
	const FORMATTED_PLACEHOLDER = '/(\{\{[^{}|]+(?:\|[^{}|]+)+\}\})/';

	/**
	 * Reads the inside of a {{field|format|...}} placeholder.
	 * @since    3.9.0
	 * @param    string          $inner    Text between {{ and }}, like "displayName|upper".
	 * @return   array|false     array(field, formats) or FALSE when it has no "|" or a format is unknown.
	 */
	public static function parse_placeholder($inner){
		$parts = array_map('trim', explode('|', (string) $inner));
		$field = array_shift($parts);
		if($field === '' OR empty($parts)){
			return FALSE;
		}
		foreach($parts as $format){
			if(! in_array($format, self::$formats, TRUE)){
				return FALSE;
			}
		}
		return array($field, $parts);
	}

	/**
	 * Replaces placeholders in one relation text.
	 * Everything that is not a {{field|format}} placeholder goes through strtr($text, $exact), exactly like before 3.9.0,
	 * so saved integrations give the same row. An exact key always wins, even one that contains a "|".
	 * @since    3.9.0
	 * @param    string      $text         Relation text.
	 * @param    array       $exact        "{{key}}" => replacement.
	 * @param    callable    $formatted    function($field, $formats): replacement string, or NULL to leave the placeholder as it is.
	 * @return   string
	 */
	public static function replace_placeholders($text, $exact, $formatted){
		$parts = preg_split(self::FORMATTED_PLACEHOLDER, (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE);
		$out   = '';
		foreach($parts as $index => $part){
			# Odd parts are the {{field|format}} placeholders, even parts the text around them
			if($index % 2 === 0){
				$out .= strtr($part, $exact);
				continue;
			}
			if(isset($exact[$part])){
				$out .= $exact[$part];
				continue;
			}
			$parsed = self::parse_placeholder(substr($part, 2, -2));
			$value  = $parsed ? call_user_func($formatted, $parsed[0], $parsed[1]) : NULL;
			$out   .= ($value === NULL) ? $part : $value;
		}
		return $out;
	}

	/**
	 * The event field a relation text stands for, when the text is one placeholder: "{{email}}" or "{{email|lower}}" gives "email".
	 * Used by "Update from Google Sheet" to know which field a column holds. Anything else gives the text without braces, like before.
	 * @since    3.9.0
	 * @param    string    $relation
	 * @return   string
	 */
	public static function relation_field($relation){
		$field = str_replace(array('{{', '}}'), '', (string) $relation);
		if(preg_match('/^' . trim(self::FORMATTED_PLACEHOLDER, '/') . '$/', trim((string) $relation))){
			$parsed = self::parse_placeholder($field);
			if($parsed){
				return $parsed[0];
			}
		}
		return $field;
	}

	/**
	 * Google reads every value as if it was typed into the sheet: "=..." becomes a live formula, "+880..." and "0171..." lose
	 * their first character. A leading apostrophe makes Google keep the value as text; it is not shown in the sheet.
	 * @since    3.9.0
	 * @param    string    $value
	 * @param    string    $format    Column format: "text" always keeps the value as text, "number" and "money" let numbers through.
	 * @return   string
	 */
	public static function safe_cell($value, $format = ''){
		$value = (string) $value;
		if($value === ''){
			return $value;
		}
		if($format === 'text'){
			return "'" . $value;
		}
		if(($format === 'number' OR $format === 'money') AND is_numeric($value)){
			return $value;
		}
		$asText = (preg_match('/^\s*[=+]/', $value)              # formula, or a phone number with its country code
			OR preg_match('/^\s*[-@].*[A-Za-z(]/s', $value)     # "-A1+..." and "@..." can be formulas too; "-5" stays a number
			OR preg_match('/^0\d{3,}$/', $value)                # phone number or postcode with a leading zero
			OR preg_match('/^\d{16,}$/', $value)                # a number this long would be rounded
			OR $value[0] === "'");                              # Google would eat this apostrophe
		return $asText ? "'" . $value : $value;
	}

	/**
	 * Fills the {{field}} placeholders of a formula the site owner typed in a cell, like =HYPERLINK("{{url}}").
	 * Event data can only become a value there: inside quotes its quotes are doubled, outside quotes anything but a number is quoted.
	 * @since    3.9.0
	 * @param    string      $formula
	 * @param    callable    $fill       function($placeholder): its value, or the same text when the field is unknown.
	 * @return   string
	 */
	public static function build_formula($formula, $fill){
		$out    = '';
		$quotes = 0;
		foreach(preg_split('/(\{\{[^{}]+\}\})/', $formula, -1, PREG_SPLIT_DELIM_CAPTURE) as $index => $part){
			if($index % 2 === 0){
				$quotes += substr_count($part, '"');
				$out    .= $part;
				continue;
			}
			$value = call_user_func($fill, $part);
			if($value !== $part AND ! ($quotes % 2 === 0 AND is_numeric($value))){
				$value = str_replace('"', '""', $value);
				$value = ($quotes % 2) ? $value : '"' . $value . '"';
			}
			$out .= $value;
		}
		return $out;
	}

	/**
	 * Builds the row that will be sent to Google Sheets:
	 * {{field}} placeholders in each column relation are replaced by event data, then formats are applied.
	 * {{field|format}} formats one field inside the cell (Professional); the column format then applies to the whole cell.
	 * A cell that starts with "=" or an apostrophe was typed that way by the site owner and stays a formula or text.
	 * Everything else goes through safe_cell(), so event data never becomes a formula.
	 * @since    3.9.0
	 * @param    array    $relation        column letter => relation text (or array).
	 * @param    array    $data            Event data.
	 * @param    array    $formats         column letter => format.
	 * @param    bool     $fieldFormats    Apply {{field|format}} formats. FALSE (free version) sends the plain value.
	 * @return   array    column letter => value
	 */
	public static function build_row($relation, $data, $formats = array(), $fieldFormats = TRUE){
		$placeholders = array();
		if(is_array($data)){
			foreach($data as $key => $value){
				$placeholders['{{' . $key . '}}'] = self::to_string($value);
			}
		}
		$formatted = function($field, $fieldFormatList) use ($data, $fieldFormats){
			if(! is_array($data) OR ! array_key_exists($field, $data)){
				return NULL;
			}
			$value = self::to_string($data[$field]);
			if($fieldFormats){
				foreach($fieldFormatList as $format){
					$value = self::format_value($value, $format);
				}
			}
			return $value;
		};
		$row = array();
		if(is_array($relation)){
			foreach($relation as $column => $value){
				$format = isset($formats[$column]) ? $formats[$column] : '';
				$value  = is_array($value) ? implode(', ', $value) : (string) $value;
				$fill   = function($text) use ($placeholders, $formatted){
					return Wpgsi_Rules::replace_placeholders($text, $placeholders, $formatted);
				};
				$typed  = substr(ltrim($value), 0, 1);
				if($typed === '=' AND $format !== 'text'){
					$row[$column] = self::format_value(self::build_formula($value, $fill), $format);
					continue;
				}
				# A cell with only {{field|text}} is plain text, like the column format
				if($fieldFormats AND preg_match('/^\s*\{\{[^{}]+\|\s*text\s*\}\}\s*$/', $value)){
					$format = 'text';
				}
				$cell         = self::format_value($fill($value), $format);
				$row[$column] = ($typed === "'") ? $cell : self::safe_cell($cell, $format);
			}
		}
		return $row;
	}

	/**
	 * WordPress often keeps "&" in titles and category names as "&amp;". A sheet needs the normal character.
	 * Only where it means the same in HTML ("&amp;lt;" stays), so a text that comes back from the sheet is not changed.
	 * @since    3.10.0
	 * @param    string    $text
	 * @return   string
	 */
	public static function plain_ampersands($text){
		return preg_replace('/&(?:amp|#0*38);(?!#?[a-z0-9]+;)/i', '&', (string) $text);
	}

	/**
	 * Sample event data for "Send test row": every {{field}} used in the relations gets a "Test field" value.
	 * For {{field|format}} the field is the part before the "|".
	 * @since    3.9.0
	 * @param    array    $relation
	 * @return   array
	 */
	public static function sample_data($relation){
		$data = array();
		if(! is_array($relation)){
			return $data;
		}
		foreach($relation as $value){
			if(is_string($value) AND preg_match_all('/\{\{([^}]+)\}\}/', $value, $matches)){
				foreach($matches[1] as $field){
					$parsed = self::parse_placeholder($field);
					if($parsed){
						$field = $parsed[0];
					}
					$data[$field] = 'Test ' . $field;
				}
			}
		}
		return $data;
	}

	/**
	 * Name of the worksheet (tab) a row goes to.
	 * @since    3.9.0
	 * @param    string    $baseName     The worksheet selected in the integration.
	 * @param    array     $options      Integration options.
	 * @param    array     $data         Event data.
	 * @param    int       $timestamp    Site time.
	 * @return   string
	 */
	public static function worksheet_name($baseName, $options, $data, $timestamp){
		$routing = isset($options['routing']) ? $options['routing'] : '';
		if($routing == 'monthly'){
			return self::clean_sheet_name($baseName . '-' . date('Y-m', (int) $timestamp), $baseName);
		}
		if($routing == 'field' AND ! empty($options['routingField'])){
			$value = (is_array($data) AND isset($data[$options['routingField']])) ? self::to_string($data[$options['routingField']]) : '';
			return self::clean_sheet_name($value, $baseName);
		}
		return $baseName;
	}

	/**
	 * Google sheet tab names can't contain [ ] : * ? / \ and are limited to 100 characters.
	 * @since    3.9.0
	 * @return   string
	 */
	public static function clean_sheet_name($name, $fallback = ''){
		$name = trim(preg_replace('/[\[\]:\*\?\/\\\\]+/', ' ', (string) $name));
		$name = trim(preg_replace('/\s+/', ' ', $name));
		if(function_exists('mb_substr')){
			$name = mb_substr($name, 0, 100, 'UTF-8');
		} else {
			$name = substr($name, 0, 100);
		}
		return ($name === '') ? (string) $fallback : $name;
	}

	/**
	 * Column letter to zero-based index. A => 0, Z => 25, AA => 26.
	 * @since    3.9.0
	 * @return   int     -1 when the letter is not valid.
	 */
	public static function column_index($letter){
		$letter = strtoupper(trim((string) $letter));
		if(! preg_match('/^[A-Z]{1,3}$/', $letter)){
			return -1;
		}
		$index = 0;
		for($i = 0; $i < strlen($letter); $i++){
			$index = $index * 26 + (ord($letter[$i]) - 64);
		}
		return $index - 1;
	}

	/**
	 * Shortcode column & row filters for the sheet table.
	 * columns: "A,C,D" or header names "Name,Price".
	 * filter : "Status=Active;Price>10". Operators: = != > < >= <= ~ (contains). Columns by letter or header name.
	 * @since    3.9.0
	 * @param    array     $rows       All rows, first row is the header.
	 * @param    string    $columns
	 * @param    string    $filter
	 * @return   array
	 */
	public static function filter_sheet_rows($rows, $columns = '', $filter = ''){
		if(! is_array($rows) OR empty($rows)){
			return array();
		}
		$rows   = array_values($rows);
		$header = is_array($rows[0]) ? array_values($rows[0]) : array();
		$body   = array_slice($rows, 1);
		# Row filters
		$filters = array();
		foreach(array_filter(array_map('trim', explode(';', (string) $filter))) as $rule){
			if(! preg_match('/^(.+?)\s*(!=|>=|<=|=|>|<|~)\s*(.*)$/', $rule, $parts)){
				continue;
			}
			$index = self::resolve_column($parts[1], $header);
			if($index >= 0){
				$filters[] = array($index, $parts[2], trim($parts[3]));
			}
		}
		if($filters){
			$body = array_values(array_filter($body, function($row) use ($filters){
				foreach($filters as $f){
					$cell = (is_array($row) AND isset($row[$f[0]])) ? html_entity_decode((string) $row[$f[0]], ENT_QUOTES, 'UTF-8') : '';
					if(! Wpgsi_Rules::filter_match($cell, $f[1], $f[2])){
						return FALSE;
					}
				}
				return TRUE;
			}));
		}
		# Column selection
		$indexes = array();
		foreach(array_filter(array_map('trim', explode(',', (string) $columns)), 'strlen') as $column){
			$index = self::resolve_column($column, $header);
			if($index >= 0){
				$indexes[] = $index;
			}
		}
		$result = array_merge(array($header), $body);
		if($indexes){
			foreach($result as $key => $row){
				$picked = array();
				foreach($indexes as $index){
					$picked[] = (is_array($row) AND isset($row[$index])) ? $row[$index] : '';
				}
				$result[$key] = $picked;
			}
		}
		return $result;
	}

	/**
	 * One shortcode filter comparison.
	 * @since    3.9.0
	 * @return   bool
	 */
	public static function filter_match($cell, $operator, $expected){
		switch($operator){
			case '=':  return self::compare($cell, 'equals', $expected);
			case '!=': return self::compare($cell, 'not_equals', $expected);
			case '~':  return self::compare($cell, 'contains', $expected);
			case '>':  return self::compare($cell, 'greater', $expected);
			case '<':  return self::compare($cell, 'less', $expected);
			case '>=': return self::compare($cell, 'greater', $expected) OR self::numbers_equal($cell, $expected) OR self::compare($cell, 'equals', $expected);
			case '<=': return self::compare($cell, 'less', $expected) OR self::numbers_equal($cell, $expected) OR self::compare($cell, 'equals', $expected);
		}
		return FALSE;
	}

	/**
	 * TRUE when both values are numbers and equal (so "10.0" equals "10").
	 * @since    3.9.0
	 * @return   bool
	 */
	public static function numbers_equal($a, $b){
		$a = self::to_number($a);
		$b = self::to_number($b);
		return is_numeric($a) AND is_numeric($b) AND (float) $a == (float) $b;
	}

	/**
	 * Column by header name (case-insensitive) first, then by letter.
	 * @since    3.9.0
	 * @return   int
	 */
	public static function resolve_column($column, $header){
		$column = trim((string) $column);
		foreach((array) $header as $index => $title){
			if(strtolower(trim(html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8'))) === strtolower($column)){
				return (int) $index;
			}
		}
		return self::column_index($column);
	}

	/**
	 * Atomically claims the right to send one row to one integration (duplicate-send prevention).
	 * INSERT IGNORE on the options table: option_name is a UNIQUE key, so MySQL lets exactly one
	 * concurrent request insert the claim. A claim older than $window seconds is taken over with a
	 * compare-and-swap UPDATE, which again only one request can win.
	 * @since    3.8.5
	 * @param    object    $wpdb            WordPress database object.
	 * @param    int       $integrationID
	 * @param    array     $row             The row about to be sent.
	 * @param    int       $window          Seconds during which an identical row counts as a duplicate.
	 * @param    int       $now             Current unix time.
	 * @return   bool      TRUE if this request may send the row, FALSE if it is a duplicate.
	 */
	public static function claim_send($wpdb, $integrationID, $row, $window, $now){
		$name = 'wpgsi_sent_' . md5($integrationID . '|' . json_encode($row));
		# Remove expired claims (older than one day), so the options table does not grow
		$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d", $wpdb->esc_like('wpgsi_sent_') . '%', $now - max($window, 86400)));
		# First claim: only one request can insert this row
		$inserted = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $name, (string) $now));
		if($inserted === 1){
			return TRUE;
		}
		# Claim exists: it is a duplicate unless the claim has expired
		$claimedAt = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name));
		if($claimedAt !== NULL AND ($now - (int) $claimedAt) >= $window){
			# Expired claim: compare-and-swap so only one request takes it over
			$updated = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", (string) $now, $name, $claimedAt));
			return $updated === 1;
		}
		return FALSE;
	}

	/**
	 * Seconds to wait before the next try of a failed queued row, or FALSE to give up.
	 * 1 min, 5 min, 15 min, 1 hour, 6 hours, then stop (6 tries in total).
	 * @since    3.9.0
	 * @param    int    $attempts    Tries made so far (1 after the first failure).
	 * @return   int|false
	 */
	public static function retry_delay($attempts){
		$delays = array(1 => 60, 2 => 300, 3 => 900, 4 => 3600, 5 => 21600);
		return isset($delays[(int) $attempts]) ? $delays[(int) $attempts] : FALSE;
	}

	/**
	 * Post type comparison. WordPress stores post types in lowercase (wpgsiIntegration becomes wpgsiintegration),
	 * so a strict === against the mixed-case name never matches.
	 * @since    3.9.0
	 * @return   bool
	 */
	public static function post_type_is($actual, $expected){
		return $actual !== FALSE AND $actual !== NULL AND $actual !== '' AND strtolower((string) $actual) === strtolower((string) $expected);
	}

	/**
	 * Two-way sync: should a row from the sheet be applied to WordPress?
	 * A conflict is when the WordPress item changed after the last sync (in either direction).
	 * @since    3.9.0
	 * @param    string    $mode          sheet (sheet always wins) | wordpress (WordPress wins) | newest (newest change wins)
	 * @param    int       $syncedAt      Unix time of the last sync of this item, 0 = never synced.
	 * @param    int       $wpChangedAt   Unix time WordPress last changed the item, 0 = unknown.
	 * @param    int       $sheetChangedAt Unix time the sheet row was last edited, 0 = unknown.
	 * @return   string    apply | skip
	 */
	public static function conflict_decision($mode, $syncedAt, $wpChangedAt, $sheetChangedAt){
		$syncedAt = (int) $syncedAt; $wpChangedAt = (int) $wpChangedAt; $sheetChangedAt = (int) $sheetChangedAt;
		# No conflict: sheet always wins, never synced before, or WordPress unchanged since the last sync
		if($mode !== 'wordpress' AND $mode !== 'newest'){
			return 'apply';
		}
		if(! $syncedAt OR ! $wpChangedAt OR $wpChangedAt <= $syncedAt){
			return 'apply';
		}
		if($mode === 'wordpress'){
			return 'skip';
		}
		# Newest wins. Without the row's edit time we can't tell, so the sheet wins (the old behaviour).
		if(! $sheetChangedAt){
			return 'apply';
		}
		return $sheetChangedAt >= $wpChangedAt ? 'apply' : 'skip';
	}

	# --------------------------------------------------------------------------------
	# Automatic update: the sheet updates the site on a schedule (Wpgsi_Sync)
	# --------------------------------------------------------------------------------

	/**
	 * "Every ..." choices of the automatic update: key => minutes. The ones under two hours are Professional.
	 * @since    3.10.0
	 * @return   array
	 */
	public static function sync_intervals(){
		return array(
			'5m' => 5, '15m' => 15, '30m' => 30, '1h' => 60,
			'2h' => 120, '6h' => 360, '12h' => 720,
		);
	}

	/**
	 * Cleans the settings of the automatic update.
	 * @since    3.10.0
	 * @param    mixed    $raw
	 * @param    bool     $professional    FALSE = the short intervals become "every 2 hours".
	 * @return   array    every ('' = off | 5m ... 12h | daily | weekly), time HH:MM, day 0 (Sunday) - 6, create, notify,
	 *                   conditions, mode (only = rows that match are used | skip = rows that match are left out),
	 *                   unfit (rows that are left out: wait = try again at every check | skip = forget the change)
	 */
	public static function sanitize_sync($raw, $professional = FALSE){
		$raw       = is_array($raw) ? $raw : array();
		$intervals = self::sync_intervals();
		$every     = (isset($raw['every']) AND is_string($raw['every'])) ? $raw['every'] : '';
		if(isset($intervals[$every])){
			if(! $professional AND $intervals[$every] < 120){
				$every = '2h';
			}
		} elseif($every !== 'daily' AND $every !== 'weekly'){
			$every = '';
		}
		$time = (isset($raw['time']) AND is_string($raw['time']) AND preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D', $raw['time'])) ? $raw['time'] : '03:00';
		$day  = (isset($raw['day']) AND is_numeric($raw['day'])) ? (int) $raw['day'] : 1;
		return array(
			'every'  => $every,
			'time'   => $time,
			'day'    => ($day >= 0 AND $day <= 6) ? $day : 1,
			'create' => ! empty($raw['create']),
			'notify' => ! empty($raw['notify']),
			'conditions' => self::sanitize_sync_conditions(isset($raw['conditions']) ? $raw['conditions'] : ''),
			'mode'   => (isset($raw['mode']) AND $raw['mode'] === 'skip') ? 'skip' : 'only',
			'unfit'  => (isset($raw['unfit']) AND $raw['unfit'] === 'skip') ? 'skip' : 'wait',
		);
	}

	/**
	 * When the automatic update runs next. "Daily" and "weekly" use the clock of the site, also when summer time starts or ends.
	 * @since    3.10.0
	 * @param    array           $sync        See sanitize_sync().
	 * @param    int             $now         Unix time.
	 * @param    DateTimeZone    $timezone    Timezone of the site.
	 * @return   int             Unix time, 0 when switched off.
	 */
	public static function next_sync($sync, $now, $timezone){
		$intervals = self::sync_intervals();
		if(isset($intervals[$sync['every']])){
			return $now + $intervals[$sync['every']] * 60;
		}
		if($sync['every'] !== 'daily' AND $sync['every'] !== 'weekly'){
			return 0;
		}
		list($hour, $minute) = array_map('intval', explode(':', $sync['time']));
		$next = new DateTime('@' . (int) $now);
		$next->setTimezone($timezone);
		$next->setTime($hour, $minute, 0);
		# At most a week further, and one day more when the time of today is over
		for($i = 0; $i < 8; $i++){
			if($next->getTimestamp() > $now AND ($sync['every'] === 'daily' OR (int) $next->format('w') === (int) $sync['day'])){
				break;
			}
			$next->modify('+1 day');
			$next->setTime($hour, $minute, 0);
		}
		return $next->getTimestamp();
	}

	/**
	 * Decides what the automatic update does with every row of the sheet.
	 * Only rows that changed in the sheet since the last run are used, so old rows never undo changes made in WordPress.
	 * A row of an item that was not in the sheet before is only remembered: it is usually a row this plugin just added.
	 * @since    3.10.0
	 * @param    array         $rows        Rows of the sheet, row 1 (titles) included; every row is a list of texts.
	 * @param    array         $columns     Column index => field, only the columns that hold one field.
	 * @param    int           $idColumn    Column index of the ID.
	 * @param    array|null    $known       ID => list of row marks from the last run, NULL on the first run.
	 * @param    array         $sent        IDs whose row was written by this plugin since the last run (ID => TRUE).
	 * @param    bool          $create      Rows without an ID become new items.
	 * @param    int           $limit       Most rows to update, and most items to create, in one run.
	 * @param    callable|null $fits        function($index, $id): does the row fit the conditions? ID 0 = a new row.
	 * @param    bool          $wait        TRUE = a changed row that does not fit is tried again next time, FALSE = its change is forgotten.
	 * @return   array         update, create and held (row index => mark), known (for the next run), counts
	 */
	public static function sync_plan($rows, $columns, $idColumn, $known, $sent = array(), $create = FALSE, $limit = 100, $fits = NULL, $wait = TRUE){
		$plan = array('update' => array(), 'create' => array(), 'held' => array(), 'known' => array(), 'counts' => array('rows' => 0, 'new' => 0, 'no_id' => 0, 'bad_id' => 0, 'waiting' => 0));
		foreach($rows as $index => $row){
			if($index === 0){
				continue;
			}
			$cells = self::sync_cells($row, $columns);
			if(implode('', $cells) === ''){
				continue;
			}
			$plan['counts']['rows']++;
			$mark = self::sync_mark($cells);
			$id   = isset($cells[$idColumn]) ? $cells[$idColumn] : '';
			if($id === ''){
				if(! $create OR ! is_array($known)){
					$plan['counts']['no_id']++;
				} elseif($fits AND ! call_user_func($fits, $index, 0)){
					$plan['held'][$index] = $mark;
				# A new item needs two requests, and Google allows 60 a minute
				} elseif(count($plan['create']) < min($limit, self::SYNC_NEW)){
					$plan['create'][$index] = $mark;
				} else {
					$plan['counts']['waiting']++;
				}
				continue;
			}
			if(! ctype_digit($id) OR (int) $id < 1){
				$plan['counts']['bad_id']++;
				continue;
			}
			$id = (int) $id;
			if(! isset($plan['known'][$id])){
				$plan['known'][$id] = array();
			}
			if(! is_array($known) OR ! isset($known[$id])){
				$plan['counts']['new'] += isset($sent[$id]) ? 0 : 1;
			} elseif(! in_array($mark, $known[$id], TRUE) AND ! isset($sent[$id])){
				if($fits AND ! call_user_func($fits, $index, $id)){
					$plan['held'][$index] = $mark;
					if($wait){
						# What was known stays known: the next run sees the change again, but not a row that was changed back
						$plan['known'][$id] = array_values(array_unique(array_merge($plan['known'][$id], $known[$id])));
						continue;
					}
				} elseif(count($plan['update']) >= $limit){
					# Not remembered, so the next run sees the change again
					$plan['counts']['waiting']++;
					continue;
				} else {
					$plan['update'][$index] = $mark;
				}
			}
			$plan['known'][$id][] = $mark;
		}
		return $plan;
	}

	/**
	 * Status of a post as people write it in a sheet: "publish", "Publish", "Published", or the name WordPress shows.
	 * @since    3.10.0
	 * @param    string   $text
	 * @param    array    $statuses    status => name in the language of the site
	 * @return   string   The status, '' when there is no such status.
	 */
	public static function post_status($text, $statuses){
		$text  = strtolower(trim((string) $text));
		$words = array('published' => 'publish', 'scheduled' => 'future', 'pending review' => 'pending');
		if(isset($statuses[$text])){
			return $text;
		}
		if(isset($words[$text], $statuses[$words[$text]])){
			return $words[$text];
		}
		foreach($statuses as $status => $name){
			if($text !== '' AND function_exists('mb_strtolower') AND mb_strtolower($name, 'UTF-8') === mb_strtolower(trim($text), 'UTF-8')){
				return (string) $status;
			}
		}
		return '';
	}

	/**
	 * A cell that shows an error, or a formula that is still loading. Google adds a reason: "#DIV/0! (Function DIVIDE ...)".
	 * @since    3.10.0
	 */
	public static function is_sheet_error($text){
		return (bool) preg_match('/^\s*(#(REF!|NAME\?|VALUE!|DIV\/0!|NUM!|NULL!|ERROR!|N\/A)(\s*\(.*)?|Loading\.\.\.)\s*$/sD', (string) $text);
	}

	/**
	 * The cells of a row that hold a field: column index => text.
	 * @since    3.10.0
	 */
	public static function sync_cells($row, $columns){
		$cells = array();
		foreach($columns as $column => $field){
			$cells[$column] = isset($row[$column]) ? trim((string) $row[$column]) : '';
		}
		return $cells;
	}

	/**
	 * Short mark of the cells of a row, 6 characters for each cell, to see what changed.
	 * @since    3.10.0
	 */
	public static function sync_mark($cells){
		return implode('', array_map(function($cell){ return substr(md5($cell), 0, 6); }, $cells));
	}

	/**
	 * Only the cells that changed since the last run, the others become "--" (leave it as it is).
	 * So an old stock number in the row does not come along with a new price.
	 * @since    3.10.0
	 * @param    array    $row         Cells of the row.
	 * @param    array    $columns     column index => field
	 * @param    int      $idColumn
	 * @param    array    $marks       What is known of this ID. When the ID was there more than once, all cells are used.
	 * @return   array
	 */
	public static function sync_changed_cells($row, $columns, $idColumn, $marks){
		$cells = self::sync_cells($row, $columns);
		$mark  = self::sync_mark($cells);
		if(count($marks) !== 1 OR strlen((string) reset($marks)) !== strlen($mark)){
			return $row;
		}
		$old = str_split((string) reset($marks), 6);
		$new = str_split($mark, 6);
		foreach(array_keys($cells) as $number => $column){
			if($column !== $idColumn AND $old[$number] === $new[$number]){
				$row[$column] = '--';
			}
		}
		return $row;
	}

	/**
	 * The first column whose title in the sheet is no longer the title that was saved with the integration, '' when all fit.
	 * A column that was added or moved in Google would put values in the wrong field.
	 * @since    3.10.0
	 * @param    array    $saved      Column index => saved title.
	 * @param    array    $titles     Row 1 of the sheet.
	 * @param    array    $columns    Column index => field, the columns to check.
	 * @return   string
	 */
	public static function sync_moved_column($saved, $titles, $columns){
		foreach($columns as $column => $field){
			$old = isset($saved[$column]) ? trim(html_entity_decode((string) $saved[$column], ENT_QUOTES, 'UTF-8')) : '';
			$new = isset($titles[$column]) ? trim((string) $titles[$column]) : '';
			if($old !== '' AND $old !== $new){
				return $old;
			}
		}
		return '';
	}

	/**
	 * Rules of the conditions of the automatic update. More than $operators, because sheet and site hold dates and lists.
	 * @since    3.10.0
	 */
	public static $syncOperators = array('equals', 'not_equals', 'contains', 'not_contains', 'one_of', 'greater', 'less', 'before', 'after', 'same_day', 'empty', 'not_empty');

	/**
	 * What a condition can look at: type => allowed keys, NULL = any text.
	 * column: a column of the row, by letter. row: any cell of the row. cell: one cell of the tab, like H1. item: the item on the site as it is now.
	 * tax: names of its categories, tags etc. meta: a custom field. site: the clock of the site. text: a typed text (right side only).
	 * @since    3.10.0
	 */
	public static function sync_sources(){
		return array(
			'column' => NULL,
			'row'    => array('any'),
			'cell'   => NULL,
			'item'   => array('post_title', 'post_status', 'post_excerpt', 'post_author', 'post_date', 'post_modified', 'thumbnail',
				'price', 'regular_price', 'sale_price', 'sku', 'stock_quantity', 'stock_status'),
			'tax'    => NULL,
			'meta'   => NULL,
			'site'   => array('date', 'time', 'weekday'),
			'text'   => NULL,
		);
	}

	/**
	 * Cleans the conditions of the automatic update.
	 * A list of groups; every group is a list of conditions. A row fits when all conditions of one group are true.
	 * @since    3.10.0
	 * @param    mixed    $raw    The list, or the same as JSON.
	 * @return   array|false      FALSE when a condition is not complete. It is never left out silently: then more rows would update the site.
	 */
	public static function sanitize_sync_conditions($raw){
		if($raw === NULL OR $raw === ''){
			return array();
		}
		$raw = is_string($raw) ? json_decode($raw, TRUE) : $raw;
		if(! is_array($raw) OR count($raw) > 20){
			return FALSE;
		}
		$groups = array();
		foreach($raw as $list){
			if(! is_array($list) OR count($list) > 20){
				return FALSE;
			}
			$group = array();
			foreach($list as $condition){
				if(! is_array($condition) OR ! isset($condition['left'], $condition['operator']) OR ! in_array($condition['operator'], self::$syncOperators, TRUE)){
					return FALSE;
				}
				$clean = array('left' => self::clean_sync_side($condition['left']), 'operator' => $condition['operator']);
				if(! $clean['left'] OR $clean['left']['type'] === 'text'){
					return FALSE;
				}
				if($condition['operator'] !== 'empty' AND $condition['operator'] !== 'not_empty'){
					$clean['right'] = isset($condition['right']) ? self::clean_sync_side($condition['right']) : FALSE;
					if(! $clean['right']){
						return FALSE;
					}
				}
				$group[] = $clean;
			}
			if($group){
				$groups[] = $group;
			}
		}
		return $groups;
	}

	# One side of a condition: type, key, and the title of a column. FALSE when it is not complete
	private static function clean_sync_side($side){
		$sources = self::sync_sources();
		if(! is_array($side) OR ! isset($side['type'], $side['key']) OR ! is_string($side['type']) OR ! array_key_exists($side['type'], $sources)){
			return FALSE;
		}
		$clean = array('type' => $side['type'], 'key' => substr(self::clean_cell($side['key']), 0, 1000));
		if($clean['key'] === '' OR ($sources[$side['type']] !== NULL AND ! in_array($clean['key'], $sources[$side['type']], TRUE))){
			return FALSE;
		}
		if($side['type'] === 'column'){
			$clean['key'] = strtoupper($clean['key']);
			if(self::column_index($clean['key']) < 0){
				return FALSE;
			}
			$clean['title'] = isset($side['title']) ? self::clean_cell($side['title']) : '';
		}
		if($side['type'] === 'cell'){
			$clean['key'] = strtoupper(str_replace('$', '', $clean['key']));
			if(! preg_match('/^[A-Z]{1,3}[1-9][0-9]{0,6}$/D', $clean['key'])){
				return FALSE;
			}
		}
		return $clean;
	}

	/**
	 * Finds the columns the conditions use in the sheet as it is now. A column that was moved is found by its title.
	 * @since    3.10.0
	 * @param    array    $groups    See sanitize_sync_conditions().
	 * @param    array    $titles    Row 1 of the sheet.
	 * @return   array    array(the groups with the letters of now, title of the first column that is gone or '')
	 */
	public static function sync_condition_columns($groups, $titles){
		$titles = array_map(array(__CLASS__, 'clean_cell'), $titles);
		foreach($groups as $g => $group){
			foreach($group as $c => $condition){
				foreach(array('left', 'right') as $name){
					if(! isset($condition[$name]) OR $condition[$name]['type'] !== 'column' OR $condition[$name]['title'] === ''){
						continue;
					}
					$title = $condition[$name]['title'];
					$index = self::column_index($condition[$name]['key']);
					if(isset($titles[$index]) AND $titles[$index] === $title){
						continue;
					}
					$found = array_keys($titles, $title, TRUE);
					if(count($found) !== 1){
						return array($groups, $title);
					}
					$groups[$g][$c][$name]['key'] = self::column_letter($found[0]);
				}
			}
		}
		return array($groups, '');
	}

	/**
	 * May a row update the site? No conditions: every row may.
	 * @since    3.10.0
	 * @param    array                $groups      See sanitize_sync_conditions().
	 * @param    callable             $values      function($side): list of texts of one side of a condition.
	 * @param    DateTimeImmutable    $now         The clock of the site.
	 * @param    bool                 $dayFirst    05/06/2026 is 5 June (TRUE) or May 6 (FALSE).
	 * @param    string               $mode        only = a row is used when it matches | skip = a row is used when it does not match.
	 * @return   bool                 TRUE when the row may update the site.
	 */
	public static function check_sync_conditions($groups, $values, $now, $dayFirst = FALSE, $mode = 'only'){
		foreach($groups as $group){
			$fits = TRUE;
			foreach($group as $condition){
				$right = isset($condition['right']) ? call_user_func($values, $condition['right']) : array();
				if(! self::sync_compare(call_user_func($values, $condition['left']), $condition['operator'], $right, $now, $dayFirst)){
					$fits = FALSE;
					break;
				}
			}
			if($fits){
				return $mode !== 'skip';
			}
		}
		return ! $groups OR $mode === 'skip';
	}

	/**
	 * Compares two lists of texts, like the categories of a post with the cell of a row.
	 * "is" is true when one text of the left is one of the right; "is not" is the opposite. Upper and lower case are the same.
	 * @since    3.10.0
	 */
	public static function sync_compare($left, $operator, $right, $now, $dayFirst = FALSE){
		$clean = function($list){
			return array_values(array_filter(array_map(function($text){
				$text = trim((string) $text);
				return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
			}, $list), 'strlen'));
		};
		$left  = $clean($left);
		$right = $clean($right);
		switch($operator){
			case 'empty':        return ! $left;
			case 'not_empty':    return (bool) $left;
			case 'not_equals':   return ! self::sync_compare($left, 'equals', $right, $now, $dayFirst);
			case 'not_contains': return ! self::sync_compare($left, 'contains', $right, $now, $dayFirst);
			case 'one_of':       return self::sync_compare($left, 'equals', explode(',', implode(',', $right)), $now, $dayFirst);
		}
		# Two empty cells are the same
		if($operator === 'equals' AND ! $left AND ! $right){
			return TRUE;
		}
		foreach($left as $a){
			foreach($right as $b){
				if(self::sync_compare_one($a, $operator, $b, $now, $dayFirst)){
					return TRUE;
				}
			}
		}
		return FALSE;
	}

	private static function sync_compare_one($a, $operator, $b, $now, $dayFirst){
		switch($operator){
			case 'equals':
				# 10 and 10.00 are the same number, but 007 is not 7
				$number = '/^-?(0|[1-9][0-9]*)(\.[0-9]+)?$/D';
				return $a === $b OR (preg_match($number, $a) AND preg_match($number, $b) AND (float) $a === (float) $b);
			case 'contains':
				return strpos($a, $b) !== FALSE;
			case 'greater':
			case 'less':
				return self::compare($a, $operator, $b);
			case 'before':
			case 'after':
			case 'same_day':
				$a = self::sync_date($a, $now, $dayFirst);
				$b = self::sync_date($b, $now, $dayFirst);
				if(! $a OR ! $b){
					return FALSE;
				}
				# Without a time on both sides, whole days are compared
				$format = ($operator === 'same_day' OR ! $a[1] OR ! $b[1]) ? 'Ymd' : 'YmdHis';
				$order  = strcmp($a[0]->format($format), $b[0]->format($format));
				return ($operator === 'before') ? $order < 0 : (($operator === 'after') ? $order > 0 : $order === 0);
		}
		return FALSE;
	}

	/**
	 * Reads a date or a time as people write it in a sheet: 2026-12-31, 31.12.2026 14:30, 12/31/2026, 09:00, 31 Dec 2026, today, 7 days ago, +2 weeks.
	 * @since    3.10.0
	 * @param    string               $text
	 * @param    DateTimeImmutable    $now
	 * @param    bool                 $dayFirst    For 05/06/2026.
	 * @return   array|false          array(DateTimeImmutable, has a time), FALSE when it is not a date
	 */
	public static function sync_date($text, $now, $dayFirst = FALSE){
		$text = strtolower(trim((string) $text));
		if($text === 'now'){
			return array($now, TRUE);
		}
		if(preg_match('/^(today|tomorrow|yesterday)$/D', $text)){
			return array($now->modify($text), FALSE);
		}
		if(preg_match('/^[+-]?\s*[0-9]{1,4} (minute|hour|day|week|month|year)s?( ago)?$/D', $text, $found)){
			return array($now->modify($text), $found[1] === 'minute' OR $found[1] === 'hour');
		}
		# The time at the end
		$hour = 0; $minute = 0; $second = 0; $timed = FALSE;
		if(preg_match('/(?:^|[ t])([0-9]{1,2}):([0-9]{2})(?::([0-9]{2})(?:\.[0-9]+)?)? ?(am|pm)?$/D', $text, $found)){
			$timed  = TRUE;
			$hour   = (int) $found[1];
			$minute = (int) $found[2];
			$second = isset($found[3]) ? (int) $found[3] : 0;
			if(! empty($found[4])){
				$hour = $hour % 12 + ($found[4] === 'pm' ? 12 : 0);
			}
			if($hour > 23 OR $minute > 59 OR $second > 59){
				return FALSE;
			}
			$text = trim(substr($text, 0, -strlen($found[0])));
			if($text === ''){
				return array($now->setTime($hour, $minute, $second), TRUE);
			}
		}
		if(preg_match('/^([0-9]{4})[-\/.]([0-9]{1,2})[-\/.]([0-9]{1,2})$/D', $text, $found)){
			list(, $year, $month, $day) = array_map('intval', $found);
		} elseif(preg_match('/^([0-9]{1,2})([-\/.])([0-9]{1,2})\2([0-9]{4})$/D', $text, $found)){
			$year  = (int) $found[4];
			$day   = (int) $found[1];
			$month = (int) $found[3];
			if($month > 12 OR ($found[2] === '/' AND ! $dayFirst AND $day <= 12)){
				list($day, $month) = array($month, $day);
			}
		} elseif(preg_match('/[a-z]{3}/', $text) AND preg_match('/[0-9]{4}/', $text) AND ($parsed = date_parse($text)) AND ! $parsed['error_count'] AND ! $parsed['warning_count'] AND $parsed['year'] AND $parsed['month'] AND $parsed['day']){
			$year  = $parsed['year'];
			$month = $parsed['month'];
			$day   = $parsed['day'];
		} else {
			return FALSE;
		}
		return checkdate($month, $day, $year) ? array($now->setDate($year, $month, $day)->setTime($hour, $minute, $second), $timed) : FALSE;
	}

	# 0 => A, 26 => AA. The opposite of column_index()
	public static function column_letter($index){
		$letter = '';
		for($number = $index + 1; $number > 0; $number = (int) (($number - 1) / 26)){
			$letter = chr(65 + ($number - 1) % 26) . $letter;
		}
		return $letter;
	}

	# --------------------------------------------------------------------------------
	# Small internal helpers
	# --------------------------------------------------------------------------------

	public static function to_string($value){
		if(is_array($value) OR is_object($value)){
			$flat = array();
			foreach((array) $value as $item){
				$flat[] = (is_array($item) OR is_object($item)) ? json_encode($item) : (string) $item;
			}
			return implode(', ', $flat);
		}
		if(is_bool($value)){
			return $value ? '1' : '';
		}
		return (string) $value;
	}

	public static function to_number($value){
		$clean = preg_replace('/[^0-9.\-]/', '', (string) $value);
		return ($clean === '' OR $clean === '-' OR $clean === '.') ? '' : $clean;
	}

	public static function format_date($value, $format){
		$value = trim((string) $value);
		if($value === ''){
			return $value;
		}
		$timestamp = (ctype_digit($value) AND strlen($value) >= 9) ? (int) $value : strtotime($value);
		return ($timestamp === FALSE) ? $value : date($format, $timestamp);
	}

	/**
	 * JSON for a post field or meta. Tags and ampersands are written as \u003C etc., so WordPress's HTML filters leave them alone.
	 * WordPress removes one level of backslashes when saving: always pass the result through wp_slash().
	 * @since    3.9.0
	 */
	public static function to_json($data){
		return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP);
	}

	/**
	 * Text of a cell, a column title or a tab name: one line, everything else is kept (<, & and % are normal text in a sheet).
	 * It is not HTML-safe: escape it when showing it.
	 * @since    3.9.0
	 */
	public static function clean_cell($value){
		return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', is_scalar($value) ? (string) $value : ''));
	}

	public static function clean_text($value){
		$value = is_scalar($value) ? (string) $value : '';
		$value = strip_tags($value);
		$value = preg_replace('/[\r\n\t\0]+/', ' ', $value);
		return trim($value);
	}
}
