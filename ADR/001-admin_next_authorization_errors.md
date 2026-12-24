# ADR 001 - Gestion des accès refusés dans admin-next (403 / 404 / accueil)

## Contexte

Toutes les pages `admin-next/` passent par `withPageAuthRequired` (`admin-next/utils/withPageAuthRequired.ts`),
qui vérifie côté serveur que le viewer a une session exploitable et le rôle requis avant de rendre la page.
Avant cette décision, tout refus d'accès — pas de cookie, session Redis introuvable, session sans `viewer`
JSON, aucun rôle back-office, ou rôle insuffisant pour la page précise — passait par la même fonction
(`redirectOnError`), qui :
- levait une exception en développement (`throw`), affichant un message technique brut ("Failed to parse the
  JSON part of the session...") directement à l'écran ;
- redirigeait en production/QA vers une page `/admin-next/403` qui, faute de session, retombait sur un
  fallback minimaliste (`<h1>403 - Forbidden</h1>`, sans layout ni style).

Or, une bonne partie de ces cas ne sont pas des pannes. Côté PHP, `SessionWithJsonHandler::write()`
n'écrit un JSON `viewer` en session que si un utilisateur est authentifié — une session anonyme (visiteuse
jamais connectée) atterrit donc naturellement dans le même code que "session cassée". Rien ne permet de
distinguer fiablement les deux cas à cet endroit ; une vraie panne (Redis injoignable) échouerait de toute
façon ailleurs, via une exception non catchée, avant d'atteindre ce code.

Une première itération de cette décision distinguait, en plus du cas "rôle insuffisant", deux sous-cas
d'absence d'accès back-office : viewer jamais connecté (→ accueil) vs. viewer connecté mais sans aucun rôle
BO (→ une page `/admin-next/access-denied` dédiée, au layout front-office). À l'usage, cette distinction
s'est révélée sans intérêt côté produit : dans les deux cas le viewer n'a rien à faire dans le back-office,
et le renvoyer vers l'accueil est le comportement le plus simple. La page `/admin-next/access-denied` a donc
été supprimée.

Les pages dont la fonctionnalité dépend d'un feature flag (ex : `/admin-next/locales` et `multilangue`)
réagissaient chacune à leur manière quand le flag était désactivé et que l'URL était saisie directement :
redirection vers l'accueil public (`/`), redirection vers `/admin-next/dashboard`, ou page rendue dont les
queries GraphQL étaient refusées (erreur Relay à l'écran). `featuresRequired` dans `SideBarItems.json` ne sert
qu'à masquer l'entrée du menu.

## Décision

`withPageAuthRequired` distingue désormais deux situations de refus d'accès :

- **Aucun accès back-office exploitable**, quelle qu'en soit la raison — pas de cookie, pas de session
  Redis, session sans `viewer` (anonyme ou cassée, indifféremment ; rien ne permet de distinguer fiablement
  ces cas à cet endroit), ou viewer authentifié sans aucun rôle back-office → redirection vers la page
  d'accueil publique (`/`). Le viewer retombe directement sur l'expérience publique normale, sans passer par
  une page d'erreur back-office.
- **Rôle insuffisant pour la page précise demandée, mais viewer avec un accès back-office valide par
  ailleurs** (ex : project admin sur une page réservée aux super admins) → redirection vers `/admin-next/403`
  (`pages/admin-next/403.tsx`), qui rend le layout back-office habituel (sidebar/navbar). Cette page vit sous
  `/admin-next/...` et jamais à la racine, car le reverse-proxy ne route que ces chemins vers l'app Next.js.

Une page qui dépend d'un feature flag fonctionnel et ne fonctionne pas sans lui (ses queries ou mutations
exigent le flag, ou la page Sonata répondait 404) porte un garde explicite,
`withFeatureFlagRequired('<flag>', NOT_FOUND_PAGE_URL)`. Quand le flag est désactivé, il redirige vers
`/admin-next/404` (`pages/admin-next/404.tsx`) : « page introuvable » dans le layout back-office, avec un statut
404. Le rôle est vérifié avant le flag. Une page qui fonctionne sans son flag reste accessible par URL :
`featuresRequired` ne fait que masquer son entrée du menu.

