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

namespace mod_vocabcoach\table;

use core_table\local\filter\filterset;
use core_table\local\filter\integer_filter;

/**
 * Filters for the table of vocab lists.
 *
 * @package   mod_vocabcoach
 * @copyright 2026 onwards, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Johannes Funk
 */
class lists_table_filterset extends filterset {
    /**
     * Returns the filters the table needs: the course module.
     *
     * @return array
     */
    public function get_required_filters(): array {
        return [
            'cmid' => integer_filter::class,
        ];
    }

    /**
     * Returns the optional filters: whether to show only the user's own lists.
     *
     * @return array
     */
    public function get_optional_filters(): array {
        return [
            'ownlists' => integer_filter::class,
        ];
    }
}
