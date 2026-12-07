<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Main course tab entry point for local_monitoria.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_monitoria\manager;
use local_monitoria\firebase_bridge;

$courseid = required_param('courseid', PARAM_INT);
$tab = optional_param('tab', 'overview', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHANUMEXT);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
require_login($course);

$context = context_course::instance($course->id);
require_capability('local/monitoria:view', $context);

$role = manager::get_user_role($course->id, $USER->id);
$isteacher = ($role === manager::ROLE_TEACHER);
$ismonitor = ($role === manager::ROLE_MONITOR);
$isstaff = ($isteacher || $ismonitor);

$pageurl = new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => $tab]);
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title(format_string($course->shortname) . ' - ' . get_string('navtitle', 'local_monitoria'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');

// Handle POST actions with CSRF + Firebase verification token check.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    require_sesskey();
    $fbtoken = optional_param('fbtoken', '', PARAM_ALPHANUMEXT);
    if (!firebase_bridge::verify_token($fbtoken, (int)$USER->id, (int)$course->id, $role)) {
        redirect($pageurl, get_string('error_firebase_token', 'local_monitoria'), null, \core\output\notification::NOTIFY_ERROR);
    }

    switch ($action) {
        case 'book_slot':
            require_capability('local/monitoria:book', $context);
            $slotid = required_param('slotid', PARAM_INT);
            [$ok, $msg] = manager::book_slot($course->id, $slotid, $USER->id);
            $type = $ok ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_ERROR;
            redirect(new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'schedule']), $msg, null, $type);
            break;

        case 'cancel_booking':
            require_capability('local/monitoria:book', $context);
            $slotid = required_param('slotid', PARAM_INT);
            manager::cancel_booking($course->id, $slotid, $USER->id);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'schedule']),
                get_string('msg_booking_cancelled', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_INFO
            );
            break;

        case 'create_slot':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $title = required_param('title', PARAM_TEXT);
            $modality = optional_param('modality', 'online', PARAM_ALPHA);
            $location = optional_param('location', '', PARAM_TEXT);
            $meeturl = optional_param('meeturl', '', PARAM_URL);
            $startraw = required_param('starttime', PARAM_TEXT);
            $durationmins = optional_param('duration', 60, PARAM_INT);
            $maxstudents = optional_param('maxstudents', 10, PARAM_INT);

            $starttime = strtotime($startraw) ?: (time() + 3600);
            $endtime = $starttime + (max(15, $durationmins) * 60);
            manager::create_slot($course->id, $USER->id, $title, $modality, $location, $meeturl, $starttime, $endtime, $maxstudents);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'schedule']),
                get_string('msg_slot_created', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;

        case 'cancel_slot':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $slotid = required_param('slotid', PARAM_INT);
            manager::cancel_slot($course->id, $slotid);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'schedule']),
                get_string('msg_slot_cancelled', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_INFO
            );
            break;

        case 'mark_attendance':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $bookingid = required_param('bookingid', PARAM_INT);
            $attendance = required_param('attendance', PARAM_ALPHA);
            $notes = optional_param('notes', '', PARAM_TEXT);
            manager::mark_attendance($course->id, $bookingid, $attendance, $USER->id, $notes);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'attendance']),
                get_string('msg_attendance_saved', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;

        case 'create_ticket':
            require_capability('local/monitoria:ask', $context);
            $subject = required_param('subject', PARAM_TEXT);
            $description = required_param('description', PARAM_TEXT);
            $isanonymous = (bool)optional_param('isanonymous', 0, PARAM_INT);
            $priority = optional_param('priority', 'medium', PARAM_ALPHA);
            manager::create_ticket($course->id, $USER->id, $subject, $description, $isanonymous, $priority);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'doubts']),
                get_string('msg_ticket_created', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;

        case 'reply_ticket':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $ticketid = required_param('ticketid', PARAM_INT);
            $message = required_param('message', PARAM_TEXT);
            manager::reply_ticket($course->id, $ticketid, $USER->id, $message, $role);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'doubts']),
                get_string('msg_ticket_replied', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;

        case 'escalate_ticket':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $ticketid = required_param('ticketid', PARAM_INT);
            manager::escalate_ticket($course->id, $ticketid, $USER->id);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'doubts']),
                get_string('msg_ticket_escalated', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_WARNING
            );
            break;

        case 'resolve_ticket':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $ticketid = required_param('ticketid', PARAM_INT);
            manager::resolve_ticket($course->id, $ticketid);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'doubts']),
                get_string('msg_ticket_resolved', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;

        case 'assign_monitor':
            require_capability('local/monitoria:manage', $context);
            $userid = required_param('userid', PARAM_INT);
            $workload = optional_param('workloadhours', 4, PARAM_INT);
            manager::assign_monitor($course->id, $userid, $workload, $USER->id);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'monitors']),
                get_string('msg_monitor_assigned', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;

        case 'toggle_monitor':
            require_capability('local/monitoria:manage', $context);
            $monitorrecordid = required_param('monitorid', PARAM_INT);
            $active = required_param('active', PARAM_INT);
            manager::set_monitor_active($course->id, $monitorrecordid, $active);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'monitors']),
                get_string('msg_monitor_updated', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_INFO
            );
            break;

        case 'create_faq':
            if (!$isstaff) {
                throw new required_capability_exception($context, 'local/monitoria:monitor', 'nopermissions', '');
            }
            $question = required_param('question', PARAM_TEXT);
            $answer = required_param('answer', PARAM_TEXT);
            $pinned = (bool)optional_param('pinned', 0, PARAM_INT);
            manager::create_faq($course->id, $USER->id, $question, $answer, $pinned);
            redirect(
                new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => 'faq']),
                get_string('msg_faq_created', 'local_monitoria'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
            break;
    }
}

