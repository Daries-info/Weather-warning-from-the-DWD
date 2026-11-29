/**
 * Hides the weather warning notice until a new warning is added to it.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.1.2
 */
define(["require", "exports", "WoltLabSuite/Core/Ajax/Backend", "WoltLabSuite/Core/Api/Result"], function (require, exports, Backend_1, Result_1) {
    "use strict";
    Object.defineProperty(exports, "__esModule", { value: true });
    exports.dismissNotice = dismissNotice;
    async function dismissNotice(fingerprints) {
        const url = new URL(window.WSC_RPC_API_URL + "daries/weather-warnings/notice/dismiss");
        return (0, Result_1.fromInfallibleApiRequest)(() => {
            return (0, Backend_1.prepareRequest)(url).post({ fingerprints }).fetchAsJson();
        });
    }
});
