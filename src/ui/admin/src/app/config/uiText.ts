export type UiText = {
  title: string
  compatibilityUnknown: string
  compatibilityFailure: string
  compatibilityChecking: string
  compatibilityTitle: string
  compatibilityUpdate: string
  hostText6: string
  contentCount: string
  hostText8: string
  hostText9: string
  channelOverview: string
  setupRequired: string
  welcomeIntro: string
  welcomeHeading: string
  welcomeConnect: string
  welcomeServe: string
  hostText20: string
  hostText21: string
  hostText22: string
  pushKeyIntro: string
  pushSite: string
  hostText25: string
  resetConfirm: string
  resetSuccess: string
  resetWarning: string
  resetFailure: string
  hostText30: string
  resetIntro: string
  hostText32: string
  hostText33: string
  hostText34: string
  verifyConnect: string
  hostText36: string
  hostText37: string
  languageSite: string
  hostText39: string
  pullDescription: string
  hostText41: string
  pullNext: string
  hostText43: string
}

export const uiText: UiText = {
  title: 'vera[tag] ExpressionEngine | Kladero',
  compatibilityUnknown: 'The add-on compatibility status could not be determined.',
  compatibilityFailure: 'Could not check add-on compatibility.',
  compatibilityChecking: 'Checking add-on compatibility',
  compatibilityTitle: 'Unable to verify add-on compatibility',
  compatibilityUpdate: 'This add-on version is no longer supported. Please update.',
  hostText6:
    'Below you can see the content items and their disclosure configurations currently registered in the local database of the vera[tag] ExpressionEngine add-on. These items are kept up to date through pull and push synchronization with the vera[tag] platform, while their AI content disclosures are managed in the vera[tag] dashboard.',
  contentCount: 'The local database of the vera[tag] ExpressionEngine add-on currently contains',
  hostText8:
    'In addition to storing content items and their AI content disclosures, the vera[tag] ExpressionEngine add-on also stores the vera[tag] render engine locally. The render engine is required to display AI content disclosures to visitors in their browsers, including the disclosure designs assigned through the applicable disclosure configurations.',
  hostText9:
    'The table below shows the render engines currently stored in the local database of the vera[tag] ExpressionEngine add-on.',
  channelOverview:
    'Below are the details registered on the vera[tag] platform for this ExpressionEngine site running the vera[tag] add-on.',
  setupRequired:
    'The vera[tag] ExpressionEngine add-on is not fully configured because no API key for connecting to the vera[tag] platform has been configured. To complete the connection between your ExpressionEngine site and the vera[tag] platform, follow the setup instructions on the vera[tag] dashboard and configure the required API key in the',
  welcomeIntro:
    'Welcome aboard! The vera[tag] ExpressionEngine add-on connects your ExpressionEngine site to the vera[tag] platform to automatically serve language-aware AI content disclosures to your visitors.',
  welcomeHeading: 'How the vera[tag] ExpressionEngine Add-on Works',
  welcomeConnect:
    'Once you connect the vera[tag] ExpressionEngine add-on to the corresponding channel in the vera[tag] platform, the add-on continuously synchronizes the AI content disclosures registered for that channel with the vera[tag] platform. For synchronization, the vera[tag] ExpressionEngine add-on either periodically pulls the latest AI content disclosure data from the vera[tag] platform or, if push synchronization is configured, receives updates from the vera[tag] platform whenever the relevant content disclosures change.',
  welcomeServe:
    'When a visitor requests a page on your site, the vera[tag] ExpressionEngine add-on delivers the applicable AI content disclosures in either the site’s primary language or the visitor’s preferred language, depending on the configured language settings. A disclosure is delivered in the selected language only if the applicable disclosure configuration provides the required disclosure information in that language.',
  hostText20:
    'A Pull Synchronization API key is unique to a specific channel and allows the vera[tag] ExpressionEngine add-on to securely retrieve the channel’s data from the vera[tag] platform. Once the site has been successfully verified using the verification file above, the API key is issued for that channel in the vera[tag] dashboard.',
  hostText21:
    'Configuring this API key is required because pull synchronization is the default method used by the vera[tag] ExpressionEngine add-on to retrieve data from the vera[tag] platform.',
  hostText22:
    'Once you save the Pull Synchronization API key using the button below, the vera[tag] ExpressionEngine add-on will begin synchronizing with the vera[tag] platform at regular intervals to retrieve data for the corresponding channel.',
  pushKeyIntro:
    'A Push Synchronization API Key is unique to a specific vera[tag] ExpressionEngine add-on installation and allows the vera[tag] platform to securely push data directly to the add-on, enabling live updates when channel data changes. Unlike pull synchronization, push synchronization is not mandatory. Therefore, configuring a Push Synchronization API Key is optional.',
  pushSite:
    'The vera[tag] platform pushes data to this ExpressionEngine site at the following URL and authenticates each push synchronization request using the Push Synchronization API Key (this URL must therefore remain publicly accessible):',
  hostText25: 'Remove add-on connection?',
  resetConfirm:
    'This removes the connection and push synchronization configuration, and permanently deletes all locally stored vera[tag] disclosures and API keys on this ExpressionEngine site. The add-on will be reset. This cannot be undone. Data on the vera[tag] platform is not deleted, except for its push configuration.',
  resetSuccess:
    'Successfully removed the connection between this vera[tag] ExpressionEngine add-on and the vera[tag] platform, including the push synchronization configuration on the vera[tag] platform.',
  resetWarning:
    'The connection was successfully removed from this vera[tag] ExpressionEngine add-on, but the vera[tag] platform did not confirm the corresponding removal. No data was removed from the vera[tag] platform. ',
  resetFailure: 'Failed to remove the connection from this vera[tag] ExpressionEngine add-on.',
  hostText30: 'Remove Add-on Connection to the vera[tag] Platform',
  resetIntro:
    'Remove the connection between this vera[tag] ExpressionEngine add-on and the vera[tag] platform. This also removes the push synchronization configuration. All locally stored vera[tag] data, including AI content disclosures and API keys, will be deleted from this ExpressionEngine site, and the vera[tag] ExpressionEngine add-on will be reset to its initial state, as if it had just been installed.',
  hostText32:
    "Except for the push synchronization configuration, this action does not delete any data from the vera[tag] platform. It only removes this ExpressionEngine site's local connection and associated data. To reconnect the vera[tag] ExpressionEngine add-on, configure a new Pull Synchronization API Key.",
  hostText33: 'Remove add-on connection',
  hostText34:
    'This verification file must remain publicly accessible at this URL because the vera[tag] platform periodically retrieves it to verify that you continue to have administrative access to the ExpressionEngine site.',
  verifyConnect:
    'To connect this ExpressionEngine site to the vera[tag] platform, vera[tag] must verify that you have administrative access to the site at the URL specified when the channel was created in the vera[tag] dashboard. To verify the site, host a verification file at',
  hostText36:
    'To host the verification file, enter your verification token below and let the vera[tag] ExpressionEngine add-on automatically create the required file under',
  hostText37:
    'The verification file must remain publicly accessible at this URL because the vera[tag] platform periodically retrieves it to verify that you continue to have administrative access to the ExpressionEngine site.',
  languageSite: "Serves AI content disclosures in your ExpressionEngine site's primary language.",
  hostText39:
    'To ensure that an AI content disclosure can always be served to visitors, you need to specify a fallback language. The fallback language is used whenever the required disclosure information is not available in the language selected by the current language mode. In visitor-preferred mode, it applies when the disclosure information is not available in the visitor’s preferred browser language. In site-preferred mode, it applies when the disclosure information is not available in the ExpressionEngine site’s primary language.',
  pullDescription:
    'The vera[tag] ExpressionEngine add-on regularly retrieves data from the vera[tag] platform (e.g., AI content disclosures) using the Pull Synchronization API Key to keep its local database synchronized.',
  hostText41:
    'A Pull Synchronization API Key is required to automatically synchronize the vera[tag] ExpressionEngine add-on with the vera[tag] platform. Please configure a Pull Synchronization API Key in the',
  pullNext: 'The vera[tag] ExpressionEngine add-on will perform the next pull synchronization at',
  hostText43:
    'Once configured, the vera[tag] platform pushes live data updates to the vera[tag] ExpressionEngine add-on, which updates its local database to keep the synchronized data up to date.',
}
