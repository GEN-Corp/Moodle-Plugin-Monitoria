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
 * Firebase Security & Realtime Sync bridge for local_monitoria.
 *
 * Provides dual-layer security (Moodle session + Firebase verification token)
 * and optional real-time synchronization to Firebase Realtime Database / Firestore
 * without requiring external dependencies or breaking offline/local Moodle usage.
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_monitoria;

defined('MOODLE_INTERNAL') || die();

class firebase_bridge {
    /**
     * Checks whether Firebase integration is enabled and minimally configured.
     *
     * @return bool
     */
    public static function is_configured(): bool {
        $enabled = (bool)get_config('local_monitoria', 'firebase_enabled');
        $projectid = trim((string)get_config('local_monitoria', 'firebase_project_id'));
        $apikey = trim((string)get_config('local_monitoria', 'firebase_api_key'));
        return $enabled && $projectid !== '' && $apikey !== '';
    }

    /**
     * Returns safe client configuration (no secrets beyond public Firebase Web SDK fields).
     *
     * @return array
     */
    public static function get_public_config(): array {
        return [
            'enabled' => self::is_configured(),
            'requireVerification' => (bool)get_config('local_monitoria', 'firebase_require_verification'),
            'projectId' => (string)get_config('local_monitoria', 'firebase_project_id'),
            'apiKey' => (string)get_config('local_monitoria', 'firebase_api_key'),
            'authDomain' => (string)get_config('local_monitoria', 'firebase_auth_domain'),
            'databaseURL' => (string)get_config('local_monitoria', 'firebase_database_url'),
        ];
    }

    /**
     * Generates a deterministic HMAC-SHA256 verification digest bound to the Moodle user,
     * course, and active session key so client-side Firebase calls can be verified.
     *
     * @param int $userid
     * @param int $courseid
     * @param string $role
     * @return string
     */
    public static function generate_verification_token(int $userid, int $courseid, string $role): string {
        global $CFG;
        $secret = $CFG->passwordsaltmain ?? 'local_monitoria_fallback_salt';
        $payload = $userid . ':' . $courseid . ':' . $role . ':' . sesskey();
        return hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Verifies a submitted verification token against the current Moodle session.
     *
     * @param string $token
     * @param int $userid
     * @param int $courseid
     * @param string $role
     * @return bool
     */
    public static function verify_token(string $token, int $userid, int $courseid, string $role): bool {
        if (!self::is_configured() || !(bool)get_config('local_monitoria', 'firebase_require_verification')) {
            return true;
        }
        $expected = self::generate_verification_token($userid, $courseid, $role);
        return hash_equals($expected, $token);
    }

    /**
     * Pushes a lightweight real-time event snapshot to Firebase Realtime Database (if configured).
     * Uses Moodle's curl helper with a short timeout so UI actions never hang if offline.
     *
     * @param int $courseid
     * @param string $channel (slots|bookings|tickets|faq)
     * @param array $payload
     * @return bool
     */
    public static function sync_event(int $courseid, string $channel, array $payload): bool {
        global $CFG;
        if (!self::is_configured()) {
            return false;
        }
        $dburl = rtrim((string)get_config('local_monitoria', 'firebase_database_url'), '/');
        if ($dburl === '') {
            return false;
        }

        require_once($CFG->libdir . '/filelib.php');
        $endpoint = $dburl . '/monitoria/course_' . $courseid . '/' . $channel . '.json';
        $body = json_encode([
            'updatedAt' => time(),
            'payload' => $payload,
        ]);

        $curl = new \curl(['ignoresecurity' => false]);
        $curl->setopt([
            'CURLOPT_TIMEOUT' => 2,
            'CURLOPT_CONNECTTIMEOUT' => 2,
        ]);
        $curl->setHeader(['Content-Type: application/json']);
        $curl->put($endpoint, $body);
        return $curl->get_errno() === 0;
    }
}
