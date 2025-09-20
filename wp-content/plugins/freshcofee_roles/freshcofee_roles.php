<?php
/*
    Plugin Name: FreshCoffee - Roles
    Plugin URI: https://codigoconjuan.com
    Description: Añade Roles al sitio FreshCoffeee
    Version: 1.0.0
    Author: Juan Pablo De la torre Valdez @codigoconjuan
    Author URI: https://codigoconjuan.com
    Text Domain: freshcoffee
*/

   

add_action( 'init', 'add_freshcoffee_customer_role' );
function add_freshcoffee_customer_role() {
    add_role(
        'freshcoffee_customer',
        'FreshCoffee Customer',
        array()
    );
    $customer_role = get_role('freshcoffee_customer');
    $capabilities = array(
        "edit_order",
        "read_order",
        "delete_order",
        "edit_orders",
        "delete_orders",
        "publish_orders",
        "read",
        "delete_published_orders",
        "edit_private_orders",
        "edit_published_orders",
        "edit_orders"
    );

    foreach($capabilities as $cap) {
        $customer_role->add_cap($cap);
    }
}

add_action('init', 'add_freshcoffee_order_capabilities');
function add_freshcoffee_order_capabilities() {
    $admin_role = get_role('administrator');
    $capabilities = array(
        "edit_order",
        "read_order",
        "delete_order",
        "edit_orders",
        "edit_others_orders",
        "delete_orders",
        "publish_orders",
        "read_private_orders",
        "read",
        "delete_private_orders",    
        "delete_published_orders",
        "delete_others_orders",
        "edit_private_orders",
        "edit_published_orders",
        "edit_orders"
    );
    foreach($capabilities as $cap) {
        $admin_role->add_cap($cap);
    }
}