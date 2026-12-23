<?php

/**
 * Automatic update: the Google Sheet updates the site on a schedule, without the "Update Site" menu and its script.
 * The plugin reads the sheet itself, so it also works on a site that Google cannot reach.
 *
 * Only rows that changed in the sheet since the last run are used (Wpgsi_Rules::sync_plan()), and they go through the same
 * code as rows from the sheet's menu (Wpgsi_Update). Posts, pages, custom post types and products; not users, orders or
 * database tables, because nobody looks at an automatic run.
 *
 * Post meta of the integration:
 *   wpgsi_sync         settings (Wpgsi_Rules::sanitize_sync()) and the user who saved them
 *   wpgsi_sync_next    unix time of the next run, only when switched on
 *   wpgsi_sync_rows    what the sheet looked like at the last run, and since when rows wait for the conditions
 *   wpgsi_sync_sent    IDs whose row this plugin wrote to the sheet since the last run (one meta row per ID)
 *   wpgsi_sync_result  last run: ok, time, message
 *
 * @since      3.10.0
 * @package    Wpgsi
 * @subpackage Wpgsi/admin
 */
class Wpgsi_Sync {
    const LIMIT = 100;

    const LOCK = 'wpgsi_sheet_sync_lock';

    private 
        $googleSheet,
        $update,
        $adminClass,
        $common
    ;

    public function __construct(
        $googleSheet,
        $update,
        $adminClass,
        $common
    ) {
        $this->googleSheet = $googleSheet;
        $this->update = $update;
        $this->adminClass = $adminClass;
        $this->common = $common;
    }

    # --------------------------------------------------------------------------------
    # Settings and texts
    # --------------------------------------------------------------------------------
    # Short intervals, products and custom post types are Professional
    public static function professional() {
        return FALSE;
    }

    public static function settings( $integrationID ) {
        $saved = get_post_meta( $integrationID, 'wpgsi_sync', TRUE );
        return Wpgsi_Rules::sanitize_sync( $saved, self::professional() );
    }

    public static function is_on( $integrationID ) {
        return self::settings( $integrationID )['every'] !== '' and get_post_meta( $integrationID, 'remoteUpdateStatus', TRUE );
    }

    # Can the automatic update work for this integration?
    public static function possible( $integrationID ) {
        return in_array( get_post_meta( $integrationID, 'IntegrationPlatform', TRUE ), array('wpPost', 'wcProduct', 'customPostType'), TRUE );
    }

    # Posts and pages are free, products and custom post types are Professional (the same list as /accept in Wpgsi_Update)
    private static function allowed( $integration ) {
        $settings = ( $integration ? json_decode( $integration->post_excerpt, TRUE ) : array() );
        $source = ( isset( $settings['DataSourceID'] ) ? $settings['DataSourceID'] : '' );
        return self::professional() or in_array( $source, array(
            'wordpress_newPost',
            'wordpress_editPost',
            'wordpress_deletePost',
            'wordpress_page'
        ), TRUE );
    }

    # Result of the last run, NULL before the first one
    public static function last_result( $integrationID ) {
        $result = get_post_meta( $integrationID, 'wpgsi_sync_result', TRUE );
        return ( (is_array( $result ) and isset( $result['ok'], $result['time'], $result['message'] )) ? $result : NULL );
    }

    /**
     * State for the page: on (or off), paused, failed.
     * @since    3.10.0
     */
    public static function state( $integrationID ) {
        if ( self::settings( $integrationID )['every'] === '' ) {
            return 'off';
        }
        if ( !self::is_on( $integrationID ) ) {
            return 'paused';
        }
        $last = self::last_result( $integrationID );
        return ( ($last and !$last['ok']) ? 'failed' : 'on' );
    }

    # Choices of "Check the sheet"
    public static function choices() {
        return array(
            '5m'     => __( 'Every 5 minutes', 'wpgsi' ),
            '15m'    => __( 'Every 15 minutes', 'wpgsi' ),
            '30m'    => __( 'Every 30 minutes', 'wpgsi' ),
            '1h'     => __( 'Every hour', 'wpgsi' ),
            '2h'     => __( 'Every 2 hours', 'wpgsi' ),
            '6h'     => __( 'Every 6 hours', 'wpgsi' ),
            '12h'    => __( 'Every 12 hours', 'wpgsi' ),
            'daily'  => __( 'Every day', 'wpgsi' ),
            'weekly' => __( 'Every week', 'wpgsi' ),
        );
    }

    # "Every day at 03:00"
    public static function when_text( $integrationID ) {
        global $wp_locale;
        $sync = self::settings( $integrationID );
        $choices = self::choices();
        if ( $sync['every'] === 'daily' ) {
            return sprintf( __( 'Every day at %s', 'wpgsi' ), $sync['time'] );
        }
        if ( $sync['every'] === 'weekly' ) {
            return sprintf( __( 'Every %1$s at %2$s', 'wpgsi' ), $wp_locale->get_weekday( $sync['day'] ), $sync['time'] );
        }
        return ( isset( $choices[$sync['every']] ) ? $choices[$sync['every']] : __( 'Off', 'wpgsi' ) );
    }

    # --------------------------------------------------------------------------------
    # Schedule
    # --------------------------------------------------------------------------------
    public function wpgsi_sync_schedule() {
        if ( !wp_next_scheduled( 'wpgsi_sheet_sync' ) ) {
            wp_schedule_event( time() + 60, 'wpgsi_every_minute', 'wpgsi_sheet_sync' );
        }
    }

    /**
     * WP-Cron, every minute: runs the integrations whose time has come.
     * @since    3.10.0
     */
    public function wpgsi_sync_cron() {
        $due = get_posts( array(
            'post_type'      => 'wpgsiIntegration',
            'post_status'    => array('publish', 'pending'),
            'posts_per_page' => 5,
            'fields'         => 'ids',
            'orderby'        => 'meta_value_num',
            'order'          => 'ASC',
            'meta_key'       => 'wpgsi_sync_next',
            'meta_query'     => array(array(
                'key'     => 'wpgsi_sync_next',
                'value'   => time(),
                'compare' => '<=',
                'type'    => 'NUMERIC',
            )),
        ) );
        $start = time();
        foreach ( $due as $integrationID ) {
            $this->wpgsi_run( $integrationID );
            if ( time() - $start > 40 ) {
                break;
            }
        }
    }

