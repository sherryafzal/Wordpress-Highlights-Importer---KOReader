<!DOCTYPE html>
<html lang="en">




<?php






if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You are not allowed to import highlights.', 'koreader-highlights'));
}

$notice = '';
$notice_type = 'error';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['koreader_manual_upload'])
) {
    check_admin_referer('koreader_manual_upload', 'koreader_manual_upload_nonce');

    $upload = $_FILES['koreader_json'] ?? null;

    if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'], $upload['name'])) {
        $notice = 'Choose a JSON file to upload.';
    } elseif ($upload['error'] !== UPLOAD_ERR_OK) {
        $notice = 'The file upload failed. Check the file size and try again.';
    } elseif (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'json') {
        $notice = 'Please upload a file with a .json extension.';
    } elseif (!is_uploaded_file($upload['tmp_name'])) {
        $notice = 'The uploaded file could not be verified.';
    } else {
        $json = file_get_contents($upload['tmp_name']);

        if ($json === false) {
            $notice = 'The uploaded file could not be read.';
        } else {
            $data = json_decode($json, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $notice = 'Invalid JSON: ' . json_last_error_msg();
            } elseif (!is_array($data) || !isset($data['entries']) || !is_array($data['entries'])) {
                $notice = 'The JSON must contain an entries array.';
            } else {
                $to_text = static function ($value) {
                    return is_scalar($value)
                        ? sanitize_textarea_field((string) $value)
                        : '';
                };

                $title = sanitize_text_field((string) ($data['title'] ?? 'Unknown Book'));
                $author = $to_text($data['author'] ?? '');
                $content = $author !== ''
                    ? '<p><strong>Author:</strong> ' . esc_html($author) . '</p>'
                    : '';
                $imported_count = 0;

                foreach ($data['entries'] as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }

                    $chapter = $to_text($entry['chapter'] ?? '');
                    $page = $to_text($entry['page'] ?? '');
                    $text = $to_text($entry['text'] ?? '');
                    $note = $to_text($entry['note'] ?? '');

                    if ($text === '') {
                        continue;
                    }

                    $content .= '<p>';

                    if ($chapter !== '') {
                        $content .= '<strong>' . esc_html($chapter) . '</strong>';
                    }

                    if ($page !== '') {
                        $content .= ($chapter !== '' ? ' | ' : '')
                            . 'Page ' . esc_html($page);
                    }

                    if ($chapter !== '' || $page !== '') {
                        $content .= '<br>';
                    }

                    $content .= nl2br(esc_html($text)) . '</p>';

                    if ($note !== '') {
                        $content .= '<p><em>Note: ' . esc_html($note) . '</em></p>';
                    }

                    $imported_count++;
                }

                if ($imported_count === 0) {
                    $notice = 'No entries with highlight text were found in the JSON file.';
                } else {
                    $post_id = wp_insert_post(
                        array(
                            'post_type' => 'koreader_highlight',
                            'post_title' => $title !== '' ? $title : 'Unknown Book',
                            'post_content' => $content,
                            'post_status' => 'publish',
                        ),
                        true
                    );

                    if (is_wp_error($post_id)) {
                        $notice = 'WordPress could not create the post: '
                            . $post_id->get_error_message();
                    } else {
                        $notice_type = 'success';
                        $notice = sprintf(
                            'Imported %d highlights.',
                            $imported_count
                        );
                    }
                }
            }
        }
    }
}

if ($notice !== '') {
    printf(
        '<div class="notice notice-%1$s"><p>%2$s</p></div>',
        esc_attr($notice_type),
        esc_html($notice)
    );
}
?>

<h2>Manual KOReader JSON Upload</h2>

<form
    method="post"
    enctype="multipart/form-data"
    action="<?php echo esc_url(admin_url('edit.php?post_type=koreader_highlight&page=manage_options&tab=manual_upload')); ?>"
>
    <?php wp_nonce_field('koreader_manual_upload', 'koreader_manual_upload_nonce'); ?>

    <input type="file" name="koreader_json" accept=".json,application/json" required>
    <?php submit_button('Upload and Import JSON', 'primary', 'koreader_manual_upload'); ?>
</form>



<?php
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['koreader_html_upload'])
) {
    check_admin_referer('koreader_html_upload', 'koreader_html_upload_nonce');

    $upload = $_FILES['koreader_html'] ?? null;

    if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'], $upload['name'])) {
        $notice = 'Choose an HTML file to upload.';
    } elseif ($upload['error'] !== UPLOAD_ERR_OK) {
        $notice = 'The file upload failed. Check the file size and try again.';
    } elseif (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'html') {
        $notice = 'Please upload a file with an .html extension.';
    } elseif (!is_uploaded_file($upload['tmp_name'])) {
        $notice = 'The uploaded file could not be verified.';
    } else {
        $html = file_get_contents($upload['tmp_name']);

        if ($html === false) {
            $notice = 'The uploaded file could not be read.';
        } else {
            $title = '';

            if (preg_match('/<title\b[^>]*>(.*?)<\/title\s*>/is', $html, $title_match)) {
                $title = sanitize_text_field(
                    html_entity_decode(
                        wp_strip_all_tags($title_match[1]),
                        ENT_QUOTES | ENT_HTML5,
                        'UTF-8'
                    )
                );
            }

            $filename = sanitize_file_name(wp_unslash($upload['name']));
            if ($title === '') {
                $title = sanitize_text_field(pathinfo($filename, PATHINFO_FILENAME));
            }

            if (preg_match('/<body\b[^>]*>(.*?)<\/body\s*>/is', $html, $body_match)) {
                $html_content = $body_match[1];
            } else {
                $html_content = preg_replace(
                    '/<head\b[^>]*>.*?<\/head\s*>/is',
                    '',
                    $html
                );
            }

            // Keep WordPress-allowed post HTML and discard unsafe markup.
            $content = wp_kses_post($html_content);

            if (trim(wp_strip_all_tags($content)) === '') {
                $notice = 'No usable post content was found in the HTML file.';
            } else {
                $post_id = wp_insert_post(
                    array(
                        'post_type' => 'koreader_highlight',
                        'post_title' => $title !== '' ? $title : 'Imported HTML',
                        'post_content' => $content,
                        'post_status' => 'publish',
                    ),
                    true
                );

                if (is_wp_error($post_id)) {
                    $notice = 'WordPress could not create the post: '
                        . $post_id->get_error_message();
                } else {
                    $notice_type = 'success';
                    $notice = 'HTML file imported successfully.';
                }
            }
        }
    }
}

?>




<h2>Manual KOReader HTML Upload</h2>
<form
    method="post"
    enctype="multipart/form-data"
    action="<?php echo esc_url(admin_url('edit.php?post_type=koreader_highlight&page=manage_options&tab=manual_upload')); ?>"
?>
    <?php wp_nonce_field('koreader_html_upload', 'koreader_html_upload_nonce'); ?>

    <input type="file" name="koreader_html" accept=".html,text/html" required>
    <?php submit_button('Upload and Import HTML', 'secondary', 'koreader_html_upload'); ?>
</form>

