<?php

/**
 * Extra data sources (Professional): Elementor Pro Forms, Jetpack Forms, Everest Forms, MemberPress,
 * LearnDash, Easy Digital Downloads, WooCommerce Subscriptions and, since 3.10.0, GiveWP, Ultimate Member,
 * Tutor LMS, Amelia and Paid Memberships Pro.
 * Each source works like the built-in ones: it lists its events and fields for the integration form,
 * and its hook callback builds a data array and hands it to Wpgsi_Events::wpgsi_eventBoss().
 * @since      3.9.0
 * @package    Wpgsi
 * @subpackage Wpgsi/includes
 */
class Wpgsi_Sources {
    /**
     * Common methods object.
     * @since    3.9.0
     */
    public $common;

    /**
     * Events object (wpgsi_eventBoss, wpgsi_integrations).
     * @since    3.9.0
     */
    public $events;

    /**
     * Per request cache of wpgsi_sources().
     * @since    3.9.0
     */
    private $cache = NULL;

    /**
     * New GiveWP donations and Ultimate Member registrations of this request [id => TRUE]. Both plugins finish
     * them later in the same request, so they are sent at its end (wpgsi_send_new).
     * @since    3.10.0
     */
    private $giveNew = array();

    private $umNew = array();

    /**
     * GiveWP donations already sent as completed in this request [id => TRUE].
     * @since    3.10.0
     */
    private $giveCompleted = array();

    public function __construct( $common, $events ) {
        $this->common = $common;
        $this->events = $events;
    }

    /**
     * All events of the active extra sources.
     * @since    3.9.0
     * @return   array    array(TRUE, events [id => title], fields [id => [key => title]], platforms [id => platform])
     */
    public function wpgsi_sources() {
        if ( $this->cache !== NULL ) {
            return $this->cache;
        }
        $events = array();
        $fields = array();
        $platforms = array();
        $all = array(
            'elementorForm'   => $this->elementor_forms(),
            'jetpackForm'     => $this->jetpack_forms(),
            'everestForm'     => $this->everest_forms(),
            'memberPress'     => $this->memberpress_events(),
            'learnDash'       => $this->learndash_events(),
            'edd'             => $this->edd_events(),
            'wcSubscription'  => $this->wcs_events(),
            'giveWP'          => $this->give_events(),
            'ultimateMember'  => $this->um_events(),
            'tutorLMS'        => $this->tutor_events(),
            'amelia'          => $this->amelia_events(),
            'paidMemberships' => $this->pmpro_events(),
        );
        foreach ( $all as $platform => $source ) {
            foreach ( $source[0] as $id => $title ) {
                $events[$id] = $title;
                $fields[$id] = ( isset( $source[1][$id] ) ? $source[1][$id] : array() );
                $platforms[$id] = $platform;
            }
        }
        $this->cache = array(
            TRUE,
            $events,
            $fields,
            $platforms
        );
        return $this->cache;
    }

    # ================================================================================
    # Discovery (events & fields for the integration form)
    # ================================================================================
    /**
     * Elementor Pro forms, found in the Elementor page data.
     * @since    3.9.0
     */
    private function elementor_forms() {
        if ( !defined( 'ELEMENTOR_PRO_VERSION' ) ) {
            return array(array(), array());
        }
        global $wpdb;
        $events = array();
        $fields = array();
        $rows = $wpdb->get_results( "SELECT {$wpdb->postmeta}.post_id, {$wpdb->postmeta}.meta_value, {$wpdb->posts}.post_title FROM {$wpdb->postmeta} INNER JOIN {$wpdb->posts} ON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id WHERE {$wpdb->postmeta}.meta_key = '_elementor_data' AND {$wpdb->posts}.post_status IN ('publish','private','draft') AND {$wpdb->postmeta}.meta_value LIKE '%\"widgetType\":\"form\"%'" );
        foreach ( (array) $rows as $row ) {
            $elements = json_decode( $row->meta_value, TRUE );
            if ( is_array( $elements ) ) {
                $this->elementor_walk(
                    $elements,
                    $row->post_title,
                    $events,
                    $fields
                );
            }
        }
        return array($events, $fields);
    }

    private function elementor_walk(
        $elements,
        $pageTitle,
        &$events,
        &$fields
    ) {
        foreach ( $elements as $element ) {
            if ( !is_array( $element ) ) {
                continue;
            }
            if ( isset( $element['widgetType'], $element['id'] ) and $element['widgetType'] == 'form' ) {
                $settings = ( isset( $element['settings'] ) ? $element['settings'] : array() );
                $name = ( !empty( $settings['form_name'] ) ? $settings['form_name'] : 'Form' );
                $id = 'elementor_' . $element['id'];
                $events[$id] = 'Elementor - ' . $name . ' (' . $pageTitle . ')';
                $fields[$id] = array();
                if ( isset( $settings['form_fields'] ) and is_array( $settings['form_fields'] ) ) {
                    foreach ( $settings['form_fields'] as $field ) {
                        $key = ( !empty( $field['custom_id'] ) ? $field['custom_id'] : (( isset( $field['_id'] ) ? $field['_id'] : '' )) );
                        if ( $key !== '' ) {
                            $fields[$id][$key] = ( !empty( $field['field_label'] ) ? $field['field_label'] : $key );
                        }
                    }
                }
                $fields[$id] += $this->submitted_fields();
            }
            if ( !empty( $element['elements'] ) and is_array( $element['elements'] ) ) {
                $this->elementor_walk(
                    $element['elements'],
                    $pageTitle,
                    $events,
                    $fields
                );
            }
        }
    }

