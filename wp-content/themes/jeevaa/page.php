<?php get_header(); ?>
<main id="top" class="band shop">
 <div class="wrap">
  <?php while ( have_posts() ) : the_post(); ?>
   <h1 class="page-title"><?php the_title(); ?></h1>
   <div class="<?php echo ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() ) ) ? 'woo' : 'entry'; ?>"><?php the_content(); ?></div>
  <?php endwhile; ?>
 </div>
</main>
<?php get_footer(); ?>
