# Correção para o autor do profilefield_brcpf

Material pronto para enviar a Thiago Serrao, autor do
[gfariasonline/moodle-profilefield_brcpf](https://github.com/gfariasonline/moodle-profilefield_brcpf).

- **Se o autor aceitar a correção:** troque a pasta `profilefield_brcpf/` deste repositório pela versão oficial.
- **Se não aceitar:** a cópia corrigida deste repositório continua valendo.

Versão analisada: 2.1.1 (`2026082803`), commit `a8715564da3e367d64dc5de01c0ad46b3b916ecf`.

---

## Passo a passo para enviar

O caminho mais simples é abrir uma *issue* (relato de problema) no GitHub do autor:

1. Entre em https://github.com/gfariasonline/moodle-profilefield_brcpf/issues e clique em **New issue**.
2. Cole o texto da seção "Texto da issue", logo abaixo.
3. Anexe o arquivo [`brcpf-correcao-zeros.patch`](brcpf-correcao-zeros.patch): arraste o arquivo para a caixa de texto. Se o GitHub recusar a extensão `.patch`, renomeie para `.txt`.
4. Envie.

Alternativa para quem usa Git: fazer um *fork* do repositório, aplicar o patch com
`git apply brcpf-correcao-zeros.patch` e abrir um *pull request*.

---

## Texto da issue

> **Título:** Validação aceita CPF incompleto (ex.: "191") por causa do preenchimento com zeros
>
> Olá, Thiago! Estamos usando o profilefield_brcpf (2.1.1) e encontramos um problema na validação.
>
> **O problema**
>
> `validate_cpf()` completa o valor com zeros à esquerda antes de conferir os dígitos:
>
> ```php
> $cpf = str_pad($cpf, 11, '0', STR_PAD_LEFT);
> ```
>
> Com isso, um valor incompleto vira outro CPF, e às vezes esse CPF é válido:
>
> - `191` vira `00000000191`, que é um CPF válido. O campo aceita e grava `191`.
> - Um CPF com os 2 últimos dígitos faltando (`143.890.026`) vira `00143890026`, também válido.
>   Numa simulação com 20 mil CPFs válidos cortados em 9 dígitos, cerca de 1% foi aceito.
>
> **Como reproduzir** (Moodle 5.0 e 5.3, tema Boost)
>
> 1. Crie um campo de perfil do tipo CPF.
> 2. Em "Editar perfil", digite `191` no campo e salve.
> 3. Nenhum erro aparece, e o banco grava `191`.
>
> **Correção proposta**
>
> Exigir exatamente 11 dígitos, sem completar com zeros:
>
> ```php
> private function validate_cpf($cpf) {
>     // Exactly 11 digits. Do not pad with leading zeros: an incomplete value
>     // such as "191" would become "00000000191", which is a valid CPF.
>     if (strlen($cpf) !== 11) {
>         return false;
>     }
>     ...
> ```
>
> Segue em anexo um patch com a correção, testes PHPUnit (`tests/field_test.php`: 8 testes) e a
> entrada no CHANGES.md. Os testes passam no Moodle 5.0.12 e no 5.3.2+. No 5.3 também testamos
> no navegador: cadastro, edição de perfil e máscara funcionaram.
>
> **Outros dois pontos que notamos** (não estão no patch):
>
> 1. `cpf_is_unique()` não ignora usuários excluídos (`user.deleted = 1`). O CPF de uma conta
>    excluída continua impedindo outra pessoa de usar o mesmo CPF.
> 2. `cpf_is_unique()` carrega todos os CPFs do site a cada validação. Como os valores são guardados
>    só com números, uma consulta `WHERE uid.data = :cpf` resolveria sem percorrer tudo em PHP.
>
> E uma sugestão: o `$plugin->supported` vai até 5.2, e o plugin funcionou no 5.3 nos nossos testes.
>
> Obrigado pelo plugin!

---

## Detalhes técnicos da correção

| Arquivo | Mudança |
|---|---|
| `field.class.php` | Remove o `str_pad()` de `validate_cpf()`. Valor sem exatamente 11 dígitos é recusado. |
| `tests/field_test.php` | Novo. 8 testes: `191`, `0191`, CPF com 9 dígitos, 8 dígitos, 10 dígitos e 12 dígitos recusados; CPFs válidos aceitos (incluindo um que começa com zero); dígito verificador errado recusado. |
| `CHANGES.md` | Entrada 2.1.2. |
| `version.php` | `2026121200`, release `2.1.2`. |

**Efeito colateral:** CPFs que perderam o zero inicial em planilhas (10 dígitos, por exemplo
`1234567890` em vez de `01234567890`) passam a ser recusados. Para quem digita, isso está certo:
a pessoa vê o erro e corrige.

**Sobre a numeração de versão:** a nossa cópia usa a versão `2026121200`. Se o autor publicar a
correção com um número menor, o Moodle não deixa voltar para a versão oficial, porque não aceita
"rebaixar" um plugin. Nesse caso, espere uma versão oficial com número maior ou igual a `2026121200`
antes de trocar.
