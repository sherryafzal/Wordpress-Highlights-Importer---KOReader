<?php
/**
 * About page content.
 *
 * @package KOReader_Highlights
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html lang="en">

            <div style="margin-top:20px;">
                
            
  
                <h3>INSTRUCTIONS / About Highlights Importer</h3>
                <p>This plugin allows you to import highlights and notes from your koreader or Kindle eReader's JSON Highlights File as a custom post in WordPress.</p>
                <p>1. Display imported KOReader highlights on a page by adding <code>[koreader_highlights]</code> to its content. By default, it shows the 10 most recently imported book posts. Set a limit with <code>[koreader_highlights limit="5"]</code>, or use <code>limit="-1"</code> to show all of them. To show one book post, use its WordPress post ID, for example <code>[koreader_highlights id="123"]</code>.</p>
                <p>2. COPY the KOREADER plugin into your KOREADER installation - in the plugins folder.</p>
                <p>3. Set Up a User in your Wordpress Installation and set up an Application Password.</p>
                <p>4. Put Both the username, and password into the file <b>'koreader_wordpress_import_credentials.json'</b>
                <p>5. Put this file in your Settings Directory in KOREADER.</p>
                <p></p>
                <p> NOTE: IF the import does not work and throws an error, try changing your permalinks to the plain format.</p>
                
                
                
                <p><b>Developed by Shaheryar Afzal.</b></p>
                <p>Some credit Goes to Copilot (MICROSOFT) for making my life a lot easier writing this code.</p>
            </div>
            <?php return;
            

             ?>