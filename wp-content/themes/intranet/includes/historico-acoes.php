<?php
/** Histórico de ações dos editores. Valores anteriores vivem apenas na requisição. */
class SME_Historico_Acoes {
    private const CRIACAO_PENDENTE = '_sme_historico_criacao_pendente';
    private static $antes = [];
    private static $tocados = [];
    private static $envios = [];
    private static $salvamentos = [];
    private static $copias_em_andamento = [];
    private static $posts_duplicados = [];
    private static $estrutura_disponivel = null;

    public static function iniciar() {
        add_action( 'admin_init', [ __CLASS__, 'instalar' ] );
        add_action( 'pre_post_update', [ __CLASS__, 'antes_post' ], 1, 2 );
        add_action( 'acf/save_post', [ __CLASS__, 'capturar' ], 1 );
        add_action( 'wp_after_insert_post', [ __CLASS__, 'inserido' ], 999, 4 );
        foreach ( [ 'add', 'update', 'delete' ] as $operacao ) {
            add_filter( $operacao . '_post_metadata', [ __CLASS__, 'antes_metadado' ], 1, 3 );
        }
        add_action( 'add_term_relationship', [ __CLASS__, 'antes_termos' ], 1, 3 );
        add_action( 'delete_term_relationships', [ __CLASS__, 'antes_termos' ], 1, 3 );
        add_action( 'sme_email_sorteio_enviado', [ __CLASS__, 'email_enviado' ], 10, 3 );
        // Persiste antes de o WordPress liberar os buffers da resposta AJAX.
        add_action( 'shutdown', [ __CLASS__, 'finalizar' ], 0 );
        add_action( 'add_meta_boxes', [ __CLASS__, 'adicionar_postbox' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'scripts' ] );
        add_action( 'wp_ajax_sme_historico_acoes', [ __CLASS__, 'consultar' ] );
        add_action( 'duplicate_post_pre_copy', [ __CLASS__, 'antes_duplicacao' ], 1, 3 );
        // Executa após a cópia dos campos/taxonomias, tanto no Yoast 4.5 como no 4.6+.
        add_action( 'duplicate_post_post_copy', [ __CLASS__, 'apos_duplicacao' ], 999, 4 );
        add_filter( 'duplicate_post_excludelist_filter', [ __CLASS__, 'excluir_marcadores_da_copia' ] );
    }

    public static function instalar() {
        if ( !current_user_can( 'edit_posts' ) ) {
            return false;
        }
        // Permite que a tabela seja provisionada pelo DBA sem conceder DDL à aplicação.
        if ( self::estrutura_disponivel() ) {
            if ( get_option( 'sme_historico_acoes_versao' ) !== '1' ) {
                update_option( 'sme_historico_acoes_versao', '1', false );
            }
            return true;
        }
        global $wpdb;
        if ( !function_exists( 'dbDelta' ) ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }
        $tabela = $wpdb->prefix . 'historico_acoes';
        $charset = $wpdb->get_charset_collate();
        // O editor recebe uma mensagem própria; não exibe erros SQL/credenciais.
        $suprimidos = $wpdb->suppress_errors( true );
        dbDelta( "CREATE TABLE $tabela (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            usuario varchar(250) NOT NULL,
            acao varchar(60) NOT NULL,
            detalhes longtext NOT NULL,
            data_gmt datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY post_historico (post_id,id)
        ) $charset;" );
        $wpdb->suppress_errors( $suprimidos );
        self::$estrutura_disponivel = null;
        if ( self::estrutura_disponivel() ) {
            update_option( 'sme_historico_acoes_versao', '1', false );
            return true;
        }
        return false;
    }

    private static function estrutura_disponivel() {
        if ( self::$estrutura_disponivel === null ) {
            global $wpdb;
            $tabela = $wpdb->prefix . 'historico_acoes';
            self::$estrutura_disponivel = $wpdb->get_var( $wpdb->prepare(
                'SHOW TABLES LIKE %s', $wpdb->esc_like( $tabela )
            ) ) === $tabela;
        }
        return self::$estrutura_disponivel;
    }

    private static function permitido( $post_id ) {
        return is_numeric( $post_id ) && $post_id > 0
            && in_array( get_post_type( $post_id ), [ 'post', 'cortesias' ], true )
            && get_current_user_id() && current_user_can( 'edit_post', $post_id )
            && !wp_is_post_revision( $post_id ) && !wp_is_post_autosave( $post_id );
    }