    private function plan_next( $integrationID ) {
        $next = Wpgsi_Rules::next_sync( self::settings( $integrationID ), time(), wp_timezone() );
        if ( $next ) {
            update_post_meta( $integrationID, 'wpgsi_sync_next', $next );
        } else {
            delete_post_meta( $integrationID, 'wpgsi_sync_next' );
        }
    }

    /**
     * This plugin wrote the row of an item to a sheet: that is not a change to bring back to the site.
     * Every integration that updates the site from the same tab must know it.
     * @since    3.10.0
     * @param    array    $excerpt     Settings of the integration that sent the row.
     * @param    int      $objectID
     */
    public function wpgsi_row_sent( $excerpt, $objectID ) {
        $objectID = absint( $objectID );
        if ( !$objectID or !isset( $excerpt['SpreadsheetID'], $excerpt['WorksheetID'] ) ) {
            return;
        }
        foreach ( get_posts( array(
            'post_type'      => 'wpgsiIntegration',
            'post_status'    => array('publish', 'pending'),
            'posts_per_page' => -1,
            'meta_key'       => 'wpgsi_sync_next',
        ) ) as $integration ) {
            $settings = json_decode( $integration->post_excerpt, TRUE );
            if ( isset( $settings['SpreadsheetID'], $settings['WorksheetID'] ) and $settings['SpreadsheetID'] === $excerpt['SpreadsheetID'] and (string) $settings['WorksheetID'] === (string) $excerpt['WorksheetID'] ) {
                if ( !in_array( (string) $objectID, get_post_meta( $integration->ID, 'wpgsi_sync_sent' ), FALSE ) ) {
                    add_post_meta( $integration->ID, 'wpgsi_sync_sent', $objectID );
                }
            }
        }
    }

    # --------------------------------------------------------------------------------
    # One run
    # --------------------------------------------------------------------------------
    /**
     * Reads the sheet and updates the items whose rows changed.
     * @since    3.10.0
     * @param    int      $integrationID
     * @return   array    array(TRUE | FALSE, message), NULL instead of FALSE when another update is running
     */
    public function wpgsi_run( $integrationID ) {
        # One run at a time. A lock older than 10 minutes is from a run that was cut off
        $lock = (int) get_option( self::LOCK, 0 );
        if ( $lock and time() - $lock > 600 ) {
            delete_option( self::LOCK );
        }
        if ( !add_option(
            self::LOCK,
            time(),
            '',
            'no'
        ) ) {
            return array(NULL, __( 'Another automatic update is running. Try again in a minute.', 'wpgsi' ));
        }
        # The next time is set first, so a run that is cut off does not start again every minute
        $this->plan_next( $integrationID );
        try {
            $result = $this->run( $integrationID );
        } catch ( Throwable $error ) {
            $result = array(FALSE, $error->getMessage());
        }
        delete_option( self::LOCK );
        # The sheet's own menu is busy: try again in a minute, this is not a result
        if ( $result[0] === NULL ) {
            if ( self::settings( $integrationID )['every'] !== '' ) {
                update_post_meta( $integrationID, 'wpgsi_sync_next', time() + 60 );
            }
            return $result;
        }
        $this->save_result( $integrationID, $result );
        return $result;
    }

