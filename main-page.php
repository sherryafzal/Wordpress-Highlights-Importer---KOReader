<?php


/*
* Plugin Name: koreader Highlights Importer
* Description: Upload a JSON file exported from your koreader eReader and import highlights as custom posts.
* Version: 0.9 Beta
* License: GPLv2 or later

Author: Muhammad Shaheryar Afzal
*/
require_once __DIR__ . '/koreader-rest-api.php';



//Register custom post type
add_action('init', 'register_koreader_highlight_type');

function register_koreader_highlight_type() {
    register_post_type('koreader_highlight', array(
        'labels' => array(
            'name' => 'Your Highlights',
            'singular_name' => 'Koreader Highlight'
        ),
        'public' => true,
        'has_archive' => true,
        'supports' => array('title', 'editor'),
        'menu_position' => 5,
        'menu_icon' => 'dashicons-book',
        'taxonomies' => array('category', 'post_tag')
    ));
}

add_filter('manage_koreader_highlight_posts_columns', 'koreader_highlight_admin_columns');

function koreader_highlight_admin_columns($columns) {
    $columns['koreader_highlight_id'] = 'Shortcode'; 
    return $columns;
}

add_action('manage_koreader_highlight_posts_custom_column', 'koreader_highlight_admin_column_content', 10, 2);

function koreader_highlight_admin_column_content($column, $post_id) {
    if ($column === 'koreader_highlight_id') {?>
        [koreader_highlights id = " <?php echo esc_html((string) $post_id); ?> "]<?php
    }
}

add_shortcode('koreader_highlights', 'koreader_highlights_shortcode');

function koreader_highlights_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'limit' => 10,
            'id' => '',
        ),
        $atts,
        'koreader_highlights'
    );

    $limit = intval($atts['limit']);
    if ($limit === 0 || $limit < -1) {
        $limit = 10;
    }

    $post_id = absint($atts['id']);
    if ($atts['id'] !== '' && $post_id === 0) {
        return '';
    }

    $query_args = array(
        'post_type' => 'koreader_highlight',
        'post_status' => 'publish',
        'posts_per_page' => $post_id > 0 ? 1 : $limit,
        'orderby' => 'date',
        'order' => 'DESC',
    );

    if ($post_id > 0) {
        $query_args['p'] = $post_id;
    }

    $highlights = new WP_Query($query_args);

    if (!$highlights->have_posts()) {
        return '';
    }

    $output = '<div class="koreader-highlights">';

    while ($highlights->have_posts()) {
        $highlights->the_post();
        $output .= '<article class="koreader-highlight">';
        $output .= '<h3 class="title">' . esc_html(get_the_title()) . '</h3>';
        $output .= '<div br class="content">' . apply_filters('the_content', get_the_content()) . '</div></br>';
        $output .= '</article>';
    }

    wp_reset_postdata();

    $output .= '</div>';

    return $output;
}

// 🧭 Add import submenu under koreader Highlights
add_action('admin_menu', 'koreader_import_menu');

function koreader_import_menu() {
    
    
    
     add_submenu_page(
    'edit.php?post_type=koreader_highlight',
    'Manage Options',
    'Manage Options',
    'manage_options',
    'manage_options',
    'manage_options'
);


}



//add_action("import_Device", 'device_selection_import_page');










function manage_options(){

    ?>




  
        <h2>Manage Highlight Options</h2>



        <?php
        // Prepare tab state
       
//$active_tab = 'about';


        $active_tab = sanitize_text_field(wp_unslash (isset(($_GET['tab']))) ? $_GET['tab'] : 'about');
        
         
         ?>
        <h2 class="nav-tab-wrapper">


           <!-- <a href="?post_type=koreader_highlight&page=manage_options&tab=fields" class="nav-tab <?php //echo $active_tab == 'fields' ? 'nav-tab-active' : ''; ?>">Define Fields To Publish</a> -->
            <a href="?post_type=koreader_highlight&page=manage_options&tab=manual_upload" class="nav-tab <?php echo $active_tab == 'manual_upload' ? 'nav-tab-active' : ''; ?>">Manual Upload</a>   
            <a href="?post_type=koreader_highlight&page=manage_options&tab=rest_api" class="nav-tab <?php echo $active_tab == 'rest_api' ? 'nav-tab-active' : ''; ?>">Import from Koreader</a>
            <a href="?post_type=koreader_highlight&page=manage_options&tab=about" class="nav-tab <?php echo $active_tab == 'about' ? 'nav-tab-active' : ''; ?>">About and Help</a>



        </h2>
<?php 




?>

  <?php 
  




  
  if ($active_tab == 'manual_upload'):
   
   
   
   
    require_once 'manual_upload.php';  
?>


<?php

   return;
   



      elseif ($active_tab == 'fields'):



require_once ('fields.php');


return;



 
  elseif ($active_tab == 'rest_api'):
    require_once 'import_koreader.php';  

?>


<?php


   
  return;


      ?>



  
   
            
        <?php elseif ($active_tab = 'about'):

require_once('about-koreader-import.php');

        return;
 ?>

          
?>



            <div style="margin-top:20px;">
         
            <div> "TESTing DEFINE FIELDS"</div>



     
     



        </div>
        </div>
           
            
            

      <?php return;
      ?>
       






<?php
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        update_option('koreader_custom_field_1', sanitize_text_field(wp_unslash($_POST['custom_field_1'] ?? '')));
        update_option('koreader_custom_field_2', sanitize_text_field(wp_unslash($_POST['custom_field_2'] ?? '')));
        update_option('koreader_custom_field_3', sanitize_text_field(wp_unslash($_POST['custom_field_3'] ?? '')));
        update_option('koreader_custom_field_4', sanitize_text_field(wp_unslash($_POST['custom_field_4'] ?? '')));
        update_option('koreader_custom_field_5', sanitize_text_field(wp_unslash($_POST['custom_field_5'] ?? '')));
        update_option('notes_confirm', isset($_POST['notes_confirm']) ? 1 : 0);
        update_option('custom_koreader', isset($_POST['custom_koreader']) ? 1 : 0);
       // update_option('checkbox_selection_confirm', isset($_POST['selection_confirm']) ? 10 : 5);
       //update_option('checkbox_selection_confirm', isset($_POST['selection_confirm']) ? 1 : 0);
        echo '<div class="updated"><p>Options saved.</p></div>';
    }
    ?>



        <form method="post" action="">
            <table class="form-table">






    



           <br><br><tr>Write the fields you wish to import from within the JSON file.</tr><br>
