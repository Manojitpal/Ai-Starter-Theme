<?php
/**
 * AI Theme functions and definitions.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Enqueue theme stylesheet.
 */
function aist_enqueue_styles() {
    $style_path = get_stylesheet_directory() . '/style.css';
    $version    = file_exists( $style_path ) ? (string) filemtime( $style_path ) : '1.2.0';
    wp_enqueue_style( 'aist-style', get_stylesheet_uri(), array(), $version );
}
add_action( 'wp_enqueue_scripts', 'aist_enqueue_styles' );

/**
 * Basic theme supports.
 */
function aist_theme_setup() {
    add_theme_support( 'title-tag' );
}
add_action( 'after_setup_theme', 'aist_theme_setup' );

/**
 * Supported AI providers and their default models.
 */
function aist_get_providers() {
    return array(
        'gemini' => array(
            'label' => 'Google Gemini',
            'model' => 'gemini-3.5-flash-lite',
        ),
        'openai' => array(
            'label' => 'OpenAI (ChatGPT)',
            'model' => 'gpt-4o-mini',
        ),
        'claude' => array(
            'label' => 'Anthropic (Claude)',
            'model' => 'claude-3-5-haiku-latest',
        ),
    );
}

/**
 * Register the theme options page under Appearance.
 */
function aist_register_options_page() {
    add_theme_page(
        'AI Hero Settings',
        'AI Hero Settings',
        'edit_theme_options',
        'ai-hero-settings',
        'aist_render_options_page'
    );
}
add_action( 'admin_menu', 'aist_register_options_page' );

/**
 * Handle API settings save and AI hero content generation.
 */
