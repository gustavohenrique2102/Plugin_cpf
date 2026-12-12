# local_cpf: sincronização de CPF para Moodle 5.0 a 5.3

Plugin local que copia o CPF do campo personalizado de perfil para o campo nativo
**Número de identificação** (`idnumber`). Esse campo pode ser pesquisado em web
services (`core_user_get_users`, `core_user_get_users_by_field`), relatórios e integrações.

Nenhum arquivo do Moodle é alterado.

> Escopo, decisões, o que foi feito e o que falta: veja [docs/CONTEXTO.md](docs/CONTEXTO.md).

## O que o plugin faz

| Momento | O que acontece |
|---|---|
| **Cadastro** (`login/signup.php`) | Mostra um erro no campo CPF se ele for inválido ou já estiver cadastrado. A conta só é criada com um CPF válido. |
| **Depois do cadastro, ao editar o perfil, no login, na criação pelo administrador, por CSV ou por web service** | CPF válido: o campo personalizado fica no formato `000.000.000-00` e o `idnumber` recebe só os números. CPF inválido ou de outra pessoa: o campo personalizado é **apagado** e o `idnumber` não é alterado. No próximo acesso, o Moodle obriga o usuário a preencher o CPF de novo. |
| **Toda madrugada (3h17)** | A tarefa agendada confere o CPF de todos os usuários. |
| **Instalação** | Bloqueia o `idnumber` (autenticação manual e auto-cadastro por e-mail), para o usuário não alterar no próprio perfil. |

Regras:

- **Validação:** só a conta dos dígitos verificadores. Sequências repetidas como `111.111.111-11` são inválidas. Aceita só números ou o formato `000.000.000-00`.
- **Duplicidade:** o dono do CPF é quem já o tem no `idnumber`. Entre usuários antigos ainda não sincronizados, fica com o CPF o de menor id (o mais antigo); os outros têm o campo apagado.
- **Troca para um CPF inválido:** o `idnumber` mantém o último CPF válido.

## Instalação

1. Copie a pasta `local_cpf` para dentro do Moodle com o nome `cpf`:
   - **Moodle 5.0:** `<moodle>/local/cpf`
   - **Moodle 5.1 a 5.3:** `<moodle>/public/local/cpf`
2. Acesse *Administração do site > Notificações* para instalar.
3. Abra *Administração do site > Plugins > Plugins locais > Sincronização de CPF*. O quadro **Conferência do campo CPF** mostra se falta ajustar alguma configuração do campo.

## Configuração obrigatória do campo CPF

Em *Administração do site > Usuários > Campos de perfil do usuário > CPF*:

| Opção | Valor | Por quê |
|---|---|---|
| **Comprimento máximo** | **14** ou mais | **Essa é a causa dos CPFs sem os 2 últimos dígitos.** O Moodle corta o valor salvo nesse tamanho sem avisar. Com 11, `123.456.789-09` é salvo como `123.456.789`. |
| Obrigatório | Sim | O Moodle só pede o preenchimento de campos obrigatórios. |
| Bloqueado | Não | O Moodle não pede o preenchimento de campos bloqueados. |
| Visível | Visível para o usuário | O Moodle não pede o preenchimento de campos ocultos. |
| Mostrar na página de cadastro | Sim | Para a validação no cadastro. |

Se o *shortname* do campo não for `cpf`, ajuste nas configurações do plugin.

## Processar os usuários que já existem

Depois de instalar e de ajustar o comprimento máximo, rode primeiro a simulação. Ela não grava nada e lista quem seria alterado:

```bash
# Moodle 5.0
php local/cpf/cli/sync.php
# Moodle 5.1 a 5.3
php public/local/cpf/cli/sync.php
```

Confira a lista (colunas separadas por `;`). Para gravar de verdade:

```bash
php local/cpf/cli/sync.php --execute
```

Use `--all` para listar também quem não precisa de alteração.

> Usuários com CPF apagado vão ser obrigados a preencher o CPF no próximo acesso.
> Vale avisá-los antes.

## Script de máscara (HTML adicional)

O arquivo [`extras/script-cpf-whatsapp.html`](extras/script-cpf-whatsapp.html) substitui o
primeiro bloco `<script>` do *HTML adicional* (o de CPF e WhatsApp). Os outros blocos continuam iguais.
O script é só ajuda visual enquanto o usuário digita. Quem garante o CPF é o plugin.

Correções em relação à versão anterior:

1. Roda também em `/user/edit.php`, a página de editar o perfil e de completar o cadastro.
2. Não copia mais o CPF para o `idnumber`. O plugin faz isso no servidor, só com CPF válido.
3. Aumenta o comprimento máximo do campo no navegador. **Mesmo assim, o comprimento máximo precisa ser 14 na configuração do campo**, porque o Moodle corta o valor no servidor.
4. O botão "Cancelar" não fica mais travado quando o CPF está incompleto.

## Testes

Testes automatizados (PHPUnit) em `local_cpf/tests`:

```bash
vendor/bin/phpunit --testsuite local_cpf_testsuite
```
