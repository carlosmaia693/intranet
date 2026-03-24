<?php
/*
Plugin Name: BP - Adicionar usuário ao grupo (Interface Melhorada)
Description: Interface admin para listar usuários e grupos (com IDs) e adicionar usuários a grupos do BuddyPress manualmente.
Version: 1.1
Author: Você
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', function() {
    add_management_page(
        'BP: Adicionar ao Grupo',
        'BP: Adicionar ao Grupo',
        'manage_options',
        'bp-add-user-to-group',
        'bp_add_user_to_group_admin_page'
    );
});

function bp_add_user_to_group_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Acesso negado' );
    }

    // Carrega usuários (máx 200 por padrão). Ajuste se necessário.
    $users = get_users( array( 'number' => 200, 'orderby' => 'display_name' ) );

    // Carrega grupos do BuddyPress (se disponível)
    $groups = array();
    if ( function_exists( 'groups_get_groups' ) ) {
        // Algumas versões do BuddyPress retornam um array, outras retornam um objeto.
        // Ajustamos para suportar ambos e forçamos a exibição de grupos ocultos para admin.
        $args = array( 'per_page' => 200, 'page' => 1, 'show_hidden' => true );
        $groups_obj = groups_get_groups( $args );

        if ( is_array( $groups_obj ) && ! empty( $groups_obj['groups'] ) ) {
            $groups = $groups_obj['groups'];
        } elseif ( is_object( $groups_obj ) && ! empty( $groups_obj->groups ) ) {
            $groups = $groups_obj->groups;
        }
    }

    // Processa submissão
    if ( isset( $_POST['bp_add_submit'] ) && check_admin_referer( 'bp_add_user_to_group_action', 'bp_add_user_to_group_nonce' ) ) {

        $group_id = isset( $_POST['group_id'] ) ? intval( $_POST['group_id'] ) : 0;
        $user_ids = array();

        // Pode vir como array de checkboxes
        if ( isset( $_POST['user_ids'] ) && is_array( $_POST['user_ids'] ) ) {
            $user_ids = array_map( 'intval', $_POST['user_ids'] );
        }

        // Ou um campo de input com um único user id
        if ( isset( $_POST['user_id_single'] ) && ! empty( $_POST['user_id_single'] ) ) {
            $single = intval( $_POST['user_id_single'] );
            if ( $single > 0 ) {
                $user_ids[] = $single;
            }
        }

        $messages = array();

        if ( $group_id <= 0 ) {
            $messages[] = 'Group ID inválido.';
        } elseif ( empty( $user_ids ) ) {
            $messages[] = 'Nenhum usuário selecionado.';
        } else {
            if ( ! function_exists( 'groups_join_group' ) ) {
                $messages[] = 'BuddyPress não está disponível (função groups_join_group não encontrada).';
            } else {
                foreach ( $user_ids as $uid ) {
                    if ( groups_is_user_member( $uid, $group_id ) ) {
                        $messages[] = sprintf( 'Usuário %d já é membro do grupo %d.', $uid, $group_id );
                        continue;
                    }

                    $joined = groups_join_group( $group_id, $uid );
                    if ( $joined ) {
                        $messages[] = sprintf( 'Sucesso: usuário %d adicionado ao grupo %d.', $uid, $group_id );
                    } else {
                        $messages[] = sprintf( 'Falha ao adicionar usuário %d ao grupo %d.', $uid, $group_id );
                    }
                }
            }
        }

        // Exibe mensagens
        if ( ! empty( $messages ) ) {
            echo '<div class="notice notice-success"><p>' . implode( '<br>', array_map( 'esc_html', $messages ) ) . '</p></div>';
        }
    }

    // HTML da página
    ?>
    <div class="wrap">
        <h1>BuddyPress — Adicionar usuário a um grupo (Interface Melhorada)</h1>

        <p>Use a lista abaixo para localizar usuários (ID) e selecione o grupo. Você pode marcar múltiplos usuários ou informar um único ID manualmente.</p>

        <form method="post" action="">
            <?php wp_nonce_field( 'bp_add_user_to_group_action', 'bp_add_user_to_group_nonce' ); ?>

            <h2>1) Selecione o grupo</h2>
            <p>
                <label for="group_id">Group ID:</label>
                <select name="group_id" id="group_id">
                    <option value="">-- Selecione um grupo --</option>
                    <?php foreach ( $groups as $g ) : ?>
                        <option value="<?php echo intval( $g->id ); ?>"><?php echo esc_html( $g->name ); ?> (ID: <?php echo intval( $g->id ); ?>)</option>
                    <?php endforeach; ?>
                </select>
                <span style="margin-left:1em;">Ou informe manualmente o Group ID: <input type="number" name="group_id_manual" id="group_id_manual" style="width:120px;"></span>
            </p>

            <h2>2) Selecione usuários</h2>
            <p>Pesquisa rápida: <input type="text" id="bp_user_search" placeholder="Pesquisar por nome ou ID"></p>

            <table class="widefat striped" id="bp_user_table">
                <thead>
                    <tr>
                        <th width="40"><input type="checkbox" id="bp_check_all"></th>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Login</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $users as $u ) : ?>
                    <tr>
                        <td><input type="checkbox" name="user_ids[]" value="<?php echo intval( $u->ID ); ?>"></td>
                        <td class="bp_user_id"><?php echo intval( $u->ID ); ?></td>
                        <td class="bp_user_name"><?php echo esc_html( $u->display_name ); ?></td>
                        <td class="bp_user_login"><?php echo esc_html( $u->user_login ); ?></td>
                        <td class="bp_user_email"><?php echo esc_html( $u->user_email ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <p>Ou informe um único User ID manualmente: <input type="number" name="user_id_single" value="" style="width:120px;"></p>

            <p class="submit">
                <input type="submit" name="bp_add_submit" id="submit" class="button button-primary" value="Adicionar selecionados ao grupo">
            </p>
        </form>

        <script>
        (function(){
            // filtro simples no client-side
            var input = document.getElementById('bp_user_search');
            var table = document.getElementById('bp_user_table');
            var rows = table.tBodies[0].rows;

            input.addEventListener('input', function(){
                var q = this.value.toLowerCase();
                for (var i=0;i<rows.length;i++){
                    var id = rows[i].querySelector('.bp_user_id').textContent.toLowerCase();
                    var name = rows[i].querySelector('.bp_user_name').textContent.toLowerCase();
                    var login = rows[i].querySelector('.bp_user_login').textContent.toLowerCase();
                    if ( id.indexOf(q) !== -1 || name.indexOf(q) !== -1 || login.indexOf(q) !== -1 ) {
                        rows[i].style.display = '';
                    } else {
                        rows[i].style.display = 'none';
                    }
                }
            });

            // selecionar todos
            var checkAll = document.getElementById('bp_check_all');
            checkAll.addEventListener('change', function(){
                var checked = this.checked;
                var inputs = table.querySelectorAll('tbody input[type="checkbox"]');
                for (var i=0;i<inputs.length;i++) inputs[i].checked = checked;
            });

            // se o usuário informar group_id_manual, copia para select antes do submit
            var form = document.querySelector('form');
            form.addEventListener('submit', function(e){
                var manual = document.getElementById('group_id_manual').value;
                if ( manual !== '' ) {
                    // cria input hidden com o manual (tem prioridade)
                    var existing = document.getElementById('group_id_manual_hidden');
                    if ( existing ) existing.value = manual;
                    else {
                        var h = document.createElement('input');
                        h.type = 'hidden'; h.name = 'group_id'; h.id = 'group_id_manual_hidden'; h.value = manual;
                        form.appendChild(h);
                    }
                } else {
                    // se não, garante que o select está sendo enviado
                    var sel = document.getElementById('group_id');
                    var h = document.getElementById('group_id_manual_hidden');
                    if ( !sel.value && h ) {
                        // nada selecionado
                    }
                }
            });

        })();
        </script>

    </div>
    <?php
}

