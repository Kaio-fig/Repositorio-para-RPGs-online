# Cobertura do catálogo de poderes T20

Fonte consultada em 2027-01-01: *Tormenta20 — Livro Básico*, edição Jogo do Ano. As páginas são as impressas no livro. A carga lê `database/seeders/data/t20_powers_basic.json` e reutiliza a fonte do catálogo T20.

| Categoria | Entradas |
| --- | ---: |
| Poderes de classe | 298 |
| Poderes gerais | 68 |
| Poderes concedidos | 72 |
| Poderes da Tormenta | 22 |

Os poderes concedidos são 80 vínculos com divindades. Nomes compartilhados usam uma entrada com mais de uma divindade. Poderes de classe com o mesmo nome em classes diferentes permanecem separados.

## Poderes de classe por classe

| Classe | Entradas |
| --- | ---: |
| Arcanista | 21 |
| Bardo | 20 |
| Bucaneiro | 19 |
| Bárbaro | 20 |
| Cavaleiro | 21 |
| Caçador | 22 |
| Clérigo | 18 |
| Druida | 22 |
| Guerreiro | 19 |
| Inventor | 30 |
| Ladino | 20 |
| Lutador | 23 |
| Nobre | 18 |
| Paladino | 25 |


## Limites e exclusões

- Poderes exclusivos de origem continuam no catálogo inicial e só podem ser escolhidos pela origem correspondente. Habilidades básicas de classe, magias, itens, distinções e suplementos não entram nesta contagem.
- A ficha atualmente permite Guerreiro e Arcanista com caminho Mago. As demais classes estão indexadas para consulta, mas sua criação ainda não está disponível.
- Requisitos que dependem de uma escolha adicional ou de uma condição narrativa ainda não representada são exibidos e bloqueados na ficha. A referência textual acompanha esses registros para futura implementação.
- Aumento de Atributo registra uma escolha por ficha. Repetições em patamares diferentes ainda precisam de suporte próprio. Efeitos situacionais dos poderes são consultados no resumo e não são simulados automaticamente.
- O filtro de magias usa escola, tradição e círculo do catálogo disponível. A contagem de três é uma referência visual solicitada para facilitar escolhas e não impede a troca. A lista de magias ainda é a seleção inicial, com magias arcanas.

Para repetir a carga em uma instalação local, execute `php artisan db:seed --class=TormentaCatalogSeeder` depois das migrações. A carga atualiza os registros da fonte pelo nome e tipo sem apagar fichas ou conteúdo próprio.
