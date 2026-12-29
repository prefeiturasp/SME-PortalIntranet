<?php

    global $has_posts;
    $titulo = get_sub_field('titulo');
    $pagSorteio = get_sub_field('pag_sorteios');
    $pagBusca = get_sub_field('pag_busca');

    wp_enqueue_style('select2-css');        
    wp_enqueue_script('select2-js');
    $tags = get_tags(array(
        'hide_empty' => false, // Inclui tags mesmo que não tenham posts associados
    ));

    $tax_tipo_eventos = get_terms([
        'taxonomy' => 'genero',
        'hide_empty' => false
    ]);

    $tax_tipo_eventos = is_wp_error( $tax_tipo_eventos ) ? [] : $tax_tipo_eventos;
    $mapa_subtipos = [];
    foreach ( $tax_tipo_eventos as $tax_tipo ) {
        $mapa_subtipos[$tax_tipo->term_id] = get_opcoes_subtipos_evento( $tax_tipo->term_id );
    }

    $tipo_evento_selecionado = isset( $_GET['tipo-evento'] ) && is_scalar( $_GET['tipo-evento'] )
        ? absint( $_GET['tipo-evento'] ) : 0;
    $opcoes_subtipos = $mapa_subtipos[$tipo_evento_selecionado] ?? [];
    $subtipos_solicitados = isset( $_GET['subtipo-evento'] ) ? (array) $_GET['subtipo-evento'] : [];
    $subtipos_solicitados = array_map( 'absint', array_filter( $subtipos_solicitados, 'is_scalar' ) );
    $subtipos_evento_selecionados = array_values( array_intersect(
        array_keys( $opcoes_subtipos ),
        $subtipos_solicitados
    ) );

    function formatar_data($data_original) {
        if (empty($data_original)) return '';
        
        try {
            $data = new DateTime($data_original);
            return $data->format('d/m/Y');
        } catch (Exception $e) {
            return $data_original;
        }
    }

    $filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'aberto'; // padrão "aberto"
    $exibicao = $filtro == 'aberto' ? 'proximo' : 'encerrados';
    $acao = $_GET['acao'] ? sanitize_text_field( $_GET['acao'] ) : null;
    $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : null;

    $historico_participante = new Historico_Participacoes();
    
?>

