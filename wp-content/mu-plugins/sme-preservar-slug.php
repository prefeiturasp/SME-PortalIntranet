<?php
/**
 * Plugin Name: SME - Preservar slug na revisão
 * Description: Preserva o slug existente quando usuários sem permissão de publicação enviam alterações para revisão.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restaura somente o slug persistido, sem autorizar a criação de outro slug.
 *
 * O core limpa post_name antes deste filtro para usuários sem publish_post.
 * A prioridade 100 também permite executar após re_aprove (99) no tema.
 * wp_insert_post_data recebe e retorna dados com barras adicionadas.
 *
 * @see https://github.com/WordPress/gutenberg/issues/13857
 */
function sme_preservar_slug_na_revisao( $data, $postarr, $unsanitized_postarr, $update ) {

	if ( ! $update || empty( $postarr['ID'] ) || 'pending' !== $data['post_status'] ) {
		return $data;
	}

	if ( in_array( $data['post_type'], array( 'revision', 'attachment' ), true ) ) {
		return $data;
	}

	$post_id = (int) $postarr['ID'];
	if ( current_user_can( 'publish_post', $post_id ) ) {
		return $data;
	}

	$post_anterior = get_post( $post_id );
	if ( ! $post_anterior || '' === $post_anterior->post_name ) {
		return $data;
	}

	$data['post_name'] = wp_slash( $post_anterior->post_name );

	return $data;
}

add_filter( 'wp_insert_post_data', 'sme_preservar_slug_na_revisao', 100, 4 );
