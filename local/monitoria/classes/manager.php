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
 * Core business logic and data manager for local_monitoria.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_monitoria;

defined('MOODLE_INTERNAL') || die();

class manager {
    public const ROLE_TEACHER = 'teacher';
    public const ROLE_MONITOR = 'monitor';
    public const ROLE_STUDENT = 'student';

    /**
     * Resolves the effective Monitoria role for a user in a course.
     *
     * @param int $courseid
     * @param int $userid
     * @return string
     */
    public static function get_user_role(int $courseid, int $userid): string {
        global $DB;
        $context = \context_course::instance($courseid);

        if (has_capability('local/monitoria:manage', $context, $userid)) {
            return self::ROLE_TEACHER;
        }

        $ismonitor = $DB->record_exists('local_monitoria_monitors', [
            'courseid' => $courseid,
            'userid' => $userid,
            'active' => 1,
        ]);
        if ($ismonitor || has_capability('local/monitoria:monitor', $context, $userid)) {
            return self::ROLE_MONITOR;
        }

        return self::ROLE_STUDENT;
    }

    /**
     * Assigns or reactivates a student as a Monitor for a course.
     *
     * @param int $courseid
     * @param int $userid
     * @param int $workloadhours
     * @param int $assignedby
     * @return int Monitor record ID
     */
    public static function assign_monitor(int $courseid, int $userid, int $workloadhours, int $assignedby): int {
        global $DB;
        $now = time();
        $existing = $DB->get_record('local_monitoria_monitors', [
            'courseid' => $courseid,
            'userid' => $userid,
        ]);

        if ($existing) {
            $existing->workloadhours = max(1, $workloadhours);
            $existing->active = 1;
            $existing->assignedby = $assignedby;
            $existing->timemodified = $now;
            $DB->update_record('local_monitoria_monitors', $existing);
            return (int)$existing->id;
        }

        $record = (object)[
            'courseid' => $courseid,
            'userid' => $userid,
            'workloadhours' => max(1, $workloadhours),
            'active' => 1,
            'assignedby' => $assignedby,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        return (int)$DB->insert_record('local_monitoria_monitors', $record);
    }

    /**
     * Activates or deactivates a monitor assignment.
     *
     * @param int $courseid
     * @param int $monitorrecordid
     * @param int $active
     * @return void
     */
    public static function set_monitor_active(int $courseid, int $monitorrecordid, int $active): void {
        global $DB;
        $record = $DB->get_record('local_monitoria_monitors', [
            'id' => $monitorrecordid,
            'courseid' => $courseid,
        ], '*', MUST_EXIST);
        $record->active = $active ? 1 : 0;
        $record->timemodified = time();
        $DB->update_record('local_monitoria_monitors', $record);
    }

    /**
     * Returns all monitors for a course with user details.
     *
     * @param int $courseid
     * @return array
     */
    public static function get_course_monitors(int $courseid): array {
        global $DB;
        $sql = "SELECT m.*, u.firstname, u.lastname, u.email
                  FROM {local_monitoria_monitors} m
                  JOIN {user} u ON u.id = m.userid
                 WHERE m.courseid = :courseid
              ORDER BY m.active DESC, u.firstname ASC, u.lastname ASC";
        return array_values($DB->get_records_sql($sql, ['courseid' => $courseid]));
    }

    /**
     * Returns all courses where a user is an active monitor (SCRUM-46).
     *
     * @param int $userid
     * @return array
     */
    public static function get_monitor_courses(int $userid): array {
        global $DB;
        $sql = "SELECT c.id, c.fullname, c.shortname, m.workloadhours
                  FROM {local_monitoria_monitors} m
                  JOIN {course} c ON c.id = m.courseid
                 WHERE m.userid = :userid AND m.active = 1
              ORDER BY c.fullname ASC";
        return array_values($DB->get_records_sql($sql, ['userid' => $userid]));
    }

    /**
     * Returns enrolled users in a course eligible to be assigned as monitors.
     *
     * @param int $courseid
     * @return array
     */
    public static function get_candidate_students(int $courseid): array {
        $context = \context_course::instance($courseid);
        $users = get_enrolled_users($context, 'local/monitoria:view', 0, 'u.id, u.firstname, u.lastname, u.email');
        return array_values($users);
    }

    /**
     * Creates a monitoring slot.
     *
     * @param int $courseid
     * @param int $monitorid
     * @param string $title
     * @param string $modality
     * @param string $location
     * @param string $meeturl
     * @param int $starttime
     * @param int $endtime
     * @param int $maxstudents
     * @return int
     */
    public static function create_slot(
        int $courseid,
        int $monitorid,
        string $title,
        string $modality,
        string $location,
        string $meeturl,
        int $starttime,
        int $endtime,
        int $maxstudents
    ): int {
        global $DB;
        $allowed = ['presencial', 'online', 'hibrido'];
        if (!in_array($modality, $allowed, true)) {
            $modality = 'online';
        }
        if ($endtime <= $starttime) {
            $endtime = $starttime + 3600;
        }
        $now = time();
        $slot = (object)[
            'courseid' => $courseid,
            'monitorid' => $monitorid,
            'title' => trim($title),
            'modality' => $modality,
            'location' => trim($location),
            'meeturl' => trim($meeturl),
            'starttime' => $starttime,
            'endtime' => $endtime,
            'maxstudents' => max(1, $maxstudents),
            'status' => 'open',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $id = (int)$DB->insert_record('local_monitoria_slots', $slot);
        firebase_bridge::sync_event($courseid, 'slots', ['action' => 'created', 'slotid' => $id]);
        return $id;
    }

    /**
     * Cancels a monitoring slot.
     *
     * @param int $courseid
     * @param int $slotid
     * @return void
     */
    public static function cancel_slot(int $courseid, int $slotid): void {
        global $DB;
        $slot = $DB->get_record('local_monitoria_slots', ['id' => $slotid, 'courseid' => $courseid], '*', MUST_EXIST);
        $slot->status = 'cancelled';
        $slot->timemodified = time();
        $DB->update_record('local_monitoria_slots', $slot);
        firebase_bridge::sync_event($courseid, 'slots', ['action' => 'cancelled', 'slotid' => $slotid]);
    }

    /**
     * Lists course slots with monitor names, active booking counts, and current user's booking status.
     *
     * @param int $courseid
     * @param int $userid
     * @return array
     */
    public static function get_course_slots(int $courseid, int $userid): array {
        global $DB;
        $sql = "SELECT s.*, u.firstname, u.lastname,
                       (SELECT COUNT(1)
                          FROM {local_monitoria_bookings} b
                         WHERE b.slotid = s.id AND b.status = 'booked') AS bookedcount,
                       (SELECT b2.status
                          FROM {local_monitoria_bookings} b2
                         WHERE b2.slotid = s.id AND b2.userid = :userid) AS mybookingstatus
                  FROM {local_monitoria_slots} s
                  JOIN {user} u ON u.id = s.monitorid
                 WHERE s.courseid = :courseid AND s.status <> 'cancelled'
              ORDER BY s.starttime ASC";
        $records = $DB->get_records_sql($sql, ['courseid' => $courseid, 'userid' => $userid]);
        foreach ($records as $r) {
            $r->bookedcount = (int)$r->bookedcount;
            $r->remaining = max(0, (int)$r->maxstudents - $r->bookedcount);
            $r->isfull = $r->remaining === 0;
            $r->ismine = ($r->mybookingstatus === 'booked');
        }
        return array_values($records);
    }

    /**
     * Books a seat in a monitoring slot with capacity check.
     *
     * @param int $courseid
     * @param int $slotid
     * @param int $userid
     * @return array [bool $success, string $message]
     */
    public static function book_slot(int $courseid, int $slotid, int $userid): array {
        global $DB;
        $slot = $DB->get_record('local_monitoria_slots', ['id' => $slotid, 'courseid' => $courseid]);
        if (!$slot || $slot->status !== 'open') {
            return [false, get_string('error_slot_unavailable', 'local_monitoria')];
        }

        $existing = $DB->get_record('local_monitoria_bookings', [
            'slotid' => $slotid,
            'userid' => $userid,
        ]);
        if ($existing && $existing->status === 'booked') {
            return [false, get_string('error_already_booked', 'local_monitoria')];
        }

        $bookedcount = $DB->count_records('local_monitoria_bookings', [
            'slotid' => $slotid,
            'status' => 'booked',
        ]);
        if ($bookedcount >= (int)$slot->maxstudents) {
            return [false, get_string('error_slot_full', 'local_monitoria')];
        }

        $now = time();
        if ($existing) {
            $existing->status = 'booked';
            $existing->attendance = 'pending';
            $existing->timemodified = $now;
            $DB->update_record('local_monitoria_bookings', $existing);
        } else {
            $booking = (object)[
                'slotid' => $slotid,
                'courseid' => $courseid,
                'userid' => $userid,
                'status' => 'booked',
                'attendance' => 'pending',
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $DB->insert_record('local_monitoria_bookings', $booking);
        }

        self::send_notification(
            $userid,
            'booking_confirmation',
            get_string('notify_booking_subject', 'local_monitoria', $slot->title),
            get_string('notify_booking_body', 'local_monitoria', [
                'title' => $slot->title,
                'date' => userdate($slot->starttime),
            ])
        );
        firebase_bridge::sync_event($courseid, 'bookings', ['action' => 'booked', 'slotid' => $slotid, 'userid' => $userid]);

        return [true, get_string('msg_booking_confirmed', 'local_monitoria')];
    }

    /**
     * Cancels a student's booking.
     *
     * @param int $courseid
     * @param int $slotid
     * @param int $userid
     * @return void
     */
    public static function cancel_booking(int $courseid, int $slotid, int $userid): void {
        global $DB;
        $booking = $DB->get_record('local_monitoria_bookings', [
            'slotid' => $slotid,
            'courseid' => $courseid,
            'userid' => $userid,
        ]);
        if ($booking) {
            $booking->status = 'cancelled';
            $booking->timemodified = time();
            $DB->update_record('local_monitoria_bookings', $booking);
            firebase_bridge::sync_event($courseid, 'bookings', ['action' => 'cancelled', 'slotid' => $slotid]);
        }
    }

    /**
     * Marks attendance (present / absent / pending) for a student booking.
     *
     * @param int $courseid
     * @param int $bookingid
     * @param string $attendance
     * @param int $markedby
     * @param string $notes
     * @return void
     */
    public static function mark_attendance(
        int $courseid,
        int $bookingid,
        string $attendance,
        int $markedby,
        string $notes = ''
    ): void {
        global $DB;
        $allowed = ['pending', 'present', 'absent'];
        if (!in_array($attendance, $allowed, true)) {
            $attendance = 'pending';
        }
        $booking = $DB->get_record('local_monitoria_bookings', [
            'id' => $bookingid,
            'courseid' => $courseid,
        ], '*', MUST_EXIST);

        $booking->attendance = $attendance;
        $booking->markedby = $markedby;
        if ($notes !== '') {
            $booking->notes = trim($notes);
        }
        $booking->timemodified = time();
        $DB->update_record('local_monitoria_bookings', $booking);
        firebase_bridge::sync_event($courseid, 'bookings', ['action' => 'attendance', 'bookingid' => $bookingid, 'attendance' => $attendance]);
    }

    /**
     * Returns all active bookings for a course (for Monitor/Teacher attendance sheet).
     *
     * @param int $courseid
     * @return array
     */
    public static function get_course_bookings(int $courseid): array {
        global $DB;
        $sql = "SELECT b.*, s.title AS slottitle, s.starttime, s.modality, s.meeturl,
                       u.firstname, u.lastname, u.email
                  FROM {local_monitoria_bookings} b
                  JOIN {local_monitoria_slots} s ON s.id = b.slotid
                  JOIN {user} u ON u.id = b.userid
                 WHERE b.courseid = :courseid AND b.status = 'booked'
              ORDER BY s.starttime DESC, u.firstname ASC";
        return array_values($DB->get_records_sql($sql, ['courseid' => $courseid]));
    }

    /**
     * Returns bookings belonging to a specific student.
     *
     * @param int $courseid
     * @param int $userid
     * @return array
     */
    public static function get_user_bookings(int $courseid, int $userid): array {
        global $DB;
        $sql = "SELECT b.*, s.title AS slottitle, s.starttime, s.endtime, s.modality, s.location, s.meeturl,
                       m.firstname AS monitorfirst, m.lastname AS monitorlast
                  FROM {local_monitoria_bookings} b
                  JOIN {local_monitoria_slots} s ON s.id = b.slotid
                  JOIN {user} m ON m.id = s.monitorid
                 WHERE b.courseid = :courseid AND b.userid = :userid AND b.status = 'booked'
              ORDER BY s.starttime DESC";
        return array_values($DB->get_records_sql($sql, ['courseid' => $courseid, 'userid' => $userid]));
    }

    /**
     * Creates a doubt ticket (supports anonymous mode).
     *
     * @param int $courseid
     * @param int $userid
     * @param string $subject
     * @param string $description
     * @param bool $isanonymous
     * @param string $priority
     * @return int
     */
    public static function create_ticket(
        int $courseid,
        int $userid,
        string $subject,
        string $description,
        bool $isanonymous = false,
        string $priority = 'medium'
    ): int {
        global $DB;
        $allowed = ['low', 'medium', 'high'];
        if (!in_array($priority, $allowed, true)) {
            $priority = 'medium';
        }
        $now = time();
        $ticket = (object)[
            'courseid' => $courseid,
            'userid' => $userid,
            'subject' => trim($subject),
            'description' => trim($description),
            'isanonymous' => $isanonymous ? 1 : 0,
            'status' => 'open',
            'priority' => $priority,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $id = (int)$DB->insert_record('local_monitoria_tickets', $ticket);
        firebase_bridge::sync_event($courseid, 'tickets', ['action' => 'created', 'ticketid' => $id]);
        return $id;
    }

    /**
     * Adds a reply to a doubt ticket.
     *
     * @param int $courseid
     * @param int $ticketid
     * @param int $userid
     * @param string $message
     * @param string $role
     * @return void
     */
    public static function reply_ticket(int $courseid, int $ticketid, int $userid, string $message, string $role): void {
        global $DB;
        $ticket = $DB->get_record('local_monitoria_tickets', ['id' => $ticketid, 'courseid' => $courseid], '*', MUST_EXIST);
        $now = time();

        $msg = (object)[
            'ticketid' => $ticketid,
            'userid' => $userid,
            'message' => trim($message),
            'authorrole' => $role,
            'timecreated' => $now,
        ];
        $DB->insert_record('local_monitoria_ticket_msgs', $msg);

        if ($role === self::ROLE_TEACHER || $role === self::ROLE_MONITOR) {
            if ($ticket->status !== 'resolved') {
                $ticket->status = 'answered';
            }
            if ((int)$ticket->userid !== $userid) {
                self::send_notification(
                    (int)$ticket->userid,
                    'ticket_reply',
                    get_string('notify_reply_subject', 'local_monitoria', $ticket->subject),
                    trim($message)
                );
            }
        }
        $ticket->timemodified = $now;
        $DB->update_record('local_monitoria_tickets', $ticket);
        firebase_bridge::sync_event($courseid, 'tickets', ['action' => 'replied', 'ticketid' => $ticketid]);
    }

    /**
     * Escalates a complex doubt ticket to the course Professor(s) (SCRUM-38).
     *
     * @param int $courseid
     * @param int $ticketid
     * @param int $monitoruserid
     * @return void
     */
    public static function escalate_ticket(int $courseid, int $ticketid, int $monitoruserid): void {
        global $DB;
        $ticket = $DB->get_record('local_monitoria_tickets', ['id' => $ticketid, 'courseid' => $courseid], '*', MUST_EXIST);
        $now = time();
        $ticket->status = 'escalated';
        $ticket->escalatedby = $monitoruserid;
        $ticket->escalatedat = $now;
        $ticket->timemodified = $now;
        $DB->update_record('local_monitoria_tickets', $ticket);

        $context = \context_course::instance($courseid);
        $teachers = get_enrolled_users($context, 'local/monitoria:manage', 0, 'u.id');
        foreach ($teachers as $teacher) {
            self::send_notification(
                (int)$teacher->id,
                'ticket_escalated',
                get_string('notify_escalated_subject', 'local_monitoria', $ticket->subject),
                get_string('notify_escalated_body', 'local_monitoria', $ticket->description)
            );
        }
        firebase_bridge::sync_event($courseid, 'tickets', ['action' => 'escalated', 'ticketid' => $ticketid]);
    }

    /**
     * Marks a doubt ticket as resolved.
     *
     * @param int $courseid
     * @param int $ticketid
     * @return void
     */
    public static function resolve_ticket(int $courseid, int $ticketid): void {
        global $DB;
        $ticket = $DB->get_record('local_monitoria_tickets', ['id' => $ticketid, 'courseid' => $courseid], '*', MUST_EXIST);
        $ticket->status = 'resolved';
        $ticket->timemodified = time();
        $DB->update_record('local_monitoria_tickets', $ticket);
        firebase_bridge::sync_event($courseid, 'tickets', ['action' => 'resolved', 'ticketid' => $ticketid]);
    }

    /**
     * Returns all tickets for a course along with replies, masking anonymous authors.
     *
     * @param int $courseid
     * @param int $viewerid
     * @return array
     */
    public static function get_course_tickets(int $courseid, int $viewerid): array {
        global $DB;
        $sql = "SELECT t.*, u.firstname, u.lastname
                  FROM {local_monitoria_tickets} t
                  JOIN {user} u ON u.id = t.userid
                 WHERE t.courseid = :courseid
              ORDER BY CASE WHEN t.status = 'escalated' THEN 0 WHEN t.status = 'open' THEN 1 ELSE 2 END,
                       t.timemodified DESC";
        $tickets = $DB->get_records_sql($sql, ['courseid' => $courseid]);

        foreach ($tickets as $t) {
            if ((int)$t->isanonymous === 1 && (int)$t->userid !== $viewerid) {
                $t->displayauthor = get_string('anonymous_student', 'local_monitoria');
            } else if ((int)$t->isanonymous === 1) {
                $t->displayauthor = fullname($t) . ' (' . get_string('anonymous_badge', 'local_monitoria') . ')';
            } else {
                $t->displayauthor = fullname($t);
            }

            $msgsql = "SELECT m.*, u.firstname, u.lastname
                         FROM {local_monitoria_ticket_msgs} m
                         JOIN {user} u ON u.id = m.userid
                        WHERE m.ticketid = :ticketid
                     ORDER BY m.timecreated ASC";
            $msgs = array_values($DB->get_records_sql($msgsql, ['ticketid' => $t->id]));
            foreach ($msgs as $m) {
                if ((int)$t->isanonymous === 1 && $m->authorrole === self::ROLE_STUDENT && (int)$m->userid !== $viewerid) {
                    $m->displayauthor = get_string('anonymous_student', 'local_monitoria');
                } else {
                    $m->displayauthor = fullname($m);
                }
            }
            $t->messages = $msgs;
        }
        return array_values($tickets);
    }

    /**
     * Creates a course FAQ or notice item.
     *
     * @param int $courseid
     * @param int $userid
     * @param string $question
     * @param string $answer
     * @param bool $pinned
     * @return int
     */
    public static function create_faq(int $courseid, int $userid, string $question, string $answer, bool $pinned = false): int {
        global $DB;
        $now = time();
        $faq = (object)[
            'courseid' => $courseid,
            'userid' => $userid,
            'question' => trim($question),
            'answer' => trim($answer),
            'pinned' => $pinned ? 1 : 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        return (int)$DB->insert_record('local_monitoria_faq', $faq);
    }

    /**
     * Returns course FAQ entries.
     *
     * @param int $courseid
     * @return array
     */
    public static function get_course_faqs(int $courseid): array {
        global $DB;
        return array_values($DB->get_records('local_monitoria_faq', ['courseid' => $courseid], 'pinned DESC, timecreated DESC'));
    }

    /**
     * Computes summary KPIs for the course dashboard.
     *
     * @param int $courseid
     * @param int $userid
     * @return array
     */
    public static function get_dashboard_stats(int $courseid, int $userid): array {
        global $DB;
        $openslots = $DB->count_records('local_monitoria_slots', ['courseid' => $courseid, 'status' => 'open']);
        $activemonitors = $DB->count_records('local_monitoria_monitors', ['courseid' => $courseid, 'active' => 1]);
        $opentickets = $DB->count_records_select(
            'local_monitoria_tickets',
            "courseid = :courseid AND status IN ('open', 'escalated')",
            ['courseid' => $courseid]
        );
        $escalatedtickets = $DB->count_records('local_monitoria_tickets', ['courseid' => $courseid, 'status' => 'escalated']);
        $mybookings = $DB->count_records('local_monitoria_bookings', [
            'courseid' => $courseid,
            'userid' => $userid,
            'status' => 'booked',
        ]);
        $totalbookings = $DB->count_records('local_monitoria_bookings', [
            'courseid' => $courseid,
            'status' => 'booked',
        ]);

        return [
            'openslots' => $openslots,
            'activemonitors' => $activemonitors,
            'opentickets' => $opentickets,
            'escalatedtickets' => $escalatedtickets,
            'mybookings' => $mybookings,
            'totalbookings' => $totalbookings,
        ];
    }

    /**
     * Sends a native Moodle notification safely (ignores failures in CLI/test if noreply is unavailable).
     *
     * @param int $recipientid
     * @param string $name
     * @param string $subject
     * @param string $message
     * @return void
     */
    protected static function send_notification(int $recipientid, string $name, string $subject, string $message): void {
        global $DB;
        $user = $DB->get_record('user', ['id' => $recipientid]);
        if (!$user || $user->deleted) {
            return;
        }
        $eventdata = new \core\message\message();
        $eventdata->component = 'local_monitoria';
        $eventdata->name = $name;
        $eventdata->userfrom = \core_user::get_noreply_user();
        $eventdata->userto = $user;
        $eventdata->subject = $subject;
        $eventdata->fullmessage = $message;
        $eventdata->fullmessageformat = FORMAT_PLAIN;
        $eventdata->fullmessagehtml = '<p>' . s($message) . '</p>';
        $eventdata->smallmessage = $subject;
        $eventdata->notification = 1;
        @message_send($eventdata);
    }
}