    private static function requisicao_editor() {
        return is_admin() && ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'POST'
            && !( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
            && !( defined( 'DOING_CRON' ) && DOING_CRON );
    }

    public static function registrar( $post_id, $acao, array $detalhes = [], $data_gmt = null ) {
        if ( !self::permitido( $post_id ) || !self::estrutura_disponivel() ) {
            return false;
        }
        global $wpdb;
        $usuario = wp_get_current_user();
        $json = wp_json_encode( $detalhes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        if ( false === $json ) {
            return false;
        }
        return false !== $wpdb->insert( $wpdb->prefix . 'historico_acoes', [
            'post_id' => (int) $post_id,
            'user_id' => $usuario->ID,
            'usuario' => $usuario->display_name ?: $usuario->user_login,
            'acao' => $acao,
            'detalhes' => $json,
            'data_gmt' => $data_gmt ?: current_time( 'mysql', true ),
        ], [ '%d', '%d', '%s', '%s', '%s', '%s' ] );
    }

    public static function excluir_marcadores_da_copia( $chaves ) {
        return array_values( array_unique( array_merge( (array) $chaves, [ self::CRIACAO_PENDENTE ] ) ) );
    }

    public static function antes_duplicacao( $post, $status = '', $parent_id = '' ) {
        if ( !is_admin() || !get_current_user_id() || !is_object( $post ) || empty( $post->ID )
            || !in_array( $post->post_type ?? '', [ 'post', 'cortesias' ], true ) ) {
            return;
        }
        $id = (int) $post->ID;
        self::$copias_em_andamento[$id] = ( self::$copias_em_andamento[$id] ?? 0 ) + 1;
    }

    public static function apos_duplicacao( $new_post_id, $post, $status = '', $parent_id = '' ) {
        if ( !is_object( $post ) || empty( $post->ID ) ) {
            return;
        }
        $origem_id = (int) $post->ID;
        if ( empty( self::$copias_em_andamento[$origem_id] ) ) {
            return;
        }
        if ( --self::$copias_em_andamento[$origem_id] <= 0 ) {
            unset( self::$copias_em_andamento[$origem_id] );
        }
        if ( is_wp_error( $new_post_id ) || !is_numeric( $new_post_id ) || $new_post_id < 1 || (int) $new_post_id === $origem_id ) {
            return;
        }
        $new_post_id = (int) $new_post_id;
        if ( isset( self::$posts_duplicados[$new_post_id] ) ) {
            return;
        }
        self::$posts_duplicados[$new_post_id] = true;
        unset( self::$antes[$new_post_id], self::$tocados[$new_post_id], self::$salvamentos[$new_post_id] );
        if ( !self::permitido( $new_post_id ) || get_post_type( $new_post_id ) !== $post->post_type
            || get_post_meta( $new_post_id, '_dp_is_rewrite_republish_copy', true ) ) {
            return;
        }
        // Proteção adicional caso outro copiador tenha incluído o marcador interno.
        delete_post_meta( $new_post_id, self::CRIACAO_PENDENTE );
        $copia = get_post( $new_post_id );
        $detalhes = [
            'origem_id' => $origem_id,
            'origem_titulo' => (string) $post->post_title,
            'copia_id' => $new_post_id,
            'copia_titulo' => (string) $copia->post_title,
            'status' => $copia->post_status,
        ];
        $data_gmt = current_time( 'mysql', true );
        // Usa o usuário atual e a hora da operação, mesmo quando o plugin copia autor/data.
        self::registrar( $origem_id, 'duplicou', $detalhes, $data_gmt );
        self::registrar( $new_post_id, 'criado_por_duplicacao', $detalhes, $data_gmt );
    }

    public static function antes_metadado( $check, $post_id, $chave ) {
        // Locks e referências internas do ACF não representam alterações do editor.
        if ( !in_array( $chave, [ '_edit_lock', '_edit_last', self::CRIACAO_PENDENTE ], true ) ) {
            self::capturar( $post_id );
            if ( isset( self::$antes[$post_id] ) ) {
                self::$tocados[$post_id]['meta:' . $chave] = true;
            }
        }
        return $check;
    }

    public static function antes_post( $post_id, $dados ) {
        self::capturar( $post_id );
        if ( !isset( self::$antes[$post_id] ) ) {
            return;
        }
        foreach ( $dados as $campo => $valor ) {
            $chave = 'post:' . $campo;
            if ( isset( self::$antes[$post_id]['valores'][$chave] ) && self::$antes[$post_id]['valores'][$chave]['valor'] !== (string) $valor ) {
                self::$tocados[$post_id][$chave] = true;
            }
        }
    }

    public static function antes_termos( $post_id, $ids, $taxonomia ) {
        self::capturar( $post_id );
        if ( isset( self::$antes[$post_id] ) ) {
            self::$tocados[$post_id]['tax:' . $taxonomia] = true;
        }
    }

    public static function capturar( $post_id ) {
        if ( self::$copias_em_andamento || isset( self::$posts_duplicados[$post_id] ) ) {
            return;
        }
        if ( !self::requisicao_editor() || isset( self::$antes[$post_id] ) || !self::permitido( $post_id ) ) {
            return;
        }
        // O sorteio tem seu próprio registro; mudanças derivadas não são edições manuais.
        if ( ( $_POST['action'] ?? '' ) === 'sortear' ) {
            return;
        }
        self::$antes[$post_id] = self::snapshot( $post_id );
    }

    public static function inserido( $post_id, $post, $update, $post_antes ) {
        if ( self::$copias_em_andamento || isset( self::$posts_duplicados[$post_id] ) ) {
            return;
        }
        if ( !$update && $post->post_status === 'auto-draft' && self::permitido( $post_id ) ) {
            // Autosaves podem transformar auto-draft em draft antes do primeiro clique.
            // Este marcador não gera histórico ao abrir o editor ou salvar automaticamente.
            add_post_meta( $post_id, self::CRIACAO_PENDENTE, '1', true );
            return;
        }
        if ( self::requisicao_editor() && self::permitido( $post_id ) && $post->post_status !== 'auto-draft' ) {
            self::$salvamentos[$post_id] = true;
            if ( !$update ) {
                $antes = self::snapshot( $post_id );
                $antes['status'] = 'auto-draft';
                self::$antes[$post_id] = $antes;
            }
        }
    }

    private static function snapshot( $post_id ) {
        $post = get_post( $post_id );
        $valores = [];
        foreach ( [
            'post_title' => 'Título', 'post_content' => 'Conteúdo', 'post_excerpt' => 'Resumo',
            'post_author' => 'Autor', 'post_status' => 'Status', 'post_name' => 'Slug',
            'post_date' => 'Data de publicação', 'post_parent' => 'Página superior',
            'menu_order' => 'Ordem', 'comment_status' => 'Comentários', 'ping_status' => 'Pingbacks',
        ] as $campo => $rotulo ) {
            $valores['post:' . $campo] = [ 'grupo' => 'Publicação', 'campo' => $rotulo, 'valor' => (string) $post->$campo, 'formato' => $campo === 'post_date' ? 'data_hora' : '' ];
        }
        $mapa = self::mapa_acf( $post_id );
        $meta = get_post_meta( $post_id );
        foreach ( $meta as $chave => $lista ) {
            $descricao = self::descrever_meta( $chave, $mapa );
            if ( !$descricao ) {
                continue;
            }
            $valores['meta:' . $chave] = $descricao + [ 'valor' => array_map( 'maybe_unserialize', $lista ) ];
            if ( in_array( $descricao['formato'] ?? '', [ 'responsavel', 'usuario' ], true ) || strpos( $descricao['formato'] ?? '', 'termo:' ) === 0 ) {
                $valores['meta:' . $chave]['texto'] = self::texto_valor( $valores['meta:' . $chave]['valor'], $descricao['formato'] );
            }
        }
        foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomia ) {
            $termos = wp_get_object_terms( $post_id, $taxonomia->name, [ 'fields' => 'names' ] );
            if ( !is_wp_error( $termos ) ) {
                sort( $termos, SORT_STRING );
                $valores['tax:' . $taxonomia->name] = [ 'grupo' => 'Publicação', 'campo' => $taxonomia->label, 'valor' => $termos ];
            }
        }
        return [ 'status' => $post->post_status, 'criacao_pendente' => get_post_meta( $post_id, self::CRIACAO_PENDENTE, true ) === '1', 'valores' => $valores ];
    }

    private static function mapa_acf( $post_id ) {
        $mapa = [];
        if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
            foreach ( acf_get_field_groups( [ 'post_id' => $post_id ] ) as $grupo ) {
                self::mapear_campos( acf_get_fields( $grupo ) ?: [], $grupo['title'], '', '', $mapa );
            }
        }
        return apply_filters( 'sme_historico_mapa_meta', $mapa, $post_id );
    }

