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
 * Portuguese (Brazil) language strings for local_monitoria.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Monitoria Online (GEN Corp)';
$string['navtitle'] = 'Monitoria';
$string['privacy:metadata'] = 'O plugin Monitoria Online armazena horários, agendamentos, presenças e dúvidas no banco de dados do Moodle.';

// Capabilities.
$string['monitoria:view'] = 'Visualizar a aba de Monitoria na disciplina';
$string['monitoria:book'] = 'Agendar sessões de monitoria';
$string['monitoria:ask'] = 'Enviar dúvidas no fórum de monitoria';
$string['monitoria:monitor'] = 'Atuar como monitor (criar horários, registrar presença, responder dúvidas)';
$string['monitoria:manage'] = 'Gerenciar monitores, horários e dúvidas escaladas';

// Settings.
$string['settings_firebase_heading'] = 'Segurança e Sincronização em Tempo Real (Firebase)';
$string['settings_firebase_desc'] = 'Conecte um projeto Firebase para verificação de sessão em duas camadas e sincronização em tempo real. Caso desativado, o plugin opera 100% no banco nativo do Moodle.';
$string['settings_firebase_enabled'] = 'Ativar Integração Firebase';
$string['settings_firebase_enabled_desc'] = 'Ativa o token de verificação e o envio de eventos em tempo real.';
$string['settings_firebase_require_verification'] = 'Exigir Token de Verificação Firebase';
$string['settings_firebase_require_verification_desc'] = 'Valida o token HMAC-SHA256 nas ações da Monitoria quando o Firebase estiver ativo.';
$string['settings_firebase_project_id'] = 'Firebase Project ID';
$string['settings_firebase_project_id_desc'] = 'ID do projeto Firebase (ex.: gen-corp-monitoria).';
$string['settings_firebase_api_key'] = 'Firebase Web API Key';
$string['settings_firebase_api_key_desc'] = 'Chave Web API do projeto no Firebase.';
$string['settings_firebase_auth_domain'] = 'Firebase Auth Domain';
$string['settings_firebase_auth_domain_desc'] = 'Ex.: gen-corp-monitoria.firebaseapp.com';
$string['settings_firebase_database_url'] = 'Firebase Realtime Database URL';
$string['settings_firebase_database_url_desc'] = 'Ex.: https://gen-corp-monitoria-default-rtdb.firebaseio.com';
$string['settings_meet_heading'] = 'Integração Google Meet';
$string['settings_meet_desc'] = 'Configurações padrão para atendimentos remotos e híbridos.';
$string['settings_default_meet_url'] = 'Link padrão do Google Meet';
$string['settings_default_meet_url_desc'] = 'Link sugerido ao criar um horário online.';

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
$string['error_slot_unavailable'] = 'Este horário de monitoria não está mais disponível.';
$string['error_already_booked'] = 'Você já possui agendamento neste horário.';
$string['error_slot_full'] = 'Este horário de monitoria já atingiu a capacidade máxima.';
$string['error_firebase_token'] = 'Falha na verificação de segurança. Recarregue a página.';
$string['msg_booking_confirmed'] = 'Agendamento confirmado com sucesso!';
$string['msg_booking_cancelled'] = 'Agendamento cancelado.';
$string['msg_slot_created'] = 'Horário de monitoria criado com sucesso.';
$string['msg_slot_cancelled'] = 'Horário de monitoria cancelado.';
$string['msg_monitor_assigned'] = 'Monitor vinculado à disciplina com sucesso.';
$string['msg_monitor_updated'] = 'Status do monitor atualizado.';
$string['msg_attendance_saved'] = 'Presença registrada com sucesso.';
$string['msg_ticket_created'] = 'Dúvida enviada com sucesso.';
$string['msg_ticket_replied'] = 'Resposta publicada.';
$string['msg_ticket_escalated'] = 'Dúvida escalada para o Professor da disciplina.';
$string['msg_ticket_resolved'] = 'Dúvida marcada como resolvida.';
$string['msg_faq_created'] = 'Item de FAQ adicionado.';

// Notifications.
$string['notify_booking_subject'] = 'Agendamento confirmado: {$a}';
$string['notify_booking_body'] = 'Sua vaga na monitoria "{$a->title}" em {$a->date} foi confirmada.';
$string['notify_reply_subject'] = 'Nova resposta na dúvida: {$a}';
$string['notify_escalated_subject'] = 'Dúvida escalada pelo monitor: {$a}';
$string['notify_escalated_body'] = 'Um monitor solicitou apoio docente na seguinte dúvida: {$a}';
$string['messageprovider:booking_confirmation'] = 'Confirmação de agendamento de monitoria';
$string['messageprovider:ticket_reply'] = 'Notificação de resposta em dúvida';
$string['messageprovider:ticket_escalated'] = 'Dúvida escalada ao professor';