    /**
     * Jetpack contact forms, found in post and page blocks.
     * @since    3.9.0
     */
    private function jetpack_forms() {
        if ( !defined( 'JETPACK__VERSION' ) or !function_exists( 'parse_blocks' ) ) {
            return array(array(), array());
        }
        global $wpdb;
        $events = array();
        $fields = array();
        $posts = $wpdb->get_results( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE '%wp:jetpack/contact-form%'" );
        foreach ( (array) $posts as $post ) {
            $id = 'jetpack_' . $post->ID;
            $labels = array();
            $this->jetpack_labels( parse_blocks( $post->post_content ), $labels );
            $events[$id] = 'Jetpack Form - ' . $post->post_title;
            $fields[$id] = array();
            foreach ( $labels as $label ) {
                $fields[$id][$this->field_key( $label )] = $label;
            }
            $fields[$id] += array(
                'entry_title'     => 'Page Title',
                'entry_permalink' => 'Page URL',
                'feedback_id'     => 'Feedback ID',
            ) + $this->submitted_fields();
        }
        return array($events, $fields);
    }

    private function jetpack_labels( $blocks, &$labels ) {
        foreach ( (array) $blocks as $block ) {
            if ( isset( $block['blockName'] ) and strpos( (string) $block['blockName'], 'jetpack/field-' ) === 0 and !empty( $block['attrs']['label'] ) ) {
                $labels[] = $block['attrs']['label'];
            }
            if ( !empty( $block['innerBlocks'] ) ) {
                $this->jetpack_labels( $block['innerBlocks'], $labels );
            }
        }
    }

    /**
     * Everest Forms.
     * @since    3.9.0
     */
    private function everest_forms() {
        if ( !class_exists( 'EverestForms' ) ) {
            return array(array(), array());
        }
        $events = array();
        $fields = array();
        foreach ( get_posts( array(
            'post_type'      => 'everest_form',
            'post_status'    => 'any',
            'posts_per_page' => -1,
        ) ) as $form ) {
            $id = 'everest_' . $form->ID;
            $data = json_decode( $form->post_content, TRUE );
            $events[$id] = 'Everest Forms - ' . $form->post_title;
            $fields[$id] = array();
            if ( isset( $data['form_fields'] ) and is_array( $data['form_fields'] ) ) {
                foreach ( $data['form_fields'] as $fieldID => $field ) {
                    $fields[$id][$fieldID] = ( !empty( $field['label'] ) ? $field['label'] : $fieldID );
                }
            }
            $fields[$id] += array(
                'entry_id' => 'Entry ID',
            ) + $this->submitted_fields();
        }
        return array($events, $fields);
    }

    /**
     * MemberPress events.
     * @since    3.9.0
     */
    private function memberpress_events() {
        if ( !defined( 'MEPR_VERSION' ) ) {
            return array(array(), array());
        }
        $fields = $this->user_fields() + array(
            'membershipID'  => 'Membership ID',
            'membership'    => 'Membership',
            'amount'        => 'Amount',
            'total'         => 'Total',
            'status'        => 'Status',
            'transactionID' => 'Transaction / Subscription ID',
            'gateway'       => 'Payment Gateway',
            'created'       => 'Created',
            'expires'       => 'Expires',
        ) + $this->submitted_fields();
        $events = array(
            'mepr_signup'      => 'MemberPress - New member signup',
            'mepr_transaction' => 'MemberPress - Transaction completed',
            'mepr_cancelled'   => 'MemberPress - Subscription cancelled',
        );
        return array($events, array_fill_keys( array_keys( $events ), $fields ));
    }

    /**
     * LearnDash events.
     * @since    3.9.0
     */
    private function learndash_events() {
        if ( !defined( 'LEARNDASH_VERSION' ) ) {
            return array(array(), array());
        }
        $fields = $this->user_fields() + array(
            'courseID'    => 'Course ID',
            'courseTitle' => 'Course Title',
            'lessonID'    => 'Lesson ID',
            'lessonTitle' => 'Lesson Title',
            'quizID'      => 'Quiz ID',
            'quizTitle'   => 'Quiz Title',
            'score'       => 'Quiz Score',
            'percentage'  => 'Quiz Percentage',
            'pass'        => 'Quiz Passed',
            'points'      => 'Quiz Points',
            'totalPoints' => 'Quiz Total Points',
        ) + $this->submitted_fields();
        $events = array(
            'ld_course_enrolled'  => 'LearnDash - User enrolled in course',
            'ld_course_completed' => 'LearnDash - Course completed',
            'ld_lesson_completed' => 'LearnDash - Lesson completed',
            'ld_quiz_completed'   => 'LearnDash - Quiz completed',
        );
        return array($events, array_fill_keys( array_keys( $events ), $fields ));
    }

    /**
     * Easy Digital Downloads events.
     * @since    3.9.0
     */
    private function edd_events() {
        if ( !class_exists( 'Easy_Digital_Downloads' ) ) {
            return array(array(), array());
        }
        $fields = array(
            'paymentID'     => 'Payment ID',
            'paymentNumber' => 'Payment Number',
            'email'         => 'Customer Email',
            'firstName'     => 'First Name',
            'lastName'      => 'Last Name',
            'products'      => 'Products',
            'quantity'      => 'Quantity',
            'subtotal'      => 'Subtotal',
            'tax'           => 'Tax',
            'discount'      => 'Discount Codes',
            'total'         => 'Total',
            'currency'      => 'Currency',
            'gateway'       => 'Payment Gateway',
            'status'        => 'Status',
            'date'          => 'Date',
            'transactionID' => 'Transaction ID',
        ) + $this->submitted_fields();
        return array(array(
            'edd_purchase' => 'Easy Digital Downloads - Purchase completed',
        ), array(
            'edd_purchase' => $fields,
        ));
    }

    /**
     * WooCommerce Subscriptions status events.
     * @since    3.9.0
     */
    private function wcs_events() {
        if ( !class_exists( 'WC_Subscriptions' ) ) {
            return array(array(), array());
        }
        $fields = array(
            'subscriptionID'   => 'Subscription ID',
            'status'           => 'Status',
            'oldStatus'        => 'Previous Status',
            'parentOrderID'    => 'Parent Order ID',
            'customerID'       => 'Customer ID',
            'billingEmail'     => 'Billing Email',
            'billingFirstName' => 'Billing First Name',
            'billingLastName'  => 'Billing Last Name',
            'billingPhone'     => 'Billing Phone',
            'products'         => 'Products',
            'total'            => 'Recurring Total',
            'currency'         => 'Currency',
            'billingPeriod'    => 'Billing Period',
            'billingInterval'  => 'Billing Interval',
            'startDate'        => 'Start Date',
            'nextPayment'      => 'Next Payment',
            'endDate'          => 'End Date',
            'paymentMethod'    => 'Payment Method',
        ) + $this->submitted_fields();
        $events = array(
            'wcs-active'         => 'WooCommerce Subscription Active',
            'wcs-on-hold'        => 'WooCommerce Subscription On-hold',
            'wcs-pending-cancel' => 'WooCommerce Subscription Pending Cancellation',
            'wcs-cancelled'      => 'WooCommerce Subscription Cancelled',
            'wcs-expired'        => 'WooCommerce Subscription Expired',
        );
        return array($events, array_fill_keys( array_keys( $events ), $fields ));
    }

    /**
     * GiveWP (Give) donation events.
     * @since    3.10.0
     */
    private function give_events() {
        if ( !defined( 'GIVE_VERSION' ) or !class_exists( '\\Give\\Donations\\Models\\Donation' ) ) {
            return array(array(), array());
        }
        $fields = array(
            'donationID'    => 'Donation ID',
            'status'        => 'Status',
            'amount'        => 'Amount',
            'currency'      => 'Currency',
            'feeRecovered'  => 'Fee Paid by Donor',
            'donationType'  => 'Donation Type',
            'donationDate'  => 'Donation Date',
            'formID'        => 'Form ID',
            'formTitle'     => 'Form Title',
            'campaign'      => 'Campaign',
            'donorID'       => 'Donor ID',
            'title'         => 'Title (Mr., Ms.)',
            'firstName'     => 'First Name',
            'lastName'      => 'Last Name',
            'email'         => 'Donor Email',
            'phone'         => 'Phone',
            'company'       => 'Company',
            'comment'       => 'Comment',
            'anonymous'     => 'Anonymous',
            'address1'      => 'Address 1',
            'address2'      => 'Address 2',
            'city'          => 'City',
            'state'         => 'State',
            'zip'           => 'Zip / Postcode',
            'country'       => 'Country',
            'gateway'       => 'Payment Method',
            'transactionID' => 'Transaction ID',
            'mode'          => 'Payment Mode',
        );
        foreach ( $this->give_custom_fields() as $key => $label ) {
            $fields['custom_' . $key] = $label;
        }
        $fields += $this->submitted_fields();
        $events = array(
            'give_completed' => 'GiveWP - Donation completed',
            'give_new'       => 'GiveWP - New donation (also when not paid yet)',
            'give_status'    => 'GiveWP - Donation status changed',
        );
        $fields = array_fill_keys( array_keys( $events ), $fields );
        $fields['give_status'] = array_slice(
            $fields['give_status'],
            0,
            2,
            TRUE
        ) + array(
            'oldStatus' => 'Previous Status',
        ) + $fields['give_status'];
        return array($events, $fields);
    }

    /**
     * The extra fields of all GiveWP forms made with the visual form builder [name => label].
     * @since    3.10.0
     */
    private function give_custom_fields() {
        global $wpdb;
        $found = array();
        $table = $wpdb->prefix . 'give_formmeta';
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) ) ) !== $table ) {
            return $found;
        }
        foreach ( (array) $wpdb->get_col( "SELECT meta_value FROM {$table} WHERE meta_key = 'formBuilderFields'" ) as $json ) {
            $blocks = json_decode( (string) $json, TRUE );
            if ( is_array( $blocks ) ) {
                $this->give_walk( $blocks, $found );
            }
        }
        return $found;
    }

    private function give_walk( $blocks, &$found ) {
        foreach ( $blocks as $block ) {
            if ( !is_array( $block ) ) {
                continue;
            }
            $attributes = ( (isset( $block['attributes'] ) and is_array( $block['attributes'] )) ? $block['attributes'] : array() );
            if ( !empty( $attributes['fieldName'] ) and is_string( $attributes['fieldName'] ) ) {
                $name = $attributes['fieldName'];
                $found[$name] = ( (!empty( $attributes['label'] ) and is_string( $attributes['label'] )) ? wp_strip_all_tags( $attributes['label'] ) : $name );
            }
            if ( !empty( $block['innerBlocks'] ) and is_array( $block['innerBlocks'] ) ) {
                $this->give_walk( $block['innerBlocks'], $found );
            }
        }
    }

    /**
     * Ultimate Member events. The fields of all its forms are added, passwords never.
     * @since    3.10.0
     */
    private function um_events() {
        if ( !function_exists( 'UM' ) ) {
            return array(array(), array());
        }
        $fields = $this->user_fields() + array(
            'role'          => 'Role',
            'accountStatus' => 'Account Status',
            'profileURL'    => 'Profile URL',
            'registered'    => 'Registered',
            'website'       => 'Website',
            'description'   => 'Biography',
        );
        foreach ( $this->um_form_fields() as $key => $label ) {
            $fields['um_' . $key] = $label;
        }
        $fields += $this->submitted_fields();
        $events = array(
            'um_registration' => 'Ultimate Member - New registration',
            'um_profile'      => 'Ultimate Member - Profile updated',
            'um_status'       => 'Ultimate Member - Account status changed',
        );
        $fields = array_fill_keys( array_keys( $events ), $fields );
        $fields['um_status']['oldStatus'] = 'Previous Account Status';
        return array($events, $fields);
    }

    /**
     * The fields of all Ultimate Member forms [meta key => title]: no passwords, no fields the user already has.
     * @since    3.10.0
     */
    private function um_form_fields() {
        $found = array();
        $skip = array(
            'user_login',
            'username',
            'user_email',
            'first_name',
            'last_name',
            'display_name',
            'user_url',
            'description',
            'role',
            'role_select',
            'role_radio'
        );
        foreach ( get_posts( array(
            'post_type'        => 'um_form',
            'post_status'      => 'publish',
            'posts_per_page'   => -1,
            'suppress_filters' => TRUE,
        ) ) as $form ) {
            $formFields = get_post_meta( $form->ID, '_um_custom_fields', TRUE );
            foreach ( ( is_array( $formFields ) ? $formFields : array() ) as $field ) {
                $key = ( (isset( $field['metakey'] ) and is_string( $field['metakey'] )) ? $field['metakey'] : '' );
                $type = ( isset( $field['type'] ) ? $field['type'] : '' );
                if ( $key === '' or $type === 'password' or stripos( $key, 'password' ) !== FALSE or in_array( $key, $skip, TRUE ) ) {
                    continue;
                }
                $found[$key] = ( !empty( $field['label'] ) ? $field['label'] : (( !empty( $field['title'] ) ? $field['title'] : $key )) );
            }
        }
        return $found;
    }

    /**
     * Tutor LMS events.
     * @since    3.10.0
     */
    private function tutor_events() {
        if ( !defined( 'TUTOR_VERSION' ) or !function_exists( 'tutor_utils' ) ) {
            return array(array(), array());
        }
        $course = $this->user_fields() + array(
            'courseID'    => 'Course ID',
            'courseTitle' => 'Course Title',
            'instructor'  => 'Instructor',
        );
        $lesson = $course + array(
            'lessonID'    => 'Lesson ID',
            'lessonTitle' => 'Lesson Title',
        );
        $quiz = $course + array(
            'quizID'      => 'Quiz ID',
            'quizTitle'   => 'Quiz Title',
            'attemptID'   => 'Quiz Attempt ID',
            'result'      => 'Result',
            'earnedMarks' => 'Earned Marks',
            'totalMarks'  => 'Total Marks',
            'percentage'  => 'Percentage',
            'questions'   => 'Questions',
            'answered'    => 'Answered Questions',
            'startedAt'   => 'Started',
            'endedAt'     => 'Finished',
        );
        $date = $this->submitted_fields();
        $events = array(
            'tutor_enrolled'         => 'Tutor LMS - Student enrolled in course',
            'tutor_lesson_completed' => 'Tutor LMS - Lesson completed',
            'tutor_quiz_finished'    => 'Tutor LMS - Quiz finished',
            'tutor_quiz_reviewed'    => 'Tutor LMS - Quiz reviewed by the teacher',
            'tutor_course_completed' => 'Tutor LMS - Course completed',
        );
        return array($events, array(
            'tutor_enrolled'         => $course + array(
                'enrollmentID' => 'Enrollment ID',
            ) + $date,
            'tutor_lesson_completed' => $lesson + $date,
            'tutor_quiz_finished'    => $quiz + $date,
            'tutor_quiz_reviewed'    => $quiz + $date,
            'tutor_course_completed' => $course + $date,
        ));
    }

    /**
     * Amelia booking events.
     * @since    3.10.0
     */
    private function amelia_events() {
        if ( !defined( 'AMELIA_VERSION' ) ) {
            return array(array(), array());
        }
        global $wpdb;
        $fields = array(
            'bookingID'         => 'Booking ID',
            'bookingStatus'     => 'Booking Status',
            'type'              => 'Booking Type',
            'name'              => 'Service / Event Name',
            'start'             => 'Start',
            'end'               => 'End',
            'startDate'         => 'Start Date',
            'startTime'         => 'Start Time',
            'persons'           => 'Number of People',
            'customerID'        => 'Customer ID',
            'customerFirstName' => 'Customer First Name',
            'customerLastName'  => 'Customer Last Name',
            'customerEmail'     => 'Customer Email',
            'customerPhone'     => 'Customer Phone',
            'customerNote'      => 'Customer Note',
            'employee'          => 'Employee',
            'employeeEmail'     => 'Employee Email',
            'location'          => 'Location',
            'price'             => 'Price',
            'paymentAmount'     => 'Payment Amount',
            'paymentStatus'     => 'Payment Status',
            'paymentMethod'     => 'Payment Method',
            'coupon'            => 'Coupon',
            'appointmentID'     => 'Appointment / Event ID',
            'internalNote'      => 'Internal Note',
            'bookedAt'          => 'Booked At',
        );
        $table = $wpdb->prefix . 'amelia_custom_fields';
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) ) ) === $table ) {
            foreach ( (array) $wpdb->get_results( "SELECT id, label FROM {$table} WHERE type <> 'content' ORDER BY position" ) as $field ) {
                $fields['custom_' . $field->id] = ( $field->label ? wp_strip_all_tags( $field->label ) : 'Custom Field ' . $field->id );
            }
        }
        $fields += $this->submitted_fields();
        $events = array(
            'amelia_appointment' => 'Amelia - New appointment booking',
            'amelia_event'       => 'Amelia - New event booking',
            'amelia_canceled'    => 'Amelia - Booking canceled',
            'amelia_status'      => 'Amelia - Booking status changed',
            'amelia_rescheduled' => 'Amelia - Appointment moved to another time',
        );
        return array($events, array_fill_keys( array_keys( $events ), $fields ));
    }

    /**
     * Paid Memberships Pro events.
     * @since    3.10.0
     */
    private function pmpro_events() {
        if ( !defined( 'PMPRO_VERSION' ) ) {
            return array(array(), array());
        }
        $date = $this->submitted_fields();
        $member = $this->user_fields() + array(
            'levelID'        => 'Level ID',
            'level'          => 'Membership Level',
            'memberStatus'   => 'Membership Status',
            'initialPayment' => 'Initial Payment',
            'billingAmount'  => 'Recurring Amount',
            'billingPeriod'  => 'Billing Period',
            'startDate'      => 'Start Date',
            'endDate'        => 'End Date',
        );
        $order = array(
            'orderID'        => 'Order ID',
            'orderCode'      => 'Order Code',
            'orderStatus'    => 'Order Status',
            'orderDate'      => 'Order Date',
            'subtotal'       => 'Subtotal',
            'tax'            => 'Tax',
            'total'          => 'Total',
            'currency'       => 'Currency',
            'gateway'        => 'Payment Gateway',
            'paymentType'    => 'Payment Type',
            'transactionID'  => 'Transaction ID',
            'subscriptionID' => 'Subscription ID',
            'discountCode'   => 'Discount Code',
            'billingName'    => 'Billing Name',
            'billingStreet'  => 'Billing Street',
            'billingCity'    => 'Billing City',
            'billingState'   => 'Billing State',
            'billingZip'     => 'Billing Zip / Postcode',
            'billingCountry' => 'Billing Country',
            'billingPhone'   => 'Billing Phone',
        );
        $events = array(
            'pmpro_checkout'  => 'Paid Memberships Pro - Checkout completed',
            'pmpro_payment'   => 'Paid Memberships Pro - Recurring payment received',
            'pmpro_failed'    => 'Paid Memberships Pro - Recurring payment failed',
            'pmpro_refunded'  => 'Paid Memberships Pro - Order refunded',
            'pmpro_level'     => 'Paid Memberships Pro - Member got a level',
            'pmpro_cancelled' => 'Paid Memberships Pro - Membership cancelled',
            'pmpro_expired'   => 'Paid Memberships Pro - Membership expired',
        );
        $fields = array();
        foreach ( $events as $id => $title ) {
            $fields[$id] = ( in_array( $id, array('pmpro_level', 'pmpro_cancelled', 'pmpro_expired'), TRUE ) ? $member + $date : $member + $order + $date );
        }
        return array($events, $fields);
    }

    # ================================================================================
    # Hook callbacks
    # ================================================================================
    /**
     * elementor_pro/forms/new_record
     * @since    3.9.0
     */
    public function wpgsi_elementor_new_record( $record, $handler = NULL ) {
        if ( !is_object( $record ) or !method_exists( $record, 'get_form_settings' ) ) {
            return;
        }
        $formID = $record->get_form_settings( 'id' );
        $data = array();
        foreach ( (array) $record->get( 'fields' ) as $key => $field ) {
            $data[$key] = ( isset( $field['value'] ) ? $field['value'] : '' );
        }
        $this->send(
            'elementor',
            'elementor_' . $formID,
            $data,
            $formID
        );
    }

    /**
     * grunion_after_feedback_post_inserted (Jetpack Forms)
     * @since    3.9.0
     */
    public function wpgsi_jetpack_feedback(
        $postID,
        $allFieldData = array(),
        $isSpam = FALSE,
        $entryValues = array()
    ) {
        if ( $isSpam ) {
            return;
        }
        $feedback = get_post( $postID );
        if ( !$feedback or empty( $feedback->post_parent ) ) {
            return;
        }
        $data = array();
        foreach ( (array) $allFieldData as $label => $value ) {
            $data[$this->field_key( preg_replace( '/^\\d+_/', '', (string) $label ) )] = $value;
        }
        foreach ( (array) $entryValues as $key => $value ) {
            $data[$key] = $value;
        }
        $data['feedback_id'] = $postID;
        $this->send(
            'jetpack',
            'jetpack_' . $feedback->post_parent,
            $data,
            $postID
        );
    }

    /**
     * everest_forms_process_complete
     * @since    3.9.0
     */
    public function wpgsi_everest_complete(
        $formFields,
        $entry = array(),
        $formData = array(),
        $entryID = 0
    ) {
        if ( !isset( $formData['id'] ) ) {
            return;
        }
        $data = array();
        foreach ( (array) $formFields as $fieldID => $field ) {
            $data[$fieldID] = ( isset( $field['value'] ) ? $field['value'] : '' );
        }
        $data['entry_id'] = $entryID;
        $this->send(
            'everest',
            'everest_' . $formData['id'],
            $data,
            $formData['id']
        );
    }

    /**
     * mepr-event-member-signup-completed
     * @since    3.9.0
     */
    public function wpgsi_mepr_signup( $event ) {
        $this->memberpress( 'mepr_signup', $event );
    }

    /**
     * mepr-event-transaction-completed
     * @since    3.9.0
     */
    public function wpgsi_mepr_transaction( $event ) {
        $this->memberpress( 'mepr_transaction', $event );
    }

    /**
     * mepr-event-subscription-stopped
     * @since    3.9.0
     */
    public function wpgsi_mepr_cancelled( $event ) {
        $this->memberpress( 'mepr_cancelled', $event );
    }

    private function memberpress( $eventID, $event ) {
        if ( !is_object( $event ) or !method_exists( $event, 'get_data' ) ) {
            return;
        }
        $object = $event->get_data();
        if ( !is_object( $object ) ) {
            return;
        }
        # Transaction or subscription (has user_id), or the member itself (has ID)
        $userID = ( isset( $object->user_id ) ? $object->user_id : (( isset( $object->ID ) ? $object->ID : 0 )) );
        $data = $this->user_data( $userID );
        if ( isset( $object->user_id ) ) {
            $productID = ( isset( $object->product_id ) ? $object->product_id : 0 );
            $data['membershipID'] = $productID;
            $data['membership'] = ( $productID ? $this->plain( get_post_field( 'post_title', $productID, 'raw' ) ) : '' );
            $data['amount'] = ( isset( $object->amount ) ? $object->amount : (( isset( $object->price ) ? $object->price : '' )) );
            $data['total'] = ( isset( $object->total ) ? $object->total : $data['amount'] );
            $data['status'] = ( isset( $object->status ) ? $object->status : '' );
            $data['transactionID'] = ( isset( $object->trans_num ) ? $object->trans_num : (( isset( $object->subscr_id ) ? $object->subscr_id : '' )) );
            $data['gateway'] = ( isset( $object->gateway ) ? $object->gateway : '' );
            $data['created'] = ( isset( $object->created_at ) ? $object->created_at : '' );
            $data['expires'] = ( isset( $object->expires_at ) ? $object->expires_at : '' );
        }
        $this->send(
            'memberpress',
            $eventID,
            $data,
            $userID
        );
    }

    /**
     * learndash_update_course_access
     * @since    3.9.0
     */
    public function wpgsi_ld_course_access(
        $userID,
        $courseID,
        $accessList = NULL,
        $remove = FALSE
    ) {
        if ( $remove ) {
            return;
        }
        $data = $this->user_data( $userID ) + $this->post_fields( 'course', $courseID );
        $this->send(
            'learndash',
            'ld_course_enrolled',
            $data,
            $courseID
        );
    }

    /**
     * learndash_course_completed
     * @since    3.9.0
     */
    public function wpgsi_ld_course_completed( $args ) {
        $user = ( isset( $args['user'] ) ? $args['user'] : NULL );
        $course = ( isset( $args['course'] ) ? $args['course'] : NULL );
        $data = $this->user_data( ( is_object( $user ) ? $user->ID : 0 ) ) + $this->post_fields( 'course', ( is_object( $course ) ? $course->ID : 0 ) );
        $this->send(
            'learndash',
            'ld_course_completed',
            $data,
            ( is_object( $course ) ? $course->ID : 0 )
        );
    }

    /**
     * learndash_lesson_completed
     * @since    3.9.0
     */
    public function wpgsi_ld_lesson_completed( $args ) {
        $user = ( isset( $args['user'] ) ? $args['user'] : NULL );
        $course = ( isset( $args['course'] ) ? $args['course'] : NULL );
        $lesson = ( isset( $args['lesson'] ) ? $args['lesson'] : NULL );
        $data = $this->user_data( ( is_object( $user ) ? $user->ID : 0 ) ) + $this->post_fields( 'course', ( is_object( $course ) ? $course->ID : 0 ) ) + $this->post_fields( 'lesson', ( is_object( $lesson ) ? $lesson->ID : 0 ) );
        $this->send(
            'learndash',
            'ld_lesson_completed',
            $data,
            ( is_object( $lesson ) ? $lesson->ID : 0 )
        );
    }

    /**
     * learndash_quiz_completed
     * @since    3.9.0
     */
    public function wpgsi_ld_quiz_completed( $quizData, $user = NULL ) {
        $quizData = (array) $quizData;
        $quizID = ( isset( $quizData['quiz'] ) ? ( is_object( $quizData['quiz'] ) ? $quizData['quiz']->ID : $quizData['quiz'] ) : 0 );
        $courseID = ( isset( $quizData['course'] ) ? ( is_object( $quizData['course'] ) ? $quizData['course']->ID : $quizData['course'] ) : 0 );
        $data = $this->user_data( ( is_object( $user ) ? $user->ID : 0 ) ) + $this->post_fields( 'course', $courseID ) + $this->post_fields( 'quiz', $quizID );
        $data['score'] = ( isset( $quizData['score'] ) ? $quizData['score'] : '' );
        $data['percentage'] = ( isset( $quizData['percentage'] ) ? $quizData['percentage'] : '' );
        $data['pass'] = ( !empty( $quizData['pass'] ) ? 'yes' : 'no' );
        $data['points'] = ( isset( $quizData['points'] ) ? $quizData['points'] : '' );
        $data['totalPoints'] = ( isset( $quizData['total_points'] ) ? $quizData['total_points'] : '' );
        $this->send(
            'learndash',
            'ld_quiz_completed',
            $data,
            $quizID
        );
    }

    /**
     * edd_complete_purchase
     * @since    3.9.0
     */
    public function wpgsi_edd_purchase( $paymentID ) {
        if ( !function_exists( 'edd_get_payment' ) ) {
            return;
        }
        $payment = edd_get_payment( $paymentID );
        if ( !$payment ) {
            return;
        }
        $products = array();
        $quantity = 0;
        foreach ( (array) $payment->cart_details as $item ) {
            $products[] = ( isset( $item['name'] ) ? $item['name'] : '' );
            $quantity += ( isset( $item['quantity'] ) ? (int) $item['quantity'] : 1 );
        }
        $data = array(
            'paymentID'     => $payment->ID,
            'paymentNumber' => $payment->number,
            'email'         => $payment->email,
            'firstName'     => $payment->first_name,
            'lastName'      => $payment->last_name,
            'products'      => implode( ', ', $products ),
            'quantity'      => $quantity,
            'subtotal'      => $payment->subtotal,
            'tax'           => $payment->tax,
            'discount'      => $payment->discounts,
            'total'         => $payment->total,
            'currency'      => $payment->currency,
            'gateway'       => $payment->gateway,
            'status'        => $payment->status,
            'date'          => $payment->date,
            'transactionID' => $payment->transaction_id,
        );
        $this->send(
            'edd',
            'edd_purchase',
            $data,
            $paymentID
        );
    }

    /**
     * woocommerce_subscription_status_updated
     * @since    3.9.0
     */
    public function wpgsi_wcs_status( $subscription, $newStatus = '', $oldStatus = '' ) {
        if ( !is_object( $subscription ) or !method_exists( $subscription, 'get_id' ) ) {
            return;
        }
        $products = array();
        foreach ( $subscription->get_items() as $item ) {
            $products[] = $item->get_name() . ' x ' . $item->get_quantity();
        }
        $data = array(
            'subscriptionID'   => $subscription->get_id(),
            'status'           => $newStatus,
            'oldStatus'        => $oldStatus,
            'parentOrderID'    => $subscription->get_parent_id(),
            'customerID'       => $subscription->get_customer_id(),
            'billingEmail'     => $subscription->get_billing_email(),
            'billingFirstName' => $subscription->get_billing_first_name(),
            'billingLastName'  => $subscription->get_billing_last_name(),
            'billingPhone'     => $subscription->get_billing_phone(),
            'products'         => implode( ', ', $products ),
            'total'            => $subscription->get_total(),
            'currency'         => $subscription->get_currency(),
            'billingPeriod'    => ( method_exists( $subscription, 'get_billing_period' ) ? $subscription->get_billing_period() : '' ),
            'billingInterval'  => ( method_exists( $subscription, 'get_billing_interval' ) ? $subscription->get_billing_interval() : '' ),
            'startDate'        => ( method_exists( $subscription, 'get_date' ) ? $subscription->get_date( 'start' ) : '' ),
            'nextPayment'      => ( method_exists( $subscription, 'get_date' ) ? $subscription->get_date( 'next_payment' ) : '' ),
            'endDate'          => ( method_exists( $subscription, 'get_date' ) ? $subscription->get_date( 'end' ) : '' ),
            'paymentMethod'    => $subscription->get_payment_method_title(),
        );
        $this->send(
            'wcSubscription',
            'wcs-' . $newStatus,
            $data,
            $subscription->get_id()
        );
    }

    /**
     * give_insert_payment: a donation was saved for the first time. Its extra fields and its payment follow
     * later in the same request, so it is sent at the end (wpgsi_send_new).
     * @since    3.10.0
     */
    public function wpgsi_give_new( $donationID ) {
        $this->giveNew[(int) $donationID] = TRUE;
    }

    /**
     * shutdown, before the queue is sent.
     * @since    3.10.0
     */
    public function wpgsi_send_new() {
        $new = $this->giveNew;
        $users = $this->umNew;
        $this->giveNew = $this->umNew = array();
        foreach ( array_keys( $users ) as $userID ) {
            $this->send_um( 'um_registration', $userID );
        }
        foreach ( array_keys( $new ) as $donationID ) {
            $data = $this->give_data( $donationID );
            if ( !$data ) {
                continue;
            }
            $this->send(
                'givewp',
                'give_new',
                $data,
                $donationID
            );
            # Renewals and donations added by hand are saved as completed at once: GiveWP reports no change for them
            if ( $data['status'] === 'completed' and empty( $this->giveCompleted[$donationID] ) ) {
                $this->wpgsi_give_completed( $donationID );
            }
        }
    }

    /**
     * give_complete_donation
     * @since    3.10.0
     */
    public function wpgsi_give_completed( $donationID ) {
        $donationID = (int) $donationID;
        $data = $this->give_data( $donationID );
        if ( $data and empty( $this->giveCompleted[$donationID] ) ) {
            $this->giveCompleted[$donationID] = TRUE;
            $this->send(
                'givewp',
                'give_completed',
                $data,
                $donationID
            );
        }
    }

    /**
     * give_update_payment_status
     * @since    3.10.0
     */
    public function wpgsi_give_status( $donationID, $newStatus = '', $oldStatus = '' ) {
        if ( $newStatus === $oldStatus ) {
            return;
        }
        $data = $this->give_data( (int) $donationID );
        if ( $data ) {
            $data['status'] = $this->give_status_name( $newStatus );
            $data['oldStatus'] = $this->give_status_name( $oldStatus );
            $this->send(
                'givewp',
                'give_status',
                $data,
                (int) $donationID
            );
        }
    }

    private function give_status_name( $status ) {
        return ( ($status === 'publish' or $status === 'complete' or $status === 'give_subscription') ? 'completed' : (string) $status );
    }

    /**
     * One donation as field => value. FALSE when it does not exist.
     * @since    3.10.0
     */
    private function give_data( $donationID ) {
        if ( !$this->wanted( array('give_new', 'give_completed', 'give_status') ) or !class_exists( '\\Give\\Donations\\Models\\Donation' ) ) {
            return FALSE;
        }
        try {
            $donation = \Give\Donations\Models\Donation::find( $donationID );
            if ( !$donation ) {
                return FALSE;
            }
            $address = $donation->billingAddress;
            $campaign = ( $donation->campaignId ? $donation->campaign : NULL );
            $data = array(
                'donationID'    => $donation->id,
                'status'        => $this->give_status_name( $donation->status->getValue() ),
                'amount'        => ( $donation->amount ? $donation->amount->formatToDecimal() : '' ),
                'currency'      => ( $donation->amount ? $donation->amount->getCurrency()->getCode() : '' ),
                'feeRecovered'  => ( $donation->feeAmountRecovered ? $donation->feeAmountRecovered->formatToDecimal() : '' ),
                'donationType'  => ( $donation->type ? $donation->type->getValue() : '' ),
                'donationDate'  => ( $donation->createdAt ? $donation->createdAt->format( 'Y-m-d H:i:s' ) : '' ),
                'formID'        => $donation->formId,
                'formTitle'     => $this->plain( $donation->formTitle ),
                'campaign'      => ( $campaign ? $this->plain( $campaign->title ) : '' ),
                'donorID'       => $donation->donorId,
                'title'         => $donation->honorific,
                'firstName'     => $this->plain( $donation->firstName ),
                'lastName'      => $this->plain( $donation->lastName ),
                'email'         => $donation->email,
                'phone'         => $donation->phone,
                'company'       => $this->plain( $donation->company ),
                'comment'       => $this->plain( $donation->comment ),
                'anonymous'     => ( $donation->anonymous ? 'yes' : 'no' ),
                'address1'      => ( $address ? $address->address1 : '' ),
                'address2'      => ( $address ? $address->address2 : '' ),
                'city'          => ( $address ? $address->city : '' ),
                'state'         => ( $address ? $address->state : '' ),
                'zip'           => ( $address ? $address->zip : '' ),
                'country'       => ( $address ? $address->country : '' ),
                'gateway'       => ( function_exists( 'give_get_gateway_admin_label' ) ? give_get_gateway_admin_label( $donation->gatewayId ) : $donation->gatewayId ),
                'transactionID' => $donation->gatewayTransactionId,
                'mode'          => ( $donation->mode ? $donation->mode->getValue() : '' ),
            );
            foreach ( $this->give_custom_fields() as $key => $label ) {
                $value = give()->payment_meta->get_meta( $donationID, $key, TRUE );
                if ( $value === '' or $value === NULL or $value === FALSE ) {
                    $value = give()->donor_meta->get_meta( $donation->donorId, $key, TRUE );
                }
                $data['custom_' . $key] = $this->text( $value );
            }
            return $data;
        } catch ( \Throwable $e ) {
            $this->common->wpgsi_log(
                get_class( $this ),
                __METHOD__,
                "546",
                "ERROR: GiveWP donation " . $donationID . " could not be read: " . $e->getMessage()
            );
            return FALSE;
        }
    }

    /**
     * um_registration_complete. $formData is NULL when an administrator adds a user in wp-admin: that is no registration.
     * The account status is set after this hook, so the row is sent at the end of the request.
     * @since    3.10.0
     */
    public function wpgsi_um_registration( $userID, $submitted = array(), $formData = NULL ) {
        if ( $formData !== NULL ) {
            $this->umNew[(int) $userID] = TRUE;
        }
    }

    /**
     * um_user_after_updating_profile
     * @since    3.10.0
     */
    public function wpgsi_um_profile( $changes, $userID = 0 ) {
        $this->send_um( 'um_profile', $userID );
    }

    /**
     * um_after_user_account_updated
     * @since    3.10.0
     */
    public function wpgsi_um_account( $userID ) {
        $this->send_um( 'um_profile', $userID );
    }

    /**
     * um_after_user_status_is_changed. The first status of a new user is no change.
     * @since    3.10.0
     */
    public function wpgsi_um_status( $status, $userID = 0, $oldStatus = NULL ) {
        if ( $oldStatus === '' or $oldStatus === $status ) {
            return;
        }
        $this->send_um( 'um_status', $userID, array(
            'accountStatus' => $status,
            'oldStatus'     => (string) $oldStatus,
        ) );
    }

    private function send_um( $eventID, $userID, $more = array() ) {
        if ( !$userID or !$this->wanted( array($eventID) ) ) {
            return;
        }
        clean_user_cache( $userID );
        $user = get_userdata( $userID );
        if ( !$user ) {
            return;
        }
        $data = $this->user_data( $userID );
        $data['role'] = implode( ', ', (array) $user->roles );
        $data['accountStatus'] = (string) get_user_meta( $userID, 'account_status', TRUE );
        $data['profileURL'] = ( function_exists( 'um_user_profile_url' ) ? um_user_profile_url( $userID ) : '' );
        $data['registered'] = get_date_from_gmt( $user->user_registered );
        $data['website'] = $user->user_url;
        $data['description'] = $this->plain( $user->description );
        foreach ( $this->um_form_fields() as $key => $label ) {
            $data['um_' . $key] = $this->text( get_user_meta( $userID, $key, TRUE ) );
        }
        $this->send(
            'ultimatemember',
            $eventID,
            $more + $data,
            $userID
        );
    }

    /**
     * tutor_after_enrolled
     * @since    3.10.0
     */
    public function wpgsi_tutor_enrolled( $courseID, $userID = 0, $enrollmentID = 0 ) {
        $this->send(
            'tutor',
            'tutor_enrolled',
            $this->tutor_data( $userID, $courseID ) + array(
                'enrollmentID' => $enrollmentID,
            ),
            ( $enrollmentID ? $enrollmentID : $courseID )
        );
    }

    /**
     * tutor_lesson_completed_after
     * @since    3.10.0
     */
    public function wpgsi_tutor_lesson( $lessonID, $userID = 0 ) {
        $courseID = ( function_exists( 'tutor_utils' ) ? tutor_utils()->get_course_id_by( 'lesson', $lessonID ) : 0 );
        $this->send(
            'tutor',
            'tutor_lesson_completed',
            $this->tutor_data( $userID, $courseID ) + $this->post_fields( 'lesson', $lessonID ),
            $lessonID
        );
    }

    /**
     * tutor_course_complete_after
     * @since    3.10.0
     */
    public function wpgsi_tutor_course_completed( $courseID, $userID = 0 ) {
        $this->send(
            'tutor',
            'tutor_course_completed',
            $this->tutor_data( $userID, $courseID ),
            $courseID
        );
    }

    /**
     * tutor_quiz/attempt_ended and tutor_quiz_timeout
     * @since    3.10.0
     */
    public function wpgsi_tutor_quiz( $attemptID ) {
        $this->send_tutor_quiz( 'tutor_quiz_finished', $attemptID );
    }

    /**
     * tutor_quiz/attempt/graded: the teacher has reviewed the answers
     * @since    3.10.0
     */
    public function wpgsi_tutor_quiz_reviewed( $attemptID ) {
        $this->send_tutor_quiz( 'tutor_quiz_reviewed', $attemptID );
    }

    private function send_tutor_quiz( $eventID, $attemptID ) {
        $attempt = ( function_exists( 'tutor_utils' ) ? tutor_utils()->get_attempt( $attemptID ) : FALSE );
        if ( !is_object( $attempt ) ) {
            return;
        }
        $total = (float) $attempt->total_marks;
        $data = $this->tutor_data( $attempt->user_id, $attempt->course_id ) + $this->post_fields( 'quiz', $attempt->quiz_id ) + array(
            'attemptID'   => $attempt->attempt_id,
            'result'      => ( !empty( $attempt->result ) ? $attempt->result : (( $attempt->attempt_status === 'review_required' ? 'pending' : '' )) ),
            'earnedMarks' => (float) $attempt->earned_marks,
            'totalMarks'  => $total,
            'percentage'  => ( $total > 0 ? round( (float) $attempt->earned_marks * 100 / $total, 2 ) : 0 ),
            'questions'   => $attempt->total_questions,
            'answered'    => $attempt->total_answered_questions,
            'startedAt'   => $attempt->attempt_started_at,
            'endedAt'     => $attempt->attempt_ended_at,
        );
        $this->send(
            'tutor',
            $eventID,
            $data,
            $attemptID
        );
    }

    private function tutor_data( $userID, $courseID ) {
        $author = ( $courseID ? get_userdata( (int) get_post_field( 'post_author', $courseID ) ) : FALSE );
        return $this->user_data( $userID ) + $this->post_fields( 'course', $courseID ) + array(
            'instructor' => ( $author ? $this->plain( $author->display_name ) : '' ),
        );
    }

    /**
     * amelia_after_booking_added: booked on the website. The data can hold more bookings (repeating, package).
     * @since    3.10.0
     */
    public function wpgsi_amelia_booked( $data ) {
        if ( is_array( $data ) ) {
            $this->send_amelia( '', $this->amelia_booking_ids( $data ) );
        }
    }

    /**
     * amelia_after_appointment_added: added by the staff
     * @since    3.10.0
     */
    public function wpgsi_amelia_appointment_added( $appointment ) {
        if ( !is_array( $appointment ) or empty( $appointment['id'] ) ) {
            return;
        }
        global $wpdb;
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT booking.id FROM {$wpdb->prefix}amelia_customer_bookings booking INNER JOIN {$wpdb->prefix}amelia_appointments appointment ON appointment.id = booking.appointmentId WHERE appointment.id = %d OR appointment.parentId = %d ORDER BY booking.id", $appointment['id'], $appointment['id'] ) );
        $this->send_amelia( '', $ids );
    }

    /**
     * amelia_after_booking_canceled
     * @since    3.10.0
     */
    public function wpgsi_amelia_canceled( $data ) {
        if ( is_array( $data ) ) {
            $ids = $this->amelia_booking_ids( $data );
            $this->send_amelia( 'amelia_canceled', $ids );
            $this->send_amelia( 'amelia_status', $ids );
        }
    }

    /**
     * amelia_after_booking_approved, _pending, _rejected, _no-show and _waiting
     * @since    3.10.0
     */
    public function wpgsi_amelia_status( $data ) {
        if ( is_array( $data ) ) {
            $this->send_amelia( 'amelia_status', $this->amelia_booking_ids( $data ) );
        }
    }

    /**
     * amelia_after_appointment_status_updated: the staff changed the status of all bookings of an appointment
     * @since    3.10.0
     */
    public function wpgsi_amelia_appointment_status( $appointment, $status = '' ) {
        $ids = $this->amelia_ids_of( $appointment );
        if ( $status === 'canceled' ) {
            $this->send_amelia( 'amelia_canceled', $ids );
        }
        $this->send_amelia( 'amelia_status', $ids );
    }

    /**
     * amelia_after_appointment_updated: the staff saved the appointment form. Sends only what has changed.
     * @since    3.10.0
     */
    public function wpgsi_amelia_appointment_updated( $appointment, $old = NULL ) {
        if ( !is_array( $appointment ) or !is_array( $old ) ) {
            return;
        }
        $before = array();
        foreach ( ( (isset( $old['bookings'] ) and is_array( $old['bookings'] )) ? $old['bookings'] : array() ) as $booking ) {
            if ( !empty( $booking['id'] ) ) {
                $before[$booking['id']] = ( isset( $booking['status'] ) ? $booking['status'] : '' );
            }
        }
        $added = array();
        $changed = array();
        $canceled = array();
        $kept = array();
        foreach ( $this->amelia_ids_of( $appointment ) as $id ) {
            if ( !isset( $before[$id] ) ) {
                $added[] = $id;
                continue;
            }
            $kept[] = $id;
            $row = $this->amelia_row( $id );
            if ( $row and $before[$id] !== '' and $row->status !== $before[$id] ) {
                $changed[] = $id;
                if ( $row->status === 'canceled' ) {
                    $canceled[] = $id;
                }
            }
        }
        $this->send_amelia( '', $added );
        $this->send_amelia( 'amelia_canceled', $canceled );
        $this->send_amelia( 'amelia_status', $changed );
        if ( isset( $appointment['bookingStart'], $old['bookingStart'] ) and $appointment['bookingStart'] !== $old['bookingStart'] ) {
            $this->send_amelia( 'amelia_rescheduled', $kept );
        }
    }

    /**
     * amelia_after_booking_rescheduled: one booking was moved, or (without $booking) all of an appointment
     * @since    3.10.0
     */
    public function wpgsi_amelia_rescheduled( $oldAppointment, $booking = NULL ) {
        $ids = ( (is_array( $booking ) and !empty( $booking['id'] )) ? array($booking['id']) : $this->amelia_ids_of( $oldAppointment ) );
        $this->send_amelia( 'amelia_rescheduled', $ids );
    }

    private function amelia_ids_of( $appointment ) {
        global $wpdb;
        if ( !is_array( $appointment ) or empty( $appointment['id'] ) ) {
            return array();
        }
        return $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}amelia_customer_bookings WHERE appointmentId = %d ORDER BY id", $appointment['id'] ) );
    }

    private function amelia_booking_ids( $data ) {
        $ids = array();
        if ( isset( $data['booking']['id'] ) and $data['booking']['id'] ) {
            $ids[] = (int) $data['booking']['id'];
        }
        foreach ( array('recurring', 'package') as $list ) {
            foreach ( ( (isset( $data[$list] ) and is_array( $data[$list] )) ? $data[$list] : array() ) as $item ) {
                if ( isset( $item['booking']['id'] ) and $item['booking']['id'] ) {
                    $ids[] = (int) $item['booking']['id'];
                }
            }
        }
        return array_unique( $ids );
    }

    private function amelia_row( $bookingID ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}amelia_customer_bookings WHERE id = %d", $bookingID ) );
    }

    /**
     * Sends bookings. Without $eventID they are new bookings: of an appointment or of an event.
     * @since    3.10.0
     */
    private function send_amelia( $eventID, $bookingIDs ) {
        if ( !$this->wanted( ( $eventID === '' ? array('amelia_appointment', 'amelia_event') : array($eventID) ) ) ) {
            return;
        }
        foreach ( (array) $bookingIDs as $id ) {
            $data = $this->amelia_data( $id );
            if ( $data ) {
                $this->send(
                    'amelia',
                    ( $eventID === '' ? 'amelia_' . $data['type'] : $eventID ),
                    $data,
                    $id
                );
            }
        }
    }

    /**
     * One booking as field => value, read from Amelia's tables. Amelia keeps its times in UTC; the sheet gets the site's time.
     * @since    3.10.0
     */
    private function amelia_data( $bookingID ) {
        global $wpdb;
        $p = $wpdb->prefix . 'amelia_';
        $booking = $this->amelia_row( $bookingID );
        if ( !$booking ) {
            return FALSE;
        }
        if ( $booking->appointmentId ) {
            $type = 'appointment';
            $item = $wpdb->get_row( $wpdb->prepare( "SELECT appointment.id, appointment.bookingStart AS start, appointment.bookingEnd AS end, appointment.internalNotes AS note, service.name, TRIM(CONCAT(employee.firstName, ' ', employee.lastName)) AS employee, employee.email AS employeeEmail, location.name AS location FROM {$p}appointments appointment LEFT JOIN {$p}services service ON service.id = appointment.serviceId LEFT JOIN {$p}users employee ON employee.id = appointment.providerId LEFT JOIN {$p}locations location ON location.id = appointment.locationId WHERE appointment.id = %d", $booking->appointmentId ) );
        } else {
            $type = 'event';
            $item = $wpdb->get_row( $wpdb->prepare( "SELECT event.id, MIN(period.periodStart) AS start, MAX(period.periodEnd) AS end, '' AS note, event.name, TRIM(CONCAT(organizer.firstName, ' ', organizer.lastName)) AS employee, organizer.email AS employeeEmail, COALESCE(location.name, event.customLocation) AS location FROM {$p}customer_bookings_to_events_periods link INNER JOIN {$p}events_periods period ON period.id = link.eventPeriodId INNER JOIN {$p}events event ON event.id = period.eventId LEFT JOIN {$p}users organizer ON organizer.id = event.organizerId LEFT JOIN {$p}locations location ON location.id = event.locationId WHERE link.customerBookingId = %d GROUP BY event.id", $bookingID ) );
        }
        if ( !$item ) {
            return FALSE;
        }
        $customer = $wpdb->get_row( $wpdb->prepare( "SELECT id, firstName, lastName, email, phone, note FROM {$p}users WHERE id = %d", $booking->customerId ) );
        $payment = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(amount) AS amount, MAX(status) AS status, MAX(gateway) AS gateway, MAX(gatewayTitle) AS title FROM {$p}payments WHERE customerBookingId = %d", $bookingID ) );
        $coupon = ( $booking->couponId ? $wpdb->get_var( $wpdb->prepare( "SELECT code FROM {$p}coupons WHERE id = %d", $booking->couponId ) ) : '' );
        $start = ( $item->start ? get_date_from_gmt( $item->start ) : '' );
        $data = array(
            'bookingID'         => $booking->id,
            'bookingStatus'     => $booking->status,
            'type'              => $type,
            'name'              => $this->plain( $item->name ),
            'start'             => $start,
            'end'               => ( $item->end ? get_date_from_gmt( $item->end ) : '' ),
            'startDate'         => substr( $start, 0, 10 ),
            'startTime'         => substr( $start, 11, 5 ),
            'persons'           => $booking->persons,
            'customerID'        => $booking->customerId,
            'customerFirstName' => ( $customer ? $customer->firstName : '' ),
            'customerLastName'  => ( $customer ? $customer->lastName : '' ),
            'customerEmail'     => ( $customer ? $customer->email : '' ),
            'customerPhone'     => ( $customer ? $customer->phone : '' ),
            'customerNote'      => ( $customer ? $customer->note : '' ),
            'employee'          => $item->employee,
            'employeeEmail'     => $item->employeeEmail,
            'location'          => $item->location,
            'price'             => $booking->price,
            'paymentAmount'     => ( $payment ? $payment->amount : '' ),
            'paymentStatus'     => ( $payment ? $payment->status : '' ),
            'paymentMethod'     => ( $payment ? ( $payment->title ? $payment->title : $payment->gateway ) : '' ),
            'coupon'            => $coupon,
            'appointmentID'     => $item->id,
            'internalNote'      => $item->note,
            'bookedAt'          => ( $booking->created ? get_date_from_gmt( $booking->created ) : '' ),
        );
        $custom = json_decode( (string) $booking->customFields, TRUE );
        foreach ( ( is_array( $custom ) ? $custom : array() ) as $id => $field ) {
            if ( is_array( $field ) and array_key_exists( 'value', $field ) ) {
                $data['custom_' . $id] = $this->text( $field['value'] );
            }
        }
        return $data;
    }

    /**
     * pmpro_after_checkout
     * @since    3.10.0
     */
    public function wpgsi_pmpro_checkout( $userID, $order = NULL ) {
        $this->send_pmpro_order( 'pmpro_checkout', $order );
    }

    /**
     * pmpro_subscription_payment_completed
     * @since    3.10.0
     */
    public function wpgsi_pmpro_payment( $order ) {
        $this->send_pmpro_order( 'pmpro_payment', $order );
    }

    /**
     * pmpro_subscription_payment_failed
     * @since    3.10.0
     */
    public function wpgsi_pmpro_failed( $order ) {
        $this->send_pmpro_order( 'pmpro_failed', $order );
    }

    /**
     * pmpro_order_status_refunded
     * @since    3.10.0
     */
    public function wpgsi_pmpro_refunded( $order ) {
        $this->send_pmpro_order( 'pmpro_refunded', $order );
    }

    /**
     * pmpro_after_change_membership_level: level 0 means that $cancelLevel ended (cancelled or expired).
     * @since    3.10.0
     */
    public function wpgsi_pmpro_level( $levelID, $userID = 0, $cancelLevel = NULL ) {
        if ( $levelID ) {
            $this->send(
                'pmpro',
                'pmpro_level',
                $this->pmpro_data( $userID, $levelID ),
                $userID
            );
            return;
        }
        $data = $this->pmpro_data( $userID, $cancelLevel );
        $this->send(
            'pmpro',
            ( $data['memberStatus'] === 'expired' ? 'pmpro_expired' : 'pmpro_cancelled' ),
            $data,
            $userID
        );
    }

    private function send_pmpro_order( $eventID, $order ) {
        if ( !is_object( $order ) or empty( $order->user_id ) ) {
            return;
        }
        $billing = ( (isset( $order->billing ) and is_object( $order->billing )) ? $order->billing : new stdClass() );
        $bill = function ( $key ) use($billing) {
            return ( isset( $billing->{$key} ) ? $billing->{$key} : '' );
        };
        $get = function ( $key ) use($order) {
            return ( isset( $order->{$key} ) ? $order->{$key} : '' );
        };
        $code = ( method_exists( $order, 'getDiscountCode' ) ? $order->getDiscountCode() : NULL );
        $time = ( method_exists( $order, 'getTimestamp' ) ? $order->getTimestamp( TRUE ) : 0 );
        $data = $this->pmpro_data( $order->user_id, $get( 'membership_id' ) ) + array(
            'orderID'        => $get( 'id' ),
            'orderCode'      => $get( 'code' ),
            'orderStatus'    => $get( 'status' ),
            'orderDate'      => ( $time ? wp_date( 'Y-m-d H:i:s', $time ) : '' ),
            'subtotal'       => $get( 'subtotal' ),
            'tax'            => $get( 'tax' ),
            'total'          => $get( 'total' ),
            'currency'       => (string) get_option( 'pmpro_currency', 'USD' ),
            'gateway'        => $get( 'gateway' ),
            'paymentType'    => $get( 'payment_type' ),
            'transactionID'  => $get( 'payment_transaction_id' ),
            'subscriptionID' => $get( 'subscription_transaction_id' ),
            'discountCode'   => ( (is_object( $code ) and !empty( $code->code )) ? $code->code : '' ),
            'billingName'    => $bill( 'name' ),
            'billingStreet'  => trim( $bill( 'street' ) . ' ' . $bill( 'street2' ) ),
            'billingCity'    => $bill( 'city' ),
            'billingState'   => $bill( 'state' ),
            'billingZip'     => $bill( 'zip' ),
            'billingCountry' => $bill( 'country' ),
            'billingPhone'   => $bill( 'phone' ),
        );
        $this->send(
            'pmpro',
            $eventID,
            $data,
            ( $data['orderID'] ? $data['orderID'] : $order->user_id )
        );
    }

    /**
     * The member and the newest membership of this level.
     * @since    3.10.0
     */
    private function pmpro_data( $userID, $levelID ) {
        global $wpdb;
        $row = ( $levelID ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}pmpro_memberships_users WHERE user_id = %d AND membership_id = %d ORDER BY id DESC LIMIT 1", $userID, $levelID ) ) : NULL );
        $level = ( $levelID ? $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}pmpro_membership_levels WHERE id = %d", $levelID ) ) : '' );
        $date = function ( $value ) {
            return ( ($value and strpos( $value, '0000' ) !== 0) ? $value : '' );
        };
        return $this->user_data( $userID ) + array(
            'levelID'        => ( $levelID ? $levelID : '' ),
            'level'          => $this->plain( $level ),
            'memberStatus'   => ( $row ? $row->status : '' ),
            'initialPayment' => ( $row ? (float) $row->initial_payment : '' ),
            'billingAmount'  => ( $row ? (float) $row->billing_amount : '' ),
            'billingPeriod'  => ( ($row and $row->cycle_number) ? $row->cycle_number . ' ' . $row->cycle_period : '' ),
            'startDate'      => ( $row ? $date( $row->startdate ) : '' ),
            'endDate'        => ( $row ? $date( $row->enddate ) : '' ),
        );
    }

    # ================================================================================
    # Helpers
    # ================================================================================
    /**
     * TRUE when one of these events has an integration that is on. Saves reading data nobody needs.
     * @since    3.10.0
     */
    private function wanted( $eventIDs ) {
        if ( !is_object( $this->events ) ) {
            return FALSE;
        }
        foreach ( $eventIDs as $eventID ) {
            if ( $this->events->wpgsi_integrations( $eventID )[0] ) {
                return TRUE;
            }
        }
        return FALSE;
    }

    /**
     * A value of another plugin as one text: lists become "a, b".
     * @since    3.10.0
     */
    private function text( $value ) {
        if ( is_object( $value ) ) {
            $value = (array) $value;
        }
        if ( is_array( $value ) ) {
            $parts = array();
            foreach ( $value as $part ) {
                $part = $this->text( $part );
                if ( $part !== '' ) {
                    $parts[] = $part;
                }
            }
            return implode( ', ', $parts );
        }
        return ( is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : trim( $this->plain( $value ) ) );
    }

    /**
     * Hands the data to the normal event pipeline. Professional only, and only when an integration exists.
     * @since    3.9.0
     */
    private function send(
        $source,
        $eventID,
        $data,
        $id
    ) {
        $allowed = FALSE;
        if ( !$allowed or !is_object( $this->events ) or !$this->events->wpgsi_integrations( $eventID )[0] ) {
            return;
        }
        $data['wpgsi_submitted_date'] = ( isset( $this->events->Date ) ? $this->events->Date : '' );
        $data['wpgsi_submitted_time'] = ( isset( $this->events->Time ) ? $this->events->Time : '' );
        $this->events->wpgsi_eventBoss(
            $source,
            $eventID,
            $data,
            $id
        );
    }

    private function submitted_fields() {
        return array(
            'wpgsi_submitted_date' => 'Submitted Date',
            'wpgsi_submitted_time' => 'Submitted Time',
        );
    }

    private function user_fields() {
        return array(
            'userID'      => 'User ID',
            'userName'    => 'User Name',
            'userEmail'   => 'User Email',
            'firstName'   => 'First Name',
            'lastName'    => 'Last Name',
            'displayName' => 'Display Name',
        );
    }

    private function user_data( $userID ) {
        $user = ( $userID ? get_userdata( $userID ) : FALSE );
        return array(
            'userID'      => ( $user ? $user->ID : '' ),
            'userName'    => ( $user ? $user->user_login : '' ),
            'userEmail'   => ( $user ? $user->user_email : '' ),
            'firstName'   => ( $user ? $this->plain( $user->first_name ) : '' ),
            'lastName'    => ( $user ? $this->plain( $user->last_name ) : '' ),
            'displayName' => ( $user ? $this->plain( $user->display_name ) : '' ),
        );
    }

    private function post_fields( $prefix, $postID ) {
        return array(
            $prefix . 'ID'    => ( $postID ? $postID : '' ),
            $prefix . 'Title' => ( $postID ? $this->plain( get_post_field( 'post_title', $postID, 'raw' ) ) : '' ),
        );
    }

    /**
     * WordPress keeps "&" in titles and names as "&amp;"; a sheet needs the normal text.
     * @since    3.10.0
     */
    private function plain( $text ) {
        return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
    }

    private function field_key( $label ) {
        $key = strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '_', (string) $label ), '_' ) );
        return ( $key === '' ? 'field' : $key );
    }

}
