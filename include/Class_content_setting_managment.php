<?php 


class Class_content_setting_managment {
   
     public function otco_settings_init() {

        register_setting('otco_setting_group', 'otco_geminiApi', array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field'));
        register_setting('otco_setting_group', 'otco_searchengine_ID ', array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field'));
        register_setting('otco_setting_group', 'otco_search_google_api', array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field'));
        register_setting('otco_setting_group', 'otco_google_cx_id', array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field'));
        
     }
    
    public function otco_all_setting_fields(){ 
     ?>   
        <form method="post" action="options.php">   

            <?php settings_fields('otco_setting_group'); ?>
            <?php do_settings_sections('otco_setting_group'); ?>

          <table class="form-table">

            <tr> 
               <td><label> <?php esc_html_e('Gemini API','super-fast-blog-ai');?></label></td>   

                <td>
                    <input type="text" name="otco_geminiApi" value="<?php echo esc_attr(get_option('otco_geminiApi')); ?>" class="regular-text">
                    <p class="description"><?php esc_html_e('Enter your Gemini API key here.', 'super-fast-blog-ai'); ?></p>
                </td>

            </tr>

            <tr> 
               <td><label> <?php esc_html_e('Search engine ID','super-fast-blog-ai');?></label></td>   

                <td>
                    <input type="text" name="otco_searchengine_ID" value="<?php echo esc_attr(get_option('otco_searchengine_ID')); ?>" class="regular-text">
                    <p class="description"><?php esc_html_e('Enter your Search engine ID.', 'super-fast-blog-ai'); ?></p>
                    <?php //echo esc_html(get_option('otco_searchengine_ID')); ?>
                </td>

            </tr>

            <tr> 
               <td><label> <?php esc_html_e('Google Search API','super-fast-blog-ai');?></label></td>   

                <td>
                    <input type="text" name="otco_search_google_api" value="<?php echo esc_attr(get_option('otco_search_google_api')); ?>" class="regular-text">
                    <p class="description"><?php esc_html_e('Enter your Google API key here.', 'super-fast-blog-ai'); ?></p>
                </td>

            </tr>

            <tr> 
               <td><label> <?php esc_html_e('Google CX ID','super-fast-blog-ai');?></label></td>   

                <td>
                    <input type="text" name="otco_google_cx_id" value="<?php echo esc_attr(get_option('otco_google_cx_id')); ?>" class="regular-text">
                    <p class="description"><?php esc_html_e('Enter your Google CX ID.', 'super-fast-blog-ai'); ?></p>
                </td>

            </tr>

          </table>


         <?php
                submit_button(
                    'Save Changes',
                    'primary',
                    'submit',
                    true,
                    array(
                        'class' => 'setting_button'
                    )
                );
          ?>
        </form>    
    <?php           





    }

}
?>