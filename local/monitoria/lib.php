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
 * Navigation hooks and library functions for local_monitoria.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds a "Monitoria" tab to the Moodle 4.x course secondary navigation
 * right alongside Curso, Participantes, Notas, and Competências without
 * altering the standard Moodle theme or layout.
 *
 * @param navigation_node $navigation The course navigation node.
 * @param stdClass $course The course object.
 * @param context_course $context The course context.
 */
function local_monitoria_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    global $DB;

    if (!has_capability('local/monitoria:view', $context)) {
        return;
    }

    // Only show the Monitoria tab to students if this course actually has active monitoring (monitors or open slots).
    // Teachers always see it so they can assign monitors and enable monitoring for the course.
    if (!has_capability('local/monitoria:manage', $context)) {
        $hasmonitors = $DB->record_exists('local_monitoria_monitors', ['courseid' => $course->id, 'active' => 1]);
        $hasslots = $DB->record_exists('local_monitoria_slots', ['courseid' => $course->id, 'status' => 'open']);
        if (!$hasmonitors && !$hasslots) {
            return;
        }
    }

    $url = new moodle_url('/local/monitoria/index.php', ['courseid' => $course->id]);
    $node = navigation_node::create(
        get_string('navtitle', 'local_monitoria'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_monitoria',
        new pix_icon('i/calendar', get_string('navtitle', 'local_monitoria'))
    );
    $node->showinflatnavigation = true;
    $navigation->add_node($node);
}