$stats = manager::get_dashboard_stats($course->id, $USER->id);
$fbtoken = firebase_bridge::generate_verification_token((int)$USER->id, (int)$course->id, $role);
$fbconfigured = firebase_bridge::is_configured();
$defaultmeet = (string)get_config('local_monitoria', 'default_meet_url') ?: 'https://meet.google.com/new';

$tabs = [
    'overview' => get_string('tab_overview', 'local_monitoria'),
    'schedule' => get_string('tab_schedule', 'local_monitoria'),
    'doubts'   => get_string('tab_doubts', 'local_monitoria'),
    'faq'      => get_string('tab_faq', 'local_monitoria'),
];
if ($isstaff) {
    $tabs['attendance'] = get_string('tab_attendance', 'local_monitoria');
}
if ($isteacher) {
    $tabs['monitors'] = get_string('tab_monitors', 'local_monitoria');
}
if (!array_key_exists($tab, $tabs)) {
    $tab = 'overview';
}

echo $OUTPUT->header();
?>
<div class="local-monitoria-wrap">
    <div class="local-monitoria-header-bar">
        <div>
            <h3 class="mb-1">Monitoria Online — <?php echo format_string($course->shortname); ?></h3>
            <span class="badge badge-primary bg-primary text-white">
                Perfil: <?php echo get_string('role_' . $role, 'local_monitoria'); ?>
            </span>
            <?php if ($fbconfigured): ?>
                <span class="badge badge-success bg-success text-white ml-1">
                    <?php echo get_string('firebase_connected', 'local_monitoria'); ?>
                </span>
            <?php else: ?>
                <span class="badge badge-secondary bg-secondary text-white ml-1">
                    <?php echo get_string('firebase_local_mode', 'local_monitoria'); ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="text-muted small">
            <?php echo fullname($USER); ?>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <?php foreach ($tabs as $key => $label):
            $taburl = new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id, 'tab' => $key]);
            $activecls = ($tab === $key) ? 'active' : '';
        ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $activecls; ?>" href="<?php echo $taburl->out(false); ?>">
                    <?php echo s($label); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

<?php if ($tab === 'overview'):
    $mybookings = manager::get_user_bookings($course->id, $USER->id);
    $monitorcourses = $ismonitor ? manager::get_monitor_courses($USER->id) : [];
