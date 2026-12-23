<?php
/**
 * "Automatic" tab of the page "Update this site from your Google Sheet": the sheet updates the site on a schedule.
 * Included by wpgsi-remoteUpdate.php, which sets $id. Logic: admin/class-wpgsi-sync.php.
 * @since      3.10.0
 */
if(! defined('ABSPATH')){
	exit;
}
if(! Wpgsi_Sync::possible($id)){
	echo "<p>" . esc_html__('The automatic update works for posts, pages, custom post types and products. For this integration, use the menu in the sheet.', 'wpgsi') . "</p>";
	return;
}
$wpgsiSync         = Wpgsi_Sync::settings($id);
$wpgsiSyncResult   = Wpgsi_Sync::last_result($id);
$wpgsiSyncNext     = (int) get_post_meta($id, 'wpgsi_sync_next', TRUE);
$wpgsiProfessional = Wpgsi_Sync::professional();
$wpgsiIntervals    = Wpgsi_Rules::sync_intervals();
$wpgsiSyncState    = Wpgsi_Sync::state($id);
?>
<div class="wpgsi-sync">
	<p><?php esc_html_e('The plugin reads your sheet at the times you choose. The rows you changed there update this site. No code, nothing to click.', 'wpgsi'); ?></p>

	<?php if($wpgsiSyncState !== 'off'){
		$wpgsiDateTime = get_option('date_format') . ' ' . get_option('time_format');
		$wpgsiWords    = array('on' => __('On', 'wpgsi'), 'paused' => __('Paused', 'wpgsi'), 'failed' => __('Not working', 'wpgsi')); ?>
		<form class="wpgsi-box wpgsi-status is-<?php echo esc_attr($wpgsiSyncState); ?>" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
			<?php wp_nonce_field('wpgsi_sync_' . $id); ?>
			<input type="hidden" name="action" value="wpgsi_sync_now">
			<input type="hidden" name="id" value="<?php echo absint($id); ?>">
			<h2><span class="wpgsi-state"><?php echo esc_html($wpgsiWords[$wpgsiSyncState]); ?></span> <?php echo esc_html(Wpgsi_Sync::when_text($id)); ?></h2>
			<?php if($wpgsiSyncState === 'paused'){ ?>
				<p><?php esc_html_e('"Update from sheet" is switched off in the list. Save this page to switch it on again.', 'wpgsi'); ?></p>
			<?php } ?>
			<?php if($wpgsiSyncResult){ ?>
				<p id="wpgsiSyncResult"><strong><?php echo esc_html(sprintf(__('Last check, %s:', 'wpgsi'), wp_date($wpgsiDateTime, $wpgsiSyncResult['time']))); ?></strong> <?php echo esc_html($wpgsiSyncResult['message']); ?></p>
			<?php } ?>
			<p class="wpgsi-status-actions">
				<button type="submit" class="button" id="wpgsiSyncNow"><?php esc_html_e('Check now', 'wpgsi'); ?></button>
				<?php if($wpgsiSyncNext AND $wpgsiSyncState !== 'paused'){ ?>
					<span><?php echo esc_html(sprintf(__('Next check: %s', 'wpgsi'), wp_date($wpgsiDateTime, $wpgsiSyncNext))); ?></span>
				<?php } ?>
				<a href="<?php echo esc_url(admin_url('admin.php?page=wpgsi-settings&action=log&integration=' . absint($id))); ?>"><?php esc_html_e('Open the log', 'wpgsi'); ?></a>
			</p>
		</form>
	<?php } ?>

	<form class="wpgsi-box" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
		<?php wp_nonce_field('wpgsi_sync_' . $id); ?>
		<input type="hidden" name="action" value="wpgsi_save_sync">
		<input type="hidden" name="id" value="<?php echo absint($id); ?>">
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="wpgsiSyncEvery"><?php esc_html_e('Check the sheet', 'wpgsi'); ?></label></th>
				<td>
					<select id="wpgsiSyncEvery" name="sync[every]">
						<option value=""><?php esc_html_e('Never (off)', 'wpgsi'); ?></option>
						<?php foreach(Wpgsi_Sync::choices() as $wpgsiKey => $wpgsiLabel){
							$wpgsiLocked = (! $wpgsiProfessional AND isset($wpgsiIntervals[$wpgsiKey]) AND $wpgsiIntervals[$wpgsiKey] < 120); ?>
							<option value="<?php echo esc_attr($wpgsiKey); ?>" <?php selected($wpgsiSync['every'], $wpgsiKey); ?> <?php disabled($wpgsiLocked); ?>><?php echo esc_html($wpgsiLocked ? sprintf(__('%s (Professional)', 'wpgsi'), $wpgsiLabel) : $wpgsiLabel); ?></option>
						<?php } ?>
					</select>
					<span id="wpgsiSyncDay">
						<label for="wpgsiSyncDaySelect"><?php esc_html_e('on', 'wpgsi'); ?></label>
						<select id="wpgsiSyncDaySelect" name="sync[day]">
							<?php global $wp_locale;
							for($wpgsiDay = 0; $wpgsiDay < 7; $wpgsiDay++){
								$wpgsiWeekday = ($wpgsiDay + (int) get_option('start_of_week')) % 7; ?>
								<option value="<?php echo absint($wpgsiWeekday); ?>" <?php selected($wpgsiSync['day'], $wpgsiWeekday); ?>><?php echo esc_html($wp_locale->get_weekday($wpgsiWeekday)); ?></option>
							<?php } ?>
						</select>
					</span>
					<span id="wpgsiSyncTime">
						<label for="wpgsiSyncTimeInput"><?php esc_html_e('at', 'wpgsi'); ?></label>
						<input type="time" id="wpgsiSyncTimeInput" name="sync[time]" value="<?php echo esc_attr($wpgsiSync['time']); ?>">
						<span class="description"><?php echo esc_html(sprintf(__('It is now %s on this site.', 'wpgsi'), wp_date('H:i'))); ?></span>
					</span>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e('Which rows', 'wpgsi'); ?></th>
				<td>
					<?php if($wpgsiProfessional){
						$wpgsiTitles = $this->sync->sheet_titles($id);
						$wpgsiForm   = Wpgsi_Sync::condition_form($id, $wpgsiTitles) + array(
							'id'     => absint($id),
							'ajax'   => admin_url('admin-ajax.php'),
							'titles' => (object) array_combine(array_map(array('Wpgsi_Rules', 'column_letter'), array_keys($wpgsiTitles)), $wpgsiTitles),
						);
						wp_enqueue_script('wpgsi-conditions', plugins_url('js/wpgsi-conditions.js', dirname(__FILE__)), array(), WPGSI_VERSION . '.' . filemtime(dirname(__DIR__) . '/js/wpgsi-conditions.js'), TRUE); ?>
						<?php $wpgsiMode = $wpgsiSync['conditions'] ? $wpgsiSync['mode'] : 'all'; ?>
						<fieldset class="wpgsi-modes">
							<legend class="screen-reader-text"><?php esc_html_e('Which rows', 'wpgsi'); ?></legend>
							<label><input type="radio" name="sync[mode]" value="all" <?php checked($wpgsiMode, 'all'); ?>> <?php esc_html_e('Every row I change updates this site', 'wpgsi'); ?></label>
							<label><input type="radio" name="sync[mode]" value="only" <?php checked($wpgsiMode, 'only'); ?>> <?php esc_html_e('Only update a row when ...', 'wpgsi'); ?></label>
							<label><input type="radio" name="sync[mode]" value="skip" <?php checked($wpgsiMode, 'skip'); ?>> <?php esc_html_e('Skip a row when ...', 'wpgsi'); ?></label>
						</fieldset>
						<div id="wpgsiConditions" data-form="<?php echo esc_attr(wp_json_encode($wpgsiForm)); ?>"></div>
						<input type="hidden" id="wpgsiConditionsField" name="sync[conditions]" value="<?php echo esc_attr(wp_json_encode($wpgsiSync['conditions'] ? $wpgsiSync['conditions'] : array())); ?>">
						<div id="wpgsiConditionsExtra" hidden>
							<p id="wpgsiConditionsWords" aria-live="polite"></p>
							<p class="wpgsi-unfit">
								<label for="wpgsiSyncUnfit"><?php esc_html_e('Skipped rows', 'wpgsi'); ?></label>
								<select id="wpgsiSyncUnfit" name="sync[unfit]">
									<option value="wait" <?php selected($wpgsiSync['unfit'], 'wait'); ?>><?php esc_html_e('are tried again at every check', 'wpgsi'); ?></option>
									<option value="skip" <?php selected($wpgsiSync['unfit'], 'skip'); ?>><?php esc_html_e('stay skipped until I change them again', 'wpgsi'); ?></option>
								</select>
							</p>
							<p><button type="button" class="button" id="wpgsiConditionsTest"><?php esc_html_e('Test on the sheet', 'wpgsi'); ?></button> <span class="description"><?php esc_html_e('Shows which rows would be used now. Changes nothing.', 'wpgsi'); ?></span></p>
							<div id="wpgsiConditionsResult" aria-live="polite"></div>
						</div>
					<?php } elseif($wpgsiSync['conditions'] !== array()){ ?>
						<p><?php esc_html_e('Your saved conditions still work. To change them you need the Professional version.', 'wpgsi'); ?></p>
						<label><input type="checkbox" name="removeConditions" value="1"> <?php esc_html_e('Remove the conditions: every row I change updates this site', 'wpgsi'); ?></label>
					<?php } else { ?>
						<p class="description"><?php esc_html_e('Every row you change updates this site. With the Professional version you can set conditions, for example: skip a row when the column "Ready" is not "yes".', 'wpgsi'); ?></p>
					<?php } ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e('New rows', 'wpgsi'); ?></th>
				<td>
					<label><input type="checkbox" name="sync[create]" value="1" <?php checked($wpgsiSync['create']); ?>> <?php esc_html_e('Make a new item from a row that has a title but no ID', 'wpgsi'); ?></label>
					<p class="description"><?php esc_html_e('The ID of the new item is written in the sheet. It is a draft, unless the row has another status.', 'wpgsi'); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e('Problems', 'wpgsi'); ?></th>
				<td><label><input type="checkbox" name="sync[notify]" value="1" <?php checked($wpgsiSync['notify']); ?>> <?php esc_html_e('Send me an email when it stops working', 'wpgsi'); ?></label></td>
			</tr>
		</table>
		<p><button type="submit" class="button button-primary" id="wpgsiSyncSave"><?php esc_html_e('Save', 'wpgsi'); ?></button></p>
	</form>

	<div class="wpgsi-guide-step">
		<h2><?php esc_html_e('Good to know', 'wpgsi'); ?></h2>
		<ul class="ul-disc">
			<li><?php esc_html_e('The sheet needs a column with the ID of the item.', 'wpgsi'); ?></li>
			<li><?php esc_html_e('The first check only remembers your rows. After that, only rows you change in the sheet update the site. Old rows never undo what you changed in WordPress.', 'wpgsi'); ?></li>
			<li><?php esc_html_e('If an item was changed here and in the sheet between two checks, the change made here wins when the plugin sent it to the sheet.', 'wpgsi'); ?></li>
			<?php if($wpgsiProfessional){ ?>
				<li><?php esc_html_e('Conditions can use every column of the sheet, also one you add just for this, like "Ready".', 'wpgsi'); ?></li>
			<?php } ?>
			<li><?php esc_html_e('Deleting a row in the sheet deletes nothing on this site.', 'wpgsi'); ?></li>
			<li><?php echo esc_html(sprintf(__('One check updates at most %1$d items and makes at most %2$d new ones. The rest follows in the next check.', 'wpgsi'), Wpgsi_Sync::LIMIT, Wpgsi_Rules::SYNC_NEW)); ?></li>
			<li><?php esc_html_e('On a site with few visitors a check can be a little late, because WordPress only looks at the clock when someone visits.', 'wpgsi'); ?></li>
		</ul>
	</div>
</div>
<script>
	// The day and the time are only for "Every day" and "Every week"
	(function(){
		var every = document.getElementById('wpgsiSyncEvery');
		function show(){
			document.getElementById('wpgsiSyncDay').hidden  = every.value !== 'weekly';
			document.getElementById('wpgsiSyncTime').hidden = every.value !== 'weekly' && every.value !== 'daily';
		}
		every.addEventListener('change', show);
		show();
	})();
</script>
