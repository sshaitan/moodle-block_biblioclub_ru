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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_biblioclub_ru;

use block_biblioclub_ru\event\link_used;

/**
 * Exercise the real redirect controller without following any external URL.
 *
 * @package block_biblioclub_ru
 * @copyright 2026 Pavel Lobanov
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class redirect_test extends \advanced_testcase {
    /** @var array Request globals restored after each controller invocation. */
    private $request;
    /** @var \stdClass Synthetic enrolled user. */
    private $user;
    /** @var \stdClass Synthetic course. */
    private $course;
    /** @var \stdClass Real Biblioclub block instance record. */
    private $instance;
    /** @var \context_block Context of the instance, not the containing course. */
    private $context;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $this->request = [$_GET, $_POST];
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($this->user->id, $this->course->id, 'student');
        $this->instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => \context_course::instance($this->course->id)->id,
        ]);
        $this->context = \context_block::instance($this->instance->id);
        set_config('domain', 'example.invalid', 'block_biblioclub_ru');
        set_config('secretkey', 'synthetic-test-only', 'block_biblioclub_ru');
        $CFG->curlsecurityblockedhosts = 'biblioclub.ru';
        $this->setUser($this->user);
    }

    protected function tearDown(): void {
        [$_GET, $_POST] = $this->request;
        parent::tearDown();
    }

    /**
     * An arbitrary contextid cannot misattribute visits or events.
     */
    public function test_course_redirect_ignores_supplied_context(): void {
        global $DB;
        $sink = $this->redirectEvents();
        $url = $this->run_controller([
            'blockid' => $this->instance->id,
            'contextid' => \context_system::instance()->id,
        ]);
        $visit = $DB->get_record('block_biblioclub_ru_visits', [], '*', MUST_EXIST);
        $this->assertSame($this->context->id, (int)$visit->contextid);
        $this->assertSame((int)$this->user->id, (int)$visit->userid);
        $events = $this->link_events($sink);
        $this->assertCount(1, $events);
        $this->assertSame($this->context->id, (int)$events[0]->contextid);
        $this->assertSame((int)$this->user->id, (int)$events[0]->userid);
        $this->assertSame('biblioclub.ru', $url->get_host());
        $this->assertSame('main', $url->get_param('page'));
        $this->assertSame('auth_for_org', $url->get_param('action'));
        $this->assertSame(128, strlen($url->get_param('sign')));
        $this->assertSame(
            hash('sha512', $this->user->id . 'synthetic-test-only' . $url->get_param('time')),
            $url->get_param('sign')
        );
        $contexts = \block_biblioclub_ru\privacy\provider::get_contexts_for_userid($this->user->id);
        $this->assertSame([$this->context->id], array_map('intval', $contexts->get_contextids()));
    }

    /**
     * A legacy context-only request must not fall back to a site-wide login.
     */
    public function test_missing_block_id_is_rejected(): void {
        $this->assert_rejected(['contextid' => $this->context->id], \moodle_exception::class, 'missingparam');
    }

    /**
     * Deleted/nonexistent block IDs cannot create history or authenticate.
     */
    public function test_missing_instance_is_rejected(): void {
        $this->assert_rejected(['blockid' => -1], \dml_missing_record_exception::class);
    }

    /**
     * A valid instance ID for another block type is insufficient.
     */
    public function test_other_block_type_is_rejected(): void {
        $other = $this->getDataGenerator()->create_block('html');
        $this->assert_rejected(['blockid' => $other->id], \dml_missing_record_exception::class);
    }

    /**
     * Block-level overrides apply even when use is allowed in the parent course.
     */
    public function test_block_use_capability_is_required(): void {
        $this->prohibit('block/biblioclub_ru:use');
        $this->assert_rejected(['blockid' => $this->instance->id], \required_capability_exception::class);
    }

    /**
     * A learner denied permission to view the block must not call its redirect.
     */
    public function test_block_view_capability_is_required(): void {
        $this->prohibit('moodle/block:view');
        $this->assert_rejected(['blockid' => $this->instance->id], \required_capability_exception::class);
    }

    /**
     * An instance in a private course is not a substitute for course access.
     */
    public function test_unenrolled_user_is_rejected(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assert_rejected(['blockid' => $this->instance->id], \require_login_exception::class);
    }

    /**
     * An activity block uses the containing course and activity access checks.
     */
    public function test_activity_block_works(): void {
        global $DB;
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => \context_module::instance($page->cmid)->id,
        ]);
        $this->run_controller(['blockid' => $instance->id]);
        $visit = $DB->get_record('block_biblioclub_ru_visits', [], '*', MUST_EXIST);
        $this->assertSame(\context_block::instance($instance->id)->id, (int)$visit->contextid);
    }

    /**
     * Knowing a block ID does not bypass a hidden activity.
     */
    public function test_hidden_activity_block_is_rejected(): void {
        $page = $this->getDataGenerator()->create_module('page', ['course' => $this->course->id, 'visible' => 0]);
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => \context_module::instance($page->cmid)->id,
        ]);
        $this->assert_rejected(['blockid' => $instance->id], \require_login_exception::class);
    }

    /**
     * Anonymous requests stop at Moodle's login gate before recording a visit.
     */
    public function test_anonymous_is_rejected(): void {
        $this->setUser(null);
        $this->assert_rejected(['blockid' => $this->instance->id], \moodle_exception::class);
    }

    /**
     * Guest users must not acquire an organisation session through the block.
     */
    public function test_guest_is_rejected(): void {
        $this->setGuestUser();
        $this->assert_rejected(['blockid' => $this->instance->id], \moodle_exception::class);
    }

    /**
     * Personal dashboard blocks work for their owner and keep their own context.
     */
    public function test_own_dashboard_block_works(): void {
        global $DB;
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => \context_user::instance($this->user->id)->id,
            'pagetypepattern' => 'my-index',
        ]);
        $this->run_controller(['blockid' => $instance->id]);
        $visit = $DB->get_record('block_biblioclub_ru_visits', [], '*', MUST_EXIST);
        $this->assertSame(\context_block::instance($instance->id)->id, (int)$visit->contextid);
    }

    /**
     * Another user's personal block cannot be used to attribute visits to that user context.
     */
    public function test_other_dashboard_block_is_rejected(): void {
        $other = $this->getDataGenerator()->create_user();
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => \context_user::instance($other->id)->id,
            'pagetypepattern' => 'my-index',
        ]);
        $this->assert_rejected(['blockid' => $instance->id], \required_capability_exception::class);
    }

    /**
     * A block on another user's visible public profile remains usable.
     */
    public function test_public_profile_block_works(): void {
        global $CFG, $DB;
        $CFG->forceloginforprofiles = 0;
        $other = $this->getDataGenerator()->create_user();
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => \context_user::instance($other->id)->id,
            'pagetypepattern' => 'user-profile',
        ]);
        $this->run_controller(['blockid' => $instance->id]);
        $visit = $DB->get_record('block_biblioclub_ru_visits', [], '*', MUST_EXIST);
        $this->assertSame(\context_block::instance($instance->id)->id, (int)$visit->contextid);
    }

    /**
     * Profile visibility restrictions apply before any login link or event is generated.
     */
    public function test_private_profile_block_is_rejected(): void {
        global $CFG, $DB;
        $CFG->forceloginforprofiles = 1;
        $other = $this->getDataGenerator()->create_user();
        $context = \context_user::instance($other->id);
        $roleid = $DB->get_field('role', 'id', ['archetype' => 'user'], MUST_EXIST);
        assign_capability('moodle/user:viewdetails', CAP_PROHIBIT, $roleid, $context->id);
        assign_capability('moodle/user:viewalldetails', CAP_PROHIBIT, $roleid, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru', [
            'parentcontextid' => $context->id,
            'pagetypepattern' => 'user-profile',
        ]);
        $this->assert_rejected(['blockid' => $instance->id], \moodle_exception::class, 'cannotviewprofile');
    }

    /**
     * A normal site-wide instance remains available to logged-in users.
     */
    public function test_site_block_works(): void {
        global $DB;
        $instance = $this->getDataGenerator()->create_block('biblioclub_ru');
        $this->run_controller(['blockid' => $instance->id]);
        $visit = $DB->get_record('block_biblioclub_ru_visits', [], '*', MUST_EXIST);
        $this->assertSame(\context_block::instance($instance->id)->id, (int)$visit->contextid);
    }

    /**
     * The rendered link uses the same block context as the controller's permission check.
     */
    public function test_rendering_obeys_block_override(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        $this->prohibit('block/biblioclub_ru:use');
        $page = new \moodle_page();
        $page->set_context(\context_course::instance($this->course->id));
        $block = block_instance('biblioclub_ru', $this->instance, $page);
        $this->assertStringNotContainsString('redirect.php', $block->get_content()->text);
    }

    /**
     * Invoke the actual script; CLI intercepts redirect before it can reach the EBS.
     *
     * @param array $params Request parameters.
     * @return \moodle_url Destination generated by the controller.
     */
    private function run_controller(array $params): \moodle_url {
        global $CFG, $DB, $USER, $PAGE;
        $_GET = $params;
        $_POST = [];
        $PAGE->set_url('/blocks/biblioclub_ru/redirect.php', $params);
        $previousdir = getcwd();
        try {
            chdir(dirname(__DIR__));
            include(dirname(__DIR__) . '/redirect.php');
        } catch (\moodle_exception $exception) {
            if ($exception->errorcode === 'redirecterrordetected' && isset($url) && $url instanceof \moodle_url) {
                return $url;
            }
            throw $exception;
        } finally {
            chdir($previousdir);
        }
        $this->fail('The controller did not redirect.');
    }

    /**
     * Rejected requests must never leave an authentication visit or link-used event.
     *
     * @param array $params Request parameters.
     * @param string $exceptionclass Expected exception class.
     * @param string|null $errorcode Expected Moodle error code, when relevant.
     */
    private function assert_rejected(array $params, string $exceptionclass, ?string $errorcode = null): void {
        global $DB;
        $sink = $this->redirectEvents();
        try {
            $this->run_controller($params);
            $this->fail('Unauthorised request was accepted.');
        } catch (\moodle_exception $exception) {
            $this->assertInstanceOf($exceptionclass, $exception);
            if ($errorcode !== null) {
                $this->assertSame($errorcode, $exception->errorcode);
            }
        } finally {
            $this->assertSame(0, $DB->count_records('block_biblioclub_ru_visits'));
            $this->assertSame([], $this->link_events($sink));
        }
    }

    /**
     * Set an actual inherited role override in this block context.
     *
     * @param string $capability Capability to prohibit.
     */
    private function prohibit(string $capability): void {
        global $DB;
        $roleid = $DB->get_field('role', 'id', ['archetype' => 'user'], MUST_EXIST);
        assign_capability($capability, CAP_PROHIBIT, $roleid, $this->context->id);
        accesslib_clear_all_caches_for_unit_testing();
    }

    /**
     * Select this plugin's event, excluding normal Moodle login/course events.
     *
     * @param \phpunit_event_sink $sink Captured Moodle events.
     * @return array Link-used events.
     */
    private function link_events(\phpunit_event_sink $sink): array {
        return array_values(array_filter($sink->get_events(), function ($event) {
            return $event instanceof link_used;
        }));
    }
}
