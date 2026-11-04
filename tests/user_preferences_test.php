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

/**
 * Unit tests for the user preferences class.
 *
 * @package   mod_vocabcoach
 * @copyright 2026, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vocabcoach;

/**
 * Test class for user_preferences.
 *
 * @package   mod_vocabcoach
 * @copyright 2026 onwards, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \mod_vocabcoach\user_preferences
 */
final class user_preferences_test extends \advanced_testcase {
    /** @var \stdClass The course the activity lives in. */
    private \stdClass $course;

    /** @var \stdClass The course module the preferences belong to. */
    private \stdClass $cm;

    /** @var \stdClass The user whose preferences are tested. */
    private \stdClass $user;

    /**
     * Build a course, an activity and a user for each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $datagen = $this->getDataGenerator();
        $this->course = $datagen->create_course();
        $this->user = $datagen->create_user();
        $this->cm = $this->create_cm();
    }

    /**
     * Create a vocabcoach activity in the test course.
     *
     * @param array $settings Instance settings overriding the generator defaults.
     * @return \stdClass The course module.
     */
    private function create_cm(array $settings = []): \stdClass {
        $instance = $this->getDataGenerator()->create_module('vocabcoach', ['course' => $this->course->id] + $settings);
        return get_coursemodule_from_instance('vocabcoach', $instance->id);
    }

    /**
     * Seed a preferences record for the test user.
     *
     * @param array $fields Fields overriding the table defaults.
     */
    private function create_prefs_record(array $fields): void {
        global $DB;

        $DB->insert_record('vocabcoach_userprefs', (object)($fields + [
            'cmid' => $this->cm->id,
            'userid' => $this->user->id,
            'timemodified' => 1,
        ]));
    }

    /**
     * Load the test user's preferences record.
     *
     * @return \stdClass
     */
    private function get_prefs_record(): \stdClass {
        global $DB;

        return $DB->get_record('vocabcoach_userprefs', ['cmid' => $this->cm->id, 'userid' => $this->user->id], '*', MUST_EXIST);
    }

    /**
     * Test the mode defaults to random when no preferences are stored.
     */
    public function test_get_mode_default(): void {
        $prefs = new user_preferences($this->cm->id, $this->user->id);
        $this->assertEquals('random', $prefs->get_mode());
    }

    /**
     * Data provider for the allowed check modes.
     *
     * @return array
     */
    public static function allowed_modes_provider(): array {
        return array_combine(user_preferences::allowed_modes(), array_map(fn($mode) => [$mode], user_preferences::allowed_modes()));
    }

    /**
     * Test a stored mode is returned.
     *
     * @param string $mode
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('allowed_modes_provider')]
    public function test_get_mode_stored(string $mode): void {
        $this->create_prefs_record(['mode' => $mode]);

        $prefs = new user_preferences($this->cm->id, $this->user->id);
        $this->assertEquals($mode, $prefs->get_mode());
    }

    /**
     * Test an unknown stored mode falls back to random.
     */
    public function test_get_mode_invalid_stored(): void {
        $this->create_prefs_record(['mode' => 'invalid']);

        $prefs = new user_preferences($this->cm->id, $this->user->id);
        $this->assertEquals('random', $prefs->get_mode());
    }

    /**
     * Test setting the mode creates a record that is read back.
     */
    public function test_set_mode_creates_record(): void {
        (new user_preferences($this->cm->id, $this->user->id))->set_mode('type');

        $this->assertEquals('type', $this->get_prefs_record()->mode);
        $this->assertEquals('type', (new user_preferences($this->cm->id, $this->user->id))->get_mode());
    }

    /**
     * Test setting the mode updates an existing record and keeps the notification setting.
     */
    public function test_set_mode_updates_record(): void {
        global $DB;

        $this->create_prefs_record(['mode' => 'front', 'email_notifications' => 1]);

        (new user_preferences($this->cm->id, $this->user->id))->set_mode('back');

        $this->assertEquals(1, $DB->count_records('vocabcoach_userprefs'));
        $record = $this->get_prefs_record();
        $this->assertEquals('back', $record->mode);
        $this->assertEquals(1, $record->email_notifications);
    }

    /**
     * Test setting an unknown mode is rejected.
     */
    public function test_set_mode_invalid(): void {
        $prefs = new user_preferences($this->cm->id, $this->user->id);

        $this->expectException(\invalid_parameter_exception::class);
        $prefs->set_mode('invalid');
    }

