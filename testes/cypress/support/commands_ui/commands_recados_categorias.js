import { Categorias_Recados_Localizadores } from '../locators/recados_locators'
import 'cypress-real-events/support'

const categorias = new Categorias_Recados_Localizadores()
const taxonomia = 'categorias-destaque'
const rotaLista = `/wp-admin/edit-tags.php?taxonomy=${taxonomia}&post_type=destaque`
let sequencia = 0

const preencher = (seletor, valor) => {
	cy.get(seletor).should('be.visible').clear()
	if (valor) cy.get(seletor).type(valor, { delay: 0, parseSpecialCharSequences: false })
}
const obterLinhaPorNome = (nome) => cy.get(categorias.linhas()).filter((_, linha) =>
	// No cadastro hierárquico o link visível inclui o marcador “—”.
	// O nome canônico mantém o valor enviado; o ID capturado identifica a linha.
	linha.querySelector(categorias.nome_interno())?.textContent.trim() === nome,
).should('have.length', 1)
const aguardar = (alias, status) => cy.wait(alias).then(({ response }) => {
	expect(response, `resposta de ${alias}`).to.exist
	expect(response.statusCode, `HTTP de ${alias}`).to.be.oneOf(Array.isArray(status) ? status : [status])
})
const esperarAjax = (acao, parametrosEsperados) => {
	const alias = `categoriaRecados${++sequencia}`
	cy.intercept('POST', '**/wp-admin/admin-ajax.php', (req) => {
		const body = new URLSearchParams(req.body)
		if (body.get('action') === acao && body.get('taxonomy') === taxonomia &&
			Object.entries(parametrosEsperados).every(([chave, valor]) => body.get(chave) === String(valor))) {
			req.alias = alias
		}
	})
	return `@${alias}`
}
const validarUrlEdicao = (dados) => cy.location('search').should((busca) => {
	const parametros = new URLSearchParams(busca)
	expect(parametros.get('taxonomy')).to.eq(taxonomia)
	expect(parametros.get('tag_ID')).to.eq(dados.id)
})

Cypress.Commands.add('visitar_categorias_recados', () => {
	cy.visit(rotaLista)
	cy.get(categorias.titulo_pagina()).should(($titulo) => expect($titulo.text().trim()).to.eq('Categorias de Recados'))
	cy.get(categorias.formulario_cadastro()).should('be.visible')
})

Cypress.Commands.add('preencher_categoria_recados', (dados, { edicao = false, apenasNome = false } = {}) => {
	preencher(edicao ? categorias.campo_nome_edicao() : categorias.campo_nome(), dados.nome)
	if (apenasNome) {
		cy.get(categorias.campo_slug()).should('have.value', '')
		cy.get(categorias.campo_descricao()).should('have.value', '')
		cy.get(categorias.select_ascendente()).find(categorias.opcao_selecionada()).should('have.text', 'Nenhum')
		return
	}
	preencher(edicao ? categorias.campo_slug_edicao() : categorias.campo_slug(), dados.slug)
	preencher(edicao ? categorias.campo_descricao_edicao() : categorias.campo_descricao(), dados.descricao)
	cy.get(edicao ? categorias.select_ascendente_edicao() : categorias.select_ascendente()).select(dados.ascendenteId || 'Nenhum')
})

Cypress.Commands.add('salvar_cadastro_categoria_recados', (dados, apenasNome = false, deveCriar = true) => {
	const alias = esperarAjax('add-tag', { 'tag-name': dados.nome, ...(apenasNome ? {} : { slug: dados.slug }) })
	cy.get(categorias.botao_adicionar()).click()
	aguardar(alias, 200)
	if (deveCriar) {
		obterLinhaPorNome(dados.nome).invoke('attr', 'id').then((id) => {
			const correspondencia = /^tag-(\d+)$/.exec(id)
			expect(correspondencia, 'ID da categoria criada neste cenário').not.to.eq(null)
			dados.id = correspondencia[1]
		})
	}
})

