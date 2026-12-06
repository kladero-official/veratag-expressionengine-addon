<?php

declare(strict_types=1);

use ExpressionEngine\Service\Migration\Migration;
use VeraTag\ExpressionEngine\Host\Database;
use VeraTag\ExpressionEngine\Persistence\Schema;

final class CreateVeratag extends Migration
{
    public function up(): void
    {
        (new Schema())->create(new Database());
    }
    public function down(): void
    {
        (new Schema())->drop(new Database());
    }
}
