<?php

/**
 * The list of integrations (wp-admin > Spreadsheet Integrations).
 *
 * @since      1.0.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 * @author     javmah
 */
if ( !class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
// Plugin class.
class Wpgsi_List_Table extends WP_List_Table {
    /**
     * Rows per page.
     * @since    3.9.0
     */
    const PER_PAGE = 20;

    /**
     * Fields of every event: event ID => array(field => title).
     * @since    3.5.0
     */
    public $eventsAndTitles;

    /**
     * Common methods used in the all the classes
     * @since    3.7.0
     */
    public $common;

    /**
     * Names of the events: event ID => name.
     * @since    3.9.0
     */
    public $events;

    /**
     * How many integrations the bulk action deleted in this request.
     * @since    3.9.0
     */
    public $deleted = 0;

    /**
     * Construct function
     * Set default settings.
     */
    function __construct( $eventsAndTitles, $common, $events = array() ) {
        $this->eventsAndTitles = ( is_array( $eventsAndTitles ) ? $eventsAndTitles : array() );
        $this->common = $common;
        $this->events = ( is_array( $events ) ? $events : array() );
        parent::__construct( array(
            'ajax'     => FALSE,
            'singular' => 'integration',
            'plural'   => 'integrations',
        ) );
    }

    /**
     * Retrieve the table columns.
     * @since 1.0.0
     */
    public function get_columns() {
        return array(
            'cb'               => '<input type="checkbox" />',
            'IntegrationTitle' => esc_html__( 'Integration', 'wpgsi' ),
            'event'            => esc_html__( 'When this happens', 'wpgsi' ),
            'sheet'            => esc_html__( 'Add a row to', 'wpgsi' ),
            'columns'          => esc_html__( 'Columns', 'wpgsi' ),
            'last'             => esc_html__( 'Last send', 'wpgsi' ),
            'status'           => esc_html__( 'Sending', 'wpgsi' ),
            'remote'           => esc_html__( 'Update from sheet', 'wpgsi' ),
        );
    }

    public function get_sortable_columns() {
        return array(
            'IntegrationTitle' => array('title', FALSE),
        );
    }

    /**
     * The saved settings of an integration, as an array (empty when the JSON is damaged).
     * @since 3.9.0
     */
    private function settings( $item ) {
        $settings = json_decode( $item->post_excerpt, TRUE );
        return ( is_array( $settings ) ? $settings : array() );
    }

    private function none() {
        return "<span aria-hidden='true'>—</span>";
    }

    public function column_default( $item, $column_name ) {
        return $this->none();
    }

    # Render the checkbox column.
    public function column_cb( $item ) {
        return '<input type="checkbox" name="id[]" value="' . absint( $item->ID ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'wpgsi' ), $item->post_title ) ) . '" />';
    }

    # What starts the integration
    public function column_event( $item ) {
        $settings = $this->settings( $item );
        $id = ( isset( $settings['DataSourceID'] ) ? $settings['DataSourceID'] : '' );
        $name = ( empty( $settings['DataSource'] ) ? __( 'Not set', 'wpgsi' ) : $settings['DataSource'] );
        $name = ( isset( $this->events[$id] ) ? $this->events[$id] : $name );
        # Same rule as needsLicence() in wpgsi-form-core.js. The plugin of the event can be active, only the licence is missing
        if ( $id !== '' && !preg_match( '/^(wordpress_|wc-|cf7_)/', $id ) && !wpgsi_fs()->can_use_premium_code() ) {
            return esc_html( $name ) . "<br><span class='wpgsi-list-problem'>" . esc_html__( 'Not sent: this event needs the Professional version.', 'wpgsi' ) . "</span>";
        }
        if ( isset( $this->events[$id] ) ) {
            return esc_html( $name );
        }
        return esc_html( $name ) . "<br><span class='wpgsi-list-problem'>" . esc_html__( 'This event is not available now. Is its plugin still active?', 'wpgsi' ) . "</span>";
    }

    # Spreadsheet and tab, with a link to it
    public function column_sheet( $item ) {
        $settings = $this->settings( $item );
        if ( empty( $settings['SpreadsheetID'] ) or empty( $settings['Spreadsheet'] ) or !isset( $settings['Worksheet'], $settings['WorksheetID'] ) ) {
            return "<span class='wpgsi-list-problem'>" . esc_html__( 'No spreadsheet. Edit this integration and choose one.', 'wpgsi' ) . "</span>";
        }
        $url = 'https://docs.google.com/spreadsheets/d/' . rawurlencode( $settings['SpreadsheetID'] ) . '/edit#gid=' . rawurlencode( $settings['WorksheetID'] );
        return "<a href='" . esc_url( $url ) . "' target='_blank' rel='noopener noreferrer'>" . esc_html( $settings['Spreadsheet'] ) . "<span class='screen-reader-text'> " . esc_html__( '(opens in a new tab)', 'wpgsi' ) . "</span></a><br><span class='description'>" . esc_html( sprintf( __( 'Tab: %s', 'wpgsi' ), $settings['Worksheet'] ) ) . "</span>";
    }

    # Column title: the fields that go in it
    public function column_columns( $item ) {
        $content = json_decode( $item->post_content, TRUE );
        if ( !is_array( $content ) or !isset( $content[1] ) or !is_array( $content[1] ) ) {
            return "<span class='wpgsi-list-problem'>" . esc_html__( 'The columns are damaged. Edit this integration, check it and save it again.', 'wpgsi' ) . "</span>";
        }
        $settings = $this->settings( $item );
        $fields = ( isset( $settings['DataSourceID'], $this->eventsAndTitles[$settings['DataSourceID']] ) ? $this->eventsAndTitles[$settings['DataSourceID']] : array() );
        $lines = array();
        foreach ( $content[1] as $column => $value ) {
            if ( !is_string( $value ) or $value === '' ) {
                continue;
            }
            # Titles are saved with quotes as HTML entities
            $title = ( isset( $content[0][$column] ) ? trim( html_entity_decode( (string) $content[0][$column], ENT_QUOTES, 'UTF-8' ) ) : '' );
            $lines[] = "<div class='wpgsi-list-line'><b>" . esc_html( ( $title === '' ? $column : $title ) ) . "</b>: " . $this->cell_html( $value, $fields ) . "</div>";
        }
        if ( !$lines ) {
            return $this->none();
        }
        if ( count( $lines ) <= 4 ) {
            return implode( '', $lines );
        }
        return implode( '', array_slice( $lines, 0, 3 ) ) . "<details><summary>" . esc_html( sprintf( __( '%d more', 'wpgsi' ), count( $lines ) - 3 ) ) . "</summary>" . implode( '', array_slice( $lines, 3 ) ) . "</details>";
    }

    /**
     * One cell of an integration as safe HTML: {{field}} becomes the name of the field, everything else is escaped text.
     * @since 3.9.0
     */
    private function cell_html( $value, $fields ) {
        $html = array();
        $tokens = array();
        foreach ( $fields as $field => $title ) {
            $tokens['{{' . $field . '}}'] = "\x02" . count( $html ) . "\x03";
            $html[] = "<code>" . esc_html( trim( (string) $title ) ) . "</code>";
        }
        $text = Wpgsi_Rules::replace_placeholders( $value, $tokens, function ( $field ) use($tokens) {
            return ( isset( $tokens['{{' . $field . '}}'] ) ? $tokens['{{' . $field . '}}'] : NULL );
        } );
        return preg_replace_callback( "/\x02(\\d+)\x03/", function ( $found ) use($html) {
            return ( isset( $html[(int) $found[1]] ) ? $html[(int) $found[1]] : '' );
        }, esc_html( $text ) );
    }

    # What Google said the last time
    public function column_last( $item ) {
        $last = get_post_meta( $item->ID, 'wpgsi_last_result', TRUE );
        if ( !is_array( $last ) or empty( $last['time'] ) ) {
            return "<span class='description'>" . esc_html__( 'Nothing sent yet', 'wpgsi' ) . "</span>";
        }
        $time = sprintf( __( '%s ago', 'wpgsi' ), human_time_diff( strtotime( $last['time'] ), current_time( 'timestamp' ) ) );
        if ( !empty( $last['ok'] ) ) {
            return "<span class='wpgsi-list-ok'>" . esc_html__( 'Sent', 'wpgsi' ) . "</span><br><span class='description' title='" . esc_attr( $last['time'] ) . "'>" . esc_html( $time ) . "</span>";
        }
        $log = admin_url( 'admin.php?page=wpgsi-settings&action=log&status=error&integration=' . absint( $item->ID ) );
        return "<span class='wpgsi-list-problem'>" . esc_html__( 'Failed', 'wpgsi' ) . "</span> <a href='" . esc_url( $log ) . "'>" . esc_html__( 'See why', 'wpgsi' ) . "</a><br><span class='description' title='" . esc_attr( $last['time'] ) . "'>" . esc_html( $time ) . "</span>";
    }

    /**
     * An on / off switch with its state in words next to it.
     * @since 3.9.0
     */
    private function on_off(
        $action,
        $id,
        $on,
        $label
    ) {
        return "<span class='wpgsi-switch-wrap'><button type='button' class='wpgsi-switch' role='switch' aria-checked='" . (( $on ? 'true' : 'false' )) . "' data-wpgsi='" . esc_attr( $action ) . "' data-id='" . absint( $id ) . "' aria-label='" . esc_attr( $label ) . "'></button><span>" . (( $on ? esc_html__( 'On', 'wpgsi' ) : esc_html__( 'Off', 'wpgsi' ) )) . "</span></span>";
    }

    public function column_status( $item ) {
        return $this->on_off(
            'status',
            $item->ID,
            $item->post_status === 'publish',
            sprintf( __( 'Send data for %s', 'wpgsi' ), $item->post_title )
        );
    }

    # Changes in the sheet update the site (only for items the plugin can update)
    public function column_remote( $item ) {
        $platform = get_post_meta( $item->ID, 'IntegrationPlatform', TRUE );
        if ( !in_array( $platform, array(
            'wpPost',
            'wcProduct',
            'wcOrder',
            'wpUser',
            'customPostType',
            'database'
        ), TRUE ) ) {
            return "<span class='description'>" . esc_html__( 'Not possible for this event', 'wpgsi' ) . "</span>";
        }
        $setUp = admin_url( 'admin.php?page=wpgsi&action=remoteUpdate&id=' . absint( $item->ID ) );
        return $this->on_off(
            'remote',
            $item->ID,
            (bool) get_post_meta( $item->ID, 'remoteUpdateStatus', TRUE ),
            sprintf( __( 'Update the site from the sheet of %s', 'wpgsi' ), $item->post_title )
        ) . "<br><a href='" . esc_url( $setUp ) . "'>" . esc_html__( 'Set up', 'wpgsi' ) . "</a>" . (( Wpgsi_Sync::is_on( $item->ID ) ? "<br><span class='description'>" . esc_html( sprintf( __( 'Automatic: %s', 'wpgsi' ), Wpgsi_Sync::when_text( $item->ID ) ) ) . "</span>" : '' ));
    }

    # Title with the actions
    public function column_IntegrationTitle( $item ) {
        $id = absint( $item->ID );
        $title = ( $item->post_title !== '' ? $item->post_title : __( '(no name)', 'wpgsi' ) );
        $edit = admin_url( 'admin.php?page=wpgsi&action=edit&id=' . $id );
        $link = function ( $attributes, $label ) {
            return "<a " . $attributes . ">" . esc_html( $label ) . "</a>";
        };
        $row_actions = array(
            'edit' => $link( "href='" . esc_url( $edit ) . "'", __( 'Edit', 'wpgsi' ) ),
            'test' => $link( "href='#' role='button' data-wpgsi='test' data-id='" . $id . "' title='" . esc_attr__( 'Sends one row of example data to the sheet', 'wpgsi' ) . "'", __( 'Send test row', 'wpgsi' ) ),
        );
        # Titles row: only the titles of the fields this integration uses
        $settings = $this->settings( $item );
        if ( isset( $settings['DataSourceID'], $this->eventsAndTitles[$settings['DataSourceID']] ) ) {
            $titles = array();
            foreach ( $this->eventsAndTitles[$settings['DataSourceID']] as $field => $name ) {
                if ( strpos( $item->post_content, '{{' . $field ) !== FALSE ) {
                    $titles[$field] = $name;
                }
            }
            if ( $titles ) {
                $row_actions['titles'] = $link( "href='#' role='button' data-wpgsi='titles' data-id='" . $id . "' data-titles='" . esc_attr( base64_encode( json_encode( $titles ) ) ) . "' title='" . esc_attr__( 'Writes the names of the fields as a new row in the sheet', 'wpgsi' ) . "'", __( 'Add titles row', 'wpgsi' ) );
            }
        }
        $row_actions['duplicate'] = $link( "href='" . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpgsi_duplicate&id=' . $id ), 'wpgsi_duplicate_' . $id ) ) . "' title='" . esc_attr__( 'Makes a copy that is switched off', 'wpgsi' ) . "'", __( 'Duplicate', 'wpgsi' ) );
        $row_actions['delete'] = $link( "href='" . esc_url( wp_nonce_url( admin_url( 'admin.php?page=wpgsi&action=delete&id=' . $id ), 'wpgsi_delete_relation_nonce' ) ) . "' data-wpgsi='delete' data-id='" . $id . "' data-title='" . esc_attr( $title ) . "'", __( 'Delete', 'wpgsi' ) );
        # Here and not next to the switch: that column is too narrow for a sentence
        $problem = '';
        if ( !get_post_meta( $id, 'IntegrationPlatform', TRUE ) ) {
            $problem = "<br><span class='wpgsi-list-problem'>" . esc_html__( 'Some settings are missing. Edit this integration and save it again.', 'wpgsi' ) . "</span>";
        }
        # Always visible: actions that only appear under the mouse are easy to miss
        return "<strong><a class='row-title' href='" . esc_url( $edit ) . "'>" . esc_html( $title ) . "</a></strong>" . $problem . $this->row_actions( apply_filters( 'fts_relation_row_actions', $row_actions, $item ), TRUE );
    }

    # Define bulk actions available for our table listing.
    public function get_bulk_actions() {
        return array(
            'delete' => esc_html__( 'Delete', 'wpgsi' ),
        );
    }

    # Process the bulk actions.
    public function process_bulk_actions() {
        # getting the ids
        $ids = ( isset( $_GET['id'] ) ? array_map( 'absint', (array) $_GET['id'] ) : array() );
        # security and ID Check
        if ( $this->current_action() == 'delete' && isset( $_GET['wpgsi_nonce'] ) && wp_verify_nonce( $_GET['wpgsi_nonce'], 'wpgsi_nonce_bulk_action' ) && current_user_can( 'manage_options' ) && !empty( $ids ) ) {
            # Loop the Ids, only integration posts can be deleted here
            foreach ( $ids as $id ) {
                # WordPress stores post types in lowercase (wpgsiintegration)
                if ( strtolower( (string) get_post_type( $id ) ) === 'wpgsiintegration' and wp_delete_post( $id ) ) {
                    $this->deleted++;
                    $this->common->wpgsi_log(
                        get_class( $this ),
                        __METHOD__,
                        "200",
                        "SUCCESS: Integration Deleted Successfully. ID " . $id
                    );
                }
            }
            $this->common->wpgsi_refresh_integrations();
        }
    }

    # Message to be displayed when there are no integrations.
    public function no_items() {
        echo esc_html__( 'No integrations yet. An integration adds a row to a Google Sheet when something happens on your site, like a new order.', 'wpgsi' ) . " <a href='" . esc_url( admin_url( 'admin.php?page=wpgsi&action=new' ) ) . "'>" . esc_html__( 'Add your first integration', 'wpgsi' ) . "</a>";
    }

    # Query, sorting and paging
    public function prepare_items() {
        $this->process_bulk_actions();
        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns(),
            'IntegrationTitle'
        );
        $byTitle = (isset( $_GET['orderby'] ) and $_GET['orderby'] === 'title');
        $query = new WP_Query(array(
            'post_type'      => 'wpgsiIntegration',
            'post_status'    => 'any',
            'posts_per_page' => self::PER_PAGE,
            'paged'          => $this->get_pagenum(),
            'orderby'        => ( $byTitle ? array(
                'title' => ( (isset( $_GET['order'] ) and $_GET['order'] === 'desc') ? 'DESC' : 'ASC' ),
                'ID'    => 'ASC',
            ) : array(
                'ID' => 'DESC',
            ) ),
        ));
        $this->items = $query->posts;
        $this->set_pagination_args( array(
            'total_items' => (int) $query->found_posts,
            'per_page'    => self::PER_PAGE,
        ) );
    }

}
