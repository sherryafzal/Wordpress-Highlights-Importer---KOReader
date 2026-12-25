<!DOCTYPE html>
<html lang="en">

            <div style="margin-top:20px;">
             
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
      <?php return;
            

             ?>