Les flags de migration (`unstable__sonata_migration_to_admin_next`) ne sont pas concernés : leur garde
`withFeatureFlagRequired` renvoie vers la page Sonata équivalente, qui existe toujours.

Ces redirections sont systématiques, en développement comme en production — pas de `throw` en dev. Le
message technique original est conservé côté serveur (`console.error`) pour le diagnostic, mais n'est plus
affiché à l'écran.

## Alternatives considérées

- **Continuer à distinguer strictement "panne de session" (throw en dev) de "rôle insuffisant"
  (redirection)** : écarté — la plupart des cas de "panne" observés en pratique sont en réalité des sessions
  anonymes normales, donc cette distinction ne protège pas contre de vraies pannes (indétectables à cet
  endroit) et laissait le bug initial (page cassée en dev pour une simple visite anonyme) non résolu.
- **Une page `/admin-next/access-denied` dédiée (layout front-office) pour le viewer connecté sans rôle BO,
  distincte de l'accueil pour le viewer jamais connecté** : c'était la décision initiale ; écartée ensuite car cela modifiait le comportement en prod, alors que le ticket avait pour but de réparer le problème d'accès aux pages du BO sans le rôle nécessaire.
- **Une seule page `/403` à la racine avec le layout home** : écarté — le reverse-proxy ne route que
  `/admin-next/...` vers Next.js, tout le reste tombe sur Symfony.
- **Fonctionnalité désactivée : rediriger vers l'accueil public ou vers une page du back-office** : écarté — le
  viewer a bien accès au back-office, et il ne comprend pas pourquoi il atterrit ailleurs que sur l'URL demandée.
- **Fonctionnalité désactivée : `notFound: true` dans `getServerSideProps`** : écarté — Next.js rend alors
  `pages/404.tsx`, qui ne peut pas avoir de `getServerSideProps` et donc pas le layout back-office (il lui faut
  la session du viewer).
- **Fonctionnalité désactivée : vérifier tous les `featuresRequired` de `SideBarItems.json` dans
  `withPageAuthRequired`** : écarté — cela fermait aussi des pages qui fonctionnent sans leur flag (ex :
  `privacy-settings`, pour laquelle Sonata n'exigeait pas `privacy_policy`), faisait de `featuresRequired` un
  contrôle d'accès (un flag posé sur un groupe du menu aurait fermé toutes ses pages), et menait à la page
  introuvable depuis des liens encore affichés ailleurs (menu legacy, onglet « Événements » d'un projet).

## Conséquences

- ✅ Toute page `admin-next` protégée, visitée sans accès back-office exploitable (anonyme, session cassée,
  ou viewer sans aucun rôle BO), renvoie directement vers l'accueil public (`/`) — plus de stack trace
  technique affichée à l'écran, dev comme prod, et une seule page d'erreur back-office à maintenir
  (`/admin-next/403`).
- ⚠️ Ceci dévie du comportement Sonata (`access_control` envoyait anonyme et authentifié-sans-rôle vers le
  même template `error403.html.twig`, qui affiche un message d'erreur plutôt que de rediriger silencieusement
  vers l'accueil).
- ✅ Le message technique original reste loggé côté serveur pour le diagnostic.
- ⚠️ Toute nouvelle page `admin-next/` protégée par un rôle spécifique doit toujours avoir une entrée
  `rolesRequired` correcte dans `SideBarItems.json` pour que la restriction soit réellement appliquée (voir
  `REFONTE_SONATA.md`) — ce comportement préexistait et n'est pas modifié par cette décision.
- ✅ Les pages gardées par un flag fonctionnel affichent toutes la même page introuvable quand il est désactivé,
  au lieu de l'accueil public, du tableau de bord ou d'une erreur GraphQL.
- ⚠️ Le garde se pose page par page : une page qui ne fonctionne pas sans son flag et n'a pas de garde affiche
  des erreurs GraphQL en accès direct (voir `REFONTE_SONATA.md`).

## Statut

Validé

## Références

- `admin-next/utils/withPageAuthRequired.ts`
- `admin-next/pages/admin-next/403.tsx`
- `admin-next/pages/admin-next/404.tsx`
- `src/Capco/UserBundle/Security/SessionWithJsonHandler.php`
- `templates/bundles/TwigBundle/Exception/error403.html.twig`
- `REFONTE_SONATA.md`
