<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');

$sessaoid = required_param('sessaoid', PARAM_INT);
$sessao = $DB->get_record('horascurso_sessoes', array('id' => $sessaoid), '*', MUST_EXIST);
$horascurso = $DB->get_record('horascurso', array('id' => $sessao->horascursoid), '*', MUST_EXIST);
$course = $DB->get_record('course', array('id' => $horascurso->course), '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('horascurso', $horascurso->id, $course->id, false, MUST_EXIST);

require_login($course);
$context = context_module::instance($cm->id);
require_capability('mod/horascurso:manage', $context);

$PAGE->set_url('/mod/horascurso/session_participants.php', array('sessaoid' => $sessaoid));
$PAGE->set_context($context);
$PAGE->set_title(get_string('gerenciarparticipantes', 'mod_horascurso'));
$PAGE->set_heading(format_string($course->fullname));

$enrolled = get_enrolled_users($context, '', 0, 'u.*', 'u.lastname, u.firstname');
$jamarcados = $DB->get_records_menu('horascurso_participantes', array('sessaoid' => $sessaoid), '', 'userid, id');

if (data_submitted() && confirm_sesskey()) {
    $selecionados = optional_param_array('participante', array(), PARAM_INT);

    $selecionados = array_flip(array_map('intval', $selecionados));

    // Só mexe nos alunos exibidos na lista (matriculados). Quem não aparece aqui
    // (ex.: recebeu as horas automaticamente e depois saiu do curso) é preservado.
    foreach ($enrolled as $enroluser) {
        $marcado = isset($jamarcados[$enroluser->id]);
        $selecionado = isset($selecionados[$enroluser->id]);
        if ($selecionado && !$marcado) {
            horascurso_marcar_participante($sessaoid, $enroluser->id);
        } else if (!$selecionado && $marcado) {
            $DB->delete_records('horascurso_participantes', array('sessaoid' => $sessaoid, 'userid' => $enroluser->id));
        }
    }

    redirect(new moodle_url('/mod/horascurso/view.php', array('id' => $cm->id)),
        get_string('participantesatualizados', 'mod_horascurso'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($sessao->nome).' - '.get_string('gerenciarparticipantes', 'mod_horascurso'));
echo html_writer::tag('p', get_string('horasporparticipante', 'mod_horascurso', $sessao->horas));
if (!empty($sessao->cmid)) {
    echo $OUTPUT->notification(get_string('participantesautomaticos', 'mod_horascurso'), 'info', false);
}

echo html_writer::start_tag('form', array('method' => 'post', 'action' => $PAGE->url));
echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()));

echo html_writer::start_tag('table', array('class' => 'generaltable', 'style' => 'width:100%;'));
echo html_writer::start_tag('thead');
echo html_writer::tag('tr',
    html_writer::tag('th', get_string('participou', 'mod_horascurso'), array('style' => 'width:80px;')).
    html_writer::tag('th', get_string('nome', 'mod_horascurso'))
);
echo html_writer::end_tag('thead');
echo html_writer::start_tag('tbody');

foreach ($enrolled as $enroluser) {
    $marcado = isset($jamarcados[$enroluser->id]);
    $checkbox = html_writer::checkbox('participante[]', $enroluser->id, $marcado, '',
        array('id' => 'user_'.$enroluser->id));
    $nome = html_writer::tag('label', fullname($enroluser), array('for' => 'user_'.$enroluser->id));
    echo html_writer::tag('tr', html_writer::tag('td', $checkbox).html_writer::tag('td', $nome));
}

echo html_writer::end_tag('tbody');
echo html_writer::end_tag('table');

echo html_writer::empty_tag('input', array(
    'type' => 'submit', 'class' => 'btn btn-primary mt-3', 'value' => get_string('salvar', 'mod_horascurso')
));
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
