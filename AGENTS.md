# Regras da esteira

Este arquivo é a fonte única das regras da esteira. Antes de trabalhar, leia este arquivo e o documento do papel correspondente em `docs/esteira/papeis/`. As instruções são Markdown simples para funcionarem no Codex e no Claude Code.

## Papéis

Há seis papéis: Planejador, Arquiteto, Designer, Desenvolvedor, Revisor e Testador. O Planejador escreve histórias e coordena o quadro; o Arquiteto avalia decisões estruturais; o Designer avalia UX e identidade visual após o Arquiteto; o Desenvolvedor implementa e testa; o Revisor avalia o PR sem corrigir; o Testador confere os critérios e executa os testes.

- `docs/esteira/papeis/planejador.md`
- `docs/esteira/papeis/arquiteto.md`
- `docs/esteira/papeis/designer.md`
- `docs/esteira/papeis/desenvolvedor.md`
- `docs/esteira/papeis/revisor.md`
- `docs/esteira/papeis/testador.md`

## Fonte da verdade e quadro

Cada história é uma issue deste repositório. O [Projeto Esteira - Arca do Aventureiro](https://github.com/users/Kaio-fig/projects/2) é a fonte da verdade do andamento; não mantenha listas paralelas de tarefas.

A visualização Board `Quadro` tem seis colunas nesta ordem: `Backlog`, `Pronta para fazer`, `Fazendo`, `Revisão`, `Pronta para merge` e `Feita`. Issue aberta nova entra em `Backlog`; issue fechada vai para `Feita`.

Para mover uma issue, execute `python scripts/mover_card.py NUMERO "COLUNA"`. O script aceita somente os seis nomes acima e usa o `gh` autenticado.

## Fluxo de uma história

1. O Planejador transforma o pedido em issue com contexto, trabalho, fora de escopo e critérios verificáveis. Antes de pedir aprovação, consulta o Arquiteto e depois o Designer. Registra na issue o parecer visual ou a ausência de impacto visual.
2. A issue fica em `Backlog`. A pessoa responsável aprova a história e as decisões estruturais difíceis de desfazer, depois move o card para `Pronta para fazer`. Agentes não fazem esse movimento.
3. O Desenvolvedor cria uma branch com o número da issue, como `12-validar-ficha`, e move o card para `Fazendo`.
4. Ao concluir implementação e testes, abre um PR com `Closes #12` e move o card para `Revisão`.
5. Revisor e Testador verificam o PR. O Designer confere a apresentação quando houver impacto visual e registra seu parecer no PR. Mudanças estruturais sem decisão registrada são devolvidas.
6. Depois de revisão, conferência visual quando aplicável e testes aprovados, o card vai para `Pronta para merge`.
7. Somente a pessoa responsável faz o merge. O fechamento da issue move o card para `Feita`.

## Regras permanentes

- Uma issue, uma branch e um PR. Histórias devem caber em um ou dois dias.
- A pessoa responsável aprova cada história antes do início e faz todo merge.
- Se surgir decisão estrutural não descrita na issue, pare essa parte e consulte o Arquiteto.
- Decisões estruturais ficam em `docs/esteira/decisoes.md`; se mudarem a organização, atualize também a seção correspondente do README.
- Ninguém diz que algo funciona sem executar as verificações e mostrar o resultado real.
- Nunca inclua senhas, tokens, chaves ou dados pessoais de jogadores no código, no repositório, nas issues ou nos PRs.
- O Designer preserva regras, dados e funcionalidades estabelecidas. O Desenvolvedor implementa os ajustes.
- Escolha a solução mais simples que atende ao pedido. Dependências ou estrutura adicional precisam de justificativa escrita na issue.

## Estado técnico

O README e `docs/esteira/decisoes.md` distinguem o código PHP/MySQL atualmente observado do Laravel escolhido como base da futura refatoração. Esta esteira não autoriza uma migração sem uma issue própria aprovada.
