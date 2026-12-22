<?php
extract( $args );

$requer_confirmacao = get_field( 'confirm_presen', get_the_ID() );
?>

<div class="accordion-sorteio" id="lista-participantes-sorteados" data-post="<?php echo esc_html( get_the_ID() ); ?>">

    <?php
    $i = 10;
    $premio = '';
    foreach ( $datas as $item ) :

        if ($tipo_evento == 'premio') {

            $qtds = retorna_quantidades_disponiveis( $post_id, $item['data'], true );
            $label_collapse = 'Total de Inscritos para o Prêmio: ' . $item['premio'] . ' - <span class="total-inscritos">' . $qtds['inscritos'] . _n( ' inscrito', ' inscritos', (int) $qtds['inscritos'] ) . '</span> - <span class="total-disponiveis">' . $qtds['disponiveis'] . _n( ' disponível', ' disponíveis', (int) $qtds['disponiveis'] ) . '</span>';
            $premio = $item['premio'];
            $data_acord = date( 'Y-m-d-H-i-s', strtotime( $item['data'] ) );

        } elseif ( $tipo_evento == 'periodo' ) {
            
            $qtds = retorna_quantidades_disponiveis( $post_id, $item['data'], false );
            $info_periodo_evento = get_field( 'evento_periodo', $post_id );
            $label_collapse = "Total de Inscritos para o Período: <strong>{$info_periodo_evento['descricao']}</strong>" . ' - <span class="total-inscritos">' . $qtds['inscritos'] . _n( ' inscrito', ' inscritos', (int) $qtds['inscritos'] ) . '</span> - <span class="total-disponiveis">' . $qtds['disponiveis'] . _n( ' disponível', ' disponíveis', (int) $qtds['disponiveis'] ) . '</span>';

            if ( $info_periodo_evento && !empty( $info_periodo_evento['encerramento_inscricoes'] ) ) {
            
                $data_sorteio = DateTime::createFromFormat( 'Y-m-d',  $info_periodo_evento['encerramento_inscricoes'] );
                $data_sorteio->setTime(0, 0, 0);
                $data_acord = $data_sorteio->format( 'Y-m-d-H-i-s' );
                $item['data'] = $data_sorteio->format( 'Y-m-d H:i:s' );
            }
            

        } else {
            $qtds = retorna_quantidades_disponiveis( $post_id, $item['data'], true );
            $label_collapse = date( 'd/m/Y H\hi', strtotime( $item['data'] ) );
            $label_collapse = 'Total de Inscritos para o <strong>evento do dia ' . str_replace( 'h00', 'h', $label_collapse ) . '</strong>' . ' - <span class="total-inscritos">' . $qtds['inscritos'] . _n( ' inscrito', ' inscritos', (int) $qtds['inscritos'] ) . '</span> - <span class="total-disponiveis">' . $qtds['disponiveis'] . _n( ' disponível', ' disponíveis', (int) $qtds['disponiveis'] ) . '</span>';
            $data_acord = date( 'Y-m-d-H-i-s', strtotime( $item['data'] ) );
            

        }        
        
        $current_user = wp_get_current_user();

        // ID do usuário
        $user_id = $current_user->ID;        
        $display_name = $current_user->display_name;
        $responsavel = "{$display_name} (ID: {$user_id})";

        ?>
        <div class="accordion-card">
            <div class="card-title p-2" id="cabecalho-sorteados-<?php echo esc_html( $data_acord ); ?>" data-inscritos="<?php echo esc_html( $qtds['inscritos'] ); ?>">
                <div class="mb-0">
                    <div
                        class="accordion-toggle d-flex justify-content-between align-items-center <?= $i === 1 ? '' : 'collapsed' ?>"
                        data-toggle="collapse"
                        data-target="#lista-sorteados-<?php echo esc_html( $data_acord ); ?>"
                        aria-expanded="<?= $i === 1 ? 'true' : 'false' ?>"
                        aria-controls="collapse-<?php echo esc_html( $data_acord ) ?>"
                    >
                        <span class="text-white">
                            <?= $label_collapse; ?></strong>

                            <?php
                            if ( $requer_confirmacao ) :

                                $info_confirmacoes = get_confirmacoes_cortesia( get_the_ID(), $tipo_evento, $item['data'] );

                                if ( $info_confirmacoes->enviadas > 0 ) :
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

            <div id="lista-sorteados-<?php echo esc_html( $data_acord ); ?>"
                 class="collapse <?= $i === 1 ? 'show' : '' ?>"
                 aria-labelledby="cabecalho-sorteados-<?php echo esc_html( $data_acord ); ?>"
                 data-parent="#lista-participantes-sorteados">
                <div class="card-body">                    
                    <?php retorna_lista_cortesias_html( $post_id, $item['data'], $unica, $sancao, $participante, $responsavel, $premio ); ?>
                </div>
            </div>
        </div>
        <?php
        $i++;
    endforeach;
    ?>

