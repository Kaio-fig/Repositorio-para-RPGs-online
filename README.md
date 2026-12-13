# Arca do Aventureiro

Repositório para RPGs de mesa desenvolvido como Trabalho de Conclusão de Curso por Kaio Figueiredo e Guilherme Mazetti, da Faculdade Francisco Maeda (FAFRAM).

## Como o projeto está organizado

O código versionado atualmente é um site escrito em PHP, com páginas HTML/CSS em `templates/` e `static/`, scripts PHP em `conection/` e um dump MySQL em `arca_do_aventureiro.sql`. Há conteúdo para Ordem Paranormal e Tormenta20, incluindo modelos de ficha e tabelas específicas no banco. O cabeçalho do dump informa PHP 5.4.17 e MySQL 5.6.13 como metadados do ambiente de exportação; isso não confirma quais versões estão instaladas hoje.

Não foram encontrados `composer.json`, `artisan` nem a estrutura de pastas padrão de Laravel na revisão inicial. PHP com Laravel foi escolhido pela pessoa responsável como base da futura refatoração; a aplicação atual ainda não foi migrada. A decisão e o levantamento inicial estão em [`docs/esteira/decisoes.md`](docs/esteira/decisoes.md).

Os livros locais indicados para consulta são referências das regras, não arquivos do projeto. Os dois livros-base são *Ordem Paranormal RPG — Livro de Regras v1.2* e *Tormenta20 — Livro Básico: Jogo do Ano*. *Arquivos Secretos*, *Sobrevivendo ao Horror v1.2*, *Heróis de Arton* e *Ameaças de Arton* são suplementos. Não copie os PDFs ou blocos extensos de regras para este repositório.

## Como contribuir

O quadro e a fonte da verdade do trabalho são as [issues](https://github.com/Kaio-fig/Repositorio-para-RPGs-online/issues) e o [Projeto Esteira - Arca do Aventureiro](https://github.com/users/Kaio-fig/projects/2), na visualização Board `Quadro`.

1. Cada mudança começa por uma issue aprovada pela pessoa responsável.
2. Use uma branch com o número da issue, como `12-nome-curto`.
3. Faça uma mudança por issue e rode as verificações descritas nos critérios de aceite.
4. Abra um PR com `Closes #12` e passe o card para `Revisão` com `python scripts/mover_card.py 12 "Revisão"`.
5. Depois da revisão e dos testes, o card pode ir para `Pronta para merge`. Somente a pessoa responsável faz o merge.

Os papéis, as regras e os comandos da esteira estão em [`AGENTS.md`](AGENTS.md) e `docs/esteira/papeis/`.
