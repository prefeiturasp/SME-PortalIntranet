jQuery(function ($) {
    const $conteudo = $('#sme-historico-conteudo');
    if (!$conteudo.length) return;

    let timer;
    let pedido;
    function carregar(pagina) {
        if (pedido) pedido.abort();
        $conteudo.attr('aria-busy', 'true');
        pedido = $.getJSON(ajaxurl, {
            action: 'sme_historico_acoes',
            post_id: $conteudo.data('post-id'),
            _ajax_nonce: $conteudo.data('nonce'),
            pagina: pagina
        }).done(function (resposta) {
            if (resposta.success) $conteudo.html(resposta.data.html);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $conteudo.find('.sme-historico-erro').remove();
                $('<p class="sme-historico-erro" role="alert">Não foi possível atualizar o histórico. Tente novamente.</p>').appendTo($conteudo);
            }
        }).always(function () {
            $conteudo.removeAttr('aria-busy');
        });
    }

    $conteudo.on('click', '[data-historico-pagina]', function () {
        carregar($(this).data('historico-pagina'));
    });

    $(document).ajaxComplete(function (evento, xhr, opcoes) {
        if ((opcoes.type || '').toUpperCase() !== 'POST') return;
        const dados = opcoes.data;
        const acao = typeof dados === 'string'
            ? new URLSearchParams(dados).get('action')
            : (dados instanceof FormData ? dados.get('action') : dados && dados.action);
        if (!acao || acao === 'heartbeat') return;
        clearTimeout(timer);
        timer = setTimeout(function () { carregar(1); }, 300);
    });
});
