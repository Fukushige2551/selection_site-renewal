<?php
// CLI rendering checks for the layout shared by the archive and search results.
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return esc_attr($value); }
function esc_url($value) { return esc_attr($value); }
function get_template_directory_uri() { return '/theme'; }
function foods_get_recipe_card_keywords($id) { return 'オーブン・レモン'; }
function get_template_part($slug, $name, $args) { require dirname(__DIR__) . '/' . $slug . '.php'; }
function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$source = file_get_contents(dirname(__DIR__) . '/archive-recipe.php');
$functions = substr($source, strpos($source, 'function foods_recipe_archive_get_field_value'));
eval(substr($functions, 0, strpos($functions, '$recipe_search =')));
$start = strpos($source, '    <?php if ($recipe_is_search || !empty($recipe_items)) : ?>');
$end = strpos($source, '</main>', $start);
check($start !== false && $end !== false, 'Archive list boundaries missing');
$template = substr($source, $start, $end - $start);

function render_recipe_list($template, $count, $recipe_is_search) {
    $recipe_search = '<script>alert(1)</script>';
    $recipe_archive_url = '/recipe/';
    $recipe_paged = 1;
    $recipe_total_pages = $count === 12 ? 2 : 1;
    $recipe_first_visible_page = 1;
    $recipe_last_visible_page = $recipe_total_pages;
    $recipe_page_url = static function ($page) { return '/recipe/?recipe_search=test&recipe_page=' . $page; };
    $recipe_items = array_fill(0, $count, [
        'id' => 42,
        'title' => '<Test> recipe with a long title',
        'card_link' => ['url' => 'https://example.test/recipe', 'is_external' => true],
        'image' => null,
        'cooking_time' => '30分',
    ]);
    ob_start();
    eval('?>' . $template);
    return ob_get_clean();
}

foreach (range(0, 12) as $count) {
    $search = render_recipe_list($template, $count, true);
    check(substr_count($search, 'c-recipe-card-wrapper-link p-recipe-archive__card-link') === $count, 'Card count changed: ' . $count);
    check(strpos($search, '<script>') === false && strpos($search, '<Test>') === false, 'Unescaped dynamic content');
    check((strpos($search, 'p-recipe-archive__external-notice') !== false) === ($count > 0), 'External notice must appear only when cards are present');
    check(strpos($search, 'p-recipe-archive__source') !== false, 'Source missing');
    check(strpos($search, 'p-recipe-archive__results-') === false, 'Results-only markup remains');
    if ($count === 0) {
        check(strpos($search, 'p-recipe-archive__empty') !== false, 'Empty result message missing');
        continue;
    }
    $archive = render_recipe_list($template, $count, false);
    $result_heading = '<h1 id="recipe-list-title" class="p-recipe-archive__list-title">検索結果</h1>';
    $archive_heading = '<h2 id="recipe-list-title" class="p-recipe-archive__list-title">新着レシピ</h2>';
    check(strpos($search, $result_heading) !== false, 'Result heading missing');
    check(str_replace($result_heading, $archive_heading, $search) === $archive, 'Archive and result list markup differ: ' . $count);
    check(substr_count($search, 'c-recipe-card__external-info') === $count, 'Shared card content missing');
    if ($count === 12) {
        check(strpos($search, 'recipe_search=test&amp;recipe_page=2') !== false, 'Pagination lost search query');
    }
}
echo 'PASS shared archive and result markup for 1..12 recipes; empty results and search paging' . PHP_EOL;
