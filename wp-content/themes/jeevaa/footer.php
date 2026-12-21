<footer class="band">
 <div class="wrap">
  <div>
   <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/img/logo.png" alt="" width="44" height="37"><span><b>Jeevaa Process</b><small>Since 1975 · Hosur</small></span></a>
   <p>Printing, signage and branding for industry, business and institutions across South India.</p>
  </div>
  <div><h4>Company</h4><ul><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>#about">Our story</a></li><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>#capabilities">Capabilities</a></li><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>#industries">Industries</a></li><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>#process">How we work</a></li></ul></div>
  <div><h4>Products</h4><ul id="fcats"><?php jp_footer_cats(); ?></ul></div>
  <div><h4>Customer care</h4><ul><?php jp_help_links(); ?></ul></div>
  <div><h4>Contact</h4><ul><li><a href="https://wa.me/917010850889" target="_blank" rel="noopener">+91 70108 50889</a></li><li><a href="mailto:jeevaprocess@gmail.com">jeevaprocess@gmail.com</a></li><li>Tank Street and Sai Baba Nagar, Hosur 635109</li></ul></div>
 </div>
 <div class="legal"><span>© 1975–<?php echo esc_html( gmdate( 'Y' ) ); ?> Jeevaa Process. All rights reserved.</span><span class="credit"><a href="https://www.webappstudio.in" target="_blank" rel="noopener">Designed and developed by <img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/img/webapp-studio-white.svg" alt="Webapp Studio" width="114" height="24"></a></span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
