import { gerarRecado } from './gerar_recado'

export const gerarRecadoNovoItem = (opcoes = {}) => {
	const dados = gerarRecado()
	return {
		...dados,
		resumo: `Resumo do recado ${dados.identificador}`,
		servidoresPublicos: false,
		redeParceira: false,
		categoriasProprias: [1, 2].map((indice) => `QA Categoria ${indice} ${dados.identificador}`),
		tagsProprias: [1, 2, 3].map((indice) => `qa-tag-${indice}-${dados.identificador}`),
		arquivoImagem: `qa-recado-${dados.identificador}.png`,
		...opcoes,
	}
}
