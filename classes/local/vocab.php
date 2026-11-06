<?php
// This file is part of Moodle - http://moodle.org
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

namespace mod_vocabcoach\local;

use core\persistent;

/**
 * Persistent for a vocab item, a pair of front and back text shared by all users and lists.
 *
 * @package   mod_vocabcoach
 * @copyright 2026 onwards, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Johannes Funk
 */
class vocab extends persistent {
    /** @var string Database table. */
    const string TABLE = 'vocabcoach_vocab';

    /**
     * Defines the properties of a vocab item.
     *
     * @return array
     */
    protected static function define_properties() {
        return [
            'front' => [
                'type' => PARAM_TEXT,
            ],
            'back' => [
                'type' => PARAM_TEXT,
            ],
            'createdby' => [
                'type' => PARAM_INT,
            ],
        ];
    }
}
