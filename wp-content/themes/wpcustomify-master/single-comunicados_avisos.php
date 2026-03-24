<?php
/**
 * Template single para o post type comunicados_avisos
 * Baseado no layout do Customify
 * Exibe apenas título e conteúdo do comunicado
 */

get_header(); ?>

<div id="site-content" class="site-content">
    <div class="customify-container">
        <div class="customify-grid">

            <!-- Conteúdo principal -->
            <main id="main" class="content-area customify-col-9_sm-12-last_sm-first">
                <div class="content-inner">

                    <?php while ( have_posts() ) : the_post(); ?>
                        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

                            <div class="entry-content">

                                <!-- Botões UAGB: Novo e Editar -->
                                <div class="wp-block-uagb-buttons uagb-buttons__outer-wrap">
                                    <div class="uagb-buttons__wrap">
                                        <div class="wp-block-uagb-buttons-child wp-block-button">
                                            <div class="uagb-button__wrapper">
                                                <a class="wp-block-button__link" href="<?php echo esc_url( site_url('/novo-comunicado/') ); ?>" role="button">
                                                    Novo Comunicado
                                                </a>
                                            </div>
                                        </div>
                                        <div class="wp-block-uagb-buttons-child wp-block-button">
                                            <div class="uagb-button__wrapper">
                                                <a class="wp-block-button__link" href="#" role="button">
                                                    Editar Comunicado
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Post completo -->
                                <div id="comunicado-detalhe" class="visivel">
                                    <button id="voltar-grid" class="btn-ler-mais">← Voltar</button>
                                    <h2 id="comunicado-titulo"><?php the_title(); ?></h2>
                                    <div id="comunicado-conteudo">
                                        <?php the_content(); ?>
                                    </div>
                                </div>

                            </div><!-- .entry-content -->

                        </article><!-- #post-ID -->
                    <?php endwhile; ?>

                </div><!-- .content-inner -->
            </main><!-- #main -->

            <!-- Sidebar -->
            <aside id="sidebar-primary" class="sidebar-primary customify-col-3_sm-12">
                <div class="sidebar-primary-inner sidebar-inner widget-area">
                    <?php get_sidebar(); ?>
                </div>
            </aside><!-- #sidebar-primary -->

        </div><!-- .customify-grid -->
    </div><!-- .customify-container -->
</div><!-- #site-content -->

<?php get_footer(); ?>
