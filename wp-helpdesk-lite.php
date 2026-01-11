<?php
/**
 * Plugin Name: WP Helpdesk Lite
 * Description: Lightweight Helpdesk Ticket System with Email Notifications
 * Version: 1.4
 * Author: Astha Arora
 */

if (!defined('ABSPATH')) exit;

/**
 * ================================
 * 1. REGISTER CUSTOM POST TYPE: TICKET
 * ================================
 */
function whdl_register_tickets_cpt() {
    $labels = array(
        'name'               => 'Tickets',
        'singular_name'      => 'Ticket',
        'menu_name'          => 'Tickets',
        'add_new'            => 'Add New',
        'add_new_item'       => 'Add New Ticket',
        'edit_item'          => 'Edit Ticket',
        'view_item'          => 'View Ticket',
        'all_items'          => 'All Tickets',
        'search_items'       => 'Search Tickets',
        'not_found'          => 'No tickets found',
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => false,
        'supports'           => array('title', 'editor', 'author'),
        'capability_type'    => 'post',
        'capabilities'       => array('create_posts' => 'do_not_allow'),
        'map_meta_cap'       => true,
    );

    register_post_type('ticket', $args);
}
add_action('init', 'whdl_register_tickets_cpt');

/**
 * ================================
 * 2. REGISTER TICKET STATUS TAXONOMY
 * ================================
 */
function whdl_register_ticket_status() {
    $labels = array('name' => 'Ticket Status', 'singular_name' => 'Status');

    register_taxonomy('ticket_status', 'ticket', array(
        'labels'       => $labels,
        'public'       => false,
        'hierarchical' => false,
        'show_ui'      => true,
        'show_admin_column' => true,
    ));
}
add_action('init', 'whdl_register_ticket_status');

/**
 * ================================
 * 3. FRONTEND TICKET FORM (SHORTCODE)
 * ================================
 */
function wp_helpdesk_ticket_form_shortcode() {

    if (!is_user_logged_in()) return '<p>Please login to submit a ticket.</p>';

    // Handle form submission
    if (isset($_POST['whdl_submit_ticket']) && isset($_POST['whdl_nonce']) &&
        wp_verify_nonce($_POST['whdl_nonce'], 'whdl_submit_ticket_action')) {

        $post_id = wp_insert_post(array(
            'post_title'   => sanitize_text_field($_POST['ticket_title']),
            'post_content' => sanitize_textarea_field($_POST['ticket_description']),
            'post_type'    => 'ticket',
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
        ));

        if ($post_id) {
            $priority = sanitize_text_field($_POST['ticket_priority']);
            update_post_meta($post_id, '_whdl_priority', $priority);
            wp_set_object_terms($post_id, 'Open', 'ticket_status');

            // Email notification to admin
            $admin_email = get_option('admin_email');
            $subject = 'New HelpDesk Ticket Submitted';
            $message = "A new ticket has been submitted by " . wp_get_current_user()->user_login . ".\n\n";
            $message .= "Title: " . $_POST['ticket_title'] . "\n";
            $message .= "Priority: " . $priority . "\n";
            $message .= "View in Admin: " . admin_url('edit.php?post_type=ticket');
            wp_mail($admin_email, $subject, $message);

            wp_redirect(add_query_arg('submitted', 'true', wp_get_referer()));
            exit;
        }
    }

    ob_start();

    // Success message only after submission
    if (isset($_GET['submitted']) && $_GET['submitted'] === 'true') {
        echo '<p class="whdl-success">🎉 Ticket submitted successfully! 🎉</p>';
    }
    ?>
    <form class="whdl-form-wrapper" method="post">
        <?php wp_nonce_field('whdl_submit_ticket_action', 'whdl_nonce'); ?>

        <p class="whdl-welcome-text">✨ Welcome! Submit your issue below and our support team will contact you. ✨</p>

        <p><label>Ticket Title</label><br><input type="text" name="ticket_title" required></p>
        <p><label>Description</label><br><textarea name="ticket_description" required></textarea></p>
        <p><label>Priority</label><br>
            <select name="ticket_priority">
                <option value="High">High</option>
                <option value="Medium">Medium</option>
                <option value="Low">Low</option>
            </select>
        </p>
        <p><input type="submit" name="whdl_submit_ticket" value="Submit Ticket"></p>
    </form>

    <script>
    // Clean URL after submission so message disappears on refresh
    setTimeout(function() {
        const url = new URL(window.location);
        url.searchParams.delete('submitted');
        window.history.replaceState({}, document.title, url.toString());
    }, 100);
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('helpdesk_ticket_form', 'wp_helpdesk_ticket_form_shortcode');

/**
 * ================================
 * 4. STYLES (FRONTEND & ADMIN)
 * ================================
 */
function whdl_admin_styles() {
    ?>
    <style>
        /* Pink & White Starry Background using pure CSS */
        body {
            background: linear-gradient(to bottom, #ffe6f0, #ffffff);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: radial-gradient(#fff 1px, transparent 1px);
            background-size: 20px 20px;
            opacity: 0.2;
            top:0;
            left:0;
            pointer-events: none;
        }

        .whdl-form-wrapper {
            background-color: #ffffff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            max-width: 600px;
            margin: 60px auto;
            position: relative;
            z-index: 1;
        }

        /* Caligraphy welcome text */
        .whdl-welcome-text {
            font-family: 'Dancing Script', cursive;
            font-size: 20px;
            color: #d81b60;
            font-weight: bold;
            text-align: center;
            margin-bottom: 25px;
        }

        /* Caligraphy success message */
        .whdl-success {
            font-family: 'Dancing Script', cursive;
            font-size: 18px;
            background: #f8bbd0;
            color: #880e4f;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }

        .whdl-form-wrapper input[type="text"],
        .whdl-form-wrapper textarea,
        .whdl-form-wrapper select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        .whdl-form-wrapper input[type="submit"] {
            padding: 12px 30px;
            border-radius: 8px;
            border: none;
            background: #d81b60;
            color: #fff;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }

        .whdl-form-wrapper input[type="submit"]:hover {
            opacity: 0.9;
        }

        /* Admin priority badges */
        .whdl-priority-high { background: #fee2e2; color: #991b1b; padding: 4px 8px; border-radius: 6px; font-weight: bold; }
        .whdl-priority-medium { background: #fef3c7; color: #92400e; padding: 4px 8px; border-radius: 6px; font-weight: bold; }
        .whdl-priority-low { background: #dcfce7; color: #166534; padding: 4px 8px; border-radius: 6px; font-weight: bold; }
    </style>

    <!-- Import Google Fonts for caligraphy -->
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    <?php
}
add_action('wp_head', 'whdl_admin_styles');
add_action('admin_head', 'whdl_admin_styles');
