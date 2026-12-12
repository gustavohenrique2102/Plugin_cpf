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
- **Moodle:** compatibilidade exigida **da 5.0 à 5.3**. **Produção: Moodle 5.2.** O 5.3 entra para já estar pronto para a próxima atualização.
- **Campo atual:** campo personalizado de perfil do tipo **texto**, *shortname* `cpf`, com "dado único" ligado. Os dados indicam comprimento máximo 11, o que cortou os CPFs.
- **`idnumber`:** não é usado para nada hoje, então pode ser sobrescrito. Confirmado pelo responsável.
- **Login:** além de manual e e-mail, há login por outras plataformas.
- **HTML adicional:** scripts de máscara de CPF e WhatsApp, remoção do menu "home", progresso das seções, logout com redirecionamento, competências e trilhas, e autoinscrição assistida.

## 3. Problema

Os web services e as integrações não pesquisam por campos personalizados de perfil. O valor aparece na resposta, mas não serve como filtro. Além disso, alguns CPFs estavam gravados sem os 2 últimos dígitos.

## 4. Arquitetura atual

| Componente | Função |
|---|---|
| `profilefield_brcpf/` | Tipo de campo **"CPF input"**, da comunidade (Thiago Serrao), **com as nossas correções e a conversão de campo**. Faz **toda a conferência do CPF** dentro dos formulários (cadastro, editar perfil, administrador e CSV): máscara, CPF válido e CPF não repetido. Converte o campo de texto existente em "CPF input", **no lugar**, e volta para texto. |
| `local_cpf/` | **Só o espelho CPF → `idnumber`**: observadores (criação, atualização, login), tarefa diária, comando de linha, chave de ativação, limpeza de CPF inválido ou repetido e evento de log. |
| `extras/script-whatsapp.html` | Máscara do WhatsApp para o HTML adicional. A máscara do CPF saiu, porque o brcpf tem a dele. |

**Histórico:**
- 0.1.0: o `local_cpf` validava no cadastro, formatava o campo e bloqueava o `idnumber` na instalação.
- 0.2.0: depois da auditoria 1 e da descoberta do brcpf, o escopo foi reduzido à ligação com o `idnumber`. O passo a passo criava um campo novo e migrava os dados.
- 0.3.0 (atual): o `idnumber` virou espelho do campo, toda conferência ficou no campo, e o campo existente é convertido no lugar (pedido do responsável depois da auditoria 2).

## 5. Decisões e motivos

| Decisão | Motivo |
|---|---|
| Copiar o CPF para o `idnumber`, só com números | O `idnumber` pode ser pesquisado em web services. Nenhum plugin da comunidade faz isso: conferido no código de 5 plugins. |
| **O `idnumber` é espelho do campo CPF** | Definido pelo responsável: CPF alterado, `idnumber` muda; CPF apagado (ou vazio, inválido, repetido), `idnumber` vazio. Ele não tem vida própria. |
| **Nenhuma conferência no `idnumber`; toda conferência no campo CPF** | Definido pelo responsável. Resolve o item 10 da auditoria 2 (formulário e sincronização olhavam lugares diferentes). |
| "Válido" no `local_cpf` = mesma regra do brcpf (tira o que não é número, 11 dígitos, dígitos verificadores) | O formulário e o espelho nunca discordam. |
| CPF repetido: **apagado de todas as contas** que o têm (CPF e `idnumber`); cada pessoa digita de novo | Decisão do responsável depois da auditoria 3 (item 2): nenhuma regra automática prova a titularidade, então ninguém fica com o CPF. Decide só pelo campo, sem depender da ordem, então a simulação dá o mesmo resultado da execução. Custo aceito: uma conta criada por web service com o CPF de outra pessoa apaga também o da conta verdadeira. |
| **Converter o campo existente**, sem criar campo novo | Pedido do responsável: um campo novo conflitaria com o atual. O Moodle não deixa trocar o tipo pela tela, então o brcpf ganhou uma página e um comando de conversão (com simulação e volta para texto). |
| A conversão fica **dentro do brcpf** | Pedido do responsável: é função do tipo de campo e serve a qualquer site que já tem um campo de CPF. Vai para o autor como parte 2, separada das correções. |
| A conversão não altera os valores | Só a definição do campo muda; é totalmente reversível. Os inválidos são tratados pelo `local_cpf`, com simulação antes. |
| Sincronização automática **desligada na instalação** | Ordem segura (item 12 da auditoria 2): primeiro a simulação e a execução pela linha de comando, depois liga. |
| Sem sincronização se o campo não for "CPF input" com a validação ligada | Evita apagar valores por erro de configuração e evita formulário e espelho discordarem. |
| Validação só pela conta dos dígitos verificadores | Suficiente para a instituição. Consultar a Receita Federal foi descartado. |
| Manter uma **cópia corrigida** do brcpf | O brcpf aceitava CPF incompleto (veja a seção 6). As correções vão para o autor. Se ele aceitar, voltamos à versão oficial; se não, fica a nossa. |
| Mensagem "CPF já cadastrado" mantida | O CPF não serve para login, e a mensagem não mostra nome nem e-mail. Risco aceito pelo responsável. |
| Bloqueio do `idnumber` feito **manualmente** em cada método de autenticação | Há vários métodos de login. O plugin não mexe nisso. **O campo CPF não deve ser bloqueado.** |

