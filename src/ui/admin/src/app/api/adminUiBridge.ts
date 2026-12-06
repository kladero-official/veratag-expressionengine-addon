import { loadVeratagAdminConfig, isRecord, DecodeError } from '../config/loadVeratagAdminConfig'

/** Mirrors the backend's ChannelVisitorDisclosureLanguageModeKey unique_name values exactly. */
export type ChannelVisitorDisclosureLanguageMode = 'visitor_preferred' | 'server_preferred'

/** Mirrors the backend's LanguageKey enum's bcp47 values exactly. */
export type SupportedDisclosureLanguage =
  | 'bg'
  | 'hr'
  | 'cs'
  | 'da'
  | 'nl'
  | 'en'
  | 'et'
  | 'fi'
  | 'fr'
  | 'de'
  | 'el'
  | 'hu'
  | 'ga'
  | 'it'
  | 'lv'
  | 'lt'
  | 'mt'
  | 'pl'
  | 'pt'
  | 'ro'
  | 'sk'
  | 'sl'
  | 'es'
  | 'sv'

export const SUPPORTED_DISCLOSURE_LANGUAGES: readonly SupportedDisclosureLanguage[] = [
  'bg',
  'hr',
  'cs',
  'da',
  'nl',
  'en',
  'et',
  'fi',
  'fr',
  'de',
  'el',
  'hu',
  'ga',
  'it',
  'lv',
  'lt',
  'mt',
  'pl',
  'pt',
  'ro',
  'sk',
  'sl',
  'es',
  'sv',
]

/**
 * The backend-ground-truth visitor disclosure language settings for this
 * channel, synced via /pull-synchronization. `hasBeenSynced` is false only before
 * the very first successful sync has ever populated these — the admin UI
 * must not show the editable section until this is true, since there is no
 * meaningful local default to show or edit before then.
 */
export type ChannelVisitorDisclosureLanguageSettings = {
  preferredMode: ChannelVisitorDisclosureLanguageMode | ''
  fallbackLanguageBcp47: SupportedDisclosureLanguage | ''
  hasBeenSynced: boolean
}

type SettingsResponse = {
  apiKey: string
  channelDashboardUrl: string
  channelDisplayName: string
  channelVisitorDisclosureLanguageSettings: ChannelVisitorDisclosureLanguageSettings
  compatibility: CompatibilityStatus
  hasConnectedSuccessfullyAtLeastOnce: boolean
  /** Setup checklist from hosts that need one-time setup; absent on hosts that do not. */
  hostSetup?: HostSetupStatus
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  veratagDashboardBaseUrl: string
}

/** Whether this plugin's own release is still accepted by the backend — see CompatibilityCheckApiService. */
export type CompatibilityStatus = {
  status: 'ok' | 'update_required' | 'disabled'
  message: string | null
}


type VerificationFileState = { exists: boolean; token: string; url: string }

export type HostSetupCheck = {
  id: string
  label: string
  state: 'ok' | 'warning' | 'action_required'
  detail: string
}

/** Host-provided setup checklist. The host words every string; the UI only renders them. */
export type HostSetupStatus = {
  title: string
  checks: HostSetupCheck[]
  actionLabel: string
  actionRequired: boolean
}

type PullSynchronizationAttemptStatus = {
  httpResponseCode: number
  httpStatusText: string
  message: string
  ok: boolean
  receivedDisclosureEntryCount: number | null
  statusSource: 'local-plugin' | 'remote-backend-response' | 'remote-http-protocol'
  updated_at: string
}

const EMPTY_PULL_SYNCHRONIZATION_STATUS: PullSynchronizationAttemptStatus = {
  httpResponseCode: 0,
  httpStatusText: '',
  message: '',
  ok: false,
  receivedDisclosureEntryCount: null,
  statusSource: 'local-plugin',
  updated_at: '',
}

type PullSynchronizationStatusResponse = {
  entryCount: number | null
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  nextPullSynchronizationAt: string | null
  storedContentCount: number
  storedContentSynchronizedAt: string | null
}

