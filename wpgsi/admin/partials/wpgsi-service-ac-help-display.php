<?php
/**
 * Step-by-step guide: how to get the Google service account key.
 * Screenshots are in admin/css/service-account/ (December 2026). The red numbers in a picture are the numbers in its list.
 * Never show a real key in a screenshot.
 * @link       javmah.com
 * @since      1.0.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin/partials
 */
if(! defined('ABSPATH')){ exit; }

$settingsLink = "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings')) . "' target='_blank'>";
$healthLink   = "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-settings&action=health')) . "' target='_blank'>";
# A link to Google that opens in a new tab
$google       = function($url){
	return "<a href='" . esc_url($url) . "' target='_blank' rel='noopener'>";
};

$steps = array(
	array(
		'title' => __('Create a Google project', 'wpgsi'),
		'text'  => __('A project is like a folder in Google Cloud. It is free and you do not need a credit card.', 'wpgsi'),
		'link'  => array('https://console.cloud.google.com/projectcreate', __('Open the "New Project" page', 'wpgsi')),
		'image' => '1-new-project.png',
		'list'  => array(
			__('Type a <b>Project name</b>, for example <code>Spreadsheet Integration</code>.', 'wpgsi'),
			__('Click <b>Create</b>.', 'wpgsi'),
		),
		'note'  => __('Sign in with your Google account if Google asks. On your first visit Google also asks you to accept its terms.', 'wpgsi'),
	),
	array(
		'title' => __('Select your new project', 'wpgsi'),
		'text'  => __('Wait a few seconds. A message opens at the top right when the project is ready.', 'wpgsi'),
		'image' => '2-select-project.png',
		'list'  => array(
			__('Click <b>Select Project</b>.', 'wpgsi'),
		),
		'note'  => __('No message? Click the bell icon at the top right.', 'wpgsi'),
	),
	array(
		'title' => __('Turn on the Google Drive API', 'wpgsi'),
		'text'  => __('The plugin needs it to find your spreadsheets.', 'wpgsi'),
		'link'  => array('https://console.cloud.google.com/apis/library/drive.googleapis.com', __('Open the Google Drive API page', 'wpgsi')),
		'image' => '3-drive-api.png',
		'list'  => array(
			__('Check that the name of <b>your new project</b> is shown here. If not, click it and choose your project.', 'wpgsi'),
			__('Click <b>Enable</b> and wait until the page changes.', 'wpgsi'),
		),
	),
	array(
		'title' => __('Turn on the Google Sheets API', 'wpgsi'),
		'text'  => __('The plugin needs it to read and write rows. You need both APIs, so do not skip this step.', 'wpgsi'),
		'link'  => array('https://console.cloud.google.com/apis/library/sheets.googleapis.com', __('Open the Google Sheets API page', 'wpgsi')),
		'image' => '4-sheets-api.png',
		'list'  => array(
			__('Check that the name of <b>your new project</b> is shown here.', 'wpgsi'),
			__('Click <b>Enable</b> and wait until the page changes.', 'wpgsi'),
		),
	),
	array(
		'title' => __('Open the service accounts page', 'wpgsi'),
		'text'  => __('A service account is a robot user with its own email address. Your website uses it to open your spreadsheets.', 'wpgsi'),
		'link'  => array('https://console.cloud.google.com/iam-admin/serviceaccounts', __('Open the "Service accounts" page', 'wpgsi')),
		'image' => '5-service-accounts.png',
		'list'  => array(
			__('Click <b>Create service account</b>.', 'wpgsi'),
		),
		'note'  => __('If Google asks you to choose a project first, choose your new project.', 'wpgsi'),
	),
	array(
		'title' => __('Create the service account', 'wpgsi'),
		'image' => '6-create-account.png',
		'list'  => array(
			__('Type a <b>Service account name</b>, for example <code>wordpress-sheets</code>. Google fills in the ID for you.', 'wpgsi'),
			__('Click <b>Create and close</b>. You can leave everything else empty.', 'wpgsi'),
		),
	),
	array(
		'title' => __('Open the service account', 'wpgsi'),
		'image' => '7-open-account.png',
		'list'  => array(
			__('Click the <b>email address</b> of your new service account.', 'wpgsi'),
		),
	),
	array(
		'title' => __('Add a key', 'wpgsi'),
		'text'  => __('The key is like a password for the service account.', 'wpgsi'),
		'image' => '8-add-key.png',
		'list'  => array(
			__('Click the <b>Keys</b> tab.', 'wpgsi'),
			__('Click <b>Add key</b>.', 'wpgsi'),
			__('Click <b>Create new key</b>.', 'wpgsi'),
		),
	),
	array(
		'title' => __('Download the key', 'wpgsi'),
		'image' => '9-json-key.png',
		'list'  => array(
			__('Choose <b>JSON</b>.', 'wpgsi'),
			__('Click <b>Create</b>. A file is saved on your computer, usually in the <b>Downloads</b> folder.', 'wpgsi'),
		),
		'note'  => __('Keep this file private, like a password. Do not send it to anyone, and do not put it in a screenshot or a support message.', 'wpgsi'),
	),
	array(
		'title' => __('Paste the key into the plugin', 'wpgsi'),
		'text'  => __('Open the downloaded file with a text editor, for example Notepad (Windows) or TextEdit (Mac). Select everything (Ctrl + A, on a Mac Cmd + A) and copy it (Ctrl + C, on a Mac Cmd + C).', 'wpgsi'),
		'image' => '10-paste-key.png',
		'list'  => array(
			__('In WordPress, click <b>Spreadsheet Integrations</b>.', 'wpgsi'),
			/* translators: 1: opening link tag, 2: closing link tag */
			sprintf(__('Click %1$sSettings%2$s.', 'wpgsi'), $settingsLink, '</a>'),
			__('Paste the text into the box. It must start with <code>{</code>', 'wpgsi'),
			__('It must end with <code>}</code>. Do not change anything in between.', 'wpgsi'),
			__('Click <b>Save key</b>.', 'wpgsi'),
		),
	),
	array(
		'title' => __('Check that it works', 'wpgsi'),
		'image' => '11-saved.png',
		'list'  => array(
			__('This is the <b>email address of your service account</b>. Copy it, you need it in the next step.', 'wpgsi'),
			__('<b>Connected</b> means that Google accepted your key.', 'wpgsi'),
			/* translators: 1: opening link tag, 2: closing link tag */
			sprintf(__('If something does not work, open the %1$shealth check%2$s. It shows what is wrong.', 'wpgsi'), $healthLink, '</a>'),
		),
	),
	array(
		'title' => __('Share your spreadsheet with the service account', 'wpgsi'),
		'text'  => __('The plugin can only see the spreadsheets that you share. Open your spreadsheet in Google Sheets and click the <b>Share</b> button at the top right. Do this for every spreadsheet you want to use.', 'wpgsi'),
		'image' => '12-share-sheet.png',
		'list'  => array(
			__('Paste the <b>email address of your service account</b> and press Enter.', 'wpgsi'),
			__('Choose <b>Editor</b>.', 'wpgsi'),
			__('Remove the check mark from <b>Notify people</b>. A service account cannot read emails.', 'wpgsi'),
			__('Click <b>Share</b>. If Google asks whether you want to share anyway, say yes.', 'wpgsi'),
		),
		'hint'  => TRUE,
	),
);