function aist_handle_form_submissions() {
    if ( ! is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
        return;
    }

    // 1. Save API Configuration
    if ( isset( $_POST['aist_save_api'] ) ) {
        check_admin_referer( 'aist_save_api_action', 'aist_save_api_nonce' );

        $providers = aist_get_providers();
        $provider  = isset( $_POST['aist_provider'] ) ? sanitize_key( wp_unslash( $_POST['aist_provider'] ) ) : 'gemini';
        if ( ! array_key_exists( $provider, $providers ) ) {
            $provider = 'gemini';
        }

        $api_key = isset( $_POST['aist_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['aist_api_key'] ) ) : '';

        update_option( 'aist_ai_provider', $provider );
        update_option( 'aist_ai_api_key', $api_key );

        add_settings_error( 'aist_messages', 'aist_api_saved', 'API settings saved successfully.', 'updated' );
    }

    // 2. Generate Homepage Hero Content from Keywords
    if ( isset( $_POST['aist_generate_hero'] ) ) {
        check_admin_referer( 'aist_generate_hero_action', 'aist_generate_hero_nonce' );

        $keywords = isset( $_POST['aist_keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['aist_keywords'] ) ) : '';
        $provider = get_option( 'aist_ai_provider', 'gemini' );
        $api_key  = get_option( 'aist_ai_api_key', '' );

        if ( empty( $api_key ) ) {
            add_settings_error( 'aist_messages', 'aist_no_key', 'Please save your AI API key first.', 'error' );
            return;
        }

        if ( empty( $keywords ) ) {
            add_settings_error( 'aist_messages', 'aist_no_keywords', 'Please enter at least one keyword.', 'error' );
            return;
        }

        $result = aist_fetch_ai_hero_content( $keywords, $provider, $api_key );

        if ( is_wp_error( $result ) ) {
            add_settings_error( 'aist_messages', 'aist_api_error', $result->get_error_message(), 'error' );
            return;
        }

        update_option( 'aist_hero_keywords', $keywords );
        update_option( 'aist_hero_title', sanitize_text_field( $result['hero_title'] ) );
        update_option( 'aist_hero_paragraph', sanitize_textarea_field( $result['hero_paragraph'] ) );

        $home_url = esc_url( home_url( '/' ) );
        add_settings_error(
            'aist_messages',
            'aist_hero_generated',
            'Homepage hero content generated and saved! <a href="' . $home_url . '" target="_blank">View Homepage</a>',
            'updated'
        );
    }
}
add_action( 'admin_init', 'aist_handle_form_submissions' );

/**
 * Call the selected AI provider to generate hero title and paragraph.
 */
function aist_fetch_ai_hero_content( $keywords, $provider, $api_key ) {
    $providers = aist_get_providers();
    if ( ! isset( $providers[ $provider ] ) ) {
        $provider = 'gemini';
    }
    $model = $providers[ $provider ]['model'];

    $system_instruction = 'You are a conversion-focused website copywriter. '
        . 'Generate a punchy homepage hero headline (5 to 10 words) and a concise supporting paragraph (25 to 45 words). '
        . 'You MUST return ONLY a valid JSON object with exactly two keys: '
        . '"hero_title" (string) and "hero_paragraph" (string). '
        . 'Do not include markdown code fences, HTML tags, or any extra text.';

    $user_prompt = sprintf(
        'Create homepage hero content based on these keywords: "%s".',
        $keywords
    );

    if ( 'gemini' === $provider ) {
        $raw_text = aist_call_gemini_api( $model, $api_key, $system_instruction, $user_prompt );
    } elseif ( 'claude' === $provider ) {
        $raw_text = aist_call_claude_api( $model, $api_key, $system_instruction, $user_prompt );
    } else {
        $raw_text = aist_call_openai_api( $model, $api_key, $system_instruction, $user_prompt );
    }

    if ( is_wp_error( $raw_text ) ) {
        return $raw_text;
    }

    $cleaned = trim( $raw_text );
    $cleaned = preg_replace( '/^```(?:json)?\s*/i', '', $cleaned );
    $cleaned = preg_replace( '/\s*```$/', '', $cleaned );

    $parsed = json_decode( $cleaned, true );

    if ( ! is_array( $parsed ) || empty( $parsed['hero_title'] ) || empty( $parsed['hero_paragraph'] ) ) {
        return new WP_Error( 'invalid_json', 'Could not parse AI response into hero content. Please try again.' );
    }

    return $parsed;
}

/**
 * Google Gemini REST API call.
 */
function aist_call_gemini_api( $model, $api_key, $system_instruction, $user_prompt ) {
    $endpoint = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        rawurlencode( $model )
    );

    $payload = array(
        'system_instruction' => array(
            'parts' => array( array( 'text' => $system_instruction ) ),
        ),
        'contents'           => array(
            array(
                'role'  => 'user',
                'parts' => array( array( 'text' => $user_prompt ) ),
            ),
        ),
        'generationConfig'   => array(
            'temperature'      => 0.7,
            'responseMimeType' => 'application/json',
        ),
    );

    $response = wp_remote_post(
        $endpoint,
        array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $api_key,
            ),
            'body'    => wp_json_encode( $payload ),
        )
    );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'http_error', 'HTTP request failed: ' . $response->get_error_message() );
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 200 !== $status_code ) {
        $err_msg = $body['error']['message'] ?? 'Unexpected API error (HTTP ' . $status_code . ').';
        return new WP_Error( 'api_error', 'Gemini API Error: ' . $err_msg );
    }

    return $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
}

/**
 * OpenAI Chat Completions API call.
 */
function aist_call_openai_api( $model, $api_key, $system_instruction, $user_prompt ) {
    $payload = array(
        'model'           => $model,
        'temperature'     => 0.7,
        'response_format' => array( 'type' => 'json_object' ),
        'messages'        => array(
            array( 'role' => 'system', 'content' => $system_instruction ),
            array( 'role' => 'user', 'content' => $user_prompt ),
        ),
    );

    $response = wp_remote_post(
        'https://api.openai.com/v1/chat/completions',
        array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ),
            'body'    => wp_json_encode( $payload ),
        )
    );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'http_error', 'HTTP request failed: ' . $response->get_error_message() );
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 200 !== $status_code ) {
        $err_msg = $body['error']['message'] ?? 'Unexpected API error (HTTP ' . $status_code . ').';
        return new WP_Error( 'api_error', 'OpenAI API Error: ' . $err_msg );
    }

    return $body['choices'][0]['message']['content'] ?? '';
}

