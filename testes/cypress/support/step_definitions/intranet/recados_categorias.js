import { Given as Dado, When as Quando, Then as Entao, And as E, After } from 'cypress-cucumber-preprocessor/steps'
import { gerarCategoriaRecados } from '../../utils/intranet/gerar_categoria_recados'

let categoria
let ascendente
let criadas = []

const registrar = (opcoes = {}) => {
	const dados = gerarCategoriaRecados(opcoes)
	criadas.push(dados)
	return dados
}

Dado('que acesso o cadastro de Categorias de Recados', () => {
	criadas = []
	cy.autenticar_recados()
	cy.visitar_categorias_recados()
})
Dado('que possuo uma categoria própria de Recados com descrição', () => {
	criadas = []
	categoria = registrar()
	cy.autenticar_recados()
	cy.criar_categoria_recados_propria(categoria)
})

Quando('localizo minha categoria na listagem de Categorias de Recados', () => cy.pesquisar_categoria_recados(categoria.nome))
Entao('devo visualizar nome, descrição, slug e contagem da minha categoria de Recados', () => cy.validar_categoria_recados_na_lista(categoria))

Quando('cadastro uma categoria de Recados preenchendo somente Nome', () => {
	categoria = registrar({ descricao: '' })
	cy.preencher_categoria_recados(categoria, { apenasNome: true })
	cy.salvar_cadastro_categoria_recados(categoria, true)
})
Entao('a categoria cadastrada somente com Nome deve permanecer após recarregar e reabrir', () => {
	cy.reload()
	cy.pesquisar_categoria_recados(categoria.nome)
	cy.validar_categoria_recados_na_lista(categoria)
	cy.abrir_edicao_categoria_recados(categoria)
	cy.validar_edicao_categoria_recados(categoria)
	cy.reload()
	cy.validar_edicao_categoria_recados(categoria)
})

Quando('edito nome, slug, descrição e ascendente da minha categoria de Recados', () => {
	ascendente = registrar()
	cy.criar_categoria_recados_propria(ascendente)
	cy.abrir_edicao_categoria_recados(categoria)
	cy.then(() => {
		Object.assign(categoria, { nome: `${categoria.nome} editada`, slug: `${categoria.slug}-editada`, descricao: `Descrição editada ${categoria.identificador}`, ascendente: ascendente.nome, ascendenteId: ascendente.id })
		cy.atualizar_categoria_recados(categoria)
	})
})
Entao('os dados editados da categoria de Recados devem permanecer após recarregar e reabrir', () => {
	cy.reload()
	cy.validar_edicao_categoria_recados(categoria)
	cy.abrir_edicao_categoria_recados(categoria)
	cy.validar_edicao_categoria_recados(categoria)
	cy.pesquisar_categoria_recados(categoria.nome)
	cy.validar_categoria_recados_na_lista(categoria)
})

Quando('tento cadastrar uma categoria de Recados sem Nome', () => {
	categoria = gerarCategoriaRecados({ nome: '' })
	cy.preencher_categoria_recados(categoria)
	cy.salvar_cadastro_categoria_recados(categoria, false, false)
})
Entao('devo visualizar o erro real de Nome obrigatório da categoria de Recados', () => cy.validar_nome_obrigatorio_categoria_recados())
E('a categoria de Recados sem Nome não deve ser cadastrada', () => cy.validar_categoria_recados_nao_criada(categoria))

E('possuo outra categoria própria de Recados como contraponto da busca', () => {
	const outra = registrar()
	cy.criar_categoria_recados_propria(outra)
})
Quando('pesquiso pelo nome único da minha categoria de Recados', () => cy.pesquisar_categoria_recados(categoria.nome))
Entao('devo visualizar somente minha categoria de Recados pesquisada', () => cy.validar_pesquisa_categoria_recados(categoria))

Quando('cadastro categorias próprias de Recados como ascendente e filha', () => {
	ascendente = registrar()
	cy.criar_categoria_recados_propria(ascendente)
	cy.then(() => {
		categoria = registrar({ nome: `${ascendente.nome} filha`, ascendente: ascendente.nome, ascendenteId: ascendente.id })
		// O nome contém os UUIDs da família e da própria filha para busca e limpeza.
		categoria.nome += ` ${categoria.identificador}`
		cy.criar_categoria_recados_propria(categoria)
	})
})
Entao('a relação entre ascendente e filha deve permanecer em Categorias de Recados', () => cy.validar_hierarquia_categorias_recados(ascendente, categoria))

Quando('altero nome e slug da minha categoria pela edição rápida de Recados', () => cy.editar_categoria_recados_rapidamente(categoria))
Entao('a edição rápida da categoria de Recados deve permanecer após recarregar e reabrir', () => {
	cy.reload()
	cy.pesquisar_categoria_recados(categoria.nome)
	cy.validar_categoria_recados_na_lista(categoria)
	cy.abrir_edicao_categoria_recados(categoria)
	cy.validar_edicao_categoria_recados(categoria)
})

After({ tags: '@recados_categorias' }, () => {
	;[...criadas].reverse().forEach((dados) => { if (dados.id) cy.excluir_categoria_recados_propria(dados) })
	criadas = []
	categoria = undefined
	ascendente = undefined
})
