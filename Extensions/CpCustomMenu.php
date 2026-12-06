<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Extensions;

use ExpressionEngine\Service\Addon\Controllers\Extension\AbstractRoute;
use ExpressionEngine\Service\CustomMenu\Menu;
use VeraTag\ExpressionEngine\Host\ExpressionEngine;
use VeraTag\ExpressionEngine\Host\NativeContext;

final class CpCustomMenu extends AbstractRoute
{
    public function process(Menu $menu): void
    {
        if (ExpressionEngine::permission()->isSuperAdmin() === true) {
            $menu->addItem('vera[tag]', (new NativeContext())->cpUrl('general'));
        }
    }
}
