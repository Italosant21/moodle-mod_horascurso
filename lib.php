<?php
defined('MOODLE_INTERNAL') || die();

function horascurso_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_BACKUP_MOODLE2:
            return false;
        default:
            return null;
    }
}

function horascurso_add_instance($data, $mform = null) {
    global $DB;
    $data->timecreated  = time();
    $data->timemodified = time();
    return $DB->insert_record('horascurso', $data);
}

function horascurso_update_instance($data, $mform = null) {
    global $DB;
    $data->timemodified = time();
    $data->id = $data->instance;
    return $DB->update_record('horascurso', $data);
}

function horascurso_delete_instance($id) {
    global $DB;
    if (!$DB->get_record('horascurso', array('id' => $id))) {
        return false;
    }
    $sessoes = $DB->get_records('horascurso_sessoes', array('horascursoid' => $id), '', 'id');
    foreach ($sessoes as $sessao) {
        $DB->delete_records('horascurso_participantes', array('sessaoid' => $sessao->id));
    }
    $DB->delete_records('horascurso_sessoes', array('horascursoid' => $id));
    $DB->delete_records('horascurso', array('id' => $id));
    return true;
}

/**
 * Todas as sessões de uma instância, ordenadas por data.
 */
function horascurso_get_sessoes($horascursoid) {
    global $DB;
    return $DB->get_records('horascurso_sessoes', array('horascursoid' => $horascursoid), 'data ASC');
}

/**
 * Se um usuário participou (ou não) de uma sessão específica.
 */
function horascurso_sessao_tem_participante($sessaoid, $userid) {
    global $DB;
    return $DB->record_exists('horascurso_participantes', array('sessaoid' => $sessaoid, 'userid' => $userid));
}

/**
 * Soma as horas de um usuário em todas as sessões de UMA instância (uma atividade)
 * nas quais ele foi marcado como participante.
 */
function horascurso_get_total_instancia($horascursoid, $userid) {
    global $DB;
    $sql = "SELECT COALESCE(SUM(s.horas), 0)
              FROM {horascurso_sessoes} s
              JOIN {horascurso_participantes} p ON p.sessaoid = s.id
             WHERE s.horascursoid = :horascursoid AND p.userid = :userid";
    return $DB->get_field_sql($sql, array('horascursoid' => $horascursoid, 'userid' => $userid));
}

/**
 * Marca um usuário como participante de uma sessão (se ainda não estiver).
 *
 * @return bool true se o registro foi criado agora
 */
function horascurso_marcar_participante($sessaoid, $userid) {
    global $DB;
    if ($DB->record_exists('horascurso_participantes', array('sessaoid' => $sessaoid, 'userid' => $userid))) {
        return false;
    }
    $registro = new stdClass();
    $registro->sessaoid = $sessaoid;
    $registro->userid = $userid;
    $registro->timemarked = time();
    $DB->insert_record('horascurso_participantes', $registro);
    return true;
}

/**
 * Estados de conclusão que concedem as horas: "concluído" e "concluído com aprovação".
 * (Concluído com reprovação NÃO concede.)
 */
function horascurso_estados_concluido() {
    global $CFG;
    require_once($CFG->libdir . '/completionlib.php');
    return array(COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS);
}

/**
 * Se o usuário concluiu a atividade (course module) informada.
 */
function horascurso_usuario_concluiu($cmid, $userid) {
    global $DB;
    list($insql, $params) = $DB->get_in_or_equal(horascurso_estados_concluido(), SQL_PARAMS_NAMED, 'st');
    $params['cmid'] = $cmid;
    $params['userid'] = $userid;
    return $DB->record_exists_select('course_modules_completion',
        "coursemoduleid = :cmid AND userid = :userid AND completionstate $insql", $params);
}

/**
 * Concede as horas da sessão a todos que JÁ concluíram a atividade vinculada
 * (útil quando o vínculo é criado depois que alguns alunos já fizeram a atividade).
 *
 * @return int quantidade de alunos que receberam as horas agora
 */
function horascurso_sincronizar_sessao($sessao) {
    global $DB;
    if (empty($sessao->cmid)) {
        return 0;
    }
    list($insql, $params) = $DB->get_in_or_equal(horascurso_estados_concluido(), SQL_PARAMS_NAMED, 'st');
    $params['cmid'] = $sessao->cmid;
    $userids = $DB->get_fieldset_select('course_modules_completion', 'userid',
        "coursemoduleid = :cmid AND completionstate $insql", $params);

    $novos = 0;
    foreach ($userids as $userid) {
        if (horascurso_marcar_participante($sessao->id, $userid)) {
            $novos++;
        }
    }
    return $novos;
}

/**
 * Atividades do curso que podem ser vinculadas a uma sessão: as que têm
 * acompanhamento de conclusão ativado (exceto a própria atividade Horas do Curso).
 *
 * @return array [cmid => 'Nome (Tipo)']
 */
function horascurso_atividades_vinculaveis($course, $cmatualid) {
    global $CFG;
    require_once($CFG->libdir . '/completionlib.php');
    $opcoes = array();
    $modinfo = get_fast_modinfo($course);
    foreach ($modinfo->get_cms() as $c) {
        if ($c->id == $cmatualid || $c->deletioninprogress || $c->modname === 'horascurso') {
            continue;
        }
        if ($c->completion == COMPLETION_TRACKING_NONE) {
            continue;
        }
        $opcoes[$c->id] = $c->get_formatted_name() . ' (' . $c->get_module_type_name() . ')';
    }
    return $opcoes;
}

/**
 * Soma as horas de um usuário em TODAS as sessões de TODAS as instâncias
 * de horascurso dentro de um curso.
 */
function horascurso_get_total_horas($courseid, $userid) {
    global $DB;
    $sql = "SELECT COALESCE(SUM(s.horas), 0)
              FROM {horascurso_sessoes} s
              JOIN {horascurso} h ON h.id = s.horascursoid
              JOIN {horascurso_participantes} p ON p.sessaoid = s.id
             WHERE h.course = :courseid AND p.userid = :userid";
    return $DB->get_field_sql($sql, array('courseid' => $courseid, 'userid' => $userid));
}
