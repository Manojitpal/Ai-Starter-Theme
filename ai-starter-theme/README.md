# AI Starter Theme (WordPress Theme)

A lightweight WordPress starter theme where the homepage hero section (**hero title + short paragraph**) is dynamically generated from user-supplied keywords using **Google Gemini**, **OpenAI (ChatGPT)**, or **Anthropic (Claude)**.

## Theme Structure
```text
ai-starter-theme/
├── index.php       # Displays the AI-generated hero title and paragraph on the homepage
├── style.css       # Theme metadata and responsive CSS Flexbox styling
├── functions.php   # Theme setup, Appearance -> AI Hero Settings page, and AI API integration
└── screenshot.png  # Theme preview thumbnail in WordPress Appearance -> Themes
```

## Requirements
- WordPress 6.0+
- PHP 7.4+
- An API key from Google Gemini, OpenAI, or Anthropic

## Installation
1. Download or zip the `ai-starter-theme` folder.
2. In WordPress Admin, go to **Appearance → Themes → Add New → Upload Theme**.
3. Upload `ai-starter-theme.zip`, click **Install Now**, and then click **Activate**.
   *(Alternatively, copy the `ai-starter-theme` folder directly into `wp-content/themes/` and activate it from **Appearance → Themes**.)*

## Usage
1. In WordPress Admin, go to **Appearance → AI Hero Settings**.
2. Under **1. API Configuration**:
   - Select your **AI Provider** (Google Gemini, OpenAI (ChatGPT), or Anthropic (Claude)).
   - Paste your **AI API Key** and click **Save API Settings**.
3. Under **2. Generate Homepage Hero Content**:
   - Enter comma-separated **Keywords** (e.g., *"web development, creative agency, fast websites"*).
   - Click **Generate & Update Homepage**.
4. Visit your site's **Homepage** to see the newly generated hero headline and paragraph live.

## Short Notes on AI Integration
- **Native WordPress HTTP API:** All AI requests are handled server-side in PHP using `wp_remote_post()` so API keys are never exposed in frontend browser code.
- **Structured JSON Prompting:** The system prompt instructs the model to act as a conversion-focused copywriter and return strictly valid JSON with two keys (`hero_title` of 5–10 words and `hero_paragraph` of 25–45 words). This prevents formatting drift and makes parsing reliable across Gemini (`gemini-3.5-flash-lite`), OpenAI (`gpt-4o-mini`), and Claude (`claude-3-5-haiku-latest`).
- **WordPress Options Storage:** Generated content is sanitized (`sanitize_text_field` / `sanitize_textarea_field`) and stored in `wp_options` (`aist_hero_title` and `aist_hero_paragraph`), then escaped with `esc_html()` when rendered in `index.php`. This avoids calling the AI API on every page load and keeps homepage performance fast.
