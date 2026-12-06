import { uiText } from './uiText'

export type VeratagAdminPage = 'general' | 'disclosures' | 'synchronization' | 'settings'

export const endpointKeys = [
  'settings',
  'verification-file',
  'pull-synchronization/run',
  'pull-synchronization/status',
  'raw-disclosures',
  'content-overview',
  'content-overview/page-urls',
  'render-script-sync/status',
  'render-script-sync/pull',
  'push-api',
  'push-api/enabled',
  'push-api/recent',
  'visitor-disclosure-language-settings',
  'unregister-from-channel',
  'host-setup',
]

export type VeratagAdminConfig = {
  channelDashboardUrl: string
  currentUserDisplayName: string
  currentPage: VeratagAdminPage
  formIcons: { selectChevron: string; server: string; userRound: string }
  iconsBaseUrl: string
  restApiBaseUrl: string
  endpointUrls: Readonly<Record<string, string>>
  authHeaders: Readonly<Record<string, string>>
  cmsDisplayName: string
  artifactKind: string
  assetBaseUrl: string
  userLanguage: string
  settingsPageUrl: string
  statusIcons: { failure: string; success: string }
  wordmarkUrl: string
}

export class DecodeError extends Error {
  constructor(field: string) {
    super(`Invalid response field: ${field}`)
    this.name = 'DecodeError'
  }
}

export function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

export function record(value: unknown, field: string): Record<string, unknown> {
  if (!isRecord(value)) throw new DecodeError(field)
  return value
}

export function str(value: unknown, field: string): string {
  if (typeof value !== 'string') throw new DecodeError(field)
  return value
}

function stringMap(value: unknown, field: string): Record<string, string> {
  return Object.fromEntries(
    Object.entries(record(value, field)).map(([key, val]) => [key, str(val, `${field}.${key}`)]),
  )
}

export function loadVeratagAdminConfig(): VeratagAdminConfig {
  if (!('veratagAdminConfig' in window)) throw new DecodeError('veratagAdminConfig')
  const c = record(window.veratagAdminConfig, 'veratagAdminConfig')
  const currentPage = c.currentPage
  if (
    currentPage !== 'general' &&
    currentPage !== 'disclosures' &&
    currentPage !== 'synchronization' &&
    currentPage !== 'settings'
  )
    throw new DecodeError('currentPage')
  const formIcons = record(c.formIcons, 'formIcons')
  const statusIcons = record(c.statusIcons, 'statusIcons')
  const endpointUrls = stringMap(c.endpointUrls, 'endpointUrls')
  for (const key of endpointKeys) {
    const value = endpointUrls[key]
    if (
      value === undefined ||
      new URL(value, window.location.href).origin !== window.location.origin
    )
      throw new DecodeError(`endpointUrls.${key}`)
  }
  const authHeaders = stringMap(c.authHeaders, 'authHeaders')
  // The add-on's own token and the host's form token, which the host checks on every POST.
  if (
    Object.keys(authHeaders).length !== 2 ||
    !authHeaders['X-Veratag-CSRF'] ||
    !authHeaders['X-CSRF-TOKEN']
  )
    throw new DecodeError('authHeaders')
  document.title = uiText.title
  return {
    channelDashboardUrl: str(c.channelDashboardUrl, 'channelDashboardUrl'),
    currentUserDisplayName: str(c.currentUserDisplayName, 'currentUserDisplayName'),
    currentPage,
    endpointUrls,
    authHeaders,
    cmsDisplayName: str(c.cmsDisplayName, 'cmsDisplayName'),
    artifactKind: str(c.artifactKind, 'artifactKind'),
    assetBaseUrl: str(c.assetBaseUrl, 'assetBaseUrl'),
    userLanguage: str(c.userLanguage, 'userLanguage'),
    formIcons: {
      selectChevron: str(formIcons.selectChevron, 'selectChevron'),
      server: str(formIcons.server, 'server'),
      userRound: str(formIcons.userRound, 'userRound'),
    },
    iconsBaseUrl: str(c.iconsBaseUrl, 'iconsBaseUrl'),
    restApiBaseUrl: str(c.restApiBaseUrl, 'restApiBaseUrl'),
    settingsPageUrl: str(c.settingsPageUrl, 'settingsPageUrl'),
    statusIcons: {
      failure: str(statusIcons.failure, 'failure'),
      success: str(statusIcons.success, 'success'),
    },
    wordmarkUrl: str(c.wordmarkUrl, 'wordmarkUrl'),
  }
}
