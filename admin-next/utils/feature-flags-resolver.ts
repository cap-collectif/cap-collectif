import getRedisClient from './redis-client'
import { getEnv } from '../config'
import { FeatureFlags } from '../types'

export const defaultFeatureFlags: FeatureFlags = {
  private_media_read_enforcement: false,
  report_browers_errors_to_sentry: false,
  login_saml: false,
  oauth2_switch_user: false,
  votes_min: false,
  blog: false,
  calendar: false,
  login_facebook: false,
  privacy_policy: false,
  members_list: false,
  captcha: false,
  turnstile_captcha: false,
  captchetat: false,
  questionnaire_result: false,
  consent_external_communication: false,
  consent_internal_communication: false,
  newsletter: false,
  profiles: false,
  projects_form: false,
  project_trash: false,
  search: false,
  share_buttons: false,
  shield_mode: false,
  registration: false,
  phone_confirmation: false,
  reporting: false,
  themes: false,
  districts: false,
  user_type: false,
  votes_evolution: false,
  restrict_registration_via_email_domain: false,
  export: false,
  server_side_rendering: false,
  zipcode_at_register: false,
  consultation_plan: false,
  display_map: false,
  sso_by_pass_auth: false,
  allow_users_to_propose_events: false,
  secure_password: false,
  restrict_connection: false,
  shield_authorization_controls: false,
  shield_authorized_users_only: false,
  login_franceconnect: false,
  read_more: false,
  display_pictures_in_depository_proposals_list: false,
  external_project: false,
  multilangue: false,
  display_pictures_in_event_list: false,
  emailing: false,
  emailing_parameters: false,
  emailing_group: false,
  proposal_revisions: false,
  import_proposals: false,
  analytics_page: false,
  idf_project_header: false,
  project_admin: false,
  developer_documentation: false,
  export_legacy_users: false,
  graphql_query_analytics: false,
  noindex_on_profiles: false,
  indexation: false,
  twilio: false,
  remind_user_account_confirmation: false,
  login_cas: false,
  login_openid: false,
  public_api: false,
  sentry_log: false,
  versions: false,
  paper_vote: false,
  graphql_introspection: false,
  helpscout_beacon: false,
  api_sendinblue: false,
  organizations: false,
  moderation_comment: false,
  unstable__sonata_migration_to_admin_next: false,
  new_vote_step: false,
  new_new_vote_step: false,
  mediator: false,
  online_help: false,
  full_proposal_card: false,
  multi_consultations: false,
  collect_proposals_by_email: false,
  user_anonymization_automated: false,
  new_project_card: false,
  antivirus: false,
  vocal_contribution: false,
  mailjet_sandbox: false,
  new_project_page: false,
  homepage_nextjs: false,
  hub_api_green: false,
}

const getRedisFeatureFlagKey = (flag: string, host?: string) => {
  // Mirrors config/packages/{test/,}quandidate_toggle.yaml: the `test` Symfony env hardcodes the
  // `testfeature_toggle` Redis namespace (ignoring `%redis_prefix%`), every other env uses
  // `%redis_prefix%feature_toggle`. `SYMFONY_REDIS_PREFIX` alone can't tell a `capco.dev` request from a
  // `capco.test` one apart: the local `yarn dev` script (see package.json) hardcodes it to `dev`
  // regardless of which hostname served the request, since both are proxied to the same Next.js
  // process. `getEnv(host)` resolves the namespace from the request hostname.
  const namespace = getEnv(host) === 'test' ? 'testfeature_toggle' : `${process.env.SYMFONY_REDIS_PREFIX}feature_toggle`
  return `${namespace}__TOGGLE__${flag}`
}

export const decodePHPFlag = (encodedFlag: string): boolean => {
  return encodedFlag.includes(';i:2;')
}

const getFeatureFlags = async (host?: string): Promise<FeatureFlags> => {
  const redisClient = await getRedisClient()

  const featureFlags = { ...defaultFeatureFlags }

  for (const flag of Object.keys(featureFlags)) {
    const flagKey = getRedisFeatureFlagKey(flag, host)
    const encodedPHPFlag: string | null = await redisClient.get(flagKey)
    featureFlags[flag] = encodedPHPFlag ? decodePHPFlag(encodedPHPFlag) : !!encodedPHPFlag
  }

  return featureFlags
}

export default getFeatureFlags
