# CPF no Número de identificação: Moodle 5.0 a 5.3

Este repositório tem dois plugins que trabalham juntos:

| Pasta | Plugin | Função |
|---|---|---|
| `profilefield_brcpf/` | Tipo de campo de perfil **"CPF input"** | **Toda a conferência do CPF**, dentro do formulário: máscara `000.000.000-00`, CPF válido (11 dígitos e dígitos verificadores) e CPF não repetido. Vale no cadastro, editar perfil, tela do administrador e upload de CSV. Também **converte o campo de texto que você já tem** em "CPF input", sem criar campo novo. Cópia do [plugin da comunidade](https://github.com/gfariasonline/moodle-profilefield_brcpf) com correções e a conversão (veja [docs/correcao-brcpf.md](docs/correcao-brcpf.md)). |
| `local_cpf/` | **CPF para Número de identificação** | O **Número de identificação** (`idnumber`) vira um **espelho** do campo CPF, só com números, para ser pesquisado em web services. Nada é conferido no `idnumber`. |

Nenhum arquivo do Moodle é alterado.

> Escopo, decisões, o que foi feito e o que falta: [docs/CONTEXTO.md](docs/CONTEXTO.md).

## O espelho (local_cpf)

O `idnumber` não tem vida própria: ele só repete o campo CPF.

| Campo CPF | `idnumber` | Campo CPF depois |
|---|---|---|
| Válido (`529.982.247-25` ou `52998224725`) | `52998224725` | Não muda |
| Alterado para outro CPF válido | Troca para o novo | Não muda |
| Vazio | Vazio | (vazio) |
| Inválido (dado antigo cortado, por exemplo) | Vazio | **Apagado.** No próximo acesso, o Moodle obriga o usuário a preencher de novo. |
| Repetido em mais de uma conta (dados de antes da conversão, ou gravados fora do formulário) | Vazio, em **todas** essas contas | **Apagado em todas** essas contas. Cada pessoa digita o CPF correto no próximo acesso. |

- "Válido" segue exatamente a regra do campo "CPF input": tira tudo que não é número e exige 11
  dígitos com os dígitos verificadores corretos.
- "Repetido" compara só o campo CPF (só os números), nunca o `idnumber`.
- **CPF repetido: ninguém fica com ele.** Nenhuma regra automática consegue saber quem é o
  titular, então o CPF é apagado de todas as contas que o têm. Quando cada pessoa digitar de
  novo, o formulário só aceita o CPF para a primeira; se a outra for a dona verdadeira, ela recebe
  "CPF já cadastrado" e procura o atendimento. A simulação lista cada caso (`cleared_duplicate`).
- Cuidado com integrações: uma conta criada por web service com o CPF de outra pessoa (o web
  service não passa pelo formulário) faz o CPF da conta verdadeira ser apagado também.
- Um grupo de contas com o mesmo CPF é apagado **de uma vez**, numa transação: se o processamento
  for interrompido, nunca sobra uma conta do grupo com o CPF.
- Gravações concorrentes: as gravações só acontecem se o CPF ainda for o que foi conferido (a
  condição vai na própria gravação). Se alguém corrigir o CPF no meio, nada daquele grupo é
  apagado e a conta é conferida de novo.
- **Conta com e-mail ainda não confirmado também é espelhada**, logo no cadastro (decisão do
  responsável: outra plataforma precisa achar a pessoa pelo `idnumber` antes da confirmação). Se a
  conta nunca for confirmada, a tarefa do Moodle "Apagar usuários não confirmados" (Administração
  do site > Servidor > Limpeza do sistema, padrão de 168 horas) exclui a conta, apaga o CPF e
  limpa o `idnumber`, e o CPF fica livre de novo. Mantenha essa opção ligada. A outra plataforma,
  se quiser, pode olhar o campo `confirmed` do usuário.
- **Quando roda:** no cadastro, na edição do perfil, no login e numa tarefa agendada diária (3h17),
  **depois que a sincronização automática é ligada**. Ela vem desligada na instalação. O comando
  `local/cpf/cli/sync.php` funciona sempre.
- **Registro:** cada CPF apagado gera o evento "CPF apagado" no log, com o motivo (`invalid` ou
  `duplicate`), sem o CPF.
- **Segurança:** enquanto o campo não for do tipo "CPF input" com a validação ligada, nada é
  processado. Isso evita apagar valores por erro de configuração (e o formulário e o espelho nunca
  discordam).

## Instalação, na ordem segura

Faça primeiro num ambiente de teste. **Faça backup do banco antes do passo 2.**

Caminhos: no Moodle 5.0, a partir da pasta raiz; do 5.1 em diante, a partir de `public/`.

| Plugin | Moodle 5.0 | Moodle 5.1 a 5.3 |
|---|---|---|
| `profilefield_brcpf/` | `<moodle>/user/profile/field/brcpf` | `<moodle>/public/user/profile/field/brcpf` |
| `local_cpf/` | `<moodle>/local/cpf` | `<moodle>/public/local/cpf` |

### 1. Instalar só o brcpf

Copie a pasta `profilefield_brcpf/` e abra *Administração do site > Notificações*.

### 2. Converter o campo CPF que você já tem

O Moodle não deixa trocar o tipo de um campo pela tela de editar campo. O brcpf faz isso:

1. Abra *Administração do site > Usuários > Contas > Campos de perfil do usuário*.
2. Clique em *Criar um novo campo de perfil > Campo de CPF*. A janela abre com dois botões:
   clique em **Converter um campo existente** (o outro, **Criar um Campo de CPF novo**, abre o
   formulário de sempre). Não crie um campo novo: o CPF ficaria guardado em dois campos.
   A página de conversão também abre direto em `/user/profile/field/brcpf/convert.php`.
3. Ao lado do campo CPF, clique em **Simular a conversão**. Nada é alterado: a página mostra quantos
   CPFs são válidos, inválidos, repetidos e vazios.
4. Confirme. O campo continua com o mesmo nome breve (`cpf`), nome, configurações e valores; só o
   tipo muda, e a validação do CPF é ligada.

**CPFs repetidos só com o brcpf:** na mesma página, ao lado do campo já convertido, o botão
**CPFs repetidos** lista as contas que têm o mesmo CPF (mascarado) e, depois de confirmar, apaga o
CPF de todas elas (as contas continuam). Pelo comando: `php user/profile/field/brcpf/cli/clear_duplicates.php
--field=cpf` (sem `--execute` só lista). Com o `local_cpf` instalado e ligado, o `idnumber` dessas
contas também é limpo; e o próprio `local_cpf` já faz essa limpeza no passo 4. **Antes de apagar,
confira a lista**: se as duas contas forem da mesma pessoa, resolva à mão (exclua ou corrija a conta
extra) para ela não perder o CPF.

Para voltar atrás: na mesma página, **Voltar para texto**. Isso desfaz só o **tipo** do campo.
Os CPFs que o `local_cpf` apagar depois (inválidos e repetidos) e os `idnumber` que ele alterar
**não voltam**: para isso, só o backup do banco.

> Não use os comandos antigos `cli/migrate_cpf.php` e `cli/check_cpf_migration.php` do brcpf: eles
> servem para copiar dados para um campo novo, sobrescrevem o destino e imprimem CPFs completos.

Pela linha de comando, se preferir (sem `--execute` só mostra a simulação):
```bash
php user/profile/field/brcpf/cli/convert_field.php --field=cpf
php user/profile/field/brcpf/cli/convert_field.php --field=cpf --execute
```

Depois, em editar o campo CPF, confira: **obrigatório = Sim**, **bloqueado = Não**, **visível =
"Visível para o usuário"**, **mostrar no cadastro = Sim**, **exigir validação do CPF = Sim**.

### 3. Instalar o local_cpf

Copie a pasta `local_cpf/` e abra *Administração do site > Notificações*. A sincronização
automática vem **desligada**: ninguém é alterado ainda.

### 4. Simular e executar o espelho

```bash
# Simulação: lista quem seria alterado (nada é gravado)
php local/cpf/cli/sync.php
# De verdade
php local/cpf/cli/sync.php --execute
```

Saída (colunas separadas por `;`): `userid;username;cpf_mascarado;resultado`. O CPF aparece
mascarado (`***.982.247-**`); use `--show-cpf` para vê-lo completo.

| Resultado | Significado |
|---|---|
| `synced` | O CPF vai para o `idnumber`. |
| `unchanged` | Já estava certo. Só aparece com `--all`. |
| `idnumber_cleared` | Sem CPF: o `idnumber` que havia é apagado. |
| `cleared_invalid` | CPF inválido: apagado do campo e do `idnumber`. |
| `cleared_duplicate` | CPF repetido em outra conta: apagado do campo e do `idnumber` de todas elas. |

A simulação dá exatamente o mesmo resultado da execução.

> Usuários com CPF apagado são obrigados a preencher de novo no próximo acesso. Vale avisá-los antes.
> Mesmo mascarada, a saída junta nome de usuário e parte do CPF: não guarde em arquivo compartilhado.

### 5. Ligar a sincronização automática

*Administração do site > Plugins > Plugins locais > CPF para Número de identificação* >
**Ativar sincronização automática**. O quadro **Conferência do campo CPF** deve estar verde.

### 6. Bloquear o Número de identificação

Em *Administração do site > Plugins > Autenticação*, em **cada método usado** (manual,
auto-cadastro por e-mail, OAuth2 etc.), em *Bloquear campos de usuário*, coloque
**Número de identificação = Bloqueado**.

> **Não bloqueie o campo CPF.** Se ele ficar bloqueado, o usuário não consegue corrigir um CPF
> apagado, e o Moodle não pede o preenchimento.

Mesmo que alguém mude o `idnumber` (administrador, CSV, web service), o espelho o devolve ao valor
do CPF na próxima atualização do usuário ou na tarefa diária.

### 7. Atualizar o HTML adicional

Troque o primeiro bloco `<script>` (o de CPF e WhatsApp) pelo
[`extras/script-whatsapp.html`](extras/script-whatsapp.html). O CPF não precisa mais de script,
porque o campo "CPF input" tem máscara própria. Configure o comprimento máximo do campo WhatsApp em
**15** ou mais.

## Testes

```bash
vendor/bin/phpunit --testsuite local_cpf_testsuite
vendor/bin/phpunit --testsuite profilefield_brcpf_testsuite
```
