<?php get_header(); ?>
<main id="top" class="band shop">
 <div class="wrap entry">
  <?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
   <article><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article>
  <?php endwhile; the_posts_pagination(); else : ?>
   <h1 class="page-title">Page not found</h1><p>Try the <a href="<?php echo esc_url( home_url( '/' ) ); ?>">home page</a> or our <a href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>">shop</a>.</p>
  <?php endif; ?>
 </div>
</main>
<?php get_footer(); ?>