/**
 * Anthropic Claude Messages API call.
 */
function aist_call_claude_api( $model, $api_key, $system_instruction, $user_prompt ) {
    $payload = array(
        'model'      => $model,
        'max_tokens' => 512,
        'system'     => $system_instruction,
        'messages'   => array(
            array( 'role' => 'user', 'content' => $user_prompt ),
        ),
    );

    $response = wp_remote_post(
        'https://api.anthropic.com/v1/messages',
        array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type'      => 'application/json',
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
            ),
            'body'    => wp_json_encode( $payload ),
        )
    );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'http_error', 'HTTP request failed: ' . $response->get_error_message() );
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 200 !== $status_code ) {
        $err_msg = $body['error']['message'] ?? 'Unexpected API error (HTTP ' . $status_code . ').';
        return new WP_Error( 'api_error', 'Claude API Error: ' . $err_msg );
    }

    return $body['content'][0]['text'] ?? '';
}

/**
 * Render the Theme Options page in WordPress Admin.
 */
function aist_render_options_page() {
    $providers       = aist_get_providers();
    $saved_provider  = get_option( 'aist_ai_provider', 'gemini' );
    $saved_key       = get_option( 'aist_ai_api_key', '' );
    $saved_keywords  = get_option( 'aist_hero_keywords', '' );
    $saved_title     = get_option( 'aist_hero_title', '' );
    $saved_paragraph = get_option( 'aist_hero_paragraph', '' );
    ?>
    <div class="wrap">
        <h1>AI Hero Settings</h1>
        <?php settings_errors( 'aist_messages' ); ?>

        <!-- 1. API Configuration -->
        <div class="card" style="max-width: 680px; padding: 16px; margin-bottom: 20px;">
            <h2>1. API Configuration</h2>
            <form method="post">
                <?php wp_nonce_field( 'aist_save_api_action', 'aist_save_api_nonce' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="aist_provider">AI Provider</label></th>
                        <td>
                            <select id="aist_provider" name="aist_provider">
                                <?php foreach ( $providers as $key => $info ) : ?>
                                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $saved_provider, $key ); ?>>
                                        <?php echo esc_html( $info['label'] ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="aist_api_key">AI API Key</label></th>
                        <td>
                            <input type="password" id="aist_api_key" name="aist_api_key"
                                   value="<?php echo esc_attr( $saved_key ); ?>"
                                   class="regular-text" placeholder="Paste your API key here..." required />
                            <p class="description">Supports Google Gemini, OpenAI (ChatGPT), and Anthropic (Claude).</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button( 'Save API Settings', 'secondary', 'aist_save_api', false ); ?>
            </form>
        </div>

        <!-- 2. Generate Homepage Content -->
        <div class="card" style="max-width: 680px; padding: 16px; margin-bottom: 20px;">
            <h2>2. Generate Homepage Hero Content</h2>
            <form method="post">
                <?php wp_nonce_field( 'aist_generate_hero_action', 'aist_generate_hero_nonce' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="aist_keywords">Keywords</label></th>
                        <td>
                            <input type="text" id="aist_keywords" name="aist_keywords"
                                   value="<?php echo esc_attr( $saved_keywords ); ?>"
                                   class="large-text"
                                   placeholder="e.g., web development, creative agency, fast websites" required />
                            <p class="description">Enter comma-separated keywords describing your website or business.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button( 'Generate & Update Homepage', 'primary', 'aist_generate_hero' ); ?>
            </form>
        </div>

        <!-- 3. Current Live Preview -->
        <?php if ( ! empty( $saved_title ) || ! empty( $saved_paragraph ) ) : ?>
            <div class="card" style="max-width: 680px; padding: 16px;">
                <h2>Current Homepage Hero Content</h2>
                <p><strong>Hero Title:</strong> <?php echo esc_html( $saved_title ); ?></p>
                <p><strong>Paragraph:</strong> <?php echo esc_html( $saved_paragraph ); ?></p>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