?>
    <div class="local-monitoria-kpi-grid">
        <div class="local-monitoria-kpi">
            <div class="local-monitoria-kpi-value"><?php echo (int)$stats['openslots']; ?></div>
            <div class="local-monitoria-kpi-label">Horários Disponíveis</div>
        </div>
        <div class="local-monitoria-kpi">
            <div class="local-monitoria-kpi-value"><?php echo (int)$stats['mybookings']; ?></div>
            <div class="local-monitoria-kpi-label">Meus Agendamentos</div>
        </div>
        <div class="local-monitoria-kpi">
            <div class="local-monitoria-kpi-value"><?php echo (int)$stats['opentickets']; ?></div>
            <div class="local-monitoria-kpi-label">Dúvidas em Aberto</div>
        </div>
        <div class="local-monitoria-kpi">
            <div class="local-monitoria-kpi-value"><?php echo (int)$stats['activemonitors']; ?></div>
            <div class="local-monitoria-kpi-label">Monitores Ativos</div>
        </div>
        <?php if ($isstaff): ?>
        <div class="local-monitoria-kpi">
            <div class="local-monitoria-kpi-value text-warning"><?php echo (int)$stats['escalatedtickets']; ?></div>
            <div class="local-monitoria-kpi-label">Escaladas ao Professor</div>
        </div>
        <?php endif; ?>
    </div>

    <div class="local-monitoria-card">
        <h5 class="mb-3">Meus Próximos Atendimentos e Presenças</h5>
        <?php if (empty($mybookings)): ?>
            <p class="text-muted mb-0">Você ainda não possui agendamentos nesta disciplina. Acesse a aba <strong>Agenda &amp; Agendamentos</strong> para reservar uma vaga.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Sessão</th>
                            <th>Monitor</th>
                            <th>Data / Horário</th>
                            <th>Modalidade</th>
                            <th>Presença</th>
                            <th>Acesso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mybookings as $b): ?>
                        <tr>
                            <td><?php echo s($b->slottitle); ?></td>
                            <td><?php echo s($b->monitorfirst . ' ' . $b->monitorlast); ?></td>
                            <td><?php echo userdate($b->starttime, '%d/%m/%Y %H:%M'); ?></td>
                            <td><?php echo s(ucfirst($b->modality)); ?></td>
                            <td>
                                <?php if ($b->attendance === 'present'): ?>
                                    <span class="badge badge-success bg-success text-white">Presente</span>
                                <?php elseif ($b->attendance === 'absent'): ?>
                                    <span class="badge badge-danger bg-danger text-white">Falta</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary bg-secondary text-white">Pendente</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($b->meeturl)): ?>
                                    <a href="<?php echo s($b->meeturl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">Entrar no Meet</a>
                                <?php else: ?>
                                    <span class="text-muted"><?php echo s($b->location ?: 'Presencial'); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($monitorcourses)): ?>
    <div class="local-monitoria-card">
        <h5 class="mb-3">Disciplinas em que atuo como Monitor</h5>
        <ul class="list-group list-group-flush">
            <?php foreach ($monitorcourses as $mc):
                $mcurl = new moodle_url('/local/monitoria/index.php', ['courseid' => $mc->id]);
            ?>
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <a href="<?php echo $mcurl->out(false); ?>"><?php echo format_string($mc->fullname); ?></a>
                    <span class="badge badge-info bg-info text-white"><?php echo (int)$mc->workloadhours; ?>h/sem</span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

<?php elseif ($tab === 'schedule'):
    $slots = manager::get_course_slots($course->id, $USER->id);
