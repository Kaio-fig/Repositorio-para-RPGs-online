# Magias e equipamento de Tormenta20

Fonte consultada em 2027-01-02, *Tormenta20 — Livro Básico*, edição Jogo do Ano. As referências usam as páginas impressas. A carga reaproveita a fonte T20 e mantém os IDs existentes.

## Cobertura

- 196 magias descritas, incluindo arcanas, divinas e universais. Escola, círculo e custo básico de 1, 3, 6, 10 ou 15 PM ficam no catálogo.
- 164 entradas de equipamento comum, armas, munições, armaduras, escudos, esotéricos, ferramentas, vestuário, montarias e veículos.
- 96 itens mágicos específicos, 32 poções da tabela e um pergaminho por magia. O pergaminho representa a magia armazenada, sem preço calculado.
- 87 melhorias, materiais e encantos. A ficha confere tipo de item, pré-requisitos, incompatibilidades, limite de quatro melhorias e três encantos. Escolhas de magia e perícia são verificadas no catálogo.

## Limites

Serviços, preços de fabricação e tabelas aleatórias não são itens selecionáveis. Poções com aprimoramentos específicos são representadas pela versão básica da magia, salvo os preços explicitamente registrados. Itens específicos não recebem novas modificações. Efeitos situacionais continuam descritos no livro. A ficha de Clérigo disponível cobre devoção a uma divindade, dois poderes concedidos e magias divinas ou universais. O culto ao Panteão ainda não está disponível.

Para atualizar a carga local, execute `php artisan db:seed --class=TormentaCatalogSeeder` após as migrações. A carga não apaga fichas nem entradas próprias.
