<?php

/**
 * The new / edit integration form, shared by both pages: a sheet editor.
 * Row 1 shows the titles of the Google Sheet, row 2 is the row the integration sends, the rows below are examples.
 * Nothing is written to the Google Sheet from here. Vue app: admin/js/wpgsi-admin.js, logic: admin/js/wpgsi-form-core.js.
 * The page sets $wpgsiFormEdit (TRUE on the edit page) before including this file.
 * @since      3.9.0
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$wpgsiFormEdit = !empty( $wpgsiFormEdit );
$wpgsiListUrl = admin_url( 'admin.php?page=wpgsi' );
$wpgsiShareHint = $this->common->wpgsi_share_hint( '@click="refreshSpreadsheets()" :disabled="Refreshing"' );
?>
<div class="wrap wpgsi-form">
	<h1 class="wp-heading-inline"><?php 
echo ( $wpgsiFormEdit ? esc_html__( 'Edit integration', 'wpgsi' ) : esc_html__( 'New integration', 'wpgsi' ) );
?></h1>
	<a class="page-title-action" href="<?php 
echo esc_url( $wpgsiListUrl );
?>">&larr; <?php 
esc_html_e( 'All integrations', 'wpgsi' );
?></a>
	<hr class="wp-header-end">

	<p id="wpgsiFormWait"><span class="spinner is-active"></span> <?php 
esc_html_e( 'Opening the editor…', 'wpgsi' );
?></p>
	<div id="vuejs-app-div" v-cloak>
		<form class="wpgsi-sheet" action="<?php 
echo esc_url( admin_url( 'admin-post.php' ) );
?>" method="post" novalidate @submit="submitForm($event)">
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
			<input type="hidden" name="DataSource"    :value="DataSource">
			<input type="hidden" name="DataSourceID"  :value="DataSourceID">
			<input type="hidden" name="Worksheet"     :value="Worksheet">
			<input type="hidden" name="WorksheetID"   :value="WorksheetID">
			<input type="hidden" name="Spreadsheet"   :value="Spreadsheet">
			<input type="hidden" name="SpreadsheetID" :value="SpreadsheetID">
			<template v-for="(title, letter) in WorksheetColumnsTitle">
				<input type="hidden" :name="'ColumnTitle[' + letter + ']'" :value="title">
				<input type="hidden" :name="'Relation[' + letter + ']'" :value="relation(letter)">
			</template>

			<!-- Title and actions -->
			<div class="wpgsi-sheet-head">
				<label class="wpgsi-sheet-title">
					<span class="screen-reader-text"><?php 
esc_html_e( 'Title', 'wpgsi' );
?></span>
					<input type="text" id="wpgsiTitle" name="IntegrationTitle" v-model="IntegrationTitle" :title="IntegrationTitle" placeholder="<?php 
esc_attr_e( 'Name this integration', 'wpgsi' );
?>" @keydown.enter.prevent>
				</label>
				<span class="wpgsi-sheet-message" :class="{ 'is-error': Message.error }" role="status">{{ Message.text }}</span>
				<a class="wpgsi-cancel" href="<?php 
echo esc_url( $wpgsiListUrl );
?>"><?php 
esc_html_e( 'Cancel', 'wpgsi' );
?></a>
				<?php 
if ( $wpgsiFormEdit ) {
    ?>
					<button type="button" class="button" @click="sendTestRow()" :disabled="Dirty || Sending" :title="Dirty ? Text.saveFirst : ''"><?php 
    esc_html_e( 'Send test row', 'wpgsi' );
    ?></button>
				<?php 
}
?>
				<button type="submit" class="button button-primary" name="saveRelation" value="1"><?php 
echo ( $wpgsiFormEdit ? esc_html__( 'Save changes', 'wpgsi' ) : esc_html__( 'Save integration', 'wpgsi' ) );
?></button>
			</div>

			<!-- When ... happens, add a row to ... -->
			<div class="wpgsi-sentence">
				<span><?php 
esc_html_e( 'When', 'wpgsi' );
?></span>
				<span class="wpgsi-menu">
					<button type="button" class="button wpgsi-menu-button" id="wpgsiEventButton" @click.stop="toggleMenu('event')" :aria-expanded="OpenMenu === 'event' ? 'true' : 'false'"><span>{{ EventLabel || Text.chooseEvent }}</span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
					<span class="wpgsi-menu-box" v-if="OpenMenu === 'event'" @click.stop>
						<wpgsi-picker :groups="EventGroups" :selected="DataSourceID" :placeholder="Text.searchEvents" :empty="Text.nothingFound" @pick="pickEvent"></wpgsi-picker>
					</span>
				</span>
				<span><?php 
esc_html_e( 'happens, add a row to', 'wpgsi' );
?></span>
				<span class="wpgsi-menu">
					<button type="button" class="button wpgsi-menu-button" id="wpgsiSheetButton" @click.stop="toggleMenu('sheet')" :aria-expanded="OpenMenu === 'sheet' ? 'true' : 'false'"><span>{{ Spreadsheet || Text.chooseSpreadsheet }}</span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
					<span class="wpgsi-menu-box" v-if="OpenMenu === 'sheet'" @click.stop>
						<wpgsi-picker :groups="SpreadsheetGroups" :selected="SpreadsheetID" :placeholder="Text.searchSpreadsheets" :empty="Text.nothingFound" @pick="pickSpreadsheet"></wpgsi-picker>
						<?php 
if ( $wpgsiShareHint ) {
    ?>
							<span class="wpgsi-menu-note"><?php 
    esc_html_e( 'Not in the list?', 'wpgsi' );
    ?> <?php 
    echo $wpgsiShareHint;
    ?></span>
						<?php 
}
?>
					</span>
				</span>
				<span v-if="Worksheet"><?php 
esc_html_e( 'on the tab', 'wpgsi' );
?> <strong>{{ TargetTab }}</strong></span>
				<span class="spinner" :class="{ 'is-active': Loading || Sending || Refreshing }"></span>
			</div>
			<?php 
if ( !wpgsi_fs()->can_use_premium_code() ) {
    ?>
				<p class="wpgsi-licence-note" v-if="NeedsLicence">
					<?php 
    esc_html_e( 'Events of this plugin are sent by the Professional version only. You can save this integration, but no rows are added without a licence.', 'wpgsi' );
    ?>
					<a href="<?php 
    echo esc_url( wpgsi_fs()->get_upgrade_url() );
    ?>"><?php 
    esc_html_e( 'See the Professional version', 'wpgsi' );
    ?></a>
				</p>
			<?php 
}
?>

			<!-- Toolbar -->
			<div class="wpgsi-toolbar">
				<button type="button" class="button" @click="matchColumns()" :disabled="! ready" :title="ready ? '' : FieldsHint"><?php 
esc_html_e( 'Match columns for me', 'wpgsi' );
?></button>
				<?php 
?>
				<button type="button" class="button" @click="setRelation(ActiveColumn, '')" :disabled="! ready || ! relation(ActiveColumn)"><?php 
esc_html_e( 'Clear cell', 'wpgsi' );
?></button>
				<button type="button" class="button wpgsi-toolbar-end" @click="reloadTitles()" :disabled="! SpreadsheetID || Loading" title="<?php 
esc_attr_e( 'Read row 1 of the Google Sheet again', 'wpgsi' );
?>"><?php 
esc_html_e( 'Reload titles', 'wpgsi' );
?></button>
			</div>

			<!-- Value of the selected cell -->
			<div class="wpgsi-bar">
				<span class="wpgsi-bar-cell">{{ ready ? ActiveColumn + '2' : '' }}</span>
				<label for="wpgsiBar"><?php 
esc_html_e( 'Value', 'wpgsi' );
?></label>
				<input type="text" id="wpgsiBar" :value="ready ? relation(ActiveColumn) : ''" @input="setRelation(ActiveColumn, $event.target.value)" @blur="rememberCaret($event)" @keydown.enter.prevent="moveCell(1)" @keydown.esc="focusCell(ActiveColumn)" :disabled="! ready" :placeholder="ready ? Text.barHint : ''" autocomplete="off">
			</div>

			<div class="wpgsi-main">
				<div class="wpgsi-grid-side" :class="{ 'has-start': ! ready }">
					<div class="wpgsi-grid-scroll">
						<table class="wpgsi-grid" :style="{ width: GridWidth }">
							<thead>
								<tr>
									<th scope="col" class="wpgsi-grid-row"><span class="screen-reader-text"><?php 
esc_html_e( 'Row', 'wpgsi' );
?></span></th>
									<th scope="col" v-for="column in GridColumns" :class="{ 'is-active': ready && column.letter === ActiveColumn }">{{ column.letter }}<span v-if="Options.upsertKey === column.letter"> &middot; <?php 
esc_html_e( 'key', 'wpgsi' );
?></span></th>
								</tr>
							</thead>
							<tbody>
								<tr class="wpgsi-grid-titles">
									<th scope="row" class="wpgsi-grid-row">1 <span><?php 
esc_html_e( 'Titles', 'wpgsi' );
?></span></th>
									<td v-for="column in GridColumns" :title="column.title"><div>{{ column.title }}</div></td>
								</tr>
								<tr class="wpgsi-grid-values" :class="{ 'is-ready': ready }">
									<th scope="row" class="wpgsi-grid-row">2 <span><?php 
esc_html_e( 'Your row', 'wpgsi' );
?></span></th>
									<td v-for="(column, index) in GridColumns" :class="{ 'is-active': ready && column.letter === ActiveColumn }">
										<button type="button" class="wpgsi-cell" :id="'wpgsiCell_' + column.letter" :disabled="! ready" :aria-label="column.letter + '2 ' + column.title + ': ' + (relation(column.letter) || Text.blank)" @click="selectCell(column.letter)" @keydown="cellKey($event, column.letter)" @dragover.prevent @drop.prevent="dropField($event, column.letter)">
											<template v-for="part in column.parts">
												<span v-if="part.type === 'text'" class="wpgsi-cell-text">{{ part.text }}</span>
												<span v-else class="wpgsi-chip" :class="{ 'is-unknown': ! part.known }" :title="part.known ? '' : Text.unknownField">{{ part.label }}<em v-if="part.format"> {{ part.format }}</em></span>
											</template>
											<span v-if="ready && ! column.parts.length" class="wpgsi-cell-blank">{{ column.letter === ActiveColumn ? Text.pickField : Text.leftBlank }}</span>
										</button>
									</td>
								</tr>
								<tr v-for="row in GridRows" :class="{ 'is-skipped': row.skipped }">
									<th scope="row" class="wpgsi-grid-row">{{ row.number }} <span v-if="row.note">{{ row.note }}</span></th>
									<td v-for="(cell, index) in row.cells" :title="cell"><div>{{ cell }}</div></td>
								</tr>
							</tbody>
						</table>
					</div>

					<!-- First steps: event, then spreadsheet -->
					<div class="wpgsi-start" v-if="! ready && ! OpenMenu">
						<template v-if="! DataSourceID">
							<h2><?php 
esc_html_e( 'What should add a row?', 'wpgsi' );
?></h2>
							<p><?php 
esc_html_e( 'Pick the event on your site. You can change it later.', 'wpgsi' );
?></p>
							<wpgsi-picker key="event" :groups="EventGroups" :selected="DataSourceID" :placeholder="Text.searchEvents" :empty="Text.nothingFound" @pick="pickEvent"></wpgsi-picker>
						</template>
						<template v-else-if="Loading">
							<p class="wpgsi-start-wait"><span class="spinner is-active"></span> <?php 
esc_html_e( 'Reading the column titles of your sheet…', 'wpgsi' );
?></p>
						</template>
						<template v-else>
							<h2><?php 
esc_html_e( 'Which spreadsheet?', 'wpgsi' );
?></h2>
							<p><?php 
esc_html_e( 'Its columns and tabs will open here.', 'wpgsi' );
?></p>
							<wpgsi-picker key="sheet" :groups="SpreadsheetGroups" :selected="SpreadsheetID" :placeholder="Text.searchSpreadsheets" :empty="Text.nothingFound" @pick="pickSpreadsheet"></wpgsi-picker>
							<?php 
if ( $wpgsiShareHint ) {
    ?>
								<p class="wpgsi-start-note"><?php 
    esc_html_e( 'Not in the list?', 'wpgsi' );
    ?> <?php 
    echo $wpgsiShareHint;
    ?></p>
							<?php 
}
?>
						</template>
					</div>

					<!-- Tabs of the spreadsheet -->
					<div class="wpgsi-tabs">
						<div class="wpgsi-tabs-list">
							<button type="button" v-for="tab in Tabs" :class="{ 'is-active': tab.id === String(WorksheetID) }" :aria-pressed="tab.id === String(WorksheetID) ? 'true' : 'false'" @click="pickTab(tab.id)">{{ tab.name }}</button>
							<span v-if="! Tabs.length"><?php 
esc_html_e( 'The tabs of your spreadsheet will show here', 'wpgsi' );
?></span>
						</div>
						<span class="wpgsi-tabs-status">{{ Status }}</span>
					</div>
				</div>

				<!-- Fields and rules -->
				<aside class="wpgsi-panel" aria-label="<?php 
esc_attr_e( 'Fields and rules', 'wpgsi' );
?>">
					<?php 
?>

					<div class="wpgsi-panel-body" v-show="Panel === 'fields'">
						<div class="wpgsi-in-cell" v-if="ready && ActiveFields.length">
							<strong><?php 
esc_html_e( 'In this cell', 'wpgsi' );
?></strong>
							<div v-for="part in ActiveFields" class="wpgsi-in-cell-field">
								<span class="wpgsi-chip" :class="{ 'is-unknown': ! part.known }" :title="part.field">{{ part.label }}</span>
								<?php 
?>
								<button type="button" class="button-link wpgsi-remove" @click="removeField(part)" :aria-label="'<?php 
echo esc_js( __( 'Remove', 'wpgsi' ) );
?> ' + part.label"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
							</div>
						</div>
						<p class="wpgsi-panel-hint">{{ FieldsHint }}</p>
						<template v-if="DataSourceID">
							<input type="search" v-model="FieldQuery" :placeholder="Text.searchFields" :aria-label="Text.searchFields" @keydown.enter.prevent>
							<div class="wpgsi-fields">
								<div v-for="group in FieldList" :key="group.label">
									<strong v-if="group.label">{{ group.label }}</strong>
									<button type="button" v-for="field in group.items" :key="field.id" draggable="true" @dragstart="dragField($event, field.id)" @click="insertField(field.id)" :disabled="! ready" :title="field.id">
										<span class="wpgsi-chip">{{ field.label }}</span><span class="wpgsi-fields-sample">{{ field.sample }}</span>
									</button>
								</div>
								<p v-if="! FieldList.length">{{ Text.nothingFound }}</p>
							</div>
						</template>
						<?php 
if ( !wpgsi_fs()->can_use_premium_code() and is_object( $this->welcome ) ) {
    ?>
							<details class="wpgsi-more">
								<summary><?php 
    esc_html_e( 'More with Professional', 'wpgsi' );
    ?></summary>
								<ul>
									<li><?php 
    esc_html_e( 'Update the row that is already in the sheet, like an order that changes its status', 'wpgsi' );
    ?></li>
									<li><?php 
    esc_html_e( 'Only send what fits your conditions', 'wpgsi' );
    ?></li>
									<li><?php 
    esc_html_e( 'A new tab every month, or one for every value of a field', 'wpgsi' );
    ?></li>
									<li><?php 
    esc_html_e( 'Formats for money, dates and names', 'wpgsi' );
    ?></li>
									<li><?php 
    esc_html_e( 'Send the orders, posts and users you already have', 'wpgsi' );
    ?></li>
								</ul>
								<a href="<?php 
    echo esc_url( $this->welcome->upgrade_url() );
    ?>" target="_blank"><?php 
    echo esc_html( $this->welcome->upgrade_label() );
    ?></a>
							</details>
						<?php 
}
?>
					</div>

					<?php 
require plugin_dir_path( __FILE__ ) . 'wpgsi-integration-options.php';
?>
				</aside>
			</div>
		</form>
	</div>
</div>