?>
    <?php if ($isstaff): ?>
    <div class="local-monitoria-card">
        <h5 class="mb-3">Cadastrar Novo Horário de Monitoria</h5>
        <form method="post" action="<?php echo $pageurl->out(false); ?>">
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
            <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
            <input type="hidden" name="action" value="create_slot">
            <div class="form-row row">
                <div class="col-md-4 mb-2">
                    <label class="font-weight-bold">Título / Assunto</label>
                    <input type="text" name="title" class="form-control" required placeholder="Ex.: Revisão Sprint / Dúvidas POO">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="font-weight-bold">Modalidade</label>
                    <select name="modality" class="form-control">
                        <option value="online">Online (Meet)</option>
                        <option value="presencial">Presencial</option>
                        <option value="hibrido">Híbrido</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="font-weight-bold">Data e Hora de Início</label>
                    <input type="datetime-local" name="starttime" class="form-control" required>
                </div>
                <div class="col-md-1 mb-2">
                    <label class="font-weight-bold">Min.</label>
                    <input type="number" name="duration" class="form-control" value="60" min="15" max="240">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="font-weight-bold">Vagas</label>
                    <input type="number" name="maxstudents" class="form-control" value="10" min="1" max="100">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="font-weight-bold">Sala Física (se presencial/híbrido)</label>
                    <input type="text" name="location" class="form-control" placeholder="Ex.: Lab 03 / Biblioteca">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="font-weight-bold">Link Google Meet</label>
                    <input type="url" name="meeturl" class="form-control" value="<?php echo s($defaultmeet); ?>" placeholder="https://meet.google.com/...">
                </div>
                <div class="col-md-2 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Publicar Horário</button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="local-monitoria-card">
        <h5 class="mb-3">Horários Disponíveis</h5>
        <?php if (empty($slots)): ?>
            <p class="text-muted mb-0">Nenhum horário de monitoria cadastrado para esta disciplina ainda.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Sessão</th>
                            <th>Monitor</th>
                            <th>Início</th>
                            <th>Modalidade / Local</th>
                            <th>Vagas</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td><strong><?php echo s($slot->title); ?></strong></td>
                            <td><?php echo s($slot->firstname . ' ' . $slot->lastname); ?></td>
                            <td><?php echo userdate($slot->starttime, '%d/%m/%Y %H:%M'); ?></td>
                            <td>
                                <span class="badge badge-info bg-info text-white"><?php echo s(ucfirst($slot->modality)); ?></span>
                                <?php if (!empty($slot->location)): ?>
                                    <div class="small text-muted"><?php echo s($slot->location); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($slot->meeturl)): ?>
                                    <div><a href="<?php echo s($slot->meeturl); ?>" target="_blank" rel="noopener noreferrer" class="small">Google Meet</a></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo (int)$slot->remaining; ?> / <?php echo (int)$slot->maxstudents; ?></td>
                            <td>
                                <?php if ($slot->ismine): ?>
                                    <form method="post" action="<?php echo $pageurl->out(false); ?>" class="d-inline">
                                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                        <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                                        <input type="hidden" name="action" value="cancel_booking">
                                        <input type="hidden" name="slotid" value="<?php echo (int)$slot->id; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancelar Vaga</button>
                                    </form>
                                <?php elseif ($slot->isfull): ?>
                                    <span class="badge badge-secondary bg-secondary text-white">Lotado</span>
                                <?php else: ?>
                                    <form method="post" action="<?php echo $pageurl->out(false); ?>" class="d-inline">
                                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                        <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                                        <input type="hidden" name="action" value="book_slot">
                                        <input type="hidden" name="slotid" value="<?php echo (int)$slot->id; ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">Agendar Vaga</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($isstaff): ?>
                                    <form method="post" action="<?php echo $pageurl->out(false); ?>" class="d-inline ml-1">
                                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                        <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                                        <input type="hidden" name="action" value="cancel_slot">
                                        <input type="hidden" name="slotid" value="<?php echo (int)$slot->id; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Encerrar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'doubts'):
    $tickets = manager::get_course_tickets($course->id, $USER->id);
