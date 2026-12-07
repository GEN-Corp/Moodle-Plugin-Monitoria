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
 * Automated unit tests for local_monitoria\manager and firebase_bridge.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_monitoria;

defined('MOODLE_INTERNAL') || die();

class manager_test extends \advanced_testcase {
    public function test_full_monitoria_mvp_flow(): void {
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course(['shortname' => 'CPVPRJS']);
        $teacher = $this->getDataGenerator()->create_user(['firstname' => 'Caio', 'lastname' => 'Professor']);
        $monitoruser = $this->getDataGenerator()->create_user(['firstname' => 'Ana', 'lastname' => 'Monitora']);
        $student = $this->getDataGenerator()->create_user(['firstname' => 'Joao', 'lastname' => 'Aluno']);

        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($monitoruser->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        // 1. Role resolution before monitor assignment.
        $this->assertEquals(manager::ROLE_TEACHER, manager::get_user_role($course->id, $teacher->id));
        $this->assertEquals(manager::ROLE_STUDENT, manager::get_user_role($course->id, $monitoruser->id));
        $this->assertEquals(manager::ROLE_STUDENT, manager::get_user_role($course->id, $student->id));

        // 2. Professor assigns student as official Monitor.
        $monitorid = manager::assign_monitor($course->id, $monitoruser->id, 6, $teacher->id);
        $this->assertGreaterThan(0, $monitorid);
        $this->assertEquals(manager::ROLE_MONITOR, manager::get_user_role($course->id, $monitoruser->id));

        $monitorcourses = manager::get_monitor_courses($monitoruser->id);
        $this->assertCount(1, $monitorcourses);

        // 3. Monitor creates a slot with capacity 1.
        $slotid = manager::create_slot(
            $course->id,
            $monitoruser->id,
            'Revisão Sprint 3',
            'online',
            '',
            'https://meet.google.com/abc-defg-hij',
            time() + 3600,
            time() + 7200,
            1
        );
        $this->assertGreaterThan(0, $slotid);

        // 4. Student books slot; second booking attempt fails as duplicate/full.
        [$ok, $msg] = manager::book_slot($course->id, $slotid, $student->id);
        $this->assertTrue($ok);

        [$ok2, $msg2] = manager::book_slot($course->id, $slotid, $monitoruser->id);
        $this->assertFalse($ok2); // Capacity 1 already reached.

        // 5. Monitor marks attendance as present.
        $bookings = manager::get_course_bookings($course->id);
        $this->assertCount(1, $bookings);
        manager::mark_attendance($course->id, (int)$bookings[0]->id, 'present', $monitoruser->id);

        $studentbookings = manager::get_user_bookings($course->id, $student->id);
        $this->assertEquals('present', $studentbookings[0]->attendance);

        // 6. Student posts an anonymous doubt; monitor sees "Estudante Anônimo" and escalates to professor.
        $ticketid = manager::create_ticket($course->id, $student->id, 'Dúvida Arquitetura', 'Como separar plugin?', true, 'high');
        $ticketsformonitor = manager::get_course_tickets($course->id, $monitoruser->id);
        $this->assertCount(1, $ticketsformonitor);
        $this->assertEquals('Estudante Anônimo', $ticketsformonitor[0]->displayauthor);

        manager::escalate_ticket($course->id, $ticketid, $monitoruser->id);
        $ticketsafter = manager::get_course_tickets($course->id, $teacher->id);
        $this->assertEquals('escalated', $ticketsafter[0]->status);

        manager::reply_ticket($course->id, $ticketid, $teacher->id, 'Use local_monitoria sem alterar o core.', manager::ROLE_TEACHER);
        manager::resolve_ticket($course->id, $ticketid);
        $ticketsresolved = manager::get_course_tickets($course->id, $student->id);
        $this->assertEquals('resolved', $ticketsresolved[0]->status);
    }
}
