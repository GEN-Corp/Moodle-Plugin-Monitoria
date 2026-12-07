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
 * English language strings for local_monitoria.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Monitoria Online (GEN Corp)';
$string['navtitle'] = 'Monitoria';
$string['privacy:metadata'] = 'The Monitoria Online plugin stores monitoring slots, bookings, attendance, and doubt tickets within Moodle.';

// Capabilities.
$string['monitoria:view'] = 'View Monitoria in a course';
$string['monitoria:book'] = 'Book monitoring sessions';
$string['monitoria:ask'] = 'Post doubts and questions';
$string['monitoria:monitor'] = 'Act as course monitor (manage slots, attendance, reply to doubts)';
$string['monitoria:manage'] = 'Manage course monitors, slots, and escalated doubts';

// Settings.
$string['settings_firebase_heading'] = 'Firebase Security & Realtime Sync';
$string['settings_firebase_desc'] = 'Connect Firebase for dual-layer session verification and real-time synchronization across Monitoria tabs. Leave disabled to run purely on Moodle local database.';
$string['settings_firebase_enabled'] = 'Enable Firebase Integration';
$string['settings_firebase_enabled_desc'] = 'Activate Firebase verification digest and real-time event sync.';
$string['settings_firebase_require_verification'] = 'Require Firebase Verification Token';
$string['settings_firebase_require_verification_desc'] = 'Validate HMAC-SHA256 session verification token on Monitoria actions when Firebase is enabled.';
$string['settings_firebase_project_id'] = 'Firebase Project ID';
$string['settings_firebase_project_id_desc'] = 'Your Firebase project ID (e.g. gen-corp-monitoria).';
$string['settings_firebase_api_key'] = 'Firebase Web API Key';
$string['settings_firebase_api_key_desc'] = 'Firebase Web API Key from Project Settings.';
$string['settings_firebase_auth_domain'] = 'Firebase Auth Domain';
$string['settings_firebase_auth_domain_desc'] = 'e.g. gen-corp-monitoria.firebaseapp.com';
$string['settings_firebase_database_url'] = 'Firebase Realtime Database URL';
$string['settings_firebase_database_url_desc'] = 'e.g. https://gen-corp-monitoria-default-rtdb.firebaseio.com';
$string['settings_meet_heading'] = 'Google Meet Integration';
$string['settings_meet_desc'] = 'Default settings for remote/hybrid monitoring sessions.';
$string['settings_default_meet_url'] = 'Default Google Meet URL';
$string['settings_default_meet_url_desc'] = 'Fallback link used when creating online monitoring slots.';

// UI & Roles.
$string['role_teacher'] = 'Professor';
$string['role_monitor'] = 'Monitor';
$string['role_student'] = 'Estudante';
$string['firebase_connected'] = 'Firebase Conectado';
$string['firebase_local_mode'] = 'Modo Local Moodle';
$string['anonymous_student'] = 'Estudante Anônimo';
$string['anonymous_badge'] = 'Anônimo';

// Tabs.
$string['tab_overview'] = 'Visão Geral';
$string['tab_schedule'] = 'Agenda & Agendamentos';
$string['tab_doubts'] = 'Dúvidas & Fórum';
$string['tab_attendance'] = 'Chamada & Presença';
$string['tab_monitors'] = 'Gerenciar Monitores';
$string['tab_faq'] = 'FAQ & Avisos';

// Messages & Errors.
$string['error_slot_unavailable'] = 'This monitoring slot is no longer available.';
$string['error_already_booked'] = 'You are already booked in this monitoring slot.';
$string['error_slot_full'] = 'This monitoring slot is already full.';
$string['error_firebase_token'] = 'Security verification failed. Please reload the page.';
$string['msg_booking_confirmed'] = 'Booking confirmed successfully!';
$string['msg_booking_cancelled'] = 'Booking cancelled.';
$string['msg_slot_created'] = 'Monitoring slot created successfully.';
$string['msg_slot_cancelled'] = 'Monitoring slot cancelled.';
$string['msg_monitor_assigned'] = 'Monitor assigned successfully.';
$string['msg_monitor_updated'] = 'Monitor status updated.';
$string['msg_attendance_saved'] = 'Attendance updated.';
$string['msg_ticket_created'] = 'Doubt submitted successfully.';
$string['msg_ticket_replied'] = 'Reply posted.';
$string['msg_ticket_escalated'] = 'Doubt escalated to the course Professor.';
$string['msg_ticket_resolved'] = 'Doubt marked as resolved.';
$string['msg_faq_created'] = 'FAQ item added.';

// Notifications.
$string['notify_booking_subject'] = 'Agendamento confirmado: {$a}';
$string['notify_booking_body'] = 'Sua vaga na monitoria "{$a->title}" em {$a->date} foi confirmada.';
$string['notify_reply_subject'] = 'Nova resposta na dúvida: {$a}';
$string['notify_escalated_subject'] = 'Dúvida escalada pelo monitor: {$a}';
$string['notify_escalated_body'] = 'Um monitor solicitou apoio docente na seguinte dúvida: {$a}';
$string['messageprovider:booking_confirmation'] = 'Monitoring booking confirmation';
$string['messageprovider:ticket_reply'] = 'Doubt ticket reply notification';
$string['messageprovider:ticket_escalated'] = 'Doubt escalated to professor';
