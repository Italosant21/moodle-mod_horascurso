<?php
namespace mod_horascurso;

defined('MOODLE_INTERNAL') || die();

/**
 * Observadores de eventos do mod_horascurso.
 */
class observer {

    /**
     * Quando o aluno conclui uma atividade, verifica se alguma sessão de
     * Horas do Curso está vinculada a ela e, se estiver, marca a participação
     * (o aluno recebe as horas da sessão automaticamente).
     *
     * @param \core\event\course_module_completion_updated $event
     */
    public static function completion_updated(\core\event\course_module_completion_updated $event) {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/horascurso/lib.php');

        $cmid = (int) $event->contextinstanceid;
        $userid = (int) $event->relateduserid;
        if (!$cmid || !$userid) {
            return;
        }

        $sessoes = $DB->get_records('horascurso_sessoes', ['cmid' => $cmid], '', 'id');
        if (!$sessoes) {
            return;
        }

        if (!horascurso_usuario_concluiu($cmid, $userid)) {
            return;
        }

        foreach ($sessoes as $sessao) {
            horascurso_marcar_participante($sessao->id, $userid);
        }
    }

    /**
     * Se a atividade vinculada for excluída do curso, remove o vínculo
     * (as horas já concedidas são mantidas).
     *
     * @param \core\event\course_module_deleted $event
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event) {
        global $DB;
        $DB->set_field('horascurso_sessoes', 'cmid', 0, ['cmid' => $event->objectid]);
    }
}