</div>

<?php
function retorna_lista_cortesias_html($post_id, $data, $unica = false, $sancao = false, $participante = '', $responsavel = '', $premio = '') {//** OK */

	global $wpdb;
	$agora = new \DateTime('now', new DateTimeZone('America/Sao_Paulo'));
	$requerConfirmacao = get_post_meta($post_id, 'confirm_presen', true);
	$escondePresenca = '';
	$tipo_evento = get_field('tipo_evento', $post_id);
	
    $tabela_inscri = 'int_cortesias_inscricoes';
    $tabela_acf    = 'int_cortesias_acf_datas';

	if($unica){
		$sql = $wpdb->prepare(
            "
            SELECT i.*
            FROM {$tabela_inscri} AS i
            INNER JOIN {$tabela_acf} AS a
                ON a.id = i.acf_id
            WHERE i.post_id = %d
            ORDER BY i.data_inscricao ASC
            ",
            $post_id
        );

        $resultados = $wpdb->get_results($sql, ARRAY_A);
	} else {
		
        $sql = $wpdb->prepare(
            "
            SELECT i.*
            FROM {$tabela_inscri} AS i
            INNER JOIN {$tabela_acf} AS a
                ON a.id = i.acf_id
            WHERE i.post_id = %d
            AND a.data_evento = %s
            ORDER BY i.data_inscricao ASC
            ",
            $post_id,
            $data
        );

        $resultados = $wpdb->get_results($sql, ARRAY_A);

		
	}

    if (empty($resultados)) {
		if($sancao){
			echo '<div class="conteudo-lista" data-data="'.$data.'"><p>Nenhum participante sancionado até o momento</p></div>';
		} else {
			echo '<div class="conteudo-lista" data-data="'.$data.'"><p>Nenhum participante inscrito até o momento</p></div>';
		}
    }

	$i = 1;
	$localInscri = '';
	$itens = '';

	$arrTodosConfirmados = [];

	$qtdIngressoSorteio = get_post_meta(get_the_id(), 'qtd_sorteada', true);

	in_array(false, $arrTodosConfirmados) ? $confirmaTodos = '' : $confirmaTodos = 'checked';
	
	$dataConf = str_replace(' ', '-', $data);
	$dataConf = str_replace(':', '-', $dataConf);
		
	if($tipo_evento == 'premio'){
        $qtds = retorna_quantidades_disponiveis( $post_id, $data, true );
	} else {		
        $qtds = retorna_quantidades_disponiveis( $post_id, $data, true );
	}

    if($tipo_evento == 'periodo'){
        $qtds = retorna_quantidades_disponiveis( $post_id, $data, false );
    }

    $icones = [
        1 => 'icon-telefone.svg',
        2 => 'icon-email.svg',
        3 => 'icon-whatsapp.svg'
    ];
	
    if(!empty($resultados)):
    ?>
        <div class="conteudo-lista" data-data="<?= esc_attr($data); ?>" data-tipo="<?= $premio; ?>">
            <div class="row">                
                <div class="col-lg-6 float-lg-left d-flex justify-content-center align-items-center">
                    <i class="fa fa-user-circle fa-2x" aria-hidden="true"></i>
                    <?php exibir_seletor_responsavel_entrega_sessao( $post_id, $data ); ?>
                </div>

                <div class="row fixar-btn col-lg-6 ml-lg-auto mr-lg-0 px-0 justify-content-center align-items-center">
                    <div class="col accordion-buttons">
                        <div class="text-right">
                            <button data-data="<?= esc_attr($data); ?>" class="btn btn-notificar-sorteados mb-1 mb-md-0" disabled>
                                <i class="fa fa-envelope" aria-hidden="true"></i> Confirmar Presença 
                            </button>
                            <button data-data="<?= esc_attr($data); ?>" class="btn btn-enviar-instrucoes" data-toggle="modal" data-target="#modal_<?= esc_attr($dataConf); ?>" data-postid="<?= $post_id; ?>" data-responsavel="<?= $responsavel; ?>">
                                <i class="fa fa-envelope-open" aria-hidden="true"></i> Enviar Instruções 
                            </button>
                            <div class="text-secondary mt-2 count-selecionados d-none"><strong>0 Selecionados</strong></div>
                        </div>

                        <div class="modal fade" id="modal_<?= esc_attr($dataConf); ?>" data-data="<?= esc_attr($dataConf); ?>" tabindex="-1" role="dialog" aria-labelledby="modal_<?= esc_attr($dataConf); ?>_label" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exampleModalLabel">Enviar instruções sobre os ingressos</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">

                                    <div class="mb-3">
                                        <div class="d-flex align-items-center">
                                            <input
                                                type="checkbox"
                                                name="responsavel-entrega"
                                                value="1"
                                                id="check-responsavel-entrega-<?= $post_id; ?>-<?= esc_attr($dataConf); ?>"
                                                class="my-0"
                                                disabled
                                            >
                                            <label for="check-responsavel-entrega-<?= $post_id; ?>-<?= esc_attr($dataConf); ?>" class="my-0 ml-2 text-muted">
                                                <strong><i class="fa fa-picture-o" aria-hidden="true"></i> Incluir foto do responsável</strong>
                                                <i
                                                    class="fa fa-info-circle text-primary"
                                                    aria-hidden="true"
                                                    data-toggle="tooltip"
                                                    data-placement="top"
                                                    title="Ao marcar esta opção, a foto do responsável pela entrega será incluída nas instruções enviadas por e-mail aos participantes."
                                                    >
                                                </i>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="editorEmail" data-name="conteudo_email" id="<?= $linha['id']; ?>"></div>
    
                                    <div class="form-group mt-2">
                                        <label for="anexo_<?= esc_attr($dataConf); ?>">Anexar documento (PDF, DOC, etc.)</label>
                                        <input type="file" class="form-control-file input-anexo" 
                                            id="anexo_<?= esc_attr($dataConf); ?>" 
                                            name="anexo">
                                    </div>

                                    <div class="opcoes-envio <?php echo esc_html( !$requerConfirmacao ? 'd-none' : '' ); ?>" id="requer_confirmacao">
                                        <strong>Escolha como deseja realizar o envio das instruções:</strong>
                                        
                                        <div class="custom-control custom-radio radio-todos-confirmados mt-2">
                                            <input type="radio" id="<?= esc_attr($dataConf); ?>_rc_1" name="opcao_envio" value="todos_confirmados" class="custom-control-input">
                                            <label class="custom-control-label" for="<?= esc_attr($dataConf); ?>_rc_1">
                                                <strong>Enviar a todos com presença confirmada</strong>
                                                <p>(Serão enviadas instruções para todos os participantes com presença confirmada que ainda não receberam o e-mail de instruções.)</p>
                                            </label>
                                        </div>

                                        <div class="custom-control custom-radio radio-selecionados">
                                            <input type="radio" id="<?= esc_attr($dataConf); ?>_rc_2" name="opcao_envio" value="selecionados" class="custom-control-input">
                                            <label class="custom-control-label" for="<?= esc_attr($dataConf); ?>_rc_2">
                                                <strong>Enviar somente aos participantes selecionados</strong>
                                                <p>(Serão enviadas instruções a todos os participantes selecionados, independentemente da confirmação de presença e de já terem recebido o e-mail de instruções anteriormente.)</p>
                                            </label>
                                        </div>

                                        <div class="custom-control custom-radio radio-geral">
                                            <input type="radio" id="<?= esc_attr($dataConf); ?>_rc_3" name="opcao_envio" value="geral" class="custom-control-input">
                                            <label class="custom-control-label" for="<?= esc_attr($dataConf); ?>_rc_3">
                                                <strong>Reenviar instruções a todos os participantes</strong>
                                                <p>(Serão enviadas instruções para todos os participantes, inclusive para aqueles que já receberam o e-mail anteriormente, independentemente de terem confirmado presença.)</p>
                                            </label>
                                        </div>

                                    </div>

                                    <div class="opcoes-envio <?php echo esc_html( $requerConfirmacao ? 'd-none' : '' ); ?>" id="nao_requer_confirmacao">
                                        <strong>Escolha como deseja realizar o envio das instruções:</strong>
                                        
                                        <div class="custom-control custom-radio radio-todos-confirmados mt-2">
                                            <input type="radio" id="_nrc_1" name="opcao_envio" value="nao_notificados" class="custom-control-input">
                                            <label class="custom-control-label" for="_nrc_1">
                                                <strong>Enviar a todos os participantes</strong>
                                                <p>(Serão enviadas instruções para todos os participantes que ainda não receberam o e-mail de instruções.)</p>
                                            </label>
                                        </div>

                                        <div class="custom-control custom-radio radio-selecionados">
                                            <input type="radio" id="_nrc_2" name="opcao_envio" value="selecionados" class="custom-control-input">
                                            <label class="custom-control-label" for="_nrc_2">
                                                <strong>Enviar somente aos participantes selecionados</strong>
                                                <p>(Serão enviadas instruções a todos os participantes selecionados, independentemente de já terem recebido o e-mail de instruções anteriormente.)</p>
                                            </label>
                                        </div>

                                        <div class="custom-control custom-radio radio-geral">
                                            <input type="radio" id="_nrc_3" name="opcao_envio" value="geral" class="custom-control-input">
                                            <label class="custom-control-label" for="_nrc_3">
                                                <strong>Reenviar instruções a todos os participantes</strong>
                                                <p>(Serão enviadas instruções para todos os participantes, inclusive para aqueles que já receberam o e-mail anteriormente.)</p>
                                            </label>
                                        </div>

                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                    <button type="button" class="btn btn-primary btn-enviar">Enviar</button>
                                </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="row"><div class="col">&nbsp;</div></div>
            <div class="row">
                <div class="col-3">
                    <p><span class="status">TOTAL DE CORTESIAS:</span> <strong><?= $qtds['total'] ;?></strong> </p>
                </div>
                <div class="col-3">
                    <p><span class="status">TOTAL DE SOLICITADOS:</span> <strong><span class="total-solicitados"><?= $qtds['total'] - $qtds['disponiveis'];?></span></strong></p>
                </div>
                <div class="col-3">
                    <p><span class="status">TOTAL DE REMANESCENTES:</span> <strong><span class="total-remanecentes"><?= $qtds['disponiveis'] ;?></span></strong></p>
                </div>
            </div>
            <div class="row"><div class="col">
                <p class="legenda-tabela">
                    <strong class="d-block mb-1">Contatado por:</strong>
                    <img src="<?= get_template_directory_uri(); ?>/img/icon-telefone.svg" alt="icone Telefone" class="mr-1"> Telefone
                    <img src="<?= get_template_directory_uri(); ?>/img/icon-email.svg" alt="icone Email" class="mr-1 ml-3"> E-mail
                    <img src="<?= get_template_directory_uri(); ?>/img/icon-whatsapp.svg" alt="icone Whatsapp" class="mr-1 ml-3"> WhatsApp
                </p>
            </div></div>
            <div id="sorteados_data_<?= esc_attr($dataConf); ?>">
                <div class="table-responsive">
                    <table class="table tabela-lista-sorteados">
                        <thead>
                        <tr>
                            <th style="width: 1%;"><input type="checkbox" class="check-sorteados check-all" name="marcar-todos"></th>
                            <th style="width:25%">Nome Completo</th>
                            <th>Telefones</th>
                            <th>E-mails</th>
                            <th>CPF</th>
                            <th>DRE/SME - UE/Setor</th>
                            <th>Opções</th>
                        </tr>
                        </thead>
                        <tbody>
                            
                            <?php
                                foreach ($resultados as $linha) :
                                    $id = $linha['id'];
                                    $contato = esc_html($linha['fez_contato']);
                                    $contato == '1' ? $contato = 'checked': $contato = '';
                                    $confirmacaoPresenca = esc_html($linha['confirmou_presenca']);
                                    $enviouEmailInstrucoes = esc_html($linha['enviou_email_instrucoes']);
                                    $prazo_confirmacao = esc_html($linha['prazo_confirmacao']);
                                    $data_validar = new DateTime($prazo_confirmacao, new DateTimeZone('America/Sao_Paulo'));
                                    $qtd_cortesias = $linha['qtd'];
                                    
                                    if(!$requerConfirmacao){
                                        $escondePresenca = 'd-none';
                                    }

                                    if($confirmacaoPresenca == '1'){
                                        $confPresenca = '<span class="dest-azul">SIM</span>';
                                    } elseif($confirmacaoPresenca == '2'){
                                        $confPresenca = '<span class="dest-azul">NÃO, CANCELOU</span>';
                                    } else {			
                                        if($agora > $data_validar){
                                            $confPresenca = '<span class="dest-vermelho">PRAZO EXPIRADO</span>';
                                        } else {
                                            $confPresenca = '<span class="dest-azul">AINDA NÃO RESPONDEU</span>';
                                        }
                                    }

                                    if ( isset( $linha['prazo_confirmacao'] ) && !is_null( $linha['prazo_confirmacao'] ) ) {

                                        $data_formatada = date( 'd/m/Y', strtotime( $linha['prazo_confirmacao'] ) );
                                        $hora_formatada = obter_hora_formatada( $linha['prazo_confirmacao'] );

                                        $prazo_confirmacao = "<br><font class='status'>EXPIRAÇÃO:</font> 
                                        <span class='valor-status'>{$data_formatada} - {$hora_formatada}</span>";
                                    }


                                    $enviouEmailInstrucoes == '1' ? $enviouEmailInstrucoes = '<span class="dest-azul">ENVIADO</span>': $enviouEmailInstrucoes = 'NÃO ENVIADO';

                                    $localInscri = '';
                                    $tag = '';
                                    $user_id = (int) ( $linha['user_id'] ?? 0 );

                                    if ( $user_id > 0 ) {
                                        $tipo = (int) get_user_meta( $user_id, 'parceira', true );
                                        if ($tipo === 1) {
                                            $localInscri = 'INTRANET - UE PARCEIRA';
                                            $tag = 'badge badge-success';
                                        } else {
                                            $localInscri = 'INTRANET - SERVIDOR';
                                            $tag = 'badge badge-primary';
                                        }
                                    } else { // Programa 1, 2 ou 3
                                        if ( in_array( (int) ( $linha['programa_estagio'] ?? 0 ), [1, 2, 3], true ) ) {
                                            $localInscri = 'PORTAL - ESTAGIÁRIO';
                                            $tag = 'badge badge-warning';
                                        }
                                    } 

                                    $esconde = 'hidden';
                                    $escondeRemover = 'hidden';

                                    if($qtdIngressoSorteio < $i) {
                                        $esconde = '';
                                    }  
                                    
                                    if($confirmacaoPresenca == '0') {
                                        $esconde = '';
                                    }

                                    if($confirmacaoPresenca == '0') {
                                        $escondeRemover = '';
                                    }

                                    // $resHistorico = $wpdb->get_results("SELECT historico_emails FROM $tabela WHERE id = $id AND post_id = $post_id", ARRAY_A);
                                    $arrHistorico = json_decode($linha['historico_emails']);

                                    $arrHistorico->vencedor->enviado == '1' ? $esconde = '' : $esconde = 'hidden';

                                    $dataConf = explode(' ', $arrHistorico->vencedor->data_hora_envio);
                                    $dataConfirmacao = explode('-', $dataConf[0]);
                                    $dataHoraEnvioSorteado = 'E-mail enviado dia: '.$dataConfirmacao[2].'/'.$dataConfirmacao[1].'/'.$dataConfirmacao[0].' às '.$dataConf[1];
                                    $statusNotificado = $arrHistorico->vencedor->enviado == '1' ? 'SIM' : 'NÃO';
                                    
                                    $confirmacaoPresenca == '2' ? $desabilitar ='disabled' : $desabilitar = '';                                   
                                ?>
                                
                                    <tr class="sorteado-<?= $id; ?> sorteado-item">
                                        <td><input type="checkbox" class="check-sorteados check-item" name="participantes-sorteados[]" value="<?= $id; ?>" <?= $desabilitar; ?>></td>
                                        <td>
                                            <span class="nome">
                                                <?= $i; ?>º 
                                                <span class="nome-contato">
                                                    <?= esc_html(strtoupper($linha['nome_completo'])); ?>
                                                </span>
                                            </span>
                                            <span class="icone icone-user-<?= $id; ?>">
                                                <?php $linha['tipo_contato'] != 0 ? print ' <img src="' . get_stylesheet_directory_uri() . '/img/' . $icones[$linha['tipo_contato']] . '" class="icone-contato">' : ''; ?>
                                            </span>
                                            <br>
                                            <span class="<?= $tag; ?>">
                                                <?= esc_html($localInscri); ?>
                                            </span>
                                        </td>
                                        <td class="negrito">
                                            <a class="link-telefone" href="tel:<?= esc_html($linha['celular']); ?>"><?= esc_html($linha['celular']); ?></a>
                                            <br>
                                            <a class="link-telefone" href="tel:<?= esc_html($linha['telefone_comercial']); ?>"><?= esc_html($linha['telefone_comercial']); ?></a>
                                        </td>
                                        <td class="negrito"><span id="email-inst-<?= $id; ?>"><?= esc_html($linha['email_institucional']); ?></span><img src="<?= get_stylesheet_directory_uri(); ?>/img/icon_copy_16.png" class="copia-email-sorteio" id="copiar-email-inst-<?= $id; ?>"><br><span id="email-sec-<?= $id; ?>"><?= esc_html($linha['email_secundario']); ?></span><img src="<?= get_stylesheet_directory_uri(); ?>/img/icon_copy_16.png" class="copia-email-sorteio" id="copiar-email-sec-<?= $id; ?>"></td>
                                        <td class="negrito"><?= esc_html($linha['cpf']); ?></td>
                                        <td class="negrito"><?= esc_html($linha['dre']); ?><br><?= esc_html($linha['unidade_setor']); ?></td>
                                        <td>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-primary btn-contato"
                                                data-user-id="<?= $id; ?>"
                                                data-valor-atual="<?= $linha['tipo_contato']; ?>"
                                                data-tipo="cortesias"
                                                data-toggle="popover">
                                                <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                                            </button>

                                            <div class="d-none popover-template">
                                                <p>Contatado por</p>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="forma_contato" value="1" id="contato-telefone-<?= $id; ?>">
                                                    <label class="form-check-label" for="contato-telefone-<?= $id; ?>" data-toggle="tooltip" data-placement="top" title="Contatado por Telefone"><img src="<?= get_template_directory_uri(); ?>/img/icon-telefone.svg" alt="icone Telefone" class="mr-1"> Telefone</label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="forma_contato" value="2" id="contato-email-<?= $id; ?>">
                                                    <label class="form-check-label" for="contato-email-<?= $id; ?>" data-toggle="tooltip" data-placement="top" title="Contatado por E-mail"><img src="<?= get_template_directory_uri(); ?>/img/icon-email.svg" alt="icone Email" class="mr-1"> Email</label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="forma_contato" value="3" id="contato-whatsapp-<?= $id; ?>">
                                                    <label class="form-check-label" for="contato-whatsapp-<?= $id; ?>" data-toggle="tooltip" data-placement="top" title="Contatado por WhatsApp"><img src="<?= get_template_directory_uri(); ?>/img/icon-whatsapp.svg" alt="icone Whatsapp" class="mr-1"> Whatsapp</label>
                                                </div>
                                                
                                            </div>
                                            <br>
                                            <img src="<?= get_template_directory_uri().'/img/remove-participante.svg'; ?>" id="remove-participante-sorteado-<?= $id; ?>-<?= esc_html(strtoupper($linha['nome_completo'])); ?>" class="remove-participante-sorteado <?= $escondeRemover; ?>" title="Remove o participante da lista de sorteados">
                                            <span id="remove-participante-sorteado-<?= $id; ?>-gif" class="spinner"></span>
                                            <br>
                                            <div class="d-flex justify-content-start align-items-center">
                                                <img id="reevia-email-sorteado-<?= $id; ?>-<?= esc_html(strtoupper($linha['nome_completo'])); ?>" src="<?= get_template_directory_uri().'/img/email-enviado.svg'; ?>" title="<?= $dataHoraEnvioSorteado; ?>" class="reevia-email-sorteado <?= $esconde; ?>" data-data="{ATRIBUTO-DATA}">
                                                <span id="reenvia-email-participante-sorteado-<?= $id; ?>-gif" class="spinner"></span>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="table-light sorteado-<?= $id; ?>">
                                        <td>&nbsp;</td>
                                        <td class="check-instrucoes">
                                            <font class="status">QTD CORTESIAS SOLICITADAS:</font> 
                                            <span class="valor-status"><?= $qtd_cortesias; ?></span>
                                        </td>
                                        <td class="check-contato <?= $escondePresenca; ?>">
                                            <font class="status">NOTIFICADO:</font> 
                                            <span class="valor-status"><?= $statusNotificado; ?></span>
                                            <?= $prazo_confirmacao; ?>
                                        </td>
                                        <td class="check-presenca <?= $escondePresenca; ?>">
                                            <font class="status">CONFIRMOU PRESENÇA:</font> 
                                            <span class="valor-status"><?= $confPresenca; ?></span>
                                        </td>
                                        <td class="check-instrucoes" colspan="2">
                                            <font class="status">E-MAIL COM INSTRUÇÕES:</font> 
                                            <span class="valor-status"><?= $enviouEmailInstrucoes; ?></span>
                                        </td>
                                    </tr>

                                <?php
                                    $i++;
                                endforeach;
                            ?>

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php
	endif;
}

