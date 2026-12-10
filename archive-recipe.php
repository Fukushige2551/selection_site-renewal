<?php
require_once __DIR__ . '/inc/recipe-search.php';

function foods_recipe_archive_get_field_value($post_id, $field_name) {
    if (function_exists('get_field')) {
        $value = get_field($field_name, $post_id);
        if ($value !== null && $value !== false && $value !== '') {
            return $value;
        }
    }

    $value = get_post_meta($post_id, $field_name, true);

    return $value !== '' ? $value : null;
}

function foods_recipe_archive_normalize_value($value) {
    if (is_string($value)) {
        $maybe_unserialized = maybe_unserialize($value);
        if ($maybe_unserialized !== $value) {
            return foods_recipe_archive_normalize_value($maybe_unserialized);
        }

        return wp_strip_all_tags($value);
    }

    if (is_array($value)) {
        $normalized = [];
        foreach ($value as $key => $item) {
            $normalized[$key] = foods_recipe_archive_normalize_value($item);
        }

        return $normalized;
    }

    return $value;
}

function foods_recipe_archive_get_image_data($image, $size = 'large') {
    if (empty($image)) {
        return null;
    }

    if (is_array($image)) {
        $image_id = $image['ID'] ?? $image['id'] ?? null;
        if ($image_id) {
            return foods_recipe_archive_get_image_data((int) $image_id, $size);
        }

        return [
            'url' => $image['url'] ?? '',
            'alt' => $image['alt'] ?? '',
            'width' => $image['width'] ?? null,
            'height' => $image['height'] ?? null,
        ];
    }

    if (is_numeric($image)) {
        $image_id = (int) $image;
        $src = wp_get_attachment_image_src($image_id, $size);

        if (!$src) {
            return null;
        }

        return [
            'id' => $image_id,
            'url' => $src[0],
            'alt' => get_post_meta($image_id, '_wp_attachment_image_alt', true),
            'width' => $src[1],
            'height' => $src[2],
        ];
    }

    if (is_string($image)) {
        return [
            'url' => $image,
            'alt' => '',
            'width' => null,
            'height' => null,
        ];
    }

    return null;
}

function foods_recipe_archive_get_recipe_image_data($post_id, $size = 'large') {
    $recipe_eyecatch = foods_recipe_archive_get_field_value($post_id, 'recipe_eyecatch_image');
    $recipe_eyecatch_data = foods_recipe_archive_get_image_data($recipe_eyecatch, $size);

    if (!empty($recipe_eyecatch_data['url'])) {
        return $recipe_eyecatch_data;
    }

    if (has_post_thumbnail($post_id)) {
        return foods_recipe_archive_get_image_data(get_post_thumbnail_id($post_id), $size);
    }

    $recipe_photo = foods_recipe_archive_get_field_value($post_id, 'recipe_photo');

    return foods_recipe_archive_get_image_data($recipe_photo, $size);
}

function foods_recipe_archive_get_primary_term_name($terms) {
    if (empty($terms) || !is_array($terms)) {
        return '';
    }

    $first_term = reset($terms);

    return is_array($first_term) ? ($first_term['name'] ?? '') : '';
}

function foods_recipe_archive_format_duration_datetime($value) {
    if (empty($value)) {
        return '';
    }

    if (preg_match('/(\d+)/', (string) $value, $matches)) {
        return 'PT' . $matches[1] . 'M';
    }

    return '';
}

function foods_recipe_archive_get_terms($post_id, $taxonomy) {
    if (!taxonomy_exists($taxonomy)) {
        return [];
    }

    $terms = get_the_terms($post_id, $taxonomy);
    if (!$terms || is_wp_error($terms)) {
        return [];
    }

    return array_map(function ($term) {
        return [
            'id' => $term->term_id,
            'name' => $term->name,
            'slug' => $term->slug,
        ];
    }, $terms);
}

