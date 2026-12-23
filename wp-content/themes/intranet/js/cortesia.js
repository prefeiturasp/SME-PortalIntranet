var qtdSorteados = 0;

function inicializaPagina(){

    document.querySelectorAll(".copia-email-sorteio").forEach( function(button) {
        button.addEventListener("click", function(event) {
        const el = event.target
        const id = el.id;
        if (id) {
            id.split('-')[2] == 'inst' ? copiaEmail(id.split('-')[3], 1) : copiaEmail(id.split('-')[3], 2);   
        }
        });
    });

    document.querySelectorAll(".remove-participante-sorteado").forEach( function(button) {
        button.addEventListener("click", function(event) {
        const id = event.target.id;
        if (id) {
            let idPart = id.split('-')[3];
            let NomePart = id.split('-')[4];
            const grupoSorteados = event.target.closest('.conteudo-lista');
            const data = grupoSorteados ? grupoSorteados.getAttribute('data-data') : null
            const premio = grupoSorteados ? grupoSorteados.getAttribute('data-tipo') : null

            jQuery(event.target).closest('.sorteado-item').find('.check-item').prop('checked', false).trigger('change');

            removerParticipanteSorteado(idPart, NomePart, data, premio);
        }
        });
        qtdSorteados++;
    });

    document.querySelectorAll(".reevia-email-sorteado").forEach( function(button) {
        button.addEventListener("click", function(event) {
            const id = event.target.id;
            const data = event.target.dataset.data;            

            if (id) {
                let idPart = id.split('-')[3];
                Swal.fire({
                    html: renderHtmlFormPrazoConfirmacao(id.split('-')[4]),
                    showCancelButton: true,
                    confirmButtonText: 'Enviar',
                    cancelButtonText: 'Fechar',
                    reverseButtons: true,
                    customClass: {
                        popup: 'popup-notificar-sorteados sem-borda p-4',
                    },
                    preConfirm: () => {

                        const $inputValue = jQuery('#input-prazo-confirmacao');

                        if (!$inputValue.val().length) {
                            return Swal.showValidationMessage('Você precisa definir um prazo para continuar.');
                        }

                        let prazo = new Date($inputValue.val());

                        if (isNaN(prazo.getTime())) {
                            return Swal.showValidationMessage('O valor informado é inválido.');
                        }

                        if (prazo < new Date()) {
                            return Swal.showValidationMessage('A data informada deve ser maior que a data atual.');
                        }

                        return {
                            'prazo': $inputValue.val()
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {

                        let prazoConfirmacao = result.value;
                        exibeCarregamentoSorteioToggle('#reenvia-email-participante-sorteado-'+idPart+'-gif');
                        reenvia_email(idPart, prazoConfirmacao, data);
                    } 
                });
            }
        });
    });

    $s('.conf-todos').change(function(event) {

        const data = event.target.getAttribute('data-data');
        const escopo = `#sorteados_data_${data}`;

        let idsEle = buscaTogglesCheck(escopo);

        idsEle.arrNoChecked.forEach(id => {
            $s('#'+id).bootstrapToggle('on');
        });
    });


    $s('#divulgar-resultado').change(function(event) {

        exibeCarregamentoSorteioToggle('#divulgar-resultado-gif');

        let postId = $s('#post_ID').val();
        let data = {
            action: 'exibir_lista_pagina',
            postId: postId,
            opcao: event.target.checked
        }; 
        $s.post(ajaxurl, data, function(response){ 
            exibeCarregamentoSorteioToggle('#divulgar-resultado-gif');
            if(response.res == true){
                toastr.info(response.msg);
            } 
        });
    });

}

function exibeMsg(msg, tipo, tempo){
    Swal.fire({
        position: "center",
        icon: tipo,
        title: msg,
        showConfirmButton: false,
        timer: tempo
    });
}

function exibeCarregamentoSorteio(){
    let img = window.location.origin+"/wp-content/themes/intranet/img/gif/aguarde.gif";
    let html = '<center><img src="'+img+'" alt="Sorteando... Aguarde!"></center>';
    Swal.fire({
        position: "center",
        title: html,
        showConfirmButton: false
    });
}

function exibeCarregamentoSorteioToggle(id){
    const elemento = document.querySelector(id);
    elemento.classList.toggle('is-active');
}

function enviaEmailListaInscritos(participantesSelecionados, prazoConfirmacao){

    let data = {
        action: 'definir_prazo_selecionados_cortesia',
        selecionados: participantesSelecionados,
        prazo: prazoConfirmacao.prazo
    };    
        
    $s.post(ajaxurl, data);

    Swal.fire({
        title: 'Envio em andamento',
        text: 'Os E-mails de notificação estão sendo enviados aos participantes selecionados.',
        iconHtml: '<span class="dashicons dashicons-email-alt2"></span>',
        showCancelButton: false,
        confirmButtonText: 'Fechar',
        allowOutsideClick: false,
        customClass: {
            popup: 'popup-notificar-sorteados sem-borda',
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.reload();
        }
    });
}

function realizarSorteio(tipo, data_sorteios = null, qtd_sortear = null, $target = null, tipo_sorteio = null, premio = ''){
    
    $s('.btn-acf-repetidor').prop('disabled', true);
    $s('#btn-resortear').prop('disabled', true);

    exibeCarregamentoSorteio();

    let postId = $s('#post_ID').val();

    //let qtd_sorteio;
    let acao;
    let data;
    let msg;
    
    if(tipo == 1 && (!qtd_sortear || qtd_sortear == null || qtd_sortear == '') ){
        //qtd_sorteio = $s('#acf-field_67eed3e15dcb4').val();
        msg = "Informe a quantidade a ser sorteada, por gentileza!";
    } else if (tipo == 1 && tipo_sorteio != 'periodo' && (data_sorteios || data_sorteios != null || data_sorteios != '')) {
        //qtd_sorteio = $s('#qtd-resorteada').val();
        msg = "Informe a data a ser sorteada, por gentileza!";
    } else if (tipo == 2 && (!qtd_sortear || qtd_sortear == null || qtd_sortear == '')){
        //qtd_sorteio = $s('#qtd-resorteada').val();
        msg = "Informe a quantidade a ser resorteada, por gentileza!";
    } else if (tipo == 2 && tipo_sorteio != 'periodo' && (data_sorteios || data_sorteios != null || data_sorteios != '')) {
        //qtd_sorteio = $s('#qtd-resorteada').val();
        msg = "Informe a data a ser resorteada, por gentileza!";
    }

    acao = 'sortear';
    data = {
        action: acao,
        idPost: postId,
        qtdSorteio: qtd_sortear,
        tipo: tipo,
        data_selecionada_sorteio: data_sorteios,
        premio: premio
    };

    if(!qtd_sortear || qtd_sortear == null || qtd_sortear == '') { 
        exibeMsg(msg, "info", 3000);
        $s('.btn-acf-repetidor').prop('disabled', false);
        $s('#btn-resortear').prop('disabled', false);
        
    } else if(tipo_sorteio != 'periodo' && (!data_sorteios || data_sorteios == null || data_sorteios == '')) { 
        exibeMsg(msg, "info", 3000);
        $s('.btn-acf-repetidor').prop('disabled', false);
        $s('#btn-resortear').prop('disabled', false);
    } else {

        $s.post(ajaxurl, data, function(response){ 
            if(response.res == true){
                $s(`#${response.target} .inside .conteudo-lista`).html(response.html);
                exibeMsg(response.msg, "success", 4000);

                setTimeout(function() {
                    $s('.toggle-checkbox').bootstrapToggle();
                    inicializaPagina();
                    monitoraToggles();
                    $s('.btn-acf-repetidor').prop('disabled', false);
                    $s('#btn-resortear').prop('disabled', false);
                    if (tipo == 2) {
                        $s("#qtd-resorteada").val('');
                    }

                    marcarSorteiosRelizados();

                }, 500);

                $s('div.conteudo-lista').filter(function () {
                    return $s(this).attr('data-data') === response.data;
                }).replaceWith(response.html);

                $s(`span[data-ele="${response.data}"]`).text(`${response.total}`);

            } else {
                exibeMsg(response.msg, "info", 5000);
                $s('.btn-acf-repetidor').prop('disabled', false);
                $s('#btn-resortear').prop('disabled', false);
            }

        });

        
    }
    return false;
}

function reenvia_email(idPart, prazoConfirmacao){
    let data = {
        action: 'definir_prazo_selecionados_cortesia',
        selecionados: [idPart],
        prazo: prazoConfirmacao.prazo,
        reenvio: true
    };    
        
    $s.post(ajaxurl, data, function(response){ 
        exibeCarregamentoSorteioToggle('#reenvia-email-participante-sorteado-'+idPart+'-gif');
        setTimeout(function() {
            window.location.reload();
        }, 500);
    });
}

function copiaEmail(idTxt, opcao){
    
    if(opcao == 1){
        idTxt = 'email-inst-'+idTxt;
    } else if(opcao == 2){
        idTxt = 'email-sec-'+idTxt;
    }
    
    let elemento = document.getElementById(idTxt).innerHTML;

    navigator.clipboard.writeText(elemento).then(() => {
        toastr.success("<b>"+elemento+"</b> copiado para a área de transferência.");
    }).catch(err => {
        console.error('Falha ao copiar o Email: ', err);
    });
    
}

function registraDadosToggles(id, opcao, confirmacao, classToggleGif){
    let data = {
        action: 'confirmacoes_sorteio',
        idSorteado: id,
        opcao: opcao,
        confirmacao: confirmacao
    };    
        
    $s.post(ajaxurl, data, function(response){ 
        if(response.res == true){
            exibeCarregamentoSorteioToggle(classToggleGif+'-gif');
            toastr.success(response.msg);
        }
    });
}

function buscaTogglesCheck(escopo = ''){
    let idsEle = [];
    let arrChecked = [];
    let arrNoChecked = [];
    let qtdChecksConfPresenca = 0;
    document.querySelectorAll(`${escopo} .toggle`).forEach(elemento => {  // Itera sobre cada elemento da lista
        let id = elemento.children[0].id
        idsEle.push(id);
        let idEle = id.split('-')[0]+'-'+id.split('-')[1];
        if(idEle == 'conf-presenca'){
            qtdChecksConfPresenca++;
            if($s('#'+id).prop('checked') == true){
                arrChecked.push(id);
            }
            if($s('#'+id).prop('checked') == false){
                arrNoChecked.push(id);
            }
        }
    });
    return {
        ids: idsEle, 
        arrChecked: arrChecked, 
        arrNoChecked: arrNoChecked, 
        qtdConfPres: qtdChecksConfPresenca
    }; // Retorna um array com todos os idsEle;
}

function alteraToggleConfTodos(opcao){
    if(opcao == 1){
        $s('#conf-todos').bootstrapToggle('on', true);
    } else if(opcao == 2){
        $s('#conf-todos').bootstrapToggle('off', true);
    }
}

function monitoraToggles(){
    let idsEle = [];
    
    idsEle = buscaTogglesCheck();
    idsEle.ids.forEach(id => {
        $s('#'+id).change(function(event) {
            if(id != 'conf-todos' && id != 'divulgar-resultado'){
                let idToggle = id.split('-')[0]+'-'+id.split('-')[1];
                if(idToggle == 'conf-presenca'){
                    if(event.target.checked == false){
                        if( idsEle.arrChecked.length == idsEle.qtdConfPres){
                            alteraToggleConfTodos(2);
                        }
                        let indice = idsEle.arrChecked.indexOf(id);
                        idsEle.arrChecked.splice(indice, 1);
                    }
                    if(event.target.checked == true){
                        if($s('#'+id).prop('checked') == true){
                            idsEle.arrChecked.push(id);
                        }
                        if( idsEle.arrChecked.length == idsEle.qtdConfPres){
                            alteraToggleConfTodos(1);
                        } 
                    }
                }
                exibeCarregamentoSorteioToggle('#'+id+'-gif');
                let numId = id.split('-')[2];
                let opcao = id.split('-')[1];
                registraDadosToggles(numId, opcao, event.target.checked, '#'+id);
            } 
        });
    });
}

function excluiParticipanteCortesia(id, dataSelecionada, premio = null){
    let postId = $s('#lista-participantes-sorteados').data('post');
    let data = {
        action: 'remove_participante_cortesia',
        postId: postId,
        idPart: id,
        date: dataSelecionada,
        premio: premio
    };

    var formatada = dataSelecionada.replace(/[:\s]/g, '-');
        
    $s.post(ajaxurl, data, function(response){
        console.log(response);
        console.log(formatada);
        if(response.data.sucesso == true){
            qtdSorteados--;
            exibeCarregamentoSorteioToggle('#remove-participante-sorteado-'+id+'-gif');
            $s(".sorteado-"+id).fadeOut('slow');
            setTimeout(function() {

                const $disponiveisEl = $s(`#cabecalho-sorteados-${formatada} .total-disponiveis`);
                    
                const atual = parseInt($disponiveisEl.text(), 10) || 0;
                
                const novoTotal = atual + parseInt(response.data.quantidade, 10);
                
                const texto = novoTotal === 1
                    ? `${novoTotal} disponível`
                    : `${novoTotal} disponíveis`;

                // atualiza o texto
                $disponiveisEl.text(texto);

                if (response.data.total_inscritos == 0) {

                    $s(`#lista-sorteados-${formatada} .card-body .conteudo-lista`)
                        .html("<p>Nenhum participante inscrito até o momento</p>");

                    $s(`#cabecalho-sorteados-${formatada} .total-inscritos`)
                        .html("0 inscritos");

                    
                } else {
                    if (response.data.total_inscritos == 1) {
                        $s(`#cabecalho-sorteados-${formatada} .total-inscritos`)
                        .html("1 inscrito");
                    } else {
                        $s(`#cabecalho-sorteados-${formatada} .total-inscritos`)
                        .html(`${response.data.total_inscritos} inscritos`);
                    }

                    const $solicitadosEl = $s(`#lista-sorteados-${formatada} .card-body .conteudo-lista .total-solicitados`);
                    const $remanecentesEl = $s(`#lista-sorteados-${formatada} .card-body .conteudo-lista .total-remanecentes`);

                    const solicitados = parseInt($solicitadosEl.text(), 10) || 0;
                    const remanecentes = parseInt($remanecentesEl.text(), 10) || 0;

                    // aplica as regras
                    const novoSolicitados = Math.max(0, solicitados - parseInt(response.data.quantidade, 10));
                    const novoRemanecentes = remanecentes + parseInt(response.data.quantidade, 10);

                    // atualiza no DOM
                    $solicitadosEl.text(novoSolicitados);
                    $remanecentesEl.text(novoRemanecentes);
                    
                }
                $s('.toggle-checkbox').bootstrapToggle();

                inicializaPagina();
                monitoraToggles();

                setTimeout(function () {
                    marcarSorteiosRelizados();
                }, 500);

            }, 500);
            toastr.success('Participante removido com sucesso!');
            if(qtdSorteados == 0){
                $s('.conteudo-lista').html('Nenhum participante inscrito até o momento');
            }
        }        
    });
}

function removerParticipanteSorteado(idParticipante, nomePaticipante, data, premio = null){

    let dataFormatada = data.split(' ');
    dataFormatada = `${dataFormatada[0].split('-').reverse().join('/')} - ${dataFormatada[1]}`;
    let tipo_sorteio = jQuery('div[data-name="tipo_evento"] select').val();

    let html = `Deseja remover o participante<br><strong> ${nomePaticipante} </strong><br>da lista dos inscritos do dia <strong>${dataFormatada}</strong>?`;

    if ( tipo_sorteio === 'periodo' ) {
        let nome_periodo = jQuery('td[data-name="descricao"] input[type="text"]').val();
        html = `Deseja remover o participante<br><strong> ${nomePaticipante} </strong><br>da lista de inscritos do período: <strong>${nome_periodo}</strong>?`;
    }

    if(tipo_sorteio == 'premio'){
        html = `Deseja remover o participante<br><strong> ${nomePaticipante} </strong><br>da lista dos inscritos do prêmio <strong>${premio}</strong>?`;
    }

    Swal.fire({
        title: "Atenção",
        html: html,
        icon: "error",
        showDenyButton: true,
        confirmButtonText: "SIM",
        denyButtonText: "NÃO",
        customClass: {
            popup: 'popup-notificar-sorteados',
        }
        }).then((result) => {
        if (result.isConfirmed) {
            exibeCarregamentoSorteioToggle('#remove-participante-sorteado-'+idParticipante+'-gif');
            excluiParticipanteCortesia(idParticipante, data, premio);
        } 
    });
}

function aplicar_sancao(participantesSelecionados, dias, dataFim) {
    jQuery.ajax({
        url: ajaxurl, // no admin já existe essa global
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'aplicar_sancao',
            participantes: participantesSelecionados,
            dias: dias,
            dataFim: dataFim
        },
        beforeSend: function() {
            Swal.fire({
                title: 'Aguarde um instante...',
                text: 'Estamos salvando os dados dos participantes...',
                iconHtml: '<span class="dashicons dashicons-warning"></span>',
                customClass: {
                    popup: 'popup-notificar-sorteados sem-borda',
                },
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        },
        success: function(response) {
            Swal.fire({
                icon: 'success',
                title: 'Sanção aplicada com sucesso!',
                text: 'Sanção aplicada até: ' + dataFim, // pega do parâmetro
                showConfirmButton: false,
                timer: 3000
            }).then(() => {
                let eventoSelecionado = jQuery('#post_id_select').val();
                let nomeParticipante = jQuery('#participante').val();

                sessionStorage.setItem('eventoSelecionado', eventoSelecionado);
                sessionStorage.setItem('nomeParticipante', nomeParticipante);

                location.reload();
            });
        },
        error: function(xhr, status, error) {
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Falha na requisição',
                text: error
            });
        }
    });
}

jQuery(document).ready(function($) {   
    
    $('[data-toggle="tooltip"]').tooltip();   

    $('.btn-acf-repetidor').click(function() {
        // Desativa todos os botões
        $('.btn-acf-repetidor').prop('disabled', true);

        let tipo_sorteio = jQuery('div[data-name="tipo_evento"] select').val();
        var $linha = $(this).closest('.acf-row');
        var data = $linha.find('[data-name="data"] input').val();
        var numero = $linha.find('[data-name="num_sorteio"] input').val();
        var target = $(this);
        
        if (tipo_sorteio == 'premio') {
            // Verifica se existe o campo "premio" e se tem valor
            var premioField = $linha.find('[data-name="premio"] input');
            var premio = '';

            if (premioField.length && premioField.val().trim() !== '') {
                premio = premioField.val();
            }

            realizarSorteio(1, data, numero, target, null, premio);

        } else if (tipo_sorteio == 'periodo') {

            var data = $linha.find('[data-name="data_sorteio"] input').val();
            var numero = $linha.find('[data-name="num_sorteio"] input').val();

            realizarSorteio(1, data, numero, target, tipo_sorteio);

        } else {

            realizarSorteio(1, data, numero, target);
        }

    });

    inicializaPagina();
    monitoraToggles();

    // Confirmar remoção de linha do repetidor
    $(document).on('click', '.acf-field[data-name="evento_datas"] .acf-repeater .acf-icon.-minus', function(e) {
        e.preventDefault(); // Impede a remoção imediata

        let tipo_evento = jQuery('div[data-name="tipo_evento"] select').val();
        let title;
        let text;

        if (tipo_evento === 'premio') {
            title = 'Remover prêmio?';
            text = 'Tem certeza que deseja remover este prêmio do sorteio? Esta ação não poderá ser desfeita.';
        } else {
            title = 'Remover data?';
            text = 'Tem certeza que deseja remover esta data de sorteio? Esta ação não poderá ser desfeita.';
        } 

        const $botao = $(this);

        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, remover',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Usar a API do ACF para remover corretamente a linha
                const repeater = acf.getClosestField($botao);
                const row = $botao.closest('.acf-row');

                if (repeater && row.length) {
                    repeater.remove(row);
                }
            }
        });
    });

    $('.acf-field-date-picker input.hasDatepicker').mask('00/00/0000');
    $('.acf-field-time-picker input.hasDatepicker').mask('00:00');

    // Clique no botão "Enviar" dentro do modal
    $(document).on('click', '.modal.show .btn-enviar', function(e) {
        e.preventDefault();

        var $modal = $(this).closest('.modal');

        // 1) Editor dentro do modal
        var $editorEl = $modal.find('.editorEmail').first();

        // 2) Instância do Quill
        var quill = $editorEl.data('quill');
        if (!quill) {
            console.warn('Quill não inicializado para este modal.');
            return;
        }

        // 3) Conteúdo do editor
        var conteudoEmail = quill.root.innerHTML;

        // Remove imagens de emoji inseridas pelo Quill
        conteudoEmail = conteudoEmail.replace(/<img[^>]*role="img"[^>]*>/g, function(match){
            var alt = match.match(/alt="([^"]*)"/);
            return alt ? alt[1] : '';
        });

        // Verifica se está vazio
        if (quill.getText().trim().length === 0) {
            Swal.fire({
                title: "Atenção",
                text: "O conteúdo do e-mail não pode estar vazio.",
                iconHtml: '<span class="dashicons dashicons-warning"></span>',
                customClass: {
                    popup: 'popup-notificar-sorteados',
                }
            });
            return;
        }

        // Post ID
        var postID = $('[data-toggle="modal"][data-target="#' + $modal.attr('id') + '"]').data('postid');
        var responsavel = $('[data-toggle="modal"][data-target="#' + $modal.attr('id') + '"]').data('responsavel');
        var enviarDadosResponsavelEntrega = $modal.find('input[name="responsavel-entrega"]').is(':checked');

        // Radio selecionado
        var opcao = $modal.find('input[name="opcao_envio"]:checked').val();
        if (!opcao) {            
            Swal.fire({
                title: "Atenção",
                text: "Selecione uma opção antes de enviar.",
                iconHtml: '<span class="dashicons dashicons-warning"></span>',
                customClass: {
                    popup: 'popup-notificar-sorteados',
                }
            });
            return;
        }

        // Identificador
        var dataRef = $modal.data('data') || $modal.attr('id').replace('modal_', '');

        // Participantes
        var selecionados = [];
        if (opcao === 'selecionados') {
            $('#sorteados_data_' + dataRef)
                .find('.check-item:checked:not(:disabled)')
                .each(function () {
                    selecionados.push($(this).val());
                });

            if (!selecionados.length) {
                Swal.fire({
                    title: "Atenção",
                    text: "Você precisa selecionar ao menos um participante na listagem para usar esta opção.",
                    iconHtml: '<span class="dashicons dashicons-warning"></span>',
                    customClass: {
                        popup: 'popup-notificar-sorteados',
                    }
                });
                return;
            }
        }

        // Arquivo
        var fileInput = $modal.find('.input-anexo')[0];
        var file = fileInput ? fileInput.files[0] : null;

        // Usando FormData
        var formData = new FormData();
        formData.append('action', 'enviar_instrucoes');
        formData.append('opcao', opcao);
        formData.append('data', dataRef);
        formData.append('post_id', postID);
        formData.append('responsavel', responsavel);
        formData.append('conteudo_email', conteudoEmail);
        formData.append('enviar_dados_responsavel', enviarDadosResponsavelEntrega ? 1 : 0);

        if (file) {
            formData.append('anexo', file);
        }

        selecionados.forEach(function(v, i) {
            formData.append('participantes[' + i + ']', v);
        });

        Swal.fire({
            title: 'Aguarde um instante...',
            text: 'Estamos enviando os e-mails para os selecionados!',
            iconHtml: '<span class="dashicons dashicons-warning"></span>',
            customClass: {
                    popup: 'popup-notificar-sorteados',
            },
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading(); // Mostra spinner
            }
        });

        const dadosEnvio = {
            selecionados: selecionados,
            opcao: opcao,
            collapse: $modal.closest('.collapse').attr('id')
        }

        sessionStorage.setItem('estado_envio_instrucoes', JSON.stringify(dadosEnvio));

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false, // obrigatório p/ FormData
            contentType: false, // obrigatório p/ FormData
            beforeSend: function () {
                // Timer para verificar demora (15s)
                demoraTimeout = setTimeout(function () {
                    Swal.fire({
                        title: 'Envio em andamento',
                        text: 'Os E-mails de instruções estão sendo enviados aos participantes selecionados.',
                        iconHtml: '<span class="dashicons dashicons-email-alt2"></span>',
                        showCancelButton: false,
                        confirmButtonText: 'Fechar',
                        allowOutsideClick: false,
                        customClass: {
                            popup: 'popup-notificar-sorteados',
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.reload();
                        }
                    });
                }, 15000);
            },
            success: function (response) {
                clearTimeout(demoraTimeout); // cancela o alerta de demora se já não tiver disparado

                // Fecha modal
                $modal.modal('hide');

                // Limpa campo de anexo e radios
                $modal.find('.input-anexo').val('');
                $modal.find('input[name="opcao_envio"]').prop('checked', false);

                // Mostra alerta de sucesso
                Swal.fire({
                    icon: 'success',
                    title: 'E-mails enviados com sucesso!',
                    text: 'Seu e-mail com as instruções do evento foi enviado.',
                    willClose: () => {
                        location.reload(); // Atualiza a página após fechar o alerta
                    }
                });
            },
            error: function (xhr, status, error) {
                clearTimeout(demoraTimeout); // cancela o alerta de demora

                Swal.fire({
                    icon: 'error',
                    title: 'Erro!',
                    text: 'Ocorreu um problema ao enviar as instruções.'
                });
                console.error('Erro:', error);
            }
        });


    });

});

