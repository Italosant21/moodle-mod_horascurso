<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');

$id = optional_param('id', 0, PARAM_INT);
$h  = optional_param('h', 0, PARAM_INT);

if ($id) {
    $cm = get_coursemodule_from_id('horascurso', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $horascurso = $DB->get_record('horascurso', array('id' => $cm->instance), '*', MUST_EXIST);
} else if ($h) {
    $horascurso = $DB->get_record('horascurso', array('id' => $h), '*', MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $horascurso->course), '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('horascurso', $horascurso->id, $course->id, false, MUST_EXIST);
} else {
    throw new moodle_exception('missingidandcmid', 'mod_horascurso');
}

require_login($course);
$context = context_module::instance($cm->id);
require_capability('mod/horascurso:view', $context);

$PAGE->set_url('/mod/horascurso/view.php', array('id' => $cm->id));
$PAGE->set_title(format_string($horascurso->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$podegerenciar = has_capability('mod/horascurso:manage', $context);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($horascurso->name));

if (!empty($horascurso->intro)) {
    echo $OUTPUT->box(format_module_intro('horascurso', $horascurso, $cm->id), 'generalbox mod_introbox', 'horascursointro');
}

$sessoes = horascurso_get_sessoes($horascurso->id);
$userid = $USER->id;
$modinfo = get_fast_modinfo($course);

echo html_writer::start_tag('table', array('class' => 'generaltable', 'style' => 'width:100%; margin-top:20px;'));
echo html_writer::start_tag('thead');
$cabecalho = html_writer::tag('th', get_string('datasessao', 'mod_horascurso')).
             html_writer::tag('th', get_string('nomesessao', 'mod_horascurso')).
             html_writer::tag('th', get_string('horassessao', 'mod_horascurso')).
             html_writer::tag('th', get_string('participou', 'mod_horascurso'));
if ($podegerenciar) {
    $cabecalho .= html_writer::tag('th', '');
}
echo html_writer::tag('tr', $cabecalho);
echo html_writer::end_tag('thead');
echo html_writer::start_tag('tbody');

$totalinstancia = 0;
foreach ($sessoes as $sessao) {
    $participou = horascurso_sessao_tem_participante($sessao->id, $userid);
    if ($participou) {
        $totalinstancia += $sessao->horas;
    }

    // Alunos comuns só veem sessões em que participaram, ou todas se preferir acompanhar (aqui: mostra todas, com status).
    // Se a sessão estiver vinculada a uma atividade, mostra o link para ela.
    $celulanome = format_string($sessao->nome);
    if (!empty($sessao->cmid)) {
        $cmvinculo = $modinfo->get_cms()[$sessao->cmid] ?? null;
        if ($cmvinculo && $cmvinculo->uservisible && $cmvinculo->url) {
            $linkativ = html_writer::link($cmvinculo->url, $cmvinculo->get_formatted_name());
        } else if ($cmvinculo) {
            $linkativ = $cmvinculo->get_formatted_name();
        } else {
            $linkativ = get_string('vinculoindisponivel', 'mod_horascurso');
        }
        $celulanome .= html_writer::tag('small',
            get_string('vinculoautomatico', 'mod_horascurso', $linkativ),
            array('class' => 'd-block text-muted'));
    }

    $linha = html_writer::tag('td', userdate($sessao->data, get_string('strftimedatefullshort', 'langconfig'))).
             html_writer::tag('td', $celulanome).
             html_writer::tag('td', $sessao->horas).
             html_writer::tag('td', $participou ? '✔️' : '—');

    if ($podegerenciar) {
        $urlpart = new moodle_url('/mod/horascurso/session_participants.php', array('sessaoid' => $sessao->id));
        $urledit = new moodle_url('/mod/horascurso/session_form.php', array('id' => $cm->id, 'sessaoid' => $sessao->id));
        $urldel  = new moodle_url('/mod/horascurso/delete_session.php', array('sessaoid' => $sessao->id, 'sesskey' => sesskey()));

        $acoes = html_writer::link($urlpart, get_string('participantes', 'mod_horascurso')).' | '.
                 html_writer::link($urledit, get_string('editar', 'mod_horascurso')).' | '.
                 html_writer::link($urldel, get_string('excluir', 'mod_horascurso'),
                     array('onclick' => 'return confirm(' . json_encode(get_string('confirmarexclusao', 'mod_horascurso')) . ');'));
        $linha .= html_writer::tag('td', $acoes);
    }

    echo html_writer::tag('tr', $linha);
}

if (!$sessoes) {
    $colspan = $podegerenciar ? 5 : 4;
    echo html_writer::tag('tr', html_writer::tag('td', get_string('nenhumasessao', 'mod_horascurso'), array('colspan' => $colspan)));
}

echo html_writer::end_tag('tbody');
echo html_writer::end_tag('table');

$totalcurso = horascurso_get_total_horas($course->id, $userid);

echo html_writer::start_div('horascurso-resumo', array('style' => 'margin-top:20px; font-size:16px;'));
echo html_writer::tag('p', get_string('totalinstancia', 'mod_horascurso', $totalinstancia));
echo html_writer::tag('p', get_string('totalcurso', 'mod_horascurso', $totalcurso), array('style' => 'font-weight:bold;'));
echo html_writer::end_div();

if ($podegerenciar) {
    $urlnova = new moodle_url('/mod/horascurso/session_form.php', array('id' => $cm->id));
    // Método 'get': este botão apenas ABRE a página do formulário, não salva nada.
    // Usar 'post' aqui causava um POST "vazio" (só com sesskey) que era confundido
    // com o envio real do formulário em session_form.php, gerando o erro
    // "Falta o parâmetro requerido nome".
    echo $OUTPUT->single_button($urlnova, get_string('novasessao', 'mod_horascurso'), 'get');

    // Link para o relatório administrativo do plugin local_minhashoras (se instalado),
    // já filtrado para este curso.
    if (file_exists($CFG->dirroot . '/local/minhashoras/report_detail.php')
            && has_capability('local/minhashoras:viewreport', context_system::instance())) {
        $urlrelatorio = new moodle_url('/local/minhashoras/report_detail.php', array('courseid' => $course->id));
        echo html_writer::div(
            html_writer::link($urlrelatorio, get_string('verrelatoriohoras', 'mod_horascurso')),
            'mt-2'
        );
    }
}

echo $OUTPUT->footer();
