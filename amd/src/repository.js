/**
 * Web service calls used by the mod_vocabcoach modules.
 *
 * @module     mod_vocabcoach/repository
 * @copyright  2023 J. Funk <johannesfunk@outlook.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';


/**
 * Deletes a vocabulary list.
 *
 * @param {Number} listid The id of the list to delete.
 * @param {Number} cmid The id of the course module.
 * @returns {Promise} Resolves once the list has been deleted.
 */
export const deleteListAJAX = (
    listid, cmid
) => fetchMany([{
    methodname: 'mod_vocabcoach_delete_list',
    args: {
        'listid': listid,
        'cmid': cmid
    },
}])[0];

/**
 * Adds all vocabulary items of a list to a user's box.
 *
 * @param {Number} listid The id of the list to add.
 * @param {Number} cmid The course module id.
 * @returns {Promise} Resolves once the items have been added.
 */
export const addListToUserAJAX = (
    listid,
    cmid
) => fetchMany([{
    methodname: 'mod_vocabcoach_add_list_vocabs_to_user',
    args: {
        'listid': listid,
        'cmid': cmid
    },
}])[0];

/**
 * Adds a vocabulary list to the boxes of all participants of the activity.
 *
 * @param {Number} listid The id of the list to distribute.
 * @param {Number} cmid The course module id.
 * @returns {Promise} Resolves once the list has been distributed.
 */
export const distributeListAJAX = (
    listid,
    cmid
) => fetchMany([{
    methodname: 'mod_vocabcoach_distribute_list',
    args: {
        'listid': listid,
        'cmid': cmid
    },
}])[0];

/**
 * Removes a vocabulary item from the user's box.
 *
 * @param {Number} vocabid The id of the vocab item to be deleted from the user.
 * @param {Number} cmid The course module id.
 * @returns {Promise<Object>} Resolves with a success flag.
 */
export const deleteVocabFromUserAJAX = (
    vocabid,
    cmid) =>
    fetchMany([{
        methodname: 'mod_vocabcoach_delete_vocab_from_user',
        args: {
            vocabid,
            cmid
        },
    }])[0];

/**
 * Fetches the number of vocabulary items the whole course has practised.
 *
 * @param {Number} cmid The course module id.
 * @returns {Promise<Object>} Resolves with the total, or -1 if it is not available.
 */
export const getClassTotalAJAX = (
    cmid) =>
    fetchMany([{
        methodname: 'mod_vocabcoach_get_class_total',
        args: {
            'cmid': cmid
        },
    }])[0];

/**
 * Stores the user's preferred check mode.
 *
 * @param {Number} cmid The course module id.
 * @param {String} mode The check mode to store.
 * @returns {Promise} Resolves once the preference has been saved.
 */
export const setCheckModeAJAX = (
    cmid,
    mode
) => fetchMany([{
    methodname: 'mod_vocabcoach_set_checkmode',
    args: {
        cmid,
        mode,
    },
}])[0];

/**
 * Stores whether the user wants to receive email reminders.
 *
 * @param {Number} cmid The course module id.
 * @param {Boolean} enabled Whether reminders are enabled.
 * @returns {Promise} Resolves once the preference has been saved.
 */
export const setEmailNotificationsAJAX = (
    cmid,
    enabled
) => fetchMany([{
    methodname: 'mod_vocabcoach_set_email_notifications',
    args: {
        cmid,
        enabled,
    },
}])[0];