Cypress.Commands.add('criar_categoria_recados_propria', (dados, apenasNome = false) => {
	cy.visitar_categorias_recados()
	cy.preencher_categoria_recados(dados, { apenasNome })
	cy.salvar_cadastro_categoria_recados(dados, apenasNome)
})

Cypress.Commands.add('pesquisar_categoria_recados', (termo) => {
	// Partir sempre da listagem limpa, sem herdar edição, busca ou paginação.
	cy.visitar_categorias_recados()
	const alias = `buscarCategoriaRecados${++sequencia}`
	cy.intercept({ method: 'GET', pathname: '/wp-admin/edit-tags.php', query: { taxonomy: taxonomia, post_type: 'destaque', s: termo }, times: 1 }).as(alias)
	preencher(categorias.campo_busca(), termo)
	cy.get(categorias.botao_buscar()).click()
	aguardar(`@${alias}`, [200, 302])
	cy.get(categorias.campo_busca()).should('have.value', termo)
})

Cypress.Commands.add('validar_categoria_recados_na_lista', (dados) => {
	cy.get(categorias.cabecalhos()).within(() => {
		;['Nome', 'Descrição', 'Slug', 'Contagem'].forEach((nome) => cy.contains(categorias.cabecalho_coluna(), nome).should('be.visible'))
	})
	cy.get(categorias.linha_por_id(dados.id)).should('be.visible').within(() => {
		cy.get(categorias.link_nome()).should('have.text', dados.nome)
		cy.get(categorias.coluna_slug()).should(($celula) => expect($celula.text().trim()).to.eq(dados.slug))
		cy.get(categorias.coluna_contagem()).should(($celula) => expect($celula.text().trim()).to.eq(dados.contagem))
		cy.get(categorias.coluna_descricao()).should(($celula) => {
			const visivel = $celula.clone()
			visivel.find(categorias.texto_acessivel()).remove()
			expect(visivel.text().trim(), 'descrição visível').to.eq(dados.descricao || '—')
			if (!dados.descricao) expect($celula.find(categorias.texto_acessivel()).text().trim()).to.eq('Sem descrição')
		})
	})
})

Cypress.Commands.add('validar_pesquisa_categoria_recados', (dados) => {
	cy.get(categorias.linhas()).should('have.length', 1).and('have.id', `tag-${dados.id}`)
	cy.get(categorias.linhas()).find(categorias.link_nome()).should('have.text', dados.nome)
})

Cypress.Commands.add('abrir_edicao_categoria_recados', (dados) => {
	cy.pesquisar_categoria_recados(dados.nome)
	cy.get(categorias.linha_por_id(dados.id)).find(categorias.link_nome()).should('have.text', dados.nome).click()
	cy.get(categorias.formulario_edicao()).should('be.visible')
	validarUrlEdicao(dados)
})

Cypress.Commands.add('validar_edicao_categoria_recados', (dados) => {
	validarUrlEdicao(dados)
	cy.get(categorias.campo_nome_edicao()).should('have.value', dados.nome)
	cy.get(categorias.campo_slug_edicao()).should('have.value', dados.slug)
	cy.get(categorias.campo_descricao_edicao()).should('have.value', dados.descricao)
	cy.get(categorias.select_ascendente_edicao()).find(categorias.opcao_selecionada()).should(($opcao) => {
		expect($opcao.text().trim(), 'ascendente persistida').to.eq(dados.ascendente)
		if (dados.ascendenteId) expect($opcao.val()).to.eq(dados.ascendenteId)
	})
})

Cypress.Commands.add('atualizar_categoria_recados', (dados) => {
	cy.preencher_categoria_recados(dados, { edicao: true })
	const alias = `atualizarCategoriaRecados${++sequencia}`
	cy.intercept('POST', '**/wp-admin/edit-tags.php', (req) => {
		const body = new URLSearchParams(req.body)
		if (body.get('action') === 'editedtag' && body.get('taxonomy') === taxonomia && body.get('tag_ID') === dados.id) req.alias = alias
	})
	cy.get(categorias.botao_atualizar()).click()
	aguardar(`@${alias}`, 302)
	cy.get(categorias.mensagem_atualizacao()).should('be.visible').and('contain.text', 'Item atualizado.')
})

