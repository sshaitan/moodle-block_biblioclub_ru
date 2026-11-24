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
 * Shared organisation-login signature used by the block and book activity.
 *
 * @package block_biblioclub_ru
 * @copyright 2026 Pavel Lobanov
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class organisation_login {
    /**
     * Sign the exact user ID, secret and timestamp bytes expected by Biblioclub.
     *
     * @param int|string $userid External user_id parameter.
     * @param string $secretkey Organisation secret.
     * @param int|string $timestamp External time parameter.
     * @return string Lowercase SHA-512 signature.
     */
    public static function sign($userid, $secretkey, $timestamp): string {
        return hash('sha512', $userid . $secretkey . $timestamp);
    }
}