function foods_recipe_archive_format_item($recipe_post) {
    $recipe_id = $recipe_post->ID;
    $recipe_categories = foods_recipe_archive_get_terms($recipe_id, 'recipe_category');
    $recipe_tags = foods_recipe_archive_get_terms($recipe_id, 'recipe_tag');
    $recipe_main_ingredients = foods_recipe_archive_get_terms($recipe_id, 'recipe_main_ingredient');
    $categories = foods_recipe_archive_get_terms($recipe_id, 'category');
    $tags = foods_recipe_archive_get_terms($recipe_id, 'post_tag');
    $keyword_terms = array_merge($recipe_categories, $recipe_main_ingredients, $recipe_tags, $categories, $tags);

    return [
        'id' => $recipe_id,
        'title' => get_the_title($recipe_id),
        'slug' => $recipe_post->post_name,
        'permalink' => get_permalink($recipe_id),
        'card_link' => foods_get_recipe_card_link($recipe_id),
        'date' => get_the_date('Y.m.d', $recipe_id),
        'datetime' => get_the_date('Y-m-d', $recipe_id),
        'excerpt' => get_the_excerpt($recipe_id),
        'content' => wp_strip_all_tags(apply_filters('the_content', $recipe_post->post_content)),
        'image' => foods_recipe_archive_get_recipe_image_data($recipe_id, 'large'),
        'summary' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_summary')),
        'cooking_time' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_cooking_time')),
        'servings' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_servings')),
        'ingredients' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_ingredients')),
        'preparation' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_preparation')),
        'steps' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_steps')),
        'tips' => foods_recipe_archive_normalize_value(foods_recipe_archive_get_field_value($recipe_id, 'recipe_tips')),
        'terms' => [
            'recipe_categories' => $recipe_categories,
            'recipe_tags' => $recipe_tags,
            'recipe_main_ingredients' => $recipe_main_ingredients,
            'categories' => $categories,
            'tags' => $tags,
        ],
        'search' => [
            'text' => get_the_title($recipe_id),
            'keywords' => array_values(array_unique(array_filter(array_merge(
                wp_list_pluck($keyword_terms, 'name'),
                wp_list_pluck($keyword_terms, 'slug')
            )))),
        ],
    ];
}

$recipe_search = isset($_GET['recipe_search']) && is_string($_GET['recipe_search'])
    ? trim(sanitize_text_field(wp_unslash($_GET['recipe_search'])))
    : '';
$recipe_filter = [];
$recipe_tax_query = [];
foreach ([
    'recipe_ingredient' => 'recipe_main_ingredient',
    'recipe_genre' => 'recipe_category',
    'recipe_keyword' => 'recipe_tag',
] as $parameter => $taxonomy) {
    $value = isset($_GET[$parameter]) && is_string($_GET[$parameter])
        ? trim(sanitize_text_field(wp_unslash($_GET[$parameter])))
        : '';
    if ($value === '') {
        continue;
    }
    $recipe_filter[$parameter] = $value;
    $recipe_tax_query[] = [
        'taxonomy' => $taxonomy,
        'field' => 'name',
        'terms' => [$value],
    ];
    $recipe_search = $value;
    break;
}
// TODO RELEASE: Remove recipe_test_all and its pagination parameter after testing.
$recipe_test_all = foods_seo_recipe_test_enabled();
if ($recipe_test_all) {
    $recipe_filter = [];
    $recipe_tax_query = [];
    $recipe_search = '';
}
$recipe_is_search = $recipe_test_all || $recipe_search !== '';
$recipe_archive_url = get_post_type_archive_link('recipe');
$recipe_search_page = isset($_GET['recipe_page']) && is_string($_GET['recipe_page'])
    ? absint($_GET['recipe_page'])
    : 1;
$recipe_paged = $recipe_is_search ? max(1, $recipe_search_page) : max(1, (int) get_query_var('paged'));