Cypress.Commands.add('editar_categoria_recados_rapidamente', (dados) => {
	cy.pesquisar_categoria_recados(dados.nome)
	const nome = `${dados.nome} rapida`
	const slug = `${dados.slug}-rapida`
	// Aguardar a inicialização do editor e revelar a ação com hover nativo.
	cy.window().its('inlineEditTax.what').should('eq', '#tag-')
	cy.get(categorias.linha_por_id(dados.id)).find(categorias.link_nome()).realHover()
	cy.get(categorias.linha_por_id(dados.id)).find(categorias.botao_edicao_rapida()).should(($botao) => {
		expect($botao[0].getBoundingClientRect().left, 'ação revelada pelo hover').to.be.at.least(0)
	}).realClick({ scrollBehavior: false })
	cy.get(categorias.linha_edicao_rapida(dados.id)).should('be.visible').within(() => {
		preencher(categorias.campo_nome_rapido(), nome)
		preencher(categorias.campo_slug_rapido(), slug)
		const alias = esperarAjax('inline-save-tax', { tax_ID: dados.id })
		cy.get(categorias.botao_atualizar_rapido()).click()
		aguardar(alias, 200)
	})
	cy.get(categorias.linha_edicao_rapida(dados.id)).should('not.exist')
	cy.get(categorias.linha_por_id(dados.id)).find(categorias.link_nome()).should('have.text', nome)
	cy.then(() => { Object.assign(dados, { nome, slug }) })
})

Cypress.Commands.add('validar_nome_obrigatorio_categoria_recados', () => {
	cy.get(categorias.mensagem_erro()).should('be.visible').and('contain.text', 'Um nome é necessário para esse termo.')
	cy.get(categorias.campo_nome()).should('have.value', '')
	cy.get(categorias.campo_nome_invalido()).should('exist')
})

Cypress.Commands.add('validar_categoria_recados_nao_criada', (dados) => {
	cy.pesquisar_categoria_recados(dados.slug)
	cy.get(categorias.linhas()).should('not.exist')
	cy.get(categorias.sem_resultados()).should('be.visible').and('have.text', 'Nenhuma categoria foi encontrada.')
})

Cypress.Commands.add('validar_hierarquia_categorias_recados', (ascendente, filha) => {
	cy.pesquisar_categoria_recados(ascendente.identificador)
	cy.get(categorias.linhas()).should('have.length', 2)
	cy.get(categorias.linha_por_id(ascendente.id)).should('have.class', 'level-0')
	cy.get(categorias.linha_por_id(filha.id)).should('have.class', 'level-1')
	cy.get(categorias.linha_por_id(filha.id)).find(categorias.ascendente_interno()).should('have.text', ascendente.id)
	cy.abrir_edicao_categoria_recados(filha)
	cy.validar_edicao_categoria_recados(filha)
	cy.reload()
	cy.validar_edicao_categoria_recados(filha)
})

Cypress.Commands.add('excluir_categoria_recados_propria', (dados) => {
	expect(dados.id, 'ID registrado durante a criação').to.match(/^\d+$/)
	cy.pesquisar_categoria_recados(dados.identificador)
	cy.get(categorias.linha_por_id(dados.id)).within(() => {
		cy.get(categorias.link_nome()).should('contain.text', dados.identificador)
		cy.get(categorias.coluna_contagem()).should(($celula) => expect($celula.text().trim(), 'categoria própria sem recados associados').to.eq('0'))
		const alias = esperarAjax('delete-tag', { tag_ID: dados.id })
		cy.get(categorias.link_excluir()).click({ force: true })
		aguardar(alias, 200)
	})
	cy.get(categorias.linha_por_id(dados.id)).should('not.exist')
})