jQuery(function($){

    marcarSorteiosRelizados();
    adicionarContagemInscritos();

    var $opcoesEnvioConfirmacao = $(document).find('.opcoes-envio#requer_confirmacao');
    var $opcoesEnvioSemConfirmacao = $(document).find('.opcoes-envio#nao_requer_confirmacao');
    var $btnRequerConfirmacao = $('div[data-name="confirm_presen"] input[type="checkbox"]');

    /**
    * Verifica se o evento requer confirmação de presença e
    * ajusta a visualização do modal de instruções.
    */
    if ( !$btnRequerConfirmacao.is(':checked') ) {
        $opcoesEnvioSemConfirmacao.removeClass('d-none');
        $opcoesEnvioConfirmacao.addClass('d-none');
        $opcoesEnvioConfirmacao.find('.custom-control-input').prop('checked', false);
    } else {
        $opcoesEnvioConfirmacao.removeClass('d-none');
        $opcoesEnvioSemConfirmacao.addClass('d-none');
        $opcoesEnvioSemConfirmacao.find('.custom-control-input').prop('checked', false);
    }
    
    //Evento para controlar a opção de selecionar todos os sorteados
    $(document).on('change', '.check-all', function () {
        var $tabela = $(this).closest('table');
        $tabela.find('.check-item:visible:not(:disabled)')
            .prop('checked', $(this).prop('checked'))
            .trigger('change');
    });

    //Controla as ações do campo de "Requer confirmação de presença".
    $btnRequerConfirmacao.on('change', function () {
        const isChecked = $(this).is(':checked');
        const postId = $('#post_ID').val();

        if (!isChecked) {
            $('.btn-notificar-sorteados').prop('disabled', true);
            $(document).find('.check-contato').addClass('d-none');
            $(document).find('.check-presenca').addClass('d-none');
            $(document).find('.reevia-email-sorteado ').addClass('d-none');
            $(document).find('.tit-histo').addClass('d-none');
            $(document).find('.cont-histo').addClass('d-none');

            //Ajusta as opções do modal de envio de instruções
            $opcoesEnvioSemConfirmacao.removeClass('d-none');
            $opcoesEnvioConfirmacao.addClass('d-none');
            $opcoesEnvioConfirmacao.find('.custom-control-input').prop('checked', false);

        } else {
            $(document).find('.check-contato').removeClass('d-none');
            $(document).find('.check-presenca').removeClass('d-none');
            $(document).find('.reevia-email-sorteado ').removeClass('d-none');
            $(document).find('.tit-histo').removeClass('d-none');
            $(document).find('.cont-histo').removeClass('d-none');

            //Ajusta as opções do modal de envio de instruções
            $opcoesEnvioConfirmacao.removeClass('d-none');
            $opcoesEnvioSemConfirmacao.addClass('d-none');
            $opcoesEnvioSemConfirmacao.find('.custom-control-input').prop('checked', false);
        }

        $('.check-item').prop('checked', false).trigger('change');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'atualizar_confirm_presen',
                post_id: postId,
                valor: isChecked ? 1 : 0,
            },
            success: function(response) {
                if (response.success) {
                    console.log('Valor atualizado com sucesso:', response.data);
                } else {
                    console.warn('Houve um erro ao atualizar o valor:', response.data);
                }
            },
            error: function() {
                console.error('Falha na requisição AJAX');
            }
        });
    });

    /*
    * Evento para as ações individuais dos checkboxs,
    * controla também as ações de ativar e desativar o de notificar os sorteados
    */
    $(document).on('change', '.check-item', function() {

        var $tabela = $(this).closest('table');
        var $btnNotificarSorteados = $tabela.closest('.conteudo-lista').find('.accordion-buttons .btn-notificar-sorteados');
        const $btnRequerConfirmacao = $('div[data-name="confirm_presen"]').find('input[type="checkbox"]');
        const $bloco = $tabela.closest('.conteudo-lista');
        const $contador = $bloco.find('.count-selecionados');

        // conta apenas os itens ativos
        var totalItensSelecionados = $tabela.find('.check-item:checked:not(:disabled)').length;
        var totalItensHabilitados = $tabela.find('.check-item:not(:disabled)').length;

        // só compara habilitados
        let selecionarTudo = (totalItensSelecionados === totalItensHabilitados);

        $tabela.find('.check-all').prop('checked', selecionarTudo);

        if ($btnRequerConfirmacao.is(':checked')) {
            $btnNotificarSorteados.prop('disabled', (totalItensSelecionados == 0));
        }

        if (totalItensSelecionados > 0 && $contador.length) {

            const label = totalItensSelecionados == 1 ? 'Selecionado' : 'Selecionados';
            $contador.find('strong').html(`${totalItensSelecionados} ${label}`);
            $contador.removeClass('d-none');

        } else {
            $contador.addClass('d-none');
        }
    });

    //Controla o comportamento do formulário de definição do prazo de validade do link de confirmação
    $(document).on('change', '.popup-notificar-sorteados #formOpcao .form-check-input', function () {
        const tipo = $(this).val();
        $('.popup-notificar-sorteados #formOpcao .form-control').hide();
        $(`.popup-notificar-sorteados #formOpcao #input-${tipo}`).show();
    });

    //Evento que controla as ações do botão de notificar sorteados
    $(document).on('click', '.btn-notificar-sorteados', function (e) {
        e.preventDefault();

        var $tabela = $(this).closest('.conteudo-lista').find('table');
        var participantesSelecionados = $tabela.find('.check-item:checked').map(function() {
            return $(this).val();
        })
        .get();

        const $metabox = $(this).closest('.postbox.acf-postbox');

        Swal.fire({
            html: renderHtmlFormPrazoConfirmacao(),
            showCancelButton: true,
            confirmButtonText: 'Enviar',
            cancelButtonText: 'Fechar',
            reverseButtons: true,
            customClass: {
                popup: 'popup-notificar-sorteados sem-borda p-4',
            },
            preConfirm: () => {

                const $inputValue = jQuery('#input-prazo-confirmacao');

                if (!$inputValue.val().length) {
                    return Swal.showValidationMessage('Você precisa definir um prazo para continuar.');
                }

                let prazo = new Date($inputValue.val());

                if (isNaN(prazo.getTime())) {
                    return Swal.showValidationMessage('O valor informado é inválido.');
                }

                if (prazo < new Date()) {
                    return Swal.showValidationMessage('A data informada deve ser maior que a data atual.');
                }

                return {
                    'prazo': $inputValue.val()
                };
            }

        }).then((result) => {
            if (result.isConfirmed) {
                let prazoConfirmacao = result.value;
                enviaEmailListaInscritos(participantesSelecionados, prazoConfirmacao);

                sessionStorage.setItem('estado_envio_confirmacoes',  JSON.stringify({'metabox' : $metabox.attr('id')}));
            }
        });
    });
});