?>
    <div class="local-monitoria-card">
        <h5 class="mb-3">Enviar Nova Dúvida</h5>
        <form method="post" action="<?php echo $pageurl->out(false); ?>">
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
            <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
            <input type="hidden" name="action" value="create_ticket">
            <div class="form-row row">
                <div class="col-md-8 mb-2">
                    <label class="font-weight-bold">Assunto da Dúvida</label>
                    <input type="text" name="subject" class="form-control" required placeholder="Ex.: Dúvida sobre diagrama de classes / cálculo">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="font-weight-bold">Prioridade</label>
                    <select name="priority" class="form-control">
                        <option value="low">Baixa</option>
                        <option value="medium" selected>Média</option>
                        <option value="high">Alta</option>
                    </select>
                </div>
                <div class="col-12 mb-2">
                    <label class="font-weight-bold">Descrição Detalhada</label>
                    <textarea name="description" class="form-control" rows="3" required placeholder="Descreva sua dúvida ou cole o trecho do exercício..."></textarea>
                </div>
                <div class="col-md-8 mb-2 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="isanonymous" value="1" id="isanonymousCheck">
                        <label class="form-check-label" for="isanonymousCheck">
                            Enviar como <strong>Anônimo</strong> (seu nome fica oculto para monitores e colegas)
                        </label>
                    </div>
                </div>
                <div class="col-md-4 mb-2 text-right">
                    <button type="submit" class="btn btn-primary w-100">Publicar Dúvida</button>
                </div>
            </div>
        </form>
    </div>

    <?php if (empty($tickets)): ?>
        <div class="local-monitoria-card">
            <p class="text-muted mb-0">Nenhuma dúvida registrada nesta disciplina ainda.</p>
        </div>
    <?php else: ?>
        <?php foreach ($tickets as $t): ?>
        <div class="local-monitoria-card">
            <div class="d-flex justify-content-between align-items-start flex-wrap">
                <div>
                    <h6 class="mb-1">
                        #<?php echo (int)$t->id; ?> — <?php echo s($t->subject); ?>
                    </h6>
                    <div class="small text-muted">
                        Por: <strong><?php echo s($t->displayauthor); ?></strong> &bull;
                        <?php echo userdate($t->timecreated, '%d/%m/%Y %H:%M'); ?>
                    </div>
                </div>
                <div>
                    <?php if ($t->status === 'escalated'): ?>
                        <span class="badge badge-warning bg-warning text-dark">Escalada ao Professor</span>
                    <?php elseif ($t->status === 'answered'): ?>
                        <span class="badge badge-info bg-info text-white">Respondida</span>
                    <?php elseif ($t->status === 'resolved'): ?>
                        <span class="badge badge-success bg-success text-white">Resolvida</span>
                    <?php else: ?>
                        <span class="badge badge-secondary bg-secondary text-white">Aberta</span>
                    <?php endif; ?>
                </div>
            </div>

            <p class="mt-2 mb-2"><?php echo nl2br(s($t->description)); ?></p>

            <?php if (!empty($t->messages)): ?>
            <div class="local-monitoria-ticket-msgs">
                <?php foreach ($t->messages as $m): ?>
                    <div class="mb-2">
                        <strong><?php echo s($m->displayauthor); ?></strong>
                        <span class="badge badge-light border"><?php echo get_string('role_' . $m->authorrole, 'local_monitoria'); ?></span>
                        <span class="text-muted small"><?php echo userdate($m->timecreated, '%d/%m %H:%M'); ?></span>
                        <div><?php echo nl2br(s($m->message)); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($isstaff): ?>
            <div class="mt-2">
                <form method="post" action="<?php echo $pageurl->out(false); ?>" class="mb-2">
                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                    <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                    <input type="hidden" name="action" value="reply_ticket">
                    <input type="hidden" name="ticketid" value="<?php echo (int)$t->id; ?>">
                    <div class="input-group">
                        <input type="text" name="message" class="form-control" required placeholder="Escreva uma resposta ou orientação...">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-outline-primary">Responder</button>
                        </div>
                    </div>
                </form>

                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($ismonitor && $t->status !== 'escalated' && $t->status !== 'resolved'): ?>
                    <form method="post" action="<?php echo $pageurl->out(false); ?>" class="mr-2">
                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                        <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                        <input type="hidden" name="action" value="escalate_ticket">
                        <input type="hidden" name="ticketid" value="<?php echo (int)$t->id; ?>">
                        <button type="submit" class="btn btn-sm btn-warning">Pedir Apoio ao Professor (Escalar)</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($t->status !== 'resolved'): ?>
                    <form method="post" action="<?php echo $pageurl->out(false); ?>">
                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                        <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                        <input type="hidden" name="action" value="resolve_ticket">
                        <input type="hidden" name="ticketid" value="<?php echo (int)$t->id; ?>">
                        <button type="submit" class="btn btn-sm btn-success">Marcar como Resolvida</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

<?php elseif ($tab === 'attendance' && $isstaff):
    $bookings = manager::get_course_bookings($course->id);
?>
    <div class="local-monitoria-card">
        <h5 class="mb-3">Lista de Agendamentos e Chamada (Presença / Falta)</h5>
        <?php if (empty($bookings)): ?>
            <p class="text-muted mb-0">Nenhum aluno agendado até o momento.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Sessão</th>
                            <th>Data</th>
                            <th>Status Atual</th>
                            <th>Registrar Chamada</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $bk): ?>
                        <tr>
                            <td><?php echo s($bk->firstname . ' ' . $bk->lastname); ?></td>
                            <td><?php echo s($bk->slottitle); ?></td>
                            <td><?php echo userdate($bk->starttime, '%d/%m/%Y %H:%M'); ?></td>
                            <td>
                                <?php if ($bk->attendance === 'present'): ?>
                                    <span class="badge badge-success bg-success text-white">Presente</span>
                                <?php elseif ($bk->attendance === 'absent'): ?>
                                    <span class="badge badge-danger bg-danger text-white">Falta</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary bg-secondary text-white">Pendente</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="<?php echo $pageurl->out(false); ?>" class="d-inline">
                                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                    <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                                    <input type="hidden" name="action" value="mark_attendance">
                                    <input type="hidden" name="bookingid" value="<?php echo (int)$bk->id; ?>">
                                    <input type="hidden" name="attendance" value="present">
                                    <button type="submit" class="btn btn-sm btn-success">Presente</button>
                                </form>
                                <form method="post" action="<?php echo $pageurl->out(false); ?>" class="d-inline ml-1">
                                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                    <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                                    <input type="hidden" name="action" value="mark_attendance">
                                    <input type="hidden" name="bookingid" value="<?php echo (int)$bk->id; ?>">
                                    <input type="hidden" name="attendance" value="absent">
                                    <button type="submit" class="btn btn-sm btn-danger">Falta</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'monitors' && $isteacher):
    $monitors = manager::get_course_monitors($course->id);
    $candidates = manager::get_candidate_students($course->id);
