<?php
require(__DIR__.'/../../config.php');
require_once(__DIR__.'/lib.php');

$courseid = required_param('id', PARAM_INT);
$course = $DB->get_record('course', array('id' => $courseid), '*', MUST_EXIST);
require_login($course);
$context = context_course::instance($course->id);

$PAGE->set_url('/mod/horascurso/index.php', array('id' => $courseid));
$PAGE->set_title(get_string('modulenameplural', 'mod_horascurso'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_horascurso'));

$instancias = $DB->get_records('horascurso', array('course' => $course->id), 'id');

if (!$instancias) {
    echo $OUTPUT->notification(get_string('nenhumainstancia', 'mod_horascurso'), 'info');
} else {
    echo html_writer::start_tag('table', array('class' => 'generaltable', 'style' => 'width:100%;'));
    echo html_writer::tag('tr',
        html_writer::tag('th', get_string('horascursoname', 'mod_horascurso')).
        html_writer::tag('th', get_string('totalinstanciacurta', 'mod_horascurso'))
    );
    foreach ($instancias as $inst) {
        $cm = get_coursemodule_from_instance('horascurso', $inst->id, $course->id);
        $url = new moodle_url('/mod/horascurso/view.php', array('id' => $cm->id));
        $totalinst = horascurso_get_total_instancia($inst->id, $USER->id);
        echo html_writer::tag('tr',
            html_writer::tag('td', html_writer::link($url, format_string($inst->name))).
            html_writer::tag('td', $totalinst)
        );
    }
    echo html_writer::end_tag('table');
}

$total = horascurso_get_total_horas($course->id, $USER->id);
echo $OUTPUT->box(get_string('totalcurso', 'mod_horascurso', $total), 'generalbox', 'totalhoras');

echo $OUTPUT->footer();
