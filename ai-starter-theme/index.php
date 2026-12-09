<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
    <div class="header-inner">
        <div class="site-title">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
        </div>
        <?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
            <a class="admin-link" href="<?php echo esc_url( admin_url( 'themes.php?page=ai-hero-settings' ) ); ?>">
                Edit AI Hero Settings
            </a>
        <?php endif; ?>
    </div>
</header>

<main class="main-content">
    <?php if ( is_single() ) : ?>
        <!-- Single Blog Post View -->
        <section class="posts-section">
            <a class="back-home-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; Back to Home</a>
            <?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'post-card' ); ?>>
                    <div class="post-meta">
                        <span>Published on <?php echo esc_html( get_the_date() ); ?></span>
                        <span>&bull;</span>
                        <span>By <?php the_author(); ?></span>
                    </div>
                    <h1 class="single-post-title"><?php the_title(); ?></h1>
                    <?php if ( has_tag() ) : ?>
                        <div class="post-tags"><?php the_tags( '', '', '' ); ?></div>
                    <?php endif; ?>
                    <div class="post-body">
                        <?php the_content(); ?>
                    </div>
                </article>
            <?php endwhile; endif; ?>
        </section>

    <?php else : ?>
        <!-- Homepage AI-Generated Hero Section -->
        <section class="hero-section">
            <div class="hero-container">
                <?php
                $hero_title     = get_option( 'aist_hero_title', '' );
                $hero_paragraph = get_option( 'aist_hero_paragraph', '' );
                $hero_keywords  = get_option( 'aist_hero_keywords', '' );

                if ( empty( $hero_title ) ) {
                    $hero_title = 'Welcome to ' . get_bloginfo( 'name' );
                }
                if ( empty( $hero_paragraph ) ) {
                    $hero_paragraph = 'Go to Appearance → AI Hero Settings in your WordPress dashboard, enter your keywords, and generate custom AI-powered homepage copy in seconds.';
                }
                ?>
                <span class="hero-badge">AI-Assisted Starter Theme</span>
                <h1 class="hero-title"><?php echo esc_html( $hero_title ); ?></h1>
                <p class="hero-paragraph"><?php echo esc_html( $hero_paragraph ); ?></p>

                <?php if ( ! empty( $hero_keywords ) ) : ?>
                    <p class="hero-keywords">Generated from keywords: <?php echo esc_html( $hero_keywords ); ?></p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Published Blog Posts Loop -->
        <?php if ( have_posts() ) : ?>
            <section class="posts-section">
                <h2 class="section-heading">Latest Blog Posts</h2>
                <div class="posts-list">
                    <?php while ( have_posts() ) : the_post(); ?>
                        <article id="post-<?php the_ID(); ?>" <?php post_class( 'post-card' ); ?>>
                            <div class="post-meta">
                                <span><?php echo esc_html( get_the_date() ); ?></span>
                            </div>
                            <h3 class="post-card-title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <div class="post-body">
                                <?php the_excerpt(); ?>
                            </div>
                            <?php if ( has_tag() ) : ?>
                                <div class="post-tags"><?php the_tags( '', '', '' ); ?></div>
                            <?php endif; ?>
                            <a class="read-more-link" href="<?php the_permalink(); ?>">Read Full Post &rarr;</a>
                        </article>
                    <?php endwhile; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<footer class="site-footer">
    <p>&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. Built with AI Starter Theme.</p>
</footer>

<?php wp_footer(); ?>
</body>
</html>
