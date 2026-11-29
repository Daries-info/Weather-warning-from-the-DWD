/**
 * Hides the weather warning notice on request, until a new warning is added to it.
 *
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.1.2
 */

import { wheneverFirstSeen } from "WoltLabSuite/Core/Helper/Selector";
import { dismissNotice } from "../../Api/Notices/DismissNotice";

export function setup(): void {
  wheneverFirstSeen(".weatherWarningNotice__dismiss", (button: HTMLButtonElement) => {
    button.addEventListener("click", async () => {
      const notice = button.closest<HTMLElement>(".weatherWarningNotice")!;
      button.disabled = true;

      await dismissNotice(notice.dataset.fingerprints!.split(","));

      notice.remove();
    });
  });
}
