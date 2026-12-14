import { Given as Dado, When as Quando, Then as Entao, And as E, After } from 'cypress-cucumber-preprocessor/steps'
import { gerarRecadoNovoItem } from '../../utils/intranet/gerar_recado_novo_item'

let novoRecado

const preparar = (opcoes = {}) => {
	novoRecado = gerarRecadoNovoItem(opcoes)
	cy.autenticar_recados()
	cy.preparar_novo_recado(novoRecado)
}

Dado('que preencho um novo recado com título, conteúdo, subtítulo e resumo próprios', () => preparar())
Dado('que preencho um novo recado com destaque na página principal {string}', (valor) => preparar({ destaque: valor === 'Sim' }))
Dado('que preencho um novo recado para servidores públicos {string} e rede parceira {string}', (servidores, rede) => {
	preparar({ servidoresPublicos: servidores === 'Sim', redeParceira: rede === 'Sim' })
})

E('adiciono categorias próprias ao novo recado na quantidade {int}', (quantidade) => cy.adicionar_categorias_novo_recado(novoRecado, quantidade))
E('adiciono três tags próprias ao novo recado', () => cy.adicionar_tags_novo_recado(novoRecado))
E('envio uma imagem própria como imagem destacada do novo recado', () => cy.enviar_imagem_destacada_recado(novoRecado))
Quando('publico meu novo recado', () => cy.salvar_recado(novoRecado))

Entao('os textos do novo recado devem permanecer após recarregar e reabrir', () => cy.reabrir_novo_recado_publicado(novoRecado))
Entao('a opção de destaque deve permanecer e corresponder à listagem', () => {
	cy.reabrir_novo_recado_publicado(novoRecado)
	cy.validar_opcoes_novo_recado(novoRecado)
	cy.validar_destaque_novo_recado_na_lista(novoRecado)
})
Entao('as duas opções de grupos de usuários devem permanecer após recarregar e reabrir', () => {
	cy.reload()
	cy.validar_opcoes_novo_recado(novoRecado)
	cy.abrir_recado_proprio(novoRecado)
	cy.validar_opcoes_novo_recado(novoRecado)
})
Entao('as categorias próprias devem permanecer no formulário e na listagem', () => {
	cy.reload()
	cy.validar_categorias_novo_recado(novoRecado)
	cy.abrir_recado_proprio(novoRecado)
	cy.validar_categorias_novo_recado(novoRecado)
	cy.validar_taxonomias_novo_recado_na_lista(novoRecado, 'categorias')
})
E('reabro meu recado e removo somente a terceira tag própria', () => {
	cy.abrir_recado_proprio(novoRecado)
	cy.validar_tags_novo_recado(novoRecado)
	cy.remover_tag_novo_recado(novoRecado)
	cy.salvar_recado(novoRecado, true)
})
Entao('somente as duas tags mantidas devem persistir no formulário e na listagem', () => {
	cy.reload()
	cy.validar_tags_novo_recado(novoRecado)
	cy.abrir_recado_proprio(novoRecado)
	cy.validar_tags_novo_recado(novoRecado)
	cy.validar_taxonomias_novo_recado_na_lista(novoRecado, 'tags')
})
Entao('a imagem destacada própria deve permanecer após recarregar e reabrir', () => {
	cy.reload()
	cy.validar_imagem_destacada_recado(novoRecado)
	cy.abrir_recado_proprio(novoRecado)
	cy.validar_imagem_destacada_recado(novoRecado)
})

After({ tags: '@recados_novo_item' }, () => {
	if (novoRecado?.publicado) cy.remover_recado_proprio(novoRecado)
	novoRecado = undefined
})