    private function save_result( $integrationID, $result ) {
        $last = self::last_result( $integrationID );
        update_post_meta( $integrationID, 'wpgsi_sync_result', wp_slash( array(
            'ok'      => ( $result[0] ? 1 : 0 ),
            'time'    => time(),
            'message' => $result[1],
        ) ) );
        if ( $result[0] ) {
            # A quiet run is not worth a line in the log
            if ( !empty( $result[2] ) ) {
                $this->common->wpgsi_log(
                    get_class( $this ),
                    __METHOD__,
                    "200",
                    "SUCCESS: automatic update from the sheet, Integration " . $integrationID . ". " . $result[1],
                    array(
                        "integration_id" => $integrationID,
                    )
                );
            }
            return;
        }
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "341",
            "ERROR: automatic update from the sheet failed, Integration " . $integrationID . ". " . $result[1],
            array(
                "integration_id" => $integrationID,
            )
        );
        # One email when it stops working, not one for every run
        $saved = get_post_meta( $integrationID, 'wpgsi_sync', TRUE );
        $user = ( (self::settings( $integrationID )['notify'] and isset( $saved['user'] )) ? get_userdata( $saved['user'] ) : FALSE );
        if ( $user and (!$last or $last['ok']) ) {
            $title = html_entity_decode( get_the_title( $integrationID ), ENT_QUOTES, 'UTF-8' );
            wp_mail( $user->user_email, sprintf( __( '[%s] The automatic update from your Google Sheet stopped working', 'wpgsi' ), wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ) ), sprintf(
                __( "Integration: %1\$s\nReason: %2\$s\n\nOpen it here: %3\$s\n\nYou get this email once. It tries again at the next planned time.", 'wpgsi' ),
                $title,
                $result[1],
                self::page_url( $integrationID )
            ) );
        }
    }

    /**
     * Reads the integration and its sheet, and checks that both still fit together.
     * @since    3.10.0
     * @param    int      $integrationID
     * @param    array|false    $groups    Conditions.
     * @return   array    array(FALSE, message) | array(TRUE, array(integration, settings, columns, letters, idColumn, types, rows, groups))
     */
    private function read_sheet( $integrationID, $groups ) {
        $integration = get_post( $integrationID );
        $settings = ( $integration ? json_decode( $integration->post_excerpt, TRUE ) : NULL );
        $content = ( $integration ? json_decode( $integration->post_content, TRUE ) : NULL );
        if ( !isset( 
            $settings['SpreadsheetID'],
            $settings['Worksheet'],
            $settings['DataSourceID'],
            $content[1]
         ) or !is_array( $content[1] ) ) {
            return array(FALSE, __( 'This integration is damaged. Edit it, check it and save it again.', 'wpgsi' ));
        }
        if ( !self::possible( $integrationID ) ) {
            return array(FALSE, __( 'The automatic update works for posts, pages, custom post types and products.', 'wpgsi' ));
        }
        # Without its conditions, rows would update the site that must not
        if ( $groups === FALSE ) {
            return array(FALSE, __( 'Nothing was changed: the conditions are damaged. Check them and save again.', 'wpgsi' ));
        }
        # Columns that hold one field; the column of the ID
        $columns = array();
        $titles = array_values( ( is_array( $content[0] ) ? $content[0] : array() ) );
        $idColumn = NULL;
        foreach ( array_values( $content[1] ) as $index => $relation ) {
            if ( is_string( $relation ) and preg_match( '/^\\s*\\{\\{[^{}]+\\}\\}\\s*$/', $relation ) ) {
                $columns[$index] = Wpgsi_Rules::relation_field( $relation );
                if ( $columns[$index] === 'postID' or $columns[$index] === 'productID' ) {
                    $idColumn = $index;
                }
            }
        }
        if ( $idColumn === NULL ) {
            return array(FALSE, __( 'No column holds the ID. Edit the integration and put the field with the ID in a column.', 'wpgsi' ));
        }
        $read = $this->googleSheet->wpgsi_read_rows( $settings['SpreadsheetID'], $settings['Worksheet'] );
        if ( !$read[0] ) {
            return array(FALSE, ( strpos( $read[1], 'Unable to parse range' ) === FALSE ? $read[1] : sprintf( __( 'The sheet has no tab "%s" any more. Was it renamed? Edit the integration and choose the tab again.', 'wpgsi' ), $settings['Worksheet'] ) ));
        }
        $rows = $read[1];
        if ( !$rows ) {
            return array(FALSE, __( 'The tab is empty. Row 1 must hold the titles.', 'wpgsi' ));
        }
        $moved = Wpgsi_Rules::sync_moved_column( $titles, $rows[0], $columns );
        if ( $moved !== '' ) {
            return array(FALSE, sprintf( __( 'Nothing was changed: the title "%s" is no longer above its column. Edit the integration, click "Reload titles", check the columns and save.', 'wpgsi' ), $moved ));
        }
        $found = Wpgsi_Rules::sync_condition_columns( $groups, $rows[0] );
        if ( $found[1] !== '' ) {
            return array(FALSE, sprintf( __( 'Nothing was changed: a condition uses the column "%s", but this title is not in row 1 (or it is there twice). Correct the title or the condition.', 'wpgsi' ), $found[1] ));
        }
        return array(TRUE, array(
            'integration' => $integration,
            'settings'    => $settings,
            'columns'     => $columns,
            'letters'     => array_keys( $content[1] ),
            'idColumn'    => $idColumn,
            'types'       => self::item_type( $settings['DataSourceID'] ),
            'rows'        => $rows,
            'groups'      => $found[0],
        ));
    }

    # array(TRUE, message, something changed) | array(FALSE, message) | array(NULL, message) = busy, try again soon
    private function run( $integrationID ) {
        if ( get_post( $integrationID ) and !get_post_meta( $integrationID, 'remoteUpdateStatus', TRUE ) ) {
            return array(TRUE, __( 'Nothing was checked: "Update from sheet" is switched off in the list.', 'wpgsi' ));
        }
        if ( get_option( 'wpgsi_remote_data' ) and time() - (int) get_option( 'wpgsi_remote_time', 0 ) < 600 ) {
            return array(NULL, __( 'The "Update Site" menu of a sheet is updating this site. Try again in a minute.', 'wpgsi' ));
        }
        # Before anything is read or made: new items are created before the rows reach /accept
        if ( get_post( $integrationID ) and !self::allowed( get_post( $integrationID ) ) ) {
            return array(FALSE, __( 'Products and custom post types are updated by the Professional version only. Posts and pages are free.', 'wpgsi' ));
        }
        $sync = self::settings( $integrationID );
        # IDs sent to the sheet before this moment; later ones are for the next run
        $sent = get_post_meta( $integrationID, 'wpgsi_sync_sent' );
        $sheet = $this->read_sheet( $integrationID, $sync['conditions'] );
        if ( !$sheet[0] ) {
            return $sheet;
        }
        list( 'integration' => $integration, 'settings' => $settings, 'columns' => $columns, 'letters' => $letters, 'idColumn' => $idColumn, 'types' => $type, 'rows' => $rows, 'groups' => $groups ) = $sheet[1];
        # Other columns or another tab: start again by remembering the rows
        $setup = md5( json_encode( array(
            $settings['SpreadsheetID'],
            $settings['WorksheetID'],
            $columns,
            'cells'
        ) ) );
        $saved = get_post_meta( $integrationID, 'wpgsi_sync_rows', TRUE );
        $saved = ( (is_array( $saved ) and isset( $saved['setup'], $saved['rows'] ) and $saved['setup'] === $setup) ? $saved : array() );
        $known = ( isset( $saved['rows'] ) ? $saved['rows'] : NULL );
        $plan = Wpgsi_Rules::sync_plan(
            $rows,
            $columns,
            $idColumn,
            $known,
            array_fill_keys( array_map( 'intval', $sent ), TRUE ),
            $sync['create'],
            self::LIMIT,
            ( $groups ? $this->fits( $groups, $sheet[1], $sync['mode'] ) : NULL ),
            $sync['unfit'] === 'wait'
        );
        # When a row changed is not known, only that it was after the last run before it was seen ("The newest change wins" compares with it).
        # A row that waits for the conditions keeps the time of the run that saw it first
        $last = self::last_result( $integrationID );
        $last = ( $last ? (int) $last['time'] : 0 );
        $held = array();
        $times = array();
        foreach ( $plan['held'] + $plan['update'] as $index => $mark ) {
            $key = $mark . '|' . trim( $rows[$index][$idColumn] ?? '' );
            $time = ( isset( $saved['held'][$key] ) ? $saved['held'][$key] : $last );
            if ( isset( $plan['held'][$index] ) ) {
                $held[$key] = $time;
            } else {
                $times[$index] = $time;
            }
        }
        # From here on, changes to the items are not sent back to this sheet
        $this->adminClass->syncingIntegrations[$integrationID] = TRUE;
        $width = max( array_keys( $columns ) ) + 1;
        $apply = array();
        $skipped = array();
        foreach ( $plan['update'] as $index => $mark ) {
            $row = Wpgsi_Rules::sync_changed_cells(
                array_pad( $rows[$index], $width, '' ),
                $columns,
                $idColumn,
                $known[(int) $rows[$index][$idColumn]]
            );
            $problem = $this->row_problem(
                $row,
                $columns,
                $idColumn,
                $type
            );
            if ( $problem === '' ) {
                $apply[$index] = $row;
            } else {
                $skipped[] = sprintf( __( 'Row %1$d: %2$s', 'wpgsi' ), $index + 1, $problem );
            }
        }
        $created = 0;
        $stopped = '';
        foreach ( $plan['create'] as $index => $mark ) {
            $row = array_pad( $rows[$index], $width, '' );
            $problem = $this->row_problem(
                $row,
                $columns,
                $idColumn,
                $type,
                TRUE
            );
            if ( $problem === '' ) {
                $new = $this->create_item(
                    $settings,
                    $row,
                    $index + 1,
                    $columns,
                    $idColumn,
                    $letters[$idColumn],
                    $type,
                    $mark
                );
                if ( !$new[0] ) {
                    $stopped = $new[1];
                    break;
                }
                $row[$idColumn] = (string) $new[1];
                $apply[$index] = $row;
                $created++;
                $plan['known'][$new[1]] = array(Wpgsi_Rules::sync_mark( Wpgsi_Rules::sync_cells( $row, $columns ) ));
            } else {
                $skipped[] = sprintf( __( 'Row %1$d: %2$s', 'wpgsi' ), $index + 1, $problem );
            }
        }
        if ( $apply ) {
            $applied = $this->apply_rows( $integration, $this->clear_dates(
                $apply,
                $columns,
                $idColumn,
                $settings['SpreadsheetID']
            ), $times );
            if ( $applied !== '' ) {
                # The rows are not remembered, so the next run tries them again. New items keep the ID that is in the sheet now
                if ( is_array( $known ) ) {
                    foreach ( $apply as $row ) {
                        $known[(int) $row[$idColumn]] = ( isset( $known[(int) $row[$idColumn]] ) ? $known[(int) $row[$idColumn]] : array() );
                    }
                    update_post_meta( $integrationID, 'wpgsi_sync_rows', array(
                        'setup' => $setup,
                        'rows'  => $known,
                        'held'  => $held + (( isset( $saved['held'] ) ? $saved['held'] : array() )),
                    ) );
                }
                return array(FALSE, $applied);
            }
        }
        update_post_meta( $integrationID, 'wpgsi_sync_rows', array(
            'setup' => $setup,
            'rows'  => $plan['known'],
            'held'  => $held,
        ) );
        foreach ( $sent as $id ) {
            delete_post_meta( $integrationID, 'wpgsi_sync_sent', $id );
        }
        # Rows that were not used are in the log once; after a correction in the sheet they are tried again
        if ( $skipped ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "342",
                "SKIPPED: " . implode( ' ', array_slice( $skipped, 0, 20 ) ),
                array(
                    "integration_id" => $integrationID,
                )
            );
        }
        if ( $stopped !== '' ) {
            return array(FALSE, $stopped);
        }
        if ( $known === NULL ) {
            return array(TRUE, sprintf( __( '%d rows remembered. What you change in the sheet from now on updates this site.', 'wpgsi' ), $plan['counts']['rows'] ), TRUE);
        }
        $updated = count( $apply ) - $created;
        $message = ( ($updated or $created or $skipped or $plan['held']) ? sprintf( __( '%1$d updated, %2$d new.', 'wpgsi' ), $updated, $created ) : __( 'No changes in the sheet.', 'wpgsi' ) );
        if ( $skipped ) {
            $message .= ' ' . sprintf( __( 'Rows not used: %d. The reason is in the log.', 'wpgsi' ), count( $skipped ) );
        }
        if ( $plan['held'] ) {
            $message .= ' ' . sprintf( _n(
                'Skipped because of your conditions: row %s.',
                'Skipped because of your conditions: rows %s.',
                count( $plan['held'] ),
                'wpgsi'
            ), $this->row_numbers( $plan['held'] ) );
            $message .= ( $sync['unfit'] === 'wait' ? ' ' . __( 'The next check tries again.', 'wpgsi' ) : '' );
        }
        if ( $plan['counts']['new'] ) {
            $message .= ' ' . sprintf( _n(
                '%d row with a new ID is remembered: change it again to update this site.',
                '%d rows with a new ID are remembered: change them again to update this site.',
                $plan['counts']['new'],
                'wpgsi'
            ), $plan['counts']['new'] );
        }
        if ( $plan['counts']['waiting'] ) {
            $message .= ' ' . sprintf( __( '%d more rows follow in the next run.', 'wpgsi' ), $plan['counts']['waiting'] );
        }
        # Rows that wait are the same in every run, so they are not worth a line in the log
        return array(TRUE, $message, (bool) ($apply or $skipped or $plan['held'] and $sync['unfit'] === 'skip'));
    }

    # Post types the rows of this event may update; the first one is used for new items
    private static function item_type( $dataSourceID ) {
        if ( $dataSourceID === 'wordpress_page' ) {
            return array('page');
        }
        if ( strpos( $dataSourceID, 'wc-' ) === 0 ) {
            return array('product');
        }
        if ( preg_match( '/^cpt_(?:new|update|delete)_(.+)$/', $dataSourceID, $found ) ) {
            return array($found[1]);
        }
        return array('post', 'page');
    }

    # Why a row can't be used, '' when it is fine
    private function row_problem(
        $row,
        $columns,
        $idColumn,
        $types,
        $new = FALSE
    ) {
        $titleColumn = NULL;
        foreach ( $columns as $column => $field ) {
            if ( $field === 'post_title' or $field === 'name' ) {
                $titleColumn = $column;
            }
            # Nothing to check: "--" and an empty cell leave the item as it is
            if ( in_array( trim( $row[$column] ), array('', '--'), TRUE ) ) {
                continue;
            }
            if ( $types === array('product') and in_array( $field, Wpgsi_Update::PRODUCT_NUMBERS, TRUE ) and !is_numeric( trim( $row[$column] ) ) ) {
                return sprintf( __( '"%s" is not a number.', 'wpgsi' ), preg_replace( '/\\s*\\(.*$/s', '', trim( $row[$column] ) ) );
            }
            # A formula that shows an error, or is still loading, must not end up on the site
            if ( Wpgsi_Rules::is_sheet_error( $row[$column] ) ) {
                return sprintf( __( 'a cell shows "%s".', 'wpgsi' ), preg_replace( '/\\s*\\(.*$/s', '', trim( $row[$column] ) ) );
            }
            if ( ($field === 'post_status' or $field === 'status' and $types === array('product')) and Wpgsi_Rules::post_status( $row[$column], Wpgsi_Update::post_statuses() ) === '' ) {
                return sprintf( __( '"%s" is not a status. Use publish, draft, pending or private.', 'wpgsi' ), trim( $row[$column] ) );
            }
            if ( $field === 'post_date' and Wpgsi_Update::post_date( $row[$column] ) === '' ) {
                return sprintf( __( '"%s" is not a date.', 'wpgsi' ), trim( $row[$column] ) );
            }
        }
        if ( $new ) {
            return ( ($titleColumn === NULL or trim( $row[$titleColumn] ) === '') ? __( 'a new item needs a title.', 'wpgsi' ) : '' );
        }
        $type = get_post_type( (int) $row[$idColumn] );
        if ( !$type ) {
            return sprintf( __( 'there is no item with the ID %s on this site.', 'wpgsi' ), trim( $row[$idColumn] ) );
        }
        if ( !in_array( $type, $types, TRUE ) ) {
            return sprintf( __( 'the ID %1$s belongs to another kind of item (%2$s).', 'wpgsi' ), trim( $row[$idColumn] ), $type );
        }
        if ( get_post_status( (int) $row[$idColumn] ) === 'trash' ) {
            return sprintf( __( 'the item with the ID %s is in the trash.', 'wpgsi' ), trim( $row[$idColumn] ) );
        }
        # Emptied by accident far more often than on purpose
        if ( $titleColumn !== NULL and trim( $row[$titleColumn] ) === '' and get_post_field( 'post_title', (int) $row[$idColumn], 'raw' ) !== '' ) {
            return __( 'the title is empty.', 'wpgsi' );
        }
        return '';
    }

    # Dates as the sheet means them: 05/06/2026 is 5 June or May 6, depending on the language of the sheet
    private function clear_dates(
        $rows,
        $columns,
        $idColumn,
        $spreadsheetID
    ) {
        $column = array_search( 'post_date', $columns, TRUE );
        if ( $column !== FALSE ) {
            $dayFirst = $this->day_first( $spreadsheetID );
            foreach ( $rows as $index => $row ) {
                if ( !in_array( trim( $row[$column] ), array('', '--'), TRUE ) ) {
                    $rows[$index][$column] = Wpgsi_Update::post_date( $row[$column], (int) $row[$idColumn], $dayFirst );
                }
            }
        }
        return $rows;
    }

    private function day_first( $spreadsheetID ) {
        $locale = $this->googleSheet->wpgsi_sheet_locale( $spreadsheetID );
        return ( $locale === '' ? Wpgsi_Update::day_first() : !in_array( $locale, array('en_US', 'en_PH', 'fil_PH'), TRUE ) );
    }

    /**
     * A row without an ID: makes a draft and writes its ID in the sheet. The other fields are filled like any changed row.
     * Without the ID in the sheet the same row would make a new item in every run, so then the draft is deleted again.
     * @since    3.10.0
     * @return   array    array(TRUE, ID) | array(FALSE, message)
     */
    private function create_item(
        $settings,
        $row,
        $number,
        $columns,
        $idColumn,
        $letter,
        $types,
        $mark
    ) {
        # The sheet may have been sorted or changed in the meantime
        $last = Wpgsi_Rules::column_letter( max( array_keys( $columns ) ) );
        $again = $this->googleSheet->wpgsi_read_rows( $settings['SpreadsheetID'], $settings['Worksheet'], 'A' . $number . ':' . $last . $number );
        if ( !$again[0] ) {
            return array(FALSE, $again[1]);
        }
        if ( Wpgsi_Rules::sync_mark( Wpgsi_Rules::sync_cells( ( isset( $again[1][0] ) ? $again[1][0] : array() ), $columns ) ) !== $mark ) {
            return array(FALSE, sprintf( __( 'Row %d changed while it was read. It is tried again next time.', 'wpgsi' ), $number ));
        }
        $titleColumn = array_search( 'post_title', $columns, TRUE );
        $titleColumn = ( $titleColumn === FALSE ? array_search( 'name', $columns, TRUE ) : $titleColumn );
        $id = wp_insert_post( wp_slash( array(
            'post_title'  => sanitize_text_field( $row[$titleColumn] ),
            'post_type'   => $types[0],
            'post_status' => 'draft',
        ) ), TRUE );
        if ( is_wp_error( $id ) ) {
            return array(FALSE, $id->get_error_message());
        }
        $written = $this->googleSheet->wpgsi_write_cell(
            $settings['SpreadsheetID'],
            $settings['Worksheet'],
            $letter . $number,
            $id
        );
        if ( !$written[0] ) {
            wp_delete_post( $id, TRUE );
            return array(FALSE, sprintf( __( 'No new item was made: its ID could not be written in the sheet. %s', 'wpgsi' ), $written[1] ));
        }
        return array(TRUE, $id);
    }

    /**
     * Updates the items through the same code as the "Update Site" menu of the sheet.
     * It works in the name of the user who switched the automatic update on, and stops when that user is no longer an administrator or editor.
     * @since    3.10.0
     * @return   string    Error message, '' when it worked.
     */
    private function apply_rows( $integration, $rows, $times ) {
        $saved = get_post_meta( $integration->ID, 'wpgsi_sync', TRUE );
        $user = ( isset( $saved['user'] ) ? get_userdata( $saved['user'] ) : FALSE );
        if ( !$user or !array_intersect( array('administrator', 'editor'), $user->roles ) ) {
            return __( 'The user who switched this on is no longer an administrator or editor. Save the automatic update again.', 'wpgsi' );
        }
        $changed = array();
        foreach ( array_keys( $rows ) as $index ) {
            $changed[] = ( isset( $times[$index] ) ? $times[$index] : time() );
        }
        $payload = base64_encode( json_encode( array(
            'ID'    => $integration->ID,
            'UID'   => $user->ID,
            'email' => $user->user_email,
        ) ) );
        $token = base64_encode( $payload . '.' . hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ) );
        $status = $integration->post_status;
        # Left by an earlier update that was cut off
        delete_option( 'wpgsi_integration_original_status' );
        ob_start();
        $response = $this->update->wpgsi_callBackFuncAccept( array(
            'token'     => $token,
            'sheetData' => array_values( $rows ),
            'rowTimes'  => $changed,
        ) );
        $data = $response->get_data();
        $error = ( (string) $data['code'] === '200' ? '' : (string) $data['message'] );
        for ($i = 0; $error === '' and $i <= count( $rows ); $i++) {
            $data = $this->update->wpgsi_callBackFuncUpdate()->get_data();
            if ( (string) $data['code'] === '202' ) {
                break;
            }
            if ( (string) $data['code'] !== '201' ) {
                $error = (string) $data['message'];
            }
        }
        ob_end_clean();
        if ( $error !== '' ) {
            # Leave nothing half done behind
            foreach ( array('wpgsi_remote_data', 'wpgsi_integrationID', 'wpgsi_integration_original_status') as $option ) {
                delete_option( $option );
            }
            if ( get_post_status( $integration->ID ) !== $status ) {
                wp_update_post( array(
                    'ID'          => $integration->ID,
                    'post_status' => $status,
                ) );
            }
        }
        return $error;
    }

    # --------------------------------------------------------------------------------
    # Conditions: which changed rows may update the site
    # --------------------------------------------------------------------------------
    /**
     * Tells for every row if the conditions let it update the site.
     * @since    3.10.0
     * @param    array    $groups    From Wpgsi_Rules::sync_condition_columns().
     * @param    array    $sheet     From read_sheet().
     * @param    string   $mode      only | skip
     * @return   callable            function($index, $id): bool
     */
    private function fits( $groups, $sheet, $mode ) {
        $now = current_datetime();
        $dated = array_intersect( array('before', 'after', 'same_day'), array_column( array_merge( array(), ...$groups ), 'operator' ) );
        $dayFirst = ( $dated ? $this->day_first( $sheet['settings']['SpreadsheetID'] ) : FALSE );
        return function ( $index, $id ) use(
            $groups,
            $sheet,
            $mode,
            $now,
            $dayFirst
        ) {
            # A row that can't be used at all is reported as a problem, it does not wait for a condition
            if ( $id and !in_array( get_post_type( $id ), $sheet['types'], TRUE ) ) {
                return TRUE;
            }
            return Wpgsi_Rules::check_sync_conditions(
                $groups,
                function ( $side ) use(
                    $index,
                    $id,
                    $sheet,
                    $now
                ) {
                    return $this->condition_values(
                        $side,
                        $sheet['rows'],
                        $index,
                        $id,
                        $now
                    );
                },
                $now,
                $dayFirst,
                $mode
            );
        };
    }

    # What one side of a condition is now: a list of texts. A new row has no item yet, so everything of its item is empty
    private function condition_values(
        $side,
        $rows,
        $index,
        $id,
        $now
    ) {
        $key = $side['key'];
        $values = array();
        switch ( $side['type'] ) {
            case 'text':
                $values = array($key);
                break;
            case 'column':
                $column = Wpgsi_Rules::column_index( $key );
                $values = array(( isset( $rows[$index][$column] ) ? $rows[$index][$column] : '' ));
                break;
            case 'row':
                $values = $rows[$index];
                break;
            case 'cell':
                preg_match( '/^([A-Z]+)([0-9]+)$/', $key, $cell );
                $column = Wpgsi_Rules::column_index( $cell[1] );
                $values = array(( isset( $rows[$cell[2] - 1][$column] ) ? $rows[$cell[2] - 1][$column] : '' ));
                break;
            case 'site':
                if ( $key === 'weekday' ) {
                    global $wp_locale;
                    $values = array_unique( array($now->format( 'l' ), $wp_locale->get_weekday( $now->format( 'w' ) )) );
                } else {
                    $values = array($now->format( ( $key === 'time' ? 'H:i' : 'Y-m-d' ) ));
                }
                break;
            case 'tax':
                $terms = ( ($id and taxonomy_exists( $key )) ? get_the_terms( $id, $key ) : array() );
                $values = ( is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array() );
                break;
            case 'meta':
                foreach ( ( $id ? get_post_meta( $id, $key ) : array() ) as $value ) {
                    $values = array_merge( $values, ( is_array( $value ) ? array_filter( $value, 'is_scalar' ) : (( is_scalar( $value ) ? array($value) : array() )) ) );
                }
                break;
            case 'item':
                $values = ( $id ? $this->item_values( $id, $key ) : array() );
                break;
        }
        return array_map( function ( $value ) {
            return html_entity_decode( Wpgsi_Rules::to_string( $value ), ENT_QUOTES, 'UTF-8' );
        }, $values );
    }

    private function item_values( $id, $key ) {
        $post = get_post( $id );
        if ( !$post ) {
            return array();
        }
        if ( $key === 'post_author' ) {
            $author = get_userdata( $post->post_author );
            return ( $author ? array($author->display_name, $author->user_login) : array() );
        }
        if ( $key === 'thumbnail' ) {
            return array(get_the_post_thumbnail_url( $id, 'full' ));
        }
        if ( strpos( $key, 'post_' ) === 0 ) {
            return array($post->{$key});
        }
        $product = ( function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : FALSE );
        $getter = 'get_' . $key;
        return ( ($product and is_callable( array($product, $getter) )) ? array($product->{$getter}( 'edit' )) : array() );
    }

    # Row numbers for a message: "2, 5, 9 ..."
    private function row_numbers( $held ) {
        $numbers = array_map( function ( $index ) {
            return $index + 1;
        }, array_keys( $held ) );
        return implode( ', ', array_slice( $numbers, 0, 10 ) ) . (( count( $numbers ) > 10 ? ' ...' : '' ));
    }

    /**
     * Row 1 of the sheet as it is now, so a column that was just added can be used in a condition. The saved titles when Google does not answer.
     * @since    3.10.0
     * @return   array    column index => title
     */
    public function sheet_titles( $integrationID ) {
        $settings = json_decode( get_post_field( 'post_excerpt', $integrationID, 'raw' ), TRUE );
        $content = json_decode( get_post_field( 'post_content', $integrationID, 'raw' ), TRUE );
        $titles = ( (isset( $content[0] ) and is_array( $content[0] )) ? array_values( $content[0] ) : array() );
        if ( isset( $settings['SpreadsheetID'], $settings['Worksheet'] ) ) {
            $read = $this->googleSheet->wpgsi_read_rows( $settings['SpreadsheetID'], $settings['Worksheet'], '1:1' );
            if ( $read[0] and isset( $read[1][0] ) ) {
                $titles = $read[1][0];
            }
        }
        return array_map( array('Wpgsi_Rules', 'clean_cell'), $titles );
    }

    /**
     * Choices of a condition, in groups: "type:key" => label. "cell:", "meta:" and "text:" need a text.
     * @since    3.10.0
     * @param    int      $integrationID
     * @param    array    $titles         Column index => title.
     */
    public static function condition_choices( $integrationID, $titles ) {
        $settings = json_decode( get_post_field( 'post_excerpt', $integrationID, 'raw' ), TRUE );
        $types = self::item_type( ( isset( $settings['DataSourceID'] ) ? $settings['DataSourceID'] : '' ) );
        $row = array();
        foreach ( $titles as $index => $title ) {
            $row['column:' . Wpgsi_Rules::column_letter( $index )] = Wpgsi_Rules::column_letter( $index ) . ' · ' . (( $title !== '' ? $title : __( 'no title', 'wpgsi' ) ));
        }
        $row['row:any'] = __( 'Any cell of the row', 'wpgsi' );
        $item = array(
            'item:post_title'    => __( 'Title', 'wpgsi' ),
            'item:post_status'   => __( 'Status', 'wpgsi' ),
            'item:post_author'   => __( 'Author', 'wpgsi' ),
            'item:post_date'     => __( 'Publish date', 'wpgsi' ),
            'item:post_modified' => __( 'Last change', 'wpgsi' ),
            'item:post_excerpt'  => __( 'Excerpt', 'wpgsi' ),
            'item:thumbnail'     => __( 'Image', 'wpgsi' ),
        );
        if ( $types[0] === 'product' ) {
            $item += array(
                'item:price'          => __( 'Price', 'wpgsi' ),
                'item:regular_price'  => __( 'Regular price', 'wpgsi' ),
                'item:sale_price'     => __( 'Sale price', 'wpgsi' ),
                'item:sku'            => __( 'SKU', 'wpgsi' ),
                'item:stock_quantity' => __( 'Stock quantity', 'wpgsi' ),
                'item:stock_status'   => __( 'Stock status', 'wpgsi' ),
            );
        }
        foreach ( $types as $type ) {
            foreach ( get_object_taxonomies( $type, 'objects' ) as $taxonomy ) {
                if ( $taxonomy->show_ui ) {
                    $item['tax:' . $taxonomy->name] = $taxonomy->labels->name;
                }
            }
        }
        $item['meta:'] = __( 'A custom field', 'wpgsi' );
        return array(
            array(
                'label' => __( 'This row of the sheet', 'wpgsi' ),
                'items' => $row,
            ),
            array(
                'label' => __( 'The rest of the sheet', 'wpgsi' ),
                'items' => array(
                    'cell:' => __( 'One cell, like H1', 'wpgsi' ),
                ),
            ),
            array(
                'label' => __( 'The item on this site now', 'wpgsi' ),
                'items' => $item,
            ),
            array(
                'label' => __( 'The clock of this site', 'wpgsi' ),
                'items' => array(
                    'site:date'    => __( 'Date', 'wpgsi' ),
                    'site:time'    => __( 'Time', 'wpgsi' ),
                    'site:weekday' => __( 'Day of the week', 'wpgsi' ),
                ),
            )
        );
    }

    # Everything admin/js/wpgsi-conditions.js needs
    public static function condition_form( $integrationID, $titles ) {
        global $wp_locale;
        return array(
            'groups'  => ( self::settings( $integrationID )['conditions'] ?: array() ),
            'choices' => self::condition_choices( $integrationID, $titles ),
            'rules'   => array(
                'equals'       => __( 'is', 'wpgsi' ),
                'not_equals'   => __( 'is not', 'wpgsi' ),
                'one_of'       => __( 'is one of', 'wpgsi' ),
                'contains'     => __( 'contains', 'wpgsi' ),
                'not_contains' => __( 'does not contain', 'wpgsi' ),
                'empty'        => __( 'is empty', 'wpgsi' ),
                'not_empty'    => __( 'is not empty', 'wpgsi' ),
                'greater'      => __( 'is greater than', 'wpgsi' ),
                'less'         => __( 'is less than', 'wpgsi' ),
                'before'       => __( 'is before', 'wpgsi' ),
                'after'        => __( 'is after', 'wpgsi' ),
                'same_day'     => __( 'is on the day', 'wpgsi' ),
            ),
            'hints'   => array(
                'item:post_status'  => array(
                    'publish',
                    'draft',
                    'pending',
                    'private',
                    'future'
                ),
                'item:stock_status' => array('instock', 'outofstock', 'onbackorder'),
                'site:weekday'      => array_values( $wp_locale->weekday ),
            ),
            'text'    => array(
                'site'       => __( 'Site', 'wpgsi' ),
                'typed'      => __( 'this value', 'wpgsi' ),
                'left'       => __( 'What to look at', 'wpgsi' ),
                'rule'       => __( 'Rule', 'wpgsi' ),
                'right'      => __( 'Compare with', 'wpgsi' ),
                'choose'     => __( 'Choose ...', 'wpgsi' ),
                'cell'       => __( 'Cell, like H1', 'wpgsi' ),
                'meta'       => __( 'Name of the field', 'wpgsi' ),
                'value'      => __( 'Value', 'wpgsi' ),
                'list'       => __( 'red, green, blue', 'wpgsi' ),
                'date'       => __( '2026-12-31 or 7 days ago', 'wpgsi' ),
                'remove'     => __( 'Remove condition', 'wpgsi' ),
                'and'        => __( 'and', 'wpgsi' ),
                'or'         => __( 'or', 'wpgsi' ),
                'add'        => __( 'Add condition', 'wpgsi' ),
                'addOr'      => __( 'Add "or"', 'wpgsi' ),
                'onlyWords'  => __( 'A row you change updates this site only when %s.', 'wpgsi' ),
                'skipWords'  => __( 'A row you change is skipped when %s.', 'wpgsi' ),
                'cellWords'  => __( 'cell %s', 'wpgsi' ),
                'metaWords'  => __( 'the custom field %s', 'wpgsi' ),
                'siteWords'  => __( '%s on this site', 'wpgsi' ),
                'incomplete' => __( 'This condition is not complete. Fill it in, or remove it.', 'wpgsi' ),
                'testing'    => __( 'Reading your sheet ...', 'wpgsi' ),
                'failed'     => __( 'The test did not work. Reload the page and try again.', 'wpgsi' ),
                'used'       => __( 'Used', 'wpgsi' ),
                'skipped'    => __( 'Skipped', 'wpgsi' ),
                'row'        => __( 'Row', 'wpgsi' ),
            ),
        );
    }

    /**
     * "Test on the sheet": which rows the conditions in the form let through right now. Nothing is changed or saved.
     * @since    3.10.0
     */
    public function wpgsi_test_conditions() {
        $id = ( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_sync_' . $id, array(
            'post_type' => 'wpgsiIntegration',
            'id'        => $id,
            'ajax'      => TRUE,
        ) );
        if ( !self::professional() ) {
            wp_send_json( array(FALSE, __( 'Conditions are in the Professional version.', 'wpgsi' )) );
        }
        $groups = Wpgsi_Rules::sanitize_sync_conditions( ( isset( $_POST['conditions'] ) ? wp_unslash( $_POST['conditions'] ) : '' ) );
        if ( !$groups ) {
            wp_send_json( array(FALSE, __( 'A condition is not complete. Fill it in, or remove it.', 'wpgsi' )) );
        }
        $sheet = $this->read_sheet( $id, $groups );
        if ( !$sheet[0] ) {
            wp_send_json( array(FALSE, $sheet[1]) );
        }
        $sheet = $sheet[1];
        $fits = $this->fits( $sheet['groups'], $sheet, ( (isset( $_POST['mode'] ) and $_POST['mode'] === 'skip') ? 'skip' : 'only' ) );
        $title = array_search( 'post_title', $sheet['columns'], TRUE );
        $title = ( $title === FALSE ? array_search( 'name', $sheet['columns'], TRUE ) : $title );
        $rows = array();
        $total = 0;
        $count = 0;
        foreach ( array_slice(
            $sheet['rows'],
            1,
            500,
            TRUE
        ) as $index => $row ) {
            if ( trim( implode( '', $row ) ) === '' ) {
                continue;
            }
            $itemID = ( isset( $row[$sheet['idColumn']] ) ? absint( $row[$sheet['idColumn']] ) : 0 );
            $ok = $fits( $index, $itemID );
            $total++;
            $count += ( $ok ? 1 : 0 );
            if ( count( $rows ) < 50 ) {
                $label = ( ($title !== FALSE and isset( $row[$title] )) ? $row[$title] : implode( ' · ', array_slice( array_filter( $row, 'strlen' ), 0, 3 ) ) );
                $rows[] = array(
                    'number' => $index + 1,
                    'label'  => wp_html_excerpt( $label, 80, '...' ),
                    'fits'   => $ok,
                );
            }
        }
        wp_send_json( array(TRUE, sprintf( __( '%1$d of %2$d rows would be used now. Nothing was changed. A real check only looks at rows you changed in the sheet.', 'wpgsi' ), $count, $total ), $rows) );
    }

    # --------------------------------------------------------------------------------
    # Page
    # --------------------------------------------------------------------------------
    public static function page_url( $integrationID, $result = '' ) {
        return admin_url( 'admin.php?page=wpgsi&action=remoteUpdate&way=automatic&id=' . absint( $integrationID ) . (( $result !== '' ? '&rms=' . $result : '' )) );
    }

    # Saves the form of the "Automatic" tab
    public function wpgsi_save_sync() {
        $id = ( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_sync_' . $id, array(
            'post_type' => 'wpgsiIntegration',
            'id'        => $id,
        ) );
        $sync = Wpgsi_Rules::sanitize_sync( ( isset( $_POST['sync'] ) ? wp_unslash( $_POST['sync'] ) : array() ), self::professional() );
        if ( !self::professional() ) {
            # Conditions are Professional. Saved ones keep working, so no row slips through when a licence ends; they can only be removed
            $sync = array_merge( $sync, array_intersect_key( self::settings( $id ), array(
                'conditions' => 1,
                'mode'       => 1,
                'unfit'      => 1,
            ) ) );
            if ( !empty( $_POST['removeConditions'] ) ) {
                $sync['conditions'] = array();
            }
        } elseif ( $sync['conditions'] === FALSE or !$sync['conditions'] and isset( $_POST['sync']['mode'] ) and $_POST['sync']['mode'] !== 'all' ) {
            wp_redirect( self::page_url( $id, 'sync_condition' ) );
            exit;
        }
        $sync['user'] = get_current_user_id();
        update_post_meta( $id, 'wpgsi_sync', wp_slash( $sync ) );
        $this->plan_next( $id );
        $this->common->wpgsi_log(
            get_class( $this ),
            __METHOD__,
            "200",
            "SUCCESS: automatic update from the sheet for Integration " . $id . ": " . self::when_text( $id ) . ".",
            array(
                "integration_id" => $id,
            )
        );
        if ( $sync['every'] === '' ) {
            delete_post_meta( $id, 'wpgsi_sync_rows' );
            delete_post_meta( $id, 'wpgsi_sync_sent' );
            delete_post_meta( $id, 'wpgsi_sync_result' );
            wp_redirect( self::page_url( $id, 'sync_off' ) );
            exit;
        }
        # A schedule only makes sense with "Update from sheet" on
        update_post_meta( $id, 'remoteUpdateStatus', TRUE );
        # First time: remember the rows now, so changes count from this moment
        if ( !get_post_meta( $id, 'wpgsi_sync_rows', TRUE ) ) {
            $result = $this->wpgsi_run( $id );
            wp_redirect( self::page_url( $id, ( $result[0] ? 'sync_on' : (( $result[0] === NULL ? 'sync_saved' : 'sync_failed' )) ) ) );
            exit;
        }
        wp_redirect( self::page_url( $id, 'sync_saved' ) );
        exit;
    }

    # "Check now"
    public function wpgsi_sync_now() {
        $id = ( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
        $this->common->wpgsi_verify_request( 'wpgsi_sync_' . $id, array(
            'post_type' => 'wpgsiIntegration',
            'id'        => $id,
        ) );
        $result = $this->wpgsi_run( $id );
        wp_redirect( self::page_url( $id, ( $result[0] ? 'sync_done' : (( $result[0] === NULL ? 'sync_busy' : 'sync_failed' )) ) ) );
        exit;
    }

}
