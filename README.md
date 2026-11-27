# Horas do Curso (mod_horascurso)

Plugin de atividade para **Moodle 4.5** que registra a **carga horária** de cada aluno em um curso, sessão por sessão.

O Moodle não tem um jeito nativo de controlar horas de capacitação por encontro (aula, palestra, oficina). Com este plugin, o professor cadastra as sessões de um curso, define as horas de cada uma e marca quem participou. O aluno vê o próprio total de horas no curso.

> Plugin desenvolvido para uso real em uma instituição pública e em produção desde 2026.

<!-- Depois de subir os prints na pasta screenshots/, apague esta linha e a de baixo.
![Página da atividade](screenshots/atividade.png)
-->

## Funcionalidades

- **Sessões ilimitadas por atividade**, cada uma com nome, data e quantidade de horas próprias (aceita decimais, ex.: 1,5h)
- **Marcação manual de participantes** por sessão
- **Horas automáticas ao concluir uma atividade:** a sessão pode ser vinculada a outra atividade do curso (ex.: uma avaliação de reação). Quando o aluno conclui essa atividade, ele recebe as horas automaticamente
  - Quem já tinha concluído recebe as horas assim que o vínculo é salvo
  - O professor ainda pode marcar e desmarcar alunos manualmente
- **Visão do aluno:** todas as sessões, as que ele participou, o total na atividade e o total no curso
- **Permissões próprias:** `mod/horascurso:addinstance`, `:view` e `:manage`
- Interface em **português e inglês**

## Destaques técnicos

- **Event observers** (`db/events.php`) escutando `course_module_completion_updated`, para conceder as horas na conclusão, e `course_module_deleted`, para limpar vínculos de atividades removidas
- Banco de dados definido em **XMLDB** (`install.xml`), com 3 tabelas relacionadas (atividade → sessões → participantes), chaves estrangeiras e índices, além de `upgrade.php` para migrações entre versões
- Formulários com a **Forms API** do Moodle (`moodleform`)
- Integração com a **Completion API** para checar o estado de conclusão das atividades
- Serve de fonte de dados para o plugin complementar [Minhas Horas](https://github.com/Italosant21/moodle-local_minhashoras)

## Estrutura

```
horascurso/
├── classes/observer.php        # reage a eventos de conclusão e exclusão
├── db/                         # install.xml, upgrade.php, access.php, events.php
├── lang/{en,pt_br}/            # traduções
├── lib.php                     # API do módulo e cálculo de horas
├── mod_form.php                # formulário da atividade
├── session_form.php            # formulário de sessão
├── session_participants.php    # marcação de participantes
└── view.php                    # página da atividade
```

## Instalação

1. Baixe o código e coloque a pasta em `moodle/mod/horascurso`
2. Acesse **Administração do site → Notificações** para concluir a instalação
3. Em um curso, ative a edição e adicione a atividade **Horas do Curso**

**Requisitos:** Moodle 4.5 ou superior.

## Tecnologias

PHP · Moodle Plugin API · XMLDB · Events API · Completion API · Forms API

## Licença

[GNU GPL v3](LICENSE), a mesma licença do Moodle.
