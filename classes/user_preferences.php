<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_vocabcoach;

use stdClass;

/**
 * Helper to get/set per-user check mode preferences per activity.
 * @package   mod_vocabcoach
 * @author  Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2023 onwards, Johannes Funk
 */
class user_preferences {
    /** @var int Course module ID */
    private int $cmid;

    /** @var int User ID */
    private int $userid;

    /**
     * Constructor.
     *
     * @param int $cmid Course module ID
     * @param int $userid User ID
     */
    public function __construct(int $cmid, int $userid) {
        $this->cmid = $cmid;
        $this->userid = $userid;
    }

    /**
     * Allowed modes.
     * @return string[]
     */
    public static function allowed_modes(): array {
        return ['front', 'back', 'random', 'type'];
    }

    /**
     * Query the DB for the user preference for this cm, if existing.
     *
     * @return stdClass|false The preference
     */
    private function get_record(string $fields = '*'): stdClass|false {
        global $DB;
        return $DB->get_record('vocabcoach_userprefs', ['cmid' => $this->cmid, 'userid' => $this->userid], $fields);
    }

    /**
     * Get the user preference for this cm; default to 'random' if none.
     *
     * @return string
     */
    public function get_mode(): string {
        $record = $this->get_record('mode');
        if (!$record) {
            return 'random';
        }
        if (!in_array($record->mode, self::allowed_modes(), true)) {
            return 'random';
        }
        return $record->mode;
    }

    /**
     * Get the template context for rendering the user preferences.
     *
     * @return array
     */
    public function get_template_context(): array {
        $mode = $this->get_mode();
        return [
            'frontSelected' => $mode === 'front',
            'backSelected' => $mode === 'back',
            'randomSelected' => $mode === 'random',
            'typeSelected' => $mode === 'type',
            'userNotificationsEnabled' => $this->get_email_notifications_enabled(),
        ];
    }

    /**
     * Store/update the user preference.
     *
     * @param string $mode
     * @return void
     */
    public function set_mode(string $mode): void {
        if (!in_array($mode, self::allowed_modes(), true)) {
            throw new \invalid_parameter_exception('invalidmode');
        }
        $now = time();
        $data = (object) [
            'cmid' => $this->cmid,
            'userid' => $this->userid,
            'mode' => $mode,
            'timemodified' => $now,
        ];
        $this->update_preference($data);
    }

    /**
     * Get the user's email notification preference for this cm.
     *
     * @return bool
     */
    public function get_email_notifications_enabled(): bool {
        $record = $this->get_record('email_notifications');
        if ($record) {
            return $record->email_notifications;
        }

        return $this->is_instance_notification_enabled();
    }

    /**
     * Set the user's email notification preference.
     *
     * @param bool $enabled
     * @return void
     */
    public function set_email_notifications(bool $enabled): void {
        $now = time();
        $data = (object) [
            'cmid' => $this->cmid,
            'userid' => $this->userid,
            'email_notifications' => $enabled ? 1 : 0,
            'timemodified' => $now,
        ];
        $this->update_preference($data);
    }

    /**
     * Update the user's preferences
     *
     * @param stdClass $data New preferences
     * @return void
     */
    private function update_preference (stdClass $data): void {
        global $DB;
        $existing = $this->get_record('id');

        if ($existing) {
            $data->id = $existing->id;
            $DB->update_record('vocabcoach_userprefs', $data);
        } else {
            if (!isset($data->email_notifications)) {
                $data->email_notifications = $this->is_instance_notification_enabled();
            }
            $DB->insert_record('vocabcoach_userprefs', $data);
        }
    }

    /**
     * Return whether the activity setting has notifications enabled by default.
     *
     * @return bool
     */
    private function is_instance_notification_enabled(): bool {
        global $DB;
        $cm = get_coursemodule_from_id('vocabcoach', $this->cmid, 0, false, MUST_EXIST);
        $moduleinstance = $DB->get_record('vocabcoach', ['id' => $cm->instance], '*', MUST_EXIST);
        return $moduleinstance->notifications_optout;
    }
}
