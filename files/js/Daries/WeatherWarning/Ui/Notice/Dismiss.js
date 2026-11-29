/**
 * Hides the weather warning notice on request, until a new warning is added to it.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.1.2
 */
define(["require", "exports", "WoltLabSuite/Core/Helper/Selector", "../../Api/Notices/DismissNotice"], function (require, exports, Selector_1, DismissNotice_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.setup = setup;
    function setup() {
        (0, Selector_1.wheneverFirstSeen)(".weatherWarningNotice__dismiss", (button) => {
            button.addEventListener("click", async () => {
                const notice = button.closest(".weatherWarningNotice");
                button.disabled = true;
                await (0, DismissNotice_1.dismissNotice)(notice.dataset.fingerprints.split(","));
                notice.remove();
            });
        });
    }
});