    /** Descobre grupos, acordeons e subcampos sem depender das chaves de um ambiente. */
    public static function mapear_campos( array $campos, $grupo, $prefixo, $caminho, array &$mapa ) {
        $secao = $grupo;
        foreach ( $campos as $campo ) {
            $tipo = $campo['type'] ?? '';
            if ( in_array( $tipo, [ 'accordion', 'tab' ], true ) ) {
                $secao = !empty( $campo['endpoint'] ) ? $grupo : $grupo . ' / ' . ( $campo['label'] ?? '' );
                continue;
            }
            if ( empty( $campo['name'] ) || in_array( $tipo, [ 'message', 'shortcode_display' ], true ) ) {
                continue;
            }
            $nome = $prefixo . preg_quote( $campo['name'], '~' );
            $rotulo = $caminho . ( !empty( $campo['label'] ) ? $campo['label'] : $campo['name'] );
            $opcoes = $campo['choices'] ?? [];
            $booleano = $tipo === 'true_false' || (
                isset( $opcoes[0], $opcoes[1] ) && is_string( $opcoes[0] ) && is_string( $opcoes[1] )
                && preg_match( '/^n[ãa]o$/iu', trim( $opcoes[0] ) ) && preg_match( '/^sim$/iu', trim( $opcoes[1] ) )
            );
            // Não arquiva senhas eventualmente configuradas como campos do editor.
            $formatos = [ 'date_picker' => 'data', 'date_time_picker' => 'data_hora', 'time_picker' => 'hora' ];
            $formato = $booleano ? 'booleano' : ( $formatos[$tipo] ?? '' );
            if ( $campo['name'] === 'local' ) {
                $formato = 'termo:post_tag';
            } elseif ( $tipo === 'taxonomy' && !empty( $campo['taxonomy'] ) && is_string( $campo['taxonomy'] ) ) {
                $formato = 'termo:' . $campo['taxonomy'];
            } elseif ( $tipo === 'user' || $campo['name'] === 'responsavel_noticia' ) {
                $formato = 'usuario';
            }
            $mapa[] = [ 'padrao' => '~^' . $nome . '$~D', 'grupo' => $secao, 'campo' => $rotulo, 'ignorar' => $tipo === 'password', 'formato' => $formato ];
            $filho = $nome . ( in_array( $tipo, [ 'repeater', 'flexible_content' ], true ) ? '_[0-9]+_' : '_' );
            if ( !empty( $campo['sub_fields'] ) ) {
                self::mapear_campos( $campo['sub_fields'], $secao, $filho, $rotulo . ' / ', $mapa );
            }
            foreach ( $campo['layouts'] ?? [] as $layout ) {
                self::mapear_campos( $layout['sub_fields'] ?? [], $secao, $filho, $rotulo . ' / ', $mapa );
            }
        }
    }

