<?php
/**
 * फुटर
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
</main>
<?php echo nova_ad( 'footer_top', 'nv-wrap nv-ad--foot' ); // phpcs:ignore ?>
<footer class="nv-foot">
	<div class="nv-wrap">
		<div class="nv-foot__top">
			<div class="nv-foot__brand">
				<?php
				$nova_fl = nova_opt( 'logo_dark' ) ? nova_opt( 'logo_dark' ) : '';
				if ( $nova_fl ) {
					echo '<a class="nv-foot__logo" href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $nova_fl ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" loading="lazy"></a>';
				} else {
					echo '<a class="nv-foot__logo" href="' . esc_url( home_url( '/' ) ) . '"><span class="nv-wordmark">' . esc_html( get_bloginfo( 'name' ) ) . '<i></i></span></a>';
				}
				if ( nova_opt( 'footer_about' ) ) {
					echo '<p class="nv-foot__about">' . esc_html( nova_opt( 'footer_about' ) ) . '</p>';
				}
				echo nova_social_links( 'nv-social nv-social--foot', 18 ); // phpcs:ignore
				if ( nova_opt( 'app_android' ) || nova_opt( 'app_ios' ) ) {
					echo '<div class="nv-apps">';
					if ( nova_opt( 'app_android' ) ) { echo '<a href="' . esc_url( nova_opt( 'app_android' ) ) . '" target="_blank" rel="noopener"><small>प्राप्त गर्नुहोस्</small><b>Google Play</b></a>'; }
					if ( nova_opt( 'app_ios' ) ) { echo '<a href="' . esc_url( nova_opt( 'app_ios' ) ) . '" target="_blank" rel="noopener"><small>डाउनलोड</small><b>App Store</b></a>'; }
					echo '</div>';
				}
				?>
			</div>
			<?php if ( nova_opt( 'footer_newsletter' ) ) : ?>
			<div class="nv-foot__nl">
				<span class="nv-ai-badge"><?php echo nova_icon( 'spark', 13 ); // phpcs:ignore ?>बिहानको ब्रिफिङ</span>
				<h2>हरेक बिहान मुख्य समाचार इमेलमा</h2>
				<?php echo nova_newsletter_form( 'nv-nl--foot' ); // phpcs:ignore ?>
			</div>
			<?php endif; ?>
		</div>
		<?php if ( is_active_sidebar( 'footer-extra' ) ) : ?>
			<div class="nv-foot__extra"><?php dynamic_sidebar( 'footer-extra' ); ?></div>
		<?php endif; ?>
		<div class="nv-foot__cols">
			<?php
			foreach ( array( 'footer_1', 'footer_2', 'footer_3' ) as $nova_loc ) {
				if ( ! has_nav_menu( $nova_loc ) ) { continue; }
				echo '<div class="nv-foot__col"><h3>' . esc_html( wp_get_nav_menu_name( $nova_loc ) ) . '</h3>';
				wp_nav_menu( array( 'theme_location' => $nova_loc, 'container' => false, 'depth' => 1, 'fallback_cb' => false ) );
				echo '</div>';
			}
			$nova_org = array(
				'reg_no'          => 'सूचना विभाग दर्ता नं.',
				'press_no'        => 'प्रेस काउन्सिल सूचीकरण नं.',
				'chairman'        => 'अध्यक्ष',
				'md'              => 'प्रबन्ध निर्देशक',
				'editor_in_chief' => 'प्रधान सम्पादक',
				'editor'          => 'सम्पादक',
			);
			$nova_rows = '';
			foreach ( $nova_org as $nova_k => $nova_l ) {
				if ( nova_opt( $nova_k ) ) { $nova_rows .= '<li><span>' . esc_html( $nova_l ) . '</span><b>' . esc_html( nova_opt( $nova_k ) ) . '</b></li>'; }
			}
			$nova_contact = '';
			if ( nova_opt( 'footer_address' ) ) { $nova_contact .= '<li>' . nova_icon( 'pin', 15 ) . esc_html( nova_opt( 'footer_address' ) ) . '</li>'; }
			if ( nova_opt( 'footer_phone' ) ) { $nova_contact .= '<li>' . nova_icon( 'phone', 15 ) . '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', nova_opt( 'footer_phone' ) ) ) . '">' . esc_html( nova_opt( 'footer_phone' ) ) . '</a></li>'; }
			if ( nova_opt( 'footer_email' ) ) { $nova_contact .= '<li>' . nova_icon( 'mail', 15 ) . '<a href="mailto:' . esc_attr( antispambot( nova_opt( 'footer_email' ) ) ) . '">' . esc_html( antispambot( nova_opt( 'footer_email' ) ) ) . '</a></li>'; }
			if ( $nova_rows || $nova_contact ) {
				echo '<div class="nv-foot__col nv-foot__org"><h3>संस्था</h3>';
				if ( $nova_rows ) { echo '<ul class="nv-org">' . $nova_rows . '</ul>'; } // phpcs:ignore
				if ( $nova_contact ) { echo '<ul class="nv-contact">' . $nova_contact . '</ul>'; } // phpcs:ignore
				echo '</div>';
			}
			?>
		</div>
		<div class="nv-foot__bottom">
			<p><?php echo esc_html( str_replace( array( '{year}', '{site}' ), array( nova_digits( wp_date( 'Y' ) ), get_bloginfo( 'name' ) ), nova_opt( 'footer_copy' ) ) ); ?></p>
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu( array( 'theme_location' => 'footer', 'container' => 'nav', 'container_class' => 'nv-foot__menu', 'container_aria_label' => 'फुटर मेनु', 'depth' => 1, 'fallback_cb' => false ) );
			}
			if ( 'custom' === bdn_identity('credit') ) {
				echo '<p class="nv-credit">डिजाइन · '.bdn_identity_credit().'</p>';
			} elseif ( 'hide' !== bdn_identity('credit') && nova_opt( 'footer_credit' ) ) {
				echo '<p class="nv-credit">डिजाइन: <a href="https://bestdesignnepal.com" target="_blank" rel="noopener">BDN Theme</a></p>';
			}
			?>
		</div>
	</div>
</footer>
<button type="button" class="nv-totop" data-totop aria-label="माथि जानुहोस्" hidden><?php echo nova_icon( 'up', 20 ); // phpcs:ignore ?></button>
<div class="nv-toast" data-toast role="status" aria-live="polite" hidden></div>
<?php
echo nova_ad( 'mobile_sticky', 'nv-ad--sticky' ); // phpcs:ignore
nova_bottom_bar();
nova_drawer();
nova_search_palette();
nova_brief_modal();
wp_footer();
?>
</body>
</html>