## 6. Correções no brcpf

1. `validate_cpf()` completava o valor com zeros à esquerda: `191` virava `00000000191`, um CPF válido, e era aceito e gravado. Cerca de 1% dos CPFs cortados em 9 dígitos também passava (confirmado no navegador, no 5.0 e no 5.3). **Correção:** exigir exatamente 11 dígitos.
2. Texto sem números (`abc`) passava como vazio. **Correção:** só é vazio o que vem vazio.
3. `edit_field_set_data()` nunca era chamado pelo Moodle: removido.
4. Teclado numérico no celular (`inputmode="numeric"`).
5. **Novidade:** conversão de campo de texto existente para "CPF input" e de volta.

Material para o autor, em duas partes independentes: [correcao-brcpf.md](correcao-brcpf.md).

## 7. Auditoria externa 1 (commit a1a29f0)

| # | Item | Situação |
|---|---|---|
| 1 | Cadastro revela que o CPF existe | Mantido, por decisão do responsável |
| 2 | Titularidade e contas não confirmadas | **Decidido pelo responsável: espelhar mesmo sem confirmação**, porque outra plataforma precisa achar a pessoa pelo `idnumber` logo depois do cadastro. Alguém digitar por engano o CPF de outra pessoa no cadastro foi julgado improvável demais para justificar mudança no plugin. A conta não confirmada é excluída pelo Moodle depois de 168 horas (CPF e `idnumber` somem junto; há teste) |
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

**Revisão com as regras novas:** os itens 6, 8 e 9 continuam resolvidos. No item 9, a conferência também bloqueia a sincronização quando a validação do brcpf está desligada.

## 7b. Auditoria externa 2 (commit c380ee8)

| # | Item | Situação |
|---|---|---|
| 1 | Comando de migração do brcpf sobrescreve valores | Evitado: não usamos mais a migração; o campo é convertido no lugar |
| 2 | Checagem de repetidos do brcpf lê todos os CPFs | Relatado ao autor, não corrigido (baixo impacto) |
| 3 | Texto sem números passa no brcpf | Corrigido (parte 1) |
| 4 | Exportação de privacidade | Herdado do Moodle/brcpf; não alterado |
| 5 | Método `edit_field_set_data` morto | Removido (parte 1) |
| 6 | `idnumber` desatualizado quando o CPF é apagado | Corrigido: o `idnumber` é espelho e fica vazio |
| 7 | Simulação diverge quando um número é liberado | Corrigido: a decisão depende só do campo; testado (mesmo resultado na simulação e na execução) |
| 8 | Conferências separadas / `idnumber` repetido | Corrigido: conferência só no campo; CPF repetido é apagado de todas as contas |
| 9 | Conferência do campo incompleta e dependência | Validação desligada agora bloqueia; dependência exige a versão corrigida do brcpf (`2026121201`) |
| 10 | Formulário e sincronização conferem lugares diferentes | Corrigido: mesma regra e mesmo lugar (o campo) |
| 11 | Exposição | Repete itens da auditoria 1 |
| 12 | Ordem da migração | Corrigido: converter no lugar, sincronização automática desligada até a primeira execução manual |
| 13 | Layout em 360 px | Fora do escopo |

