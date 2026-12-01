import { Novo_Item_Recados_Localizadores, Lista_Recados_Localizadores } from '../locators/recados_locators'

const editor = new Novo_Item_Recados_Localizadores()
const lista = new Lista_Recados_Localizadores()

const preencher = (seletor, valor) => cy.get(seletor).should('be.visible').clear().type(valor, { delay: 0, parseSpecialCharSequences: false })
const textoVisivel = ($elemento) => {
	const copia = $elemento.clone()
	copia.find(editor.texto_acessivel()).remove()
	return copia.text().replace(/\s+/g, ' ').trim()
}
const configurarToggle = (seletor, habilitado) => {
	cy.get(seletor).then(($input) => {
		if ($input.prop('checked') !== habilitado) {
			cy.get(seletor).parent(editor.rotulo_toggle()).find(editor.controle_toggle()).should('be.visible').click()
		}
	})
	cy.get(seletor).should(habilitado ? 'be.checked' : 'not.be.checked')
}

Cypress.Commands.add('preparar_novo_recado', (dados) => {
	cy.visit('/wp-admin/post-new.php?post_type=destaque')
	cy.get(editor.campo_id()).invoke('val').then((id) => { dados.id = id })
	preencher(editor.campo_titulo(), dados.titulo)
	preencher(editor.campo_subtitulo(), dados.subtitulo)
	cy.get(editor.aba_codigo()).click()
	preencher(editor.campo_conteudo(), dados.conteudo)
	preencher(editor.campo_resumo(), dados.resumo)
	configurarToggle(editor.checkbox_destaque(), dados.destaque)
	configurarToggle(editor.checkbox_servidores(), dados.servidoresPublicos)
	configurarToggle(editor.checkbox_rede_parceira(), dados.redeParceira)
})

Cypress.Commands.add('adicionar_categorias_novo_recado', (dados, quantidade) => {
	dados.categoriasEsperadas = dados.categoriasProprias.slice(0, quantidade)
	cy.get(editor.adicionar_categoria()).click()
	dados.categoriasEsperadas.forEach((nome, indice) => {
		const alias = `categoriaNovoRecado${indice}`
		cy.intercept('POST', '**/wp-admin/admin-ajax.php', (req) => {
			const body = new URLSearchParams(req.body)
			if (body.get('action') === 'add-categorias-destaque' && body.get('newcategorias-destaque') === nome) req.alias = alias
		})
		preencher(editor.campo_nova_categoria(), nome)
		cy.get(editor.botao_adicionar_categoria()).click()
		cy.wait(`@${alias}`).then(({ response }) => expect(response.statusCode).to.eq(200))
		cy.get(editor.lista_categorias()).contains(editor.rotulo_categoria(), nome).find(editor.checkbox_categoria()).should('be.checked')
	})
})

Cypress.Commands.add('adicionar_tags_novo_recado', (dados) => {
	dados.tagsEsperadas = [...dados.tagsProprias]
	dados.tagsProprias.forEach((tag) => {
		preencher(editor.campo_nova_tag(), tag)
		cy.get(editor.botao_adicionar_tag()).click()
	})
	cy.validar_tags_novo_recado(dados)
})

Cypress.Commands.add('remover_tag_novo_recado', (dados) => {
	const tagRemovida = dados.tagsProprias[2]
	cy.get(editor.itens_tags()).filter((_, item) => textoVisivel(Cypress.$(item)) === tagRemovida)
		.should('have.length', 1).find(editor.botao_remover_tag()).click()
	cy.then(() => {
		dados.tagsEsperadas = dados.tagsProprias.filter((tag) => tag !== tagRemovida)
	})
})

Cypress.Commands.add('enviar_imagem_destacada_recado', (dados) => {
	const alias = `uploadImagemRecado${dados.identificador.replace(/-/g, '')}`
	cy.get(editor.link_imagem_destacada()).click()
	cy.get(editor.aba_upload()).click()
	cy.intercept({ method: 'POST', pathname: '/wp-admin/async-upload.php', times: 1 }).as(alias)
	const caminhoImagem = `${Cypress.config('downloadsFolder')}/recados/${dados.arquivoImagem}`
	cy.readFile('cypress/fixtures/recados/imagem-destacada.png', null).then((conteudo) => cy.writeFile(caminhoImagem, conteudo, null))
	// Input nativo oculto pelo modal; selecionar o PNG binário com nome único.
	cy.get(editor.campo_upload()).selectFile(caminhoImagem, { force: true })
	cy.wait(`@${alias}`).then(({ response }) => {
		expect(response.statusCode).to.eq(200)
		const body = typeof response.body === 'string' ? JSON.parse(response.body) : response.body
		expect(body.success, body.success ? 'upload concluído' : body.data?.message || 'falha no upload sem mensagem').to.eq(true)
		expect(body.data.filename, 'arquivo próprio enviado').to.eq(dados.arquivoImagem)
		expect(body.data.id, 'ID da imagem enviada').to.be.a('number').and.be.greaterThan(0)
		dados.imagemId = String(body.data.id)
		cy.get(editor.midia_por_id(dados.imagemId)).should('have.class', 'selected')
	})
	cy.get(editor.botao_definir_imagem()).should('not.be.disabled').click()
	cy.get(editor.modal_midia()).should('not.exist')
	cy.then(() => cy.get(editor.id_imagem_destacada()).should('have.value', dados.imagemId))
})

