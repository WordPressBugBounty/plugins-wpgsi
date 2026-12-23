<?php

/**
 * Provide a admin area view for the plugin
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       javmah.com
 * @since      3.6.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin/partials
 */
?>

<!-- This file should primarily consist of HTML with a little bit of PHP. -->
<div class='wrap'>
	<h1 class='wp-heading-inline'><?php 
esc_html_e( "Update this site from your Google Sheet", "wpgsi" );
?></h1>
	<a class='page-title-action' href='<?php 
echo esc_url( admin_url( 'admin.php?page=wpgsi' ) );
?>'>&larr; <?php 
esc_html_e( 'All integrations', 'wpgsi' );
?></a>
	<hr class='wp-header-end'>
	<?php 
# Two ways: the menu in the sheet (needs the script), or automatic, on a schedule
$wpgsiWay = ( (isset( $_GET['way'] ) and $_GET['way'] === 'automatic') ? 'automatic' : 'menu' );
$wpgsiUrl = admin_url( 'admin.php?page=wpgsi&action=remoteUpdate&id=' . absint( $id ) );
?>
	<p><?php 
echo esc_html( sprintf( __( 'For the integration "%s". There are two ways, and you can use both.', 'wpgsi' ), html_entity_decode( $integrationsTitle, ENT_QUOTES, 'UTF-8' ) ) );
?></p>
	<nav class="nav-tab-wrapper wpgsi-ways" aria-label="<?php 
esc_attr_e( 'Ways to update', 'wpgsi' );
?>">
		<a id="wpgsiWayMenu" class="nav-tab<?php 
echo ( $wpgsiWay === 'menu' ? ' nav-tab-active' : '' );
?>" href="<?php 
echo esc_url( $wpgsiUrl );
?>"><?php 
esc_html_e( '1. With a click in the sheet', 'wpgsi' );
?></a>
		<a id="wpgsiWayAutomatic" class="nav-tab<?php 
echo ( $wpgsiWay === 'automatic' ? ' nav-tab-active' : '' );
?>" href="<?php 
echo esc_url( $wpgsiUrl . '&way=automatic' );
?>"><?php 
esc_html_e( '2. Automatically', 'wpgsi' );
?></a>
	</nav>
	<?php 
if ( $wpgsiWay === 'automatic' ) {
    require plugin_dir_path( __FILE__ ) . 'wpgsi-sync.php';
    echo "</div>";
    return;
}
?>
	<p><?php 
esc_html_e( 'You add a small script to your sheet once. Then a menu in the sheet sends its rows to this site.', 'wpgsi' );
?></p>
    <?php 
