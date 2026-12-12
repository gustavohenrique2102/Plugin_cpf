# CPF no Número de identificação: Moodle 5.0 a 5.3

Este repositório tem dois plugins que trabalham juntos:

| Pasta | Plugin | Função |
|---|---|---|
| `profilefield_brcpf/` | Tipo de campo de perfil **"CPF input"** | Máscara `000.000.000-00` e validação do CPF **dentro do formulário**: cadastro, editar perfil, tela do administrador e upload de CSV. Cópia do [plugin da comunidade](https://github.com/gfariasonline/moodle-profilefield_brcpf) com uma correção (veja [docs/correcao-brcpf.md](docs/correcao-brcpf.md)). |
| `local_cpf/` | **CPF para Número de identificação** | Copia o CPF para o campo nativo **Número de identificação** (`idnumber`), que pode ser pesquisado em web services e integrações. É a única coisa que ele faz. |

Nenhum arquivo do Moodle é alterado.

> Escopo, decisões, o que foi feito e o que falta: [docs/CONTEXTO.md](docs/CONTEXTO.md).

## O que o local_cpf faz

| Situação | Resultado |
|---|---|
| CPF válido | O `idnumber` recebe só os números (`52998224725`). O campo de perfil não é alterado. |
| CPF inválido (por exemplo, dado antigo cortado) | O campo de perfil é **apagado** e o `idnumber` não muda. No próximo acesso, o Moodle obriga o usuário a preencher de novo. |
| CPF que já está no `idnumber` de outro usuário | O campo de quem tentou usar é apagado. O dono continua com o CPF. |
| Troca de um CPF válido por um inválido | O `idnumber` mantém o último CPF válido. |

**Quando roda:** quando um usuário é criado, quando o perfil é atualizado, no login e numa tarefa agendada diária às 3h17.

**Registro:** cada CPF apagado gera o evento "CPF apagado" no log do Moodle, com o motivo (`invalid` ou `duplicate`), sem o CPF.

**Segurança:** se o campo configurado não for do tipo "CPF input", nada é processado. Isso evita apagar valores por erro de configuração.

## Instalação e migração do campo atual

Faça primeiro num ambiente de teste. **Faça backup do banco antes do passo 3.**

### 1. Instalar os plugins

| Plugin | Moodle 5.0 | Moodle 5.1 a 5.3 |
|---|---|---|
| `profilefield_brcpf/` | `<moodle>/user/profile/field/brcpf` | `<moodle>/public/user/profile/field/brcpf` |
| `local_cpf/` | `<moodle>/local/cpf` | `<moodle>/public/local/cpf` |

Depois, abra *Administração do site > Notificações*.

### 2. Trocar o campo de texto pelo campo do tipo CPF

Em *Administração do site > Usuários > Campos de perfil do usuário*:

1. Edite o campo CPF atual (tipo texto):
   - troque o **nome breve** de `cpf` para `cpf_old`;
   - **obrigatório = Não** e **mostrar no cadastro = Não**, para ele não aparecer mais para os usuários.
2. Crie um campo novo do tipo **"CPF input"**:
   - nome breve **`cpf`**;
   - obrigatório **Sim**;
   - bloqueado **Não**;
   - visível **"Visível para o usuário"**;
   - mostrar no cadastro **Sim**;
   - validar CPF **Sim**.

### 3. Copiar os CPFs para o campo novo

Use os comandos do `brcpf`, a partir da pasta raiz do Moodle. No 5.0, os caminhos começam em `user/...`; do 5.1 em diante, em `public/user/...`.

```bash
# Conferência (não grava nada)
php user/profile/field/brcpf/cli/check_cpf_migration.php --from=cpf_old --to=cpf
# Simulação
php user/profile/field/brcpf/cli/migrate_cpf.php --from=cpf_old --to=cpf --dry-run
# De verdade
php user/profile/field/brcpf/cli/migrate_cpf.php --from=cpf_old --to=cpf
```

A conferência lista os CPFs que não têm 11 dígitos. Eles são copiados assim mesmo, e o passo 4 os apaga.

### 4. Preencher o Número de identificação

```bash
# Simulação: lista quem seria alterado
php local/cpf/cli/sync.php
# De verdade
php local/cpf/cli/sync.php --execute
```

Saída da simulação (colunas separadas por `;`): `userid;username;cpf_atual;resultado`. Os resultados possíveis:

| Resultado | Significado |
|---|---|
| `synced` | O CPF vai para o `idnumber`. |
| `unchanged` | Já estava certo. Só aparece com `--all`. |
| `cleared_invalid` | O CPF é inválido e vai ser apagado. |
| `cleared_duplicate` | O CPF já é de outra pessoa e vai ser apagado. |

> Usuários com CPF apagado são obrigados a preencher de novo no próximo acesso. Vale avisá-los antes.
> A saída mostra CPF e nome de usuário juntos: não guarde em arquivo compartilhado.

### 5. Apagar o campo antigo

Depois de conferir, apague o campo `cpf_old`.

### 6. Bloquear o Número de identificação

Em *Administração do site > Plugins > Autenticação*, em **cada método usado**
(manual, auto-cadastro por e-mail, OAuth2 etc.), em *Bloquear campos de usuário*, coloque
**Número de identificação = Bloqueado**.

> **Não bloqueie o campo CPF.** Se ele ficar bloqueado, o usuário não consegue corrigir um CPF
> apagado, e o Moodle não pede o preenchimento.

### 7. Atualizar o HTML adicional

Troque o primeiro bloco `<script>` (o de CPF e WhatsApp) pelo
[`extras/script-whatsapp.html`](extras/script-whatsapp.html). O CPF não precisa mais de script,
porque o campo "CPF input" tem máscara própria. Configure o comprimento máximo do campo WhatsApp em
**15** ou mais.

### 8. Conferir

Abra *Administração do site > Plugins > Plugins locais > CPF para Número de identificação*. O quadro **Conferência do campo CPF** deve estar verde.

## Testes

```bash
vendor/bin/phpunit --testsuite local_cpf_testsuite
vendor/bin/phpunit --testsuite profilefield_brcpf_testsuite
```
