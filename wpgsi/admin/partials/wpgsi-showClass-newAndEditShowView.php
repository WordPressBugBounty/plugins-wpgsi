<?php

/**
 * New / edit sheet table: settings and a preview. Vue app: admin/js/wpgsi-show.js (search, sort and pages: wpgsi-table-core.js).
 * $id is the ID of the sheet table on the edit page, FALSE on the new page.
 * @since      3.7.3
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$wpgsiListUrl = admin_url( 'admin.php?page=wpgsi-show' );
?>
<div class="wrap wpgsi-tables">
	<h1 class="wp-heading-inline"><?php 
echo ( $id ? esc_html__( 'Edit sheet table', 'wpgsi' ) : esc_html__( 'New sheet table', 'wpgsi' ) );
?></h1>
	<a class="page-title-action" href="<?php 
echo esc_url( $wpgsiListUrl );
?>">&larr; <?php 
esc_html_e( 'All sheet tables', 'wpgsi' );
?></a>
	<hr class="wp-header-end">
	<?php 
if ( !get_option( 'wpgsi_google_credential', FALSE ) ) {
    $this->common->wpgsi_no_credential_notice();
}
?>

	<div id="wpgsi-show" v-cloak>
		<form method="post" action="<?php 
echo esc_url( admin_url( 'admin-post.php' ) );
?>" @submit="submitForm($event)">
			<input type="hidden" name="action"           value="save_google_show">
			<input type="hidden" name="nonce"            value="<?php 
echo esc_attr( wp_create_nonce( 'wpgsi-googleShow-nonce' ) );
?>">
			<input type="hidden" name="editID"           value="<?php 
echo ( $id ? absint( $id ) : '' );
?>">
			<input type="hidden" name="spreadsheetName"  :value="spreadsheetName">
			<input type="hidden" name="worksheetName"    :value="worksheetName">
			<input type="hidden" name="disableColumns"   :value="hidden.join(',')">
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><label for="wpgsiShowSpreadsheet"><?php 
esc_html_e( 'Spreadsheet', 'wpgsi' );
?></label></th>
						<td>
							<select id="wpgsiShowSpreadsheet" name="spreadsheetID" v-model="spreadsheetID" @change="pickSpreadsheet()">
								<option value=""><?php 
esc_html_e( 'Choose a spreadsheet', 'wpgsi' );
?></option>
								<option v-for="item in spreadsheetList" :key="item.value" :value="item.value">{{ item.label }}<template v-if="item.note"> ({{ item.note }})</template></option>
							</select>
							<p class="description"><?php 
esc_html_e( 'Not in the list?', 'wpgsi' );
?> <?php 
echo $this->common->wpgsi_share_hint( '@click="refreshSpreadsheets()" :disabled="loading"' );
?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpgsiShowTab"><?php 
esc_html_e( 'Tab', 'wpgsi' );
?></label></th>
						<td>
							<select id="wpgsiShowTab" name="worksheetID" v-model="worksheetID" @change="pickTab()" :disabled="! tabList.length">
								<option value=""><?php 
esc_html_e( 'Choose a tab', 'wpgsi' );
?></option>
								<option v-for="tab in tabList" :key="tab.id" :value="tab.id">{{ tab.name }}</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpgsiShowName"><?php 
esc_html_e( 'Name', 'wpgsi' );
?></label></th>
						<td>
							<input type="text" class="regular-text" id="wpgsiShowName" name="tableName" v-model="name" :placeholder="defaultName">
							<p class="description"><?php 
esc_html_e( 'Only you see this name, in lists and in the block. Empty: the names of the spreadsheet and the tab.', 'wpgsi' );
?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpgsiShowSync"><?php 
esc_html_e( 'Update from Google', 'wpgsi' );
?></label></th>
						<td>
							<select id="wpgsiShowSync" name="syncFrequency" v-model="syncFrequency">
								<?php 
foreach ( $this->syncFrequency as $wpgsiKey => $wpgsiLabel ) {
    ?>
									<option value="<?php 
    echo esc_attr( $wpgsiKey );
    ?>"><?php 
    echo esc_html( $wpgsiLabel );
    ?></option>
								<?php 
}
?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpgsiShowRows"><?php 
esc_html_e( 'Rows per page', 'wpgsi' );
?></label></th>
						<td>
							<select id="wpgsiShowRows" name="showNumberOfRows" v-model.number="perPage">
								<?php 
foreach ( array(
    5,
    10,
    25,
    50,
    75,
    100
) as $wpgsiNumber ) {
    ?>
									<option value="<?php 
    echo $wpgsiNumber;
    ?>"><?php 
    echo $wpgsiNumber;
    ?></option>
								<?php 
}
?>
							</select>
						</td>
					</tr>
				</tbody>
			</table>
			<p class="wpgsi-tables-save">
				<button type="submit" class="button button-primary" :disabled="loading"><?php 
echo ( $id ? esc_html__( 'Save changes', 'wpgsi' ) : esc_html__( 'Save sheet table', 'wpgsi' ) );
?></button>
				<span class="spinner wpgsi-inline-spinner" :class="{ 'is-active': loading }"></span>
				<span class="wpgsi-tables-message" :class="{ 'is-error': message.error }" role="status">{{ message.text }}</span>
			</p>
		</form>

		<div v-if="columnCount">
			<h2><?php 
esc_html_e( 'Preview', 'wpgsi' );
?></h2>
			<?php 
?>
			<p><input type="search" v-model="search" placeholder="<?php 
esc_attr_e( 'Search', 'wpgsi' );
?>" aria-label="<?php 
esc_attr_e( 'Search', 'wpgsi' );
?>"></p>
			<div class="wpgsi-tables-scroll">
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col" v-for="column in columnCount" :key="column" :class="{ 'is-hidden-column': isHidden(column - 1) }">
								<button type="button" class="button-link wpgsi-tables-title" @click="sortBy(column - 1)"><span v-html="cell(titles, column - 1) || '&nbsp;'"></span> {{ arrow(column - 1) }}</button>
								<?php 
?>
							</th>
						</tr>
					</thead>
					<tbody>
						<tr v-for="row in pageInfo.rows">
							<td v-for="column in columnCount" :key="column" :class="{ 'is-hidden-column': isHidden(column - 1) }" v-html="cell(row, column - 1)"></td>
						</tr>
						<tr v-if="! pageInfo.rows.length"><td :colspan="columnCount"><?php 
esc_html_e( 'No matching rows.', 'wpgsi' );
?></td></tr>
					</tbody>
				</table>
			</div>
			<p>
				{{ showing }}
				<template v-if="pageInfo.pages > 1">
					<button type="button" class="button" @click="page = pageInfo.page - 1" :disabled="pageInfo.page === 1"><?php 
esc_html_e( 'Previous', 'wpgsi' );
?></button>
					<button type="button" class="button" @click="page = pageInfo.page + 1" :disabled="pageInfo.page === pageInfo.pages"><?php 
esc_html_e( 'Next', 'wpgsi' );
?></button>
				</template>
			</p>
		</div>
	</div>
</div>
