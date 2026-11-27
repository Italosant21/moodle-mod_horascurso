<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        // Aluno concluiu (ou teve a conclusão alterada em) alguma atividade.
        'eventname' => '\core\event\course_module_completion_updated',
        'callback'  => '\mod_horascurso\observer::completion_updated',
    ],
    [
        // Atividade vinculada foi excluída: desfaz o vínculo das sessões.
        'eventname' => '\core\event\course_module_deleted',
        'callback'  => '\mod_horascurso\observer::course_module_deleted',
    ],
];