type PullSynchronizationRunResponse = PullSynchronizationStatusResponse & {
  batchId: number | null
  message: string
  ok: boolean
}

type SettingsUpdatePayload = {
  apiKey?: string
}

type RawRenderScriptStatus = {
  fileName: string
  requiredVersion: string
  cachedVersion: string | null
  lastFetchOk: boolean
  lastFetchErrorMessage: string | null
  lastFetchAt: string | null
}

type RenderScriptSyncStatusResponse = {
  ok: boolean
  message: string
  statuses: RawRenderScriptStatus[]
}

type RawIssue = {
  id: number | null
  reason: string
  impact: string
  message: string
  detectedAt: string | null
}

type RawEmbeddedPushApiStatus = {
  configured: boolean
  enabled: boolean
  hasSecret: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: string | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
}

type RawConfigurationEntry = {
  name: string
  issues: RawIssue[]
  placementRefs: string[]
  slots: Record<string, Record<string, { templateRef: string } | { custom: string }>>
}

type RawPlacementEntry = {
  name: string
  issues: RawIssue[]
  schema: { schemaName: string; schemaVersion: string }
  renderScript: { fileName: string; scriptReleaseVersion: string }
  rawParams: unknown
  slotBindings: Record<string, string>
}

type RawTextTemplateEntry = {
  name: string
  issues: RawIssue[]
  texts: Record<string, string>
}

type RawContentItem = {
  contentId: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  shouldBeDisclosed: boolean | null
  issues: RawIssue[]
}

type RawPage = { pageUrl: string; content: RawContentItem[] }

export type ContentOverviewIssue = RawIssue

export type ContentOverviewItem = {
  id: string
  pageUrl: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  configurationName: string | null
  isDisclosed: boolean | null
  issues: ContentOverviewIssue[]
}