$problems = array(
	__('The list of spreadsheets is empty', 'wpgsi')
		=> __('Share your spreadsheet with the service account (last step). Then wait 5 minutes or click "Refresh list".', 'wpgsi'),
	__('The Settings page says "Not connected"', 'wpgsi')
		=> __('Copy the whole key file again, from <code>{</code> to <code>}</code>. Also check that the date and time of your server are correct.', 'wpgsi'),
	__('Google says that an API is not enabled', 'wpgsi')
		=> __('Do steps 3 and 4 again. Make sure that you use the same project as for the service account.', 'wpgsi'),
	__('Google does not let you create a key', 'wpgsi')
		=> __('Some companies and schools block keys. Ask the person who manages your Google account, or use a personal Gmail account.', 'wpgsi'),
);

# Bold, code and links
$allowed = array('b' => array(), 'code' => array(), 'a' => array('href' => array(), 'target' => array(), 'rel' => array()));
?>
<div class='wrap'>
	<h1 class="wp-heading-inline"><?php esc_html_e('How to get your Google service account key', 'wpgsi'); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url(admin_url('admin.php?page=wpgsi-settings')); ?>">&larr; <?php esc_html_e('Settings', 'wpgsi'); ?></a>
	<hr class="wp-header-end">

	<div class="wpgsi-guide">
		<p>
			<?php esc_html_e('With this key your website can write to your Google Sheets. It is free, and you do this only once.', 'wpgsi'); ?><br>
			<?php esc_html_e('Use a computer, not a phone. The red numbers in the pictures match the numbers in the text.', 'wpgsi'); ?>
		</p>

		<?php foreach($steps as $index => $step): ?>
			<div id="step_<?php echo (int) ($index + 1); ?>" class="wpgsi-guide-step">
				<h2>
					<?php
						/* translators: 1: step number, 2: number of steps, 3: title of the step */
						echo esc_html(sprintf(__('Step %1$d of %2$d: %3$s', 'wpgsi'), $index + 1, count($steps), $step['title']));
					?>
				</h2>
				<?php if(! empty($step['text'])): ?>
					<p><?php echo wp_kses($step['text'], $allowed); ?></p>
				<?php endif; ?>
				<?php if(! empty($step['link'])): ?>
					<p><?php echo wp_kses($google($step['link'][0]), $allowed) . esc_html($step['link'][1]) . '</a>'; ?> <span class="dashicons dashicons-external"></span></p>
				<?php endif; ?>
				<ol>
					<?php foreach($step['list'] as $item): ?>
						<li><?php echo wp_kses($item, $allowed); ?></li>
					<?php endforeach; ?>
				</ol>
				<?php if(! empty($step['note'])): ?>
					<p><b><?php esc_html_e('Note:', 'wpgsi'); ?></b> <?php echo wp_kses($step['note'], $allowed); ?></p>
				<?php endif; ?>
				<?php if(! empty($step['hint'])): ?>
					<p><?php echo $this->common->wpgsi_share_hint(); # escaped in the method ?></p>
				<?php endif; ?>
				<img loading="lazy" src="<?php echo esc_url(plugins_url('../css/service-account/' . $step['image'], __FILE__)); ?>" alt="<?php echo esc_attr($step['title']); ?>">
			</div>
		<?php endforeach; ?>

		<div class="wpgsi-guide-step">
			<h2><?php esc_html_e('Done! Now create your first integration', 'wpgsi'); ?></h2>
			<p><a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=wpgsi&action=new')); ?>"><?php esc_html_e('New integration', 'wpgsi'); ?></a></p>
		</div>

		<div class="wpgsi-guide-step">
			<h2><?php esc_html_e('If something goes wrong', 'wpgsi'); ?></h2>
			<ul class="ul-disc">
				<?php foreach($problems as $problem => $answer): ?>
					<li><b><?php echo esc_html($problem); ?>:</b> <?php echo wp_kses($answer, $allowed); ?></li>
				<?php endforeach; ?>
			</ul>
			<p>
				<?php
					/* translators: 1: opening link tag, 2: closing link tag */
					echo wp_kses(sprintf(__('Still stuck? %1$sCreate a support ticket%2$s and tell us the number of the step.', 'wpgsi'), "<a href='" . esc_url(admin_url('admin.php?page=wpgsi-contact')) . "'>", '</a>'), $allowed);
				?>
			</p>
		</div>

		<div class="wpgsi-guide-step">
			<h2><?php esc_html_e('Video', 'wpgsi'); ?></h2>
			<p>
				<?php esc_html_e('The video shows the same steps in 2 minutes.', 'wpgsi'); ?>
				<a href="https://youtu.be/EkBZoeV6me0" target="_blank" rel="noopener"><?php esc_html_e('Open it on YouTube', 'wpgsi'); ?></a>
			</p>
			<iframe title="<?php esc_attr_e('Video', 'wpgsi'); ?>" width="560" height="315" src="https://www.youtube.com/embed/EkBZoeV6me0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
		</div>
	</div>
</div>