<div class="container">
    <div class="row">
        <div class="col-sm-12 mb-4" id="filtro-eventos">

            <nav>
                <?php if( $titulo ) : ?>
                    <div class="title-form mt-3">
                        <h2><?php echo esc_html( $titulo ); ?></h2>
                    </div>
                <?php endif; ?>
                
                <?php echo show_alerta_sancao_ativa(); ?>

                <div class="nav nav-tabs d-flex" id="nav-tab" role="tablist">
                    <button 
                        class="nav-link flex-fill <?= $filtro === 'aberto' ? 'active' : '' ?>" 
                        id="sort-ativos-tab" 
                        data-toggle="tab" 
                        type="button" 
                        role="tab" 
                        aria-controls="sort-ativos" 
                        aria-selected="<?= $filtro === 'aberto' ? 'true' : 'false' ?>"
                        data-tab="inscricoes-abertas"
                        data-target="<?php echo esc_url( "{$pagBusca}" ); ?>"
                        >
                        <img src="<?php echo esc_url( get_template_directory_uri() . '/img/inscricoes-abertas-icon.png' ); ?>" alt="Inscrições abertas">
                        Inscrições Abertas
                    </button>
                    <button 
                        class="nav-link flex-fill <?= $filtro === 'encerrado' ? 'active' : '' ?>" 
                        id="sort-encerrados-tab" 
                        data-toggle="tab" 
                        type="button" 
                        role="tab" 
                        aria-controls="sort-encerrados" 
                        aria-selected="<?= $filtro === 'encerrado' ? 'true' : 'false' ?>"
                        data-tab="inscricoes-encerradas"
                        data-target="<?php echo esc_url( "{$pagBusca}" ); ?>"
                        >
                        <img src="<?php echo esc_url( get_template_directory_uri() . '/img/inscricoes-encerradas-icon.png' ); ?>" alt="Inscrições encerradas">
                        Inscrições Encerradas
                    </button>
                    <?php
                    if ( get_sub_field( 'exibir_tab_inscricoes' ) ) :
                        $perfil_usuario = get_perfil_usuario_logado();
                        $perfil_permitido = get_sub_field( 'visibilidade_aba_inscricoes' );

                        if ( $perfil_permitido === 'todos' || $perfil_permitido === $perfil_usuario ) :
                            ?>
                            <button 
                                class="nav-link flex-fill mr-md-0 <?= $active_tab == 'minhas-inscricoes' ? 'active' : ''; ?>" 
                                id="minhas-inscricoes-tab" 
                                data-toggle="tab"  
                                type="button" 
                                role="tab" 
                                aria-controls="minhas-inscricoes" 
                                aria-selected="<?= $active_tab == 'minhas-inscricoes' ? 'true' : 'false' ?>"
                                data-tab="minhas-inscricoes"
                                data-target="<?php echo esc_url( "{$pagSorteio}?tab=minhas-inscricoes" ); ?>"
                                >
                                <img src="<?php echo esc_url( get_template_directory_uri() . '/img/minhas-inscricoes-icon.png' ); ?>" alt="Minhas inscrições">
                                Minhas inscrições
                            </button>
                            <?php
                        endif;
                    endif;
                    ?>
                </div>
            </nav>

            <div class="tab-content" id="nav-tabContent">
                <!-- Tab de eventos ativos -->
                <div class="tab-pane fade <?= $filtro === 'aberto' ? 'show active' : '' ?>" id="sort-ativos" role="tabpanel" aria-labelledby="sort-ativos-tab">
                    <form action="<?= $pagBusca; ?>" method="get" class="filtro-sorteios">
                
                        <div class="form-row mb-2">
                            <div class="col-md-4">
                                <label for="nome-evento-ativo" class="form-label">Busque pelo Nome do Evento</label>
                                <input type="text" class="form-control" name="nome-evento" id="nome-evento-ativo" placeholder="Digite o nome ou parte do nome do evento" value="<?php echo isset($_GET['nome-evento']) ? esc_attr($_GET['nome-evento']) : ''; ?>">

                                <div class="invalid-feedback fieldError" style="display: none;">
                                    Preencha ao menos um dos campos do formulário.
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="tipo-evento-ativo" class="form-label">Tipo de Evento</label>
                                <select class="form-control select-tipo-evento" id="tipo-evento-ativo" name="tipo-evento">
                                    <option value="">Tipo de Evento</option>
                                    <?php if ( $tax_tipo_eventos ) : ?>
                                        <?php foreach ( $tax_tipo_eventos as $tax_tipo ) : ?>
                                            <option 
                                                value="<?php echo esc_attr($tax_tipo->term_id); ?>" 
                                                <?php echo (isset($_GET['tipo-evento']) && $_GET['tipo-evento'] == $tax_tipo->term_id) ? 'selected' : ''; ?>
                                                >
                                                <?php echo esc_html( $tax_tipo->name ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="subtipo-evento-ativo" class="form-label">Subtipo(s) de evento</label>
                                <div class="subtipo-evento-controle">
                                    <select class="form-control select-subtipo-evento" id="subtipo-evento-ativo" name="subtipo-evento[]" multiple <?php disabled( empty( $opcoes_subtipos ) ); ?>>
                                        <?php foreach ( $opcoes_subtipos as $subtipo_id => $subtipo_nome ) : ?>
                                            <option value="<?php echo esc_attr( $subtipo_id ); ?>" <?php selected( in_array( $subtipo_id, $subtipos_evento_selecionados, true ) ); ?>><?php echo esc_html( $subtipo_nome ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-row"> 
                            <div class="col-12 col-md-9 mt-3">
                                <div class="form-row mais-filtros-eventos" style="display: none;"> 
                                    <div class="col-md-8 date-group mb-2">
                                        <label class="form-label" for="dataInicio">Busque por intervalo de datas</label>
                                        <div class="form-row align-items-center">                            
                                            <div class="col-12 col-sm">                                
                                                <input 
                                                    type="date" 
                                                    class="form-control" 
                                                    name="dataInicio" 
                                                    id="dataInicio"
                                                    value="<?php echo isset($_GET['dataInicio']) ? esc_attr($_GET['dataInicio']) : ''; ?>"
                                                >
                                            </div>
                                            <div class="col-12 col-sm-auto align-self-end text-center">
                                                <span class="text-muted">até</span>
                                            </div>
                                            <div class="col-12 col-sm">                                
                                                <input 
                                                    type="date" 
                                                    class="form-control" 
                                                    name="dataFim" 
                                                    id="dataFim"
                                                    value="<?php echo isset($_GET['dataFim']) ? esc_attr($_GET['dataFim']) : ''; ?>"
                                                >
                                            </div>
                                        </div>

                                        <div class="invalid-feedback dataError" style="display: none;">
                                            A data de início não pode ser maior que a data final!
                                        </div>
                                    </div>

                                    <div class="col-md-4 mb-2">
                                        <label for="local-ativo" class="form-label">Busque pelo Local do Evento</label>

                                        <select class="form-control select-local" id="local-ativo" name="local">
                                            <option value=''>Digite ou selecione um local</option>
                                            <?php if ($tags) : ?>
                                                <?php foreach ($tags as $tag) : ?>
                                                    <option 
                                                        value="<?php echo esc_attr($tag->term_id); ?>" 
                                                        <?php echo (isset($_GET['local']) && $_GET['local'] == $tag->term_id) ? 'selected' : ''; ?>
                                                    >
                                                        <?php echo esc_html($tag->name); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Botão de submit (opcional) -->
                            <div class="col-12 col-md-3 d-flex align-items-end justify-content-end my-2 form-buttons">
                                <input type="hidden" name="filtro" value="aberto">
                                <a href="<?= $pagSorteio; ?>" class="btn mr-2">Limpar filtros</a>
                                <button type="submit" class="btn btn-primary" name="acao" value="buscar">
                                    <i class="fa fa-search" aria-hidden="true"></i> Buscar
                                </button>
                            </div>
                        </div>

                        <span class="expandir-filtros py-2 px-3" data-target="eventos">
                            <i class="fa fa-angle-down fa-lg" aria-hidden="true"></i>
                        </span>
                    </form>
                </div>
                
                <!-- Tab de eventos encerrados -->
                <div class="tab-pane fade <?= $filtro === 'encerrado' ? 'show active' : '' ?>" id="sort-encerrados" role="tabpanel" aria-labelledby="sort-encerrados-tab">
                    <form action="<?= $pagBusca; ?>" method="get" class="filtro-sorteios">

                        <div class="form-row mb-2">
                            <div class="col-md-4">
                                <label for="nome-evento" class="form-label">Busque pelo Nome do Evento</label>
                                <input type="text" class="form-control" name="nome-evento" id="nome-evento" placeholder="Digite o nome ou parte do nome do evento" value="<?php echo isset($_GET['nome-evento']) ? esc_attr($_GET['nome-evento']) : ''; ?>">

                                <div class="invalid-feedback fieldError" style="display: none;">
                                    Preencha ao menos um dos campos do formulário.
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="tipo-evento-encerrado" class="form-label">Tipo de Evento</label>
                                <select class="form-control select-tipo-evento" id="tipo-evento-encerrado" name="tipo-evento">
                                    <option value="">Tipo de Evento</option>
                                    <?php if ( $tax_tipo_eventos ) : ?>
                                        <?php foreach ( $tax_tipo_eventos as $tax_tipo ) : ?>
                                            <option 
                                                value="<?php echo esc_attr($tax_tipo->term_id); ?>" 
                                                <?php echo (isset($_GET['tipo-evento']) && $_GET['tipo-evento'] == $tax_tipo->term_id) ? 'selected' : ''; ?>
                                                >
                                                <?php echo esc_html( $tax_tipo->name ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="subtipo-evento-encerrado" class="form-label">Subtipo(s) de evento</label>
                                <div class="subtipo-evento-controle">
                                    <select class="form-control select-subtipo-evento" id="subtipo-evento-encerrado" name="subtipo-evento[]" multiple <?php disabled( empty( $opcoes_subtipos ) ); ?>>
                                        <?php foreach ( $opcoes_subtipos as $subtipo_id => $subtipo_nome ) : ?>
                                            <option value="<?php echo esc_attr( $subtipo_id ); ?>" <?php selected( in_array( $subtipo_id, $subtipos_evento_selecionados, true ) ); ?>><?php echo esc_html( $subtipo_nome ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-row"> 
                            <div class="col-12 col-md-9 mt-3">
                                <div class="form-row mais-filtros-eventos" style="display: none;">

                                    <div class="col-md-8 date-group mb-2">
                                        <label class="form-label" for="dataInicio">Busque por intervalo de datas</label>
                                        <div class="form-row align-items-center">                            
                                            <div class="col-12 col-sm">                                
                                                <input 
                                                    type="date" 
                                                    class="form-control" 
                                                    name="dataInicio" 
                                                    id="dataInicio"
                                                    value="<?php echo isset($_GET['dataInicio']) ? esc_attr($_GET['dataInicio']) : ''; ?>"
                                                >
                                            </div>
                                            <div class="col-12 col-sm-auto align-self-end text-center">
                                                <span class="text-muted">até</span>
                                            </div>
                                            <div class="col-12 col-sm">                                
                                                <input 
                                                    type="date" 
                                                    class="form-control" 
                                                    name="dataFim" 
                                                    id="dataFim"
                                                    value="<?php echo isset($_GET['dataFim']) ? esc_attr($_GET['dataFim']) : ''; ?>"
                                                >
                                            </div>
                                        </div>

                                        <div class="invalid-feedback dataError" style="display: none;">
                                            A data de início não pode ser maior que a data final!
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4 mb-2">
                                        <label for="opcoes" class="form-label">Busque pelo Local do Evento</label>

                                        <select class="form-control select2-search" id="opcoes" name="local">
                                            <option value=''>Digite ou selecione um local</option>
                                            <?php if ($tags) : ?>
                                                <?php foreach ($tags as $tag) : ?>
                                                    <option 
                                                        value="<?php echo esc_attr($tag->term_id); ?>" 
                                                        <?php echo (isset($_GET['local']) && $_GET['local'] == $tag->term_id) ? 'selected' : ''; ?>
                                                    >
                                                        <?php echo esc_html($tag->name); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                </div>
                            </div>
                            
                            <div class="col-12 col-md-3 d-flex align-items-end justify-content-end my-2 form-buttons">
                                <input type="hidden" name="filtro" value="encerrado">
                                <a href="<?= $pagSorteio; ?>" class="btn mr-2">Limpar filtros</a>
                                <button type="submit" class="btn btn-primary" name="acao" value="buscar">
                                    <i class="fa fa-search" aria-hidden="true"></i> Buscar
                                </button>
                            </div>
                        </div>
                        
                        <span class="expandir-filtros py-2 px-3" data-target="eventos">
                            <i class="fa fa-angle-down fa-lg" aria-hidden="true"></i>
                        </span>
                    </form>
                </div>

                <!-- Tab minhas inscrições -->
                <?php
                if ( get_sub_field( 'exibir_tab_inscricoes' ) ) :
                    $perfil_usuario = get_perfil_usuario_logado();
                    $perfil_permitido = get_sub_field( 'visibilidade_aba_inscricoes' );

                    if ( $perfil_permitido === 'todos' || $perfil_permitido === $perfil_usuario ) :

                        $modalidades = get_valores_filtro_inscricoes( 'modalidade' );
                        $acoes_pendentes = get_valores_filtro_inscricoes( 'acoes_pendentes' );
                        $minha_participacao = get_valores_filtro_inscricoes( 'minha_participacao' );
                        $resultado_inscricao = get_valores_filtro_inscricoes( 'resultado_inscricao' );
                        ?>
                        <div class="tab-pane fade <?php echo $active_tab === 'minhas-inscricoes' ? 'show active' : ''; ?>" id="minhas-inscricoes" role="tabpanel" aria-labelledby="minhas-incricoes-tab">
                            <form action="<?php echo $pagSorteio; ?>" method="get" class="filtro-sorteios">
                                <h3 class="mb-3" style="color: #14457C;">Filtrar minhas inscrições</h3>
                                <div class="form-row mb-2">
                                    <div class="col-md-6">
                                        <label for="modalidade" class="form-label">Modalidade</label>
                                        <select
                                            class="form-control select-tipo-evento"
                                            id="modalidade"
                                            name="modalidade"
                                            >
                                            <option value="">Selecione...</option>

                                            <?php foreach ( $modalidades as $value => $label ) : ?>
                                                <option
                                                    value="<?php echo esc_attr( $value ); ?>"
                                                    <?php echo selected( $_GET['modalidade'] ?? '', $value, false ); ?>
                                                    >
                                                    <?php echo esc_html( $label ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="evento" class="form-label">Buscar evento</label>
                                        <input
                                            type="text"
                                            class="form-control"
                                            name="evento"
                                            id="evento"
                                            placeholder="Digite o nome do evento"
                                            value="<?php echo esc_attr($_GET['evento'] ?? ''); ?>"
                                        >
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="col-12 col-md-9 mt-3">
                                        <div class="form-row mais-filtros-inscricoes" style="display: none;">

                                            <div class="col-md-3">

                                                <label for="acoes" class="form-label">Ações</label>
                                                <select class="form-control select-tipo-evento" id="acoes" name="acoes">
                                                    <option value="">Selecione...</option>

                                                    <?php foreach ( $acoes_pendentes as $value => $label ) : ?>
                                                        <option
                                                            value="<?php echo esc_attr( $value ); ?>"
                                                            <?php echo selected( $_GET['acoes'] ?? '', $value, false ); ?>
                                                            >
                                                            <?php echo esc_html( $label ); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="col-md-3">
                                                <label for="participacao" class="form-label">Minha participação</label>

                                                <select class="form-control select-tipo-evento" id="participacao" name="participacao">
                                                    <option value="">Selecione...</option>

                                                    <?php foreach ( $minha_participacao as $value => $label ) : ?>
                                                        <option
                                                            value="<?php echo esc_attr( $value ); ?>"
                                                            <?php echo selected( $_GET['participacao'] ?? '', $value, false ); ?>
                                                            >
                                                            <?php echo esc_html( $label ); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="col-md-3">

                                                <label for="resultado" class="form-label">Resultado</label>

                                                <select class="form-control select-tipo-evento" id="resultado" name="resultado">
                                                    <option value="">Selecione...</option>

                                                    <?php foreach ( $resultado_inscricao as $value => $label ) : ?>
                                                        <option
                                                            value="<?php echo esc_attr( $value ); ?>"
                                                            <?php echo selected( $_GET['resultado'] ?? '', $value, false ); ?>
                                                            >
                                                            <?php echo esc_html( $label ); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="col-md-3 mb-2">
                                                <label for="local-filtro-inscricoes" class="form-label">Busque pelo Local do Evento</label>

                                                <select class="form-control select-local" id="local-filtro-inscricoes" name="local-evento">

                                                    <option value="">Digite ou selecione um local</option>

                                                    <?php if ( $tags ) : ?>

                                                        <?php foreach ( $tags as $tag ) : ?>
                                                            <option
                                                                value="<?php echo esc_attr( $tag->term_id ); ?>"
                                                                <?php echo selected( $_GET['local-evento'] ?? '', $tag->term_id, false ); ?>
                                                                >
                                                                <?php echo esc_html( $tag->name ); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-3 d-flex align-items-end justify-content-end my-2 form-buttons">
                                        <input type="hidden" name="tab" value="minhas-inscricoes">

                                        <a href="<?php echo $pagSorteio . '?tab=minhas-inscricoes'; ?>" class="btn mr-2">Limpar filtros</a>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa fa-search" aria-hidden="true"></i> Buscar
                                        </button>
                                    </div>
                                </div>

                                <span class="expandir-filtros py-2 px-3" data-target="inscricoes">
                                    <i class="fa fa-angle-down fa-lg" aria-hidden="true"></i>
                                </span>
                            </form>
                        </div>
                        <?php
                    endif;
                endif;
                ?>
            </div>  
        </div>  
    </div>
</div>

<?php if ( $acao && $acao === 'buscar' ) : ?>
    <?php
    // Array para armazenar as partes do texto
    $partes_texto = [];

    if(isset($_GET['nome-evento']) && $_GET['nome-evento'] != ''){
        $partes_texto[] = sanitize_text_field($_GET['nome-evento']);
    }

    // Verifica e processa as datas
    $data_inicio = isset($_GET['dataInicio']) ? sanitize_text_field($_GET['dataInicio']) : '';
    $data_fim = isset($_GET['dataFim']) ? sanitize_text_field($_GET['dataFim']) : '';

    if (!empty($data_inicio) && !empty($data_fim)) {
        if (!empty($partes_texto)) {
                $partes_texto[] = "| " . formatar_data($data_inicio) . " até " . formatar_data($data_fim);
        } else {
            $partes_texto[] = formatar_data($data_inicio) . " até " . formatar_data($data_fim);
        }    
    }

    // Verifica e processa o local (tag)
    if (isset($_GET['local']) && !empty($_GET['local'])) {
        $tag_id = intval($_GET['local']);
        $tag = get_tag($tag_id);
        
        if ($tag && !is_wp_error($tag)) {
            if (!empty($partes_texto)) {
                $partes_texto[] = "| " . $tag->name;
            } else {
                $partes_texto[] = $tag->name;
            }
        }
    }

    // Verifica e processa o tipo de evento (taxonomia de genero)
    if ( isset( $_GET['tipo-evento'] ) && !empty( $_GET['tipo-evento'] ) ) {
        $tipo_evento_id = intval( $_GET['tipo-evento'] );
        $tax_tipo_evento = get_term_by( 'term_id', $tipo_evento_id, 'genero' );
        
        if ( $tax_tipo_evento && !is_wp_error( $tax_tipo_evento ) ) {
            if ( !empty( $partes_texto ) ) {
                $partes_texto[] = "| " . $tax_tipo_evento->name;
            } else {
                $partes_texto[] = $tax_tipo_evento->name;
            }
        }
    }

    if ( $subtipos_evento_selecionados ) {
        $nomes_subtipos = array_intersect_key( $opcoes_subtipos, array_flip( $subtipos_evento_selecionados ) );
        $partes_texto[] = ( $partes_texto ? '| ' : '' ) . esc_html( implode( ', ', $nomes_subtipos ) );
    }

    // Monta o texto final se houver filtros
    if (!empty($partes_texto)) {
        if($_GET['filtro'] == 'aberto'){
            $textoTitulo = "EVENTOS - Inscrições Abertas";
            $status_prefix = '';
        } else if($_GET['filtro'] == 'encerrado'){
            $textoTitulo = "EVENTOS - Inscrições Encerradas";
            $status_prefix = 'ENCERRADO - ';
        }
        echo '<div class="container">';
            echo '<div class="row">';
                echo '<div class="col-sm-12">';
                    echo '<div class="resultados-filtro mb-4">';
                        echo '<a href="' . $pagSorteio . '"><strong>' . $textoTitulo . '</strong></a> / Resultados para: ' . implode(' ', $partes_texto);
                    echo '</div>';
                echo '</div>';
            echo '</div>';
        echo '</div>';
    }
    ?>
<?php endif; ?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <?php
                global $has_posts;
                $urlPage = get_the_permalink();
                $paged = 1;
                if ( get_query_var('paged') ) $paged = get_query_var('paged');
                if ( get_query_var('page') ) $paged = get_query_var('page');
                
                $sticky = get_option( 'sticky_posts' );
                $current_date = date('Ymd');
                
                // Busca para sorteios fixos (sticky)
                $args_for_query1 = array(
                    'post_type' => ['post', 'cortesias'],
                    'fields' => 'ids',
                    'posts_per_page' => -1,
                    'paged' => $paged,                
                    'post__in'  => $sticky,     
                );

                // Busca para sorteios não fixos (sticky)
                $args_for_query2 = array(
                    'post_type' => ['post', 'cortesias'],
                    'fields' => 'ids',
                    'posts_per_page' => -1,
                    'paged' => $paged,
                    'post__not_in' => $sticky,   
                );

                if ( $acao && $acao === 'buscar' ) {

                    if( isset($_GET['nome-evento']) && $_GET['nome-evento'] != ''){
                        $args_for_query1['s'] = $_GET['nome-evento'];
                        $args_for_query2['s'] = $_GET['nome-evento'];
                    }

                    // Filtro por TAG (se passado via $_GET)
                    if (isset($_GET['local']) && !empty($_GET['local'])) {
                        $tag_id = intval($_GET['local']); 
                        
                        $args_for_query1['tax_query'][] = array(
                            'taxonomy' => 'post_tag',
                            'field'    => 'term_id',
                            'terms'    => $tag_id,
                        );

                        $args_for_query2['tax_query'][] = array(
                            'taxonomy' => 'post_tag',
                            'field'    => 'term_id',
                            'terms'    => $tag_id,
                        );
                    }

                    // Filtro por Tipo de Evento (se passado via $_GET)
                    if (isset($_GET['tipo-evento']) && !empty($_GET['tipo-evento'])) {
                        $tipo_evento_id = intval( $_GET['tipo-evento'] ); 
                        
                        $args_for_query1['tax_query'][] = array(
                            'taxonomy' => 'genero',
                            'field'    => 'term_id',
                            'terms'    => $tipo_evento_id,
                        );

                        $args_for_query2['tax_query'][] = array(
                            'taxonomy' => 'genero',
                            'field'    => 'term_id',
                            'terms'    => $tipo_evento_id,
                        );
                    }
                    
                    if ( $subtipos_evento_selecionados ) {
                        $filtro_subtipo = array(
                            'taxonomy' => 'subtipo_evento',
                            'field' => 'term_id',
                            'terms' => $subtipos_evento_selecionados,
                            'operator' => 'IN',
                        );
                        $args_for_query1['tax_query'][] = $filtro_subtipo;
                        $args_for_query2['tax_query'][] = $filtro_subtipo;
                    }

                    if( isset($_GET['dataInicio']) && $_GET['dataInicio'] != '' && isset($_GET['dataFim']) && $_GET['dataFim'] != ''){
                        $data_inicial = $_GET['dataInicio'] . ' 00:00:00';
                        $data_final   = $_GET['dataFim'] . ' 23:59:59';

                        $args_for_query1['meta_query'][] = array(
                            [
                                'key'     => 'evento_datas_$_data', // % pega qualquer índice do repeater
                                'value'   => [ $data_inicial, $data_final ],
                                'compare' => 'BETWEEN',
                                'type'    => 'DATETIME',
                            ],
                            [
                                'key' => 'tipo_evento',
                                'value' => 'data',
                            ]
                        );

                        $args_for_query2['meta_query'][] = array(
                            [
                                'key'     => 'evento_datas_$_data', // % pega qualquer índice do repeater
                                'value'   => [ $data_inicial, $data_final ],
                                'compare' => 'BETWEEN',
                                'type'    => 'DATETIME',
                            ],
                            [
                                'key' => 'tipo_evento',
                                'value' => 'data',
                            ]
                        );
                    }
                }

                // Data de hoje no mesmo formato que o ACF salva (ex: Y-m-d ou Y-m-d H:i:s)
                $hoje = date('Y-m-d'); // se o campo salva só data
                //$hoje = date('Y-m-d H:i:s'); // se salva data + hora

                if ( isset($_GET['filtro']) && !empty($_GET['filtro']) ) {
                    $filtro = $_GET['filtro'];

                    if ( $filtro === 'aberto' ) {
                        $args_for_query1['meta_query'][] = [
                            'key'     => 'enc_inscri',
                            'value'   => $hoje,
                            'compare' => '>=',
                            'type'    => 'DATE', // ou 'DATETIME' se o ACF salva com hora
                        ];
                        $args_for_query2['meta_query'][] = [
                            'key'     => 'enc_inscri',
                            'value'   => $hoje,
                            'compare' => '>=',
                            'type'    => 'DATE',
                        ];
                    }

                    if ( $filtro === 'encerrado' ) {
                        $args_for_query1['meta_query'][] = [
                            'key'     => 'enc_inscri',
                            'value'   => $hoje,
                            'compare' => '<',
                            'type'    => 'DATE',
                        ];
                        $args_for_query2['meta_query'][] = [
                            'key'     => 'enc_inscri',
                            'value'   => $hoje,
                            'compare' => '<',
                            'type'    => 'DATE',
                        ];
                    }
                }
                
                // Antes de criar a query, adiciona o filtro
                add_filter('posts_where', 'wpza_replace_repeater_field');

                if(isset($_GET['filtro'])){
                    // Cria a query normalmente
                    $query1 = new WP_Query($args_for_query1);
                    $query2 = new WP_Query($args_for_query2);
                }

                // Depois de criar a query, remove o filtro para não afetar outras queries
                remove_filter('posts_where', 'wpza_replace_repeater_field');                

                if($query1 && $query2){
                    $allTheIDs = array_merge($query1->posts,$query2->posts);
                }

                if($exibicao == 'encerrados'){
                    $args = array(
                        'post_type' => ['post', 'cortesias'],
                        'post__in' => $allTheIDs,
                        'posts_per_page' => 15,
                        'paged' => $paged,
                        'ignore_sticky_posts' => 1,
                        'meta_key' => 'enc_inscri',
                        'orderby' => 'meta_value_num', 
                        'order' => 'DESC'
                    );
                } else {
                    $args = array(
                        'post_type' => ['post', 'cortesias'],
                        'post__in' => $allTheIDs,
                        'posts_per_page' => 15,
                        'paged' => $paged,
                        'ignore_sticky_posts' => 1,
                        'orderby' => 'post__in' 
                    );
                }

                if( !empty($allTheIDs)){
                    $the_query = new WP_Query($args);
                }
               
            ?>

            <?php if ( $the_query && $the_query->have_posts() ) : ?>
                <?php $has_posts = true; ?>
                <!-- pagination here -->
                <div class="row">
                    <!-- the loop -->
                    <?php while ( $the_query->have_posts() ) :
                        $the_query->the_post();
                        $post_type = get_post_type_label( get_the_ID() );
                        $tipo_evento = get_field( 'tipo_evento' );
                        $local = get_field('local');
                        $local_term =  get_term( $local ) ?: false;
                        ?>
                        <div class="col-12 col-md-6 mb-4">
                            <div class="item-sorteio item-ativos">
                                <div class="row h-100 m-0">
                                    <div class="col-12 col-md-6 p-0 image-wrapper">
                                        <?php 
                                            $image = get_the_post_thumbnail_url( $post_id, 'default-image' );
                                            $image_bg = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
                                            $post_type = get_post_type_label( get_the_ID() );
                                        ?>
                                        <?php if($image): ?>
                                            <div class="event-thumbnail">
                                                <div class="bg" style="background-image: url('<?php echo esc_url( $image_bg ); ?>');"></div>
                                                <img src="<?php echo esc_url( $image ); ?>" class="img-fluid">
                                            </div>
                                        <?php else: ?>
                                            <div class="event-thumbnail">
                                                <?php $imagem_padrao = get_field( 'sorteios_cortesias_placeholder', 'options' ); ?>

                                                <div class="bg" style="background-image: url('<?php echo esc_url( $imagem_padrao ); ?>');"></div>
                                                <img src="<?php echo esc_url( $imagem_padrao ); ?>" class="img-fluid rounded" alt="Imagem de ilustração categoria">
                                            </div>
                                        <?php endif; ?>
                                        <?php if ( $exibicao === 'encerrados' ) : ?>
                                            <div class="overlay-encerrado"></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-12 col-md-6 mt-md-0 pl-md-2 mt-2 pl-0">
                                        <div class="row h-100">
                                            <div class="col-12 col-md-10 d-flex flex-column pr-0">
                                                <h3><a href="<?= get_the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a></h3>
                                                
                                                <div class="infos-evento my-2">
                                                    <?php if ( $post_type === 'sorteio' ) : ?>
                                                        <p class="data">
                                                            <?php
                                                                $dataSorteio = get_field('data_sorteio', get_the_ID());
                                                                $dataSorteio =  $exibicao === 'encerrados' ? obter_ultima_data_sorteio( get_the_ID(), false ) : obter_proxima_data_sorteio( get_the_ID(), false );
                                                                if($dataSorteio){
                                                                    $texto_subtitulo = $exibicao === 'encerrados' ? 'Sorteio' : 'Sorteio';
                                                                    echo $texto_subtitulo . ' ' . $dataSorteio;	
                                                                }
                                                            ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    <?php if ( $post_type === 'cortesias' ) : ?>
                                                        <?php if ( $exibicao === 'encerrados' ) : ?>
                                                            <p class="data">
                                                                Evento encerrado. Consulte mais detalhes na notícia
                                                            </p>
                                                        <?php else : ?>
                                                            <p class="data">
                                                                Resgate por ordem de inscrição, conforme disponibilidade
                                                            </p>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    <?php if ( $local_term && !is_wp_error( $local_term ) ) : ?>
                                                        <p><strong>Local: </strong><?php echo esc_html( $local_term->name ); ?></p>	
                                                    <?php endif; ?>

                                                    <?php if ( $exibicao != 'encerrados' ) : ?>
                                                        <?php
                                                        if( $tipo_evento == 'premio' ) : ?>
                                                            <p><strong>Prêmio:</strong> Consulte detalhes</p>
                                                            <?php
                                                        elseif ($tipo_evento == 'data') :

                                                            $datas_evento_info = get_field( 'evento_datas' );
                                                            $datas_evento = wp_list_pluck( $datas_evento_info, 'data' );
                                                            $datas_disponiveis = filtrar_ordenar_datas_futuras( $datas_evento );

                                                            if ( !empty( $datas_disponiveis ) ) {
                                                                $lista_datas = [];
                                                                $total = count( $datas_disponiveis );
                                                                $label = _n( 'Data', 'Datas', $total );     
                                                            }
                                                            ?>
                                                            <?php if ( !empty( $datas_disponiveis ) ) : ?>
                                                                <?php
                                                                foreach ($datas_disponiveis as $data) {
                                                                    $dt = new DateTime($data);
                                                                    $data = ( $total > 1 ) ? $dt->format( 'd/m' ) : $dt->format( 'd/m/Y' );

                                                                    $hora = $dt->format( 'H' );
                                                                    $minuto = $dt->format( 'i' );
                                                                    $hora_fomatada = $minuto == '00' ? "{$hora}h" : "{$hora}h{$minuto}";

                                                                    $data_formatada = "{$data} {$hora_fomatada}";
                                                                    $lista_datas[] = $data_formatada;
                                                                }
                                                                ?>
                                                                <p class="datas-disponiveis">
                                                                    <strong><?php echo esc_html( $label ); ?>:</strong>
                                                                    <?php echo esc_html( implode( ' | ', $lista_datas ) ); ?>
                                                                </p>

                                                                <?php if ( $total >= 3 ) : ?>
                                                                    <a href="<?php echo esc_url( get_the_permalink() ); ?>">
                                                                        Ver todas as datas e horários
                                                                    </a>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                            <?php
                                                        elseif ($tipo_evento == 'periodo') :
                                                            $info_periodo_evento = get_field( 'evento_periodo' );
                                                            ?>
                                                                <p><strong>Periodo: </strong><?php echo esc_html( $info_periodo_evento['descricao'] ); ?></p>
                                                            <?php
                                                        endif;
                                                        ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="mt-auto d-flex">
                                                    <?php
                                                    if ( $post_type ) : 
                                                            if($post_type == 'cortesias'){
                                                                $class_tag = 'cortesia-tag';
                                                                $label_tag = 'Ordem de Inscrição';
                                                                $label_icon = 'fa fa-bolt';
                                                            } else {
                                                                $class_tag = '';
                                                                $label_tag = 'Sorteio';
                                                                $label_icon = 'fa fa-cube';
                                                            }
                                                        ?>
                                                        <span class="post-type-tag <?= $class_tag ?? '' ?> mt-auto">
                                                            <i class="<?php echo esc_html( $label_icon ); ?>" aria-hidden="true"></i>
                                                            <?= esc_html( $label_tag ); ?>
                                                        </span>
                                                        <?php
                                                    endif;
                                                    ?>

                                                    <?php if ( check_usuario_inscrito_evento( get_the_ID() ) ) : ?>
                                                        <span class="post-type-tag inscricao-tag p-2 ml-2">
                                                            <i class="fa fa-check-circle" aria-hidden="true"></i> Inscrito
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                                        
                                            <div class="col-12 col-md-2 mt-2 p-0">
                                                <?php 
                                                    global $wpdb;
                                                    $l = 0;
                                                    $postid = get_the_id();
                                                    $clientip  = get_client_ip();
                                                    $row1 = $wpdb->get_results( "SELECT id FROM $wpdb->post_like_table WHERE postid = '$postid' AND clientip = '$clientip'");
                                                    if(!empty($row1)){
                                                        $l = 1;
                                                    }
                                                    $totalrow1 = $wpdb->get_results( "SELECT id FROM $wpdb->post_like_table WHERE postid = '$postid'");
                                                    $total_like1 = $wpdb->num_rows;
                                                ?>

                                                <div class="post_like">
                                                    <a class="pp_like <?php if($l==1) {echo "likes "; } ?>d-flex flex-column justify-content-center align-items-center" id="pp_like_<?php echo get_the_id(); ?>" href="#" data-id="<?php echo get_the_id(); ?>">
                                                        <img src="<?php echo esc_url( get_template_directory_uri() . '/img/icone-likes.svg' ); ?>" alt="like">
                                                        <span><?php echo $total_like1; ?> <?php echo $total_like1 == 1 ? 'Like' : 'Likes'; ?></span>
                                                    </a>
                                                </div> 
                                            </div>
                                        </div>
                                    </div>
                                </div>  
                            </div>
                        </div>
                    <?php endwhile; ?>
                    <!-- end of the loop -->
                </div>
            
                <div class="container mt-4 eventos-paginacao">
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="pagination-prog text-center">
                                <?php wp_pagenavi( array( 'query' => $the_query ) ); ?>
                            </div>
                        </div>
                    </div>
                </div>
            
                <?php wp_reset_postdata(); ?>
            
            <?php elseif(!$the_query && isset($_GET['filtro'])): ?>
                <div class="no-results">
                    <h2 class="search-title">
                        <span class="azul-claro-acervo"><strong>0</strong></span><strong> 
                            resultados</strong>
                    </h2>
                    <img src="https://educacao.sme.prefeitura.sp.gov.br/wp-content/themes/sme-portal-institucional/img/search-empty.png" alt="Imagem ilustrativa para nenhum resultado de busca encontrado" class="img-fluid">
                    <p>Nenhum evento encontrado para os filtros informados</p>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>

    jQuery(document).ready(function() {
        
        const params = new URLSearchParams(window.location.search);
        let target = params.get('tab') ? 'inscricoes' : 'eventos';
        const expandirFiltros = sessionStorage.getItem(`expandir-filtro-${target}`);

            if (params.toString().length > 0) {
                jQuery('html, body').animate({
                    scrollTop: jQuery('#filtro-eventos').offset().top - 20
                }, 500);
            }

        if ( expandirFiltros ) {
            toggleFiltrosEventos(target);
        }

        jQuery('.expandir-filtros').on('click', function () {
            let target = jQuery(this).data('target');
            console.log(target)
            toggleFiltrosEventos(target)
        })

        // Função para ocultar e exibir os campos adicionais no filtro de eventos
        function toggleFiltrosEventos(target) {

            let $filtrosContainer =  jQuery(`.mais-filtros-${target}`);
            let $btnExpandirFiltros = jQuery('.expandir-filtros i');
            
            if ($filtrosContainer.hasClass('filtros-ativos')) {
                $filtrosContainer.slideUp(300).removeClass('filtros-ativos')
                $btnExpandirFiltros.removeClass('fa-angle-up').addClass('fa-angle-down');
                sessionStorage.removeItem(`expandir-filtro-${target}`)
            } else {
                $filtrosContainer.slideDown(300).addClass('filtros-ativos');
                $btnExpandirFiltros.removeClass('fa-angle-down').addClass('fa-angle-up');
                sessionStorage.setItem(`expandir-filtro-${target}`, true);
            }
        }

        // Inicializa o Select2
        jQuery('.select-local, .select2-search').select2({
            placeholder: "Digite ou selecione um local",
            allowClear: true,
            width: '100%',
            language: {
                noResults: function() {
                    return "Nenhum local encontrado";
                },
                searching: function() {
                    return "Buscando…";
                },
                inputTooShort: function() {
                    return "Digite pelo menos um caractere";
                },
            }
        });

        // Inicializa o Select2 o campo Tipo de Evento
        jQuery('#tipo-evento-ativo, #tipo-evento-encerrado').select2({
            placeholder: "Tipo de Evento",
            allowClear: true,
            width: '100%',
            language: {
                noResults: function() {
                    return "Nenhum tipo de evento encontrado";
                },
                searching: function() {
                    return "Buscando…";
                },
                inputTooShort: function() {
                    return "Digite pelo menos um caractere";
                },
            }
        }); 

        const subtiposPorTipo = <?php echo wp_json_encode( $mapa_subtipos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;

        function placeholderSubtipo(tipoId, opcoes) {
            if (!tipoId) {
                return 'Selecione primeiro um Tipo de Evento';
            }
            return Object.keys(opcoes).length ? 'Subtipo(s) de evento' : 'Nenhum subtipo associado a este tipo';
        }

        function inicializarSubtipo(campo, tipoId, opcoes) {
            campo.select2({
                placeholder: placeholderSubtipo(tipoId, opcoes),
                allowClear: true,
                closeOnSelect: false,
                dropdownParent: campo.closest('.subtipo-evento-controle'),
                dropdownCssClass: 'subtipos-evento-dropdown',
                width: '100%',
                language: {
                    noResults: function () {
                        return 'Nenhum subtipo de evento encontrado';
                    }
                }
            });
        }

        jQuery('.select-subtipo-evento').each(function () {
            const campo = jQuery(this);
            const tipoId = campo.closest('form').find('.select-tipo-evento').val();
            inicializarSubtipo(campo, tipoId, subtiposPorTipo[tipoId] || {});
        });

        jQuery('.select-tipo-evento').on('change', function () {
            const tipoId = jQuery(this).val();
            const opcoes = subtiposPorTipo[tipoId] || {};
            const campo = jQuery(this).closest('form').find('.select-subtipo-evento');

            campo.select2('destroy');
            campo.empty();
            Object.entries(opcoes).forEach(function ([id, nome]) {
                campo.append(new Option(nome, id));
            });
            campo.prop('disabled', !tipoId || !Object.keys(opcoes).length);
            inicializarSubtipo(campo, tipoId, opcoes);
            campo.val([]).trigger('change');
        });

        jQuery('.tab-pane.active .select2-search').trigger('change.select2');

        // Validação de datas
        jQuery('.filtro-sorteios').on('submit', function(e) {
            const form = jQuery(this);

            const nomeEvento = form.find('input[name="nome-evento"]').val().trim();
            const dataInicio = form.find('input[name="dataInicio"]').val();
            const dataFim = form.find('input[name="dataFim"]').val();
            const local = form.find('select[name="local"]').val();
            const tipoEvento = form.find('select[name="tipo-evento"]').val();

            const errorMsgData = form.find('.dataError');   // mensagens de data
            const errorMsgField = form.find('.fieldError'); // mensagens gerais
            const inputInicio = form.find('input[name="dataInicio"]');
            const inputFim = form.find('input[name="dataFim"]');

            // Reset de erros visuais
            errorMsgData.hide();
            errorMsgField.hide();
            inputInicio.removeClass('is-invalid');
            inputFim.removeClass('is-invalid');

            let hasError = false;

            // 1. Pelo menos um campo deve ser preenchido
            if (!nomeEvento && !dataInicio && !dataFim && !local && !tipoEvento) {
                hasError = true;
                errorMsgField.text("Preencha ao menos um dos campos do formulário.").show();
            }

            // 2. Se preencher apenas uma das datas → erro
            if ((dataInicio && !dataFim) || (!dataInicio && dataFim)) {
                hasError = true;
                errorMsgData.text("Preencha as duas datas.").show();
                if (!dataInicio) inputInicio.addClass('is-invalid');
                if (!dataFim) inputFim.addClass('is-invalid');
            }

            // 3. Se ambas preenchidas, validar intervalo
            if (dataInicio && dataFim) {
                const inicio = new Date(dataInicio);
                const fim = new Date(dataFim);

                if (inicio > fim) {
                    hasError = true;
                    errorMsgData.text("A data de início não pode ser maior que a final.").show();
                    inputInicio.addClass('is-invalid');
                    inputFim.addClass('is-invalid');
                }
            }

            if (hasError) {
                e.preventDefault(); // Impede envio
            }
        });

        jQuery('button[data-tab]').on('click', function (e) {
            e.preventDefault();

            const tab = jQuery(this).data('tab');
            const params = new URLSearchParams(window.location.search);
            const page =  jQuery('.tab-pane.active form').attr('action');

            // Remove valores anteriores antes de copiar a seleção atual do formulário.
            params.delete('tipo-evento');
            params.delete('subtipo-evento');
            Array.from(params.keys()).forEach(function (chave) {
                if (chave.startsWith('subtipo-evento[')) {
                    params.delete(chave);
                }
            });

            jQuery('.tab-pane.active form').not('[type="hidden"]').serializeArray().forEach(field => {
                if (field.value) {
                    if (field.name === 'subtipo-evento[]') {
                        params.append(field.name, field.value);
                    } else {
                        params.set(field.name, field.value);
                    }
                }
            });

            if (tab === 'inscricoes-abertas') {
                params.delete('tab');
                params.set('filtro', 'aberto');

                return window.location.href = `${jQuery(this).data('target')}?${params.toString()}`;
            }

            if (tab === 'inscricoes-encerradas') {
                params.delete('tab');
                params.set('filtro', 'encerrado');

                return window.location.href = `${jQuery(this).data('target')}?${params.toString()}`;
            }

            if (tab === 'minhas-inscricoes') {
                return window.location.href = jQuery(this).data('target');
            }

            window.location.href = `${page}?${params.toString()}`;
        });

    });

</script>