## 7c. Auditoria externa 3 (commit 29c3a84)

| # | Item | Situação |
|---|---|---|
| 1 | Edição concorrente: CPF corrigido podia ser apagado; campo e `idnumber` em gravações separadas | Corrigido: a limpeza confere se o CPF ainda é o mesmo e grava campo e `idnumber` na mesma transação. Gravidade avaliada como média (janela de milissegundos; corrige sozinho no próximo evento) |
| 2 | A conta mais antiga não prova titularidade | Verdade. **Decisão do responsável:** CPF repetido é apagado de todas as contas e cada pessoa digita de novo. A simulação da conversão também conta todas essas contas |
| 3 | Linha de comando mostra o CPF completo | Corrigido: CPF mascarado (`***.982.247-**`) por padrão; `--show-cpf` para ver completo. Os comandos antigos de migração do brcpf continuam no pacote, com aviso para não usar |
| 4 | "Voltar para texto" não desfaz o que o espelho apagou | Corrigido na documentação e na mensagem de confirmação |
| 5 | Alcances diferentes com mais de um campo CPF input | Aviso novo na conferência quando há mais de um campo desse tipo (o responsável usa um só) |
| 6 | Consultas pesadas | Lote corrigido: o dono de cada CPF é calculado numa leitura só (teste comprova). A consulta do brcpf no formulário é do autor, relatada |
| 7 | Privacidade com vários campos | Herdado do brcpf, relatado ao autor. Sem efeito com um campo só |
| 8 | Página de conversão aceitava GET | Corrigido: só POST; testado no navegador |
| 9 | Conferência não cobre cadastro e bloqueio do `idnumber` | Corrigido: avisa se o campo não está no cadastro e lista os métodos de login ativos sem o `idnumber` bloqueado (só avisa; não altera nada) |

## 7d. Auditoria externa 4, consolidada (commit e8d120a)

| Item | Situação |
|---|---|
| **Alta:** lote interrompido deixava uma conta do grupo com o CPF repetido (regressão do commit e8d120a) | Corrigido: o grupo inteiro é apagado numa transação só, já na primeira conta do grupo; no lote, as outras contas do grupo são só relatadas. Teste reproduz a interrupção |
| **Média:** edição simultânea entre a releitura e a exclusão | Corrigido: a condição "CPF ainda é o mesmo" vai na própria exclusão (`DELETE ... WHERE id = ? AND data = ?`), que trava a linha; se alguma conta do grupo mudou, nada é apagado e a conta é conferida de novo. A gravação do `idnumber` também é condicional ao CPF lido |
| Observadores rodavam dentro da transação de quem disparou o evento | Mudado para `internal = false`: rodam depois que o cadastro, a edição ou a importação terminam |
| Checagem de bloqueio ignora configuração ausente | Não é defeito: o Moodle grava o padrão (`unlocked`) para todo método que tem a opção de bloqueio; só falta nos que não têm a opção (`nologin`, `webservice`, `lti`, `mnet`) |
| Demais pontos (web service, comandos antigos de migração, privacidade herdada, consulta do formulário, layout 360 px) | Sem mudança: já documentados, herdados do autor ou fora do escopo |

## 7e. Reauditoria (commit 3862099)

| Item | Situação |
|---|---|
| Bloqueio da auditoria 4 (lote interrompido) | Confirmado resolvido pela auditoria |
| **Média:** execução atrasada limpava o `idnumber` de uma conta que já tinha digitado outro CPF (a linha antiga sumida era tomada como "apagada por mim") | Corrigido: a limpeza exige que a linha lida ainda exista com o mesmo valor; senão nada do grupo é apagado. E o `idnumber` só é limpo se a conta continuar sem CPF no momento da gravação. Dois testes reproduzem o cenário da auditoria |

