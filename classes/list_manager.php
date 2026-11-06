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

namespace mod_vocabcoach;

use context_course;
use core\context\module;
use core\exception\moodle_exception;
use mod_vocabcoach\local\vocablist;

/**
 * Reads, edits and distributes the vocab items of a list.
 *
 * @package   mod_vocabcoach
 * @copyright 2026 onwards, Johannes Funk
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Johannes Funk
 */
class list_manager {
    /** @var vocablist The list being managed. */
    private vocablist $list;
    /** @var module The context of the activity the list belongs to. */
    private module $context;

    /**
     * Loads a list and checks that it belongs to the activity.
     *
     * @param int $listid ID of the list.
     * @param int $cmid Course module ID of the activity.
     * @throws moodle_exception If the list belongs to a different activity.
     */
    public function __construct(int $listid, int $cmid) {
        $list = new vocablist($listid);
        $context = module::instance($cmid);

        if ($list->get('cmid') !== $cmid) {
            throw new moodle_exception('listnotinactivity', 'mod_vocabcoach');
        }

        $this->list = $list;
        $this->context = $context;
    }

    /**
     * Returns the vocab items on the list.
     *
     * @return array[] Items with id, front and back.
     */
    public function get_vocabs(): array {
        global $DB;
        $query = "SELECT vocab.id AS id, front, back FROM {vocabcoach_vocab} vocab
            JOIN {vocabcoach_list_vocabs} lc ON lc.vocabid = vocab.id
            WHERE lc.listid = :listid";
        $params = ['listid' => $this->list->get('id')];

        $result = $DB->get_records_sql($query, $params);
        return array_map(
            fn($item) => [
                'id' => (int)$item->id,
                'front' => $item->front,
                'back' => $item->back,
            ],
            array_values($result)
        );
    }

    /**
     * Returns the list record.
     *
     * @return vocablist
     */
    public function get_list(): vocablist {
        return $this->list;
    }

    /**
     * Replaces the items on the list with the given ones, adding new and removing missing items.
     *
     * @param array[] $vocabs Items with front and back.
     * @return void
     */
    public function set_vocabs(array $vocabs): void {
        global $DB;
        $listid = $this->list->get('id');

        $idsfromform = [];
        $vm = new vocab_manager();
        foreach ($vocabs as $vocab) {
            $voc = $vm->get_or_create_vocab($vocab['front'], $vocab['back']);
            $idsfromform[] = (int) $voc->get('id');
        }

        $result = $DB->get_records('vocabcoach_list_vocabs', ['listid' => $listid]);
        $current = array_map(fn($record) => intval($record->vocabid), $result);

        $toadd = array_diff($idsfromform, $current);
        $toremove = array_diff($current, $idsfromform);

        if ($toadd) {
            $rows = array_map(
                fn($vocabid) => ['listid' => $listid, 'vocabid' => $vocabid],
                $toadd
            );
            $DB->insert_records('vocabcoach_list_vocabs', $rows);
        }
        if ($toremove) {
            [$insql, $params] = $DB->get_in_or_equal($toremove, SQL_PARAMS_NAMED);
            $params['listid'] = $listid;
            $DB->delete_records_select(
                'vocabcoach_list_vocabs',
                "listid = :listid AND vocabid $insql",
                $params
            );
        }
    }

    /**
     * Adds all items on the list to the box of all learners in the course.
     *
     * @return void
     */
    public function distribute_to_students(): void {
        global $DB;
        $cmid = $this->context->instanceid;

        $vocabids = array_column($this->get_vocabs(), 'id');
        if (!$vocabids) {
            return;
        }

        $vm = new vocab_manager();

        $students = get_enrolled_users($this->context->get_course_context(), 'mod/vocabcoach:learn');
        $transaction = $DB->start_delegated_transaction();
        try {
            foreach ($students as $student) {
                $vm->add_vocab_ids_to_user($vocabids, $cmid, $student->id);
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
    }
}