// Match the CSS SP breakpoint via the validated viewport parameter.
$recipe_per_page = $recipe_is_search && isset($_GET['recipe_view']) && $_GET['recipe_view'] === 'sp' ? 10 : 12;
add_filter('posts_where', 'foods_recipe_search_where', 10, 2);
$recipe_query = new WP_Query([
    'post_type' => 'recipe',
    'posts_per_page' => $recipe_per_page,
    'paged' => $recipe_paged,
    'post_status' => 'publish',
    'has_password' => false,
    'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
    'order' => 'DESC',
    'tax_query' => $recipe_tax_query,
    'foods_recipe_search' => $recipe_filter ? '' : $recipe_search,
]);
remove_filter('posts_where', 'foods_recipe_search_where', 10);
$recipe_total_pages = (int) $recipe_query->max_num_pages;
$recipe_visible_page_limit = 5;
$recipe_first_visible_page = max(1, min(
    $recipe_paged - intdiv($recipe_visible_page_limit, 2),
    $recipe_total_pages - $recipe_visible_page_limit + 1
));
$recipe_last_visible_page = min(
    max(1, $recipe_total_pages),
    $recipe_first_visible_page + $recipe_visible_page_limit - 1
);
$recipe_page_url = static function ($page) use ($recipe_is_search, $recipe_search, $recipe_filter, $recipe_archive_url, $recipe_per_page, $recipe_test_all) {
    if (!$recipe_is_search) {
        return get_pagenum_link($page);
    }
    $args = [
        'recipe_page' => $page,
        'recipe_view' => $recipe_per_page === 10 ? 'sp' : 'wide',
    ];
    $args += $recipe_filter ?: ($recipe_search !== '' ? ['recipe_search' => $recipe_search] : []);
    // TODO RELEASE: Remove this test-only pagination parameter.
    if ($recipe_test_all) {
        $args['recipe_test_all'] = '1';
    }
    return add_query_arg($args, $recipe_archive_url);
};

$recipe_items = [];

if ($recipe_query->have_posts()) {
    foreach ($recipe_query->posts as $recipe_post) {
        $recipe_items[] = foods_recipe_archive_format_item($recipe_post);
    }
}

wp_reset_postdata();

foods_schema_recipe_list($recipe_items, $recipe_is_search, $recipe_page_url($recipe_paged));

get_header();
?>

<main class="p-recipe-archive c-main"<?php if ($recipe_is_search) : ?> data-recipe-page-size="<?php echo esc_attr($recipe_per_page); ?>"<?php endif; ?> aria-label="レシピ一覧">
    <?php ob_start(); ?>
<nav class="c-breadcrumb p-recipe-archive__breadcrumb" aria-label="パンくず">
        <a href="<?php echo esc_url(home_url('/')); ?>">TOP</a>
        <span class="c-breadcrumb__separator" aria-hidden="true"></span>
        <?php if ($recipe_is_search) : ?>
            <a href="<?php echo esc_url($recipe_archive_url); ?>">レシピ</a>
            <span class="c-breadcrumb__separator" aria-hidden="true"></span>
            <span aria-current="page">検索結果</span>
        <?php else : ?>
            <span aria-current="page">レシピ</span>
        <?php endif; ?>
    </nav>