    public static function descrever_meta( $chave, array $mapa ) {
        if ( self::identificador_premio( $chave ) ) {
            return null;
        }
        foreach ( $mapa as $campo ) {
            if ( preg_match( $campo['padrao'], $chave ) ) {
                if ( $campo['ignorar'] ) {
                    return null;
                }
                $rotulo = $campo['campo'];
                if ( preg_match_all( '/_([0-9]+)(?=_|$)/', $chave, $linhas ) ) {
                    $rotulo .= ' (linha ' . implode( ' / ', array_map( function ( $linha ) { return (int) $linha + 1; }, $linhas[1] ) ) . ')';
                }
                return [ 'grupo' => $campo['grupo'], 'campo' => $rotulo, 'formato' => $campo['formato'] ?? '' ];
            }
        }
        if ( $chave === 'responsavel_noticia' ) {
            return [ 'grupo' => 'Atribuir responsável', 'campo' => 'Responsável pela notícia', 'formato' => 'usuario' ];
        }
        $conhecidos = [ '_thumbnail_id' => 'Imagem destacada', '_wp_page_template' => 'Modelo da página', 'exibe_resultado_pagina' => 'Divulgação do resultado', 'local' => 'Local' ];
        if ( isset( $conhecidos[$chave] ) ) {
            $formatos = [ '_thumbnail_id' => 'imagem', 'exibe_resultado_pagina' => 'booleano', 'local' => 'termo:post_tag' ];
            return [ 'grupo' => $chave === 'local' ? 'Informações do Evento e do Sorteio' : 'Publicação', 'campo' => $conhecidos[$chave], 'formato' => $formatos[$chave] ?? '' ];
        }
        if ( strpos( $chave, '_responsavel_entrega_' ) === 0 ) {
            $sessao = substr( $chave, strlen( '_responsavel_entrega_' ) );
            return [ 'grupo' => 'Responsável pela entrega', 'campo' => 'Sessão: ' . str_replace( '_', ' / ', $sessao ), 'formato' => 'responsavel' ];
        }
        // Metadados privados de plugins (tokens, locks, caches) não são campos editoriais.
        return null;
    }

    public static function diferencas( array $antes, array $depois ) {
        $alteracoes = [];
        foreach ( array_unique( array_merge( array_keys( $antes ), array_keys( $depois ) ) ) as $chave ) {
            $antigo = $antes[$chave]['valor'] ?? null;
            $novo = $depois[$chave]['valor'] ?? null;
            // Um campo vazio criado pelo ACF não representa alteração de conteúdo.
            if ( $antigo === $novo || ( self::vazio( $antigo ) && self::vazio( $novo ) ) ) {
                continue;
            }
            $descricao = $depois[$chave] ?? $antes[$chave];
            $formato = $descricao['formato'] ?? '';
            // Não mostra datas iguais quando só mudam os segundos omitidos na interface.
            if ( in_array( $formato, [ 'data', 'data_hora', 'hora' ], true ) && self::texto_valor( $antigo, $formato ) === self::texto_valor( $novo, $formato ) ) {
                continue;
            }
            $alteracoes[] = [ 'chave' => $chave, 'grupo' => $descricao['grupo'], 'campo' => $descricao['campo'], 'antes' => $antigo, 'depois' => $novo, 'formato' => $descricao['formato'] ?? '' ];
            if ( isset( $antes[$chave]['texto'] ) || isset( $depois[$chave]['texto'] ) ) {
                $indice = count( $alteracoes ) - 1;
                $alteracoes[$indice]['antes_texto'] = $antes[$chave]['texto'] ?? '(vazio)';
                $alteracoes[$indice]['depois_texto'] = $depois[$chave]['texto'] ?? '(vazio)';
            }
        }
        return $alteracoes;
    }

