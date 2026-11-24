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

/**
 * Fixed synthetic protocol vectors calculated independently with Python hashlib.
 *
 * @package block_biblioclub_ru
 * @copyright 2026 Pavel Lobanov
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(organisation_login::class)]
final class organisation_login_test extends \basic_testcase {
    /**
     * The signature preserves UTF-8 and punctuation without URL encoding or delimiters.
     */
    public function test_known_protocol_vectors(): void {
        $vectors = [
            [42, 'unit-test-only', 1700000000,
                '999d3a9cb691714ab95edd06190a3ee1291282ac133f777dbc3af697c911a1e3'
                . 'b0f80d253a22b1a00945b8e934757de1fca51a7fe209f1638f97f7d66e87967f'],
            [72, 'тест &+=/%', 1700000001,
                '9023006d1c5d196b0d0b0b6381dc046cde66f42d7d6e449b8cdff1d6ce4b3b949'
                . 'b2e22a96cef6f125d2dcfbadc0cdf439660d0d50e4e6b7e493f425e0cafa399'],
            [10000, 'synthetic-key+&=', 1900000000,
                '7dd8100e25b5664139d0235ad8aef73ffeb5a796eeda44c21130a6ad38ad783a7'
                . 'ebbc807594b7eee90a8bcced780a48e10e566a942a1769792ad250ffb93c2bc'],
        ];
        foreach ($vectors as [$userid, $secretkey, $timestamp, $expected]) {
            $this->assertSame($expected, organisation_login::sign($userid, $secretkey, $timestamp));
        }
    }
}
