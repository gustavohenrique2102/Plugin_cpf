# Contexto do projeto

Registro do escopo, das decisões e do que falta. Serve para retomar o trabalho
sem depender do histórico da conversa. Atualize a cada mudança relevante.

Última atualização: 12/12/2026.

---

## 1. Combinado de trabalho

- **A cada mensagem, o assistente deve dizer onde o responsável pelo projeto está certo e onde está errado**, mesmo que isso o contradiga. Isso foi pedido explicitamente.
- O código do Moodle nunca é alterado: tudo é feito por plugin. A meta é mudar a plataforma o mínimo possível.
- Idioma das conversas e da documentação: português do Brasil.

## 2. Ambiente

- **Instituição:** Escola Superior da Defensoria Pública de MG (o site de logout redireciona para `escolasuperior.defensoria.mg.def.br`).
- **Moodle:** compatibilidade exigida **da 5.0 à 5.3**. **A versão de produção não foi informada.**
- **Campo atual:** campo personalizado de perfil do tipo **texto**, *shortname* `cpf`, com "dado único" ligado. Os dados indicam comprimento máximo 11, o que cortou os CPFs.
- **`idnumber`:** não é usado para nada hoje, então pode ser sobrescrito. Confirmado pelo responsável.
- **Login:** além de manual e e-mail, há login por outras plataformas.
- **HTML adicional:** scripts de máscara de CPF e WhatsApp, remoção do menu "home", progresso das seções, logout com redirecionamento, competências e trilhas, e autoinscrição assistida.

## 3. Problema

Os web services e as integrações não pesquisam por campos personalizados de perfil. O valor aparece na resposta, mas não serve como filtro. Além disso, alguns CPFs estavam gravados sem os 2 últimos dígitos.

## 4. Arquitetura atual (desde 12/12/2026)

| Componente | Função |
|---|---|
| `profilefield_brcpf/` | Tipo de campo **"CPF input"**, da comunidade (Thiago Serrao), **com a nossa correção**. Faz a máscara e valida dentro dos formulários: cadastro, editar perfil, administrador e CSV. Guarda só os números. Bloqueia duplicados. Traz comandos de migração. |
| `local_cpf/` | **Só a ligação CPF → `idnumber`**: observadores (criação, atualização, login), tarefa diária, comando de linha, limpeza de CPF inválido ou duplicado e evento de log. |
| `extras/script-whatsapp.html` | Máscara do WhatsApp para o HTML adicional. A máscara do CPF saiu, porque o brcpf tem a dele. |

**Histórico:** a primeira versão (0.1.0) do `local_cpf` validava no cadastro, formatava o campo e bloqueava o `idnumber` na instalação. Depois da auditoria e da descoberta do brcpf, o escopo foi reduzido. Isso estava nos commits até `edb5d96`.

## 5. Decisões e motivos

| Decisão | Motivo |
|---|---|
| Copiar o CPF para o `idnumber`, só com números | O `idnumber` pode ser pesquisado em web services. Nenhum plugin da comunidade faz isso: conferido no código de 5 plugins. |
| Validação só pela conta dos dígitos verificadores | Suficiente para a instituição. Consultar a Receita Federal foi descartado. |
| Usar o brcpf em vez de criar um tipo de campo próprio | Já existe e cobre o principal. O nosso plugin fica pequeno. |
| Manter uma **cópia corrigida** do brcpf | O brcpf aceitava CPF incompleto (veja a seção 6). A correção vai para o autor. Se ele aceitar, voltamos à versão oficial; se não, fica a nossa. |
| CPF inválido: apagar o campo de perfil, sem mexer no `idnumber` | Com o campo vazio e obrigatório, o Moodle obriga o usuário a preencher. Com o brcpf, isso quase só acontece com dados antigos ou vindos de web service. |
| Troca para um CPF inválido: o `idnumber` mantém o CPF antigo | Regra definida pelo responsável. |
| O dono do CPF é quem já o tem no `idnumber` | Corrige o bug em que o dono legítimo perdia o CPF. Entre usuários não sincronizados, o primeiro processado fica com o CPF. |
| Mensagem "CPF já cadastrado" mantida | O CPF não serve para login, e a mensagem não mostra nome nem e-mail. O risco de revelar que a pessoa tem cadastro foi aceito pelo responsável. |
| Bloqueio do `idnumber` feito **manualmente** em cada método de autenticação | Há vários métodos de login. O responsável prefere configurar. O plugin não mexe nisso. |
| Sem sincronização se o campo não for do tipo brcpf | Evita apagar valores por erro de configuração (item 9 da auditoria). |

## 6. Bug corrigido no brcpf

`validate_cpf()` completava o valor com zeros à esquerda. `191` virava `00000000191`, um CPF válido, e era aceito e gravado. Cerca de 1% dos CPFs cortados em 9 dígitos também passava. Isso foi confirmado no navegador, no 5.0 e no 5.3. **Correção:** exigir exatamente 11 dígitos. O material para o autor está em [correcao-brcpf.md](correcao-brcpf.md), com o patch em [brcpf-correcao-zeros.patch](brcpf-correcao-zeros.patch).