    private static function vazio( $valor ) {
        return $valor === null || $valor === '' || $valor === [] || $valor === [ '' ] || $valor === [ null ];
    }

    private static function identificador_premio( $chave ) {
        return preg_match( '/^(?:meta:)?evento_premios_[0-9]+_data$/D', $chave ) === 1;
    }

    /** Remove chaves técnicas e prioriza o campo ACF sobre taxonomias duplicadas. */
    private static function remover_duplicidades( array $alteracoes, array $mapa_acf = [] ) {
        $alteracoes = array_values( array_filter( $alteracoes, function ( $alteracao ) {
            return !self::identificador_premio( $alteracao['chave'] ?? '' );
        } ) );
        foreach ( $alteracoes as &$alteracao ) {
            if ( empty( $alteracao['formato'] ) && strpos( $alteracao['chave'] ?? '', 'meta:' ) === 0 ) {
                $descricao = self::descrever_meta( substr( $alteracao['chave'], 5 ), $mapa_acf );
                $alteracao['formato'] = $descricao['formato'] ?? '';
            }
        }
        unset( $alteracao );
        return array_values( array_filter( $alteracoes, function ( $candidata ) use ( $alteracoes ) {
            if ( strpos( $candidata['chave'] ?? '', 'tax:' ) !== 0 ) {
                return true;
            }
            $formato = 'termo:' . substr( $candidata['chave'], 4 );
            foreach ( $alteracoes as $campo ) {
                if ( strpos( $campo['chave'] ?? '', 'meta:' ) !== 0 || ( $campo['formato'] ?? '' ) !== $formato ) {
                    continue;
                }
                $igual = true;
                foreach ( [ 'antes', 'depois' ] as $momento ) {
                    $texto_acf = $campo[$momento . '_texto'] ?? self::texto_valor( $campo[$momento] ?? null, $formato );
                    $texto_taxonomia = self::texto_valor( $candidata[$momento] ?? null );
                    $nomes_acf = explode( "\n", $texto_acf );
                    $nomes_taxonomia = explode( "\n", $texto_taxonomia );
                    sort( $nomes_acf, SORT_STRING );
                    sort( $nomes_taxonomia, SORT_STRING );
                    if ( $nomes_acf !== $nomes_taxonomia ) {
                        $igual = false;
                        break;
                    }
                }
                if ( $igual ) {
                    return false;
                }
            }
            return true;
        } ) );
    }

    public static function email_enviado( $post_id, $inscricao_id, $tipo ) {
        if ( !self::requisicao_editor() || !self::permitido( $post_id ) || !in_array( $tipo, [ 'vencedor', 'instrucoes' ], true ) ) {
            return;
        }
        $chave = $post_id . ':' . $tipo;
        if ( !isset( self::$envios[$chave] ) ) {
            self::$envios[$chave] = [ 'post_id' => $post_id, 'tipo' => $tipo, 'ids' => [], 'data_gmt' => current_time( 'mysql', true ) ];
        }
        self::$envios[$chave]['ids'][(int) $inscricao_id] = (int) $inscricao_id;
    }

