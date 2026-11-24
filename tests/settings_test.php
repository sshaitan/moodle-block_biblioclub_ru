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
 * Regression tests for the real administrator settings and change log.
 *
 * @package block_biblioclub_ru
 * @copyright 2026 Pavel Lobanov
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class settings_test extends \advanced_testcase {
    /** @var \admin_settingpage Settings loaded from the plugin itself. */
    private $settings;

    protected function setUp(): void {
        global $CFG, $PAGE;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_context(\context_system::instance());
        require_once($CFG->libdir . '/adminlib.php');

        // The settings file receives these local variables from Moodle's admin loader.
        $ADMIN = (object) ['fulltree' => true];
        $settings = new \admin_settingpage('biblioclub_test', 'Biblioclub test');
        require(dirname(__DIR__) . '/settings.php');
        $this->settings = $settings;
    }

    /**
     * Saving and rotating a key must mask both values in the real config change log.
     */
    public function test_secret_is_masked_in_settings_and_change_log(): void {
        global $DB;
        $setting = $this->settings->settings->block_biblioclub_rusecretkey;
        $this->assertInstanceOf(\admin_setting_configpasswordunmask::class, $setting);
        $previouscount = $DB->count_records('config_log', [
            'plugin' => 'block_biblioclub_ru', 'name' => 'secretkey',
        ]);
        $this->assertSame('', $setting->write_setting('synthetic-old-key+&='));
        $this->assertSame('', $setting->write_setting('synthetic-new-key+&='));
        $this->assertSame('synthetic-new-key+&=', get_config('block_biblioclub_ru', 'secretkey'));

        $log = array_values($DB->get_records('config_log', [
            'plugin' => 'block_biblioclub_ru', 'name' => 'secretkey',
        ], 'id ASC'));
        $this->assertCount($previouscount + 2, $log);
        $log = array_slice($log, -2);
        $this->assertSame('********', $log[0]->value);
        $this->assertSame('********', $log[1]->oldvalue);
        $this->assertSame('********', $log[1]->value);

        $dom = new \DOMDocument();
        @$dom->loadHTML($setting->output_html($setting->get_setting()));
        $xpath = new \DOMXPath($dom);
        $input = $xpath->query('//input[@name="s_block_biblioclub_ru_secretkey"]')->item(0);
        $this->assertNotNull($input);
        $this->assertSame('password', $input->getAttribute('type'));
    }

    /**
     * Organisation and label settings accept text and reject HTML without changing the saved value.
     */
    public function test_text_settings_reject_html(): void {
        foreach (['domain' => 'example.invalid', 'title' => 'Учебная библиотека', 'link' => 'Open library'] as $name => $value) {
            $setting = $this->settings->settings->{'block_biblioclub_ru' . $name};
            $this->assertSame('', $setting->write_setting($value));
            $this->assertNotSame('', $setting->write_setting('<script>alert(1)</script>' . $value));
            $this->assertSame($value, get_config('block_biblioclub_ru', $name));
        }
    }
}
