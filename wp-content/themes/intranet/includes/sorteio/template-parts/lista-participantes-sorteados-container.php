<?php
extract( $args );

$requer_confirmacao = get_field( 'confirm_presen', get_the_ID() );
$exibe_resultado_pagina = $exibe_resultado ?? '';
?>

<div class="accordion-sorteio" id="lista-participantes-sorteados" data-post="<?php echo esc_html( get_the_ID() ); ?>">

    <?php
    $i = 10;
    $premio = '';
    foreach ( $datas as $item ) :

        if ($tipo_evento == 'premio') {
            $label_collapse = 'Sorteados do prêmio: ' . $item['premio'];
            $premio = $item['premio'];
        } elseif ( $tipo_evento == 'periodo' ) {

            $info_periodo_evento = get_field( 'evento_periodo', $post_id );
            $data_sorteio_raw = $info_periodo_evento['data_sorteio'] ?? null;

            if (!empty($data_sorteio_raw)) {
                $data_sorteio = DateTime::createFromFormat('d/m/Y', trim($data_sorteio_raw));
            }

            // fallback: se não criou o objeto (campo vazio ou inválido)
            if (empty($data_sorteio) || $data_sorteio === false) {
                $data_sorteio = new DateTime(); // data atual
            }
            
            $data_sorteio->setTime(0, 0, 0);
            $data_acord = $data_sorteio->format( 'dmYHi' );
            $item['data'] = $data_sorteio->format( 'Y-m-d H:i:s' );
            $label_collapse = "Sorteados do Período: <strong>{$info_periodo_evento['descricao']}</strong>";

        } else {
            $label_collapse = date( 'd/m/Y H\hi', strtotime( $item['data'] ) );
            $label_collapse = 'Sorteados para a <strong>sessão de ' . str_replace( 'h00', 'h', $label_collapse ) . '</strong>';
            $data_acord = date( 'dmYHi', strtotime( $item['data'] ) );
        }
        
        $current_user = wp_get_current_user();

        // ID do usuário
        $user_id = $current_user->ID;        
        $display_name = $current_user->display_name;
        $responsavel = "{$display_name} (ID: {$user_id})";

        ?>
        <div class="accordion-card">
            <div class="card-title p-2" id="cabecalho-sorteados-<?php echo esc_html( $data_acord ) . $i; ?>">
                <div class="mb-0">
                    <div
                        class="accordion-toggle d-flex justify-content-between align-items-center <?= $i === 1 ? '' : 'collapsed' ?>"
                        data-toggle="collapse"
                        data-target="#lista-sorteados-<?php echo esc_html( $data_acord ) . $i; ?>"
                        aria-expanded="<?= $i === 1 ? 'true' : 'false' ?>"
                        aria-controls="collapse-<?php echo esc_html( $data_acord ) ?>"
                    >
                        <span class="text-white">
                            <?= $label_collapse; ?></strong>
                            <?php
                            if ( $requer_confirmacao ) :
                                $info_confirmacoes = get_confirmacoes_sorteio( get_the_ID(), $tipo_evento, $item['data'] );

                                if ( $info_confirmacoes->total_sorteados > 0 && $info_confirmacoes->enviadas > 0 ) :
                                    $texto_confirmacoes = _n( 'confirmação pendente', 'confirmações pendentes', $info_confirmacoes->pendentes );
                                    ?>
                                    <em><?php echo esc_html( "({$info_confirmacoes->pendentes} {$texto_confirmacoes})" ); ?></em>
                                    <?php
                                endif;

                            endif; ?>
                        </span>
                        <span class="accordion-icon dashicons dashicons-controls-play ml-2"></span>
                    </div>
                </div>
            </div>

            <div id="lista-sorteados-<?php echo esc_html( $data_acord ) . $i; ?>"
                 class="collapse <?= $i === 1 ? 'show' : '' ?>"
                 aria-labelledby="cabecalho-sorteados-<?php echo esc_html( $data_acord ) . $i; ?>"
                 data-parent="#lista-participantes-sorteados">
                <div class="card-body">
                    <?php monta_lista_sorteados_por_data( $post_id, $item['data'], $unica, $sancao, $participante, $responsavel, $premio ); ?>
                </div>
            </div>
        </div>
        <?php
        $i++;
    endforeach;
    ?>

    <div class="row mt-4 d-flex justify-content-center align-items-center">
        <div class="col-35 divulgacao">
            <font class="status">DIVULGAR RESULTADO NA PÁGINA:</font>
        </div>
        <div class="col divulgacao">
            <input
                class="toggle-checkbox"
                name="divulgar-resultado"
                <?php echo esc_html( $exibe_resultado_pagina ); ?>
                id="divulgar-resultado"
                data-onstyle="success"
                type="checkbox"
                data-toggle="toggle"
                data-on="SIM"
                data-off="NÃO"
                data-style="ios"
                data-size="xs"
            >
            <span id="divulgar-resultado-gif" class="spinner"></span>
        </div>
    </div>

</div>