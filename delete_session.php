<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');

$sessaoid = required_param('sessaoid', PARAM_INT);
require_sesskey();

$sessao = $DB->get_record('horascurso_sessoes', array('id' => $sessaoid), '*', MUST_EXIST);
$horascurso = $DB->get_record('horascurso', array('id' => $sessao->horascursoid), '*', MUST_EXIST);
$course = $DB->get_record('course', array('id' => $horascurso->course), '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('horascurso', $horascurso->id, $course->id, false, MUST_EXIST);

require_login($course);
$context = context_module::instance($cm->id);
require_capability('mod/horascurso:manage', $context);

$DB->delete_records('horascurso_participantes', array('sessaoid' => $sessaoid));
$DB->delete_records('horascurso_sessoes', array('id' => $sessaoid));

redirect(new moodle_url('/mod/horascurso/view.php', array('id' => $cm->id)),
    get_string('sessaoexcluida', 'mod_horascurso'), null, \core\output\notification::NOTIFY_SUCCESS);
