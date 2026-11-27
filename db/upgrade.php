<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_horascurso_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026110900) {
        // Campo para vincular a sessão a uma atividade do curso (conclusão => horas automáticas).
        $table = new xmldb_table('horascurso_sessoes');
        $field = new xmldb_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'horas');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('cmid', XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        upgrade_mod_savepoint(true, 2026110900, 'horascurso');
    }

    return true;
}
