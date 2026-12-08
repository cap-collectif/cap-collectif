import type { IntlShape } from 'react-intl'

const messages: Record<string, { fr: string; en: string }> = {
  'check-the-checkboxes': {
    fr: '{num, plural, one {Cochez la case obligatoire pour continuer.} other {Cochez les cases obligatoires pour continuer.}}',
    en: '{num, plural, one {Check the required box to continue.} other {Check the required boxes to continue.}}',
  },
  'front.participation.required-checkbox': {
    fr: 'Cochez cette case pour continuer.',
    en: 'Check this box to continue.',
  },
  'global.requirements.first-names': { fr: 'Prénoms', en: 'First names' },
  'global.requirements.family-name': { fr: 'Nom de famille', en: 'Family name' },
  'global.requirements.franceconnect-imported': {
    fr: 'Récupéré par FranceConnect',
    en: 'Retrieved from FranceConnect',
  },
  'admin.requirements.requested-information': { fr: 'Informations demandées', en: 'Requested information' },
  'admin.requirements.add-checkbox': { fr: 'Ajouter une case à cocher', en: 'Add a checkbox' },
  'admin.requirements.add-usage-firstname': {
    fr: "Ajouter le champ « Prénom d'usage » (toujours facultatif)",
    en: 'Add the usual first name field (always optional)',
  },
  'admin.requirements.add-usage-lastname': {
    fr: "Ajouter le champ « Nom d'usage » (toujours facultatif)",
    en: 'Add the usual surname field (always optional)',
  },
  'front.participation.usage-firstname': { fr: "Prénom d'usage", en: 'Usual first name' },
  'front.participation.usage-lastname': { fr: "Nom d'usage", en: 'Usual surname' },
}

export const formatRequirementMessage = (intl: IntlShape, id: string, values?: Record<string, number>): string =>
  intl.formatMessage({ id, defaultMessage: messages[id]?.[intl.locale.startsWith('fr') ? 'fr' : 'en'] }, values)