?>
    <div class="local-monitoria-card">
        <h5 class="mb-3">Designar Aluno como Monitor Oficial</h5>
        <form method="post" action="<?php echo $pageurl->out(false); ?>">
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
            <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
            <input type="hidden" name="action" value="assign_monitor">
            <div class="form-row row">
                <div class="col-md-6 mb-2">
                    <label class="font-weight-bold">Estudante Matriculado</label>
                    <select name="userid" class="form-control" required>
                        <option value="">-- Selecione um participante --</option>
                        <?php foreach ($candidates as $cand): ?>
                            <option value="<?php echo (int)$cand->id; ?>">
                                <?php echo s(fullname($cand) . ' (' . $cand->email . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="font-weight-bold">Carga Horária Semanal (h)</label>
                    <input type="number" name="workloadhours" class="form-control" value="4" min="1" max="40">
                </div>
                <div class="col-md-3 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Adicionar Monitor</button>
                </div>
            </div>
        </form>
    </div>

    <div class="local-monitoria-card">
        <h5 class="mb-3">Monitores da Disciplina</h5>
        <?php if (empty($monitors)): ?>
            <p class="text-muted mb-0">Nenhum monitor vinculado a esta disciplina ainda.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Monitor</th>
                            <th>E-mail</th>
                            <th>Carga Horária</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monitors as $m): ?>
                        <tr>
                            <td><?php echo s($m->firstname . ' ' . $m->lastname); ?></td>
                            <td><?php echo s($m->email); ?></td>
                            <td><?php echo (int)$m->workloadhours; ?>h/sem</td>
                            <td>
                                <?php if ($m->active): ?>
                                    <span class="badge badge-success bg-success text-white">Ativo</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary bg-secondary text-white">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="<?php echo $pageurl->out(false); ?>">
                                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                    <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
                                    <input type="hidden" name="action" value="toggle_monitor">
                                    <input type="hidden" name="monitorid" value="<?php echo (int)$m->id; ?>">
                                    <input type="hidden" name="active" value="<?php echo $m->active ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <?php echo $m->active ? 'Desativar' : 'Reativar'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($tab === 'faq'):
    $faqs = manager::get_course_faqs($course->id);
?>
    <?php if ($isstaff): ?>
    <div class="local-monitoria-card">
        <h5 class="mb-3">Adicionar Dúvida Frequente (FAQ) ou Aviso</h5>
        <form method="post" action="<?php echo $pageurl->out(false); ?>">
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
            <input type="hidden" name="fbtoken" value="<?php echo s($fbtoken); ?>">
            <input type="hidden" name="action" value="create_faq">
            <div class="mb-2">
                <label class="font-weight-bold">Pergunta / Título do Aviso</label>
                <input type="text" name="question" class="form-control" required>
            </div>
            <div class="mb-2">
                <label class="font-weight-bold">Resposta / Orientação</label>
                <textarea name="answer" class="form-control" rows="2" required></textarea>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="pinned" value="1" id="faqPinned">
                    <label class="form-check-label" for="faqPinned">Fixar no topo</label>
                </div>
                <button type="submit" class="btn btn-primary">Publicar FAQ</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="local-monitoria-card">
        <h5 class="mb-3">Perguntas Frequentes &amp; Avisos</h5>
        <?php if (empty($faqs)): ?>
            <p class="text-muted mb-0">Nenhum item de FAQ publicado ainda.</p>
        <?php else: ?>
            <?php foreach ($faqs as $f): ?>
                <div class="border-bottom pb-2 mb-2">
                    <h6 class="mb-1">
                        <?php if ($f->pinned): ?>
                            <span class="badge badge-info bg-info text-white mr-1">Fixado</span>
                        <?php endif; ?>
                        <?php echo s($f->question); ?>
                    </h6>
                    <p class="mb-0 text-muted"><?php echo nl2br(s($f->answer)); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

    <div class="local-monitoria-footer-sig">
        Desenvolvido com excelência por NextCodeGen &lt;/&gt;
    </div>
</div>
<?php
echo $OUTPUT->footer();