export type ContentOverviewPage = {
  content: ContentOverviewItem[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

export type ContentOverviewPageUrlOption = { pageUrl: string; contentCount: number }

export type ContentOverviewSortField =
  | 'ADDED_ORDER'
  | 'CONTENT_TYPE'
  | 'DISCLOSURE_TYPE'
  | 'PAGE_URL'
export type ContentOverviewSortDirection = 'asc' | 'desc'

export type ContentOverviewQuery = {
  searchText: string
  contentTypes: readonly string[]
  disclosureTypes: readonly string[]
  pageUrls: readonly string[]
  isDisclosed: boolean | null
  issueImpacts: readonly string[]
  sortBy: ContentOverviewSortField | null
  sortDir: ContentOverviewSortDirection
  pageNumber: number
  pageSize: number
}

/** Mirrors the backend's CmsPluginChannelPathsDto — every value is a path relative to veratagDashboardBaseUrl. */
type RawChannelPaths = {
  channelDashboardPath: string
  channelDisclosureConfigurationsPath: string
  channelDisclosureTextTemplatesPath: string
  channelDisclosurePlacementsPath: string
  channelContentManagementPath: string
  channelSettingsPath: string
}

type RawDisclosuresResponse = {
  channelDetails: {
    displayName: string | null
    paths: RawChannelPaths
    pushApiStatus: RawEmbeddedPushApiStatus | null
  }
  configurations: Record<string, RawConfigurationEntry>
  placements: Record<string, RawPlacementEntry>
  textTemplates: Record<string, RawTextTemplateEntry>
  pages: RawPage[]
}

type PushApiStatus = {
  configured: boolean
  enabled: boolean
  endpointUrl: string | null
  hasCredential: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: 'SUCCESS' | 'FAILURE' | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
  /** The real, fixed public receiving route pushes are received at (see PushApiReceivingRouteRegistrar) — always present, independent of `configured`/`endpointUrl`. */
  receivingUrl: string
}

type PushReceivedLogEntry = {
  id: number
  receivedAt: string
  instruction: string
  ref: string | null
  appliedSuccessfully: boolean
  errorMessage: string | null
}

export type PushReceivedLogPage = {
  content: PushReceivedLogEntry[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

const EMPTY_PUSH_API_STATUS: PushApiStatus = {
  configured: false,
  enabled: false,
  endpointUrl: null,
  hasCredential: false,
  secretStub: null,
  lastPushAttemptAt: null,
  lastPushAttemptStatus: null,
  lastPushAttemptStatusMessage: null,
  lastSuccessfulPushAt: null,
  lastSuccessfulPushMessage: null,
  receivingUrl: '',
}

function dispatchSettingsUpdatedEvent(settings: SettingsResponse): void {
  window.dispatchEvent(
    new CustomEvent<SettingsResponse>('veratag:settings-updated', { detail: settings }),
  )
}

type Guard<T> = (value: unknown) => value is T
const isString: Guard<string> = (value): value is string => typeof value === 'string'
const isNumber: Guard<number> = (value): value is number =>
  typeof value === 'number' && Number.isFinite(value)
const isBoolean: Guard<boolean> = (value): value is boolean => typeof value === 'boolean'
const nullable =
  <T>(guard: Guard<T>): Guard<T | null> =>
  (value): value is T | null =>
    value === null || guard(value)
const arrayOf =
  <T>(guard: Guard<T>): Guard<T[]> =>
  (value): value is T[] =>
    Array.isArray(value) && value.every(guard)
const mapOf =
  <T>(guard: Guard<T>): Guard<Record<string, T>> =>
  (value): value is Record<string, T> =>
    isRecord(value) && Object.values(value).every(guard)
function isJson(value: unknown): boolean {
  return (
    value === null ||
    isString(value) ||
    isNumber(value) ||
    isBoolean(value) ||
    (Array.isArray(value)
      ? value.every(isJson)
      : isRecord(value) && Object.values(value).every(isJson))
  )
}
function isLanguage(value: unknown): value is ChannelVisitorDisclosureLanguageSettings {
  return (
    isRecord(value) &&
    (value.preferredMode === '' ||
      value.preferredMode === 'visitor_preferred' ||
      value.preferredMode === 'server_preferred') &&
    (value.fallbackLanguageBcp47 === '' ||
      SUPPORTED_DISCLOSURE_LANGUAGES.some((x) => x === value.fallbackLanguageBcp47)) &&
    isBoolean(value.hasBeenSynced)
  )
}
function isAttempt(value: unknown): value is PullSynchronizationAttemptStatus {
  return (
    isRecord(value) &&
    isNumber(value.httpResponseCode) &&
    isString(value.httpStatusText) &&
    isString(value.message) &&
    isBoolean(value.ok) &&
    nullable(isNumber)(value.receivedDisclosureEntryCount) &&
    (value.statusSource === 'local-plugin' ||
      value.statusSource === 'remote-backend-response' ||
      value.statusSource === 'remote-http-protocol') &&
    isString(value.updated_at)
  )
}
function isHostCheck(value: unknown): value is HostSetupCheck {
  return (
    isRecord(value) &&
    isString(value.id) &&
    isString(value.label) &&
    isString(value.detail) &&
    (value.state === 'ok' || value.state === 'warning' || value.state === 'action_required')
  )
}
function isHostSetup(value: unknown): value is HostSetupStatus {
  return (
    isRecord(value) &&
    isString(value.title) &&
    arrayOf(isHostCheck)(value.checks) &&
    isString(value.actionLabel) &&
    isBoolean(value.actionRequired)
  )
}
function isCompatibility(value: unknown): value is CompatibilityStatus {
  return (
    isRecord(value) &&
    (value.status === 'ok' || value.status === 'update_required' || value.status === 'disabled') &&
    nullable(isString)(value.message)
  )
}
export function isSettings(value: unknown): value is SettingsResponse {
  return (
    isRecord(value) &&
    // Development responses carry these as well; release builds remove the lines.
    isString(value.apiKey) &&
    isString(value.channelDashboardUrl) &&
    isString(value.channelDisplayName) &&
    isLanguage(value.channelVisitorDisclosureLanguageSettings) &&
    isCompatibility(value.compatibility) &&
    isBoolean(value.hasConnectedSuccessfullyAtLeastOnce) &&
    isAttempt(value.lastPullSynchronizationStatus) &&
    isString(value.veratagDashboardBaseUrl) &&
    (value.hostSetup === undefined || isHostSetup(value.hostSetup))
  )
}
function isVerification(value: unknown): value is { verificationFile: VerificationFileState } {
  return (
    isRecord(value) &&
    isRecord(value.verificationFile) &&
    isBoolean(value.verificationFile.exists) &&
    isString(value.verificationFile.token) &&
    isString(value.verificationFile.url)
  )
}
function isPullStatus(value: unknown): value is PullSynchronizationStatusResponse {
  return (
    isRecord(value) &&
    nullable(isNumber)(value.entryCount) &&
    isAttempt(value.lastPullSynchronizationStatus) &&
    nullable(isString)(value.nextPullSynchronizationAt) &&
    isNumber(value.storedContentCount) &&
    nullable(isString)(value.storedContentSynchronizedAt)
  )
}
function isPullRun(value: unknown): value is PullSynchronizationRunResponse {
  return (
    isRecord(value) &&
    nullable(isNumber)(value.batchId) &&
    isString(value.message) &&
    isBoolean(value.ok) &&
    isPullStatus(value)
  )
}
function isIssue(value: unknown): value is RawIssue {
  return (
    isRecord(value) &&
    nullable(isNumber)(value.id) &&
    isString(value.reason) &&
    isString(value.impact) &&
    isString(value.message) &&
    nullable(isString)(value.detectedAt)
  )
}
function isSlot(value: unknown): value is { templateRef: string } | { custom: string } {
  return (
    isRecord(value) &&
    ((isString(value.templateRef) && !('custom' in value)) ||
      (isString(value.custom) && !('templateRef' in value)))
  )
}
function isConfiguration(value: unknown): value is RawConfigurationEntry {
  return (
    isRecord(value) &&
    isString(value.name) &&
    arrayOf(isIssue)(value.issues) &&
    arrayOf(isString)(value.placementRefs) &&
    mapOf(mapOf(isSlot))(value.slots)
  )
}
function isPlacement(value: unknown): value is RawPlacementEntry {
  return (
    isRecord(value) &&
    isString(value.name) &&
    arrayOf(isIssue)(value.issues) &&
    isRecord(value.schema) &&
    isString(value.schema.schemaName) &&
    isString(value.schema.schemaVersion) &&
    isRecord(value.renderScript) &&
    isString(value.renderScript.fileName) &&
    isString(value.renderScript.scriptReleaseVersion) &&
    isJson(value.rawParams) &&
    mapOf(isString)(value.slotBindings)
  )
}
function isTextTemplate(value: unknown): value is RawTextTemplateEntry {
  return (
    isRecord(value) &&
    isString(value.name) &&
    arrayOf(isIssue)(value.issues) &&
    mapOf(isString)(value.texts)
  )
}
function isRawContent(value: unknown): value is RawContentItem {
  return (
    isRecord(value) &&
    isString(value.contentId) &&
    isString(value.contentType) &&
    isString(value.contentHtmlTag) &&
    isJson(value.contentDisplay) &&
    nullable(isString)(value.disclosureType) &&
    nullable(isString)(value.configurationRef) &&
    nullable(isBoolean)(value.shouldBeDisclosed) &&
    arrayOf(isIssue)(value.issues)
  )
}
function isRawPage(value: unknown): value is RawPage {
  return isRecord(value) && isString(value.pageUrl) && arrayOf(isRawContent)(value.content)
}
function isChannelPaths(value: unknown): value is RawChannelPaths {
  return (
    isRecord(value) &&
    isString(value.channelDashboardPath) &&
    isString(value.channelDisclosureConfigurationsPath) &&
    isString(value.channelDisclosureTextTemplatesPath) &&
    isString(value.channelDisclosurePlacementsPath) &&
    isString(value.channelContentManagementPath) &&
    isString(value.channelSettingsPath)
  )
}
function isEmbeddedPush(value: unknown): value is RawEmbeddedPushApiStatus {
  return (
    isRecord(value) &&
    isBoolean(value.configured) &&
    isBoolean(value.enabled) &&
    isBoolean(value.hasSecret) &&
    nullable(isString)(value.secretStub) &&
    nullable(isString)(value.lastPushAttemptAt) &&
    nullable(isString)(value.lastPushAttemptStatus) &&
    nullable(isString)(value.lastPushAttemptStatusMessage) &&
    nullable(isString)(value.lastSuccessfulPushAt) &&
    nullable(isString)(value.lastSuccessfulPushMessage)
  )
}
function isRawDisclosures(value: unknown): value is RawDisclosuresResponse {
  return (
    isRecord(value) &&
    isRecord(value.channelDetails) &&
    nullable(isString)(value.channelDetails.displayName) &&
    isChannelPaths(value.channelDetails.paths) &&
    nullable(isEmbeddedPush)(value.channelDetails.pushApiStatus) &&
    mapOf(isConfiguration)(value.configurations) &&
    mapOf(isPlacement)(value.placements) &&
    mapOf(isTextTemplate)(value.textTemplates) &&
    arrayOf(isRawPage)(value.pages)
  )
}
function isContentItem(value: unknown): value is ContentOverviewItem {
  return (
    isRecord(value) &&
    isString(value.id) &&
    isString(value.pageUrl) &&
    isString(value.contentType) &&
    isString(value.contentHtmlTag) &&
    isJson(value.contentDisplay) &&
    nullable(isString)(value.disclosureType) &&
    nullable(isString)(value.configurationRef) &&
    nullable(isString)(value.configurationName) &&
    nullable(isBoolean)(value.isDisclosed) &&
    arrayOf(isIssue)(value.issues)
  )
}
function isPage(value: Record<string, unknown>): boolean {
  return (
    isNumber(value.totalPages) &&
    isNumber(value.totalElements) &&
    isNumber(value.pageNumber) &&
    isNumber(value.pageSize) &&
    isBoolean(value.first) &&
    isBoolean(value.last) &&
    isNumber(value.numberOfElements) &&
    isBoolean(value.empty)
  )
}
function isContentPage(value: unknown): value is ContentOverviewPage {
  return isRecord(value) && isPage(value) && arrayOf(isContentItem)(value.content)
}
function isPageUrl(value: unknown): value is ContentOverviewPageUrlOption {
  return isRecord(value) && isString(value.pageUrl) && isNumber(value.contentCount)
}
function isPageUrls(value: unknown): value is { pageUrls: ContentOverviewPageUrlOption[] } {
  return isRecord(value) && arrayOf(isPageUrl)(value.pageUrls)
}
function isRenderStatus(value: unknown): value is RawRenderScriptStatus {
  return (
    isRecord(value) &&
    isString(value.fileName) &&
    isString(value.requiredVersion) &&
    nullable(isString)(value.cachedVersion) &&
    isBoolean(value.lastFetchOk) &&
    nullable(isString)(value.lastFetchErrorMessage) &&
    nullable(isString)(value.lastFetchAt)
  )
}
function isRenderResponse(value: unknown): value is RenderScriptSyncStatusResponse {
  return (
    isRecord(value) &&
    isBoolean(value.ok) &&
    isString(value.message) &&
    arrayOf(isRenderStatus)(value.statuses)
  )
}
function isPushStatus(value: unknown): value is PushApiStatus {
  return (
    isRecord(value) &&
    isBoolean(value.configured) &&
    isBoolean(value.enabled) &&
    nullable(isString)(value.endpointUrl) &&
    isBoolean(value.hasCredential) &&
    nullable(isString)(value.secretStub) &&
    nullable(isString)(value.lastPushAttemptAt) &&
    (value.lastPushAttemptStatus === null ||
      value.lastPushAttemptStatus === 'SUCCESS' ||
      value.lastPushAttemptStatus === 'FAILURE') &&
    nullable(isString)(value.lastPushAttemptStatusMessage) &&
    nullable(isString)(value.lastSuccessfulPushAt) &&
    nullable(isString)(value.lastSuccessfulPushMessage) &&
    isString(value.receivingUrl)
  )
}
function isReceipt(value: unknown): value is PushReceivedLogEntry {
  return (
    isRecord(value) &&
    isNumber(value.id) &&
    isString(value.receivedAt) &&
    isString(value.instruction) &&
    nullable(isString)(value.ref) &&
    isBoolean(value.appliedSuccessfully) &&
    nullable(isString)(value.errorMessage)
  )
}
function isReceiptPage(value: unknown): value is PushReceivedLogPage {
  return isRecord(value) && isPage(value) && arrayOf(isReceipt)(value.content)
}
function isUnregister(value: unknown): value is UnregisterFromChannelResult {
  return isRecord(value) && isBoolean(value.ok) && nullable(isString)(value.backendRemovalWarning)
}

async function requestAdminUiBridge<TResponse>(
  path: string,
  guard: Guard<TResponse>,
  init?: RequestInit,
): Promise<TResponse> {
  const config = loadVeratagAdminConfig()
  const [key, query] = path.split('?', 2)
  if (key === undefined) throw new DecodeError('endpoint')
  const exact = config.endpointUrls[key]
  if (exact === undefined) throw new DecodeError('endpoint URL')
  const url = new URL(exact, window.location.href)
  if (query !== undefined)
    new URLSearchParams(query).forEach((v, k) => url.searchParams.append(k, v))
  const response = await fetch(url, {
    ...init,
    credentials: 'same-origin',
    redirect: 'error',
    headers: { 'Content-Type': 'application/json', ...config.authHeaders },
  })
  const responseData: unknown = await response.json()
  if (!response.ok) {
    if (!isRecord(responseData) || typeof responseData.message !== 'string')
      throw new DecodeError('error response')
    throw new Error(responseData.message)
  }
  if (!guard(responseData)) throw new DecodeError(key)
  return responseData
}

export async function loadAdminSettings(): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', isSettings, { method: 'GET' })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateAdminSettings(
  payload: SettingsUpdatePayload,
): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', isSettings, {
    body: JSON.stringify(payload),
    method: 'POST',
  })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateVisitorDisclosureLanguageSettings(
  preferredMode: ChannelVisitorDisclosureLanguageMode,
  fallbackLanguageBcp47: SupportedDisclosureLanguage,
): Promise<ChannelVisitorDisclosureLanguageSettings> {
  return requestAdminUiBridge('visitor-disclosure-language-settings', isLanguage, {
    body: JSON.stringify({ preferredMode, fallbackLanguageBcp47 }),
    method: 'PUT',
  })
}

/** Runs the host's one-click setup action and returns the refreshed checklist. */
export async function runHostSetup(): Promise<HostSetupStatus> {
  return requestAdminUiBridge('host-setup', isHostSetup, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadVerificationFile(): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', isVerification, { method: 'GET' })
}
export async function configureVerificationFile(
  verificationFileToken: string,
): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', isVerification, {
    body: JSON.stringify({ verificationFileToken }),
    method: 'POST',
  })
}
export async function removeVerificationFile(): Promise<{
  verificationFile: VerificationFileState
}> {
  return requestAdminUiBridge('verification-file', isVerification, { method: 'DELETE' })
}

