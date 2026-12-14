import { fakerPT_BR as faker } from '@faker-js/faker'

export const gerarCategoriaRecados = (opcoes = {}) => {
	const identificador = faker.string.uuid()
	return {
		identificador,
		nome: `Categoria Recados ${identificador}`,
		slug: `categoria-recados-${identificador}`,
		descricao: faker.lorem.sentence(),
		ascendente: 'Nenhum',
		ascendenteId: null,
		contagem: '0',
		...opcoes,
	}
}
