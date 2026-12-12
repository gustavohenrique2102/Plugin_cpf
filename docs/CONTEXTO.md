# Contexto do projeto local_cpf

Registro do escopo, das decisões e do que falta. Serve para retomar o trabalho
sem depender do histórico da conversa. Atualize a cada mudança relevante.

Última atualização: 12/12/2026.

---

## 1. Combinado de trabalho

- **A cada mensagem, o assistente deve dizer onde o responsável pelo projeto está certo e onde está errado**, mesmo que isso o contradiga. Isso foi pedido explicitamente.
- Nenhum arquivo do Moodle pode ser alterado. Tudo deve funcionar por plugin.
- Idioma das conversas e da documentação: português do Brasil.

## 2. Ambiente

- **Instituição:** Escola Superior da Defensoria Pública de MG (o site de logout redireciona para `escolasuperior.defensoria.mg.def.br`).
- **Moodle:** compatibilidade exigida **da 5.0 à 5.3**.
- **Campo personalizado de perfil:** CPF, com *shortname* `cpf` ou `CPF` (o script antigo procurava os dois). A opção "Este dado deve ser único" está ligada.
- **Campo nativo usado:** Número de identificação (`idnumber`).
- O site também tem um campo personalizado `whatsapp`.
- **HTML adicional:** existe um conjunto de scripts no HTML adicional do site: máscara de CPF e WhatsApp, remoção do menu "home", cores do progresso de seções, logout com redirecionamento, estilo de competências e trilhas, e autoinscrição assistida.

## 3. Problema

O CPF fica num campo personalizado de perfil. Os web services e as integrações
**não conseguem pesquisar** por campos personalizados: `core_user_get_users` e
`core_user_get_users_by_field` só aceitam `id`, `idnumber`, `username`, `email` etc. como filtro.
O valor do campo **aparece** na resposta (lista `customfields`), mas não serve para pesquisa.

Além disso, alguns usuários tinham o CPF gravado **sem os 2 últimos dígitos**.

## 4. Solução e decisões

| Decisão | Motivo |
|---|---|
| Copiar o CPF para o `idnumber`, só com números | O `idnumber` pode ser pesquisado em praticamente todos os web services. Só números facilita integrações. |
| Campo personalizado no formato `000.000.000-00` | Padroniza o valor. A opção "dado único" do Moodle compara o texto exato, então todos precisam estar no mesmo formato. |
| Validação só pela conta dos dígitos verificadores | Suficiente para a instituição. Consultar a Receita Federal (ex.: API paga do Serpro) foi descartado. |
| Validar no cadastro com `validate_extend_signup_form` | É uma função de extensão oficial do Moodle, sem alterar o código dele. **Mudança de regra:** no início a ideia era nunca bloquear o cadastro. Com essa validação, quem digita um CPF inválido não conclui o cadastro até corrigir. Decisão aceita. |
| Normalização e `idnumber` gravados por observadores de eventos (`user_created`, `user_updated`, `user_loggedin`) | A função de validação do cadastro só lê os dados e roda antes de o usuário existir. Não tem como gravar nada por ela. |
| CPF inválido: **apagar o campo personalizado** e não mexer no `idnumber` | Com o campo vazio e obrigatório, o Moodle obriga o usuário a preencher de novo no próximo acesso. |
| Troca de um CPF válido por um inválido: o `idnumber` mantém o CPF antigo | Regra definida: o `idnumber` só é atualizado com CPF válido. |
| Duplicidade: o dono do CPF é quem já o tem no `idnumber` | Corrige um bug encontrado nos testes: a primeira versão apagava o CPF dos dois usuários, inclusive do legítimo. Entre usuários antigos não sincronizados, fica com o CPF o de menor id (o mais antigo). No cadastro, a checagem também olha o campo personalizado dos outros usuários. |
| Bloquear o `idnumber` na instalação (autenticação manual e e-mail) | O usuário não pode alterar o `idnumber` no próprio perfil. Os administradores continuam podendo. |
| Linha de comando em modo de simulação por padrão | Para ver quem seria afetado antes de apagar o CPF de alguém. |

## 5. Causa dos CPFs sem os 2 últimos dígitos

**Diagnóstico (confirmado no código do Moodle e reproduzido no navegador):**
o campo de texto de perfil **corta o valor salvo no comprimento máximo**, sem avisar
(`user/profile/field/text/field.class.php`, `edit_save_data_preprocess`).
Com comprimento máximo 11, `123.456.789-09` (14 caracteres) é salvo como `123.456.789`.

- **O valor real do comprimento máximo do campo ainda não foi confirmado.** O sintoma indica 11.
- **Correção:** configurar o comprimento máximo em **14** (e o do WhatsApp em 15). O plugin mostra um aviso nas configurações enquanto isso não for feito.

Outros achados sobre o script antigo de máscara:

- Ele **não rodava em `/user/edit.php`**, a página de editar o perfil e de completar o cadastro. Corrigido no novo script.
- A hipótese de o formulário ter `novalidate` foi **descartada**: os formulários do Moodle não usam esse atributo, e o `setCustomValidity` bloqueava o envio normalmente.
- O botão "Cancelar" ficava travado com o CPF incompleto. Corrigido.

## 6. O que foi feito

Repositório: `local_cpf/` (plugin), `extras/` (script), `README.md` (instalação), `docs/CONTEXTO.md` (este arquivo).

