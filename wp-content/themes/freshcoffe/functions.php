<?php 

// Imagen destacada
add_theme_support('post-thumbnails');

add_filter('acf/settings/rest_api_format', function() {
    return 'standard';
});

// crea nuevo flitro para traer por slug (rest_$post_type_query)
// http://localhost/fresh_coffee/wp-json/wp/v2/freshcoffe_products?freshcoffee_category_slug=baguettes
add_filter('rest_freshcoffe_products_query', function ($args, $request) { // name post type
    if (!empty($request['freshcoffee_category_slug'])) { // flitro 
        $slugs = explode(',', sanitize_text_field($request['freshcoffee_category_slug']));
        foreach ($slugs as $slug) {
            $term = get_term_by('slug', $slug, 'freshcoffe_categories'); // name taxonimia
            if ($term) {
                $term_ids[] = $term->term_id;
            }
        }
        if (!empty($term_ids)) {
            $args['tax_query'] = [
                [
                    'taxonomy' => 'freshcoffe_categories',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                ]
            ];
        } else {
            $args['post__in'] = [0];
        }
    }
    return $args;
}, 10, 2);

function freshcoffee_custom_fields() {
    register_rest_field( 
        array('freshcoffe_products'), 'featured_images', array(
            'get_callback'    => 'get_featured_image',
        )
    );
 
    // mostrar rol
    register_rest_field('user', 'role', array(
        'get_callback' => function() {
            $current_user = wp_get_current_user();
            return $current_user->roles[0];
        }
    ));
    
    // mostrar categoria
    register_rest_field('freshcoffe_products', 'freshcoffe_category', array(
        'get_callback' => function($post) {
            $terms = wp_get_post_terms($post['id'], 'freshcoffe_categories');

            $taxonomy = array(
                'id' => array_shift(wp_list_pluck($terms, 'term_id')),
                'name' => array_shift(wp_list_pluck($terms, 'name')),
                'slug' => array_shift(wp_list_pluck($terms, 'slug')),
            );
            return $taxonomy;
        }
    ));

}
add_action('rest_api_init', 'freshcoffee_custom_fields');

function get_featured_image( $post ) {
  if( !$post['featured_media'] ){
      return false;
  }

  $image_sizes = get_intermediate_image_sizes(); 
  $images = array();

  foreach ($image_sizes as $size) {
      if($size === "2048x2048") continue;
      $image = wp_get_attachment_image_src($post['featured_media'], $size);
      if ($image) {
          $images[$size == '1536x1536' ? 'full' : $size] = array(
              'url' => $image[0],
              'width' => $image[1],
              'height' => $image[2]
          );
          
      }
  }
  return $images;
}

// Custom endpoints
add_action('rest_api_init', 'freshcoffe_custom_routes');
function freshcoffe_custom_routes() {
    $namespace = 'fresh_coffee/v1/api';
    register_rest_route($namespace, '/filter-orders', array(
        'methods' => 'GET',
        'callback' => 'get_orders_by_status',
        'args' => array(
            'status' => array(
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'per_page' => array(
                'default' => 100,
                'sanitize_callback' => 'absint'
            ),
        )
    ));
}

function get_orders_by_status(WP_REST_Request $request) {

    $status = $request->get_param('status');
    $per_page = $request->get_param('per_page');

    if(empty($status)){
        return new WP_Error(400, 'Estado de Orden no valido', array());
    }

    if(!$per_page){
        return new WP_Error(400, 'Cantidad no valida', array());
    }

    $args = array(
        'post_type' => 'freshcofee_order',
        'post_status' => 'publish',
        'post_per_page' => $per_page,
        'meta_key' => 'status',
        'meta_value' => $status,
        'orderby' => 'modified',
        'order' => 'DESC'
    );

    $orders = get_posts($args);

    $data = array();
    foreach($orders as $order) {
        $order_data = array(
            'id' => $order->ID,
            'title' => $order->post_title,
            'contents' => $order->post_content,
            'status' => get_field('status', $order->ID),
            'total' => (int) get_field('total', $order->ID),
            'name' => get_field('name', $order->ID)
        );
        $data[] = $order_data;
    }

    return new WP_REST_Response($data);
}