    /**
     * Data provider for the activity's notification opt-out setting.
     *
     * @return array
     */
    public static function notifications_optout_provider(): array {
        return [
            'opt-out enabled' => [1, true],
            'opt-out disabled' => [0, false],
        ];
    }

    /**
     * Test the notification setting falls back to the activity setting when no preferences are stored.
     *
     * @param int $optout The activity's notifications_optout value.
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('notifications_optout_provider')]
    public function test_get_email_notifications_enabled_default(int $optout, bool $expected): void {
        $cm = $this->create_cm(['notifications_optout' => $optout]);

        $prefs = new user_preferences($cm->id, $this->user->id);
        $this->assertSame($expected, $prefs->get_email_notifications_enabled());
    }

    /**
     * Test setting the mode first keeps the activity's notification default.
     *
     * @param int $optout The activity's notifications_optout value.
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('notifications_optout_provider')]
    public function test_set_mode_keeps_notification_default(int $optout, bool $expected): void {
        $this->cm = $this->create_cm(['notifications_optout' => $optout]);

        (new user_preferences($this->cm->id, $this->user->id))->set_mode('front');

        $this->assertSame($expected, (new user_preferences($this->cm->id, $this->user->id))->get_email_notifications_enabled());
    }

    /**
     * Test a stored notification setting takes precedence over the activity setting.
     */
    public function test_get_email_notifications_enabled_stored(): void {
        $this->cm = $this->create_cm(['notifications_optout' => 1]);
        $this->create_prefs_record(['email_notifications' => 0]);

        $prefs = new user_preferences($this->cm->id, $this->user->id);
        $this->assertFalse($prefs->get_email_notifications_enabled());
    }

    /**
     * Test setting the notification preference creates a record that is read back.
     */
    public function test_set_email_notifications_creates_record(): void {
        $this->cm = $this->create_cm(['notifications_optout' => 0]);

        (new user_preferences($this->cm->id, $this->user->id))->set_email_notifications(true);

        $this->assertEquals(1, $this->get_prefs_record()->email_notifications);
        $this->assertTrue((new user_preferences($this->cm->id, $this->user->id))->get_email_notifications_enabled());
    }

    /**
     * Test setting the notification preference updates an existing record and keeps the mode.
     */
    public function test_set_email_notifications_updates_record(): void {
        global $DB;

        $this->create_prefs_record(['mode' => 'type', 'email_notifications' => 1]);

        (new user_preferences($this->cm->id, $this->user->id))->set_email_notifications(false);

        $this->assertEquals(1, $DB->count_records('vocabcoach_userprefs'));
        $record = $this->get_prefs_record();
        $this->assertEquals(0, $record->email_notifications);
        $this->assertEquals('type', $record->mode);
    }

    /**
     * Test both preferences can be set on the same instance when no record exists yet.
     */
    public function test_set_both_on_same_instance(): void {
        global $DB;

        $prefs = new user_preferences($this->cm->id, $this->user->id);
        $prefs->set_mode('front');
        $prefs->set_email_notifications(true);

        $this->assertEquals(1, $DB->count_records('vocabcoach_userprefs'));
        $record = $this->get_prefs_record();
        $this->assertEquals('front', $record->mode);
        $this->assertEquals(1, $record->email_notifications);
    }

    /**
     * Test preferences are kept separately per user and per activity.
     */
    public function test_preferences_are_scoped(): void {
        $otheruser = $this->getDataGenerator()->create_user();
        $othercm = $this->create_cm();

        (new user_preferences($this->cm->id, $this->user->id))->set_mode('back');

        $this->assertEquals('random', (new user_preferences($this->cm->id, $otheruser->id))->get_mode());
        $this->assertEquals('random', (new user_preferences($othercm->id, $this->user->id))->get_mode());
    }

    /**
     * Test the template context reflects the stored preferences.
     */
    public function test_get_template_context(): void {
        $this->create_prefs_record(['mode' => 'back', 'email_notifications' => 1]);

        $prefs = new user_preferences($this->cm->id, $this->user->id);
        $this->assertSame([
            'frontSelected' => false,
            'backSelected' => true,
            'randomSelected' => false,
            'typeSelected' => false,
            'userNotificationsEnabled' => true,
        ], $prefs->get_template_context());
    }
}