<tr> Examine the <b>JSON file</b> to determine the correct field names.</tr><br>
<tr>For example, if the JSON file has "title", "author", "chapter", "page", and "text" fields, you can set them as follows:</tr><br>
NOTE: Everything is case-sensitive, so ensure you match the field names exactly as they appear in the JSON file.


<?php
// Save preset selection on form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['preset_fields'])) {
    update_option('preset_fields', sanitize_text_field(wp_unslash($_POST['preset_fields'])));
}
?>

                <tr>
                    <th scope="row"><label for="custom_field_1">First Field: Eg. "Title"</label></th>
                    <td><input name="custom_field_1" type="text" id="custom_field_1" value="<?php echo esc_attr(get_option('koreader_custom_field_1', '')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="custom_field_2">Second Field Eg. "Author"</label></th>
                    <td><input name="custom_field_2" type="text" id="custom_field_2" value="<?php echo esc_attr(get_option('koreader_custom_field_2', '')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="custom_field_3">Third Field Eg. "Chapter"</label></th>
                    <td><input name="custom_field_3" type="text" id="custom_field_3" value="<?php echo esc_attr(get_option('koreader_custom_field_3', '')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="custom_field_4">Fourth Field Eg. Page Number</label></th>
                    <td><input name="custom_field_4" type="text" id="custom_field_4" value="<?php echo esc_attr(get_option('koreader_custom_field_4', '')); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="custom_field_5">Fifth Field Eg. Text</label></th>
                    <td><input name="custom_field_5" type="text" id="custom_field_5" value="<?php echo esc_attr(get_option('koreader_custom_field_5', '')); ?>" class="regular-text"></td>
                </tr>

                <tr>
                    <th scope="row"><label for="selection_confirm">My highlights JSON contains user comments</label></th>
                    <td>
                        <input name="notes_confirm" type="checkbox" id="notes_confirm" value="1" <?php checked(get_option('notes_confirm', 0), 1); ?> />
                        <span class="description">Check if your highlights file includes user comments/notes.</span>
                    </td>
                </tr>

<tr>
    <th scope="row"><label="custom_koreader">koreader Fields</label></th>
    <td>
        <input type="checkbox" name="custom_koreader" id="custom_koreader" value="1" <?php checked(get_option('custom_koreader', 0), 1); ?>" class="regular-text">
        <input type="hidden" id="_wpnonce" name="_wpnonce" value="796c7766b1" />
<input type="hidden" name="_wp_http_referer" value="/wp-admin/edit-comments.php" />

        
        <span class="description">Check this box if the device is a koreader or LEAVE BLANK for kindle</span>
    </td>
</tr>

              </table>

               <input type="submit" value="Save Options">

               
            <?php // submit_button('Save Options'); ?>
        </form>
    </div>
    


    <?php

// Keep checkbox checked if option is set (for koreader and Kindle tabs)

return;

        endif;



        
             }



     
  

       


function sec_check()
{
    // Read nonce from POST (if present) and sanitize it
    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';

    // Only perform the check for POST requests
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // wp_verify_nonce returns false on failure; treat failure as security error
        if ( ! wp_verify_nonce($nonce, 'koreader_import_nonce') ) {
            echo "<p style='color:red;'>Security check failed. Please try again.</p>";
            return false;
        }
    }

    return true;
}






