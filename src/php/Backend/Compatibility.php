<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Domain\{Settings,JsonObject,CompatibilityStatus,DomainError};

final readonly class Compatibility
{
    public function __construct(private Backend $backend)
    {
    }

    public function check(Settings $settings): JsonObject
    {
        $ok = new JsonObject(['status' => CompatibilityStatus::OK->value,'message' => null]);
        if ($settings->apiKey === '') {
            return $ok;
        }
        try {
            $response = $this->backend->send($settings, Verb::GET, Endpoints::push());
            $error = $response->json();
            if (!$error->has('status')) {
                return $ok;
            }
            $status = match (trim($error->string('status'))) {
                'CMS_PLUGIN_UPDATE_REQUIRED'=>CompatibilityStatus::UPDATE_REQUIRED,'CMS_PLUGIN_DISABLED'=>CompatibilityStatus::DISABLED,default=>CompatibilityStatus::OK
            };
            if ($status === CompatibilityStatus::OK) {
                return $ok;
            }
            $message = $response->errorMessage ?? '';
            if ($message === '' && $response->successful() && $error->has('message') && is_string($error->get('message'))) {
                $message = trim(str_replace($settings->apiKey, '[redacted]', $error->string('message')));
            }
            if ($message === '') {
                $message = $status === CompatibilityStatus::UPDATE_REQUIRED ? 'This add-on version is no longer supported. Please update.' : 'This integration is currently disabled on the vera[tag] platform.';
            }
            return new JsonObject(['status' => $status->value,'message' => $message]);
        } catch (DomainError $error) {
            return $ok;
        }
    }
}