// Ao carregar a página
jQuery(document).ready(function($){
    let eventoSelecionado = sessionStorage.getItem('eventoSelecionado');
    let nomeParticipante = sessionStorage.getItem('nomeParticipante');

    if(eventoSelecionado) {
        $('#post_id_select').val(eventoSelecionado).trigger('change'); // select2
    }
    if(nomeParticipante) {
        $('#participante').val(nomeParticipante);
    }

    // Força a busca automaticamente
    if(eventoSelecionado || nomeParticipante) {
        $('#buscar-participantes').trigger('click');
    }

    // Limpa sessionStorage
    sessionStorage.removeItem('eventoSelecionado');
    sessionStorage.removeItem('nomeParticipante');
});

/*
* Função para desativar o botão de sortear das linhas em que já houve sorteio.
*/
function marcarSorteiosRelizados() {
    jQuery('.contador_qtd_inscritos .acf-input').each(function () {
        let tipo_sorteio = jQuery('div[data-name="tipo_evento"] select').val();
        var $btn = jQuery(this);
        var $linha = $btn.closest('.acf-row');
        var data_hora = $linha.find('[data-name="data"] input').val();
        const seletor = (tipo_sorteio == 'periodo') ? '.conteudo-lista' : `[data-data="${data_hora}"]`;
        let $inputs = $linha.find('[data-name="data"] input');
        var sorteio_realizado = jQuery(document)
            .find(`.accordion-card ${seletor} table tbody .sorteado-item`)
            .filter(function () {
                return jQuery(this).css('display') !== 'none' && !jQuery(this).is('[hidden]');
            });

        if (sorteio_realizado.length > 0 && tipo_sorteio == 'data') {            
            $inputs.prop('readonly', true).css('pointer-events', 'none');
        } else {     
            $inputs.prop('readonly', false).css('pointer-events', 'auto');
        }
    });
};

