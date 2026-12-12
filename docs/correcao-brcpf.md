# Material para o autor do profilefield_brcpf

Material pronto para enviar a Thiago Serrao, autor do
[gfariasonline/moodle-profilefield_brcpf](https://github.com/gfariasonline/moodle-profilefield_brcpf).
**Quem envia é você.** Nada foi publicado no repositório dele.

São **duas partes independentes**, para o autor poder aceitar uma sem a outra:

| Parte | O que é | Arquivo |
|---|---|---|
| 1. Correções | CPF incompleto aceito (zeros à esquerda), texto sem números aceito, método que nunca roda, teclado numérico no celular | [`brcpf-parte1-correcoes.patch`](brcpf-parte1-correcoes.patch) |
| 2. Novidade | Converter um campo de texto **existente** para "CPF input" (e voltar), com simulação | [`brcpf-parte2-conversao.patch`](brcpf-parte2-conversao.patch) |

A parte 2 é aplicada **depois** da parte 1.

- **Se o autor aceitar as duas:** troque a pasta `profilefield_brcpf/` deste repositório pela versão oficial.
- **Se aceitar só a 1, ou nenhuma:** a cópia deste repositório continua valendo.

Versão do autor analisada: 2.1.1 (`2026082803`), commit `a8715564da3e367d64dc5de01c0ad46b3b916ecf`.
Nossa cópia: parte 1 = 2.1.2 (`2026121200`); partes 1 + 2 = 2.3.0 (`2026121204`).

---

## Passo a passo para enviar

Abra **uma issue para cada parte**, no GitHub do autor:

1. Entre em https://github.com/gfariasonline/moodle-profilefield_brcpf/issues e clique em **New issue**.
2. Cole o texto da issue (abaixo).
3. Anexe o patch: arraste o arquivo para a caixa de texto. Se o GitHub recusar a extensão `.patch`,
   renomeie para `.txt`.
4. Envie. Repita para a outra parte.

Alternativa para quem usa Git: fazer um *fork*, aplicar com `git apply` (primeiro a parte 1,
depois a 2) e abrir um *pull request* para cada parte.

---

## Issue 1: correções

> **Título:** Validação aceita CPF incompleto (ex.: "191") e texto sem números
>
> Olá, Thiago! Estamos usando o profilefield_brcpf (2.1.1) no Moodle 5.0 e 5.3 e encontramos
> alguns problemas na validação. Segue um patch com as correções e testes.
>
> **1. CPF incompleto é aceito por causa do preenchimento com zeros**
>
> `validate_cpf()` completa o valor com zeros à esquerda antes de conferir os dígitos
> (`str_pad($cpf, 11, '0', STR_PAD_LEFT)`). Um valor incompleto vira outro CPF, às vezes válido:
>
> - `191` vira `00000000191`, que é válido. O campo aceita e grava `191`.
> - Um CPF sem os 2 últimos dígitos (`143.890.026`) vira `00143890026`, também válido.
>   Numa simulação com 20 mil CPFs válidos cortados em 9 dígitos, cerca de 1% foi aceito.
>
> Como reproduzir: crie um campo do tipo CPF, digite `191` em "Editar perfil" e salve.
> Nenhum erro aparece, e o banco grava `191`.
>
> Correção: exigir exatamente 11 dígitos, sem completar com zeros.
>
> **2. Texto sem nenhum número é aceito como vazio**
>
> `edit_validate_field()` tira tudo que não é número e, se sobra vazio, não valida. Assim `abc`
> passa sem erro e é gravado como CPF vazio. Correção: só tratar como vazio o que vem vazio (ou só
> com espaços); qualquer outra coisa sem 11 dígitos válidos dá "CPF inválido".
>
> **3. `edit_field_set_data()` nunca é chamado**
>
> A classe pai (`profile_field_base`) não tem esse método, então o Moodle nunca o chama. A
> máscara já formata os números ao carregar o formulário, então o método foi removido.
>
> **4. Teclado numérico no celular**
>
> O campo passa a ter `inputmode="numeric"`.
>
> **Também no patch:** a normalização e a validação passaram para a classe
> `\profilefield_brcpf\cpf`, para outro código poder usar exatamente as mesmas regras do formulário;
> testes PHPUnit em `tests/field_test.php`; entrada 2.1.2 no CHANGES.md.
> Os testes passam no Moodle 5.0.12 e no 5.3.2+.
>
> **Pontos que notamos e não estão no patch:**
>
> - `cpf_is_unique()` carrega todos os CPFs do site a cada validação. Como o campo grava só
>   números, uma consulta `WHERE uid.data = :cpf` evitaria percorrer tudo em PHP (os valores
>   antigos, gravados antes dessa normalização, precisariam ser considerados).
> - `cpf_is_unique()` não ignora registros de contas excluídas. O Moodle apaga esses dados ao
>   excluir a conta, então só sobra resíduo de importação ou de manipulação do banco.
> - Provedor de privacidade: com mais de um campo CPF, `export_user_data()` grava todos os valores
>   no mesmo caminho (um sobrescreve o outro); e `delete_data_for_users()` não confere a lista de
>   usuários aprovada, só o contexto.
>
> Obrigado pelo plugin!

---

## Issue 2: converter um campo existente

> **Título:** Sugestão: converter um campo de texto existente para CPF input (sem criar campo novo)
>
> Olá, Thiago! Muitos sites já guardam o CPF num campo de perfil do tipo **texto**. O Moodle não
> deixa trocar o tipo de um campo existente, então hoje é preciso criar um campo novo e migrar os
> dados com `cli/migrate_cpf.php`, o que muda o nome breve, as configurações e tudo que depende do
> campo (relatórios, integrações, regras de cadastro).
>
> O patch em anexo (aplicar depois do patch da issue das correções) acrescenta:
>
> - **Página** `user/profile/field/brcpf/convert.php`, só para administradores, aberta pela
>   janela de novo campo (abaixo). Para cada campo de texto há
>   **Simular a conversão**, que conta os valores válidos, inválidos, repetidos e vazios sem mudar
>   nada, e depois a confirmação. Para cada campo CPF input há **Voltar para texto**.
> - **Na janela de novo campo CPF input:** dois botões, *Converter um campo existente* (abre a
>   página de conversão) e *Criar um campo CPF input novo* (mostra o formulário de sempre). Um
>   segundo campo deixaria o CPF guardado em dois lugares. Editar um campo existente não muda. Sem
>   JavaScript, os botões aparecem acima do formulário inteiro.
> - **CPFs repetidos:** enquanto o mesmo CPF estiver em mais de uma conta, o formulário recusa o
>   CPF para todas ("CPF já existe") e nenhuma delas consegue salvar o perfil. Ao lado de cada campo
>   CPF input, o botão **CPFs repetidos** lista essas contas (CPF mascarado) e, depois de confirmar,
>   apaga o CPF de todas (as contas continuam); cada pessoa digita de novo. Também por linha de
>   comando: `cli/clear_duplicates.php --field=cpf [--execute]`.
> - **Linha de comando** `cli/convert_field.php --field=cpf [--to=brcpf|text] [--execute]`.
> - A conversão muda **só o tipo** do campo e liga a validação. O campo mantém id, nome breve, nome,
>   categoria, configurações e os valores digitados. As configurações de texto ficam guardadas e são
>   restauradas ao voltar (com tamanho máximo de pelo menos 14, para caber `000.000.000-00`).
> - Fica registrado o evento padrão `user_info_field_updated`.
> - A página só grava por POST (com `sesskey`), como os botões de confirmação do Moodle já enviam.
> - Textos em inglês e português; testes PHPUnit (`tests/converter_test.php`,
>   `tests/define_test.php`, `tests/duplicates_test.php`); seção no README; entradas 2.2.0 a
>   2.3.0 no CHANGES.md;
>   `$plugin->supported` até 5.3.
>
> Testamos no Moodle 5.0.12, no 5.2.6+ e no 5.3.2+, com PHPUnit e no navegador (simular, converter, cadastro
> e edição de perfil depois da conversão, voltar para texto e converter de novo).
>
> Obrigado!

---

## Detalhes técnicos

**Parte 1**

| Arquivo | Mudança |
|---|---|
| `classes/cpf.php` | Novo. `normalize()` e `is_valid()` (exatamente 11 dígitos, sem `str_pad`). |
| `field.class.php` | `validate_cpf()` e `normalize_cpf()` usam a classe acima; vazio só quando o texto digitado é vazio; `inputmode="numeric"`; `edit_field_set_data()` removido. |
| `tests/field_test.php` | Novo. 12 testes. |
| `CHANGES.md`, `version.php` | 2.1.2 (`2026121200`). |

**Parte 2**

| Arquivo | Mudança |
|---|---|
| `classes/converter.php` | Novo. `preview()`, `to_brcpf()`, `to_text()`, `convertible_fields()`, `cpf_fields()`. |
| `define.class.php`, `amd/src/new_field_choice.js` (+ build) | Na janela de novo campo, os botões "converter" e "criar". O arquivo `amd/build` foi escrito à mão (sem o grunt); vale gerar de novo com `npx grunt amd`. |
| `convert.php` | Nova página. |
| `cli/convert_field.php` | Novo comando. |
| `lang/en`, `lang/pt_br` | Textos novos (as traduções do autor foram mantidas; em português o tipo se chama "Campo de CPF", como o nome do plugin). |
| `classes/duplicates.php`, `cli/clear_duplicates.php` | Novos. Lista e apaga CPFs repetidos. |
| `tests/converter_test.php`, `tests/define_test.php`, `tests/duplicates_test.php` | Novos. 18 testes. |
| `README.md`, `CHANGES.md`, `version.php` | 2.3.0 (`2026121204`), `supported` até 503. |

**Efeito colateral da parte 1:** CPFs que perderam o zero inicial em planilhas (10 dígitos, por
exemplo `1234567890` em vez de `01234567890`) passam a ser recusados no formulário. Para quem digita,
isso está certo: a pessoa vê o erro e corrige.

**Numeração de versão:** o Moodle não aceita "rebaixar" um plugin. Se o autor publicar com número
menor que o da nossa cópia (`2026121204`), espere uma versão oficial com número maior ou igual antes
de trocar.

**Correção de uma afirmação anterior:** a versão antiga deste documento dizia que o CPF de contas
excluídas continuava bloqueando o uso por outra pessoa. Isso estava errado: ao excluir um usuário, o
Moodle apaga os dados dos campos de perfil dele (`delete_user()`).