function retorna_quantidades_disponiveis($post_id, $data = null, $multi = false) {

    global $wpdb;

    $tabela_inscri = 'int_cortesias_inscricoes';
    $tabela_acf    = 'int_cortesias_acf_datas';

    $whereData = ($multi && $data) ? 'AND a.data_evento = %s' : '';
    $params    = ($multi && $data) ? [$post_id, $data] : [$post_id];

    $sql = $wpdb->prepare(
        "
        SELECT COUNT(*)
        FROM {$tabela_inscri} AS i
        INNER JOIN {$tabela_acf} AS a
            ON a.id = i.acf_id
        WHERE i.post_id = %d
        {$whereData}
        ",
        ...$params
    );

    $qtdInscritos = (int) $wpdb->get_var($sql);
    
    $whereDataEstoque = ($multi && $data) ? 'AND data_evento = %s' : '';
    $paramsEstoque    = ($multi && $data) ? [$post_id, $data] : [$post_id];

    $sql = $wpdb->prepare(
        "
        SELECT estoque_atual, estoque_total
        FROM {$tabela_acf}
        WHERE post_id = %d
        {$whereDataEstoque}
        LIMIT 1
        ",
        ...$paramsEstoque
    );

    $estoque = $wpdb->get_row($sql, ARRAY_A);

    return [
        'inscritos'   => $qtdInscritos,
        'disponiveis' => (int) ($estoque['estoque_atual'] ?? 0),
        'total'       => (int) ($estoque['estoque_total'] ?? 0),
    ];
}