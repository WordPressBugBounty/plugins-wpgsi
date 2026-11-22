<?php

/**
 * The new / edit integration form, shared by both pages.
 * Three steps: 1 source and sheet, 2 columns (one line per sheet column, "+ Field" inserts a placeholder, row preview), 3 options (Professional).
 * The page sets $wpgsiFormEdit (TRUE on the edit page) before including this file.
 * @since      3.9.0
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$wpgsiFormEdit = !empty( $wpgsiFormEdit );
$wpgsiListUrl = admin_url( 'admin.php?page=wpgsi' );
?>
<div class="wrap wpgsi-form">
	<h1 class="wp-heading-inline"><?php 
echo ( $wpgsiFormEdit ? esc_html__( 'Edit integration', 'wpgsi' ) : esc_html__( 'New integration', 'wpgsi' ) );
?></h1>
	<a class="page-title-action wpgsi-back" href="<?php 
echo esc_url( $wpgsiListUrl );
?>">&larr; <?php 
esc_html_e( 'All integrations', 'wpgsi' );
?></a>
	<hr class="wp-header-end">

	<div id="vuejs-app-div">
		<form action="<?php 
echo esc_url( admin_url( 'admin-post.php' ) );
?>" method="post">
			<?php 
wp_nonce_field( 'wpgsi_save_integration_action', 'wpgsi_nonce' );
?>
			<input type="hidden" name="action" value="wpgsi_Integration">
			<?php 
if ( $wpgsiFormEdit ) {
    ?>
				<input type="hidden" name="status" value="edit_Integration">
				<input type="hidden" name="ID" value="<?php 
    echo esc_attr( ( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ) );
    ?>">
			<?php 
} else {
    ?>
				<input type="hidden" name="status" value="new_Integration">
			<?php 
}
?>
			<!-- Hidden fields, filled by the Vue app -->
			<input type="hidden" name="DataSource"    v-model="DataSource">
			<input type="hidden" name="Worksheet"     v-model="Worksheet">
			<input type="hidden" name="WorksheetID"   v-model="WorksheetID">
			<input type="hidden" name="Spreadsheet"   v-model="Spreadsheet">
			<input type="hidden" name="SpreadsheetID" v-model="SpreadsheetID">

			<!-- 1. Source and sheet -->
			<div class="postbox wpgsi-card">
				<div class="postbox-header"><h2><span class="wpgsi-step">1</span> <?php 
esc_html_e( 'Source and sheet', 'wpgsi' );
?></h2></div>
				<div class="inside">
					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><label for="wpgsiTitle"><?php 
esc_html_e( 'Title', 'wpgsi' );
?></label></th>
								<td><input type="text" id="wpgsiTitle" class="regular-text" name="IntegrationTitle" v-model="IntegrationTitle" placeholder="<?php 
esc_attr_e( 'New users to sheet', 'wpgsi' );
?>" required="required"></td>
							</tr>
							<tr>
								<th scope="row"><label for="DataSourceID"><?php 
esc_html_e( 'When this happens', 'wpgsi' );
?></label></th>
								<td>
									<select name="DataSourceID" id="DataSourceID" v-model="DataSourceID" @change="DataSourceFunc($event)" class="regular-text" required="required">
										<option value=""><?php 
esc_html_e( 'Choose an event', 'wpgsi' );
?></option>
										<option :value="value" v-for="(name, value) in DataSourceTitles">{{ name }}</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="SpreadsheetAndWorksheetID"><?php 
esc_html_e( 'Send to', 'wpgsi' );
?></label></th>
								<td>
									<select name="SpreadsheetAndWorksheet" id="SpreadsheetAndWorksheetID" v-model="SpreadsheetWorksheet" @change="SpreadsheetAndWorksheetChange($event)" class="regular-text" required="required">
										<option value=""><?php 
esc_html_e( 'Choose a spreadsheet and worksheet', 'wpgsi' );
?></option>
										<option :value="value" v-for="(name, value) in DisplaySheets">{{ name }}</option>
									</select>
									<span class="spinner" :class="{ 'is-active': DisplayIcon }"></span>
									<?php 
$shareHint = $this->common->wpgsi_share_hint();
if ( $shareHint ) {
    ?>
										<p class="description"><?php 
    esc_html_e( 'Not in the list?', 'wpgsi' );
    ?> <?php 
    echo $shareHint;
    ?></p>
									<?php 
}
?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<!-- 2. Columns -->
			<div class="postbox wpgsi-card" v-if="ok">
				<div class="postbox-header">
					<h2><span class="wpgsi-step">2</span> <?php 
esc_html_e( 'Columns', 'wpgsi' );
?></h2>
					<span class="wpgsi-card-note"><?php 
esc_html_e( 'Type text, add fields with "+ Field", or leave a column empty.', 'wpgsi' );
?></span>
				</div>
				<table class="widefat striped wpgsi-map">
					<thead>
						<tr>
							<th class="wpgsi-map-col"><?php 
esc_html_e( 'Sheet column', 'wpgsi' );
?></th>
							<th><?php 
esc_html_e( 'Value', 'wpgsi' );
?></th>
							<?php 
?>
						</tr>
					</thead>
					<tbody>
						<tr v-for="(value, name) in WorksheetColumnsTitle">
							<td class="wpgsi-map-col"><span class="wpgsi-letter">{{ name }}</span> {{ value }}</td>
							<td>
								<div class="wpgsi-value">
									<input type="text" :id="'Relation_' + name" :name="'Relation[' + name + ']'" v-model="Relations[name]" @blur="rememberCaret(name, $event)" placeholder="<?php 
esc_attr_e( 'Empty: column is left blank', 'wpgsi' );
?>">
									<select class="wpgsi-add-field" @change="insertField(name, $event)" :aria-label="'<?php 
echo esc_js( __( 'Add a field to column', 'wpgsi' ) );
?> ' + name">
										<option value=""><?php 
esc_html_e( '+ Field', 'wpgsi' );
?></option>
										<option v-for="(dataName, dataIndex) in DataSourceFields[DataSourceID]" :value="dataIndex">{{ dataName }}</option>
									</select>
								</div>
								<input type="hidden" :id="'ColumnTitle_' + name" :name="'ColumnTitle[' + name + ']'" :value="value">
							</td>
							<?php 
?>
						</tr>
					</tbody>
				</table>
				<div class="wpgsi-preview">
					<span class="wpgsi-preview-label"><span class="dashicons dashicons-visibility" aria-hidden="true"></span> <?php 
esc_html_e( 'Row preview', 'wpgsi' );
?></span>
					<span v-for="cell in RowPreview" class="wpgsi-preview-cell" :class="{ 'is-empty': ! cell.parts.length }">
						<b>{{ cell.column }}</b>
						<template v-for="part in cell.parts">
							<span v-if="part.type === 'text'" class="wpgsi-preview-text">{{ part.text }}</span>
							<span v-else class="wpgsi-chip" :class="{ 'has-format': part.format }">
								&lsaquo;{{ part.label }}&rsaquo;
								<?php 
?>
							</span>
						</template>
						<span v-if="! cell.parts.length"><?php 
esc_html_e( 'blank', 'wpgsi' );
?></span>
						<em v-if="cell.cellFormat">{{ cell.cellFormat }}</em>
					</span>
					<?php 
?>
				</div>
			</div>

			<?php 
require plugin_dir_path( __FILE__ ) . 'wpgsi-integration-options.php';
?>

			<p class="submit" v-if="ok">
				<input class="button button-primary" type="submit" name="saveRelation" value="<?php 
esc_attr_e( 'Save integration', 'wpgsi' );
?>">
				<a class="wpgsi-cancel" href="<?php 
echo esc_url( $wpgsiListUrl );
?>"><?php 
esc_html_e( 'Cancel', 'wpgsi' );
?></a>
			</p>
		</form>
	</div>
</div>