/*
* Adiciona a quantidade de inscritos na linha do sorteio
*/
function adicionarContagemInscritos() {

    jQuery('.contador_qtd_inscritos:visible').each(function(){

        let tipo_evento = jQuery('div[data-name="tipo_evento"] select').val()
        let $contador = jQuery(this);
        let $linha = $contador.closest('.acf-row');
        let data_hora = $linha.find('[data-name="data"] input').val();

        if (tipo_evento === 'periodo') {
            const data = $linha.find('[data-name="encerramento_inscricoes"] input[type="hidden"]').val();
            let data_formatada = data.replace(/(\d{4})(\d{2})(\d{2})/, "$1-$2-$3")

            data_hora = `${data_formatada} 00:00:00`
        }

        const target = `#cabecalho-sorteados-${data_hora.replace(/[\s:]/g, '-')}`
        const quantidade_inscritos = jQuery(target).data('inscritos')

        jQuery(this).find('.acf-input p').text(quantidade_inscritos)
                
    });

}

function renderHtmlFormPrazoConfirmacao(sorteado = null) {
    const mensagem = sorteado
        ? `Informe a data e o horário limite para que <strong>${sorteado}</strong> confirme a presença pelo link enviado no e-mail.`
        : `Informe a data e o horário limite para que os participantes selecionados confirmem a presença pelo link que será enviado no e-mail.
            <div class="alert alert-primary mt-3">
                O novo prazo será enviado apenas aos participantes selecionados que ainda não receberam o e-mail de confirmação ou estiverem com a situação de prazo expirado
            </div>
        `;
    
    return`
    <div class="icone-modal-confirmacao mb-2 mx-auto">
        <span class="dashicons dashicons-calendar-alt"></span>
    </div>
    <h4>Prazo para confirmação de presença</h4>
    <br>
    <h6>${mensagem}</h6>
    <form id="formOpcao" class="text-left mt-5">
        <div class="form-group">
            <label for="input-prazo-confirmacao">
                Data e hora do prazo limite <span class="text-danger">*</span>
            </label>
            <input type="datetime-local" id="input-prazo-confirmacao" class="form-control form-control-sm" required>
            <small class="text-secondary">Formato: dd/mm/aaaa hh:mm</small>
        </div>
    </form>`
}

