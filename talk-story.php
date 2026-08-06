<?php
/**
 * Plugin Name: Talk Story AJAX
 * Description: A plugin to let visitors share stories with live AJAX updates, styled cards, and like button ❤️.
 * Version: 1.3
 * Author: Muhammad Saleh
 */

if (!defined('ABSPATH'))
    exit;

// Register Custom Post Type
function ts_register_story_post_type()
{
    register_post_type('talk_story', array(
        'labels' => array(
            'name' => __('Talk Stories'),
            'singular_name' => __('Talk Story')
        ),
        'public' => true,
        'supports' => array('title', 'editor'),
        'show_ui' => true
    ));
}
add_action('init', 'ts_register_story_post_type');

// Enqueue JS & CSS
function ts_enqueue_assets()
{
    wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css');
    wp_enqueue_style('ts-style', plugin_dir_url(__FILE__) . 'ts-style.css');
    wp_enqueue_script('ts-script', plugin_dir_url(__FILE__) . 'ts-script.js', array('jquery'), null, true);
    wp_localize_script('ts-script', 'ts_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ts_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'ts_enqueue_assets');

// Shortcode for form + stories
function ts_talk_story_shortcode()
{
    ob_start(); ?>

    <div id="ts-container">
        <!-- Form -->
        <form id="ts-form" class="ts-form">
            <label>Your Name</label>
            <input type="text" name="ts_name" required>

            <label>Your Message</label>
            <textarea name="ts_message" rows="4" required></textarea>

            <button type="submit"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-send mr-2 h-4 w-4">
                    <path
                        d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z">
                    </path>
                    <path d="m21.854 2.147-10.94 10.939"></path>
                </svg> Post Message</button>
        </form>

        <!-- Response -->
        <div id="ts-response"></div>

        <!-- Stories -->
        <div id="ts-stories">
            <?php echo ts_get_stories_html(); ?>
        </div>
    </div>

    <?php
    return ob_get_clean();
}
add_shortcode('talk_story', 'ts_talk_story_shortcode');

// Generate Stories HTML
function ts_get_stories_html()
{
    $output = '';
    $stories = get_posts(array(
        'post_type' => 'talk_story',
        'post_status' => 'publish',
        'numberposts' => 10,
        'orderby' => 'date',
        'order' => 'DESC'
    ));

    if ($stories) {
        foreach ($stories as $story) {
            $likes = get_post_meta($story->ID, 'ts_likes', true);
            $likes = $likes ? intval($likes) : 0;

            // initials from name
            $name = esc_html($story->post_title);
            $words = explode(" ", $name);
            $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));

            $output .= '<div class="ts-story" data-id="' . $story->ID . '">';

            // avatar + content wrapper
            $output .= '<div class="ts-avatar">' . $initials . '</div>';
            $output .= '<div class="ts-body">';

            $output .= '<div class="ts-header"><strong>' . $name . '</strong>';
            $output .= '<span class="ts-time">' . human_time_diff(get_the_time('U', $story->ID), current_time('timestamp')) . ' ago</span></div>';
            $output .= '<p>' . esc_html($story->post_content) . '</p>';

            $output .= '<button class="ts-like-btn" data-id="' . $story->ID . '">
                          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-heart mr-1 h-4 w-4"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>
                            <span class="ts-like-count">' . $likes . '</span>
                        </button>';

            $output .= '</div>'; // close body
            $output .= '</div>'; // close story
        }
    } else {
        $output .= '<p>No stories yet. Be the first to share!</p>';
    }
    return $output;
}

// AJAX Handler: Submit Story
function ts_submit_story()
{
    check_ajax_referer('ts_nonce', 'nonce');

    $name = sanitize_text_field($_POST['name']);
    $message = sanitize_textarea_field($_POST['message']);

    if (empty($name) || empty($message)) {
        wp_send_json_error(array('message' => 'Please fill in all fields.'));
    }

    $post_id = wp_insert_post(array(
        'post_type' => 'talk_story',
        'post_title' => $name,
        'post_content' => $message,
        'post_status' => 'publish'
    ));

    if ($post_id) {
        update_post_meta($post_id, 'ts_likes', 0); // Initialize likes
        wp_send_json_success(array(
            'message' => 'Story posted successfully!',
            'html' => ts_get_stories_html()
        ));
    } else {
        wp_send_json_error(array('message' => 'Error saving story.'));
    }
}
add_action('wp_ajax_ts_submit_story', 'ts_submit_story');
add_action('wp_ajax_nopriv_ts_submit_story', 'ts_submit_story');

// AJAX Handler: Like Story
function ts_like_story()
{
    check_ajax_referer('ts_nonce', 'nonce');

    $post_id = intval($_POST['id']);
    if (!$post_id) {
        wp_send_json_error(array('message' => 'Invalid story.'));
    }

    $likes = get_post_meta($post_id, 'ts_likes', true);
    $likes = $likes ? intval($likes) : 0;
    $likes++;
    update_post_meta($post_id, 'ts_likes', $likes);

    wp_send_json_success(array(
        'likes' => $likes
    ));
}
add_action('wp_ajax_ts_like_story', 'ts_like_story');
add_action('wp_ajax_nopriv_ts_like_story', 'ts_like_story');
