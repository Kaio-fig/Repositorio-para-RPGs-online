# Arca do Aventureiro

Repositório para RPGs de mesa desenvolvido como Trabalho de Conclusão de Curso por Kaio Figueiredo e Guilherme Mazetti, da Faculdade Francisco Maeda (FAFRAM).

## Como o projeto está organizado

O repositório mantém a aplicação PHP antiga em `templates/`, `conection/` e `static/`, além do dump `arca_do_aventureiro.sql`. A refatoração Laravel está sendo construída na raiz, com `app/`, `routes/`, `resources/` e `database/`; a ficha de Ordem Paranormal está disponível e a seleção de sistemas prepara a ficha de Tormenta20. As áreas antigas e o dump são preservados enquanto a migração acontece.

O novo catálogo de regras fica no banco em `catalog_entries`, separado por sistema e fonte; itens próprios ficam identificados pelo dono. As fichas guardam classes e trilhas em `character_classes`, com uma classe principal e uma classe Sobrevivente suplementar opcional. O cálculo usa os dados da classe principal e soma os ganhos aprovados dos estágios suplementares, sem misturar opções de T20. O catálogo permite selecionar o sistema; a ficha T20 será implementada na história #8.

As decisões de estrutura e as regras próprias da Arca estão em [`docs/esteira/decisoes.md`](docs/esteira/decisoes.md). Os livros locais indicados para consulta são referências das regras, não arquivos do projeto. Os dois livros-base são *Ordem Paranormal RPG — Livro de Regras v1.2* e *Tormenta20 — Livro Básico: Jogo do Ano*. *Arquivos Secretos*, *Sobrevivendo ao Horror v1.2*, *Heróis de Arton* e *Ameaças de Arton* são suplementos. Não copie os PDFs ou blocos extensos de regras para este repositório.

## Rodar localmente

O Laravel fica na raiz; o XAMPP fornece o MySQL. Inicie o MySQL no painel do XAMPP. Para testar a ficha nova, crie um banco vazio chamado `arca_do_aventureiro_laravel` com codificação `utf8mb4`. Isso preserva o banco da aplicação antiga. Na pasta do projeto, copie `.env.example` para `.env` se ainda não existir e confira `DB_DATABASE`, usuário e senha.

```powershell
composer install
D:\xampp\php\php.exe artisan key:generate
D:\xampp\php\php.exe artisan migrate --seed
D:\xampp\php\php.exe artisan serve
```

Abra `http://127.0.0.1:8000` e crie uma conta de teste. A ficha nova usa as rotas do Laravel. O endereço do projeto em `localhost/rpg/...` ou a tela `templates/meus_personagens.php` abre a aplicação antiga, que procura tabelas legadas como `personagens_op`. Para testar a branch Laravel, mantenha `artisan serve` aberto e use a porta 8000.

No Git Bash, com PHP e Composer disponíveis, o banco pode ser criado com `/d/Xampp/mysql/bin/mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS arca_do_aventureiro_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`. Ajuste a autenticação se o seu MySQL exigir senha.

## Como contribuir

O quadro e a fonte da verdade do trabalho são as [issues](https://github.com/Kaio-fig/Repositorio-para-RPGs-online/issues) e o [Projeto Esteira - Arca do Aventureiro](https://github.com/users/Kaio-fig/projects/2), na visualização Board `Quadro`.

1. Cada mudança começa por uma issue aprovada pela pessoa responsável.
2. Use uma branch com o número da issue, como `12-nome-curto`.
3. Faça uma mudança por issue e rode as verificações descritas nos critérios de aceite.
4. Abra um PR com `Closes #12` e passe o card para `Revisão` com `python scripts/mover_card.py 12 "Revisão"`.
5. Depois da revisão e dos testes, o card pode ir para `Pronta para merge`. Somente a pessoa responsável faz o merge.

Os papéis, as regras e os comandos da esteira estão em [`AGENTS.md`](AGENTS.md) e `docs/esteira/papeis/`.

## Avaliação visual na esteira

Após o Arquiteto, o Designer avalia a experiência de uso e a identidade visual. O parecer fica na issue. Quando a interface muda, o Designer confere o resultado no PR e registra observações. O Desenvolvedor aplica os ajustes preservando as funcionalidades existentes.
