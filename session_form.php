<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');
require_once($CFG->libdir.'/completionlib.php');

$id = required_param('id', PARAM_INT); // id do course module
$sessaoid = optional_param('sessaoid', 0, PARAM_INT); // 0 = nova sessão

$cm = get_coursemodule_from_id('horascurso', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$horascurso = $DB->get_record('horascurso', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course);
$context = context_module::instance($cm->id);
require_capability('mod/horascurso:manage', $context);

$PAGE->set_url('/mod/horascurso/session_form.php', array('id' => $cm->id, 'sessaoid' => $sessaoid));
$PAGE->set_context($context);
$PAGE->set_heading(format_string($course->fullname));

$sessao = null;
if ($sessaoid) {
    $sessao = $DB->get_record('horascurso_sessoes', array('id' => $sessaoid, 'horascursoid' => $horascurso->id), '*', MUST_EXIST);
}

$PAGE->set_title($sessao ? get_string('editarsessao', 'mod_horascurso') : get_string('novasessao', 'mod_horascurso'));

// Atividades do curso com acompanhamento de conclusão (podem ser vinculadas).
$atividades = horascurso_atividades_vinculaveis($course, $cm->id);

// Só tenta salvar se realmente veio o campo 'nome' preenchido (evita cair aqui
// por causa de um POST "vazio", como o de um botão de navegação com sesskey).
if (data_submitted() && confirm_sesskey() && optional_param('nome', null, PARAM_RAW) !== null) {
    $nome = required_param('nome', PARAM_TEXT);
    $datatexto = required_param('data_texto', PARAM_TEXT);
    $horas = required_param('horas', PARAM_FLOAT);
    $cmidvinculo = optional_param('cmid', 0, PARAM_INT);

    // Só aceita atividades deste curso com conclusão ativada (ou manter o vínculo atual).
    if ($cmidvinculo && !isset($atividades[$cmidvinculo]) && !($sessao && $sessao->cmid == $cmidvinculo)) {
        $cmidvinculo = 0;
    }

    $timestamp = strtotime($datatexto.' 00:00:00');
    if (!$timestamp) {
        $timestamp = time();
    }

    $registro = new stdClass();
    $registro->horascursoid = $horascurso->id;
    $registro->nome = $nome;
    $registro->data = $timestamp;
    $registro->horas = $horas;
    $registro->cmid = $cmidvinculo;
    $registro->timemodified = time();

    if ($sessao) {
        $registro->id = $sessao->id;
        $DB->update_record('horascurso_sessoes', $registro);
    } else {
        $registro->timecreated = time();
        $registro->id = $DB->insert_record('horascurso_sessoes', $registro);
    }

    // Quem já concluiu a atividade vinculada recebe as horas agora.
    $mensagem = get_string('sessaosalva', 'mod_horascurso');
    if ($cmidvinculo) {
        $novos = horascurso_sincronizar_sessao($registro);
        $mensagem = get_string('sessaosalvasync', 'mod_horascurso', $novos);
    }

    redirect(new moodle_url('/mod/horascurso/view.php', array('id' => $cm->id)),
        $mensagem, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($sessao ? get_string('editarsessao', 'mod_horascurso') : get_string('novasessao', 'mod_horascurso'));

$valornome = $sessao ? $sessao->nome : '';
$valordata = $sessao ? date('Y-m-d', $sessao->data) : date('Y-m-d');
$valorhoras = $sessao ? $sessao->horas : '';
$valorcmid = $sessao ? (int) $sessao->cmid : 0;

echo html_writer::start_tag('form', array('method' => 'post', 'action' => $PAGE->url, 'style' => 'max-width:520px;'));
echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()));
if ($sessao) {
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sessaoid', 'value' => $sessao->id));
}

echo html_writer::tag('label', get_string('nomesessao', 'mod_horascurso'), array('for' => 'nome', 'style' => 'display:block; margin-top:12px;'));
echo html_writer::empty_tag('input', array(
    'type' => 'text', 'name' => 'nome', 'id' => 'nome', 'value' => $valornome,
    'class' => 'form-control', 'required' => 'required'
));

echo html_writer::tag('label', get_string('datasessao', 'mod_horascurso'), array('for' => 'data_texto', 'style' => 'display:block; margin-top:12px;'));
echo html_writer::empty_tag('input', array(
    'type' => 'date', 'name' => 'data_texto', 'id' => 'data_texto', 'value' => $valordata,
    'class' => 'form-control', 'required' => 'required'
));

echo html_writer::tag('label', get_string('horassessao', 'mod_horascurso'), array('for' => 'horas', 'style' => 'display:block; margin-top:12px;'));
echo html_writer::empty_tag('input', array(
    'type' => 'number', 'step' => '0.5', 'min' => '0', 'name' => 'horas', 'id' => 'horas', 'value' => $valorhoras,
    'class' => 'form-control', 'required' => 'required'
));

// --- Vínculo com outra atividade ---
$opcoes = array(0 => get_string('vinculonenhum', 'mod_horascurso')) + $atividades;
if ($valorcmid && !isset($opcoes[$valorcmid])) {
    // Atividade vinculada perdeu o acompanhamento de conclusão: mantém visível para não perder o vínculo sem querer.
    $opcoes[$valorcmid] = get_string('vinculoindisponivel', 'mod_horascurso');
}

echo html_writer::tag('label', get_string('vinculoatividade', 'mod_horascurso'), array('for' => 'cmid', 'style' => 'display:block; margin-top:12px;'));
echo html_writer::select($opcoes, 'cmid', $valorcmid, false, array('id' => 'cmid', 'class' => 'custom-select form-select', 'style' => 'width:100%;'));
echo html_writer::tag('small', get_string('vinculoatividadeajuda', 'mod_horascurso'), array('class' => 'form-text text-muted d-block'));

$completion = new completion_info($course);
if (!$completion->is_enabled()) {
    echo $OUTPUT->notification(get_string('conclusaodesativada', 'mod_horascurso'), 'warning', false);
} else if (empty($atividades)) {
    echo $OUTPUT->notification(get_string('nenhumaatividadeconclusao', 'mod_horascurso'), 'info', false);
}

echo html_writer::empty_tag('input', array(
    'type' => 'submit', 'class' => 'btn btn-primary mt-3', 'value' => get_string('salvar', 'mod_horascurso')
));
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