jQuery(function($) {

    // Select do ACF dentro do data-name="tipo_evento"
    const selector = 'div[data-name="tipo_evento"] select';

    $(document).on('mousedown', selector, function(e) {

        const inscritos = $('.tabela-lista-sorteados tbody tr');

        if (inscritos.length > 0) {
            toastr.error("Não é permitido alterar o Tipo de Uso, pois já existem inscrições registradas.");
            
            return false;
        }

    });

    // Nao permitir alterar o tipo de administracao se houver inscrições registradas
    const fieldSelector = 'div[data-name="administracao_ingressos"]';

    function bloquearCampoComAviso() {

        const inscritos = $('.tabela-lista-sorteados tbody tr');

        if (inscritos.length > 0) {

            const $field = $(fieldSelector);

            //$field.find('input[type="radio"]').prop('disabled', true);

            $field.addClass('acf-disabled');

            $(document).on(
                'click',
                `${fieldSelector} .acf-button-group label`,
                function (e) {
                    e.preventDefault();

                    toastr.warning(
                        'Não é permitido alterar a administração dos ingressos para Site do Parceiro, pois já existem inscrições registradas.'
                    );

                    return false;
                }
            );
        }
    }

    bloquearCampoComAviso();

});

jQuery(function ($) {
    let ultimoCheck = null;

    $(document).on('click', '.check-item', function (e) {

        const $tabela = $(this).closest('table');
        const $checks = $tabela.find('.check-item:visible:not(:disabled)');

        if (e.shiftKey && ultimoCheck) {

            const $ultimo = $(ultimoCheck);

            if ($ultimo.closest('table')[0] === $tabela[0]) {

                const inicio = $checks.index($ultimo);
                const fim = $checks.index(this);

                if (inicio !== -1 && fim !== -1) {

                    const marcar = $ultimo.prop('checked');

                    $checks.slice(Math.min(inicio, fim), Math.max(inicio, fim) + 1)
                        .prop('checked', marcar)
                        .trigger('change');
                }
            }
        }

        ultimoCheck = this;

    });

    const storageKey = 'estado_envio_instrucoes';
    const dados = sessionStorage.getItem(storageKey);

    if (!dados) {
        return;
    }

    const retorno = JSON.parse(dados);

    const $collapse = $('#' + retorno.collapse);
    const ultimoParicipanteSelecionado = retorno.selecionados.pop();

    if (!$collapse.length) {
        return;
    }

    $collapse.collapse('show');

    $collapse.one('shown.bs.collapse', function () {

        let $destino = $collapse;

        if (ultimoParicipanteSelecionado) {

            const $checkbox = $collapse.find('.check-item[value="' + ultimoParicipanteSelecionado + '"]');

            if ($checkbox.length) {
                $destino = $checkbox.closest('tr');
            }
        }

        $('html, body').animate({
            scrollTop: $destino.offset().top - 100
        }, 400);

    });
});

