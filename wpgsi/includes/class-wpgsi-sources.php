<?php

/**
 * Extra data sources (Professional): Elementor Pro Forms, Jetpack Forms, Everest Forms, MemberPress,
 * LearnDash, Easy Digital Downloads and WooCommerce Subscriptions.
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
            'elementorForm'  => $this->elementor_forms(),
            'jetpackForm'    => $this->jetpack_forms(),
            'everestForm'    => $this->everest_forms(),
            'memberPress'    => $this->memberpress_events(),
            'learnDash'      => $this->learndash_events(),
            'edd'            => $this->edd_events(),
            'wcSubscription' => $this->wcs_events(),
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
            $data['membership'] = ( $productID ? get_the_title( $productID ) : '' );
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

    # ================================================================================
    # Helpers
    # ================================================================================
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
            'firstName'   => ( $user ? $user->first_name : '' ),
            'lastName'    => ( $user ? $user->last_name : '' ),
            'displayName' => ( $user ? $user->display_name : '' ),
        );
    }

    private function post_fields( $prefix, $postID ) {
        return array(
            $prefix . 'ID'    => ( $postID ? $postID : '' ),
            $prefix . 'Title' => ( $postID ? get_the_title( $postID ) : '' ),
        );
    }

    private function field_key( $label ) {
        $key = strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '_', (string) $label ), '_' ) );
        return ( $key === '' ? 'field' : $key );
    }

}
