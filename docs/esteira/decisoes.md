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

## 2026-12-13 — Classes e trilhas por personagem; Sobrevivente suplementar

**Contexto:** a issue #3 monta fichas de Ordem Paranormal. A pessoa responsável definiu que uma ficha pode ter uma classe principal e, opcionalmente, de 1 a 5 estágios de Sobrevivente como classe suplementar, além de escolher recursos e trilhas.
**Opções consideradas:** guardar a segunda classe em texto ou reaproveitar o campo de patente; manter classe e trilha em campos únicos na ficha; criar uma relação própria para as classes e suas trilhas.
**Decisão:** usar `character_classes`, com uma linha `main` e uma linha `supplemental` opcional. Cada linha guarda sua classe e trilha; NEX e patente continuam na ficha e se aplicam à classe principal. Sem linha suplementar, a ficha tem zero estágios de Sobrevivente; quando existir, guarda de 1 a 5.
**Por quê:** a relação evita perder a trilha da classe suplementar e evita misturar NEX, patente e estágios em campos de texto ou de outro significado.
**Regra da Arca aprovada:** a classe principal fornece os valores iniciais e avança por NEX; cada estágio suplementar de Sobrevivente acrescenta +2 PV, +1 PE e +2 Sanidade, ou +2 PD no modo sem Sanidade. Não se soma a base inicial da classe Sobrevivente. O suplemento oficial descreve a classe Sobrevivente por estágios e a troca para outra classe, não essa combinação; a acumulação é uma regra própria do projeto.
**Consequências:** o esquema usa FKs compostas por sistema e valida na aplicação que existe no máximo uma classe de cada papel, que a classe suplementar é Sobrevivente e que a trilha pertence à classe escolhida. Testes cobrem 0, 1 e 5 estágios, os dois modos de recursos e a rejeição de combinações inválidas. Migrações copiam classe e trilha antigas para a linha principal; o rollback para antes de classes suplementares para com uma mensagem, em vez de apagar essa informação.

## Fontes locais de regras

Os seguintes PDFs ficam fora do repositório, na pasta local `D:\rpg`, e servem como referência; não devem ser copiados para o GitHub:

- *Ordem Paranormal RPG — Livro de Regras v1.2* (`iniciativa-t20-ordem-paranormal-rpg-v1-2-vs-1-4.pdf`): livro-base de Ordem Paranormal.
- *Arquivos Secretos* (`arquivos-secretos-03-pr_bef6d670c7134cabcf5afcc6626f9766.pdf`): suplemento de Ordem Paranormal.
- *Sobrevivendo ao Horror v1.2* (`sobrevivendo-ao-horror-v1.2-upjbkr.pdf`): suplemento de Ordem Paranormal.
- *Tormenta20 — Livro Básico: Jogo do Ano* (`T20 - Livro Básico - Jogo do Ano.pdf`): livro-base de Tormenta20.
- *Heróis de Arton* (`T20-Herois-de-Arton-v1.1.pdf`): suplemento de Tormenta20.
- *Ameaças de Arton* (`toaz.info-t20-ameaas-de-arton-pr_2bdca755925eee4ef19c521a3611bb85.pdf`): suplemento de Tormenta20.

Use os livros para compreender e implementar regras em histórias futuras, sem transcrever trechos extensos. Registre a fonte e a edição necessária na issue correspondente.

## 2027-01-01 — Designer na esteira

**Contexto:** a pessoa responsável aprovou a avaliação contínua da experiência de uso e da identidade visual após o parecer do Arquiteto.

**Opções consideradas:** manter a avaliação visual eventual ou documentar um papel consultivo na esteira existente.

**Decisão:** incluir o Designer após o Arquiteto no planejamento e na conferência visual do PR quando houver impacto na interface.

**Consequências:** o parecer e os critérios visuais ficam na issue e as observações de revisão ficam no PR. O Desenvolvedor aplica os ajustes, preservando funcionalidades. Histórias sem impacto visual registram uma frase. O quadro e as ferramentas permanecem os mesmos.

## 2027-01-01 — Seleção e isolamento de sistemas

**Contexto:** a issue #7 separa o acesso a Ordem e Tormenta20 antes da implementação da ficha T20.

**Opções consideradas:** bancos e aplicações separados ou catálogo comum com regras específicas por sistema.

**Decisão:** manter Laravel e o banco existentes, usando GameSystem, RuleSource e CatalogEntry para identificar o sistema. A seleção e as consultas comuns usam o código do sistema; as regras de Ordem continuam específicas. A ficha T20 será implementada na história #8.

**Consequências:** entradas e fontes são filtradas por sistema e fichas existentes mantêm seus dados. A interface identifica o sistema por nome e cor.


## 2027-01-01 — Ficha inicial de Tormenta20

**Contexto:** a história #8 cria fichas próprias de T20 sem confundir nível com NEX.

**Opções consideradas:** criar outro banco ou manter o catálogo comum com dados específicos da ficha T20.

**Decisão:** manter o catálogo comum e guardar nível, atributos, escolhas e mana em `character_t20_details`. Magias conhecidas ficam em `character_spells`. O campo NEX passa a aceitar ausência para fichas T20. A decisão foi aprovada no planejamento da história.

**Consequências:** fichas de Ordem mantêm seus campos. A ficha T20 valida sistema, classe, atributos, poderes e círculos no servidor. O catálogo inicial e suas páginas ficam em `database/seeders/data/t20_starter.json`, com cobertura ampliada nas histórias seguintes. A interface usa vermelho e bronze e identifica o sistema pelo nome.
