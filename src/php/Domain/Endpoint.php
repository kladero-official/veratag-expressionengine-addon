<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

enum Endpoint: string
{
    case SETTINGS = 'settings';
    case VERIFICATION_FILE = 'verification-file';
    case PULL_SYNCHRONIZATION_STATUS = 'pull-synchronization/status';
    case PULL_SYNCHRONIZATION_RUN = 'pull-synchronization/run';
    case RAW_DISCLOSURES = 'raw-disclosures';
    case CONTENT_OVERVIEW = 'content-overview';
    case CONTENT_OVERVIEW_PAGE_URLS = 'content-overview/page-urls';
    case RENDER_SCRIPT_SYNC_STATUS = 'render-script-sync/status';
    case RENDER_SCRIPT_SYNC_PULL = 'render-script-sync/pull';
    case PUSH_API = 'push-api';
    case PUSH_API_ENABLED = 'push-api/enabled';
    case PUSH_API_RECENT = 'push-api/recent';
    case VISITOR_DISCLOSURE_LANGUAGE_SETTINGS = 'visitor-disclosure-language-settings';
    case UNREGISTER_FROM_CHANNEL = 'unregister-from-channel';
    case HOST_SETUP = 'host-setup';
}
