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

/**
 * Copy to config.php in a disposable Moodle 5.2.2 checkout for CI only.
 * Uses an ephemeral, trust-authenticated PostgreSQL service and separate test data.
 *
 * @package block_biblioclub_ru
 * @copyright 2026 Pavel Lobanov
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// This fixture replaces config.php, before the Moodle bootstrap defines MOODLE_INTERNAL.
// phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState
if (PHP_SAPI !== 'cli') {
    throw new RuntimeException('This fixture is only for disposable CLI test environments.');
}

global $CFG;
$CFG = new stdClass();
$CFG->dbtype = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost = getenv('MOODLE_CI_DB_HOST') ?: '127.0.0.1';
$CFG->dbname = 'moodle_ci';
$CFG->dbuser = 'postgres';
$CFG->dbpass = '';
$CFG->dboptions = ['dbpersist' => false, 'dbport' => 5432];
$CFG->prefix = 'mdl_';
$CFG->wwwroot = 'http://localhost';
$CFG->dataroot = '/tmp/biblioclub-block-ci/site';
$CFG->phpunit_prefix = 'phpu_';
$CFG->phpunit_dataroot = '/tmp/biblioclub-block-ci/phpunit';
$CFG->admin = 'admin';
$CFG->directorypermissions = 0777;

require_once(__DIR__ . '/public/lib/setup.php');
