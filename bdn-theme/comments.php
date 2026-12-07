<?php
/**
 * प्रतिक्रिया
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( post_password_required() ) { return; }
?>
<section id="comments" class="nv-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="nv-comments__t"><?php echo esc_html( nova_digits( get_comments_number() ) ); ?> प्रतिक्रिया</h2>
		<ol class="nv-clist">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 44, 'callback' => 'nova_comment' ) ); ?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
	<?php
	comment_form( array(
		'title_reply'          => 'तपाईंको प्रतिक्रिया',
		'title_reply_to'       => '%s लाई जवाफ',
		'label_submit'         => 'पठाउनुहोस्',
		'comment_notes_before' => '<p class="nv-muted">इमेल सार्वजनिक हुँदैन। शिष्ट भाषा प्रयोग गर्नुहोस्।</p>',
		'class_submit'         => 'nv-btn',
		'comment_field'        => '<p class="comment-form-comment"><label for="comment">प्रतिक्रिया</label><textarea id="comment" name="comment" rows="5" maxlength="65525" required></textarea></p>',
		'fields'               => array(
			'author'  => '<p class="comment-form-author"><label for="author">नाम *</label><input id="author" name="author" type="text" autocomplete="name" required></p>',
			'email'   => '<p class="comment-form-email"><label for="email">इमेल * <small>(सार्वजनिक हुँदैन)</small></label><input id="email" name="email" type="email" autocomplete="email" required></p>',
			'cookies' => '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"><label for="wp-comment-cookies-consent">अर्को पटकका लागि मेरो नाम र इमेल यो ब्राउजरमा सम्झनुहोस्।</label></p>',
		),
	) );
	?>
</section>