export async function runPullSynchronization(): Promise<PullSynchronizationRunResponse> {
  return requestAdminUiBridge('pull-synchronization/run', isPullRun, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPullSynchronizationStatus(): Promise<PullSynchronizationStatusResponse> {
  return requestAdminUiBridge('pull-synchronization/status', isPullStatus, { method: 'GET' })
}
export async function loadRawDisclosures(): Promise<RawDisclosuresResponse> {
  return requestAdminUiBridge('raw-disclosures', isRawDisclosures, { method: 'GET' })
}

function buildContentOverviewQueryString(query: ContentOverviewQuery): string {
  const params = new URLSearchParams()
  if (query.searchText.trim() !== '') params.set('searchText', query.searchText.trim())
  for (const contentType of query.contentTypes) params.append('contentType[]', contentType)
  for (const disclosureType of query.disclosureTypes)
    params.append('disclosureType[]', disclosureType)
  for (const pageUrl of query.pageUrls) params.append('pageUrl[]', pageUrl)
  if (query.isDisclosed !== null) params.set('isDisclosed', String(query.isDisclosed))
  for (const issueImpact of query.issueImpacts) params.append('issueImpact[]', issueImpact)
  if (query.sortBy !== null) {
    params.set('sortBy', query.sortBy)
    params.set('sortDir', query.sortDir)
  }
  params.set('pageNumber', String(query.pageNumber))
  params.set('pageSize', String(query.pageSize))
  return params.toString()
}

export async function loadContentOverviewPage(
  query: ContentOverviewQuery,
): Promise<ContentOverviewPage> {
  return requestAdminUiBridge(
    `content-overview?${buildContentOverviewQueryString(query)}`,
    isContentPage,
    {
      method: 'GET',
    },
  )
}

export async function loadContentOverviewPageUrls(): Promise<{
  pageUrls: ContentOverviewPageUrlOption[]
}> {
  return requestAdminUiBridge('content-overview/page-urls', isPageUrls, { method: 'GET' })
}

export async function loadRenderScriptSyncStatus(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/status', isRenderResponse, { method: 'GET' })
}
export async function runRenderScriptSync(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/pull', isRenderResponse, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadPushApiStatus(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', isPushStatus, { method: 'GET' })
}
export async function configurePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', isPushStatus, { body: JSON.stringify({}), method: 'PUT' })
}
export async function setPushApiEnabled(enabled: boolean): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api/enabled', isPushStatus, {
    body: JSON.stringify({ enabled }),
    method: 'PATCH',
  })
}
export async function removePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', isPushStatus, { method: 'DELETE' })
}