## 8. O que foi feito

- [x] `local_cpf` 0.3.5: espelho do campo no `idnumber`, conferência só no campo, CPF repetido apagado de todas as contas, simulação igual à execução, chave de ativação (desligada na instalação), evento de log, erro sem dados pessoais, conferência do campo
- [x] `profilefield_brcpf` 2.3.0: correções (zeros, texto sem números, método morto, teclado numérico) e botão/comando "CPFs repetidos", que apaga o CPF de todas as contas que o repetem (para quem usa só o brcpf), e conversão de campo existente (página; ao criar um Campo de CPF, dois botões: converter um campo existente ou criar um novo; comando, simulação, volta para texto)
- [x] Script do WhatsApp com +55, cursor, `/user/edit.php` e Cancelar (5 cenários testados no navegador)
- [x] 77 testes no `local_cpf` e 30 no `profilefield_brcpf`, passando no **5.0.12, no 5.2.6+ (versão de produção) e no 5.3.2+**; a parte 1 do brcpf também testada sozinha no 5.0
- [x] **23 cenários no navegador, no 5.0, no 5.2 e no 5.3**, partindo do campo de texto com maxlength 11 (no 5.2, com a versão 2.3.0, são 25 mais 8 da limpeza de repetidos só com o brcpf: os dois botões ao criar um Campo de CPF, e o formulário só aparece depois de escolher "criar"): link na tela de Campos de perfil, simulação da conversão, conversão no lugar, simulação e execução do espelho (mesmo resultado), chave de ativação, usuário com CPF apagado forçado a corrigir, `191` e CPF de outra conta recusados, CPF válido espelhado, voltar para texto e converter de novo
- [x] Padrão de código do Moodle (phpcs `moodle-extra`) sem pendências nos arquivos nossos
- [x] Material para o autor do brcpf em duas partes, com os patches verificados sobre o código original

## 9. O que NÃO foi feito, ou está pendente

**Decisões do responsável:**
- [x] Item 2 da auditoria 1: espelhar mesmo sem confirmação do e-mail.
- [x] Versão de produção: 5.2.
- [ ] Conferir em produção que "Apagar usuários não confirmados" está ligado (padrão 168 horas).

**No site de produção (com o responsável):**
- [ ] Seguir o README: instalar o brcpf, converter o campo, instalar o local_cpf, simular e executar, ligar a sincronização automática, bloquear o `idnumber` em cada método e trocar o script.
- [ ] Avisar os usuários que terão o CPF apagado.
- [ ] Enviar as duas partes ao autor do brcpf ([correcao-brcpf.md](correcao-brcpf.md)).

**Limitações conhecidas:**
- O 5.1 não foi testado nesta versão (só 5.0, 5.2 e 5.3). A auditoria testou a versão anterior no 5.1.
- A checagem de repetidos do brcpf considera dados que sobraram de contas excluídas (raro: o Moodle apaga esses dados ao excluir a conta); o espelho os ignora.
- Criação de usuário por web service não passa pela validação do brcpf. O `local_cpf` limpa depois.
- Com a sincronização automática ligada, quem não tem CPF (inclusive o administrador) fica com o `idnumber` vazio: é o espelho.
- Sem integração contínua (GitHub Actions).

**Fora do escopo:**
- Autoinscrição com chaves no HTML adicional: é intencional, porque são turmas abertas. O comportamento do Moodle com duas instâncias de autoinscrição não foi investigado.

## 10. Como testar localmente

PHP 8.3, PostgreSQL 16 para o 5.0 e PostgreSQL 17 para o 5.2 e o 5.3, locale `en_AU.UTF-8`, `max_input_vars=5000`.

```bash
# Plugins em user/profile/field/brcpf e local/cpf (5.1+: dentro de public/)
php admin/tool/phpunit/cli/util.php --install
php admin/tool/phpunit/cli/util.php --buildconfig
vendor/bin/phpunit --testsuite local_cpf_testsuite
vendor/bin/phpunit --testsuite profilefield_brcpf_testsuite
```
