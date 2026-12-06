<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\ControlPanel\Routes;

use ExpressionEngine\Service\Addon\Controllers\Mcp\AbstractRoute;
use VeraTag\ExpressionEngine\Admin\Shell;

final class Synchronization extends AbstractRoute
{
    /** @param mixed $id The host passes the URL segment, which these screens do not use. */
    public function process($id = null): static
    {
        $this->setHeading('vera[tag]');
        $this->setBody((new Shell())->render('synchronization'));
        return $this;
    }
}
