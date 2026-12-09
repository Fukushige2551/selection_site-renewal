<?php
$link = $args['link'];
$link_class = 'c-recipe-card-wrapper-link ' . ($args['link_class'] ?? '');
$card_class = 'c-recipe-card c-recipe-card--standard ' . ($args['card_class'] ?? '');
?>
<a href="<?php echo esc_url($link['url']); ?>" class="<?php echo esc_attr(trim($link_class)); ?>"<?php if ($link['is_external']) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
    <article class="<?php echo esc_attr(trim($card_class)); ?>">
        <?php if (isset($args['card_decoration'])) : ?>
            <?php $args['card_decoration'](); ?>
        <?php endif; ?>
        <p class="c-recipe-card__title"><?php echo esc_html($args['title']); ?></p>
        <div class="c-recipe-card__external-info">
            <p class="c-recipe-card__category"><?php echo esc_html($args['keyword_label']); ?></p>
            <img class="c-recipe-external-icon" src="<?php echo esc_url(get_template_directory_uri() . '/img/page/recipe/icon_external-link.svg'); ?>" alt="">
        </div>
        <img class="c-recipe-card__img" src="<?php echo esc_url($args['image_url']); ?>" alt="<?php echo esc_attr($args['image_alt']); ?>">
        <?php if ($args['time'] !== '') : ?>
            <time class="c-recipe-card__time"<?php echo $args['datetime'] !== '' ? ' datetime="' . esc_attr($args['datetime']) . '"' : ''; ?>>
                <svg class="c-recipe-card__clock" viewBox="0 0 22 25" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <path d="M18.1919 6.55391L18.3109 6.41125L18.3449 6.43643C18.532 6.58748 18.7787 6.65461 19.0168 6.62944C19.2549 6.60426 19.476 6.48678 19.6291 6.30216L19.9268 5.94132C20.0799 5.7567 20.1479 5.52173 20.1224 5.27838C20.0969 5.03502 19.9778 4.82522 19.7907 4.67417L18.0558 3.29794C17.8687 3.14688 17.6306 3.07975 17.3839 3.10493C17.1373 3.1301 16.9247 3.24759 16.7716 3.4322L16.4825 3.79305C16.3294 3.97766 16.2613 4.21263 16.2869 4.45599C16.3124 4.66578 16.4059 4.8504 16.5505 5.00145L16.4655 5.10215C15.3003 4.31333 13.8801 3.7427 12.4513 3.47416V2.94548H12.749C13.2593 2.94548 13.6675 2.54268 13.676 2.03079V0.948261C13.6675 0.427976 13.2253 0 12.6895 0H8.46274C7.92696 0 7.48473 0.436368 7.48473 0.973436V2.04757C7.48473 2.55107 7.90145 2.96227 8.41172 2.96227H8.70937V3.49094C7.32314 3.75109 5.96243 4.28816 4.83983 5.00145C4.94189 4.86718 5.00992 4.71613 5.02693 4.5483C5.05245 4.31333 4.98441 4.07836 4.83133 3.88535L4.53367 3.52451C4.38059 3.33989 4.16798 3.22241 3.91285 3.19724C3.67472 3.17206 3.4366 3.24759 3.2495 3.39024L1.50608 4.77487C1.31898 4.92592 1.19992 5.13572 1.1744 5.37908C1.14889 5.61404 1.21693 5.84901 1.37001 6.04202L1.66766 6.40286C1.82074 6.58748 2.04186 6.70496 2.27999 6.73853C2.47559 6.75531 2.6797 6.71335 2.84979 6.61265C1.03833 8.51757 0.0348037 10.9847 0.000785774 13.5526C-0.0332321 16.3302 1.03833 18.9484 3.01137 20.9373C4.97591 22.9177 7.60379 24.0254 10.4103 24.059H10.5293C16.1678 24.059 20.7857 19.7037 21.0409 14.1484C21.1684 11.3036 20.1564 8.60988 18.1919 6.55391ZM4.63573 7.85462C6.20906 6.30216 8.30116 5.44621 10.5293 5.44621C12.7575 5.44621 14.8496 6.30216 16.4229 7.85462C17.9963 9.40709 18.8637 11.4714 18.8637 13.6701C18.8637 15.8687 17.9963 17.933 16.4229 19.4855C14.8496 21.038 12.7575 21.8939 10.5293 21.8939C8.30116 21.8939 6.20906 21.038 4.63573 19.4855C3.0624 17.933 2.19494 15.8687 2.19494 13.6701C2.19494 11.4714 3.0624 9.40709 4.63573 7.85462Z" fill="#222222"/>
                </svg>
                <?php echo esc_html($args['time']); ?>
            </time>
        <?php endif; ?>
    </article>
</a>
