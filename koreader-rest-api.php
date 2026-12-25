<?php





function my_plugin_enqueue_styles() {
    wp_enqueue_style(
        'my-plugin-style', // Unique handle name
        plugin_dir_url( __FILE__ ) . 'css/customcss.css', // Path to the CSS file
        array(), // Dependencies (if any)
        '1.0.0', // Version number (useful for cache busting)
        'all' // Media type ('all', 'screen', 'print', etc.)
    );
}
add_action( 'wp_enqueue_scripts', 'my_plugin_enqueue_styles' );


add_action('rest_api_init', 'koreader_rest_import_register_route');

function koreader_rest_import_register_route() {
    register_rest_route(
        'koreader/v1',
        '/import',
        array(
            'methods' => 'POST',
            'callback' => 'koreader_rest_import_callback',
            'permission_callback' => 'koreader_rest_import_permission',
        )
    );
}

function koreader_rest_import_permission() {
    return current_user_can('edit_posts');
}

function koreader_rest_import_callback(WP_REST_Request $request) {
    if (strlen($request->get_body()) > 5 * 1024 * 1024) {
        return new WP_Error(
            'koreader_import_payload_too_large',
            'The JSON request must be 5 MB or smaller.',
            array('status' => 413)
        );
    }

    $payload = $request->get_json_params();
    if (!is_array($payload)) {
        return new WP_Error(
            'koreader_import_invalid_json',
            'The request body must contain a valid KOReader JSON export.',
            array('status' => 400)
        );
    }

    $documents = isset($payload['documents']) ? $payload['documents'] : array($payload);
    if (!is_array($documents) || !$documents || count($documents) > 20) {
        return new WP_Error(
            'koreader_import_invalid_documents',
            'Send between 1 and 20 books per request.',
            array('status' => 400)
        );
    }

    $books = array();
    foreach ($documents as $document) {
        $book = koreader_rest_import_normalize_book($document);
        if (is_wp_error($book)) {
            return $book;
        }
        $books[] = $book;
    }

    $imported = array();
    foreach ($books as $book) {
        $key = koreader_rest_import_book_key($book);
        $existing_ids = get_posts(
            array(
                'post_type' => 'koreader_highlight',
                'post_status' => 'any',
                'author' => get_current_user_id(),
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_key' => '_koreader_rest_import_key',
                'meta_value' => $key,
            )
        );

        $post_data = array(
            'post_type' => 'koreader_highlight',
            'post_title' => $book['title'],
            'post_content' => koreader_rest_import_render_content($book),
        );

        if ($existing_ids) {
            $post_data['ID'] = (int) $existing_ids[0];
            $post_id = wp_update_post($post_data, true);
            $created = false;
        } else {
            $post_data['post_author'] = get_current_user_id();
            $post_data['post_status'] = current_user_can('publish_posts') ? 'publish' : 'draft';
            $post_id = wp_insert_post($post_data, true);
            $created = true;
        }

        if (is_wp_error($post_id)) {
            return new WP_Error(
                'koreader_import_save_failed',
                'WordPress could not save "' . $book['title'] . '": ' . $post_id->get_error_message(),
                array('status' => 500)
            );
        }

        update_post_meta($post_id, '_koreader_rest_import_key', $key);
        $imported[] = array(
            'post_id' => (int) $post_id,
            'title' => $book['title'],
            'highlight_count' => count($book['entries']),
            'created' => $created,
        );
    }

    return new WP_REST_Response(array('imported' => $imported), 200);
}

function koreader_rest_import_normalize_book($book) {
    if (
        !is_array($book)
        || !isset($book['title'])
        || !is_scalar($book['title'])
        || !isset($book['entries'])
        || !is_array($book['entries'])
        || count($book['entries']) > 10000
    ) {
        return new WP_Error(
            'koreader_import_invalid_book',
            'Each book must have a title and an entries array with at most 10,000 items.',
            array('status' => 400)
        );
    }

    $title = sanitize_text_field((string) $book['title']);
    if ($title === '') {
        return new WP_Error(
            'koreader_import_empty_title',
            'Book titles cannot be empty.',
            array('status' => 400)
        );
    }

    $normalized = array(
        'title' => $title,
        'author' => koreader_rest_import_text($book['author'] ?? ''),
        'md5sum' => isset($book['md5sum']) && is_scalar($book['md5sum'])
            ? sanitize_text_field((string) $book['md5sum'])
            : '',
        'entries' => array(),
    );

    foreach ($book['entries'] as $entry) {
        if (!is_array($entry)) {
            continue;
        }

        $text = koreader_rest_import_text($entry['text'] ?? '');
        if ($text === '') {
            continue;
        }

        $normalized['entries'][] = array(
            'chapter' => koreader_rest_import_text($entry['chapter'] ?? ''),
            'page' => koreader_rest_import_text($entry['page'] ?? ''),
            'text' => $text,
            'note' => koreader_rest_import_text($entry['note'] ?? ''),
        );
    }

    if (!$normalized['entries']) {
        return new WP_Error(
            'koreader_import_no_highlights',
            'The JSON export contains no highlights with text.',
            array('status' => 400)
        );
    }

    return $normalized;
}

function koreader_rest_import_text($value) {
    return is_scalar($value) ? sanitize_textarea_field((string) $value) : '';
}

function koreader_rest_import_book_key($book) {
    $identity = $book['md5sum'] !== ''
        ? 'checksum:' . strtolower($book['md5sum'])
        : 'title-author:' . strtolower(trim($book['title'])) . "\0" . strtolower(trim($book['author']));

    return hash('sha256', $identity);
}

function koreader_rest_import_render_content($book) {
    $content = '';

    if ($book['author'] !== '') {
        $content .= '<div class="author">' . '<strong>Author:</strong> ' . esc_html($book['author']) . '</p>' . '</div>';
    }

    foreach ($book['entries'] as $entry) {
        $content .= '<p>';
        if ($entry['chapter'] !== '') {
            $content .= '<div class = "chapter">' . 'Chapter:' . '<strong>' . esc_html($entry['chapter']) . '</strong></div>';
        }
        if ($entry['page'] !== '') {
            $content .=  ($entry['chapter'] !== '' ? ' ' : '')
              . '<div class="page">'  . 'Page ' . esc_html($entry['page']) . '</div>';
        }
        if ($entry['chapter'] !== '' || $entry['page'] !== '') {
            $content .= '<div class = "chapter">';
        }
        $content .= '<div br class = "text">' . nl2br(esc_html($entry['text'])) . '</p></hr></br></div>';


          $content .= '<div class = "line"><br>';



        if ($entry['note'] !== '') {
            $content .= '<p><em>Note: ' . nl2br(esc_html($entry['note'])) . '</em></p>';
        }
    }

    return $content;
}
