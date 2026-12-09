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

<main class="hero-section">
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
</main>

<footer class="site-footer">
    <p>&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. Built with AI Starter Theme.</p>
</footer>

<?php wp_footer(); ?>
</body>
</html>