# Google's servers call the site, so a site on this computer can't be reached
if ( isset( $_SERVER['REMOTE_ADDR'] ) and in_array( $_SERVER['REMOTE_ADDR'], array('localhost', '127.0.0.1', '::1') ) ) {
    echo "<div class='notice notice-warning inline'><p>" . esc_html__( 'This site runs on your own computer (localhost), and Google cannot reach it there. The steps below work once the site is online.', 'wpgsi' ) . "</p></div>";
}
# The switch in the list
if ( !get_post_meta( $id, 'remoteUpdateStatus', TRUE ) ) {
    echo "<div class='notice notice-info inline'><p>" . esc_html__( 'Updates from the sheet are still switched off for this integration. Switch on "Update from sheet" in the list when you are ready.', 'wpgsi' ) . "</p></div>";
}
# Name of the tab as it can stand between double quotes in the script
$sheetInCode = substr( json_encode( html_entity_decode( $Worksheet, ENT_QUOTES, 'UTF-8' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), 1, -1 );
?>
    <div class="wpgsi-guide">
        <div class='wpgsi-box'>
            <h2><?php 
esc_html_e( 'Before you start', 'wpgsi' );
?></h2>
            <ul class='ul-disc'>
                <li><?php 
esc_html_e( 'Make a backup of your site first. One click can change many items.', 'wpgsi' );
?></li>
                <li><?php 
esc_html_e( 'The sheet needs a column with the ID of the item (post, product, order or user ID). Without it nothing is updated.', 'wpgsi' );
?></li>
                <li><?php 
esc_html_e( 'It is safer to make a separate integration for updates, with only the ID and the fields you want to change.', 'wpgsi' );
?></li>
                <li><?php 
esc_html_e( 'Update no more than 100 items at a time.', 'wpgsi' );
?></li>
                <li><?php 
esc_html_e( 'Do not use it on a multisite network.', 'wpgsi' );
?></li>
                <li><?php 
esc_html_e( 'Switch off "Update from sheet" in the list when you do not use it.', 'wpgsi' );
?></li>
                <li><?php 
echo esc_html__( 'If something goes wrong, the reason is in the log.', 'wpgsi' ) . " <a href='" . esc_url( admin_url( 'admin.php?page=wpgsi-settings&action=log&status=error' ) ) . "'>" . esc_html__( 'Open the log', 'wpgsi' ) . "</a>";
?></li>
            </ul>
        </div>

        <div class='wpgsi-box'>
            <h2><?php 
esc_html_e( 'Step 1: copy this code', 'wpgsi' );
?></h2>
            <p><?php 
esc_html_e( 'Do not change anything in it, and do not share it: it holds the key that lets your sheet update this site.', 'wpgsi' );
?></p>
            <p><button type="button" class="button button-primary" onclick="copyCodeFunc(this)"><?php 
esc_html_e( 'Copy code', 'wpgsi' );
?></button></p>
<?php 
# Professional: improved Apps Script (all rows / selected rows, change tracking for two-way sync, clear errors)
$wpgsiProTemplate = FALSE;
if ( !$wpgsiProTemplate ) {
    ?>
<pre class='wpgsi-code'><code id='appScriptCode'>
    function onOpen(){
        var ui = SpreadsheetApp.getUi();
        ui.createMenu("Update Site").addItem("<?php 
    echo $integrationsTitle;
    ?>", "menuCallBackFunc").addToUi();
    }

    function menuCallBackFunc(){
        // Getting sheet information and data
        var sheet     = SpreadsheetApp.openById("<?php 
    echo $SpreadsheetID;
    ?>").getSheetByName("<?php 
    echo esc_html( $sheetInCode );
    ?>");
        var sheetData = sheet.getDataRange().getValues();
        // ***if you wish to skip the first row, uncomment the below line and comment on the previous line;
        // var sheetData = sheet.getRange(2,1,sheet.getLastRow()-1,sheet.getLastColumn()).getValues();
        var token     = "<?php 
    echo $userToken;
    ?>";
        var JSONdata  = JSON.stringify({"token": token,"sheetData": sheetData});
        // Processing data for HTTP request
        var options   = {
            "contentType"  : "application/json",
            "method"       : "post",
            "payload"      : JSONdata 
        }; 
        // URL
        var acceptUrl = "<?php 
    echo get_site_url() . '/wp-json/wpgsi/accept';
    ?>";
        // initiate request 
        var acceptResponse = UrlFetchApp.fetch( acceptUrl, options);
        // Converting getContentText() into JSON 
        var acceptResponseJSON = JSON.parse(acceptResponse.getContentText());
        // Check to see Data is saved in the option database 
        if(acceptResponseJSON['code'] && acceptResponseJSON['code'] == 200){
            // Keeping log
            console.log("SUCCESS: Site successfully saved the data to the Option table.");
            // request for update loop starts
            for(let i = 1; i < 10; i++){
                var updateResponse      = UrlFetchApp.fetch("<?php 
    echo get_site_url() . '/wp-json/wpgsi/update' . '?token=' . $userToken;
    ?>");
                var updateResponseJSON  = JSON.parse(updateResponse.getContentText());
                // Breaking the update request Loop if Update successfully completed
                if(updateResponseJSON['code'] && updateResponseJSON['code'] == 202){
                    // Showing popup notification 
                    SpreadsheetApp.getUi().alert("SUCCESS: Update success completed. Please see your plugin log for more information.");
                    console.log( "SUCCESS: Update success completed. Please see your plugin log for more information.");
                    break; 
                }
                // if error on updating data 
                if(updateResponseJSON['code'] && updateResponseJSON['code'] == 501){
                    // Showing popup notification 
                    SpreadsheetApp.getUi().alert("ERROR: error on update. Please see your plugin log for more information.");
                    console.log( "ERROR: error on update. Please see your plugin log for more information.");
                    console.log( updateResponseJSON );
                    break; 
                }
                // *remember some updateResponseJSON will be 201 code, thats are updating... done response is 202
                // Wait for 9 second
                Utilities.sleep(9000);
            }
        }else{
            console.log("ERROR : Data didn't saved in the site, Please see your plugin log for more information.");
            // Showing popup notification 
            SpreadsheetApp.getUi().alert("ERROR : Data didn't saved in the site, Please see your plugin log for more information.");
        }
    }
</code>
</pre>
<?php 
}
?>
        </div>

        <div class='wpgsi-box'>
            <h2><?php 
esc_html_e( 'Step 2: put the code in your sheet', 'wpgsi' );
?></h2>
            <?php 
# Text of each step => its pictures in admin/css/update/
$wpgsiSheetLink = "<a target='_blank' rel='noopener noreferrer' href='" . esc_url( 'https://docs.google.com/spreadsheets/d/' . $SpreadsheetID . '/edit#gid=' . $WorksheetID ) . "'>" . $Spreadsheet . " &rsaquo; " . $Worksheet . "</a>";
$wpgsiSteps = array(
    array(sprintf( __( 'Open your Google Sheet: %s', 'wpgsi' ), $wpgsiSheetLink ), array()),
    array(__( 'In the menu of the sheet, click <b>Extensions</b>, then <b>Apps Script</b>.', 'wpgsi' ), array(2)),
    array(__( 'The Apps Script editor opens in a new tab.', 'wpgsi' ), array(3)),
    array(__( 'Click <b>Untitled project</b> at the top and give the project a name.', 'wpgsi' ), array()),
    array(__( 'Delete the code that is already there, so the editor is empty.', 'wpgsi' ), array(4)),
    array(__( 'Paste the code you copied in step 1, then save the project.', 'wpgsi' ), array(5)),
    array(__( 'Click <b>Run</b>. Google asks for your permission.', 'wpgsi' ), array(6)),
    array(__( 'Allow it, so the script can read this sheet and call your site.', 'wpgsi' ), array(
        7,
        8,
        9,
        10
    )),
    array(__( 'Go back to your Google Sheet and reload it. There is a new menu called <b>Update Site</b>. Use it to update this site; a message tells you when it is done.', 'wpgsi' ), array(11))
);
echo "<ol>";
foreach ( $wpgsiSteps as $wpgsiStep ) {
    echo "<li>" . wp_kses( $wpgsiStep[0], array(
        'b' => array(),
        'a' => array(
            'href'   => array(),
            'target' => array(),
            'rel'    => array(),
        ),
    ) );
    foreach ( $wpgsiStep[1] as $wpgsiPicture ) {
        echo "<img loading='lazy' src='" . esc_url( plugins_url( '../css/update/' . $wpgsiPicture . '_update.PNG', __FILE__ ) ) . "' alt='" . esc_attr( wp_strip_all_tags( $wpgsiStep[0] ) ) . "'>";
    }
    echo "</li>";
}
echo "</ol>";
?>
        </div>
    </div>
	
    <script>
        // Copies the Apps Script code (textContent, so &lt; etc. are copied as real characters)
        function copyCodeFunc(button) {
            var code = document.getElementById("appScriptCode");
            var done = function(){ button.innerText = "<?php 
echo esc_js( __( 'Copied', 'wpgsi' ) );
?>"; };
            // Browsers only give the clipboard to https sites and localhost. Everywhere else the old way works
            var old  = function(){
                var box   = document.createElement("textarea");
                box.value = code.textContent.trim();
                document.body.appendChild(box);
                box.select();
                var copied = document.execCommand("copy");
                box.remove();
                if(copied){
                    done();
                } else {
                    window.getSelection().selectAllChildren(code);
                }
            };
            if(navigator.clipboard){
                navigator.clipboard.writeText(code.textContent.trim()).then(done, old);
            } else {
                old();
            }
        }
    </script>
				
</div>
