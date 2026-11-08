/**
 * Box content page: lets the user remove single vocabulary items from their box.
 *
 * @module     mod_vocabcoach/viewbox
 * @copyright  2023 J. Funk <johannesfunk@outlook.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {deleteVocabFromUserAJAX} from "./repository";
import Notification from 'core/notification';

const Selectors = {
    actions: {
        removeVocab: '[data-action="mod_vocabcoach/delete_vocab_from_user"]'
    }
};

/**
 * Registers the click handler that removes a vocabulary item from the user's box.
 * @param {String} cmid The course module id.
 */
export function init(cmid) {
    document.addEventListener('click', e => {
        if (!(e.target instanceof Element)) {
            return;
        }
        const button = e.target.closest(Selectors.actions.removeVocab);
        if (button) {
            removeVocab(button, cmid);
       }
    });
}

/**
 * Removes a vocabulary item from the user's box.
 *
 * @param {Element} button The delete button that was cliked.
 * @param {Number} cmid The course module id.
 * @returns {Promise<Object>} Resolves with a success flag.
 */
async function removeVocab(button, cmid) {
    button.disabled = true;
    try {
        await deleteVocabFromUserAJAX(Number(button.dataset.vocabid), cmid);
        button.closest('tr').remove();
    } catch (err) {
        button.disabled = false;
        await Notification.exception(err);
    }
}

