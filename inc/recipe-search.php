<?php
/**
 * Match the free-text search against recipe titles.
 */
function foods_recipe_search_where($where, $query) {
    $keyword = $query->get('foods_recipe_search');
    if (!is_string($keyword) || $keyword === '' || $query->get('post_type') !== 'recipe') {
        return $where;
    }

    global $wpdb;
    $like = '%' . $wpdb->esc_like($keyword) . '%';

    return $where . $wpdb->prepare(" AND {$wpdb->posts}.post_title LIKE %s", $like);
}
