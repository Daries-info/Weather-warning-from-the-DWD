/**
 * Hides the weather warning notice until a new warning is added to it.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.1.2
 */

import { prepareRequest } from "WoltLabSuite/Core/Ajax/Backend";
import { fromInfallibleApiRequest } from "WoltLabSuite/Core/Api/Result";

export async function dismissNotice(fingerprints: string[]): Promise<[]> {
  const url = new URL(window.WSC_RPC_API_URL + "daries/weather-warnings/notice/dismiss");

  return fromInfallibleApiRequest(() => {
    return prepareRequest(url).post({ fingerprints }).fetchAsJson();
  });
}