    public static function finalizar() {
        $pendentes = self::$antes;
        $tocados = self::$tocados;
        $salvamentos = self::$salvamentos;
        self::$antes = [];
        self::$tocados = [];
        self::$salvamentos = [];
        foreach ( $pendentes as $post_id => $antes ) {
            if ( !self::permitido( $post_id ) ) {
                continue;
            }
            $depois = self::snapshot( $post_id );
            if ( in_array( $depois['status'], [ 'auto-draft', 'trash' ], true ) ) {
                continue;
            }
            $criado = $antes['status'] === 'auto-draft' || ( !empty( $antes['criacao_pendente'] ) && isset( $salvamentos[$post_id] ) );
            $publicado = $antes['status'] !== 'publish' && $depois['status'] === 'publish';
            if ( $criado ) {
                if ( self::registrar( $post_id, 'criou', [ 'status' => $depois['status'] ] ) ) {
                    delete_post_meta( $post_id, self::CRIACAO_PENDENTE );
                }
            }
            if ( $publicado ) {
                self::registrar( $post_id, 'publicou' );
            }
            if ( !$criado ) {
                $alteracoes = self::diferencas( $antes['valores'], $depois['valores'] );
                // Não atribui ao usuário alterações em outros campos feitas por outra requisição.
                $alteracoes = array_values( array_filter( $alteracoes, function ( $item ) use ( $tocados, $post_id ) {
                    return isset( $tocados[$post_id][$item['chave']] );
                } ) );
                if ( $publicado ) {
                    $alteracoes = array_values( array_filter( $alteracoes, function ( $item ) { return $item['chave'] !== 'post:post_status'; } ) );
                }
                $alteracoes = self::remover_duplicidades( $alteracoes );
                $divulgacao = ( $_POST['action'] ?? '' ) === 'exibir_lista_pagina';
                if ( $alteracoes ) {
                    self::registrar( $post_id, $divulgacao ? 'divulgacao' : 'alterou', [ 'alteracoes' => $alteracoes ] );
                }
            }
        }
        $envios = self::$envios;
        self::$envios = [];
        foreach ( $envios as $envio ) {
            self::registrar( $envio['post_id'], $envio['tipo'] === 'vencedor' ? 'confirmacao' : 'instrucoes', [
                'inscricoes' => array_values( $envio['ids'] ), 'quantidade' => count( $envio['ids'] ),
            ], $envio['data_gmt'] );
        }
        self::$copias_em_andamento = [];
        self::$posts_duplicados = [];
    }

    public static function adicionar_postbox() {
        add_meta_box( 'sme-historico-acoes', 'Histórico de alterações', [ __CLASS__, 'postbox' ], [ 'post', 'cortesias' ], 'normal', 'default' );
    }