export type UnregisterFromChannelResult = {
  ok: boolean
  backendRemovalWarning: string | null
}

/**
 * Tells the backend to remove this channel's push API configuration, then
 * resets this plugin's own local state back to exactly how it was on a
 * fresh install — same local reset an authenticated CHANNEL_DELETE push
 * from the backend would trigger. After this resolves, every other
 * settings/status value this admin UI holds is stale and the page should
 * reload or re-fetch everything from scratch.
 */
export async function unregisterFromChannel(): Promise<UnregisterFromChannelResult> {
  return requestAdminUiBridge('unregister-from-channel', isUnregister, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPushReceivedLogPage(
  pageNumber: number,
  pageSize: number,
): Promise<PushReceivedLogPage> {
  return requestAdminUiBridge(
    `push-api/recent?pageNumber=${encodeURIComponent(String(pageNumber))}&pageSize=${encodeURIComponent(String(pageSize))}`,
    isReceiptPage,
    { method: 'GET' },
  )
}
export async function loadPushReceivedLog(limit = 50): Promise<PushReceivedLogEntry[]> {
  const page = await loadPushReceivedLogPage(1, limit)
  return page.content
}

export { EMPTY_PUSH_API_STATUS, EMPTY_PULL_SYNCHRONIZATION_STATUS }
export type {
  PullSynchronizationStatusResponse,
  PushApiStatus,
  PushReceivedLogEntry,
  RawChannelPaths,
  RawConfigurationEntry,
  RawContentItem,
  RawDisclosuresResponse,
  RawEmbeddedPushApiStatus,
  RawIssue,
  RawPage,
  RawPlacementEntry,
  RawRenderScriptStatus,
  RawTextTemplateEntry,
  RenderScriptSyncStatusResponse,
  SettingsResponse,
  PullSynchronizationRunResponse,
  PullSynchronizationAttemptStatus,
  VerificationFileState,
}
