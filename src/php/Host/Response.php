<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Host;

use VeraTag\ExpressionEngine\Domain\{JsonObject,JsonCodec,DomainError};

final readonly class Response
{
    public static function json(JsonObject $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo JsonCodec::encode($data);
        exit;
    }
    public static function error(DomainError $error): never
    {
        self::json(new JsonObject(['code' => $error->errorCode,'message' => $error->getMessage(),'data' => new JsonObject(['status' => $error->httpStatus])]), $error->httpStatus);
    }
}
