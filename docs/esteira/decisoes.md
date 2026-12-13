# Decisões da esteira e do projeto

## 2026-12-13 — Estado técnico existente (registrado depois)

**Contexto:** inspeção inicial do repositório `Repositorio-para-RPGs-online` para preparar a esteira.
**Fatos observados:** há páginas em `templates/`, arquivos PHP em `conection/`, estilos e imagens em `static/` e um dump chamado `arca_do_aventureiro.sql`. O dump contém tabelas para Ordem Paranormal e Tormenta20. Seu cabeçalho registra PHP 5.4.17 e MySQL 5.6.13 como metadados da exportação, não como confirmação do ambiente atual. A inspeção não encontrou `composer.json`, `artisan` ou a estrutura padrão do Laravel. Não foi identificada integração com serviços externos nesta inspeção.
**Opções consideradas:** não registradas para a organização atual.
**Decisão:** descrever somente o estado que está no repositório, sem inferir por que ele foi organizado assim.
**Por quê:** motivo não registrado para a organização original e para as escolhas de versão do dump.
**Consequências:** antes de mudar módulos ou banco, uma issue deve identificar o que existe e os riscos de compatibilidade.

## 2026-12-13 — Laravel como framework-alvo da refatoração

**Contexto:** a pessoa responsável definiu Laravel como base da futura modernização da Arca.
**Opções consideradas:** não registradas nesta decisão.
**Decisão:** usar PHP com Laravel como framework-alvo da refatoração; não afirmar que o repositório atual já usa Laravel.
**Por quê:** escolha explícita da pessoa responsável; motivo adicional não registrado.
**Consequências:** a aplicação atual continua sendo descrita como PHP/MySQL. Planejamento de migração, compatibilidade do banco, versão de PHP e estrutura Laravel precisa de issue própria aprovada antes de qualquer implementação.

## Fontes locais de regras

Os seguintes PDFs ficam fora do repositório, na pasta local `D:\rpg`, e servem como referência; não devem ser copiados para o GitHub:

- *Ordem Paranormal RPG — Livro de Regras v1.2* (`iniciativa-t20-ordem-paranormal-rpg-v1-2-vs-1-4.pdf`): livro-base de Ordem Paranormal.
- *Arquivos Secretos* (`arquivos-secretos-03-pr_bef6d670c7134cabcf5afcc6626f9766.pdf`): suplemento de Ordem Paranormal.
- *Sobrevivendo ao Horror v1.2* (`sobrevivendo-ao-horror-v1.2-upjbkr.pdf`): suplemento de Ordem Paranormal.
- *Tormenta20 — Livro Básico: Jogo do Ano* (`T20 - Livro Básico - Jogo do Ano.pdf`): livro-base de Tormenta20.
- *Heróis de Arton* (`T20-Herois-de-Arton-v1.1.pdf`): suplemento de Tormenta20.
- *Ameaças de Arton* (`toaz.info-t20-ameaas-de-arton-pr_2bdca755925eee4ef19c521a3611bb85.pdf`): suplemento de Tormenta20.

Use os livros para compreender e implementar regras em histórias futuras, sem transcrever trechos extensos. Registre a fonte e a edição necessária na issue correspondente.