- [x] Validação de CPF (`classes/cpf.php`)
- [x] Sincronização com o `idnumber` e limpeza de CPF inválido ou duplicado (`classes/sync.php`)
- [x] Observadores de cadastro, edição e login, que nunca bloqueiam o acesso em caso de erro (`classes/observer.php`)
- [x] Validação no formulário de cadastro, que pode ser desligada (`classes/signup.php`, `lib.php`)
- [x] Tarefa agendada diária, às 3h17 (`classes/task/sync_users.php`)
- [x] Linha de comando com simulação, `--execute` e `--all` (`cli/sync.php`)
- [x] Bloqueio do `idnumber` na instalação (`classes/setup.php`, `db/install.php`)
- [x] Conferência da configuração do campo, com aviso na página de configurações e na linha de comando (`classes/fieldcheck.php`, `settings.php`). Ela confere o comprimento máximo (14 ou mais), se o campo é obrigatório, se não está bloqueado e se está visível.
- [x] Textos em inglês e em português do Brasil
- [x] Privacidade: `null_provider` (o plugin não guarda dados próprios)
- [x] Script de máscara corrigido (`extras/script-cpf-whatsapp.html`)
- [x] 42 testes PHPUnit, passando no **Moodle 5.0.12 e no 5.3.2+**
- [x] 13 cenários de ponta a ponta no navegador (Playwright), passando no 5.0 e no 5.3. Cobrem: CPF cortado com comprimento 11, CPF inválido barrado no servidor, cadastro válido, duplicidade, login forçando a atualização, `idnumber` bloqueado, script em `/user/edit.php` e "Cancelar".
- [x] Padrão de código do Moodle (`moodle-extra`, phpcs) sem pendências

## 7. O que NÃO foi feito, ou está pendente

**No site de produção (com o responsável pelo projeto):**
- [ ] Instalar o plugin.
- [ ] Mudar o comprimento máximo do campo CPF para 14, e o do WhatsApp para 15.
- [ ] Confirmar no campo CPF: obrigatório = sim, bloqueado = não, visível = sim, mostrar no cadastro = sim.
- [ ] Rodar a simulação (`cli/sync.php`), revisar a lista e só então rodar `--execute`. Avisar os usuários afetados.
- [ ] Trocar o primeiro bloco do HTML adicional pelo script de `extras/`.
- [ ] Garantir que os administradores tenham CPF preenchido. Como o campo é obrigatório, o Moodle os manda completar o perfil.
- [ ] (Opcional) Rodar a consulta SQL de diagnóstico, para medir quantos CPFs estão fora do padrão:
  ```sql
  SELECT u.id, u.username, d.data, CHAR_LENGTH(d.data) AS tamanho
  FROM mdl_user u
  JOIN mdl_user_info_data d ON d.userid = u.id
  JOIN mdl_user_info_field f ON f.id = d.fieldid
  WHERE f.shortname = 'cpf'
    AND d.data NOT REGEXP '^[0-9]{3}\\.[0-9]{3}\\.[0-9]{3}-[0-9]{2}$';
  ```

**Limitações conhecidas do plugin:**
- **Moodle 5.1 e 5.2 não foram testados**, só o 5.0 e o 5.3.
- **Edição de perfil:** não existe função de extensão do Moodle para validar o formulário "Editar perfil". Por isso, um CPF inválido é salvo e logo em seguida apagado pelo observador, e o usuário é mandado corrigir.
- **Instalação nova do Moodle com o plugin já na pasta:** os valores padrão do Moodle sobrescrevem o bloqueio do `idnumber`. Num site existente, o caso deste projeto, funciona. Testado.
- **Duplicidade entre usuários antigos:** fica com o CPF quem for processado primeiro (o login pode acontecer antes da tarefa agendada). Por isso, rode a sincronização logo após instalar.
- **Registro de alterações:** não há relatório nem eventos de log das alterações. O único registro é a saída da linha de comando e da tarefa agendada.
- **Máscara:** continua no HTML adicional. Não foi embutida no plugin como módulo JavaScript.
- **WhatsApp:** não há validação no servidor, só a máscara.
- **Integração contínua:** não há GitHub Actions. Os testes foram rodados manualmente.

**Assuntos levantados, fora do escopo:**
- **Autoinscrição com chaves no HTML adicional:** as chaves das turmas abertas aparecem no código-fonte da página. O responsável confirmou que isso é intencional: turmas fechadas não usam esse esquema. O script contorna um comportamento do Moodle com duas instâncias de autoinscrição, em que o usuário aparece nos dois métodos. **Esse comportamento não foi investigado.** É candidato a um plugin futuro.

## 8. Como testar localmente

O que foi usado: PHP 8.3, PostgreSQL 16 para o Moodle 5.0 e PostgreSQL 17 para o 5.3 (o 5.3 exige o 17), o locale `en_AU.UTF-8` e `max_input_vars=5000`.

```bash
# Dentro do Moodle, com o plugin em local/cpf (5.0) ou public/local/cpf (5.1+)
php admin/tool/phpunit/cli/util.php --install        # 5.1+: public/admin/tool/...
php admin/tool/phpunit/cli/util.php --buildcomponentconfigs
vendor/bin/phpunit --testsuite local_cpf_testsuite
```

Arquivos de teste: `local_cpf/tests/` (`cpf_test`, `sync_test`, `signup_test`, `fieldcheck_test`, `setup_test`).
