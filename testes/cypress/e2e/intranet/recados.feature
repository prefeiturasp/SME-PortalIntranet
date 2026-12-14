# language: pt
Funcionalidade: Recados - Todos os Recados

  @recados_todos
  Cenário: Deve exibir as informações de um recado na listagem
    Dado que possuo um recado próprio publicado com categoria, tag e destaque na home
    Quando acesso Todos os Recados e localizo meu recado
    Então devo visualizar título, autor, destaque, categoria, tags e data do meu recado

  @recados_todos
  Cenário: Deve pesquisar um recado existente pelo título
    Dado que possuo um recado próprio publicado para Todos os Recados
    Quando pesquiso pelo título único do meu recado
    Então devo visualizar somente meu recado pesquisado

  @recados_todos
  Cenário: Deve persistir a edição do recado após recarregar
    Dado que possuo um recado próprio publicado para Todos os Recados
    Quando edito título, conteúdo e subtítulo do meu recado
    E salvo as alterações do meu recado
    Então as alterações do recado devem permanecer após recarregar e reabrir

  # Recados > Novo Item: manter os cenários novos ao final desta feature.
  @recados_novo_item
  Cenário: Deve publicar um novo recado com dados textuais
    Dado que preencho um novo recado com título, conteúdo, subtítulo e resumo próprios
    Quando publico meu novo recado
    Então os textos do novo recado devem permanecer após recarregar e reabrir

  @recados_novo_item
  Esquema do Cenário: Deve persistir destaque na página principal como <destaque>
    Dado que preencho um novo recado com destaque na página principal "<destaque>"
    Quando publico meu novo recado
    Então a opção de destaque deve permanecer e corresponder à listagem

    Exemplos:
      | destaque |
      | Sim      |
      | Não      |

  @recados_novo_item
  Esquema do Cenário: Deve persistir grupos com servidores <servidores> e rede parceira <rede>
    Dado que preencho um novo recado para servidores públicos "<servidores>" e rede parceira "<rede>"
    Quando publico meu novo recado
    Então as duas opções de grupos de usuários devem permanecer após recarregar e reabrir

    Exemplos:
      | servidores | rede |
      | Sim        | Não  |
      | Não        | Sim  |
      | Sim        | Sim  |
      | Não        | Não  |

  @recados_novo_item
  Esquema do Cenário: Deve associar categorias próprias ao novo recado - quantidade <quantidade>
    Dado que preencho um novo recado com título, conteúdo, subtítulo e resumo próprios
    E adiciono categorias próprias ao novo recado na quantidade <quantidade>
    Quando publico meu novo recado
    Então as categorias próprias devem permanecer no formulário e na listagem

    Exemplos:
      | quantidade |
      | 1          |
      | 2          |

  @recados_novo_item
  Cenário: Deve adicionar tags e persistir a remoção de uma tag própria
    Dado que preencho um novo recado com título, conteúdo, subtítulo e resumo próprios
    E adiciono três tags próprias ao novo recado
    Quando publico meu novo recado
    E reabro meu recado e removo somente a terceira tag própria
    Então somente as duas tags mantidas devem persistir no formulário e na listagem

  @recados_novo_item 
  Cenário: Deve publicar um novo recado com imagem destacada própria
    Dado que preencho um novo recado com título, conteúdo, subtítulo e resumo próprios
    E envio uma imagem própria como imagem destacada do novo recado
    Quando publico meu novo recado
    Então a imagem destacada própria deve permanecer após recarregar e reabrir

  # Recados > Categorias de Recados
  @recados_categorias
  Cenário: Deve exibir os dados de uma categoria própria de Recados
    Dado que possuo uma categoria própria de Recados com descrição
    Quando localizo minha categoria na listagem de Categorias de Recados
    Então devo visualizar nome, descrição, slug e contagem da minha categoria de Recados

  @recados_categorias
  Cenário: Deve cadastrar uma categoria de Recados somente com Nome
    Dado que acesso o cadastro de Categorias de Recados
    Quando cadastro uma categoria de Recados preenchendo somente Nome
    Então a categoria cadastrada somente com Nome deve permanecer após recarregar e reabrir

  @recados_categorias
  Cenário: Deve persistir a edição completa de uma categoria de Recados
    Dado que possuo uma categoria própria de Recados com descrição
    Quando edito nome, slug, descrição e ascendente da minha categoria de Recados
    Então os dados editados da categoria de Recados devem permanecer após recarregar e reabrir

  @recados_categorias
  Cenário: Deve impedir cadastro de categoria de Recados sem Nome
    Dado que acesso o cadastro de Categorias de Recados
    Quando tento cadastrar uma categoria de Recados sem Nome
    Então devo visualizar o erro real de Nome obrigatório da categoria de Recados
    E a categoria de Recados sem Nome não deve ser cadastrada

  @recados_categorias
  Cenário: Deve pesquisar uma categoria de Recados pelo nome único
    Dado que possuo uma categoria própria de Recados com descrição
    E possuo outra categoria própria de Recados como contraponto da busca
    Quando pesquiso pelo nome único da minha categoria de Recados
    Então devo visualizar somente minha categoria de Recados pesquisada

  @recados_categorias @recados_categorias_hierarquia
  Cenário: Deve persistir a hierarquia entre categorias de Recados
    Dado que acesso o cadastro de Categorias de Recados
    Quando cadastro categorias próprias de Recados como ascendente e filha
    Então a relação entre ascendente e filha deve permanecer em Categorias de Recados

  @recados_categorias @recados_categorias_rapida
  Cenário: Deve persistir nome e slug na edição rápida de Categorias de Recados
    Dado que possuo uma categoria própria de Recados com descrição
    Quando altero nome e slug da minha categoria pela edição rápida de Recados
    Então a edição rápida da categoria de Recados deve permanecer após recarregar e reabrir