<?php echo foods_schema_breadcrumb_html(ob_get_clean()); ?>

    <?php if (!$recipe_is_search) : ?>
        <div class="p-recipe-archive__heading">
            <h1 class="p-recipe-archive__title c-section__title">レシピ</h1>
            <p class="p-recipe-archive__title-en c-section__title--sub"><span class="p-recipe-archive__title-en-original">RECIPE</span><span class="p-recipe-archive__title-en-responsive">Recipe</span></p>
        </div>

        <form class="p-recipe-archive__search" aria-label="レシピ検索" action="<?php echo esc_url($recipe_archive_url); ?>" method="get">
            <?php if (!get_option('permalink_structure')) : ?>
                <input type="hidden" name="post_type" value="recipe">
            <?php endif; ?>
            <div class="p-recipe-archive__search-tabs" role="tablist" aria-label="検索方法">
                <button id="recipe-tab-ingredient" class="p-recipe-archive__search-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="recipe-search-panel" data-recipe-search-tab="ingredient">
                    食材から探す
                </button>
                <button id="recipe-tab-name" class="p-recipe-archive__search-tab" type="button" role="tab" aria-selected="false" aria-controls="recipe-name-panel" tabindex="-1" data-recipe-search-tab="name">
                    料理から探す
                </button>
            </div>

            <div id="recipe-search-panel" class="p-recipe-archive__ingredient-panel" role="tabpanel" aria-labelledby="recipe-tab-ingredient">
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_ingredient" value="野菜" data-recipe-category="vegetable">野菜</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_ingredient" value="お肉" data-recipe-category="meat">お肉</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_ingredient" value="お魚" data-recipe-category="fish">お魚</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_ingredient" value="麺・ごはん" data-recipe-category="noodle-rice">麺・ご飯</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_ingredient" value="乳製品">乳製品</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_ingredient" value="大豆・豆腐">大豆・豆腐</button>
            </div>

            <div id="recipe-name-panel" class="p-recipe-archive__ingredient-panel p-recipe-archive__genre-panel" role="tabpanel" aria-labelledby="recipe-tab-name" hidden>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_genre" value="麺・ご飯">麺・ご飯</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_genre" value="肉料理">肉料理</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_genre" value="魚料理">魚料理</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_genre" value="卵料理">卵料理</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_genre" value="スープ・汁物">スープ・汁物</button>
                <button class="p-recipe-archive__ingredient-button" type="submit" name="recipe_genre" value="鍋">鍋</button>
            </div>

            <div class="p-recipe-archive__desktop-search" aria-label="レシピ検索">
                <section class="p-recipe-archive__desktop-search-group" aria-labelledby="recipe-desktop-ingredient-title">
                    <h2 id="recipe-desktop-ingredient-title" class="p-recipe-archive__desktop-search-title">食材から探す</h2>
                    <div class="p-recipe-archive__desktop-search-grid">
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_ingredient" value="野菜" data-recipe-category="vegetable">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-ingredient-vegetable.png'); ?>" alt="" loading="lazy">
                            <span>野菜</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_ingredient" value="お肉" data-recipe-category="meat">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-ingredient-meat.png'); ?>" alt="" loading="lazy">
                            <span>お肉</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_ingredient" value="お魚" data-recipe-category="fish">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-ingredient-fish.png'); ?>" alt="" loading="lazy">
                            <span>お魚</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_ingredient" value="麺・ごはん" data-recipe-category="noodle-rice">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-ingredient-rice.png'); ?>" alt="" loading="lazy">
                            <span>麺・ご飯</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_ingredient" value="乳製品" data-recipe-category="dairy">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-ingredient-dairy.png'); ?>" alt="" loading="lazy">
                            <span>乳製品</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_ingredient" value="大豆・豆腐" data-recipe-category="soy">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-ingredient-soy.png'); ?>" alt="" loading="lazy">
                            <span>大豆・豆腐</span>
                        </button>
                    </div>
                </section>
                <section class="p-recipe-archive__desktop-search-group" aria-labelledby="recipe-desktop-name-title">
                    <h2 id="recipe-desktop-name-title" class="p-recipe-archive__desktop-search-title">料理から探す</h2>
                    <div class="p-recipe-archive__desktop-search-grid">
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_genre" value="麺・ご飯">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-name-rice.png'); ?>" alt="" loading="lazy">
                            <span>麺・ご飯</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_genre" value="肉料理">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-name-meat.png'); ?>" alt="" loading="lazy">
                            <span>肉料理</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_genre" value="魚料理">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-name-fish.png'); ?>" alt="" loading="lazy">
                            <span>魚料理</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_genre" value="卵料理">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-name-egg.png'); ?>" alt="" loading="lazy">
                            <span>卵料理</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_genre" value="スープ・汁物">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-name-soup.png'); ?>" alt="" loading="lazy">
                            <span>スープ・汁物</span>
                        </button>
                        <button class="p-recipe-archive__desktop-search-card" type="submit" name="recipe_genre" value="鍋">
                            <img src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/search-name-pot.png'); ?>" alt="" loading="lazy">
                            <span>鍋</span>
                        </button>
                    </div>
                </section>
            </div>
            <section class="p-recipe-archive__keyword" aria-labelledby="recipe-archive-keyword-title">
                <h2 id="recipe-archive-keyword-title" class="p-recipe-archive__keyword-title">
                    <span class="p-recipe-archive__keyword-title-text">キーワード</span>
                </h2>
                <div class="p-recipe-archive__keyword-list" aria-label="キーワード一覧">
                    <?php
                    $recipe_keywords = get_terms([
                        'taxonomy' => 'recipe_tag',
                        'hide_empty' => true,
                        'fields' => 'names',
                        'orderby' => 'name',
                        'order' => 'ASC',
                    ]);
                    if (is_wp_error($recipe_keywords)) {
                        $recipe_keywords = [];
                    }

                    foreach ($recipe_keywords as $recipe_keyword) :
                        ?>
                        <button class="p-recipe-archive__keyword-button" type="submit" name="recipe_keyword" value="<?php echo esc_attr($recipe_keyword); ?>">
                            #<?php echo esc_html($recipe_keyword); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        </form>

        <form class="p-recipe-archive__keyword p-recipe-archive__free-search" aria-labelledby="recipe-free-search-title" action="<?php echo esc_url($recipe_archive_url); ?>" method="get">
            <?php if (!get_option('permalink_structure')) : ?>
                <input type="hidden" name="post_type" value="recipe">
            <?php endif; ?>
            <h2 id="recipe-free-search-title" class="p-recipe-archive__keyword-title">フリーワード</h2>
            <div class="p-recipe-archive__name-field">
                <input class="p-recipe-archive__name-input" type="search" name="recipe_search" aria-label="フリーワード" placeholder="食材・料理・カテゴリー・キーワードから検索" data-mobile-placeholder="フリーワードから検索" required>
                <button class="p-recipe-archive__name-submit" type="submit">検索</button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($recipe_is_search || !empty($recipe_items)) : ?>
        <section class="p-recipe-archive__list" aria-labelledby="recipe-list-title">
            <div class="p-recipe-archive__decorations" aria-hidden="true">
                <span class="p-recipe-archive__decoration p-recipe-archive__decoration--scale"></span>
                <span class="p-recipe-archive__decoration p-recipe-archive__decoration--tools"></span>
            </div>
            <?php if ($recipe_is_search) : ?>
                <h1 id="recipe-list-title" class="p-recipe-archive__list-title">検索結果</h1>
            <?php else : ?>
                <h2 id="recipe-list-title" class="p-recipe-archive__list-title">新着レシピ</h2>
            <?php endif; ?>
            <?php if (empty($recipe_items)) : ?>
                <div class="p-recipe-archive__empty">
                    <p>「<?php echo esc_html($recipe_search); ?>」に一致するレシピは見つかりませんでした。</p>
                    <a href="<?php echo esc_url($recipe_archive_url); ?>">レシピトップへ戻る</a>
                </div>
            <?php else : ?>
            <p class="c-recipe-external-notice p-recipe-archive__external-notice">
                <img class="c-recipe-external-icon" src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/icon_external-link.svg'); ?>" alt="">
                <span>ふれあい交差点レシピに移動します</span>
            </p>
            <?php
            $recipe_sp_card_decorations = [
                1 => ['cup'],
                3 => ['spoon'],
                4 => ['bowl'],
                6 => ['glove'],
                7 => ['cutter'],
                9 => ['ladle', 'apron'],
            ];
            $recipe_two_column_decorations = [
                0 => ['scale'],
                1 => ['cup', 'tools'],
                2 => ['glove'],
                6 => ['cutter-medium'],
                8 => ['cutter-small', 'ladle'],
                9 => ['bowl', 'apron'],
            ];
            $recipe_three_column_decorations = [
                0 => ['glove'],
                1 => ['scale', 'tools'],
                2 => ['cup'],
                6 => ['cutter-medium'],
                8 => ['bowl'],
                9 => ['ladle'],
                11 => ['apron'],
            ];
            $recipe_laptop_card_decorations = [
                0 => ['scale', 'glove'],
                1 => ['tools'],
                2 => ['cup'],
                5 => ['bowl'],
                6 => ['cutter-medium'],
                9 => ['ladle'],
                11 => ['apron'],
            ];
            $recipe_card_decorations = [
                'sp-card' => $recipe_sp_card_decorations,
                'two-column-card' => $recipe_two_column_decorations,
                'laptop-card' => $recipe_laptop_card_decorations,
                'three-column-card' => $recipe_three_column_decorations,
            ];
            ?>
            <div class="c-recipe-card-wrapper p-recipe-archive__card-list">
                <?php foreach ($recipe_items as $recipe_index => $recipe_item) :
                    $recipe_title = $recipe_item['title'] ?? '';
                    $recipe_link = $recipe_item['card_link'];
                    $recipe_image = $recipe_item['image'] ?? null;
                    $recipe_image_url = !empty($recipe_image['url']) ? $recipe_image['url'] : get_template_directory_uri() . '/img/component/no-image.png';
                    $recipe_image_alt = !empty($recipe_image['alt']) ? $recipe_image['alt'] : $recipe_title;
                    $recipe_keyword_label = foods_get_recipe_card_keywords($recipe_item['id']);
                    $recipe_time = $recipe_item['cooking_time'] ?? '';
                    $recipe_datetime = foods_recipe_archive_format_duration_datetime($recipe_time);
                    ?>
                    <?php get_template_part('template-parts/recipe-card', null, [
                        'link' => $recipe_link,
                        'link_class' => 'p-recipe-archive__card-link',
                        'card_class' => 'p-recipe-archive__card',
                        'title' => $recipe_title,
                        'keyword_label' => $recipe_keyword_label,
                        'image_url' => $recipe_image_url,
                        'image_alt' => $recipe_image_alt,
                        'time' => $recipe_time,
                        'datetime' => $recipe_datetime,
                        'card_decoration' => static function () use ($recipe_card_decorations, $recipe_index) {
                            ?>
                            <?php foreach ($recipe_card_decorations as $layout => $decorations) : ?>
                                <?php foreach ($decorations[$recipe_index] ?? [] as $decoration) : ?>
                                    <span class="p-recipe-archive__decoration p-recipe-archive__decoration--<?php echo esc_attr($layout); ?> p-recipe-archive__decoration--<?php echo esc_attr($decoration); ?>" aria-hidden="true"></span>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                            <?php
                        },
                    ]); ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($recipe_total_pages > 1) : ?>
                <nav class="c-archive-pagination p-recipe-archive__pagination" aria-label="レシピのページ切り替え">
                    <?php if ($recipe_first_visible_page > 1) : ?>
                        <a class="c-archive-pagination__previous" href="<?php echo esc_url($recipe_page_url($recipe_paged - 1)); ?>" aria-label="前のページ"></a>
                    <?php endif; ?>
                    <?php for ($page_number = $recipe_first_visible_page; $page_number <= $recipe_last_visible_page; $page_number++) : ?>
                        <?php if ($page_number === $recipe_paged) : ?>
                            <span class="c-archive-pagination__item is-current" aria-current="page"><?php echo esc_html($page_number); ?></span>
                        <?php else : ?>
                            <a class="c-archive-pagination__item" href="<?php echo esc_url($recipe_page_url($page_number)); ?>"><?php echo esc_html($page_number); ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($recipe_last_visible_page < $recipe_total_pages) : ?>
                        <a class="c-archive-pagination__next" href="<?php echo esc_url($recipe_page_url($recipe_paged + 1)); ?>" aria-label="次のページ"></a>
                    <?php endif; ?>
                </nav>
            <?php elseif (!empty($recipe_items)) : ?>
                <div class="p-recipe-archive__pagination" aria-hidden="true"></div>
            <?php endif; ?>
            <div class="p-recipe-archive__source">
                <span class="p-recipe-archive__source-label">【出典】</span>
                <a class="p-recipe-archive__source-link" href="https://cgc-kitchen365.jp/" target="_blank" rel="noopener noreferrer">
                    <span class="p-recipe-archive__source-brand">
                        <img class="p-recipe-archive__source-logo" src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/logo_fureai.png'); ?>" alt="ふれ愛交差点">
                        <span class="p-recipe-archive__source-mark">®</span>
                    </span>
                    <span class="p-recipe-archive__source-url">https://cgc-kitchen365.jp/</span>
                </a>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php
get_footer();