**Ainda não corrigido no brcpf** (só relatado ao autor): ele não ignora usuários excluídos na checagem de duplicidade e carrega todos os CPFs a cada validação.

## 7. Auditoria externa (commit a1a29f0)

| # | Item | Situação |
|---|---|---|
| 1 | Cadastro revela que o CPF existe | Mantido, por decisão do responsável |
| 2 | Titularidade e contas não confirmadas | **Pendente: decisão do responsável** sobre sincronizar só depois da confirmação do e-mail |
| 3 | Exposição do CPF | O objetivo é justamente tornar o CPF pesquisável. A conferência agora avisa se o campo estiver "Visível para todos" |
| 4 | Linha de comando imprime CPF | Escape das colunas corrigido. Aviso no README para não guardar a saída |
| 5 | Erro de banco pode mostrar o CPF | Corrigido: o log registra só o tipo do erro |
| 6 | Concorrência e gravações separadas | Agora há uma gravação só (o `idnumber`). A disputa entre dois cadastros simultâneos com o mesmo CPF continua possível, mas é improvável |
| 7 | Sobrescrever o `idnumber` | Aceito: o `idnumber` não é usado |
| 8 | Simulação prevê menos limpezas | Corrigido |
| 9 | Sincronizar com o campo mal configurado | Corrigido: só sincroniza com o campo do tipo brcpf |
| 10 | Bloqueio só em manual e e-mail | Removido do plugin. O bloqueio é manual, em todos os métodos |
| 11 | Histórico insuficiente | Corrigido: evento "CPF apagado" no log, com o motivo |
| 12 | WhatsApp com +55 | Corrigido no script |
| 13 | CPF apagado depois de salvar o perfil | Resolvido com o brcpf: o erro aparece no formulário |
| 14 | Máscara e nomes do campo | Máscara do CPF agora é do brcpf. Cursor do WhatsApp corrigido |
| 15 | Layout em 360 px | Fora do escopo: é o formulário padrão do Moodle |

A auditoria também rodou os testes no 5.1.10 e no 5.2.6+ (na versão anterior do plugin), e todos passaram.

## 8. O que foi feito

- [x] `local_cpf` 0.2.0: sincronização com o `idnumber`, simulação fiel, evento de log, erro sem dados pessoais, conferência do campo
- [x] `profilefield_brcpf` 2.1.2: correção dos zeros mais 8 testes
- [x] Script do WhatsApp com +55, cursor, `/user/edit.php` e Cancelar (5 cenários testados no navegador)
- [x] 41 testes no `local_cpf` e 8 no `profilefield_brcpf`, passando no **5.0.12 e no 5.3.2+**
- [x] **Migração completa testada** no 5.0 e no 5.3: campo texto → campo brcpf → `idnumber`
- [x] 10 cenários no navegador após a migração, no 5.0 e no 5.3: cadastro com `191`, com CPF cortado, com duplicado e válido; usuário com CPF apagado forçado a corrigir; erro no formulário de edição; `idnumber` travado; CPF formatado no perfil
- [x] Padrão de código do Moodle (phpcs `moodle-extra`) sem pendências nos arquivos nossos
- [x] Passo a passo e patch para o autor do brcpf

## 9. O que NÃO foi feito, ou está pendente

**Decisões do responsável:**
- [ ] Item 2 da auditoria: sincronizar só depois da confirmação do e-mail?
- [ ] Informar a versão do Moodle de produção.

**No site de produção (com o responsável):**
- [ ] Seguir o README: instalar, migrar o campo, rodar a sincronização, apagar o campo antigo, bloquear o `idnumber` em cada método e trocar o script.
- [ ] Avisar os usuários que terão o CPF apagado.
- [ ] Enviar a correção ao autor do brcpf ([correcao-brcpf.md](correcao-brcpf.md)).

**Limitações conhecidas:**
- 5.1 e 5.2 não foram testados nesta versão, só no 5.0 e no 5.3. A auditoria testou a versão anterior no 5.1 e no 5.2.
- O brcpf não declara suporte ao 5.3, mas funcionou nos testes.
- Criação de usuário por web service não passa pela validação do brcpf. O `local_cpf` limpa depois.
- O brcpf não ignora usuários excluídos na checagem de duplicidade.
- Sem integração contínua (GitHub Actions).

**Fora do escopo:**
- Autoinscrição com chaves no HTML adicional: é intencional, porque são turmas abertas. O comportamento do Moodle com duas instâncias de autoinscrição não foi investigado.

## 10. Como testar localmente

PHP 8.3, PostgreSQL 16 para o 5.0 e PostgreSQL 17 para o 5.3, locale `en_AU.UTF-8`, `max_input_vars=5000`.

```bash
# Plugins em user/profile/field/brcpf e local/cpf (5.1+: dentro de public/)
php admin/tool/phpunit/cli/util.php --install
php admin/tool/phpunit/cli/util.php --buildconfig
vendor/bin/phpunit --testsuite local_cpf_testsuite
vendor/bin/phpunit --testsuite profilefield_brcpf_testsuite
```
