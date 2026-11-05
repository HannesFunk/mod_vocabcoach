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
 * Unit tests for the events of mod_vocabcoach.
 *
 * @package   mod_vocabcoach
 * @copyright 2026, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vocabcoach\event;

/**
 * Test class for the mod_vocabcoach events.
 *
 * @package   mod_vocabcoach
 * @copyright 2026 onwards, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class events_test extends \advanced_testcase {
    /** @var \stdClass The course the activity lives in. */
    private \stdClass $course;

    /** @var \stdClass The activity instance. */
    private \stdClass $instance;

    /** @var \stdClass The user triggering the events. */
    private \stdClass $user;

    /**
     * Build a course, an activity and an enrolled student for each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $datagen = $this->getDataGenerator();
        $this->course = $datagen->create_course();
        $this->instance = $datagen->create_module('vocabcoach', ['course' => $this->course->id]);
        $this->user = $datagen->create_user();
        $datagen->enrol_user($this->user->id, $this->course->id, 'student');
        $this->setUser($this->user);
    }

    /**
     * Test the course module viewed event.
     *
     * @covers \mod_vocabcoach\event\course_module_viewed
     */
    public function test_course_module_viewed(): void {
        $context = \core\context\module::instance($this->instance->cmid);

        $sink = $this->redirectEvents();
        course_module_viewed::create([
            'objectid' => $this->instance->id,
            'context' => $context,
        ])->trigger();
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(course_module_viewed::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($this->instance->id, $event->objectid);
        $this->assertEquals('vocabcoach', $event->objecttable);
        $this->assertEquals($this->user->id, $event->userid);
        $this->assertEquals($this->course->id, $event->courseid);
        $this->assertEquals('r', $event->crud);
        $this->assertEquals(\core\event\base::LEVEL_PARTICIPATING, $event->edulevel);
        $this->assertEquals(new \moodle_url('/mod/vocabcoach/view.php', ['id' => $this->instance->cmid]), $event->get_url());
        $this->assertEventContextNotUsed($event);
        $this->assertDebuggingNotCalled();
    }

    /**
     * Test the course module instance list viewed event.
     *
     * @covers \mod_vocabcoach\event\course_module_instance_list_viewed
     */
    public function test_course_module_instance_list_viewed(): void {
        $context = \core\context\course::instance($this->course->id);

        $sink = $this->redirectEvents();
        course_module_instance_list_viewed::create(['context' => $context])->trigger();
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(course_module_instance_list_viewed::class, $event);
        $this->assertEquals($context, $event->get_context());
        $this->assertEquals($this->user->id, $event->userid);
        $this->assertEquals($this->course->id, $event->courseid);
        $this->assertEquals('r', $event->crud);
        $this->assertEquals(\core\event\base::LEVEL_OTHER, $event->edulevel);
        $this->assertEquals(new \moodle_url('/mod/vocabcoach/index.php', ['id' => $this->course->id]), $event->get_url());
        $this->assertEventContextNotUsed($event);
        $this->assertDebuggingNotCalled();
    }
}