    public static function postbox( $post ) {
        if ( !self::permitido( $post->ID ) ) {
            return;
        }
        echo '<div id="sme-historico-conteudo" data-post-id="' . esc_attr( $post->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'sme_historico_' . $post->ID ) ) . '">';
        self::renderizar( $post->ID, 1 );
        echo '</div>';
    }

    public static function scripts( $hook ) {
        $tela = get_current_screen();
        if ( in_array( $hook, [ 'post.php', 'post-new.php' ], true ) && $tela && in_array( $tela->post_type, [ 'post', 'cortesias' ], true ) ) {
            wp_enqueue_script( 'sme-historico-acoes', get_template_directory_uri() . '/js/historico-acoes.js', [ 'jquery' ], '1.0.0', true );
        }
    }

    public static function consultar() {
        $post_id = absint( $_GET['post_id'] ?? 0 );
        check_ajax_referer( 'sme_historico_' . $post_id );
        if ( !self::permitido( $post_id ) ) {
            wp_send_json_error( [ 'msg' => 'Permissão negada.' ], 403 );
        }
        ob_start();
        self::renderizar( $post_id, max( 1, absint( $_GET['pagina'] ?? 1 ) ) );
        wp_send_json_success( [ 'html' => ob_get_clean() ] );
    }

    private static function renderizar( $post_id, $pagina ) {
        if ( !self::estrutura_disponivel() ) {
            echo '<p role="alert"><strong>Histórico indisponível.</strong> A tabela de armazenamento ainda não foi criada. Solicite ao administrador a instalação da tabela para começar a registrar as ações.</p>';
            return;
        }
        global $wpdb;
        $limite = 20;
        $offset = ( $pagina - 1 ) * $limite;
        $linhas = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}historico_acoes WHERE post_id = %d ORDER BY id DESC LIMIT %d OFFSET %d",
            $post_id, $limite + 1, $offset
        ) );
        if ( !$linhas ) {
            echo '<p>Nenhuma ação registrada.</p>';
            return;
        }
        $mais = count( $linhas ) > $limite;
        $mapa_acf = self::mapa_acf( $post_id );
        $rotulos = [ 'criou' => get_post_type( $post_id ) === 'cortesias' ? 'Criou a cortesia' : 'Criou o sorteio', 'publicou' => 'Publicou', 'alterou' => 'Alterou informações', 'sorteou' => 'Sorteou', 'resorteou' => 'Resorteou', 'confirmacao' => 'Enviou confirmação de presença', 'instrucoes' => 'Enviou instruções', 'divulgacao' => 'Alterou divulgação de resultado' ];
        echo '<p>Horários de Brasília. Histórico disponível a partir da implantação.</p><table class="widefat striped"><thead><tr><th>Login</th><th>Ações Realizadas</th><th>Data</th></tr></thead><tbody>';
        $exibidos = 0;
        foreach ( array_slice( $linhas, 0, $limite ) as $linha ) {
            $detalhes = json_decode( $linha->detalhes, true ) ?: [];
            if ( !empty( $detalhes['alteracoes'] ) ) {
                $detalhes['alteracoes'] = self::remover_duplicidades( $detalhes['alteracoes'], $mapa_acf );
                if ( !$detalhes['alteracoes'] && $linha->acao === 'alterou' ) {
                    continue;
                }
            }
            $exibidos++;
            $data = new DateTimeImmutable( $linha->data_gmt, new DateTimeZone( 'UTC' ) );
            $rotulo_acao = $rotulos[$linha->acao] ?? $linha->acao;
            if ( $linha->acao === 'duplicou' ) {
                $rotulo_acao = get_post_type( $post_id ) === 'cortesias' ? 'Duplicou a Ordem de Inscrição' : 'Duplicou o sorteio';
            } elseif ( $linha->acao === 'criado_por_duplicacao' ) {
                $rotulo_acao = get_post_type( $post_id ) === 'cortesias' ? 'Ordem de Inscrição criada por duplicação' : 'Sorteio criado por duplicação';
                if ( ( $detalhes['status'] ?? '' ) === 'draft' ) {
                    $rotulo_acao .= ' como rascunho';
                }
            }
            if ( $linha->acao === 'criou' && ( $detalhes['status'] ?? '' ) === 'draft' ) {
                $rotulo_acao .= ' como rascunho';
            }
            echo '<tr><td>' . esc_html( $linha->usuario ) . '</td><td>' . esc_html( $rotulo_acao );
            if ( $linha->acao === 'duplicou' ) {
                echo '<br>Cópia criada: ' . self::referencia_publicacao( $detalhes['copia_id'] ?? 0, $detalhes['copia_titulo'] ?? '', 'Abrir cópia' );
            } elseif ( $linha->acao === 'criado_por_duplicacao' ) {
                echo '<br>Origem: ' . self::referencia_publicacao( $detalhes['origem_id'] ?? 0, $detalhes['origem_titulo'] ?? '', 'Abrir original' );
            }
            if ( !empty( $detalhes['alteracoes'] ) ) {
                $grupos = array_unique( array_column( $detalhes['alteracoes'], 'grupo' ) );
                echo ': ' . esc_html( implode( ', ', $grupos ) );
                echo '<details><summary>Ver alterações</summary>';
                foreach ( $detalhes['alteracoes'] as $alteracao ) {
                    $formato = $alteracao['formato'] ?? null;
                    // Registros anteriores ao mapeamento de formatos continuam legíveis.
                    if ( empty( $formato ) && strpos( $alteracao['chave'] ?? '', 'meta:' ) === 0 ) {
                        $descricao = self::descrever_meta( substr( $alteracao['chave'], 5 ), $mapa_acf );
                        $formato = $descricao['formato'] ?? '';
                    }
                    if ( empty( $formato ) && ( $alteracao['chave'] ?? '' ) === 'post:post_date' ) {
                        $formato = 'data_hora';
                    }
                    echo '<p><strong>' . esc_html( $alteracao['grupo'] . ' / ' . $alteracao['campo'] ) . '</strong></p>';
                    foreach ( [ 'antes' => 'Antes', 'depois' => 'Depois' ] as $chave => $rotulo ) {
                        echo '<p>' . esc_html( $rotulo ) . ':</p>' . self::html_valor( $alteracao[$chave], $formato, $alteracao[$chave . '_texto'] ?? null );
                    }
                }
                echo '</details>';
            }
            if ( isset( $detalhes['quantidade'] ) ) {
                echo ' — ' . esc_html( $detalhes['quantidade'] ) . ' participante(s)';
            }
            if ( !empty( $detalhes['data_evento'] ) && ( $detalhes['tipo_evento'] ?? '' ) !== 'premio' && empty( $detalhes['premio'] ) ) {
                echo '<br>Data/período: ' . esc_html( self::texto_valor( $detalhes['data_evento'], 'data_hora' ) );
            }
            if ( !empty( $detalhes['premio'] ) ) {
                echo '<br>Prêmio: ' . esc_html( $detalhes['premio'] );
            }
            echo '</td><td>' . esc_html( $data->setTimezone( new DateTimeZone( 'America/Sao_Paulo' ) )->format( 'd/m/Y H:i:s' ) ) . '</td></tr>';
        }
        if ( !$exibidos ) {
            echo '<tr><td colspan="3">Nenhuma alteração visível nesta página.</td></tr>';
        }
        echo '</tbody></table><p>';
        if ( $pagina > 1 ) {
            echo '<button type="button" class="button" data-historico-pagina="' . esc_attr( $pagina - 1 ) . '">Mais recentes</button> ';
        }
        echo 'Página ' . esc_html( $pagina );
        if ( $mais ) {
            echo ' <button type="button" class="button" data-historico-pagina="' . esc_attr( $pagina + 1 ) . '">Mais antigas</button>';
        }
        echo '</p>';
    }

    private static function referencia_publicacao( $id, $titulo, $rotulo ) {
        $texto = esc_html( $titulo !== '' ? $titulo : 'Sem título' );
        if ( self::permitido( $id ) ) {
            $post = get_post( $id );
            $url = $post && $post->post_status !== 'trash' ? esc_url( get_edit_post_link( $id, 'raw' ) ?: '' ) : '';
            if ( $url ) {
                $texto .= ' — <a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . esc_html( $rotulo ) . '</a>';
            }
        }
        return $texto;
    }

    private static function html_valor( $valor, $formato, $texto = null ) {
        if ( $formato === 'imagem' ) {
            if ( is_array( $valor ) && array_values( $valor ) === $valor && $valor ) {
                return implode( '', array_map( function ( $item ) { return self::html_valor( $item, 'imagem' ); }, $valor ) );
            }
            if ( $valor === null || $valor === '' || $valor === [] || $valor === '0' || $valor === 0 ) {
                $texto = '(vazio)';
            } elseif ( is_scalar( $valor ) && ctype_digit( (string) $valor ) ) {
                $id = (int) $valor;
                $url = esc_url( wp_get_attachment_url( $id ) ?: '' );
                if ( $url ) {
                    $imagem = wp_get_attachment_image( $id, 'thumbnail', false, [ 'loading' => 'lazy', 'style' => 'max-width:150px;height:auto;display:block;margin-bottom:4px' ] );
                    return '<p><a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $imagem . 'Ver imagem</a></p>';
                }
                $texto = 'Imagem indisponível (ID: ' . $id . ')';
            }
        }
        return '<pre style="white-space:pre-wrap;overflow-wrap:anywhere;max-height:200px;overflow:auto">' . esc_html( $texto ?? self::texto_valor( $valor, $formato ) ) . '</pre>';
    }

    private static function texto_valor( $valor, $formato = '' ) {
        if ( $formato === 'booleano' ) {
            if ( in_array( $valor, [ '0', 0, false ], true ) ) {
                return 'Não';
            }
            if ( in_array( $valor, [ '1', 1, true ], true ) ) {
                return 'Sim';
            }
        }
        if ( $valor === null || $valor === '' || $valor === [] ) {
            return '(vazio)';
        }
        if ( is_array( $valor ) && array_values( $valor ) === $valor ) {
            return implode( "\n", array_map( function ( $item ) use ( $formato ) {
                return self::texto_valor( $item, $formato );
            }, $valor ) );
        }
        if ( is_string( $valor ) || is_int( $valor ) ) {
            if ( $formato === 'usuario' && ctype_digit( (string) $valor ) ) {
                if ( (int) $valor === 0 ) {
                    return '(vazio)';
                }
                $usuario = get_userdata( (int) $valor );
                return $usuario ? ( $usuario->display_name ?: $usuario->user_login ) : 'Usuário indisponível (ID: ' . $valor . ')';
            }
            if ( strpos( $formato ?? '', 'termo:' ) === 0 && ctype_digit( (string) $valor ) && (int) $valor > 0 ) {
                $termo = get_term( (int) $valor, substr( $formato, 6 ) );
                return $termo && !is_wp_error( $termo ) ? $termo->name : 'Local/termo indisponível (ID: ' . $valor . ')';
            }
            if ( $formato === 'responsavel' ) {
                $responsaveis = function_exists( 'obter_lista_responsaveis_entrega' ) ? obter_lista_responsaveis_entrega() : [];
                return $responsaveis[$valor]['nome'] ?? 'Responsável indisponível (' . $valor . ')';
            }
            $formatos = [
                'data' => [ 'saida' => 'd/m/Y', 'entradas' => [ 'Ymd', 'Y-m-d', 'd/m/Y' ] ],
                'data_hora' => [ 'saida' => 'd/m/Y H:i', 'entradas' => [ 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'd/m/Y H:i:s', 'd/m/Y H:i' ] ],
                'hora' => [ 'saida' => 'H:i', 'entradas' => [ 'H:i:s', 'H:i' ] ],
            ];
            if ( isset( $formatos[$formato] ) ) {
                $texto = trim( (string) $valor );
                foreach ( $formatos[$formato]['entradas'] as $entrada ) {
                    // Campos ACF contêm horários locais: não converter seu fuso horário.
                    $data = DateTimeImmutable::createFromFormat( '!' . $entrada, $texto, new DateTimeZone( 'UTC' ) );
                    $erros = DateTimeImmutable::getLastErrors();
                    if ( $data && ( $erros === false || ( !$erros['warning_count'] && !$erros['error_count'] ) ) && $data->format( $entrada ) === $texto ) {
                        return $data->format( $formatos[$formato]['saida'] );
                    }
                }
            }
        }
        return is_scalar( $valor ) ? (string) $valor : wp_json_encode( $valor, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }
}

SME_Historico_Acoes::iniciar();