jQuery(function ($) {
    
    $(document).on('click', '.link-telefone', function (e) {
        e.preventDefault();

        const telefoneExibido = $(this).text().trim();
        const nome = $(this).closest('tr.sorteado-item').find('.nome-contato').text().trim();
        const primeiroNome = nome.split(/\s+/)[0];
        const mensagem = primeiroNome ? `Olá, ${primeiroNome.charAt(0).toUpperCase() + primeiroNome.slice(1).toLowerCase()}!` : 'Olá!';
        let telefone = telefoneExibido.replace(/\D/g, '');

        if (telefone.length === 10 || telefone.length === 11) {
            telefone = '55' + telefone;
        }

        if (!/^55[1-9]\d{9,10}$/.test(telefone)) {
            Swal.fire({
                icon: 'warning',
                title: 'Telefone inválido',
                text: 'O número de contato precisa conter o DDD e um telefone válido.',
                confirmButtonText: 'Fechar'
            });
            return;
        }

        const dispositivoMovel = /Android|iPhone|iPad|iPod|IEMobile|Opera Mini/i.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

        if (!dispositivoMovel) {
            window.open('https://web.whatsapp.com/send?phone=' + telefone + '&text=' + encodeURIComponent(mensagem), '_blank', 'noopener,noreferrer');
            return;
        }

        Swal.fire({
            title: 'Entrar em contato utilizando',
            input: 'radio',
            inputValue: 'whatsapp',
            inputOptions: {
                whatsapp: `
                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    <strong class="d-block">Mensagens</strong>
                    <small>WhatsApp</small>
                `,
                telefone: `
                    <i class="fa fa-phone" aria-hidden="true"></i>
                    <strong class="d-block">Chamadas telefônicas</strong>
                    <small>Telefone</small>
                `
            },
            inputValidator: (value) => {
                if (!value) {
                    return 'Selecione uma opção de contato para continuar.';
                }
            },
            showCloseButton: true,
            showCancelButton: true,
            confirmButtonText: 'Continuar',
            confirmButtonColor: '#14447C',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            customClass: {
                input: 'opcoes-contato',
                popup: 'popup-opcoes-contato sem-borda',
            }
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            if (result.value === 'whatsapp') {
                window.open('https://wa.me/' + telefone + '?text=' + encodeURIComponent(mensagem), '_blank', 'noopener,noreferrer');
            } else if (result.value === 'telefone') {
                window.location.href = 'tel:+' + telefone;
            }
        });
    });
    
});