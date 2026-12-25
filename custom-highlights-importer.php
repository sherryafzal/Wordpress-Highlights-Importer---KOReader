<?php

class CustomHighlightsImporter {


function custom_import_page(){


?>

    
        <h2>Upload Custom Fields Highlights (JSON)</h2>
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="custom_file" accept=".json" required />

   <input type="hidden" id="_wpnonce" name="_wpnonce" value="796c7766b1" />
            <p>Selected Device: <b><?php echo esc_html(get_option('device_selection', '')); ?></b></p>
            <p>Note: This selection will determine how highlights are imported.</p>
       
          <input type="submit" value="Upload and Import">
          
          
          
        </form>



<?php


}

function for_custom_fields(){


    ?>

    <?php





    if ($_FILES && isset($_FILES['custom_file'])) {
        $file = sanitize_text_field($_FILES['custom_file']['tmp_name']);
        if (file_exists($file)) {
            $json = file_get_contents($file);
            $highlights = json_decode($json, true);



  $book = sanitize_text_field($highlights['title'] ?? 'Unknown Book');



  
 if (json_last_error() === JSON_ERROR_NONE) {



    $book = sanitize_text_field($highlights[get_option('kobo_custom_field_1')] ?? 'Unknown Book');
    $author = sanitize_text_field($highlights[get_option('kobo_custom_field_2')] ?? 'Unknown Author');
//$time = sanitize_text_field($highlights['time'] ?? 'Unknown Time'); 

      wp_insert_post(array(
            'post_type' => 'kobo_highlight',
             'category' => 'kobo_highlight',
            'post_title' => $book,
            'post_content' => $book . "<br><br>" . $author . "<br><br>",
            'post_status' => 'publish'
        ));  



        
    $all_highlights = '';
    foreach ($highlights['entries'] as $item) {
        $chapter = sanitize_text_field($item[get_option('kobo_custom_field_3')] ?? '');
        $page = sanitize_text_field($item[get_option('kobo_custom_field_4')] ?? '');
        $text = sanitize_text_field($item[get_option('kobo_custom_field_5')] ?? '');
        $user_comment = sanitize_text_field($item['note'] ?? '');






//$page = sanitize_text_field($item['page'] ?? 'unknown page');





       

         

       
if (get_option('notes_confirm') == 1) {

if (empty($user_comment)) {
           $note_publish =  "";
}
        elseif ((get_option('notes_confirm') == 1) && (!empty($user_comment))) {

                    $note_publish =  "User Comment :   " . $user_comment;
        }


        elseif (get_option('notes_confirm') == 0) {
            $note_publish = ""; 
         

    }

}






        if ($text) {
            $all_highlights .= "<br><br>" . "<b>" . $chapter . "</b>" . "    - Page :   " . $page . "<br><br>" . $text . "<br><br>" . $note_publish . "<br><br>";
        }
    }

    // Check if a post with this book title already exists
    $existing_post = WP_Query($book, OBJECT, 'kobo_highlight');
    if ($existing_post) {
        // Append to existing post content
        $updated_content = $existing_post->post_content . $all_highlights;
        wp_update_post(array(
            'ID' => $existing_post->ID,
            'post_content' => $updated_content
        ));
    } else {
        // Create new post
        wp_insert_post(array(
            'post_type' => 'kobo_highlight',
            'post_title' => $book,
            'category' => 'kobo_highlight',
            'post_content' => $all_highlights,
            'post_status' => 'publish'
        ));
    }
   echo "<p style='color:green;'>Highlights imported and appended successfully!</p>";

}
        
    } else {
                echo "<p style='color:red;'>Invalid JSON format.</p>";
               
               
                echo "<p style='color:red;'>File Upload 1 failed.</p>";
        }}

        elseif (!empty($all_highlights)) {
    // ...create or update post...

    echo "<p style='color:red;'>No highlights found in the file.</p>";


}
}

}

    ?>