Cypress.Commands.add('validar_textos_novo_recado', (dados) => {
	cy.get(editor.campo_id()).should('have.value', dados.id)
	cy.get(editor.campo_titulo()).should('have.value', dados.titulo)
	cy.get(editor.campo_subtitulo()).should('have.value', dados.subtitulo)
	cy.get(editor.campo_resumo()).should('have.value', dados.resumo)
	cy.get(editor.campo_conteudo()).should(($campo) => {
		const documento = new DOMParser().parseFromString($campo.val(), 'text/html')
		expect(documento.body.textContent.trim(), 'conteúdo do novo recado').to.eq(dados.conteudo)
	})
	cy.get(editor.status()).should('have.value', 'publish')
})

Cypress.Commands.add('validar_opcoes_novo_recado', (dados) => {
	cy.get(editor.checkbox_destaque()).should(dados.destaque ? 'be.checked' : 'not.be.checked')
	cy.get(editor.checkbox_servidores()).should(dados.servidoresPublicos ? 'be.checked' : 'not.be.checked')
	cy.get(editor.checkbox_rede_parceira()).should(dados.redeParceira ? 'be.checked' : 'not.be.checked')
})

Cypress.Commands.add('validar_categorias_novo_recado', (dados) => {
	cy.get(editor.categorias_marcadas()).should('have.length', dados.categoriasEsperadas.length)
	dados.categoriasEsperadas.forEach((nome) => {
		cy.get(editor.lista_categorias()).contains(editor.rotulo_categoria(), nome).find(editor.checkbox_categoria()).should('be.checked')
	})
})

Cypress.Commands.add('validar_tags_novo_recado', (dados) => {
	cy.get(editor.itens_tags()).should(($itens) => {
		const encontradas = [...$itens].map((item) => textoVisivel(Cypress.$(item)))
		expect(encontradas, 'tags visíveis, sem os textos dos botões para leitores de tela').to.have.members(dados.tagsEsperadas)
		expect(encontradas).to.have.length(dados.tagsEsperadas.length)
	})
})

Cypress.Commands.add('validar_imagem_destacada_recado', (dados) => {
	cy.get(editor.id_imagem_destacada()).should('have.value', dados.imagemId)
	cy.get(editor.imagem_destacada()).should('be.visible').and('have.attr', 'src').and('include', dados.arquivoImagem)
	cy.get(editor.imagem_destacada()).should(($img) => expect($img[0].naturalWidth, 'imagem carregada').to.be.greaterThan(0))
})

Cypress.Commands.add('reabrir_novo_recado_publicado', (dados) => {
	cy.reload()
	cy.validar_textos_novo_recado(dados)
	cy.abrir_recado_proprio(dados)
	cy.validar_textos_novo_recado(dados)
})

Cypress.Commands.add('validar_destaque_novo_recado_na_lista', (dados) => {
	cy.pesquisar_recado(dados.titulo)
	cy.validar_busca_recado(dados)
	cy.get(lista.linha_por_id(dados.id)).find(lista.coluna_destaque()).should(($celula) => {
		expect(textoVisivel($celula), 'destaque na listagem').to.eq(dados.destaque ? 'Sim' : '—')
	})
})

Cypress.Commands.add('validar_taxonomias_novo_recado_na_lista', (dados, tipo) => {
	cy.pesquisar_recado(dados.titulo)
	cy.validar_busca_recado(dados)
	const seletor = tipo === 'categorias' ? lista.coluna_categoria() : lista.coluna_tags()
	const esperadas = tipo === 'categorias' ? dados.categoriasEsperadas : dados.tagsEsperadas
	cy.get(lista.linha_por_id(dados.id)).find(seletor).should(($celula) => {
		const encontradas = textoVisivel($celula).split(',').map((texto) => texto.trim())
		expect(encontradas, `${tipo} na listagem`).to.have.members(esperadas)
		expect(encontradas).to.have.length(esperadas.length)
	})
})
