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
 * Authentication on biblioclub.ru
 *
 * @package    block_biblioclub_ru
 * @copyright  2014 Vadim Dvorovenko
 * @copyright  2020 Pavel Lobanov
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();

$blockid = required_param('blockid', PARAM_INT);
$instance = $DB->get_record('block_instances', [
    'id' => $blockid,
    'blockname' => 'biblioclub_ru',
], '*', MUST_EXIST);
$context = context_block::instance($instance->id);
$parentcontext = $context->get_parent_context();
$coursecontext = $context->get_course_context(false);

if ($coursecontext) {
    $course = $DB->get_record('course', ['id' => $coursecontext->instanceid], '*', MUST_EXIST);
    $cm = null;
    if ($parentcontext->contextlevel === CONTEXT_MODULE) {
        $cm = get_coursemodule_from_id(null, $parentcontext->instanceid, $course->id, false, MUST_EXIST);
    }
    require_login($course, false, $cm, true, CLI_SCRIPT);
} else if ($parentcontext->contextlevel === CONTEXT_USER && $parentcontext->instanceid != $USER->id) {
    if ($instance->pagetypepattern === 'user-profile') {
        require_once($CFG->dirroot . '/user/lib.php');
        $profileuser = $DB->get_record('user', ['id' => $parentcontext->instanceid], '*', MUST_EXIST);
        if (!user_can_view_profile($profileuser, null, $parentcontext)) {
            throw new moodle_exception('cannotviewprofile');
        }
    } else {
        require_capability('moodle/user:manageblocks', $parentcontext);
    }
}
require_capability('moodle/block:view', $context);
require_capability('block/biblioclub_ru:use', $context);
$PAGE->set_context($context);

$params = [
    'contextid' => $context->id,
];
$event = \block_biblioclub_ru\event\link_used::create($params);
$event->trigger();

$visit = new stdClass();
$visit->time = time();
$visit->userid = $USER->id;
$visit->contextid = $context->id;
$DB->insert_record('block_biblioclub_ru_visits', $visit);

$secretkey = get_config('block_biblioclub_ru', 'secretkey');
$domain = get_config('block_biblioclub_ru', 'domain');

$timestamp = time();
$userid = $USER->id;
$login = $USER->username;
$sign = \block_biblioclub_ru\organisation_login::sign($userid, $secretkey, $timestamp);

if (strlen($login) < 6) {
    $login .= '_' . ($userid + 10000);
}

$params = [
    'page' => 'main',
    'action' => 'auth_for_org',
    'domain' => $domain,
    'user_id' => $userid,
    'login' => $login,
    'time' => $timestamp,
    'sign' => $sign,
    'first_name' => $USER->firstname,
    'last_name' => $USER->lastname,
    'utf' => 1,

];
if ($USER->middlename) {
    $params['parent_name'] = $USER->middlename;
}
$url = new moodle_url('https://biblioclub.ru/index.php', $params);
redirect($url);
