<?php

/**
 * @author Marco Daries, Alexander Langer (Source of ideas)
 * @copyright 2020-2026 Daries.info
 * @license Daries.info - Free License <https://daries.info/license/free.html>
 * @since 2.1.2
 */

use wcf\event\endpoint\ControllerCollecting;
use wcf\system\endpoint\controller\daries\weatherWarnings\DismissNotice;
use wcf\system\event\EventHandler;

return static function (): void {
    EventHandler::getInstance()->register(
        ControllerCollecting::class,
        static function (ControllerCollecting $event): void {
            $event->register(new DismissNotice());
        }
    );
};
