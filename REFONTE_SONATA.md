Ce document sert à centraliser les informations pour les refontes des pages sonata.
Il a vocation à être complété et utilisé par les outils IA, et doit être supprimé lorsque sonata aura été intégralement supprimé du projet.

Il peut être incrémenté et complété au fil des refontes si nécessaire.
Il sert à lister les étapes / informations nécessaires / utiles à ces refontes.

**Consigne pour les outils IA** : après chaque retour/correction de l'utilisateurice pendant une migration
(pas seulement quand c'est explicitement demandé), vérifier si ce retour révèle une information générique et
réutilisable pour de futures migrations — si oui, l'ajouter ici. Ne pas attendre la fin de la tâche ni une
demande explicite de mise à jour de la doc pour faire cette vérification.

**Consigne pour les outils IA, en fin de refonte** : avant de rendre la main à l'utilisatrice, relire ce
document **en intégralité** (« Pièges connus » compris) et vérifier, point par point, sur tout le diff de la
PR, qu'aucune consigne n'a été ignorée ou mal appliquée. Corriger ce qui peut l'être, et signaler le reste dans
le compte rendu final.

## Contexte général

Toutes les pages d'administration encore construites avec Sonata (`src/Capco/AdminBundle/`, routes
`/admin/capco/...`) doivent progressivement être migrées vers `admin-next/` (Next.js 14 + TypeScript +
Relay + `@cap-collectif/ui`). La migration se fait **page par page, une PR par page**, en réutilisant au
maximum les patterns déjà en place dans `admin-next/` plutôt qu'en inventant de nouvelles conventions.

Ce document couvre aussi les pages du back-office **déjà écrites en React mais pas en Next.js** : une route
Symfony sous `/admin/...` rend un template Twig du layout Sonata qui monte un composant de
`frontend/js/startup/` via `react_render_component`. Elles suivent la même méthodologie, le même feature flag et
la même recette de nettoyage, avec les écarts décrits dans la section « Variante : page React legacy servie par
Symfony ».

### Widgets flottants

Lorsque le beacon Help Scout est activé, il occupe le coin inférieur droit. Pour une page avec un CTA
persistant aligné à droite en bas du formulaire, réserver **69 px à droite** (widget de 61 px + marge de 8 px)
afin que le CTA reste accessible. Vérifier ce cas avec le beacon activé avant de finaliser la page.

## Méthodologie pour migrer une page Sonata

1. **Identifier la Sonata Admin class** correspondante dans `src/Capco/AdminBundle/Admin/` (ex:
   `ProjectTypeAdmin.php`) pour lister : les champs affichés en liste, les champs éditables en formulaire,
   les actions disponibles (create/edit/delete/batch), et les éventuelles règles métier dans
   `postUpdate`/`postPersist`/`prePersist` (invalidation de cache, etc.) à ne pas perdre lors de la migration.
   Si l'Admin class déclare `getExportFormats()`, Sonata affiche un bouton d'export : vérifier qu'il fonctionne
   (`GET /admin/capco/app/<entité>/export?format=csv` avec une session admin) et demander à l'utilisateurice s'il
   faut le reprendre. Si oui, ne pas pointer vers la route Sonata (supprimée au nettoyage) : créer une route
   Symfony dédiée (`@Security("is_granted('ROLE_ADMIN')")`, `ActionLogger::logExport()` puisque l'export contient
   des données personnelles) et l'appeler depuis Admin Next avec `downloadCSV()` (`@utils/download-csv`). Voir
   `NewsletterSubscriptionExportController.php`. `downloadCSV()` lit le nom de fichier par un simple
   `split('=')` sur `Content-Disposition` : garder un nom sans caractère qui forcerait des guillemets.
   **Si l'utilisatrice veut le même fichier que l'existant**, reproduire l'exporteur Sonata : colonnes = champs
   mappés de l'entité dans l'ordre Doctrine (`ModelManager::getExportFields()`, sauf si l'Admin surcharge
   `configureExportFields()`), en-tête = chaque nom de champ passé dans `trans($champ, [], 'CapcoAppBundle')`
   (seuls quelques-uns ont une traduction, ex: `title` → « Intitulé »), dates au format `r`, booléens bruts
   (`fputcsv` écrit `1` ou une chaîne vide), séparateur `;`, sans BOM, nom `export_<entité>_Y_m_d_H_i_s.csv`. Le
   fichier suit les filtres de la liste (le bouton Sonata les transmet) et la restriction de `createQuery()` :
   passer la recherche en paramètre. Vérifier avec `cmp` contre `/admin/capco/app/<entité>/export?format=csv`
   avec la même session. Voir `OpinionAdminExportController.php`. Si la liste Admin Next ne trie pas comme Sonata
   (ex: arguments par date de création, Sonata par date de modification), l'export suit le tri de la nouvelle liste :
   comparer alors les deux fichiers triés (`sort`) plutôt qu'avec `cmp`. Tester aussi chaque format proposé par
   Sonata avant de demander lesquels reprendre : sur les arguments, `json` et `xml` répondaient 500 et seul le CSV
   a été repris.
   Cette règle concerne l'exporteur générique. Si le contrôleur surcharge `exportAction()` pour servir un fichier
   produit par une commande ou un cron, vérifier si la liste influence réellement son contenu. Réutiliser le
   générateur et le périmètre existants. Si le fichier peut être en attente, la route dédiée peut répondre en
   JSON avec un statut 202. `downloadCSV()` affiche alors le message d'attente au lieu de télécharger un fichier.
   Réserver le statut 202 à une génération en attente. Vérifier le code de sortie de la commande synchrone
   et renvoyer une erreur HTTP si la génération échoue.
   Pour vérifier un seuil de bascule sans gonfler les fixtures, simuler le décompte dans un test HTTP
   et utiliser un chemin d'export temporaire. Vérifier le statut 202 avant la génération et le
   téléchargement du CSV une fois le fichier présent.
   Vérifier aussi l'export après expiration de la session. Une redirection suivie par `fetch` peut renvoyer
   l'accueil en HTML avec un statut 200. `downloadCSV()` traite cette réponse comme une erreur.
   Les champs d'une entité de traduction (`*Translation`, ex: le titre d'une section) ne figurent pas dans le fichier
   Sonata, qui ne lit que les champs mappés de l'entité elle-même : ne pas les ajouter pour un export « identique ». De
   même, un filtre Sonata déclaré sur un champ traduit (`->add('title')` dans `configureDatagridFilters`) répond 500 :
   le vérifier avant de chercher à reproduire son comportement.
   L'export générique Sonata (`/admin/capco/app/<entité>/export`) n'est appelé que depuis la liste Sonata : en mode
   « avec feature flag », ne rien supprimer, il disparaîtra avec la classe Admin lors de la PR de nettoyage.
   `getFeatures()` dans la classe Admin ne protège pas la page : `FeaturesCategoryResolver::isAdminEnabled()`
   (fonction Twig `is_admin_enabled`) ne sert qu'à masquer les entrées du dashboard/menu Sonata. Ne pas en déduire
   une condition `hasFeatureFlag()` à reproduire sur la page ou la query.
2. **Identifier l'entité Doctrine** associée (`src/Capco/AppBundle/Entity/`) pour connaître les champs réels
   et savoir si l'entité est traduisible (présence d'une entité `*Translation` / `TranslatableTrait`) ou non.
   **Vérifier aussi que chaque champ édité par Sonata est bien lu par le front public** : l'entité peut avoir
   des champs proches (ex: `Page::cover` et `Page::media`). Sur les pages personnalisées, Sonata éditait
   `cover` (image réseaux sociaux) mais la page publique Next.js lisait `media` depuis sa migration : l'image
   saisie n'avait plus d'effet. Signaler ce genre d'écart à l'utilisateurice avant de choisir le champ à
   éditer, plutôt que de reproduire un champ mort.
   **Chercher aussi les règles portées par l'entité, invisibles dans la classe Admin** : contraintes de classe
   (`@CapcoAssert\HasAuthor()` rend l'auteur d'une `Answer` obligatoire alors qu'`AnswerAdmin` ne le dit pas),
   `Resources/config/validation.yml`, et listeners Doctrine qui calculent un champ à l'enregistrement (ex:
   `Publishable\DoctrineListener::prePersist` publie une contribution créée : « Publié » en lecture seule dans
   Sonata ne veut pas dire « jamais publié »). Valider l'entité avec le `ValidatorInterface` dans la mutation
   reproduit les contraintes du formulaire Sonata.
   **Champ déjà édité par une autre page Admin Next : ne jamais le rapatrier.** Les codes personnalisés
   (`global.site.embed_js`, `*.customcode`… liste dans `CustomCodeVersioningService::ALLOWED_KEYNAMES`) sont édités
   avec un historique de versions sur `/admin-next/custom-code` : les éditer aussi dans la refonte contournerait cet
   historique. Retirer le champ de la page refondue, sans poser la question ; un bloc ou un accordéon qui ne
   contenait que lui (ex: « Avancée » de la page d'inscription, qui ne contenait que `registration.customcode`)
   disparaît avec lui. Le signaler dans le compte rendu final et dans le « Reste » de la page dans l'inventaire.
   - **Valider les valeurs reçues avant de toucher à l'entité** quand un setter modifie une autre entité gérée
     (ex: `Argument::setOpinion()` ajoute l'argument à la collection de la proposition, en `cascade persist`) :
     `$validator->validatePropertyValue(objectOrClass: Argument::class, propertyName: 'body', value: $body)` pour
     chaque champ, puis les setters. Sinon une entrée refusée reste dans l'unité de travail, et une autre mutation
     de la même requête GraphQL l'enregistre à son `flush()`. Le test Jest API envoie deux mutations dans une
     requête, une refusée et une acceptée, puis relit l'objet (voir `manageOpinionAdmin.js`).
   - **Déplacer un enfant vers un autre parent** (ex: un argument vers une autre proposition) : ne pas le retirer
     de la collection de l'ancien parent si elle a `orphanRemoval=true`, Doctrine le supprimerait au `flush()`.
     Changer seulement le parent de l'enfant.
   - **Un choix proposé par un select Sonata peut être refusé par l'entité** : le type « Avis »
     (`Argument::TYPE_SIMPLE`) était proposé, mais `@Assert\Choice({0, 1})` le rejetait. Ne proposer que les
     valeurs acceptées par les contraintes et par l'énum GraphQL (`ArgumentValue` : `FOR`, `AGAINST`).
3. **Vérifier l'existant GraphQL** (`schema.internal.graphql` + `src/Capco/AppBundle/Resources/config/graphql/internal/`) :
   - Le type GraphQL existe-t-il déjà ? Est-il exposé en connection paginée (`XConnection`) ou en simple liste (`[X!]!`) ?
   - Les mutations `create`/`update`/`delete` existent-elles déjà ? Si non, il faudra les créer en suivant le
     pattern `Create/Update/DeleteUserTypeMutation` (voir `src/Capco/AppBundle/GraphQL/Mutation/`), avec le
     trio Input/Payload YAML + classe PHP + déclaration dans `InternalMutation.types.yaml` (voir AGENTS.md).
   - Le type est-il enregistré dans `GlobalIdResolver::AVAILABLE_TYPES` (nécessaire pour une query `node(id:)`,
     utile pour une page d'édition dédiée à `?id=`) ?
4. **Vérifier et reproduire les restrictions d'accès d'origine — ne jamais se contenter du check générique
   par défaut.** Sonata protège l'intégralité de `/admin/*` via une règle globale dans
   `config/packages/security.yaml` (`access_control: [{ path: ^/admin, roles: ROLE_ADMIN }]`, parfois affinée
   par des règles plus spécifiques au-dessus) — cette protection est **invisible dans la classe Admin
   elle-même**, il faut donc systématiquement vérifier `security.yaml` en plus de l'Admin class pour connaître
   le rôle réellement exigé par la page d'origine (`ROLE_ADMIN`, `ROLE_SUPER_ADMIN`, `ROLE_PROJECT_ADMIN`...).
   Une fois ce rôle identifié, s'assurer qu'il est bien reproduit côté `admin-next` :
   - `withPageAuthRequired` (utilisé par toutes les pages `admin-next`) **n'est pas équivalent** à
     `ROLE_ADMIN` : il autorise admin **OU** project admin **OU** organization member **OU** mediator — un
     périmètre bien plus large. L'utiliser seul ne suffit donc **pas** à protéger une page qui, sous Sonata,
     exigeait strictement `ROLE_ADMIN` (ou plus).
   - `rolesRequired` dans `SideBarItems.json` pilotait historiquement **seulement l'affichage du menu**
     (voir `SideBar.utils.ts`/`getSideBarItemsFiltered`), pas un contrôle d'accès — une utilisatrice qui
     connaît l'URL directe pouvait contourner ce filtre. **Ce n'est plus le cas** : `withPageAuthRequired`
     (dans `admin-next/utils/withPageAuthRequired.ts`) relit désormais lui-même le `rolesRequired` de la
     page demandée dans `SideBarItems.json` (via son URL) et l'applique côté serveur, en plus du check
     générique. **Résultat : aucune page n'a rien à faire de spécial** — `export const getServerSideProps =
     withPageAuthRequired` suffit partout, comme avant. Il suffit que l'entrée `rolesRequired` de la page
     dans `SideBarItems.json` soit correcte (`["admin"]` ou `["superAdmin"]`) pour que la restriction soit
     réellement appliquée, pas seulement visuelle. Le rôle effectif d'une page est l'**union** de son propre
     `rolesRequired` et de celui de son groupe englobant (ex: le groupe "Utilisateurs" est `["admin"]`, donc
     `/admin-next/user-types` est protégée même si son propre `rolesRequired` est `[]`) — ça correspond à ce
     que le menu affiche réellement (un item n'est visible que si le groupe **et** l'item l'autorisent).
     ⚠️ La correspondance se fait sur l'URL exacte : une page qui n'est pas elle-même une entrée du menu
     (ex: le formulaire de création/édition `/admin-next/theme`, atteint depuis la liste `/admin-next/themes`)
     n'hérite d'**aucun** rôle par défaut. Il faut l'ajouter dans `relatedHrefs` de l'item de menu
     correspondant (`"relatedHrefs": ["/admin-next/theme"]`) pour qu'elle reçoive les mêmes restrictions.
     Sinon, `withPageAuthRequired` n'applique que le contrôle générique (admin, project admin, membre
     d'organisation ou médiateur) : un project admin voit le squelette de la page, et seules les queries et
     mutations (`access: hasRole('ROLE_ADMIN')`) le bloquent, avec des erreurs GraphQL au lieu de la page 403.
     Dans tous les cas, protéger aussi le GraphQL de la page.
     - `withPageAuthRequired` gère aussi, automatiquement, le cas où le viewer n'a pas (ou plus) accès à la
       page demandée — **rien à faire dans la page migrée**. Deux redirections possibles, chacune vers une
       page qui doit vivre sous `/admin-next/` et jamais à la racine (le reverse-proxy ne route que ces
       chemins vers l'app Next.js, tout le reste tombe sur Symfony) :
       - rôle insuffisant pour cette page précise, mais accès back-office valide par ailleurs →
         `/admin-next/403` (layout back-office).
       - aucun accès back-office exploitable (non connectée, ou connectée sans rôle BO) → page d'accueil
         publique (`/`).
       Voir `ADR/001-admin_next_authorization_errors.md` pour le détail et la justification de cette
       distinction.
   - **Page qui dépend d'un feature flag fonctionnel** (ex: `members_list` pour les réglages de la page
     membres) : `featuresRequired` dans `SideBarItems.json` ne fait que masquer l'entrée du menu, l'URL reste
     accessible. Si la page ne fonctionne pas sans le flag (ses queries ou mutations exigent
     `hasFeatureFlag(...)`, ou la page Sonata répondait 404), la protéger avec
     `withFeatureFlagRequired('<flag>', NOT_FOUND_PAGE_URL)` : un accès direct affiche alors la page introuvable
     du back-office (`/admin-next/404`, avec le menu). Si la page fonctionne sans le flag, ne pas ajouter de
     garde. Voir `pages/admin-next/member-settings.tsx` et l'ADR 001.
   - **Contrôle d'accès par objet fait dans le contrôleur Sonata** : certaines pages (ex: édition d'une campagne
     d'emailing, ancien `EmailingCampaignController`) vérifient un voter sur l'objet (`EmailingCampaignVoter::VIEW`) avant
     de rendre un composant React. Ce contrôle disparaît avec le contrôleur : vérifier que la query utilisée par la
     page Admin Next le refait. `node(id:)` (`GlobalIdResolver::viewerCanSee`) renvoie par défaut **n'importe quel**
     objet à n'importe quel viewer, sauf pour les entités traitées explicitement (`canDisplay`,
     `ViewerPermissionInterface`). Pour une entité `Ownerable`, exposer la règle du voter en méthode statique
     publique et l'appeler dans `viewerCanSee` (voir `EmailingCampaignVoter::viewerCanView`) plutôt que de la
     dupliquer, puis couvrir le refus par un test Jest API (`node` à `null` pour un viewer non autorisé). La page
     affiche alors son message « page introuvable » pour un objet inconnu comme pour un objet interdit.
     Si l'objet est public par ailleurs (ex: un questionnaire, que le front-office affiche à tout visiteur), ne pas
     restreindre `viewerCanSee` : exposer un champ `viewerCanEdit: Boolean!` résolu par le voter
     (`QuestionnaireViewerCanEditResolver`), et afficher « page introuvable » quand il vaut `false`. Le test Jest API
     couvre les deux réponses, par viewer (`Questionnaire_viewerCanEdit.js`).
   - **Liste Sonata filtrée par `createQuery()`** dans la classe Admin (ex: `OpinionAdmin` : un super admin voit
     tout, un autre admin seulement les contributions des projets visibles par les administrateurs ou de ses projets
     privés) : reproduire ce filtre dans le repository de la query de liste et de l'export, et le vérifier avec deux
     comptes (un test Jest API par viewer). Pour une condition sur une relation multiple (auteurs du projet),
     utiliser un `EXISTS` plutôt qu'une jointure, pour que la limite SQL compte des entités et non des lignes. Les
     actions `edit`/`delete` du contrôleur peuvent être moins restreintes que la liste (ex: `canDisplay()` vrai pour
     tout admin) : reproduire chaque règle telle quelle, sans aligner l'une sur l'autre. Voir
     `OpinionRepository::getAdminQueryBuilder()`.
     Exception, confirmée par le produit : si l'entité peut être rattachée à plusieurs parents (ex: un argument ou
     une source, sur une proposition ou sur un amendement) et que `createQuery()` ne joint que l'un d'eux (`innerJoin`
     après `->leftJoin('….opinion', …)`), les contributions des autres parents ne sont visibles que des super admins.
     Ne pas reproduire cette exclusion : appliquer la règle de visibilité au projet de chaque parent (une condition
     par chemin de jointure, réunies par un `orX`), la couvrir par un test Jest API (un admin auteur du projet privé,
     un autre admin) et la signaler dans la PR. Voir `ArgumentRepository::getAdminQueryBuilder()`.
   - L'endroit naturel pour une vraie restriction **côté GraphQL** (utile si la query/mutation n'est pas déjà
     couverte par le point précédent, ou si on veut protéger l'API elle-même) est le champ concerné
     (`access:` dans les yaml, ex: `access: "@=hasRole('ROLE_ADMIN')"` sur une mutation). **Mais avant
     d'ajouter/modifier un `access:` sur une query ou une mutation existante, chercher TOUS ses usages**
     (`grep` sur `frontend/js/` **et** `admin-next/`, pas seulement le nouveau composant qu'on écrit) :
     certains champs sont volontairement partagés avec le front-office public (ex: `projectTypes` alimente
     aussi le filtre public de la page `/projects`, accessible aux visiteurs non connectés) — les restreindre
     casserait cet usage légitime. En général la **mutation** (écriture) peut être restreinte sans risque,
     alors que la **query** (lecture) partagée doit souvent rester ouverte si la donnée est déjà publique
     ailleurs. Si la query existante est publique, ne liste que les éléments publiés ou n'est pas paginée (ex:
     `themes(title)`, utilisée par les filtres publics et `ThemeListField`), créer une query admin dédiée plutôt
     que la modifier (ex: `adminThemes(search, first, after): ThemeConnection!`, `access: hasRole('ROLE_ADMIN')`).
     De même, les champs ajoutés à un type déjà exposé publiquement (auteur, code personnalisé, compteurs) portent
     leur propre `access:`.
5. **Repérer une page `admin-next/` déjà migrée avec une structure similaire** pour copier le pattern plutôt
   que d'en inventer un nouveau. Voir la section "Patterns de référence" pour choisir le bon
   template selon la forme de la donnée (liste plate vs paginée, avec/sans traductions, avec/sans couleur...).
   Réutiliser `Layout` et les composants `Table` de CapUI pour les nouvelles listes,
   y compris les prototypes ; ne pas recréer une liste Twig lorsque la cible demandée est admin-next.
6. **Créer la page** dans `admin-next/pages/admin-next/<nom-en-kebab-case>.tsx` (le nom de fichier = la route).
7. **Créer le(s) composant(s)** dans `admin-next/components/BackOffice/<NomDeLaFeature>/` (PascalCase pour le
   dossier et les fichiers de composants).
8. **Choisir le mode de livraison — avec ou sans feature flag de migration — en demandant à l'utilisateurice
   lequel s'applique à la PR en cours.** Les deux modes restent valides : le feature flag est le cas courant, mais
   une refonte peut encore être livrée sans feature flag quand l'utilisateurice le décide. Ne jamais choisir
   seul :
   - **Sans feature flag** (ex: `pages.blog`, `pages.projects`, `pages.events`) : la route Admin Next remplace
     définitivement la route Sonata **dans la PR de migration elle-même** — liens de menu (`SideBarItems.json`, `Sidebar.tsx`,
     `URL_MAP`) pointés directement sur `/admin-next/...`, et code/références Sonata de la page supprimés en
     suivant les consignes de nettoyage de l'étape 14 (ex: entrée de la catégorie dans
     `FeaturesCategoryResolver::$categories`). Les règles « avec feature flag » des étapes 8, 9 et 14 ne
     s'appliquent pas à ce cas ; leurs consignes de repérage et de nettoyage des références Sonata, si.
   - **Avec feature flag** : règles ci-dessous, code Sonata conservé jusqu'à une PR de nettoyage dédiée.

   **Avec feature flag : déployer la refonte derrière un feature flag dédié à la migration — ne pas remplacer
   définitivement les routes Sonata pendant la PR de migration.** Le feature flag fonctionnel existant de la page (ex:
   `members_list`) reste inchangé : il contrôle l'existence de la fonctionnalité, pas le choix entre Sonata et
   Admin Next. Tant que la migration n'est pas complètement généralisée :
   - conserver le code et l'URL Sonata existants, ainsi que la nouvelle page Admin Next ;
   - lorsque le feature flag de migration est désactivé, les menus doivent conserver le lien Sonata ; lorsqu'il
     est activé, ils doivent pointer vers la route Admin Next ;
   - protéger également l'accès direct à la route Admin Next avec ce feature flag : masquer ou rediriger un
     lien de menu seul ne protège pas une URL saisie manuellement ;
   - si la page dépend aussi d'un feature flag fonctionnel (ex: `emailing`), le vérifier côté serveur en plus du
     flag de migration (voir « Page qui dépend d'un feature flag fonctionnel » à l'étape 4) : `featuresRequired`
     dans `SideBarItems.json` ne fait que masquer l'entrée du menu. `withFeatureFlagRequired` ne gère qu'un flag ;
     composer les deux dans un `getServerSideProps` dédié à la feature, comme l'ont fait les pages d'emailing
     pendant leur rollout :
     ```typescript
     export const withEmailingPageRequired = (sonataUrl: string): GetServerSideProps => {
       const withMigrationFlag = withFeatureFlagRequired('unstable__sonata_migration_to_admin_next', sonataUrl)

       return async context => {
         const result = await withMigrationFlag(context)

         if ('props' in result && 'featureFlags' in result.props && !result.props.featureFlags.emailing) {
           return { redirect: { destination: NOT_FOUND_PAGE_URL, permanent: false } }
         }

         return result
       }
     }
     ```
     Au nettoyage, il ne reste que le flag fonctionnel : `withFeatureFlagRequired('emailing', NOT_FOUND_PAGE_URL)`
     (voir `withEmailingPageRequired` dans `components/BackOffice/Emailing/utils.ts`, ou
     `withFeatureFlagRequired('multilangue', NOT_FOUND_PAGE_URL)` dans `pages/admin-next/locales.tsx`).
   - utiliser le même feature flag pour toutes les pages déjà migrées, afin d'activer progressivement la
     refonte sans multiplier les règles d'accès temporaires. Les pages non encore migrées restent naturellement
     sur Sonata.
   - lorsqu'une page sort définitivement du rollout, faire une PR de nettoyage dédiée : rendre son URL Admin
     Next permanente et supprimer ses références Sonata. Conserver le feature flag global et son mécanisme pour
     les autres pages encore en rollout. Suivre la recette « PR de nettoyage : sortie du rollout ».
9. **Maintenir les références de menu dans les deux interfaces** : il existe DEUX menus latéraux distincts,
   plus d'éventuelles autres références à traquer au cas par cas :
   (Les consignes « dépendre du feature flag » ci-dessous valent pour le cas « avec feature flag » de l'étape 8 ;
   sans feature flag, pointer directement les `href` et le préfixe d'`URL_MAP` sur la route Admin Next, sans
   conserver l'ancienne URL Sonata.)
   - `admin-next/components/BackOffice/SideBar/SideBarItems.json` : menu latéral utilisé par les pages
     `admin-next/` elles-mêmes (via `Layout.tsx`). Y faire dépendre le lien du feature flag de migration.
   - `frontend/js/components/Admin/Sidebar/Sidebar.tsx` : menu latéral **legacy**, affiché sur les pages
     encore rendues par Sonata/Twig. Y faire dépendre le `href` du `<SidebarLink>` correspondant du même
     feature flag.
   - `frontend/js/components/Admin/Sidebar/Sidebar.utils.tsx` (`URL_MAP`) : ce fichier liste, par groupe de
     menu (`projets`, `reglages`, etc.), les préfixes d'URL permettant au menu legacy de savoir quel
     sous-menu ouvrir par défaut selon l'URL courante (`window.location.href.includes(val)`). Conserver les
     deux préfixes pendant le rollout pour que le menu fonctionne sur Sonata comme sur Admin Next. La
     correspondance est une inclusion de sous-chaîne et la **dernière** clé qui correspond l'emporte : un préfixe
     court comme `/admin-next/theme` (groupe `contenus`) correspond aussi à `/admin-next/theme-settings`, qui reste
     dans `pages` uniquement parce que ce groupe est déclaré après. Vérifier ce genre de collision en ajoutant un
     préfixe.
   - Ces deux fichiers `Sidebar.tsx`/`Sidebar.utils.tsx` ne pourront être supprimés que lorsque **toutes**
     les pages Sonata auront été migrées (ils sont partagés par toutes les pages Sonata restantes).
   - **Et ailleurs si besoin** : faire une recherche globale de l'ancienne URL Sonata (`grep -rn` sur tout le
     repo), **et du nom de ses routes** (`admin_capco_app_<entité>_list`, `_show`, `_edit`…) : les liens générés
     par `path()` ou `$router->generate()` n'apparaissent pas dans une recherche d'URL. Exemple : l'e-mail envoyé
     aux admins à chaque signalement pointait vers la fiche Sonata via `UrlResolver::getReportedUrl()`. Un lien en
     dur vers la page Sonata depuis une autre page (tuile, bouton, e-mail…) garde l'URL Sonata pendant le rollout,
     sans condition sur le flag : il ne change qu'au nettoyage. Chaque URL Sonata conservée porte le marqueur de
     rollout, qui renvoie à la section « URL Sonata pendant le rollout » (cas et texte du marqueur). Chercher aussi
     `git grep "Sonata page not migrated yet (<page>)"` : les liens déjà repérés vers la page migrée portent un
     marqueur d'attente, à remplacer par le marqueur de rollout.
   - **Les autres commentaires du code ne citent pas Sonata.** Les marqueurs de rollout et d'attente sont les
     seules références admises, parce qu'ils désignent du code à reprendre. Un commentaire énonce la règle
     elle-même, pas sa provenance : `// A new section is a custom one`, et non `// Like the Sonata creation form,
     a new section is a custom one`. Reproduire Sonata va de soi pour une refonte ISO ; c'est faux quand la refonte
     corrige un comportement de Sonata ; et la référence perd son sens une fois Sonata supprimé. Même règle pour
     les classes et méthodes Sonata (`PositionableController::move`, `SectionController::deleteAction`,
     `sonata-project/exporter`) : décrire le comportement (ex: le format des valeurs d'un export) au lieu de
     renvoyer vers elles. La provenance va dans la doc ou la description de PR.
   - **Tests unitaires des menus pendant le rollout** (`SideBar.utils.test.ts`, `Sidebar-test.tsx`) : un test par
     page qui vérifie la bascule, route Sonata avec le flag désactivé et route Admin Next avec le flag activé. Ces
     tests sont **temporaires** : ils testent la substitution liée au flag, pas un comportement durable du menu,
     et sont supprimés au nettoyage (étape 4 de la recette de nettoyage). Sans feature flag, n'en écrire aucun :
     un test qui attend le `href` inscrit dans `SideBarItems.json` ou dans `Sidebar.tsx` ne fait que relire la
     configuration. Un test de menu n'est durable que s'il teste une logique : condition d'affichage (ex: les
     réglages de notifications masqués quand `emailing` et `emailing_parameters` sont actifs), filtrage par
     feature flag ou par rôle, sélection de l'entrée courante.
10. **Si de nouvelles mutations/types GraphQL backend ont été ajoutés** (nouveaux fichiers yaml sous
   `src/Capco/AppBundle/Resources/config/graphql/internal/`), il faut, **dans cet ordre**, avant que
   `admin-next` puisse les consommer :
   1. `bin/console graphql:compile` (génère les classes PHP dans `src/Capco/AppBundle/GraphQL/__generated__`
      à partir des yaml — le bundle a `auto_compile: false`, donc cette étape est obligatoire et doit être
      faite **avant** l'étape suivante, sinon le nouveau type/la nouvelle mutation n'apparaît pas).
   2. `bin/console graphql:dump-schema --schema=internal --format=graphql --file=schema.internal.graphql --with-descriptions`
      (regénère `schema.internal.graphql` à la racine, utilisé par le compilateur Relay de `admin-next`).
   3. Un `bin/console cache:clear` peut être nécessaire avant l'étape 1 si le cache Symfony est déjà chaud
      et ne détecte pas les nouveaux fichiers yaml.
   4. Régénérer les classes PHP, les quatre schémas et les deux frontends Relay avec
      `castor app:generate-graphql`, puis committer les schémas modifiés, y compris
      `schema.dev.graphql` qui embarque les types internes. La commande nettoie le cache
      Symfony avant la compilation pour éviter les alias de types périmés.
11. **Lancer `yarn relay` dans `admin-next/`** après avoir écrit les requêtes/fragments/mutations GraphQL
    (les artefacts générés vivent tous dans `admin-next/__generated__/`, pas de dossier colocalisé).
12. **Vérifier** : `yarn ts` (TypeScript), `yarn lint` (ESLint), et un test visuel réel dans le navigateur
    (le stack Docker local expose `capco_nextjs_1` sur le port 3000, proxifié derrière `https://capco.dev`).
    Si le rendu ne correspond plus au code sur disque, voir le piège « Avant de conclure qu'un correctif ne
    fonctionne pas ». **Tester avec au moins deux comptes
    de rôles différents** (ex: un admin et un simple project admin) pour vérifier que la restriction d'accès
    de l'étape 4 fonctionne réellement (accès autorisé pour l'un, redirection/refus pour l'autre), pas
    seulement que la page s'affiche.
    **Une fois la page terminée, relire l'ordre des titres (accessibilité, heading order)** dans le DOM rendu,
    par exemple avec `document.querySelectorAll('h1, h2, h3, h4, h5, h6, [role=heading]')` dans la console, puis
    dans chaque modale ou drawer ouvert. Le layout admin-next ne rend aucun titre : le `navTitle` est un simple
    texte. Corriger avant de rendre la main tout ce qui ne va pas :
    - aucun niveau sauté (un `h3` suit un `h2`, pas un `h4`), et pas de titre sans titre de niveau supérieur
      dans la page. Les titres de blocs du conteneur à 70 % sont des `Section.Title` (voir « Patterns de référence ») ;
    - la taille visuelle suit la hiérarchie : un sous-titre n'est jamais plus petit que le texte qu'il introduit.
      Le style de `Heading` dépend de sa balise (`h5` = `Caption`) : pour un autre rendu, fixer `fontSize`
      explicitement plutôt que changer de niveau ;
    - le titre d'une modale ou d'un drawer (`Modal.Header`) part de son propre dialogue et n'entre pas dans
      l'ordre de la page.
13. **Tests Cypress et vérification des tests existants** :
    - Pour le contrat GraphQL (create/update/delete, `errorCode`, accès refusé), écrire un test de la suite Jest API
      (`features/graphql-api/internal/Mutation/<Feature>/`, `import '../../../_setupDB'`, relecture de l'effet par
      une query) plutôt qu'un test PHPUnit qui appelle la mutation avec des mocks : c'est ce que recommande
      `docs/tests/phpunit/frontieres.md`, et `tests/Mutation/VideoMutationTest.php` est marqué `non-compliant` pour
      cette raison. Exemple : `features/graphql-api/internal/Mutation/Theme/manageTheme.js`. En local, le lancer
      via `yarn test-e2e-mutations <dossier>`.
    - Ne pas chercher à lire / modifier les variables d'environnement, demander à la développeuse aux commandes de modifier les éléments nécessaires.
    - Vérifier les tests **Cypress** qui couvrent la page Sonata migrée, rangés dans `cypress/e2e/backOffice/<feature>/`
      (convention de dossier par feature, ex: `cypress/e2e/backOffice/project/`).
    - **Nouveau dossier `cypress/e2e/backOffice/<feature>/`** : l'ajouter à l'une des six suites de
      `.circleci/cypress-suites.cjs`, dans le même commit, sinon le job CircleCI `check-cypress-spec-coverage`
      échoue (« No domain suite covers … ») et la spec n'est jouée par aucun job. Choisir la suite par domaine
      fonctionnel, pas par front/back office : un réglage du site va dans `site-content`, une page liée aux
      comptes ou aux accès dans `accounts-access`, la modération des contributions (ex: `backOffice/reporting`)
      dans `consultations-debates`. Une spec ajoutée dans un dossier déjà listé hérite de sa suite, rien à
      faire. Vérifier avec `node .circleci/cypress-suites.cjs` depuis la racine du dépôt (règles complètes :
      `ADR/001-frontend_tests.md`).
    - Si des tests **Cypress** existent déjà pour cette page, **vérifier qu'ils passent toujours** après la
      migration (les sélecteurs, les URLs, la structure du DOM ont pu changer) et les réparer si besoin.
    - **Avec feature flag, un spec legacy de la page reste en place** : le preset de test laisse
      `unstable__sonata_migration_to_admin_next` désactivé, donc il teste toujours la page legacy. Porter son scénario
      dans un nouveau spec (`adminNext<Page>.cy.ts`, `setupFeatureFlags({ unstable__sonata_migration_to_admin_next:
      true })`) et noter dans le « Reste » de la page les specs legacy à supprimer ou à porter au nettoyage.
    - Ne pas ajouter de scénarios Cypress superflus : beaucoup de pages admin sont peu utilisées, inutile
      d'alourdir la CI. Si un scénario semble réellement manquant/critique (ex: cas d'erreur non couvert,
      accès non testé), l'ajouter avec parcimonie — et **demander à l'utilisateurice confirmation** avant
      d'ajouter des tests non explicitement demandés si un doute existe sur leur utilité.
    - **Ne pas faire d'action base de données (`cy.task('run:sql', ...)`) dans un test Cypress sauf si
      explicitement demandé ou si ça s'avère nécessaire.** `cy.task('db:restore')` (déjà présent dans le
      `beforeEach` de la plupart des specs existantes) réinitialise déjà toute la base sur le snapshot de
      fixtures avant chaque test — un `run:sql` de nettoyage "au cas où" après ça est redondant si les
      données créées par le test utilisent un identifiant unique (ex: un titre suffixé par `Date.now()`), ce
      qui suffit à éviter toute collision entre runs sans toucher à la base.
      **Pour la précondition d'un test qui n'est pas celui qui teste la création (ex: `it('updates ...')`,
      `it('deletes ...')`), préférer réutiliser une ligne déjà présente grâce aux fixtures chargées par
      `db:restore`** plutôt que de créer une nouvelle ligne (via SQL, ou même via l'UI) juste pour la
      modifier/supprimer ensuite — ça ajoute une étape et une action qui ne font que dupliquer ce que le test
      `it('creates ...')` vérifie déjà. Exemple concret sur cette page : les tests `updates`/`deletes` de
      `footerSocialNetwork.cy.ts` éditent/suppriment directement une ligne de fixture existante (`'Linkedin'`,
      `'Facebook'`, seedées par `fixtures/Dev/FooterSocialNetwork.php`) au lieu d'en créer une au préalable ;
      seul `it('creates ...')` crée réellement une ligne, via le formulaire de l'UI (pas de `run:sql`). Ordre
      de préférence pour poser une précondition : 1) une ligne de fixture déjà là après `db:restore`, 2) créer
      via le formulaire de l'UI si le scénario a vraiment besoin d'une ligne fraîche/spécifique qu'aucune
      fixture ne fournit, 3) `run:sql` seulement si même l'UI ne permet pas de poser cet état (ex: état
      legacy/corrompu à reproduire).
14. **Ne pas supprimer le code Sonata dans la PR de migration (cas « avec feature flag » de l'étape 8 ; sans
    feature flag, ce nettoyage se fait dans la PR de migration elle-même, avec les mêmes consignes).** Il doit
    rester disponible tant que le feature flag de migration permet de revenir à la route historique. Le nettoyage
    des contrôleurs, templates, entrées de menu et URLs Sonata intervient dans une PR dédiée, une fois la refonte
    généralisée et le feature flag supprimé pour cette page.
    - **Cas des pages `/admin/settings/{category}/list`** (`SettingsController.php`, `SiteParameterAdmin.php`,
      `Settings/list.html.twig`, tous dans `src/Capco/AdminBundle/`) : ce contrôleur/template est **générique**,
      partagé par plusieurs catégories (`settings.global`, `settings.performance`, `settings.modules`,
      `settings.appearance`, `pages.*`...) via un paramètre de route `{category}`. Ne
      **jamais** le supprimer tant que toutes ces catégories n'ont pas été migrées — seule la migration de la
      **dernière** catégorie restante permettra de le supprimer entièrement. Lors du nettoyage final, retirer
      l'entrée de chaque catégorie devenue inutile dans la whitelist
      `FeaturesCategoryResolver::$categories` (`src/Capco/AdminBundle/Resolver/FeaturesCategoryResolver.php`) et,
      le cas échéant, le `if` spécifique à cette catégorie dans `SettingsVoter::canView`
      (`src/Capco/AppBundle/Security/SettingsVoter.php`) si un rôle particulier y était exigé — ne pas toucher
      au reste du contrôleur/admin/template.
    - Pour repérer ces enregistrements dispersés par catégorie (qui ne vivent pas dans un seul dossier dédié à
      la feature), grep sur **la chaîne de catégorie elle-même** (ex: `settings.performance`) en plus du nom de
      l'entité/du contrôleur — elle apparaît typiquement dans `FeaturesCategoryResolver`, un éventuel Voter, les
      clés de traduction (`admin.label.<category>`, à garder si réutilisées côté `admin-next`), et parfois
      `config/packages/admin.yaml` (tag `group:` du service Sonata admin) / `config/packages/sonata_admin.yaml`
      (groupes du dashboard) — vérifier ces deux derniers fichiers même s'ils ne contiennent souvent rien de
      spécifique à la catégorie migrée (l'admin `SiteParameter`/`SiteColor`/`SiteImage` y est enregistré une
      seule fois pour toutes les catégories, sous `admin.group.parameters`, sans filtre par catégorie).
15. **Titre du commit (et de la PR) de migration : toujours le même format**, en suivant le mode de livraison choisi à
    l'étape 8 et le type de page migrée. Page Sonata :
    ```
    refactor(pageName): sonata to next.js (with feature flag)
    refactor(pageName): sonata to next.js (without feature flag)
    ```
    Page React legacy servie par Symfony (voir la section « Variante : page React legacy servie par Symfony ») :
    ```
    refactor(pageName): legacy react to next.js (with feature flag)
    refactor(pageName): legacy react to next.js (without feature flag)
    ```
    `pageName` désigne la page migrée en camelCase (ex: `refactor(globalSettings/BO): sonata --> next.js (with feature
    flag)`, `refactor(emailingParameters): legacy react to next.js (with feature flag)`).

## Variante : page React legacy servie par Symfony

Pages dont le contenu est déjà un composant React (`frontend/js/`), mais rendu par une route Symfony dans le layout
Sonata (`@CapcoAdmin/standard_layout.html.twig`). La méthodologie ci-dessus s'applique, y compris le choix du mode
de livraison (étape 8), les deux menus (étape 9) et la recette de nettoyage ; seuls les points suivants changent.
Exemple de référence : la page « Icône du site » (`/admin/favicon/list` → `/admin-next/favicon`,
`components/BackOffice/SiteFavicon/SiteFaviconForm.tsx`).

### Repérer les pages et écarter le code mort

- Lister les templates qui montent un composant :
  `grep -rlE "react_render_component" src/Capco/AdminBundle/Resources/views src/Capco/AppBundle/Resources/views | grep -i admin`.
  Ignorer `standard_layout.html.twig` et les partials : ils montent des widgets (sidebar, boutons d'export,
  toasts…) et non des pages, qui disparaîtront avec le layout Sonata.
- **Vérifier que le template est réellement rendu** avant de le migrer : grep de son chemin
  (`<Dossier>/<fichier>.html.twig`) dans `src/` et `config/` (`@Template`, `render`, `renderWithExtraParams`,
  `setTemplate`, tableau `getTemplate`). Un template sans appelant, ou dont l'appel est commenté, est du code
  mort : le signaler à l'utilisateurice pour une PR de suppression, ne pas le migrer.
- Vérifier aussi qu'une page Admin Next équivalente n'existe pas déjà (`admin-next/pages/admin-next/`,
  `SideBarItems.json`, resolvers `*AdminUrlResolver`) : la route Symfony peut survivre alors que les menus
  pointent déjà vers Next. C'est alors une PR de nettoyage, pas une refonte.

### Étapes 1 à 4 : ce qu'il faut lire à la place de la classe Admin

1. **Le contrôleur Symfony** de la route (souvent un simple `AbstractController` avec `@Route`/`@Template`, sans
   classe Admin Sonata) : URL exacte, paramètres et props passés au composant (`react_render_component(...,
   {'props': ...})`), contrôles d'accès (`@Security`, `denyAccessUnlessGranted`, voter).
2. **La chaîne de composants legacy** : `frontend/js/startup/<X>App.tsx` → composant(s) de
   `frontend/js/components/Admin/<X>/` → mutations de `frontend/js/mutations/`. Y relever :
   - les champs, textes d'aide et clés de traduction (les réutiliser telles quelles) ;
   - **les contraintes de validation réellement appliquées**, qui viennent souvent des valeurs par défaut des
     composants partagés et non du composant de la page. Exemple : un `Field type="image"` hérite de
     `ReactBootstrapInput` (`accept={ALLOWED_IMAGE_MIMETYPES}`, soit png/gif/jpeg/webp, et `maxSize` de
     25 Mo). Reproduire ces contraintes dans le `FieldInput type="uploader"` plutôt que de copier le
     `format`/`maxSize` d'une autre page Admin Next ;
   - les champs envoyés par chaque action : pour une mutation partielle, vérifier aussi ce que le backend fait
     lorsqu’un champ est omis. Si la désactivation est refusée tant qu’un élément est publié, désactiver le
     contrôle correspondant dans la modale d’ajout. Réserver la dépublication suivie du retrait à l’action
     qui demande confirmation ;
   - les effets de bord du composant hors formulaire (manipulation du DOM, rechargement, redirection…). Les
     lister à l'utilisateurice et décider ensemble s'ils ont un sens dans Admin Next. Exemple : le formulaire
     legacy de l'icône du site réécrivait les `<link rel="icon">` de la page ; le layout Admin Next n'en rend
     pas, l'effet a été abandonné.
3. **Le GraphQL existe presque toujours déjà**, puisque le composant legacy le consomme : réutiliser les queries et
   mutations telles quelles, sans toucher au backend. Vérifier leur `access:` (étape 4) et chercher les tests Jest
   API existants (`features/graphql-api/internal/`) : ils couvrent déjà le contrat, inutile d'en écrire d'autres.
4. **Le rôle requis** se lit comme pour Sonata dans `config/packages/security.yaml` (règle `^/admin` par défaut)
   et dans le contrôleur.

### Réécriture côté `admin-next/`

- **Choisir le pattern d'après la forme de la donnée, pas d'après l'ancien écran.** Un seul objet de réglage
  (ex: `siteFavicon`) devient un formulaire rendu directement dans la page (`Box bg="white"`), sur le modèle de
  `SiteFavicon/SiteFaviconForm.tsx` ; une liste suit les patterns `Table`/modale de la section « Patterns de référence ». Le bouton
  « Enregistrer » se place **à gauche**, sous le dernier champ (`<Flex mt={6}>` sans `justify`), comme demandé sur la refonte de l'icône du site. Aligné à gauche, il n'est pas masqué par le beacon Help Scout. Les boutons d'un formulaire
  rendu dans la page prennent `variantSize="small"` (taille retenue sur la refonte de l'édition d'un utilisateur ; ne
  pas reprendre le `"medium"` de `SiteFaviconForm.tsx`) et le libellé `global.save` (« Enregistrer »), même si le
  legacy affichait « Enregistrer les modifications ». Pour une page d'édition atteinte depuis une liste, ajouter à
  droite de « Enregistrer » un bouton « Retour » (`global.back`, `variant="tertiary"`, `variantColor="hierarchy"`) qui
  ramène à la liste, comme `PostForm.tsx` ; une page de réglages ouverte depuis le menu n'en a pas. Un uploader
  seul (ex: photo de profil) reste en haut du formulaire, dans la colonne des champs : la mise en page 70 % / 30 %
  de `/post` n'a pas été retenue pour ce cas.
- **Relay** : `admin-next/` a son propre compilateur et ses propres artefacts (`admin-next/__generated__/`). Les
  fragments legacy (`createFragmentContainer`, `QueryRenderer`) deviennent une query `useLazyLoadQuery` dans le
  composant, ou des fragments `useFragment` si la page est découpée. Les mutations sont réécrites dans
  `admin-next/mutations/` sur le modèle de `UpdateAppearanceImageMutation.ts` ; garder le même nom d'opération
  que la mutation legacy est possible (compilateurs séparés) et simplifie la recherche au nettoyage. Pour un
  uploader, demander les champs attendus par `UploaderValue` :
  `media { id name size type: contentType url(format: "reference") }`.
- **Formulaire** : `redux-form` + `AlertForm` deviennent React Hook Form + `successToast`/`mutationErrorToast`
  (`@shared/utils/toasts`). `pristine` correspond à `!formState.isDirty` ; après une sauvegarde réussie, le
  formulaire doit redevenir « non modifié ». Ajouter un schéma yup dès qu'il y a une règle
  de validation (voir la section « Validation yup »).
  - **Formulaire rendu dans la page : ne pas appeler `reset(values)` seul après succès.** Les champs restent
    éditables pendant la requête, et `values` porte la saisie du clic (avec un `resolver`, à condition de le copier :
    voir le point suivant). `reset(values)` remet donc ces valeurs et efface ce que l'administrateurice a saisi
    entre le clic et la réponse. Ne pas non plus
    désactiver les champs pendant la requête : avec Entrée dans un champ texte, le champ qui a le focus devient
    `disabled` et le focus clavier est perdu. Faire de `values` les nouvelles valeurs par défaut, puis remettre la
    saisie courante, pour que seules les modifications faites depuis le clic restent « modifiées » :

    ```ts
    reset(values, { keepValues: true })
    reset(getValues(), { keepDefaultValues: true })
    ```

    `reset(values, { keepDirtyValues: true })` ne suffit pas : il garde l'ancien `dirtyFields`, donc le bouton
    « Enregistrer » reste actif sans modification à enregistrer. Une modale qui se ferme après succès n'est pas
    concernée. Exemple : `ContactSettings/ContactSettingsForm.tsx`.
  - **Avec un `resolver`, copier `values` en profondeur avant le premier `await` de `onSubmit`.** Sans resolver,
    `handleSubmit` passe une copie des valeurs. Avec un resolver yup, il passe ce que renvoie yup, qui garde les
    objets du formulaire (parfois l'objet lui-même). react-hook-form modifie ces objets en place pendant la requête
    (saisie, `useFieldArray` : déplacement, ajout, suppression), donc `values` change avant la réponse. Une mutation
    construite après un `await`, la référence des valeurs enregistrées et les nouvelles valeurs par défaut
    reprendraient alors une saisie jamais envoyée. Un rapprochement par position avec la réponse (identifiants des
    lignes créées) associerait des lignes différentes. Ne lire ensuite que la copie. Les valeurs étant des données
    JSON (pas de `Date` ni de `File`), une copie JSON suffit (`structuredClone` n'existe pas dans l'environnement
    jsdom de Jest) :

    ```ts
    const onSubmit = async (values: FormValues) => {
      // The resolver output shares its objects with the form, which changes them in place during the request
      const submitted: FormValues = JSON.parse(JSON.stringify(values))
      // From here, only `submitted`: mutation inputs, saved values reference, reset
    ```

    Pour le tester, soumettre un vrai `useForm` avec le resolver de la page (`renderHook`), et modifier une valeur
    (`setValue`) pendant une mutation laissée en attente : des objets indépendants pour les valeurs envoyées et
    courantes ne reproduisent pas ce partage. Exemple : `submitRegistrationSettings` et son test dans
    `RegistrationSettings/saveRegistrationSettings.test.ts`, qui charge `@hookform/resolvers` depuis son build
    CommonJS.
  - **Valeurs d'un `useFieldArray` remplacées après succès** (ex: questions créées, qui reçoivent leur vrai id) : les
    passer dans le second `reset`, pas dans un `setValue` qui le suit. `reset` vide le registre
    des tableaux de react-hook-form jusqu'au rendu suivant, et ce `setValue` ne met alors à jour que les valeurs,
    pas les lignes affichées par le tableau. Les valeurs par défaut reprennent la réponse du serveur, sans
    identifiant temporaire. Les valeurs affichées gardent les modifications faites depuis le clic (ordre, ajout,
    édition), avec les identifiants temporaires remplacés par ceux du serveur. Ce dernier enregistre questions et
    choix dans l'ordre envoyé : rapprocher la réponse de la copie envoyée, et reprendre la réponse telle quelle si
    une ligne existante ne revient pas à sa position (`getQuestionnaireAfterSave` dans `RegistrationSettings/utils.ts`,
    appliqué par `submitRegistrationSettings`) :

    ```ts
    reset({ ...submitted, registrationForm: { questionnaire: savedQuestionnaire } }, { keepValues: true })
    const currentValues = getValues()
    reset(
      {
        ...currentValues,
        registrationForm: {
          questionnaire: getQuestionnaireAfterSave(
            submitted.registrationForm.questionnaire,
            savedQuestionnaire,
            currentValues.registrationForm.questionnaire,
          ),
        },
      },
      { keepDefaultValues: true },
    )
    ```
- **Feature flags et données dans un seul formulaire** (ex: inscription : interrupteurs de fonctionnalités, domaines,
  textes, questions) : un seul « Enregistrer ». À l'envoi, comparer chaque partie à la dernière valeur enregistrée
  (`useRef`) et n'appeler que les mutations concernées, l'une après l'autre : les données qu'un flag met en service
  (ex: les domaines autorisés de `restrict_registration_via_email_domain`), puis `ToggleFeatureMutation` par flag
  modifié, puis les autres mutations de données. Ainsi, si les données échouent, le flag reste désactivé au lieu
  de s'appliquer avec l'ancienne valeur. Mettre à jour la référence après chaque écriture réussie : après un échec
  partiel, une nouvelle tentative n'envoie que le reste. Une liste dont un flag a besoin (ex: les domaines autorisés
  de `restrict_registration_via_email_domain` : vide, elle refuse toute inscription par e-mail) se valide avec
  `.min(1)` tant que le flag est activé, l'erreur affichée sous son bouton d'ajout. Reprendre telles quelles les
  restrictions d'interface du legacy (ex: interrupteurs `captcha` et `consent_internal_communication` désactivés
  pour un admin qui n'est pas super admin), même quand `toggleFeature` ne les impose pas
  (`ToggleFeatureAccessResolver` ne réserve au super admin que `Manager::SUPER_ADMIN_ALLOWED_FEATURES`). Voir
  `RegistrationSettings/saveRegistrationSettings.ts` (et son test), appelée par `RegistrationSettingsForm.tsx`.
- **Réutiliser l'éditeur de questions** (`QuestionnaireStepFormQuestionnaire`, avec `proposalFormKey` pour les sauts
  conditionnels et l'option « privée » sans sections) : il attend `questions` et `questionsWithJumps`, et
  `mergeQuestionsAndJumpsBeforeSubmit` reprend les sauts de chaque question depuis `questionsWithJumps`. Une question
  absente de cette liste part sans ses sauts, qui sont alors supprimés. Si le type GraphQL n'expose pas
  `questions(filter: JUMPS_ONLY)` (ex: `RegistrationForm`), dériver la liste des questions chargées. Vérifier qu'un
  saut existant survit à un enregistrement qui ne le touche pas.

  ```ts
  // Questions loaded with ...responsesHelper_adminQuestion @relay(mask: false)
  export const getQuestionsWithJumps = (questions: ReadonlyArray<AdminQuestion>) =>
    questions
      .filter(question => (question.jumps?.length ?? 0) > 0 || !!question.alwaysJumpDestinationQuestion)
      .map(({ id, title, jumps, destinationJumps, alwaysJumpDestinationQuestion }) => ({
        id,
        title,
        jumps,
        destinationJumps,
        alwaysJumpDestinationQuestion,
      }))
  ```
- **Mutation legacy qui n'enregistre qu'une langue par appel** (ex: `updateContactPage(input: { title, description,
  metadescription, picto, locale })`, que le legacy appelait pour la langue du `LanguageButton`) : la réutiliser sans
  toucher au backend, avec toutes les langues chargées dans le formulaire et un seul sélecteur « Langue du contenu
  actuel ». À l'enregistrement, un appel par langue modifiée, avec seulement les champs modifiés de cette langue ; un
  champ non traduit (image) part avec le premier appel, ou seul. Si le payload déclare non nullables des champs qu'il
  ne remplit que lorsqu'ils sont envoyés (ex: `UpdateContactPagePayload.title: String!`), ne sélectionner que ses champs
  nullables dans la mutation, sinon un appel sans titre lève « Cannot return null for non-nullable field ».
  Voir `ContactSettings/ContactSettingsForm.tsx`.
  - **Validation par langue** : n'exiger un champ que dans les langues qui seront enregistrées (langues modifiées sur
    une page ; langues déjà traduites, langue d'ouverture ou langue dont un champ a un contenu propre dans une modale
    de création/édition), avec un `.test()` yup par langue qui lit `this.parent`. Un champ prérempli dans toutes les
    langues (ex: mention de confidentialité) ne compte que s'il diffère de son texte prérempli : sinon sa
    modification est ignorée sans erreur, alors que le succès s'affiche. Une erreur peut alors se trouver dans
    une langue non affichée : passer à `handleSubmit` un second callback (`onInvalid`) qui affiche la première langue
    en erreur si la langue courante n'en a pas. Voir `ContactSettings/ContactFormModal.tsx`.
  - `Jodit` enveloppe dans un `<p>` un texte brut chargé depuis la base (ex: fixtures) : la valeur diffère alors de
    la valeur initiale et part au premier enregistrement. C'est sans effet sur l'affichage public ; ne pas le
    prendre pour une modification fantôme à corriger. Il le fait aussi pour un texte prérempli, dès que la langue
    est affichée et sans saisie : le comparer au texte prérempli seul **et** enveloppé, sinon consulter une langue
    suffit à y exiger les champs obligatoires :

    ```ts
    export const isPrefilledText = (value: string, prefilledText: string): boolean => {
      if (value === prefilledText) return true
      // Parsed as HTML, like the editor does, in an inert template
      const template = document.createElement('template')
      template.innerHTML = `<p>${prefilledText}</p>`

      return value === template.innerHTML
    }
    ```
  - **Texte prérempli depuis une clé de traduction** (ex: `contact-form-confidentiality-text`) : le prendre dans la
    langue du contenu, jamais dans celle de l'interface (`useIntl`), sinon une traduction anglaise créée depuis une
    interface en français enregistre le texte français. Le client ne charge que les messages de l'interface ; ceux de
    toutes les langues (`messages` de `utils/withPageAuthRequired.ts`) ne sont importés que côté serveur : passer le
    texte de chaque langue en prop depuis le `getServerSideProps` de la page. N'ajouter la prop qu'à une réponse qui a
    `intl` : `_app.tsx` rend sans providers une page dont les props sont vides (pages d'erreur). Une langue sans
    traduction de la clé (texte vide, ou égal à la clé) n'a pas de texte prérempli. En test, les traductions sont
    désactivées : passer la clé, comme `useIntl` l'affiche. Voir `pages/admin-next/contact-settings.tsx`.

    ```ts
    export const getServerSideProps: GetServerSideProps = async context => {
      const result = await withMigrationFlag(context)
      if (!('props' in result)) return result
      const props = await result.props
      if (!('intl' in props)) return result

      const isTest = getEnv(context.req.headers.host) === 'test'
      const confidentialityTexts = Object.fromEntries(
        Object.entries(messages).flatMap(([localeKey, localeMessages]) => {
          if (isTest) return [[localeKey, KEY]]
          const text = (localeMessages as Record<string, unknown>)[KEY]

          return typeof text === 'string' && text !== '' && text !== KEY ? [[localeKey, text]] : []
        }),
      )

      return { props: { ...props, confidentialityTexts } }
    }
    ```

    Les traductions existantes sont renvoyées à l'enregistrement : une traduction dont ce champ est vide affiche
    le texte par défaut de sa langue (comme le site public), mais le garde vide, sans l'exiger, tant que ce texte
    n'est pas remplacé.
- **Une mutation de suppression séparée** (ex: `changeSiteFavicon` / `removeSiteFavicon`) se choisit dans le
  `onSubmit` selon la valeur du champ, comme le faisait le composant legacy.
- **Titre affiché par la page legacy dans sa propre barre d'en-tête** : il devient le `navTitle` du `Layout`, qui
  l'affiche déjà dans la barre de navigation. Ne pas ajouter de second titre dans la page.
- **Enregistrement automatique, sans bouton « Enregistrer »** : si le legacy enregistre chaque champ dès sa
  modification, demander s'il faut garder ce comportement (le garder est l'option la plus proche de l'existant). Le
  délai d'un champ texte utilise le `debounce` partagé (`@shared/utils/debounce-promise`), avec une fonction par champ :
  une fonction partagée annule l'enregistrement en attente d'un champ dès qu'un autre est modifié. Créer ces fonctions
  une seule fois (`React.useMemo`, avec la sauvegarde définie à l'intérieur), sinon chaque rendu en crée une nouvelle
  et relance le délai. Valider le champ (`trigger(name)`) avant l'envoi. Un select ou un bouton radio s'enregistre
  immédiatement. Voir `Emailing/EmailingParameters/EmailNotificationSection.tsx`.
- **Modales legacy enchaînées comme les étapes d'un assistant** (ex: ajout d'un domaine d'envoi : domaine, fournisseur
  DNS, enregistrements DNS) : une seule `MultiStepModal` (`useMultiStepModal` pour `goToNextStep`/`goToPreviousStep`),
  avec `resetStepOnClose` et le `FormProvider` au-dessus des étapes, pour que les valeurs saisies suivent d'une étape
  à l'autre. Le formulaire survit alors à la fermeture : le remettre à zéro dans `onClose`. Voir
  `Emailing/EmailingParameters/AddSenderEmailDomainModal/`.
- **Image SVG du legacy (ex: logo d'un service)** : copier le fichier dans le dossier du composant ; svgr l'importe
  comme un composant (`<Box as={Logo} width={pxToRem(100)} height={pxToRem(30)} aria-hidden />`). Le nom accessible
  est porté par le contrôle qui l'entoure (ex: `aria-label` du `Radio`). Voir
  `Emailing/EmailingParameters/ServiceRadioCard.tsx`.
- **Valeur à copier (enregistrement DNS, code d'intégration…)** : `Input` CapUI en lecture seule avec
  `onClickActions` (`CapUIIcon.Duplicate`, `navigator.clipboard.writeText(value)`), dans un `FormControl` avec
  `FormLabel`. Voir `CopyableValue` dans `AddSenderEmailDomainModal/DnsRegistrationStep.tsx`.
- **Code partagé** : `@shared/...` est commun aux deux frontends (ex: `@shared/utils/acceptedFiles`), le
  réutiliser plutôt que dupliquer les constantes.

### Menus, feature flag et tests

- Identiques aux étapes 8, 9 et 13. L'URL historique n'est pas une route Sonata au sens strict (ex:
  `/admin/favicon/list`), elle va quand même dans `SONATA_URL_BY_ADMIN_NEXT_URL` et dans le `href`
  conditionnel du menu legacy.
- Les tests Jest et snapshots du composant legacy (`frontend/js/components/Admin/<X>/*-test.tsx`) restent en
  place pendant le rollout : ils testent du code encore servi quand le flag est désactivé.
- Chercher des specs Cypress existantes par l'URL et par les sélecteurs du composant legacy (ex:
  `#site_favicon_save`) : beaucoup de ces pages n'en ont aucune. Pour une page de réglage rarement utilisée
  (ex: l'icône du site, configurée en général une seule fois par plateforme), ne pas en créer : les tests Jest API
  existants suffisent (les tests des menus ne couvrent que le rollout et sont supprimés au nettoyage).

### Titre du commit et de la PR

`legacy react to next.js` à la place de `sonata to next.js` (étape 15 de la méthodologie), ex:
`refactor(emailingParameters): legacy react to next.js (with feature flag)`.

### Inventaire des pages React legacy et travail restant

**Consigne de mise à jour** : chaque PR qui fait avancer une de ces pages (refonte, nettoyage, suppression de code
mort) met à jour sa ligne **dans la même PR** : statut et travail restant. Une page dont le nettoyage est fusionné
est retirée de la liste. Une page découverte en cours de route (template monté par une route encore active) y est
ajoutée. Comme la doc est idéalement fusionnée avant le code, « refonte en cours » veut dire « une branche
existe », pas « fusionnée » : vérifier sur `preprod` avant de se fier au statut. La PR qui fusionne la refonte
sous feature flag déplace elle-même la page dans la section « Refontes fusionnées sous feature flag ».

Statuts : **à refondre**, **refonte en cours** (branche ouverte), **en rollout** (fusionnée derrière le feature
flag), **à nettoyer** (Admin Next déjà en place, route legacy encore présente), **code mort** (aucun appelant).

#### Projets et contributions

- **Onglets d'un projet : contributions, participants, contributeurs, analyse** — à refondre
  - URL : `/admin/alpha/project/{id}/contributions…`, `/participants`, `/contributors`, `/analysis`
  - Composant : `ProjectAdminApp` (`AlphaProject/create.html.twig`, `AlphaProjectController`)
  - Reste : refonte complète. La configuration du projet est déjà sur `/admin-next/project/[projectId]`.
- **Création d'une proposition depuis le back-office** — à refondre
  - URL : `/admin/alpha/project/{id}/contributions/proposals/{stepId}/create`
  - Composant : `ProposalAdminPageApp` (`AlphaProject/createProposal.html.twig`)
  - Reste : refonte, à mener avec l'édition d'une proposition (même composant).
- **Édition d'une proposition** — à refondre
  - URL : `/admin/capco/app/proposal/{id}/edit`
  - Composant : `ProposalAdminPageApp` (`Proposal/edit.html.twig`, `ProposalAdmin`)
  - Reste : refonte. La liste des propositions est sur `/admin-next/proposals` : ses liens de titre
    (`Proposal.adminUrl`) et la redirection après un regroupement mènent ici. `ProposalAdmin` ne sert plus que
    cette route `edit` : la supprimer avec sa classe, son service, sa ligne du dashboard, la règle
    `^/admin/capco/app/proposal/.*/edit` de `security.yaml`, le préfixe `/admin/capco/app/proposal/` d'`URL_MAP`
    et le cas particulier de `SidebarLink.tsx`. `ProposalController` porte aussi l'export des abonnés d'une
    proposition (`capco_admin_proposal_download_followers`) : vérifier ses appelants avant de le supprimer.
- **Édition d'un formulaire de dépôt** — à refondre
  - URL : `/admin/capco/app/proposalform/{id}/edit`
  - Composant : `ProposalFormAdminPageApp` (`ProposalForm/edit.html.twig`, `ProposalFormAdmin`)
  - Reste : refonte. On y accède depuis `/admin-next/forms`.
- **Édition d'un questionnaire** — à refondre
  - URL : `/admin/capco/app/questionnaire/{id}/edit`
  - Composant : `QuestionnaireAdminPageApp` (`Questionnaire/edit.html.twig`, `QuestionnaireAdmin`)
  - Reste : refonte. On y accède depuis `/admin-next/forms`.

#### Emailing

- **Paramètres d'emailing** — refonte en cours
  - URL : `/admin/mailingParameters/list` (et `/admin/mailingParameters`) → `/admin-next/emailing-parameters`
  - Composant : `EmailingParametersPageApp` (`Emailing/emailingParameters.html.twig`, `EmailingParametersController`)
  - Reste : validation métier, puis nettoyage : `EmailingParametersController` (ses deux routes), son template et son
    entrée de `phpstan-baseline.neon`, `EmailingParametersPageApp`, composants `Admin/Emailing/EmailingParameters/`
    (tests, snapshots et logos compris) et les six mutations legacy qu'ils sont seuls à utiliser, préfixe legacy
    d'`URL_MAP`, URL de la page dans le skill `verify-cap-collectif` (`back-office-checklist.md`,
    `features/admin-email-delivery-settings.md`). Après le nettoyage, le garde de la page vérifie encore les flags
    `emailing` et `emailing_parameters`.

#### Pages et paramètres

- **Section « carte des projets » de la page d'accueil** — à refondre
  - URL : `/admin/capco/app/section/{id}/edit` (section de type `projectsMap`)
  - Composant : `HomePageProjectsMapSectionConfigurationApp` (`Section/edit_projects_map.html.twig`,
    `SectionController`)
  - Reste : refonte. La liste des sections est refondue derrière le flag (`/admin-next/sections`) : pour ce type, son
    crayon mène encore à la page Sonata (`getDedicatedEditUrl` dans `HomePageSections/utils.ts`, marqueur d'attente
    `projects map section`). Les sections carrousel redirigent déjà vers Admin Next et la section « projets » est en
    rollout. Au nettoyage de la liste, garder `SectionAdmin` et l'action `edit` de `SectionController` tant que ces
    deux pages ne sont pas sorties du rollout.


#### Refontes fusionnées sous feature flag

Pages dont la refonte Admin Next est fusionnée derrière le feature flag de migration. La page Sonata reste
servie quand le flag est désactivé : son code legacy sera supprimé par une PR de nettoyage, après validation
métier (voir la recette « PR de nettoyage »). Ajouter la page ici **dans la PR qui fusionne la refonte
sous feature flag**, et non dans une PR de doc préalable : une page de cette section est forcément sur `preprod`.

- **Édition d'un utilisateur** — en rollout
  - URL : `/admin/capco/user/user/{id}/edit` → `/admin-next/user?id={globalId}`
  - Composant : `UserAdminPageApp` (`User/edit.html.twig`, `UserController`)
  - Reste : validation métier, puis nettoyage. La liste des utilisateurs reste sur Sonata : avec le flag,
    `UserController::editAction` redirige vers Admin Next (à retirer au nettoyage, avec le template).
- **Contact** — en rollout
  - URL : `/admin/contact/list` → `/admin-next/contact-settings`
  - Composant : `ContactAdminPageApp` (`ContactController` et `ContactAdmin` de l'AdminBundle, qui ne garde que la
    route `list`)
  - Reste : validation métier, puis nettoyage : contrôleur, `ContactAdmin` (service dans `admin.yaml`, ligne du
    dashboard dans `sonata_admin.yaml`), template `Contact/list.html.twig`, composants `Admin/Contact/` et mutations
    legacy. Le code personnalisé `contact.customcode` n'est plus édité sur cette page : il l'est sur
    `/admin-next/custom-code`.
- **Inscription** — en rollout
  - URL : `/admin/settings/pages.registration/list` → `/admin-next/registration-settings`
  - Composant : `RegistrationAdminApp` (`Settings/registration.html.twig`, `SettingsController::registrationAction`)
  - Reste : validation métier, puis nettoyage : action `registrationAction` et son template, catégorie
    `pages.registration` de `FeaturesCategoryResolver::$categories` (sinon la route générique
    `/admin/settings/{category}/list` reprend l'URL), `RegistrationAdminApp`, composants `Admin/Registration*` et
    mutations legacy (dont `UpdateRegistrationPageMutation`, qui n'enregistrait que le code personnalisé). Le code
    personnalisé `registration.customcode` n'est plus édité sur cette page : il l'est sur `/admin-next/custom-code`.
- **Section « projets » de la page d'accueil** — en rollout
  - URL : `/admin/capco/app/section/{id}/edit` (section de type `projects`) → `/admin-next/section/projects`
  - Composant : `HomePageProjectsSectionConfigurationApp` (`Section/edit_projects.html.twig`, `SectionController`)
  - La page Admin Next n'a pas d'id : la section est unique et la query `homePageProjectsSectionConfiguration` la
    trouve par son type. Sans le flag, son garde renvoie donc vers la liste Sonata des sections.
  - Reste : validation métier, puis nettoyage : branche `projects` de `SectionController::editAction` et son
    template, entrée `startup/`, composants `Admin/Section/HomePageProjectsSectionConfigurationPage*` et
    `DraggableProjectCard`, mutation legacy. Garder `HomePageProjectsSectionConfigurationPage.style.ts` tant que la
    page de la carte des projets l'importe.

#### Déjà sur Admin Next, route legacy à nettoyer

- **Liste des formulaires de dépôt** — à nettoyer
  - Route : `/admin/capco/app/proposalform/list` (encore active : `ProposalFormAdmin` garde la route `list`, le
    menu Sonata et la redirection après suppression y mènent, et un test Cypress la visite)
  - Code : template `list` déclaré dans `ProposalFormAdmin`, `ProposalForm/list.html.twig`. Le composant
    `AdminProposalFormListApp` n'est plus enregistré : la page s'affiche vide.
  - Remplacée par `/admin-next/forms` (lien de la sidebar). Supprimer le template seul ferait réapparaître la
    liste Sonata par défaut : rediriger la route vers Admin Next.

### Nettoyage (en plus de la recette ci-dessous)

Pour une page React legacy, l'étape « Code Sonata » de la recette de nettoyage devient :

- supprimer le contrôleur Symfony (ou seulement son action si le contrôleur en sert d'autres) et le template Twig ;
- vérifier avec `bin/console debug:router` qu'aucune route plus générique ne prend le relais sur le même chemin
  (route Sonata d'une Admin, déclarée après, ou `/admin/settings/{category}/list`) : la supprimer aussi, selon
  l'étape 6 de la recette de nettoyage (Admin d'entité ou catégorie de réglages). Si le contrôleur supprimé est le
  `baseControllerName` d'une Admin, cette Admin doit partir avec lui ;
- supprimer l'entrée `frontend/js/startup/<X>App.tsx` et son enregistrement dans `frontend/js/registrationAdmin.ts` ;
- supprimer les composants, mutations, tests et snapshots legacy devenus orphelins, après un grep de chaque nom
  sur `frontend/js/` (un composant peut être monté par plusieurs pages, ex: `ProjectAdminApp`) ;
- relancer `yarn relay` à la racine pour retirer les artefacts générés correspondants ;
- ne toucher ni au backend GraphQL ni aux tests Jest API, toujours utilisés par Admin Next.

## URL Sonata pendant le rollout

Pendant le rollout, la page Sonata reste servie, que le flag soit activé ou non : c'est la page Admin Next qui
renvoie vers Sonata quand le flag est désactivé. Une URL Sonata fonctionne donc jusqu'au nettoyage, et c'est la
PR de nettoyage qui la retire ou la remplace.

Chaque endroit du code qui conserve l'URL Sonata d'une page en rollout porte ce marqueur, en anglais, juste
au-dessus (même texte en PHP, et dans un commentaire `{# … #}` en Twig ; une précision propre à l'endroit peut
suivre, ex: une redirection temporaire) :

```typescript
// Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
```

`git grep "URL Sonata pendant le rollout"` liste ces endroits, ainsi que les marqueurs d'attente décrits plus bas.
Deux cas :

- **Bascule selon le flag** : garde de la page Admin Next (`withFeatureFlagRequired`), URL Sonata de repli calculée
  pour une page d'édition ou de création (ex: `getSonataOpinionUrl` dans `Opinions/utils.ts`),
  `SONATA_URL_BY_ADMIN_NEXT_URL`, `href` conditionnel et `URL_MAP` du menu legacy. Au nettoyage, ne garder que
  l'URL Admin Next (étapes 1 à 3 de la recette de nettoyage). Les tests de rollout des menus, déjà nommés « for
  rollout », ne portent pas le marqueur : ils sont supprimés à l'étape 4.
- **Lien en dur vers la page Sonata depuis une autre page** (tuile, bouton, redirection après une action, e-mail) :
  il garde l'URL Sonata pendant tout le rollout, sans condition sur le flag, et porte le marqueur. Au nettoyage, le
  remplacer par l'URL Admin Next. Un filtre Sonata passé en paramètre (`filter[<champ>][value]=…`) n'a pas
  d'équivalent automatique : utiliser le paramètre équivalent de la page Admin Next s'il existe, sinon demander s'il
  faut en ajouter un ou pointer vers la liste sans filtre. Un lien généré par nom de route (`path()`,
  `$router->generate()`, `UrlResolver`) porte aussi le marqueur et doit être rebranché **avant** la suppression de
  la route (étape 6 de la recette de nettoyage), sinon il lève une `RouteNotFoundException`. Seule exception :
  quand une redirection temporaire de la page Sonata vers Admin Next couvre déjà tous ces liens (ex:
  `UserController::editAction`), c'est la redirection qui porte le marqueur.
  Exemple : la tuile « N propositions » de l'onglet Contributions d'un projet sans étape de dépôt
  (`NoContributionsStep.tsx`) mène à
  `/admin/capco/app/opinion/list?filter[consultation__step__projectAbstractStep__project][value]=<id du projet>`.

Un lien vers une page Sonata **pas encore migrée**, dont on sait déjà qu'il devra suivre cette règle, porte un
marqueur d'attente qui nomme la page (ex: les tuiles arguments, amendements et sources de
`NoContributionsStep.tsx`) :

```typescript
// Sonata page not migrated yet (arguments): when its Admin Next page is merged, mark this link and switch it
// to Admin Next at the cleanup, see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
```

La PR qui fusionne la refonte de cette page sous feature flag cherche
`git grep "Sonata page not migrated yet (<page>)"` et remplace chaque marqueur d'attente trouvé par le marqueur de
rollout ; le lien garde l'URL Sonata jusqu'au nettoyage, comme tout lien en dur.

## Recette : PR de nettoyage, sortie du rollout d'une ou plusieurs pages

À appliquer uniquement aux pages dont la refonte a été validée. Plusieurs pages peuvent sortir dans la même PR.
Le feature flag `unstable__sonata_migration_to_admin_next` reste en place tant qu'une page est encore en
rollout : on retire seulement ses usages pour les pages qui sortent.

Pour chaque page qui sort :

1. **Page Admin Next** (`admin-next/pages/admin-next/<page>.tsx`, et la page d'édition associée s'il y en a une,
   ex: `video.tsx` en plus de `videos.tsx`) : remplacer le garde temporaire par le garde standard.
   ```typescript
   // Avant
   import { withFeatureFlagRequired } from '@utils/withPageAuthRequired'
   export const getServerSideProps = withFeatureFlagRequired(
     'unstable__sonata_migration_to_admin_next',
     '/admin/settings/pages.login/list',
   )
   // Après
   import withPageAuthRequired from '@utils/withPageAuthRequired'
   export const getServerSideProps = withPageAuthRequired
   ```
2. **Menu Admin Next** : retirer l'entrée de la page dans `SONATA_URL_BY_ADMIN_NEXT_URL`
   (`admin-next/components/BackOffice/SideBar/SideBar.utils.ts`). `SideBarItems.json` pointe déjà sur la route
   Admin Next : rien à y changer.
3. **Menu legacy** (`frontend/js/components/Admin/Sidebar/Sidebar.tsx`) : remplacer le `href` conditionnel par
   la route Admin Next en dur et supprimer le commentaire « Sonata route retained… ». Dans `URL_MAP`
   (`Sidebar.utils.tsx`), retirer le préfixe Sonata et garder le préfixe Admin Next.
4. **Tests unitaires des menus** (`SideBar.utils.test.ts`, `Sidebar-test.tsx`) : **supprimer** les tests de
   rollout de la page (paire « Sonata quand le flag est désactivé / Admin Next quand il est activé »), sans les
   remplacer par un test « utilise la route Admin Next » : une fois l'entrée retirée de
   `SONATA_URL_BY_ADMIN_NEXT_URL` et le `href` écrit en dur, un tel test ne ferait que relire la configuration du
   menu. Garder les tests qui testent une logique (voir l'étape 9 de la méthodologie).
5. **Specs Cypress** de la page : supprimer le `setupFeatureFlags({ unstable__sonata_migration_to_admin_next:
   true })` du `describe` (et son import s'il ne sert plus), ainsi que les éventuels `cy.setFeatureFlags(...)`,
   `cy.task('enable:feature' | 'disable:feature', ...)` ou `cy.enableFeatureFlag(...)` qui visent ce flag, et
   retirer la mention du flag de `@cypress-reason`. Ne pas supprimer les commandes
   `enableFeatureFlag`/`disableFeatureFlag` de `cypress/support/featureFlags.ts`, même si plus aucun spec ne
   les appelle : ce sont des utilitaires génériques. Un spec legacy qui visite encore la page Sonata (ex:
   `moderation/mergeProposal.cy.ts`, sur l'ancienne liste des propositions) est supprimé si le spec Admin Next
   couvre le même scénario, avec ses méthodes de page object devenues inutilisées. `.circleci/cypress-suites.cjs`
   liste certains specs fichier par fichier : y retirer le spec supprimé, puis lancer
   `node .circleci/cypress-suites.cjs`.
6. **Code Sonata**, selon le type de page :
   - **Admin d'entité** (`/admin/capco/app/<entité>/list`) : supprimer la classe
     `src/Capco/AdminBundle/Admin/<X>Admin.php`, son service dans `config/packages/admin.yaml`, sa ligne dans
     le groupe du dashboard de `config/packages/sonata_admin.yaml`, et ses entrées dans `phpstan-baseline.neon`
     (PHPStan ne signale pas les entrées orphelines, `reportUnmatchedIgnoredErrors: false`, il faut donc les
     retirer soi-même). Vérifier avant qu'aucune autre
     Admin ne dépende de celle-ci (`ModelListType`/`ModelAutocompleteType` vers la même entité, `addChild`).
   - **Catégorie de `/admin/settings/{category}/list`** : retirer seulement la catégorie de
     `FeaturesCategoryResolver::$categories`, ce qui fait répondre 404 à l'ancienne URL. Ne pas toucher au
     contrôleur, au template ni à `SiteParameterAdmin`, partagés avec les autres catégories (voir l'étape 14).
   - **Page React legacy servie par Symfony** : suivre « Nettoyage » dans la section « Variante : page React
     legacy servie par Symfony ».
   - **Admin d'entité dont une autre action reste sur Sonata** (ex: `ProposalAdmin`, dont la liste est sortie du
     rollout mais pas l'édition) : garder la classe, son service, sa ligne du dashboard et ses règles de
     `security.yaml`, et ne retirer que ce qui sert la liste :
     - les routes `list` et `batch` (`clearExcept(['edit'])`), le template `list` et les templates de colonnes
       devenus orphelins (grep de chacun : `Proposal/project_list_field.html.twig` sert aussi à d'autres Admins) ;
     - `configureListFields`, `configureDatagridFilters`, `createQuery`, `getList` et `$datagridValues`. Sonata
       teste la route avant de lier la liste. Dans le template d'édition des propositions, le bouton « Retour à
       la liste » pointe directement vers `/admin-next/proposals` ;
     - les composants montés sur la liste par `standard_layout.html.twig` (ex: `ProposalCreateFusionButtonApp`,
       sous la condition `admin.hasSubject == false`), puis le code legacy devenu orphelin ;
     - garder le préfixe Sonata dans `URL_MAP` et le cas particulier de `SidebarLink.tsx` qui rattachent la page
       restante à l'entrée de menu Admin Next, en remplaçant le commentaire de rollout par la règle ;
     - les autres routes de l'Admin qui n'ont plus d'appelant (ex: `delete`, `duplicate`) et leurs actions de
       contrôleur. Le handler de sécurité Sonata est `noop` : une route n'est protégée que par `security.yaml`, qui
       peut ouvrir le préfixe à `ROLE_USER`, et par un voter appelé dans le contrôleur ;
     - pour que l'ancienne URL de la liste mène à Admin Next (ex: `ProposalFormAdmin`), garder la route `list` et
       faire rediriger `listAction`. Retirer seulement le template `list` réafficherait la liste Sonata par défaut.
   - **Page Twig rendue par un contrôleur Symfony dédié** (ex: `/admin/reporting`, ancien `RecentReportingController`,
     souvent en plus d'une Admin d'entité qui sert la fiche `show` et les actions) :
     - supprimer le contrôleur (ou seulement son action), son template et les services qui ne servaient qu'à lui
       (ex: `RecentReportingResolver`). Chercher chaque service dans `config/` : il peut être déclaré à la fois dans
       `config/packages/admin.yaml` et dans `config/packages/services.xml`. Ce dernier n'est pas chargé par le kernel
       (`MicroKernelTrait` n'importe que les `*.yaml` de `config/packages/`), mais sa déclaration doit partir aussi ;
     - retirer les entrées de menu Sonata codées en dur dans `standard_layout.html.twig` (ex: l'include de
       `RecentReporting/list_items.html.twig`) et les cas particuliers du menu legacy (`SidebarLink.tsx`) ;
     - **avant** de supprimer l'Admin, rebrancher sur l'URL Admin Next les liens générés par nom de route hors des
       menus (`UrlResolver`, e-mails) : générer une route supprimée lève une `RouteNotFoundException`. Pour les
       signalements, `UrlResolver::getReportedUrl()` renvoie `/admin-next/reporting?id=<id>`. Une URL Admin Next
       absolue se construit avec le contexte du routeur (`$router->getContext()`, schéma et hôte, comme
       `SmsNotifier`), pas avec la requête : l'e-mail peut partir d'un consumer. Vérifier le lien dans le test de
       l'e-mail s'il en existe un (ex: `OperationalEmailTest::testNewReportNotifiesAdministrationWithReportLink`) ;
     - remplacer la redirection du contrôleur Sonata par une route Symfony dédiée si des liens vers l'ancienne
       fiche ont été envoyés par e-mail. Pour les signalements, elle reprend l'identifiant dans `?id=` ;
     - suivre ensuite le cas « Admin d’entité » pour l'Admin elle-même.
   - Quel que soit le type de page : remplacer par l'URL Admin Next les liens en dur vers la page Sonata depuis
     d'autres pages, selon la section « URL Sonata pendant le rollout ».
   - Dans tous les cas, supprimer aussi ce qui ne servait qu'au code supprimé, après un grep de chaque nom :
     méthodes de repository (ex: `ReportingRepository::getRecentOrdered()`), fonctions Twig et leur méthode de
     runtime (ex: `all_custom_fonts()`, appelée par le seul template de la liste Sonata des polices), méthodes
     d'entité documentées « Useful for sonata admin » (ex: `Proposal::titleInfo()`), état et actions redux du front
     legacy qui ne servaient qu'aux composants supprimés (ex: `isCreatingFusion`, `openCreateFusionModal` dans
     `redux/modules/proposal.ts`). Retirer leurs entrées de `phpstan-baseline.neon` en cherchant aussi le nom du
     membre dans les messages, pas seulement le chemin du fichier supprimé : une entrée peut viser un fichier
     conservé (ex: la `TwigFunction` `'getAllFonts'` de `FontExtension.php`). Réécrire les commentaires qui
     citaient le code supprimé (« Same behavior as the Sonata ReportingController », « like the former Sonata
     list ») en énonçant la règle.
   - Ne pas toucher aux clés de traduction (`translations/` est généré) ni au backend GraphQL de la page.
7. **Vérifier** : `git grep` de l'URL Sonata, du nom de ses routes (`admin_capco_app_<entité>_*`), du nom de la
   classe Admin et de la chaîne de catégorie (en dehors
   des fixtures, des migrations Doctrine et de ce fichier) ne doit plus rien renvoyer, et
   `git grep "URL Sonata pendant le rollout"` ne doit plus rien renvoyer pour les pages qui sortent du rollout.
   Faire de même pour les noms d'opérations et de fragments Relay des fichiers legacy supprimés (ex:
   `FontAdminPageQuery`, `LocaleAdminForm_query`), sans `-w` : la compilation Relay ne signale pas un
   `cy.interceptGraphQLOperation` resté sur une opération disparue. Lancer ensuite
   la quality gate PHP d'AGENTS.md, `bin/console lint:container` (services Sonata supprimés), les tests Jest des
   deux menus, `yarn ts` dans `admin-next/`, et les specs Cypress de la page **avec le flag désactivé**. Après
   un spec qui l'activait sans le désactiver, le flag peut rester actif dans le namespace Redis `test` : le
   désactiver avant de lancer le spec, sinon le run ne prouve rien.
   `bin/console router:match <ancienne URL>` doit renvoyer `capco_app_cms` : cette route `/{url}` ne sert qu'à
   générer des URL et n'a pas de contrôleur, Symfony répond donc 404 (un visiteur non connecté est d'abord
   redirigé vers la connexion par la règle `^/admin`). Toute autre route signifie qu'une route Sonata ou Symfony
   sert encore l'ancienne URL.
   Enfin, `git ls-files 'loco-import-*'` ne doit rien renvoyer : supprimer dans cette PR un fichier d'import Loco
   committé par la refonte ou par une autre PR, en suivant le piège « Clés de traduction créées par une refonte ».

**Ne jamais supprimer le code qui pourrait servir à une prochaine refonte** (le flag, `withFeatureFlagRequired`,
`SONATA_URL_BY_ADMIN_NEXT_URL`, les commandes Cypress de feature flag, le contrôleur générique des réglages…) tant
que l'utilisateurice n'a pas dit explicitement que les refontes Sonata sont terminées. Certaines refontes ne sont
pas encore commencées, et des pages fusionnées peuvent ne pas encore être validées : une page fusionnée n'est pas
une page sortie du rollout. On ne nettoie que les pages que l'utilisateurice désigne comme validées.

**Uniquement quand l'utilisateurice annonce explicitement la fin des refontes**, supprimer aussi le flag lui-même : constante et listes de
`src/Capco/AppBundle/Toggle/Manager.php`, valeur de `InternalFeatureFlagType.types.yaml` (puis regénérer les
schémas), valeurs par défaut (`admin-next/shared/hooks/useFeatureFlag.ts`, `admin-next/tests/mocks.tsx`,
`admin-next/utils/feature-flags-resolver.ts`, `frontend/js/redux/modules/default.ts`, `frontend/js/types.ts`),
entrée de `admin-next/components/BackOffice/FeatureList/FeatureItems.json`, snapshots qui le contiennent
(`Query_featureFlags.js.snap`, snapshots Jest du front), `SONATA_URL_BY_ADMIN_NEXT_URL` et la substitution
associée dans `getSideBarItemsFiltered`, et `withFeatureFlagRequired` s'il n'a plus d'appelant.

## Patterns de référence dans `admin-next/`

> Certains fichiers cités dans ce document vivent sur des branches parallèles pas encore fusionnées : la doc est
> fusionnée avant le code qu'elle décrit, pour servir aux refontes menées en parallèle. Si un fichier cité
> n'existe pas sur la branche courante, le lire depuis sa branche (`git log --all --oneline -- <chemin>` puis
> `git show <sha>:<chemin>`) ou suivre la recette autonome correspondante quand il y en a une.

Selon la forme des données à afficher, s'inspirer du composant le plus proche :

- **Liste plate non paginée avec action d'édition en pencil** (~ce que fait `ProjectType`, `HttpRedirect`) :
  `admin-next/components/BackOffice/Redirection/CustomRedirection.tsx` — `Table` + `Table.Thead`/`Table.Th`
  par colonne + `Table.Tbody`/`Table.Tr`/`Table.Td` + `ButtonQuickAction icon={CapUIIcon.Pencil}` en dernière
  colonne.
- **`Table.Th` : pas de `lineHeight="sm"`.** Beaucoup de listes existantes l'écrivent sur chaque en-tête, mais
  `sm` n'est pas une clé de `lineHeights` dans le thème CapUI (`S`, `M`, `Normal`, `L`, `XL`, `XXL`) : la valeur
  est émise telle quelle (`line-height: sm`), le navigateur l'ignore. `Table.Th` applique déjà le style `h5`
  (`lineHeight` `S`, 16 px). Écrire `<Table.Th>…</Table.Th>` sans ce prop. Plus généralement, ne pas recopier
  un prop de style sans vérifier qu'il a un effet.
- **Liste de cards à un seul "label"** (ex: `GlobalDistrict`) : `GeographicalAreasList.tsx` — `ListCard` +
  `ListCard.Item` + `ButtonQuickAction` (pencil/trash) dans un `ButtonGroup`.
- **Couleur des `ButtonQuickAction`** : le bouton d'édition (`icon={CapUIIcon.Pencil}`) doit avoir
  `variantColor="primary"`, le bouton de suppression (`icon={CapUIIcon.Trash}`) doit avoir
  `variantColor="danger"`.
- **Colonne « ID » d'une liste Sonata** : proposer de ne pas la reprendre. En production c'est un UUID illisible ;
  sans le filtre par ID de Sonata, il ne permet plus de retrouver un élément ; il figure déjà dans l'URL de la page
  d'édition et, le cas échéant, dans l'export. Retirée sur la liste des propositions de consultation.
- **Liste à beaucoup de colonnes (une dizaine ou plus) qui déborde de la page** : `sx={{ tableLayout: 'fixed' }}` sur
  la `Table`, une largeur en pourcentage sur chaque `Table.Th` (total 100 %, la table ne peut plus dépasser), et dans
  le même `sx` `'.cap-table__th, .cap-table__td': { px: 'xs', overflowWrap: 'anywhere' }` : le padding de 16 px des
  cellules CapUI coûte sinon plus de 400 px sur 13 colonnes, et les mots longs se coupent au lieu de pousser la
  colonne. Un `Tag` prend `maxWidth="100%"` et son texte dans `Tag.Label` (ellipsis, texte complet au survol) ; la
  colonne des `ButtonQuickAction` un `Flex wrap="wrap"`. Calibrer les pourcentages sur un écran de 1 440 px (zone
  utile de 1 104 px) : en-têtes d'un seul mot et dates sans coupure. Voir `Opinions/OpinionList.tsx`.
- **Extrait d'un contenu qui peut contenir du HTML dans une cellule** (ex: contenu d'un argument, texte brut sur le
  site public mais `<p>…</p>` dans les fixtures) : `htmlDecode` (`@shared/utils/htmlDecode`, qui passe par
  `DOMParser` dans un document inerte), puis tronquer. Pas `stripHTML` (`@shared/utils/stripHTML`) : il affecte
  `innerHTML` d'une `div` du document, où les images se chargent et un attribut `onerror` s'exécute. Voir
  `getExcerpt` dans `Arguments/utils.ts`.
- **Texte d'aide en gris** (ex: texte explicatif au-dessus d'une liste, comme `multi-language-help-text` dans
  `Locales/LocalesList.tsx`) : `<Text color="gray.600">`. `gray.500` (couleur de la mention « Facultatif » de
  beaucoup de formulaires existants) n'a pas un contraste suffisant sur fond blanc : ne pas la reprendre pour du
  texte, utiliser `gray.600` au minimum.
- **Dimensions : tokens du DS ou `pxToRem`, jamais de valeur brute** : pour les espacements (`p`, `m*`, `gap`,
  `spacing`…), utiliser les tokens sémantiques de CapUI (`xxs` 4 px, `xs` 8 px, `sm` 12 px, `md` 16 px, `lg` 24 px,
  `xl` 32 px, `xxl` 48 px), pas les valeurs numériques (`p={6}`, `mb={4}`) : ce sont l'ancienne échelle
  `LEGACY_SPACING` de CapUI, encore très présente dans le code existant, à ne pas reprendre. Pour une valeur hors
  tokens (largeur, hauteur, rayon…), utiliser `pxToRem` (`@shared/utils/pxToRem`), ex. `maxWidth={pxToRem(300)}`,
  jamais `"300px"`. Avant de rendre la main, vérifier tout le diff de la PR. Exemple : `Locales/LocalesList.tsx`.
  Un rayon sur certains coins seulement prend les props de coin avec un token, pas une chaîne en px
  (`borderBottomLeftRadius="normal"`…). Voir les mentions de
  `QuestionnaireAdmin/Results/QuestionnaireAdminResultsMajority.tsx`.
- **Page à onglets** (ex: édition d'un questionnaire) : la barre d'onglets occupe toute la largeur en haut de la
  page, juste sous la barre de navigation, sans coins arrondis. Le contenu de chaque onglet vient en dessous, dans
  un conteneur blanc arrondi sur ses quatre coins (`borderRadius="accordion"`, `p="lg"`), entouré de la marge de la
  page. Le `TabBar` de CapUI rend la barre et les panneaux côte à côte : ses props ne s'appliquent qu'à la barre.
  Lui passer `position="absolute" top={0} left={0} width="100%" height={pxToRem(48)}` (la barre se place alors en
  haut du conteneur de `Layout`, qui est en `position: relative`), et décaler le contenu de la même hauteur avec
  `pt={pxToRem(48)}` sur le parent du `TabBar`. Voir `QuestionnaireAdmin/QuestionnaireAdminPage.tsx` et
  `pages/admin-next/project/[projectId].tsx`.
- **`InfoMessage` posé dans la colonne de la page** (au-dessus des blocs blancs, ex: message « Mailjet Sandbox » des
  pages d'emailing) : `alignSelf="flex-start"`, pour qu'il prenne la largeur de son texte et non toute la largeur de
  la page. Voir `Emailing/MailjetSandboxMessage.tsx`.
- **Conteneur blanc d'une page (liste, formulaire, paramètres) : `p="lg"` (24 px) et `borderRadius="accordion"`
  (8 px), sans marge propre.** Le contenu de `Layout` a déjà une marge de 24 px autour du fond gris : un `m`,
  `mt` ou `mb` sur le conteneur s'y ajoute et décale la page par rapport aux autres. Plusieurs conteneurs
  empilés sont espacés par leur parent (`Flex direction="column" spacing="lg"`), pas par un `mb` sur chacun.
  L'état vide d'une liste garde son padding (`py="96px" px="111px"`) mais prend le même rayon, sans marge.
  `UI/Section/Section.tsx` applique ces valeurs. Exemples : `pages/admin-next/proposals.tsx`,
  `pages/admin-next/domain-url.tsx` (deux conteneurs empilés), `Events/EventListNoResult.tsx` (état vide).
- **Titre d'un conteneur blanc ou d'un bloc qu'il contient : `Section.Title` (`@ui/Section`) avec un `id`, sans
  surcharger son style**, y compris hors d'un `Section`. Sauf états vides avec illustration, modales, tuiles
  `CountSection` et libellés de champs. Exemple : `Domain/Domain.tsx`.
- **Sélecteur de langue d'une page ou d'une modale : aligné à gauche, au-dessus des champs, `width={pxToRem(180)}`.**
  Dans un panneau latéral à 30 %, il prend la largeur de la colonne. Exemple : `CharterSettings/CharterSettingsForm.tsx`.
- **Liste paginée (Relay connection) avec recherche / infinite scroll** : `ProjectList.tsx` / `PostList.tsx`
  (`usePaginationFragment` + `Table.Tbody useInfiniteScroll`) ou `UserGroupsList.tsx`.
- **Lisibilité du JSX** : nommer une condition composée ou réutilisée avant le rendu. Lorsqu'une ligne
  transforme plusieurs données ou porte des actions, lui donner un composant et un fragment Relay dédiés,
  comme dans `Opinions/OpinionItem.tsx`.
- **Entité avec traductions multi-langues + media** : `UserTypesList.tsx` / `UserTypeModal.tsx` (Types de profil).
- **Formulaire de champ couleur** : utiliser `FieldInput type="colorPicker"` (du package `@cap-collectif/form`,
  wrapper autour de `ColorPicker` de `@cap-collectif/ui`) — voir l'exemple dans
  `admin-next/components/BackOffice/Steps/ProposalStep/ProposalStepStatuses.tsx`. Ne pas réinventer un input
  color custom.
- **Page d'édition migrée dont la liste reste sur Sonata** (ex: édition d'un utilisateur, `/admin-next/user?id=`) :
  les liens vers l'édition sont dispersés (`path('admin_capco_user_user_edit')` dans les templates Twig de la liste
  et d'autres pages, resolver `adminUrl`, redirections après création). Plutôt que de les rendre tous conditionnels,
  faire rediriger l'action Sonata d'édition vers Admin Next quand le flag de migration est actif (voir
  `UserController::editAction`). Dans l'autre sens, la route Sonata dépend de l'objet : `withFeatureFlagRequired`
  prend une URL fixe, donc envelopper le garde dans un `getServerSideProps` qui décode l'id (`fromGlobalId`) pour
  construire l'URL Sonata de repli (voir `withUserAdminPageRequired` dans `components/BackOffice/UserAdmin/utils.ts`).
  Ajouter la page dans `relatedHrefs` de l'entrée de la liste, même si celle-ci pointe encore vers Sonata.
  Quand la liste rejoint le rollout, vérifier aussi les liens depuis la fiche vers la liste, notamment le fil
  d'Ariane, les boutons Retour, la page introuvable et la redirection après suppression.
- **Page d'édition d'un objet unique, sans id dans l'URL** (ex: section « projets » de la page d'accueil,
  `/admin-next/section/projects`, que la query trouve par son type) : la route Sonata contient l'id, que le garde ne
  connaît pas. Le garde renvoie alors vers la liste Sonata (`withFeatureFlagRequired(flag, <URL de la liste>)`),
  avec le marqueur de rollout, plutôt que de charger l'objet côté serveur pour construire l'URL d'édition.
  Les pages des sections de la page d'accueil partagent l'encart à 30 % (`Sections/SectionFormSide.tsx` :
  accordéons « Publication » et « Multilingue ») et la validation du titre et du sous-titre de chaque langue
  (`Sections/translationsSchema.ts`) : les réutiliser pour une autre section plutôt que de les recopier.
- **Carte qui règle une position enregistrée (centre et zoom saisis dans des champs)** (ex: section « carte des
  projets », `/admin-next/section/projects-map`) : la carte affiche les valeurs des champs, c'est-à-dire la vue qui
  sera enregistrée. Un `useEffect` appelle `map.setView` quand la latitude, la longitude ou le zoom changent. Un
  clic sur la carte écrit le centre (`setValue` avec `shouldDirty` et `shouldValidate`). `zoomend` n'écrit le zoom
  que s'il diffère du champ, pour ne pas boucler avec `setView`. La recherche d'adresse posée sur la carte n'est pas
  enregistrée : son champ a son propre `useForm`, pour ne pas rendre le formulaire de la page « modifié ». Voir
  `Sections/ProjectsMap/ProjectsMapSectionMap.tsx` et `ProjectsMapSectionForm.tsx`.
- **Liste + fiche Sonata (`show`) migrées en une liste avec modale de détail** (ex: signalements, `/admin/reporting` et
  `/admin/capco/app/reporting/{id}/show` → `/admin-next/reporting`) : la page lit `?id=` au montage pour ouvrir la
  modale directement. Pendant le rollout, l'action `show` du contrôleur Sonata redirige vers
  `/admin-next/<liste>?id=<id>` quand le flag de migration est actif, comme `UserController::editAction` : les liens
  externes vers la fiche (e-mails déjà envoyés, `UrlResolver`) continuent de fonctionner sans être modifiés. Au
  nettoyage, une route Symfony dédiée redirige les anciens liens d'e-mails, et `UrlResolver` génère directement
  l'URL Admin Next pour les nouveaux e-mails (voir l'étape 6 de la recette de nettoyage). La modale charge son
  objet avec `reporting(id:)`, ce qui lui permet d'afficher aussi les signalements absents de la première page. Voir
  `components/BackOffice/Reporting/`.
- **Plusieurs onglets avec chacun son formulaire** (ex: édition d'un utilisateur) : `TabBar` (`@cap-collectif/ui`)
  ne rend que l'onglet actif et démonte les autres, contrairement aux `Tabs` de react-bootstrap du legacy. Créer
  les `useForm` dans le composant parent et les passer aux onglets (`methods`), sinon une saisie non enregistrée
  est perdue au changement d'onglet. Voir `UserAdmin/UserAdminPage.tsx`.
- **Page d'édition dédiée avec `?id=` en query param** (plutôt qu'une modale) : voir le couple
  `pages/admin-next/geographical-area.tsx` (lecture via `node(id:)` + `useUrlState('id', '')`) et
  `components/BackOffice/GeographicalArea/GeographicalAreaForm.tsx`. Déclarer la page d'édition dans le
  `relatedHrefs` de l'item de menu de la liste (`SideBarItems.json`) pour qu'elle hérite de son rôle requis.
  - **Format « articles » (formulaire à 70 % + encart latéral en accordéon à 30 %)** :
    `pages/admin-next/custom-pages.tsx` / `custom-page.tsx` et `components/BackOffice/CustomPages/` (pages
    personnalisées). Pendant le rollout, les deux pages portaient le garde `withFeatureFlagRequired`, pas
    seulement la liste. L'encart reprend la taille d'accordéon des articles
    (`CapUIAccordionSize.md`, `PostFormSide.tsx`) ; un uploader dans un accordéon suit
    `OrganizationConfigFormSide.tsx` (`UPLOADER_SIZE.SM`, `isFullWidth`, `FormGuideline` pour formats/poids).
  - **Page de réglages legacy en plusieurs blocs** (ex: page contact, blocs « Contenus » et « Avancé » plus un
    sélecteur de langue en en-tête) : ce même format a été demandé à la place des blocs empilés. Les champs
    principaux vont dans le conteneur blanc à 70 %. Le sélecteur de langue devient l'accordéon « Multilingue »
    (`capco.module.multilangue`, ouvert par défaut), et le bloc « Avancé » un accordéon « Avancé » (méta-description en
    `textarea` `CapInputSize.Sm`, image réseaux sociaux). Le bouton « Enregistrer » se place **dans** le conteneur
    blanc, sous son dernier élément, jamais seul sur le fond gris de la page. Voir `ContactSettings/ContactSettingsForm.tsx`.
    Un bloc qui ne contiendrait plus que du code personnalisé ne devient pas un accordéon (étape 2 de la méthodologie).
    **Pas de `Heading` (`h4`…) pour titrer les blocs du conteneur à 70 %** : la page n'a aucun titre de niveau
    supérieur, donc ces titres cassent l'ordre des titres (accessibilité) et divergent du reste du BO. Le titre de la
    carte est un `Section.Title`. Les blocs suivants sont des accordéons au style des formulaires d'étape (mêmes
    props, pour le même espacement) :

    ```tsx
    <Section.Title id="registration-settings-communication" mb="md">
      {intl.formatMessage({ id: 'communication' })}
    </Section.Title>
    {/* champs du premier bloc */}
    <Accordion
      color={CapUIAccordionColor.white}
      defaultAccordion={['registration-settings-collected-data', 'registration-settings-newsletter']}
      allowMultiple
      sx={{ summary: { pl: 0 } }}
      spacing="md"
    >
      <Accordion.Item id="registration-settings-collected-data">
        <Accordion.Button>{intl.formatMessage({ id: 'received-data' })}</Accordion.Button>
        <Accordion.Panel>{/* champs du bloc */}</Accordion.Panel>
      </Accordion.Item>
    </Accordion>
    ```

    Exemple : la page d'inscription (titre de carte « Communication », accordéons « Données recueillies » et « Lettre
    d'information », ouverts par défaut pour garder leurs champs visibles), dont les réglages d'accès (autoriser
    l'inscription, domaines autorisés) forment l'accordéon « Autorisation » (`allow`) de l'encart à 30 % : voir
    `RegistrationSettings/RegistrationSettingsForm.tsx`.
- **Page dédiée création/édition avec accordéons à droite (layout de `/post`), multilangue inclus** :
  `components/BackOffice/Themes/ThemeFormWrapper.tsx` (+ `ThemeForm.tsx`, `ThemeFormSide.tsx`) — colonne
  principale à 70 % (titre, auteur, sous-titre, uploader d'image, `TextEditor`), accordéons à 30 % (« Publication »
  avec `Switch` publié/position/statut, « Multilingue » avec `Select` de langue piloté hors formulaire, « Avancée »
  avec méta-description/code personnalisé). Un champ par langue (`${locale}-title`...) est chargé au montage ; toutes
  les langues sont envoyées, le back supprime la traduction d'une langue dont tous les champs sont vides (hors langue
  par défaut) et laisse intactes les langues absentes de l'input. Liste associée : `ThemeList.tsx`,
  sur le modèle de `VideoList.tsx`.
  **Accordéon « Multilingue »** (toutes les pages BO concernées) : titre `capco.module.multilangue`, et le label du
  `Select` de langue utilise la clé `global.current-content-language` (« Langue du contenu actuel »), comme dans
  `PostFormSide.tsx`. Ne pas inventer une autre clé ni un libellé différent.
  **Accordéon « Avancée »** : le titre utilise la clé `global.advanced.text` (et non `admin.fields.page.advanced`).
  Les champs de cet accordéon n'ont pas la mention « Facultatif » (`global.optional`), et « Code personnalisé » /
  « Méta-description » n'ont pas de `FormGuideline` : superflus, ne pas les ajouter.
- **Création précédée d'un choix (type, catégorie…) et formulaire migré avec la liste** (ex: propositions de
  consultation, `/admin/capco/app/opinion/list` → `/admin-next/opinions`) : le bouton de création ouvre une modale
  de liens vers `/admin-next/<entité>?<choix>Id=…` (contenu chargé dans le render-prop de `Modal`, donc à
  l'ouverture seulement), et la page d'édition sert aussi la création selon le paramètre présent. Pendant le
  rollout, son garde calcule l'URL Sonata de repli d'après ce paramètre (édition, création ou liste) : voir
  `withOpinionAdminPageRequired` dans `components/BackOffice/Opinions/utils.ts`. Une liste d'au plus quelques
  centaines d'éléments sans pagination côté API (ex: consultations) se charge avec un `first` élevé, nommé en
  constante. Quand le choix porte sur une liste longue (ex: la proposition d'une source, parmi toutes les
  propositions), la modale contient un select asynchrone avec recherche (`OpinionListField`), validé par un schéma
  yup, et un bouton « Continuer » qui ouvre la page de création avec le paramètre : voir `CreateSourceModal.tsx`.
  Le parent reste modifiable sur la page, avec le même select prérempli.
- **Flèches « Réordonner » d'une liste Sonata (`PositionableController` : sections de la page d'accueil, contenus mis
  en avant)** : deux `ButtonQuickAction` (`CapUIIcon.ArrowUp`/`ArrowDown`, `variantColor="hierarchy"`) dans une
  première colonne sans libellé, et une mutation `move` (`direction: UP | DOWN`) qui reproduit
  `PositionableController::move` : échange avec la voisine parmi les objets dont les features sont actives
  (`PositionableResolver::getDisplayableOrdered()`), puis renumérotation de ces objets à partir de 0. Départager les
  positions égales par `id` dans `getAllOrderedByPosition()`, comme la liste : sinon deux objets de même position
  peuvent ne pas bouger. Désactiver la flèche du haut sur la première ligne, celle du bas sur la dernière (en tenant
  compte de `hasNext`), et toutes les flèches pendant une recherche : la voisine est celle de la liste complète, pas
  des résultats. Voir `HomePageSections/HomePageSectionItem.tsx` et `MoveHomePageSectionMutation.php`.
- **Formulaire Sonata dont les champs dépendent du type de l'objet** (ex: `Section::$fieldsForType`, lu par
  `SectionAdmin::configureFormFields`) : une seule modale, avec la table des champs par type recopiée côté client
  (`FIELDS_BY_TYPE`) ; la mutation `update` ignore les champs que le type n'affiche pas, comme le formulaire Sonata qui
  ne les soumettait pas. Les types que le contrôleur Sonata envoie vers une autre page (`editAction` qui rend un autre
  template ou redirige) gardent un lien vers cette page au lieu de la modale.
- **Recherche remplaçant le bouton « Filtres » de Sonata** : le ou les champs recherchés dépendent du ticket
  (titre, email, nom…). Ne pas supposer : demander lequel s'applique si le ticket ne le dit pas.
- **Retrait des actions groupées et de la pagination visible** : vérifier si le pied de tableau Sonata
  affichait aussi le nombre total de résultats. Si le compteur reste utile, le reprendre séparément avec
  le `totalCount` de la connexion, y compris après une recherche. Adapter le message de liste vide aux
  contrôles présents sur la page.
- **Page "wrapper" standard** : toute page admin-next suit le même squelette —
  `Layout navTitle={...}` + `Suspense fallback={<Spinner .../>}` + `export const getServerSideProps = withPageAuthRequired`.
  Le rôle requis (le cas échéant) se règle dans `rolesRequired` de `SideBarItems.json`, pas dans le code de
  la page — voir l'étape 4 de la méthodologie.
- **Bouton booléen (activer/désactiver un champ simple)** : ne pas faire un bouton texte "Activer"/"Désactiver" —
  utiliser le composant `Switch` de `@cap-collectif/ui` (`checked={value} onChange={() => mutation(...)}`).
  Deux variantes possibles selon la consigne :
  - **Par défaut : toggle uniquement dans la modale d'édition** — la colonne liste affiche juste un statut,
    pas un contrôle interactif — utiliser un `Tag` avec `variantColor="success"` + `global.yes` ("Oui", vert)
    si `true`, `variantColor="infoGray"` + `global.no` ("Non", gris) si `false`, plutôt qu'une checkbox/case
    non cliquable qui induirait en erreur sur l'interactivité. Le `Switch` reste alors uniquement dans la
    modale d'édition. C'est le cas par défaut : sauf consigne explicite contraire, "remplacer un booléen par
    un Switch" veut dire "dans la modale", pas "dans la liste". Ça reste vrai quand la liste Sonata permettait
    l'édition inline (`'editable' => true` dans `configureListFields`) : confirmé sur la page des inscrits à la
    lettre d'information.
  - **Cas marginal : toggle éditable directement dans la liste** (comme `CardFacebook.tsx`) : `Switch` dans
    la colonne, une seule mutation `update` avec tous les champs optionnels sauf l'id (voir point "CRUD
    complet") permet d'envoyer soit l'objet complet (modale), soit juste `{id, isEnabled}` (Switch
    dans la liste). Voir l'exemple dans
    `admin-next/components/BackOffice/Authentication/SSOList/Facebook/CardFacebook.tsx`. Ne suivre ce pattern
    que si la consigne le demande explicitement (ex. besoin de toggler rapidement plusieurs entités sans
    ouvrir de modale) — ne pas l'utiliser par défaut.
- **CRUD complet (create/edit/delete) dans une seule modale**, comme demandé pour `UserTypesList.tsx` /
  `UserTypeModal.tsx` : un unique composant modale reçoit un prop optionnel (l'entité à éditer, absent =
  mode création) et gère les trois actions. Le bouton "Modifier" (pencil) dans la liste ouvre la modale en
  mode édition ; le bouton "Supprimer" est **dans le footer de cette même modale d'édition**, pas un
  `Popover`/une modale de confirmation séparée (contrairement à
  `Redirection/DeleteRedirectModal.tsx`, qui utilise un `Popover` — ne pas suivre ce pattern-là si la
  consigne demande explicitement des modales pour les 3 actions). Utiliser un état de chargement séparé pour
  le bouton delete (ex. `isDeleting`) plutôt que `formState.isSubmitting` de react-hook-form, qui ne reflète
  que les soumissions passées par `handleSubmit`.
- **Bouton de création au-dessus d'une liste/`Table`** : le laisser aligné à gauche (comportement par défaut d'un `Flex`) et lui donner `variantSize="small"` — c'est la taille
  standard pour ce type de bouton d'action au-dessus d'une liste admin-next, pas `"big"` (réservé aux boutons
  de `Modal.Footer`).
- **Barre d'outils d'une liste avec un export** : comme sur `/admin-next/events` (`Events/EventListPage.tsx`), le
  bouton de création à gauche, le champ de recherche juste après, et le bouton d'export **tout à droite**
  (`variant="secondary"`, `variantColor="primary"`, `variantSize="small"`). Ne pas le placer entre la création et
  la recherche.
  ```tsx
  <Flex alignItems="center" justify="space-between" spacing="lg">
    <Flex alignItems="center" spacing="lg">
      {/* Create button, then Search */}
    </Flex>
    {/* Export button */}
  </Flex>
  ```
  Voir `pages/admin-next/arguments.tsx`.
- **Colonne d'action contenant un ou plusieurs boutons dans une `Table`** (ex: `ButtonQuickAction`, `Button`,
  `SettingModal`/`ImageModal`...) : centrer les boutons dans leur colonne, ni ferrés à gauche (comportement par
  défaut) ni à droite (`justify="flex-end"`) :
  - Sur chaque `Table.Td` de cette colonne : wrapper le(s) bouton(s) dans un `<Flex justifyContent="center">`.
  - Si la colonne a un libellé, le centrer aussi : `display="flex" justifyContent="center"` sur son `Table.Th`.
  - Sur un tableau de peu de colonnes (pages de réglages, `NewsletterSubscriptionList.tsx`), donner
    `width="10%"` au `Table.Th` de la colonne : sans largeur, la table répartit l'espace libre entre toutes les
    colonnes et celle des boutons devient très large.
  - **Si la colonne ne contient que des `ButtonQuickAction`**, y compris quand ils servent de `disclosure` à une
    modale (`SettingModal`, `ImageModal`…), ne pas lui donner de libellé : `<Table.Th />` vide, comme dans
    `PostList.tsx`, `ProjectList.tsx` ou `VideoList.tsx`. Chaque `ButtonQuickAction` porte déjà son intitulé dans
    `label` (infobulle et nom accessible).
  Voir `ProjectSettingsList.tsx` (le `Table.Th` vide et les deux `Table.Td` de la colonne, celui de
  `ProjectFeatureRow` et celui de `settings.map(...)`).
- **Élément cliquable d'une ligne de `Table` (titre, auteur…) : texte simple, souligné au survol de la ligne, en
  `primary.base` au survol de l'élément.** Pas de couleur ni de gras au repos : le texte garde la couleur et la
  graisse de la cellule. `@cap-collectif/ui` le fait nativement pour les liens : au survol d'une ligne, `Table.Tr`
  passe son fond en `gray.100` et souligne tous ses `<a>` ; au survol d'un `<a>`, `Table.Td` le passe en
  `primary.base`. Pour un lien de navigation, un `Link` sans couleur suffit (voir `PostItem.tsx`).
  Pour un titre qui ouvre une modale, utiliser un `<button>` sans style plutôt que `Button variant="link"`, qui est
  bleu, en gras et souligné en permanence. Les règles de `Table.Tr` et `Table.Td` ne ciblent que les `<a>` :
  reproduire les deux dans `sx`.
  ```tsx
  // A button, not a link: it opens the details modal instead of navigating
  <Box
    as="button"
    type="button"
    onClick={() => onShow(item.id)}
    textAlign="left"
    sx={{ '.cap-table__tr:hover &': { textDecoration: 'underline' }, '&:hover': { color: 'primary.base' } }}
  >
    {title}
  </Box>
  ```
  Comportement vérifié dans Chrome avec le style calculé, identique à celui d'un `Link` de la même ligne : couleur
  de la cellule et pas de soulignement au repos, soulignement au survol de la ligne, `rgb(0, 108, 224)`
  (`primary.base`) au survol de l'élément. Voir `Reporting/ReportingItem.tsx`.
- **Accessibilité : intitulé explicite pour les boutons et champs de recherche, jamais un libellé générique
  seul.** Un lecteur d'écran annonce le bouton/champ hors du contexte visuel de la page : "Créer" ou
  "Rechercher" seuls ne disent pas quoi. Toujours préciser l'entité concernée : "Créer le type", "Créer la
  vidéo", "Créer un type de profil" plutôt que "Créer" ; "Rechercher une utilisatrice" plutôt que
  "Rechercher". S'applique au texte visible du bouton/label, et à l'`aria-label` si le bouton n'a qu'une
  icône (ex: `ButtonQuickAction`).
  Une icône qui porte seule une information (ex: validation ✓/✗ dans une colonne de `Table`) prend `aria-hidden`, et
  un `VisuallyHidden` à côté donne le texte (`global.yes`/`global.no`). Voir `ValidationIcon` dans
  `Emailing/EmailingParameters/SendingDomainsSection.tsx`.
- **Entité à identifiant entier auto-incrémenté (pas d'UUID, ex. `IdTrait`)** : ne pas chercher à l'enregistrer
  dans `GlobalIdResolver::AVAILABLE_TYPES` ni à implémenter l'interface `Node`/`Relay::GlobalId` — exposer
  simplement `id: type: 'ID!'` (l'entier brut) et résoudre les mutations avec
  `$repository->find($args->offsetGet('id'))`. C'est le pattern déjà utilisé par `ProjectType`
  (`UpdateProjectTypeMutation`) ; `Node`/`GlobalId` est réservé aux entités UUID (`HttpRedirect`, `UserType`,
  `GlobalDistrict`...).
  Exception : si le type GraphQL existant de l'entité expose **déjà** `id` en `Relay::GlobalId` (ex: `MenuItem`,
  consommé par la navbar du front-office), le garder tel quel et décoder l'id reçu dans les resolvers/mutations
  avec `GlobalIdResolver::getDecodedId($id, true)` (accepte global id et id brut), sans l'ajouter à
  `AVAILABLE_TYPES` : exposer un entier brut à la place changerait un contrat public et ferait collisionner
  dans le store Relay des enregistrements de types différents ayant le même entier (warnings
  « Expected __typename to be consistent » déjà visibles en console avec `SiteImage`/`SiteColor`/`ProjectType`).
- **Liste avec CRUD complet mais peu volumineuse** (pas besoin de scroll infini) : l'exposer quand même comme
  une **Relay connection** (`argsBuilder: 'Relay::ForwardConnection'` côté yaml + `Paginator::auto($args,
  $totalCount)` côté resolver PHP, voir `HttpRedirectListResolver`/`QueryGlobalDistrictResolver`) plutôt
  qu'une simple liste `[X!]!`. Ça permet d'utiliser côté client les directives Relay `@prependNode(connections:
  ..., edgeTypeName: "XEdge")` (create) et `@deleteEdge(connections: ...)` (delete) directement dans le texte
  de la mutation GraphQL, sans écrire de fonction `updater` manuelle avec `ConnectionHandler` — voir
  `CreateUserTypeMutation.ts`/`DeleteUserTypeMutation.ts` pour l'exemple le plus simple.
- **Mettre à jour l'affichage après une écriture** : le choix dépend de la façon dont la donnée a été écrite.
  - **Écriture par une mutation GraphQL** : laisser Relay mettre à jour le store à partir du payload, sans
    relancer de query. Les champs renvoyés avec leur `id` sont fusionnés automatiquement. Pour une suppression,
    ajouter `deletedXId @deleteRecord` dans le texte de la mutation (voir `DeleteGlobalDistrictMutation.ts`) ;
    dans une simple liste `[X!]!`, l'enregistrement supprimé apparaît alors en `null` malgré le type généré, donc
    lire la liste avec `.filter(Boolean)` (voir `GeographicalAreasList.tsx`). Pour une connection, utiliser
    `@deleteEdge`/`@prependNode` (puce précédente).
  - **Simple liste `[X!]!` à la racine de `Query`, sans connection** : aucune directive n'y ajoute un élément créé.
    Dans l'`updater`, ajouter `store.getRootField('<mutation>')?.getLinkedRecord('<x>')` à
    `store.getRoot().getLinkedRecords('<liste>')`, puis `setLinkedRecords`. Pour la suppression, filtrer la même liste
    sur l'id supprimé évite les `null` de `@deleteRecord`. Voir `CreateSenderEmailDomainMutation.ts` et
    `DeleteSenderEmailDomainMutation.ts`.
  - **Type sans `id`** (ex: `ExternalServiceConfiguration`) : Relay ne peut pas fusionner le payload avec ce que la
    page affiche. Écrire la valeur sur l'enregistrement lu par la page,
    `store.getRoot().getLinkedRecord('externalServiceConfiguration', { type: 'MAILER' })`, dans l'`updater`, et dans
    un `optimisticUpdater` pour un choix appliqué immédiatement (bouton radio). Voir
    `UpdateExternalServiceConfigurationMutation.ts`.
  - **Écriture hors GraphQL** (upload REST comme `/upload/fonts`, `fetch` direct) : le store Relay ne sait pas
    que les données ont changé, et aucune directive ni `updater` ne peut s'appliquer. Relancer la query de la
    page avec `fetchQuery`. Le résultat est écrit dans le store, et le `useLazyLoadQuery` qui lit la même query
    avec les mêmes variables se re-rend sans suspendre. Ne pas utiliser `fetchKey` + `fetchPolicy:
    'network-only'` : la page entière serait remplacée par le fallback du `<Suspense>`. Pour une liste paginée,
    appeler plutôt le `refetch()` de `usePaginationFragment`.

    ```tsx
    import { environment } from '@utils/relay-environement'
    import { fetchQuery } from 'react-relay'

    const refresh = () => fetchQuery<XListQuery>(environment, QUERY, {}).toPromise()
    ```

    Prendre l'`environment` importé, comme les fichiers de `admin-next/mutations/` : c'est le même objet que
    celui renvoyé par `useRelayEnvironment()`. Appeler `refresh()` en dehors du `try` qui gère l'échec de
    l'écriture : sinon un échec du rafraîchissement affiche une erreur alors que l'écriture a réussi.
  - **Mutation qui change l'ordre d'une liste paginée triée côté serveur** (position modifiée, création à une
    position donnée, flèches « Réordonner ») : ni la fusion par `id` ni `@prependNode` ne replacent la ligne.
  - **Suppression dans une liste à scroll infini dont le resolver utilise `Paginator::auto`** : ses curseurs sont
    des index (`arrayconnection:<offset>`). `@deleteEdge` retire la ligne mais garde le curseur de fin : après la
    suppression d'une ligne des 20 premières, la 21ᵉ passe à l'index 19 et le chargement suivant, qui reprend à
    l'index 20, la saute. Garder `@deleteEdge`, qui retire la ligne tout de suite, et recharger la liste.
  - Dans ces deux cas, lancer `fetchQuery` avec les variables courantes de la liste (recherche comprise, sans
    curseur) : Relay remplace les arêtes et le curseur de la connection, sans suspendre la liste. Déclarer la query
    avec une balise `graphql` qui étale le fragment de la liste : un artefact généré (`@relay/*.graphql`) importé à
    l'exécution casse le build Next. La même fonction sert à la modale de création, rendue au niveau de la page,
    et aux lignes, sans faire remonter le `refetch` de `usePaginationFragment` par un état de la page. Voir
    `refreshHomePageSectionList` dans `HomePageSections/HomePageSectionListRefresh.ts`.
- **Catégorie `SiteParameter` de la page générique `/admin/settings/{category}/list`** (voir le cas
  `SettingsController.php` dans la méthodologie) : toujours vérifier `SiteParameter::isTranslatable()`
  (la constante `NOT_TRANSLATABLE` liste les exceptions par `keyname`) avant de choisir le template, les deux
  cas ayant une forme très différente bien que la table Sonata source soit la même :
  - **Non traduisible** (ex: `settings.notifications` — adresses email, nom d'expéditeur) :
    `NotificationSettingsList.tsx` / `NotificationSettingModal.tsx` — `Table` + modale avec un simple
    `FieldInput type="text"` pour `value`, pas de sélecteur de langue. Query `notificationSettings: [SiteParameter!]!`
    ne charge pas `translations`.
  - **Traduisible** (ex: `pages.login`, `pages.blog`, `pages.events`, `pages.projects` — textes affichés
    publiquement) : suivre la section « Recette : catégorie `SiteParameter` traduisible (multilangue) »,
    autonome et à appliquer telle quelle. Elle couvre aussi les catégories qui mélangent des
    `keyname` traduisibles et non traduisibles dans une même liste (ex: `pages.events` avec `event.customcode`),
    ainsi que la validation par langue, l'invalidation du cache et la vérification côté site public.
  - **Catégorie à un seul paramètre texte riche** (ex: `pages.cookies`, `pages.privacy` ; à vérifier pour
    `pages.legal`, `pages.charter`) : pas de `Table` ni de modale, le formulaire est rendu directement dans la
    page (`Box bg="white"` + sélecteur de langue + `TextEditor` + `Switch` « Publié » + bouton « Enregistrer »),
    la query `xSettings` et le paramètre étant récupérés par `find(setting => setting.keyname === '...')`. Le
    backend et la gestion des langues restent ceux de la recette « Recette : catégorie `SiteParameter` traduisible (multilangue) ». Voir
    `PrivacySettings/PrivacySettingsForm.tsx`. Si le lien de menu dépend d'un feature flag fonctionnel (ex:
    `privacy_policy` pour `pages.privacy`), les tests unitaires des menus doivent l'activer
    (`{ ...features, privacy_policy: true }`), sinon l'entrée n'est pas rendue ; la page Sonata, elle, n'exigeait
    pas ce flag (`FeaturesCategoryResolver` sans condition), donc ne pas l'ajouter à la query/mutation.
  - **Catégorie à plusieurs paramètres de types différents, scripts compris** (ex: `settings.global` →
    `/admin-next/global-settings` : textes, fuseau horaire, scripts de suivi) : une `Table` avec une modale
    d'édition par paramètre, comme les autres catégories, même quand des paramètres sont de longs scripts. Pas de
    formulaire unique rendu dans la page : des champs d'une ligne et des scripts sur toute la largeur s'y alignent
    mal. Voir `GlobalSettings/GlobalSettingsList.tsx`, `GlobalSettings/GlobalSettingModal.tsx`,
    `UpdateGlobalSettingsMutation.php` et `src/Capco/AppBundle/Resources/config/graphql/internal/GlobalSettings/`.
    - **Colonne « Valeur »** : `Text truncate={128}` (coupe à 128 caractères, texte complet en infobulle) avec
      `sx={{ overflowWrap: 'anywhere' }}` pour les scripts sans espace, `-` pour une valeur vide. Le script complet
      se lit dans la modale (`textarea`). Pas de `WebkitLineClamp` : `WebkitBoxOrient` n'est pas accepté par le type
      de `sx`.
    - **Modale** : celle de la recette traduisible (un champ par langue, `Select` de langue
      `global.current-content-language` si `multilangue` est actif et le paramètre traduisible, `Switch` « Publié »),
      avec le champ choisi d'après le paramètre : `select` pour le fuseau horaire, `textarea` pour un script
      (`TYPE_JS`, modale `CapUIModalSize.Lg`), texte sinon. `hideOnClickOutside={false}`, pour qu'un clic à côté ne
      perde pas un script en cours d'édition.
    - **Mutation groupée** `updateGlobalSettings(input: { settings: [{ id, isEnabled, translations }] })` : la modale
      l'appelle avec un seul paramètre. Elle valide tous les paramètres reçus avant d'écrire quoi que ce soit (un
      `errorCode` = rien d'enregistré), puis applique la logique de la recette traduisible paramètre par paramètre.
      Pour une nouvelle catégorie, la mutation unitaire de la recette suffit.
    - **Texte d'aide Sonata** (`help_text`, clés de traduction séparées par des espaces, traduites une à une par
      `SiteParameterAdmin::getHelpText()`) : exposé par le champ `SiteParameter.helpText` (`access` admin), à
      découper sur les espaces côté front, affiché en `FormGuideline` sous le libellé « Valeur » de la modale.
    - **Choix calculés en PHP par la classe Admin** (ex: liste des fuseaux de `global.timezone`) : les extraire dans
      une classe partagée appelée par l'Admin et par un resolver GraphQL (`SiteParameter/TimezoneChoices.php`), et
      valider la valeur reçue contre cette même liste dans la mutation, comme le `ChoiceType` de Sonata.
  - **Paramètre déjà édité par une autre page Admin Next** (ex: codes personnalisés) : ne pas le reprendre (étape 2
    de la méthodologie). Sur une catégorie `SiteParameter`, l'exclure de la query et le refuser dans la mutation avec
    `X_PARAMETER_NOT_FOUND`, comme sur `settings.global`.
  - **Snapshots e2e GraphQL, Cypress et dump `var/db.backup`** : `jest-setup-global.e2e.js` (tests e2e
    GraphQL, même lancés sur un seul fichier, hors `CI_SHARED_TEST_DATA=1`) commence par `mysqldump … > var/db.backup`
    et par une sauvegarde du snapshot Elasticsearch de test (`scripts/qa/elasticsearch-snapshot.php save`),
    c'est-à-dire qu'il **écrase les références locales avec l'état courant de la base**, puis `_setupDB.js` restaure
    ce dump avant chaque test. Cypress, lui, n'écrase plus ces références au démarrage (`cy.task('db:restore')` les
    restaure seulement). Si la base locale a été modifiée à la main (traductions ajoutées depuis l'UI pendant des
    tests manuels) ou par un run précédent, les snapshots générés avec `-u` embarquent ces données et ne
    correspondent plus aux fixtures, et un spec Cypress qui suppose l'état des fixtures échoue dès son premier
    `should` — le symptôme est un snapshot ou un test qui change alors que le code testé n'a pas bougé. Un dump trop
    ancien casse tous les specs : sur la refonte des arguments, un `var/db.backup` de trois semaines faisait répondre
    401 « Bad credentials » à `cy.directLoginAs('admin')` après `db:restore`, spec des propositions de consultation
    compris. Avant de (re)générer des snapshots ou de lancer Cypress : `castor qa:regenerate-test-data --confirm`
    pour repartir des fixtures. La base locale (`symfony`) est la même pour `capco.dev` et `capco.test` : la
    sauvegarder (`mysqldump`) avant, et la restaurer après. Pour lancer en local un seul fichier de tests API sans
    toucher aux références (base de la développeuse non issue des fixtures), passer un setup global vide
    (`--globalSetup=<fichier exportant async () => {}>`, rangé hors du dépôt) : `_setupDB.js` restaure alors le
    `var/db.backup` existant. Sauvegarder la base avant (`mysqldump`) et la restaurer après, car le dernier test y
    laisse ses écritures. Le champ `translations` est renvoyé dans l'ordre de la base, non déterministe pour
    des lignes fraîchement insérées : trier par `locale` dans le test avant `toMatchSnapshot()`.
  - **Cypress en local et flags Redis** : Symfony et Next.js déterminent l'environnement applicatif à
    partir du nom d'hôte. `capco.test` utilise `test` et `capco.dev` utilise `dev`. Côté SSR,
    `getEnv(host)` sélectionne le namespace des sessions et des flags. Le namespace des flags pour
    `capco.test` est `testfeature_toggle`. Pour reproduire une bascule dans Cypress, déclarer les
    overrides avec `setupFeatureFlags` dans la suite ou utiliser `cy.setFeatureFlags` pendant le scénario.
    Pour un diagnostic via la console Symfony, interroger l'environnement correspondant au nom d'hôte.

## Recette : catégorie `SiteParameter` traduisible (multilangue)

S'applique à toute catégorie de `/admin/settings/{category}/list` contenant au moins un `keyname` traduisible
(`SiteParameter::isTranslatable()`, c'est-à-dire absent de `SiteParameter::NOT_TRANSLATABLE`), y compris quand
la liste mélange des `keyname` traduisibles et non traduisibles (ex: `pages.events` avec `event.customcode`).
Référence canonique, à reproduire en remplaçant `Event`/`event`/`pages.events` par la feature migrée :
`admin-next/components/BackOffice/EventSettings/EventSettingsList.tsx`,
`src/Capco/AppBundle/GraphQL/Resolver/EventSettings/EventSettingsQueryResolver.php`,
`src/Capco/AppBundle/GraphQL/Mutation/EventSettings/UpdateEventSettingMutation.php` et
`src/Capco/AppBundle/Resources/config/graphql/internal/EventSettings/`. Les autres pages traduisibles déjà
migrées (`BlogSettingsList.tsx`, `ProjectSettingsList.tsx`) sont des variantes antérieures : ne pas les copier
pour la gestion des langues (voir « Pourquoi » en fin de section). La recette est autonome : elle suffit même si
les fichiers de référence ne sont pas sur la branche courante.

### 1. Comportement attendu

| Situation | Liste (colonne « Valeur ») | Modale d'édition | Sauvegarde |
|---|---|---|---|
| `multilangue` actif, paramètre traduisible | valeur dans la langue de l'interface admin (`intl.locale`), repli sur la langue par défaut de la plateforme si cette langue n'est pas disponible | sélecteur de langue ouvert sur la langue de l'interface ; changer de langue conserve ce qui a été saisi dans les autres ; champ vide pour une langue sans traduction (pas de repli) | une seule mutation avec toutes les langues modifiées ; une valeur vide supprime la traduction de cette langue ; les langues non envoyées sont intouchées |
| `multilangue` inactif, paramètre traduisible | toujours la langue par défaut de la plateforme, même si le cookie `locale` de l'admin dit autre chose | pas de sélecteur, seule la langue par défaut est éditable | le back stocke sous la langue par défaut quelle que soit la locale reçue |
| paramètre non traduisible (ex: `event.customcode`) | colonne `value` | pas de sélecteur | une seule valeur, stockée dans la colonne `value` de `site_parameter` |
| tous les cas | `isEnabled` en `Tag` Oui/Non | `Switch` « Publié », commun à toutes les langues | `isEnabled` enregistré même si aucune valeur n'a changé |

Validation côté back, pour **chaque** valeur reçue : `TYPE_INTEGER` → entier strictement positif ;
`isSocialNetworkDescription()` → 160 caractères maximum (limite de la contrainte `LessThanIfMetaDescription`).
Erreur → `errorCode` dans le payload, `mutationErrorToast` côté front. Après sauvegarde, la nouvelle valeur doit
apparaître sur le site public dans la langue éditée (cache invalidé, voir 2d).

Pour mémoire, Sonata éditait une seule langue à la fois via un rechargement `?tl=<locale>`
(`TranslatableAdminExtension` posait `setCurrentLocale()` sur l'entité), champ vide pour une langue sans
traduction, sans repli sur la langue par défaut.

### 2. Backend

Fichiers à créer :

```
src/Capco/AppBundle/GraphQL/Resolver/EventSettings/EventSettingsQueryResolver.php
src/Capco/AppBundle/GraphQL/Resolver/EventSettings/EventSettingsImageQueryResolver.php   # si la catégorie a des SiteImage
src/Capco/AppBundle/GraphQL/Mutation/EventSettings/UpdateEventSettingMutation.php
src/Capco/AppBundle/GraphQL/Mutation/EventSettings/UpdateEventImageMutation.php          # idem
src/Capco/AppBundle/Resources/config/graphql/internal/EventSettings/enum/UpdateEventSettingErrorCode.types.yaml
src/Capco/AppBundle/Resources/config/graphql/internal/EventSettings/input-object/UpdateEventSettingTranslationInput.types.yaml
src/Capco/AppBundle/Resources/config/graphql/internal/EventSettings/mutations/UpdateEventSettingInput.types.yaml
src/Capco/AppBundle/Resources/config/graphql/internal/EventSettings/mutations/UpdateEventSettingPayload.types.yaml
```
plus une entrée `eventSettings` dans `InternalQuery.types.yaml` et `updateEventSetting` dans
`InternalMutation.types.yaml`.

**2a. Query.** Le type GraphQL `SiteParameter` existe déjà (`id`, `keyname`, `value`, `isEnabled`, `type`,
`isTranslatable`, `translations { locale value }`) : ne rien y ajouter. Le resolver recharge explicitement
toutes les traductions, sinon la collection `translations` de l'entité peut n'en contenir qu'une (voir
« Pourquoi »). Exclure les `keyname` que Sonata excluait déjà (`SettingsController::EXCLUDED_SETTINGS_KEYNAME`,
ex: `events.map.country`).

```php
public function __invoke(): array
{
    $parameters = $this->repository->findBy(['category' => 'pages.events'], ['position' => 'ASC']);
    $translationRepository = $this->entityManager->getRepository(SiteParameterTranslation::class);

    foreach ($parameters as $parameter) {
        if (!$parameter->isTranslatable()) {
            continue;
        }
        // Complete the (possibly partial) translations collection with every stored translation.
        foreach ($translationRepository->findBy(['translatable' => $parameter]) as $translation) {
            $parameter->addTranslation($translation);
        }
    }

    return $parameters;
}
```

```yaml
# InternalQuery.types.yaml — reprendre la condition de FeaturesCategoryResolver::$categories[<category>]['conditions']
eventSettings:
    type: '[SiteParameter!]!'
    access: "@=hasRole('ROLE_ADMIN') and hasFeatureFlag('calendar')"
    resolve: '@=query("Capco\\AppBundle\\GraphQL\\Resolver\\EventSettings\\EventSettingsQueryResolver")'
```

**2b. Mutation — types.**

```yaml
# input-object/UpdateEventSettingTranslationInput.types.yaml
UpdateEventSettingTranslationInput:
    type: input-object
    config:
        fields:
            locale:
                type: 'TranslationLocale!'   # enum existante ; côté PHP la valeur arrive déjà au format 'fr-FR'
            value:
                type: 'String!'              # vide = suppression de la traduction de cette langue

# mutations/UpdateEventSettingInput.types.yaml
UpdateEventSettingInput:
    type: relay-mutation-input
    config:
        fields:
            id:
                type: 'ID!'                  # uuid brut de SiteParameter, pas de global id
            translations:
                type: '[UpdateEventSettingTranslationInput!]!'   # langues absentes = intouchées ; [] autorisé
            isEnabled:
                type: 'Boolean!'

# mutations/UpdateEventSettingPayload.types.yaml
UpdateEventSettingPayload:
    type: relay-mutation-payload
    config:
        fields:
            siteParameter:
                type: 'SiteParameter'
            errorCode:
                type: 'UpdateEventSettingErrorCode'

# enum/UpdateEventSettingErrorCode.types.yaml : EVENT_PARAMETER_NOT_FOUND et EVENT_PARAMETER_INVALID_VALUE,
# valeurs en `!php/const` sur les constantes de la mutation.

# InternalMutation.types.yaml
updateEventSetting:
    access: "@=hasRole('ROLE_ADMIN') and hasFeatureFlag('calendar')"
    builder: 'Relay::Mutation'
    builderConfig:
        inputType: UpdateEventSettingInput
        payloadType: UpdateEventSettingPayload
        mutateAndGetPayload: '@=mutation("Capco\\AppBundle\\GraphQL\\Mutation\\EventSettings\\UpdateEventSettingMutation", args)'
```

**2c. Mutation — PHP.** Dépendances : `SiteParameterRepository`, `LocaleRepository`, `EntityManagerInterface`,
`UpdateSiteParameterMutation` (pour `invalidateCache()`), `Capco\AppBundle\Toggle\Manager`. Reproduire cette
structure telle quelle :

```php
public function __invoke(Argument $input): array
{
    $this->formatInput($input);

    try {
        // find($id) + check of the category, otherwise UserError(EVENT_PARAMETER_NOT_FOUND)
        $siteParameter = $this->getSiteParameter($input);
        $valuesByLocale = $this->resolveValuesByLocale(
            $siteParameter,
            (array) ($input->offsetGet('translations') ?? [])
        );
        foreach ($valuesByLocale as $value) {
            self::checkValue($siteParameter, $value);
        }

        $siteParameter->setIsEnabled((bool) $input->offsetGet('isEnabled'));
        foreach ($valuesByLocale as $locale => $value) {
            $this->updateValue($siteParameter, $value, $locale);
        }
        $this->entityManager->flush();
        // Discard a possibly partial `translations` collection so the payload exposes every translation.
        $this->entityManager->refresh($siteParameter);
    } catch (UserError $error) {
        return ['errorCode' => $error->getMessage()];
    }

    // Always pass the edited locale: the default is the admin's request locale, not the edited one.
    foreach (array_keys($valuesByLocale) as $locale) {
        $this->updateSiteParameterMutation->invalidateCache($siteParameter, $locale);
    }

    return ['siteParameter' => $siteParameter];
}

/**
 * @return array<string, string> the values indexed by locale
 */
private function resolveValuesByLocale(SiteParameter $siteParameter, array $translations): array
{
    $valuesByLocale = [];
    foreach ($translations as $translation) {
        $valuesByLocale[(string) $translation['locale']] = (string) $translation['value'];
    }
    if ([] === $valuesByLocale) {
        return [];
    }
    if ($siteParameter->isTranslatable() && $this->toggleManager->isActive(Manager::multilangue)) {
        return $valuesByLocale;
    }
    // Non-translatable setting, or multilangue disabled: a single value, stored under the default locale.
    $defaultLocale = $this->localeRepository->getDefaultCode();

    return [$defaultLocale => $valuesByLocale[$defaultLocale] ?? array_values($valuesByLocale)[0]];
}

private static function checkValue(SiteParameter $siteParameter, string $value): void
{
    if (SiteParameter::TYPE_INTEGER === (int) $siteParameter->getType() && (!ctype_digit($value) || (int) $value <= 0)) {
        throw new UserError(self::EVENT_PARAMETER_INVALID_VALUE);
    }
    // Same limit as the LessThanIfMetaDescription constraint on SiteParameter
    if ($siteParameter->isSocialNetworkDescription() && mb_strlen($value) > 160) {
        throw new UserError(self::EVENT_PARAMETER_INVALID_VALUE);
    }
}

// Query SiteParameterTranslation directly: never `SiteParameter::setValue($value, $locale)` + `mergeNewTranslations()`.
private function updateValue(SiteParameter $siteParameter, string $value, string $locale): void
{
    if (!$siteParameter->isTranslatable()) {
        $siteParameter->setValue($value);

        return;
    }

    $translation = $this->entityManager
        ->getRepository(SiteParameterTranslation::class)
        ->findOneBy(['translatable' => $siteParameter, 'locale' => $locale]);

    if ('' === trim($value)) {
        // An emptied value removes the translation, as `mergeNewTranslations()` does
        if ($translation) {
            $this->entityManager->remove($translation);
        }

        return;
    }
    if ($translation) {
        $translation->setValue($value);

        return;
    }

    $this->entityManager->persist(
        (new SiteParameterTranslation())->setTranslatable($siteParameter)->setLocale($locale)->setValue($value)
    );
}
```

Ne pas passer par `$validator->validate($siteParameter)` : la contrainte `LessThanIfMetaDescription` ne lit
que `getValue()` (locale courante de l'entité), donc ni les autres langues reçues, ni rien du tout quand les
traductions sont persistées via le repository.

**2d. Cache.** `SiteParameterCacheSubscriber` (subscriber Doctrine `postFlush`, enregistré dans
`config/packages/services.yaml`) invalide déjà, après le `flush()`, la locale de chaque
`SiteParameterTranslation` persistée/modifiée/supprimée, et **toutes** les locales publiées quand l'entité
`SiteParameter` elle-même change (`isEnabled`, `value` d'un non traduisible). L'appel explicite
`invalidateCache($siteParameter, $locale)` par locale reçue est conservé par cohérence avec les autres
mutations ; ne **jamais** l'appeler sans `$locale` (voir « Pourquoi »).

**2e. Compiler et vérifier** (dans `capco_application_1`) : `bin/console graphql:compile`, puis
`bin/console graphql:dump-schema --schema=internal --format=graphql --file=schema.internal.graphql --with-descriptions`
(étape 10 de la méthodologie), puis `bin/phpstan analyse <dossiers créés>`.

**2f. Test unitaire** : `tests/GraphQL/Mutation/UpdateEventSettingMutationTest.php` sur le modèle de
`tests/GraphQL/Mutation/UpdateProjectSettingMutationTest.php` (mocks, sans base). Cas à couvrir : `multilangue`
inactif → valeur stockée sous la langue par défaut ; paramètre non traduisible → `setValue()` sans traduction ;
valeur vide → `remove()` de la traduction ; meta description > 160 → `errorCode`, aucun `flush()` ;
`translations: []` → `isEnabled` enregistré, aucune invalidation explicite. PHPStan analyse aussi `tests/` : un mock
gardé en propriété se type `Foo & MockObject` (intersection, espaces imposés par php-cs-fixer), pas `Foo|MockObject`.
Modèle : `tests/Mutation/UpdateThemeSettingMutationTest.php`.

### 3. Frontend (`admin-next/`)

Fichiers : `pages/admin-next/event-settings.tsx` (squelette standard `Layout` + `Suspense` +
`withPageAuthRequired`), `mutations/UpdateEventSettingMutation.ts`,
`components/BackOffice/EventSettings/EventSettingsList.tsx`. Puis `yarn relay` dans `admin-next/`, `yarn ts`,
`yarn lint`.

**3a. Query et mutation.**

```graphql
query EventSettingsListQuery {
  eventSettings { id keyname value isEnabled type isTranslatable translations { locale value } }
  availableLocales(includeDisabled: false) { code isDefault traductionKey }
}

mutation UpdateEventSettingMutation($input: UpdateEventSettingInput!) {
  updateEventSetting(input: $input) {
    siteParameter { id value isEnabled translations { locale value } }   # Relay met à jour la ligne de la liste
    errorCode
  }
}
```

Formats de locale : `availableLocales.code` et l'enum `TranslationLocale` valent `FR_FR` ; `translations.locale`
et `intl.locale` valent `fr-FR`. Conversion avec `formatCodeToLocale()` de `@utils/locale-helper`. Ne jamais
utiliser `siteParameter.value` pour pré-remplir une langue (résolu sur la locale de la requête de l'admin, pas
sur la langue par défaut) : la valeur d'une langue est `translations.find(t => t.locale === locale)?.value ?? ''`.

**3b. Helpers.**

```ts
const getSettingValue = (setting: SiteParameter, locale: string) =>
  setting.isTranslatable
    ? setting.translations?.find(translation => translation.locale === locale)?.value ?? ''
    : setting.value ?? ''

// Without the multilangue feature only the platform default locale is editable, whatever the admin's
// locale cookie says (the back-end stores the value under the default locale in that case)
const getDisplayedLocale = (availableLocales: ReadonlyArray<Locale>, viewerLocale: string, multilangue: boolean): Locale => {
  const defaultLocale = availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]
  if (!multilangue) return defaultLocale
  return availableLocales.find(locale => formatCodeToLocale(locale.code) === viewerLocale) ?? defaultLocale
}
```

Liste : `multilangue = useFeatureFlag('multilangue')`, colonne « Valeur » =
`getSettingValue(setting, formatCodeToLocale(getDisplayedLocale(availableLocales, intl.locale, multilangue).code))`.

**3c. Modale et formulaire.** Le formulaire est un composant rendu **dans** le render-prop
`{({ hide }) => ...}` de `Modal` : CapUI démonte son contenu à la fermeture, donc `useForm` repart des
dernières valeurs sauvegardées à chaque ouverture, sans `reset()` à gérer. `Modal` avec
`forceModalDialogToFalse` **et** `hideOnClickOutside={false}` (Jodit rend ses popups hors du dialogue).

```tsx
type SettingFormValues = { isEnabled: boolean } & Record<string, string | boolean>

const EventSettingForm = ({ siteParameter, availableLocales, hide }: SettingFormProps) => {
  const intl = useIntl()
  const formId = React.useId()
  const multilangue = useFeatureFlag('multilangue')
  const defaultLocaleCode = formatCodeToLocale(
    (availableLocales.find(locale => locale.isDefault) ?? availableLocales[0]).code,
  )
  const [currentLocale, setCurrentLocale] = React.useState<TranslationLocale>(
    getDisplayedLocale(availableLocales, intl.locale, multilangue).code,
  )
  const getFieldName = (code: TranslationLocale) => `${code}-value` // DOM id: "FR_FR-value"
  // One field per locale, all loaded at mount, so switching language only changes which field is displayed
  const defaultValues = React.useMemo(() => {
    const values: SettingFormValues = { isEnabled: siteParameter.isEnabled }
    availableLocales.forEach(({ code }) => {
      values[getFieldName(code)] = getSettingValue(siteParameter, formatCodeToLocale(code))
    })
    return values
  }, [siteParameter, availableLocales])
  const form = useForm<SettingFormValues>({ defaultValues })
  const { control, handleSubmit, formState } = form
  const inputType = siteParameter.type === 2 ? 'number' : siteParameter.type === 3 ? 'textarea' : 'text'
  const fieldName = getFieldName(currentLocale)

  // Only the locales whose value changed are sent (dirtyFields is not reliable: TextEditor calls
  // setValue() without shouldDirty). A non-translatable setting has a single value.
  const getTranslationsToSave = (values: SettingFormValues) => {
    const codes = siteParameter.isTranslatable ? availableLocales.map(({ code }) => code) : [currentLocale]
    return codes
      .filter(code => {
        const initialValue = String(defaultValues[getFieldName(code)] ?? '')
        const newValue = String(values[getFieldName(code)] ?? '')
        if (newValue === initialValue) return false
        // Rich text editors normalize an empty content to markup like "<p><br></p>"
        return !(isWYSIWYGContentEmpty(initialValue) && isWYSIWYGContentEmpty(newValue))
      })
      .map(code => ({ locale: code, value: String(values[getFieldName(code)] ?? '') }))
  }

  const onSubmit = async (values: SettingFormValues) => {
    try {
      const response = await UpdateEventSettingMutation.commit({
        input: { id: siteParameter.id, translations: getTranslationsToSave(values), isEnabled: Boolean(values.isEnabled) },
      })
      if (response.updateEventSetting.errorCode) return mutationErrorToast(intl)
      successToast(intl.formatMessage({ id: 'global.changes.saved' }))
      hide()
    } catch {
      mutationErrorToast(intl)
    }
  }

  return (
    <FormProvider {...form}> {/* required by TextEditor (useFormContext) */}
      <Modal.Body direction="column">
        <Flex as="form" id={formId} direction="column" onSubmit={handleSubmit(onSubmit)}>
          {siteParameter.isTranslatable && multilangue && (
            <Box width="180px" mb={4}>
              {/* `Select` from '@cap-collectif/form', driven by hand, outside react-hook-form */}
              <Select
                options={availableLocales.map(locale => ({
                  label: intl.formatMessage({ id: locale.traductionKey }),
                  value: locale.code,
                }))}
                value={currentLocale}
                onChange={value => {
                  const locale = availableLocales.find(({ code }) => code === value)
                  if (locale) setCurrentLocale(locale.code)
                }}
              />
            </Box>
          )}
          {/* The key remounts the editor on locale change: Jodit only re-renders on selectedLanguage change */}
          <FormControl name={fieldName} control={control} key={fieldName}>
            {siteParameter.type === 1 ? (
              <TextEditor
                label={intl.formatMessage({ id: 'global.value' })}
                name={fieldName}
                noModalAdvancedEditor
                platformLanguage={defaultLocaleCode}
                selectedLanguage={defaultLocaleCode}
              />
            ) : (
              <>
                <FormLabel htmlFor={fieldName} label={intl.formatMessage({ id: 'global.value' })} />
                <FieldInput id={fieldName} name={fieldName} control={control} type={inputType} />
              </>
            )}
          </FormControl>
          <FormControl name="isEnabled" control={control}>
            <FormLabel htmlFor="isEnabled" label={intl.formatMessage({ id: 'global.published' })} />
            <FieldInput id="isEnabled" name="isEnabled" control={control} type="switch" />
          </FormControl>
        </Flex>
      </Modal.Body>
      <Modal.Footer>
        <ButtonGroup>
          <Button variant="secondary" variantColor="hierarchy" onClick={hide}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button type="submit" form={formId} isLoading={formState.isSubmitting}>
            {intl.formatMessage({ id: 'global.save' })}
          </Button>
        </ButtonGroup>
      </Modal.Footer>
    </FormProvider>
  )
}
```

Points non négociables de ce bloc : `selectedLanguage` et `platformLanguage` restent fixés sur la langue par
défaut (le `key` suffit à remonter l'éditeur) ; `TextEditor` (pas `Jodit` directement) avec
`noModalAdvancedEditor` pour `TYPE_RICH_TEXT` ; sélecteur = `Select` de `@cap-collectif/form`, pas
`FieldInput type="select"` (warning « Function components cannot be given refs ») ni `Menu` (Ariakit, peu
fiable dans une modale) ; `isWYSIWYGContentEmpty` vient de `@shared/utils/isWYSIWYGContentEmpty`.

### 4. Tests Cypress

`cypress/e2e/backOffice/<feature>Settings/<feature>Settings.cy.ts`, `cy.task('db:restore')` en `beforeEach`.
Le champ a pour id `<TranslationLocale>-value` (`FR_FR-value`, `EN_GB-value`…) : cibler
`cy.get('[id$="-value"]').filter(':visible')`, jamais `#value`. Si un scénario doit exercer le sélecteur de
langue, déclarer `setupFeatureFlags({ multilangue: true })` dans sa suite.
Scénarios suffisants : édition d'un paramètre simple puis vérification de la ligne ; `errorCode` sur une meta
description > 160 (`cy.interceptGraphQLOperation` + `its('response.body.data.updateEventSetting.errorCode')`).

### 5. Vérification manuelle avant de rendre la main

1. `multilangue` actif : changer la langue de l'interface (NavBar) → la colonne « Valeur » suit ; ouvrir la
   modale → sélecteur sur cette langue ; saisir dans deux langues, passer de l'une à l'autre, enregistrer → les
   deux sont en base (champ `translations` de la query) et visibles sur le site public dans chaque langue.
2. `multilangue` inactif (`capco:toggle:disable multilangue`) : pas de sélecteur ; la valeur affichée et
   enregistrée est celle de la langue par défaut, même avec un cookie `locale` d'une autre langue.
3. Paramètre non traduisible : pas de sélecteur, valeur en colonne `value`.
4. `Switch` « Publié » seul, sans changer la valeur → enregistré.
5. Site public : `curl` **sans session** avec un header `Accept-Language` bien formé
   (`Accept-Language: en-US,en;q=0.9`, pas juste `en-GB`). Le champ `value` de `SiteParameter` n'a pas
   d'argument `locale` : il est résolu (`GraphQLLocaleResolver`/`RequestLocaleResolver`) depuis `_locale`, le
   préfixe d'URL, le cookie `locale`, la session puis `Accept-Language` — une session déjà ouverte fausse le
   test, un `curl -b "locale=en-GB"` aussi.
6. Avant de (re)générer des snapshots ou d'enchaîner des runs Cypress : piège « Snapshots e2e GraphQL, Cypress
   et dump `var/db.backup` ».

### 6. Pourquoi (à lire avant de dévier de la recette)

- **Collection `translations` partielle.** `SiteParameterResolver` (appelé à chaque requête par
  `LocaleSubscriber`) exécute, quand son cache `site_parameters_<locale>` est froid,
  `SiteParameterRepository::getValues($locale)` : un fetch-join des traductions filtré sur la locale courante
  (`leftJoin('p.translations', 't', WITH 't.locale = :locale')` + `select('p', 't')`). Doctrine hydrate alors
  tous les `SiteParameter` de l'identity map avec une collection `translations` initialisée mais partielle (la
  seule traduction de la locale courante, ou vide). `$repository->find($id)` renvoie cette instance :
  `setValue($value, $locale)`/`translate()` ne trouve pas la traduction d'une autre locale, en crée une,
  `mergeNewTranslations()` l'ajoute et le `flush()` viole la contrainte unique (`translatable_id`, `locale`).
  Comme ça ne se produit qu'avec un cache froid, le bug est intermittent et invisible au premier essai. D'où :
  lecture par `addTranslation()` de chaque ligne du repository (2a), écriture via le repository
  `SiteParameterTranslation` (2c), `refresh()` après `flush()` pour que le payload expose toutes les
  traductions au lieu d'une collection partielle (`[]` si la locale courante n'a pas de traduction).
- **`SiteParameter.value` GraphQL** est `getValue()` sans locale, donc `translate($currentLocale)` avec la
  locale posée au `postLoad` par `TranslatableEventSubscriber` : la valeur dans la langue de l'admin, pas dans
  la langue par défaut.
- **`Jodit.tsx`** mémoïse tout son rendu sur sa seule prop `selectedLanguage` (`useMemo(..., [selectedLanguage])`)
  et la branche `noModalAdvancedEditor` de `TextEditor.tsx` ne la transmet pas : un `reset()` ou un changement
  de `value` n'est jamais répercuté dans l'éditeur, le texte de la langue précédente reste affiché et finit
  enregistré dans la nouvelle langue. Un système de brouillons + `reset()` par langue (variante
  `BlogSettingsList.tsx`) ne règle pas ça et complique la sauvegarde multi-langues ; le `key` sur le
  `FormControl` remonte une instance fraîche dont `value`/`onChange` sont justes dès le premier rendu. Faire
  varier `selectedLanguage` en plus est inutile (et a été corrélé une fois à un test cassé) ; ce n'est pas la
  cause du warning « Maximum update depth exceeded », voir le piège « Warning React "Maximum update depth exceeded" sur une liste `Table` ».
- **`invalidateCache()` sans locale** (`UpdateSiteParameterMutation::invalidateCache(SiteParameter, ?string
  $locale = null)`, `SiteParameterRuntime::invalidateCache(string $key, ?string $locale = null)`) retombe sur la
  locale de la requête courante, c'est-à-dire celle de l'admin : correct pour Sonata (l'admin change sa propre
  langue pour éditer chaque traduction) et pour les `keyname` non traduisibles, faux pour une modale qui édite
  une locale arbitraire. Symptôme : mutation en succès, traduction en base, mais le site public ne la montre
  jamais dans cette langue. `SiteParameterCacheSubscriber` couvre désormais ce cas au `postFlush` ; passer quand
  même la locale.
- **Une mutation par langue** (variante `ProjectSettingsList.tsx`) n'est pas atomique et multiplie les appels
  et les invalidations ; le tableau `translations` règle ça en un appel, et permet `translations: []` pour un
  changement de `isEnabled` seul.

## Connection ID pour les mutations create/delete (Relay)

Beaucoup de listes Relay paginées ont besoin du `__id` de la connection pour que les mutations `create`/`delete`
mettent à jour le cache local (`connections: [connectionId]` passé à la mutation). Deux cas très différents se
présentent, à ne pas traiter de la même façon :

- **Le composant qui déclenche la mutation vit au même niveau que le composant qui a le fragment de la liste**
  (ex : un bouton "modifier"/"supprimer" rendu à l'intérieur du `.map()` de la liste elle-même, comme dans
  `SourceCategoriesList.tsx`) : la liste a déjà `__id` disponible directement dans les données de son fragment
  (le champ `@connection(key: "...")` expose un champ client `__id`), il suffit de le passer en prop au composant
  enfant. **Pas besoin de `ConnectionHandler` dans ce cas.**
- **Le composant qui déclenche la mutation vit dans un composant parent qui n'a pas le fragment de la liste**
  (ex : un bouton "Ajouter" tout en haut de la page, au-dessus du `<Suspense>` qui contient la liste paginée —
  cas de `SourceCategoryModal context="create"` rendu dans `pages/admin-next/source-categories.tsx`) : **ne
  pas** dupliquer la query parente pour aller chercher `__id`, et surtout **ne pas** créer un `useState` +
  un setter passé en prop à la liste pour "remonter" le `__id` du fragment vers le parent via un `useEffect`: cela crée un état dupliqué
  avec les données Relay, un rendu supplémentaire, et un court instant où la valeur est vide au premier rendu
  — ce qui casse silencieusement le bouton "Ajouter" jusqu'à ce que l'effet se déclenche. À la place, calculer
  l'ID de la connection directement au moment du commit de la mutation avec
  `ConnectionHandler.getConnectionID(parentId, connectionKey, filters)` (import depuis `relay-runtime`) :
  - `parentId` : l'id du noeud parent du champ connection dans le schéma GraphQL. Pour une connection exposée
    directement sur `Query` (comme `sourceCategories`), c'est `ROOT_ID` (également importé de `relay-runtime`) ;
    pour une connection sous un objet (ex: `organization.proposalForms`), c'est l'id de cet objet.
  - `connectionKey` : la valeur du `key:` déclarée dans `@connection(key: "...")` sur le champ, dans le
    fragment de la liste (ex: `"SourceCategoriesList_sourceCategories"`).
  - `filters` : un objet reprenant les arguments de la query autres que la pagination (`first`/`after`/
    `last`/`before`), s'il y en a (recherche, tri, filtres métier...) — objet vide (`{}`) si la connection n'a
    pas d'autre argument. Voir `CreateFormModal.tsx` pour un exemple avec filtres (recherche + tri + type).
  - Ce pattern est déjà utilisé ailleurs dans `admin-next/` : `components/BackOffice/Forms/CreateFormModal.tsx`,
    `components/BackOffice/SecuredParticipation/SectionIdentificationCodes/SectionIdentificationCodes.tsx`,
    `components/BackOffice/Mediator/MediatorVoteModal/MediatorVoteModal.tsx`.

En résumé : si `__id` est déjà dans les données du composant courant, le passer directement en prop ; sinon le
calculer avec `ConnectionHandler.getConnectionID` au point d'usage — jamais via un état React + un setter
prop-drillé entre la liste et un ancêtre.

## Pièges connus

- **Cliquer sur un `Switch` (`@cap-collectif/ui`) dans un test Cypress** : l'`<input type="checkbox">` sous-
  jacent est rendu **visuellement caché** (`width:0, height:0, opacity:0`) — c'est le `<span
  class="cap-switch__slider">` (le rail visible) qui joue le rôle visuel, tous deux enveloppés dans un
  `<label htmlFor={id}>` interne au composant. Faire `cy.get('#monId').click({ force: true })` directement sur
  l'input force un clic sur un élément de taille 0×0, ce qui est sensible au timing (calcul de coordonnées sur
  une bounding box dégénérée) et produit un test **flaky** (a été observé à ~1 échec sur 3, pas un échec
  systématique donc facile à manquer en un seul run). `cy.get('label[for="monId"]').click()` n'est pas non
  plus fiable : si le champ a aussi un `<FormLabel htmlFor="monId">` séparé pour son texte (ex: "Publié" à
  côté du Switch, cf. `FooterSocialNetworkModal.tsx`), il y a **deux** éléments `label[for="monId"]` dans le
  DOM et `cy.click()` échoue ("Your subject contained 2 elements"). Le sélecteur fiable est
  `cy.get('.cap-switch__slider').click()` (sans `force`) : c'est le seul élément à la fois unique, réel
  (taille non nulle) et à l'intérieur du label interne du `Switch`, donc le clic déclenche bien le toggle par
  délégation native du `<label>`.
- **Couleur du toast : elle dit si l'action a réussi, pas si elle était dangereuse.** Toute action réussie,
  suppression comprise, affiche un `successToast` (vert) ; un échec affiche un `mutationErrorToast` ou un
  `dangerToast` (rouge). Le danger d'une suppression est signalé avant l'action, par la modale de
  confirmation et son bouton `danger` ; une fois l'action passée, le toast n'en affiche que le résultat
  (règle confirmée par le design). Ne jamais appeler `dangerToast` avec une clé de succès (ex.
  `success.delete.flash`, `admin.<entities>.successfully-deleted`), ni passer `variant: 'danger'` à
  `buildToastUrl` après une suppression réussie. Exemples : `Posts/DeletePostConfirmationModal.tsx`,
  `Themes/DeleteThemeConfirmationModal.tsx`.
  Pour la suppression, écrire un message dédié (ex. "Élément supprimé") plutôt que de réutiliser un message
  générique pensé pour l'enregistrement (ex. `global.changes.saved` / "Modifications enregistrées").
- **Toast suivi d'une redirection (`window.location.href`) : le passer dans l'URL, pas l'afficher avant.**
  Un toast affiché juste avant une redirection complète (création qui redirige vers la page d'édition,
  suppression depuis la page d'édition qui redirige vers la liste) disparaît avec le rechargement : il est
  illisible. Ne pas retarder la redirection avec un `setTimeout` (le toast disparaît quand même au
  rechargement, et le formulaire reste utilisable pendant le délai). Utiliser le mécanisme existant du
  parcours de participation : `buildToastUrl` ajoute un paramètre `?toast=` à l'URL de redirection, et le
  hook `useUrlToast`, appelé par la page d'arrivée, affiche le toast puis retire le paramètre de l'URL.
  ```tsx
  // Composant qui redirige
  import { buildToastUrl } from '@components/ParticipationWorkflow/utils/buildToastUrl'

  if (!connectionId) {
    // Deleted from the edit page: the toast is shown by the list page
    window.location.href = buildToastUrl('/admin-next/<entities>', {
      variant: 'success',
      message: 'admin.<entities>.successfully-deleted', // translation key, not a translated text
    })
    return
  }
  successToast(intl.formatMessage({ id: 'admin.<entities>.successfully-deleted' }))

  // Page d'arrivée (pages/admin-next/<entities>.tsx, et <entity>.tsx pour la redirection après création)
  import { useUrlToast } from '@hooks/useUrlToast'

  const EntitiesPage: React.FC = () => {
    useUrlToast()
    // ...
  }
  ```
  Points à respecter :
  - `message` est une **clé de traduction** : la page d'arrivée la traduit.
  - L'URL doit être **absolue** (`/admin-next/<entity>?id=…`, pas `<entity>?id=…`) : `buildToastUrl` la
    résout depuis la racine du site, pas depuis la page courante.
  - Appeler `useUrlToast()` dans **chaque page d'arrivée possible** (liste et page d'édition).
  - Le hook retire uniquement son paramètre et conserve l'état de navigation de Next.js. Un paramètre
    invalide est ignoré et retiré de l'URL.
  - Sans redirection (suppression depuis la liste, mise à jour), garder le toast immédiat.

  Exemples : `CustomPages/DeleteCustomPageConfirmationModal.tsx`, `CustomPages/CustomPageFormWrapper.tsx`,
  `Themes/DeleteThemeConfirmationModal.tsx`, `Themes/ThemeFormWrapper.tsx`. `buildToastUrl` et
  `useUrlToast` existent aussi en copie dans `frontend/js` : leur déplacement dans `admin-next/shared` est
  prévu dans une issue dédiée. D'ici là, importer les versions d'admin-next ci-dessus.
- **Clé de traduction du `successToast` après un enregistrement : préférer une clé générique à une clé
  spécifique à la page.** Pour une **mise à jour**, utiliser `admin.update.successful` ("Modifications
  enregistrées") plutôt que de créer une nouvelle clé dédiée (ex: ne pas créer `admin.videos.successfully-
  updated`, rencontré sur la page vidéo). Pour la **création** et la **suppression**, une clé dédiée reste
  acceptable si le contexte le justifie. Dans tous les cas, **vérifier d'abord si une clé déjà existante
  convient** (`grep` dans `translations/fr-FR.json`) avant d'en créer une nouvelle.
- **Champ `position` géré par Gedmo `@Sortable`** (`PositionableTrait`) sur une colonne SQL `NOT NULL` sans
  valeur par défaut : Gedmo ne calcule **pas** automatiquement une position au flush si le champ est laissé à
  `null` par une mutation GraphQL — ça remonte en erreur SQL (`Column 'position' cannot be null`), pas en
  erreur PHP visible à la compilation. Si `position` est optionnel côté input GraphQL (ex: pour permettre un
  ajout "à la fin" sans que le client ait à connaître le max actuel), calculer explicitement un fallback dans
  la mutation `create` (ex: `MAX(position) + 1` via une méthode dédiée du repository) plutôt que de compter
  sur un comportement automatique de Gedmo.
- **Lien externe (article du centre d'aide, documentation…) : jamais d'URL en dur dans le composant, toujours
  une clé de traduction**, pour que le métier puisse modifier le lien dans Loco sans livraison :
  `href={intl.formatMessage({ id: 'admin.help.link.emailing' })}` (voir `EmailingHelpLink.tsx`). Le legacy
  avait souvent l'URL en dur alors qu'une clé existait déjà : avant d'en créer une, chercher l'URL dans
  `translations/fr-FR.json` (`grep -n "<slug-de-l-article>" translations/fr-FR.json`), et réutiliser la clé
  trouvée telle quelle (ex: `admin.helplink.custom-fonts` pour la page des polices). Pour une nouvelle clé,
  suivre le préfixe le plus répandu, `admin.help.link.<page>`.
- **Clé de traduction déjà utilisée côté Symfony/Twig (Sonata) mais jamais encore appelée depuis React** :
  même si la clé existe déjà dans `translations/fr-FR.json` (et dans les `.xlf`), vérifier qu'elle apparaît
  bien dans le bundle utilisé par `admin-next` avant de supposer qu'elle s'affichera correctement — dans le
  doute, `grep` la clé dans `translations/fr-FR.json` (le fichier réellement importé par
  `admin-next/utils/withPageAuthRequired.ts` via l'alias `@translations/*`) pour confirmer sa présence.
- **Accès refusé à une page Admin Next** : vérifier la destination de la redirection, y compris en
  développement. Un compte ayant accès au back-office mais sans le rôle de la page est redirigé vers
  `/admin-next/403`. Une page gardée par un flag fonctionnel désactivé
  (`withFeatureFlagRequired('<flag>', NOT_FOUND_PAGE_URL)`) redirige vers `/admin-next/404`. Sans accès au
  back-office, la redirection cible `/`. Voir
  [ADR 001](ADR/001-admin_next_authorization_errors.md).
- **Vérifier une query/mutation GraphQL directement en `curl`** quand un navigateur ou Cypress n'est pas
  disponible dans l'environnement : se logger via `POST /login_check` avec un body JSON
  `{"username":"...","password":"..."}` (récupère un cookie `PHPSESSID` valide), puis appeler
  `POST https://capco.dev/graphql/internal` avec ce cookie et `{"query": "..."}`. Ça permet de valider un
  vrai comportement bout-en-bout (accès refusé pour un rôle, données réellement persistées/retournées) sans
  dépendre d'un navigateur headless — utile en complément (pas en remplacement) d'un vrai test dans le
  navigateur.
- **Si `cypress run`/`cypress verify` échoue en local avec `bad option: --no-sandbox` (ou tout autre flag)** :
  c'est que la variable d'environnement `ELECTRON_RUN_AS_NODE=1` est positionnée dans le shell — elle force
  tout binaire Electron (donc Cypress) à démarrer en simple process Node au lieu de lancer l'app, et Node
  rejette alors les flags Electron avec ce message. Relancer la commande avec
  `env -u ELECTRON_RUN_AS_NODE npx cypress ...` (ou `unset ELECTRON_RUN_AS_NODE` dans le shell) résout le
  symptôme. Si l'erreur suivante est `Cannot find module 'lazy-ass'` (ou un autre module introuvable) au
  chargement de `cypress/lib/util.js`, il y a en plus un **package `cypress` dupliqué et périmé** dans
  `cypress/node_modules/cypress` (une vieille version, ex. 13.x, qui a survécu à la montée de version alors
  que la racine a bien été mise à jour vers la version courante) — le symlink
  `cypress/node_modules/.bin/cypress` pointe dessus en priorité. Le supprimer
  (`rm -rf cypress/node_modules/cypress`) puis relancer `yarn install` (et `npx cypress install` pour
  télécharger le binaire de la bonne version) répare l'installation. C'est le même genre de dérive de
  `yarn.lock`/hoisting que les correctifs "chore: dedupe yarn.lock" / "fix: add missing lodash range" faits
  après la montée de version de Cypress — probable qu'il y en ait d'autres du même genre si Cypress n'a pas
  été relancé localement depuis cette montée de version.
- **`Jodit`/`TextEditor` (WYSIWYG) rendu à l'intérieur d'un `Modal` (`@cap-collectif/ui`)** : sans
  `hideOnClickOutside={false}` sur ce `Modal`, il se ferme dès qu'un clic est détecté hors de sa propre
  arborescence DOM — un clic dans l'éditeur (sélection de texte, toolbar, popup de lien...) peut être
  interprété comme un clic extérieur selon comment Jodit monte son DOM, ce qui ferme la modale en plein milieu
  de la saisie. `TextEditor.tsx` passe déjà `hideOnClickOutside={false}` (accompagné de
  `forceModalDialogToFalse`) sur son `Modal` interne (l'"éditeur avancé") pour cette raison précise —
  reproduire au moins `hideOnClickOutside={false}` sur tout `Modal` qui contient un `Jodit`/`TextEditor`.
  Repéré en testant `LoginSettingModal.tsx` (refonte de `pages.login`) : cliquer dans le corps de l'éditeur
  pour positionner le curseur fermait la modale.
- **Warning React "Maximum update depth exceeded" sur une liste `Table` (`@cap-collectif/ui`) — la cause
  réelle est le prop `rowId` sur `Table.Tr`, pas `TextEditor`/Jodit.** Une précédente version de cette entrée
  attribuait ce warning à la prop `selectedLanguage` de `TextEditor` variant avec la langue affichée dans une
  modale traduisible — **c'était un mauvais diagnostic, corrigé ici après qu'il se soit avéré que le warning
  persistait malgré ce correctif.** Repéré sur `MemberSettingsList.tsx` (refonte de `pages.members`) : le
  warning apparaît dès le **chargement initial de la page**, avant toute ouverture de modale (confirmé avec un
  navigateur headless réel, `console.error` intercepté juste après le premier rendu, stack pointant dans le
  sous-arbre de `Table`, pas dans `TextEditor`/`Jodit`) — ce qui exclut d'emblée toute cause liée à la modale
  d'édition ou à `selectedLanguage`. Cause isolée par un test A/B en navigateur headless (voir « Méthode pour isoler ce genre de warning ») :
  retirer `rowId={setting.id}` de `<Table.Tr key={setting.id} rowId={setting.id} ...>` fait disparaître le
  warning intégralement (0 occurrence sur le chargement de la page et sur l'ouverture successive de toutes ses
  modales, y compris celles avec `TextEditor`). `rowId` ne sert qu'à l'affichage d'une checkbox de sélection de
  ligne (`Table.Tr`/`TrCheckbox`, actif seulement si `Table selectable`) et pose un attribut HTML `id` sur le
  `<tr>` : sur une liste non `selectable` (le cas courant des pages de settings), il n'a aucune utilité
  fonctionnelle et peut être retiré sans perte — garder `key={setting.id}` (React) qui, lui, reste nécessaire.
  Le mécanisme interne exact côté `@cap-collectif/ui` (version `6.0.12`) n'a pas pu être isolé en relisant le
  code source non minifié de `Table`/`Tr`/`Tbody`/`Thead`/`Th` (aucun n'a de `useEffect` conditionné sur
  `rowId` dans ce qui est lisible) — seule la reproduction empirique fait foi ici, pas une explication de
  mécanisme. **`ProjectSettingsList.tsx` a le même correctif** (`git show 4c80a8a433 -- '*ProjectSettingsList.tsx'`
  sur la branche `19942-projects-participatifs-sonata-refonte` retire ce même `rowId` de son `Table.Tr`), mais
  le message et les commentaires de ce commit ("fix: infinite rerender + locales management") attribuaient
  tout le mérite du fix au changement `selectedLanguage`/`TextEditor` décrit plus haut — c'est cette
  attribution erronée qui a été recopiée dans une précédente version de cette doc, et qui a fait perdre du
  temps sur `MemberSettingsList.tsx` (le port du seul changement `TextEditor` n'a rien résolu, puisque
  `MemberSettingsList.tsx` avait `rowId` sur son `Table.Tr` **depuis son commit de migration initial**, sans
  aucun `key={locale}`/`selectedLanguage` variable à l'époque — le vrai bug n'avait donc aucun rapport avec la
  traduction). **Sur toute page qui affiche ce warning sur une `Table` non `selectable`, tester en premier le
  retrait de `rowId` sur `Table.Tr` avant toute autre hypothèse** (Jodit, effets locaux du composant de page,
  etc.) : c'est un test d'une ligne, rapide à éliminer ou confirmer.
  - **Mécanisme réel identifié depuis (page des inscrits à la lettre d'information), et correctif préférable
    au retrait de `rowId`.** `Table.Tbody` enregistre les `rowId` de ses enfants dans un `useEffect` et ne
    redispatche que si `JSON.stringify(rowIds) != JSON.stringify(Object.keys(rows))`. Or `Object.keys()` trie
    numériquement les clés qui ressemblent à des entiers : avec des ids entiers (entités `IdTrait`, ex:
    `SiteParameter`) affichés dans un autre ordre que l'ordre numérique, la comparaison n'est jamais égale et
    l'effet boucle. Et **retirer `rowId` casse `emptyMessage`** : `Table` n'affiche le message vide que si
    `rowsCount === 0`, et `rowsCount` ne compte que les lignes qui ont un `rowId` — sans `rowId`, le message
    « Aucun résultat » s'affiche sous des résultats bien présents. Correctif : garder `rowId` mais le préfixer
    pour qu'il ne soit pas numérique, ex: `rowId={\`newsletter-subscription-${node.id}\`}` (un uuid ou un
    global id base64 n'a pas le problème). Voir `NewsletterSubscriptionList.tsx`.
  - **Méthode pour isoler ce genre de warning avec certitude (A/B empirique, pas déduction sur le code)** :
    piloter un vrai navigateur headless (voir le piège « Piloter un navigateur headless réel ») avec
    `page.on('console', msg => ...)` filtré sur `msg.type() === 'error' && msg.text().includes('Maximum update
    depth exceeded')`, se connecter via `context.request.post('/login_check', ...)` (JSON, cf. piège dédié),
    puis un `page.goto()` d'une page **Sonata** (ex: `/admin/settings/pages.privacy/list` — `/` seul ne suffit
    pas toujours : `capco_nextjs_1` logge alors « The Json session is empty ! » et redirige vers `/`) pour
    peupler la session Redis, suivi du `page.goto()` de la page admin-next à tester. Attacher l'écoute
    `console` **après** ces pages PHP, sinon leurs warnings (legacy `ReactDOM.render`, etc.) sont attribués à
    tort à la page migrée. Compter les occurrences juste après le chargement (avant
    toute interaction) pour confirmer que le bug est bien un problème de rendu initial et non déclenché par une
    action utilisateur, puis retirer/modifier une seule prop suspecte à la fois entre deux runs (HMR recompile
    en ~2s, vérifiable dans `docker logs capco_nextjs_1`) pour confirmer/infirmer chaque hypothèse — beaucoup
    plus fiable que de déduire la cause depuis un commit de référence dont les commentaires peuvent eux-mêmes
    être un faux diagnostic, comme ici.
- **Une création/modification/suppression qui ne se reflète pas dans une `Table` paginée (`usePaginationFragment`)
  sans recharger la page** : sur la page des inscrits à la lettre d'information, le create/delete reposaient sur
  `@prependNode`/`@deleteEdge` avec un `connectionId` (soit calculé à la main via `ConnectionHandler.getConnectionID`
  pour la modale de création, sibling de la liste ; soit lu via `__id` pour les modales d'édition/suppression,
  enfants de la liste) — et l'update ne touchait pas du tout la connexion (seule la fusion par `id` met à jour les
  champs déjà affichés). Le vrai problème sous-jacent : la connexion `newsletterSubscriptions` est triée
  côté serveur par email (`ORDER BY email ASC`), pas par ordre de création — un `@prependNode` place donc la
  nouvelle ligne en tête indépendamment de sa vraie position alphabétique, et rien ne réordonne la liste après une
  modification d'email. **Correctif adopté : appeler `refetch()` (celui renvoyé par `usePaginationFragment`)
  après le succès de chaque mutation**, en plus des directives déclaratives existantes (`refetch` écrase de toute
  façon leur résultat avec la vraie page triée par le serveur, donc les garder ne coûte rien). Il n'existait
  aucun pattern déjà établi dans `admin-next` pour faire remonter ce `refetch` (interne à `usePaginationFragment`,
  donc à la liste) jusqu'à une modale de création sibling de la liste au niveau de la page — le seul précédent
  proche est `UserGroupsList.tsx`, qui fait déjà remonter `data.groups.__id` vers son `CreateGroupModal` sibling
  via un callback `setConnectionId` prop-drillé (liste → état de la page → modale) : `NewsletterSubscriptionList.tsx`
  reproduit ce même câblage mais pour `refetch` (`setRefetch`), et passe `refetch`/`search` directement en prop
  aux modales d'édition/suppression qui sont, elles, déjà enfants de la liste (comme le fait déjà
  `EditGroupModal.tsx`/`DeleteGroupModal.tsx` avec `refetch({ term })`). **Vérifié en pilotant un vrai Chrome
  headless** (voir le piège « Piloter un navigateur headless réel ») : create/edit/delete font bien apparaître/disparaître/
  mettre à jour la ligne concernée immédiatement, sans `page.reload()`.
- **Pour un sélecteur de langue dans un formulaire, préférer le composant `Select` importé directement depuis
  `@cap-collectif/form`** (piloté en `value`/`onChange` "à la main", hors react-hook-form — voir
  `BlogSettingsList.tsx` sur `19937-posts-sonata-refonte`, ou `LoginSettingModal.tsx`) **plutôt que**
  `FieldInput type="select"` **ou** le composant `Menu` :
  - `Menu` (`@cap-collectif/ui`, pattern utilisé par `Shield.tsx`) repose sur Ariakit (portail + gestion de
    focus dédiée) et s'est avéré peu fiable dans une `Modal` en pratique.
  - `FieldInput type="select"` wrappe ce même `Select` mais le pilote via `useController`/`ref` — `Select`
    n'étant pas un `React.forwardRef`, ça déclenche un warning React ("Function components cannot be given
    refs") visible dans la console. Ça reste fonctionnel, mais `Select` utilisé directement (comme fait
    `PostFormSide.tsx` avec `currentLocale`, ou `BlogSettingsList.tsx`) l'évite et convient mieux ici puisque
    la langue sélectionnée est un état d'affichage de la modale, pas une donnée du formulaire à soumettre.
  Voir aussi la clé de traduction générique `global-languages` ("Langues") pour le label, plutôt que
  `admin.post.languages` qui est spécifique aux articles de blog.
- **Avant de conclure qu'un correctif ne fonctionne pas suite à un retour utilisateurice pendant un test
  manuel dans le navigateur, vérifier que le serveur `capco_nextjs_1` a bien reconstruit le code modifié —
  ne pas se fier aux seuls logs `[INFO] Compiled ...`.** Autre symptôme du même problème : après plusieurs
  éditions rapides, le serveur sert une erreur qui ne correspond plus au code (ex: référence à un import déjà
  supprimé). Sur `LoginSettingModal.tsx` (refonte de `pages.login`),
  plusieurs allers-retours de correctifs (`hideOnClickOutside`, `forceModalDialogToFalse`, puis le remplacement
  de `Menu` par `FieldInput type="select"`) ont chacun été signalés comme "ne fonctionne toujours pas" par
  l'utilisatrice alors que le code sur disque était pourtant correct. Cause réelle : le HMR de Next.js restait
  bloqué sur une build périmée malgré des logs affichant `✓ Compiled /admin-next/login-settings` à chaque
  édition — signe révélateur repéré a posteriori dans les logs (`docker logs capco_nextjs_1`) : des lignes
  répétées `⚠ Fast Refresh had to perform a full reload` et des `GET .../webpack.hot-update.json 404`, qui
  indiquent un état HMR déjà désynchronisé. Un test avec un navigateur headless fraîchement lancé (aucun cache
  navigateur, donc immunisé aux problèmes de cache **côté client**) confirmait pourtant que le DOM réellement
  servi correspondait encore à une **ancienne** version du composant — la build était donc périmée côté
  **serveur**, pas seulement dans le cache du navigateur de l'utilisatrice. Un `docker restart capco_nextjs_1`
  (puis attendre que `https://capco.dev/<route>` réponde à nouveau) a résolu le problème : le comportement observé correspondait enfin au code sur disque. **Leçon
  générale** : si un correctif censé être trivial et correct continue d'échouer après plusieurs itérations dans
  la même session de dev, suspecter une build HMR périmée et faire un restart du conteneur Next.js **avant**
  de continuer à chercher une cause applicative plus complexe — ça évite de partir sur de fausses pistes (ici,
  plusieurs hypothèses sur le focus-trap d'Ariakit qui n'ont jamais pu être invalidées correctement tant que le
  test portait sur une ancienne build).
- **Piloter un navigateur headless réel pour diagnostiquer un bug d'interaction UI rapporté par
  l'utilisatrice**, quand l'analyse statique du code ne suffit plus à trancher : `playwright-core` (le paquet
  JS seul, sans télécharger de binaire navigateur) peut piloter le Google Chrome déjà installé sur la machine
  via `chromium.launch({ channel: 'chrome', headless: true, args: ['--ignore-certificate-errors'] })` — installer
  avec `npm install playwright-core --no-save` dans un dossier du scratchpad (pas dans le repo). Se logger avec
  `page.request.post('https://capco.dev/login_check', { data: { username, password }, ... })` (même credentials
  de fixture dev que pour `curl`, voir le piège « Vérifier une query/mutation GraphQL directement en `curl` »), puis `page.goto(...)`. Capturer
  `page.on('console', ...)` et `page.on('pageerror', ...)` pour choper les erreurs JS/React réelles (ex: un
  warning React affiché uniquement dans la vraie console du navigateur, invisible autrement), et
  `page.screenshot({ fullPage: true })` pour voir l'état réel rendu. Beaucoup plus fiable qu'un aller-retour de
  correctifs à l'aveugle basés sur la seule lecture du bundle compilé (`ui.cjs.development.js`) quand un
  symptôme resiste à plusieurs hypothèses.
- **Session créée par `POST /login_check` pour tester Admin Next** : utiliser le même nom d'hôte pour
  l'authentification et la navigation. Les domaines `capco.dev` et `capco.test` ont leurs propres sessions.
  Après la connexion, charger une page Symfony sur ce domaine pour que le viewer soit écrit dans Redis.
- **L'énum GraphQL `TranslationLocale` sérialise ses valeurs en SCREAMING_SNAKE_CASE (`FR_FR`, `EN_GB`...),
  pas au format code-langue brut (`fr-FR`, `en-GB`...)** utilisé par l'entité `Locale`/les fixtures/les
  colonnes `locale` en base. Concrètement : une query `availableLocales { code }` renvoie `code: "FR_FR"`
  côté client, **pas** `"fr-FR"`. Piège rencontré sur la page vidéo : un champ de formulaire nommé
  dynamiquement `` `${currentLocale}-title` `` (voir le pattern « Page dédiée création/édition avec accordéons à droite (layout de `/post`), multilangue
  inclus ») se retrouve avec l'id réel `FR_FR-title`, pas `fr-FR-title` — un sélecteur Cypress écrit "à
  l'intuition" (`#fr-FR-title`) ne trouve alors **aucun élément visible** de façon peu évidente à déboguer
  (le champ existe bien dans le DOM, juste pas à l'id attendu). Toujours vérifier l'id réel du champ dans le
  DOM (ex: `cy.get('input, textarea, select').then($els => cy.log(...))` pour lister tous les ids présents)
  plutôt que de deviner le format à partir du code des fixtures. Côté backend, ce n'est en général pas un
  problème : le champ GraphQL `locale: TranslationLocale!` reconverti automatiquement la valeur reçue
  (`FR_FR`) vers la constante PHP mappée dans le yaml de l'enum (qui, elle, vaut bien `'fr-FR'`) avant
  d'arriver dans le resolver/la mutation — donc `$translationInput['locale']` côté PHP est déjà au bon
  format `fr-FR`, seul le **client** (id de champ, sélecteurs Cypress) voit la forme `FR_FR`.
- **`translations/` (fr-FR.json, les `.xlf`...) est un dossier entièrement généré et gitignored
  (`translations/*` dans `.gitignore`, seul `translations/routes/` et `translations/README.md` sont
  versionnés) — ne jamais l'éditer à la main pour ajouter une clé.** `translations/README.md` le dit
  explicitement : "This directory is generated do NOT modify — You should run `yarn trad` instead !", et
  `yarn trad` (`fetch-translations` → `fetch_translations.mjs`) va chercher les traductions depuis une
  source externe (plateforme de traduction), pas depuis le repo. Conséquence pour une migration : si de
  nouvelles clés de traduction sont nécessaires (ex: un nouveau message de succès `admin.videos.successfully-
  created`) et qu'aucune clé existante ne convient, un outil IA **ne peut pas** les ajouter lui-même de façon
  durable — les ajouter localement dans `translations/fr-FR.json` permet de tester immédiatement en local
  (le fichier n'étant pas versionné, ça ne casse rien et ne pollue pas la PR), mais il faut explicitement
  prévenir l'utilisateurice que ces clés doivent être ajoutées côté plateforme de traduction externe pour
  survivre à un futur `yarn trad`. Réutiliser une clé déjà existante (`grep` dans `translations/fr-FR.json`
  avant d'en inventer une nouvelle) reste donc préférable à chaque fois que c'est possible.
- **Clés de traduction créées par une refonte : fournir des fichiers JSON prêts à importer dans Loco, en
  français et en anglais.** Un fichier par langue, à la racine du dépôt, nommé
  `loco-import-<ticket>-<slug>-<locale>.json` (`fr-FR` et `en-GB`, ex: `loco-import-20816-proposals-fr-FR.json`
  et `loco-import-20816-proposals-en-GB.json`).
  Format : un objet JSON **plat** `{ "clé.complète": "texte" }` (pas d'objets imbriqués, clé écrite en entier
  avec son préfixe), textes au format ICU (`{n, plural, one {…} other {…}}`), mêmes clés dans les deux fichiers.
  N'y mettre que les clés **à créer** (absentes de `translations/fr-FR.json`), pas celles réutilisées.
  ```json
  {
    "admin.<entities>.successfully-created": "Le <entité> a été créé",
    "admin.<entities>.count": "{n, plural, one {{n} <entité>} other {{n} <entités>}}"
  }
  ```
  Ces fichiers ne doivent **pas** être committés : l'utilisatrice les importe dans Loco, puis les supprime. Avant de
  rendre la main, et à chaque relecture de la PR, vérifier que `git ls-files 'loco-import-*'` ne renvoie rien (la
  commande liste aussi les fichiers seulement indexés). Un fichier déjà committé se supprime dans la première PR qui
  le repère, sans attendre une PR dédiée : une PR de nettoyage n'existe que pour les refontes sous feature flag, et
  peut venir des mois plus tard. Avant de le supprimer, vérifier que toutes ses clés sont dans
  `translations/fr-FR.json` et `translations/en-GB.json` (régénérés par `yarn trad`, donc importées dans Loco) ;
  sinon, demander à l'utilisatrice, car le fichier est alors la seule trace de ces textes :

  ```bash
  for f in $(git ls-files 'loco-import-*'); do
    node -e "
      const file = process.argv[1]
      const translations = require('./translations/' + (file.includes('en-GB') ? 'en-GB' : 'fr-FR') + '.json')
      const missing = Object.keys(require('./' + file)).filter(key => !(key in translations))
      console.log(file, missing.length ? 'missing: ' + missing.join(', ') : 'imported')
    " "$f"
  done
  ```
- **Colonne `NOT NULL` sans défaut sur un champ de traduction optionnel côté GraphQL** (variante du piège
  Gedmo `position`, mais pour un champ texte) : si une mutation `create`/`update`
  manuelle (sans Symfony Form) construit l'entité de traduction directement (ex: `$translation->setBody($input['body'] ?? null)`)
  et que la colonne SQL correspondante est `NOT NULL` sans valeur par défaut (ex: `body` sur une entité
  utilisant `TextableTrait`, `@ORM\Column(name="body", type="text")` sans `nullable=true`), envoyer `null`
  quand le champ optionnel est vide fait planter le flush avec une `NotNullConstraintViolationException` —
  erreur qui remonte au client GraphQL comme un simple "Internal server Error" générique (catégorie
  `internal`), sans aucun détail exploitable côté frontend/Cypress ; le vrai message SQL n'apparaît que dans
  les logs Symfony (`var/log/{env}.log`, canal `app.CRITICAL`). Toujours vérifier la nullabilité réelle de la
  colonne (pas seulement la nullabilité du champ GraphQL/du type d'input) et défaulter à `''` plutôt qu'à
  `null` pour les colonnes texte `NOT NULL` sans défaut.
- **`cy.task('db:restore')` (plugin Cypress local) opère sur la même base de données locale "dev" partagée,
  pas sur une base isolée par exécution.** Il restaure `var/db.backup`, que remplacent
  `castor qa:regenerate-test-data` et le démarrage d'une suite Jest e2e GraphQL locale (voir « Snapshots e2e
  GraphQL, Cypress et dump `var/db.backup` ») — donc si une ligne de fixture a été réellement supprimée (test
  manuel, run précédent) au moment où le dump est remplacé, cette suppression devient l'état de référence de
  **tous les runs cypress suivants**, y compris pour des tests qui n'ont rien à voir avec la suppression. Symptôme observé :
  un test de suppression passait une fois puis se mettait à échouer de façon apparemment aléatoire sur un
  tout autre test qui `cy.contains()` une ligne de fixture désormais absente. Si des tests Cypress locaux
  échouent de façon incohérente en réutilisant des lignes de fixtures normalement présentes, relancer
  `castor qa:regenerate-test-data --confirm` pour repartir d'un état propre avant de chercher un bug côté
  code.
- **`GlobalIdResolver::resolve()` ne sait pas résoudre un id de `Media`** : `Media.id` est exposé **brut** (pas
  de `Relay::GlobalId`, ex: `media4`, ou l'uuid renvoyé par l'uploader), or `resolve()` ne gère que les global
  ids encodés (`User:xxx` en base64) et quelques repositories "legacy" — un id brut de média renvoie donc
  `null` **silencieusement**, ce qui dans une mutation `update` écrase le média existant par `null`. Dans
  une mutation manuelle (sans Symfony Form), résoudre les relations avec le repository concerné après
  `GlobalIdResolver::getDecodedId($id, true)` (qui accepte les deux formes) et un `instanceof`, en levant
  une `UserError` si l'id ne résout pas (cf. `VideoTranslationsTrait::applyAuthorAndMedia`, précédent :
  `HandleProposalFormCategoryImageMutation`). Le pattern Symfony Form (`RelayNodeType`) fait déjà ça pour
  Post/UserType, d'où l'absence du problème sur ces pages.
- **Liste paginée sur une entité traduisible : `leftJoin('x.translations')` + `setMaxResults()` compte des
  lignes SQL, pas des entités.** Dès qu'une entité a plusieurs traductions, chaque page rend moins d'items
  qu'annoncé et un item à cheval sur la limite apparaît sur deux pages — invisible tant que `multilangue`
  est off (une seule traduction par ligne). Utiliser `Doctrine\ORM\Tools\Pagination\Paginator` (comme
  `GlobalDistrictRepository::getWithPagination`) et ajouter un `addOrderBy('x.id')` de départage si le tri
  principal (ex: `position`) peut avoir des égalités, sinon l'ordre entre pages n'est pas stable.
- **Champ numérique optionnel côté UI (`FieldInput type="number"`) vidé par l'utilisateurice avant
  d'enregistrer : vérifier ce que la mutation `update` fait réellement d'un `null` explicite avant de
  laisser le champ non requis.** Rencontré sur le champ `position` de la page vidéo : côté front, un champ
  vidé donne `''` (pas un number), converti en `null` avant l'envoi ; côté mutation PHP,
  `$entity->setPosition((int) ($input->offsetGet('position') ?? $entity->getPosition()))` retombe alors
  silencieusement sur la valeur **déjà en base** au lieu de la réinitialiser — l'utilisateurice vide le
  champ, enregistre, voit le toast de succès, mais la valeur ne change pas (et réapparaît telle quelle au
  rechargement), ce qui donne l'impression que "le champ ne fonctionne pas". Si le champ n'a pas vocation à
  être effacé/optionnel, le rendre requis **avec un vrai schéma yup** (`yup.number().typeError(msg).required(msg)`,
  voir la section « Validation yup » — `isRequired` sur `FormControl` seul ne suffit pas) plutôt que
  de compter sur le fallback silencieux du backend. Aucun changement backend nécessaire dans ce cas : un
  champ GraphQL `Int` nullable accepte très bien de toujours recevoir un entier non-null envoyé par le
  front.
- **Une vidéo/entité sans aucune traduction peut être créée si la validation ne rejette pas
  `translations: []`** : un `foreach` de validation sur une liste vide retourne vrai par défaut. Exiger au
  moins une traduction (l'UI en envoie toujours une, mais pas l'API).
- **Ne pas vérifier une page `admin-next` en `curl` avec une session obtenue par `POST /login_check`
  seul** : Next.js lit la session dans Redis via `SessionWithJsonHandler`, qui n'est écrite avec le `viewer`
  qu'au premier rendu d'une page PHP — la sonde répond alors `302 /` (« session not found in redis ») même
  si tout va bien. Le curl reste valable pour `POST /graphql/internal` (côté PHP).
- **Après un changement de signature d'une méthode publique d'un repository** (ex: `getPaginated(): array`
  → `: Paginator`), le conteneur compilé de l'env `test` garde un proxy lazy avec l'ancienne signature et
  **toute** requête `capco.test` répond 500 (`Compile Error: Declaration of ... must be compatible`) — l'env
  `dev` recompile seul en debug. Vider le cache avec `castor app:clear-cache --environment=test`
  (qui fait `rm -rf var/cache/test`), **pas** avec `bin/console cache:clear --env=test` via `docker exec`, qui
  reconstruit le conteneur avec les variables d'env du shell et non celles du serveur. Même remède quand un champ
  GraphQL ajouté référence un type jusque-là absent du schéma interne (ex: `translations:
  [HomePageSectionTranslation!]!`) : après `castor app:generate-graphql`, `capco.dev` répond, mais `capco.test` répond
  500 `Could not find type with alias "<Type>"` (`var/log/test.log`) et tous les tests API de ce champ échouent.
- **Ne jamais passer un fichier `.json` (ex: `SideBarItems.json`) dans la même commande `prettier --write`
  que des fichiers `.ts`/`.tsx`.** Observé sur cette migration : une commande `prettier --write` regroupant
  plusieurs fichiers `.ts(x)` et un `.json` a fait détecter le mauvais parser pour le `.json` (parser
  JS/Babel au lieu de JSON), le réécrivant avec des clés non quotées, des guillemets simples et un `;`
  d'ouverture — un fichier qui n'est alors plus du JSON valide, cassant silencieusement tout ce qui
  l'importe (ex: `import sideBarItems from './SideBarItems.json'`, erreur webpack "Cannot parse JSON" côté
  Next.js). Le run Prettier n'a signalé aucune erreur pour ce fichier (contrairement à un `.json` invalide en
  entrée, où Prettier échoue explicitement) car il s'agit ici d'un JSON *valide en entrée* mal *ré-émis* en
  sortie. Formater les `.json` dans une commande Prettier séparée des `.ts`/`.tsx`, et vérifier le diff (`git
  diff --stat`) d'un fichier de config JSON après un passage Prettier avant de continuer.
  Cause réelle, constatée sur la refonte de la page contact : `.prettierrc` (racine et `admin-next/`) impose
  `"parser": "typescript"` à **tous** les fichiers, y compris un `.json` passé seul. Un tableau JSON est alors réémis
  comme du TypeScript, et un objet JSON (ex: les fichiers `loco-import-*.json`) échoue avec « ';' expected ». Pour un
  `.json`, toujours ajouter `--parser json` : `prettier --check --parser json <fichier>.json`.

- **`npx prettier --write` depuis la racine sur `frontend/js/components/Admin/Sidebar/Sidebar.tsx`** reformate
  aussi des lignes sans rapport (largeur de ligne différente de celle avec laquelle le fichier a été formaté) :
  vérifier `git diff` et remettre à l'identique les blocs non concernés par la migration.

- **`FieldInput type="email"` dans un `<form>` : ajouter `noValidate` sur le formulaire.** Sans ça, la
  validation native du navigateur bloque la soumission avant que `handleSubmit` n'appelle yup : l'utilisatrice
  voit une infobulle du navigateur dans la langue du navigateur (« Please include an '@'... »), jamais le
  message traduit du schéma (`global.constraints.email.invalid`).
- **Formulaire validé par yup : ne pas mettre `mode: 'onChange'` sur `useForm` sans désactiver le bouton tant que
  le formulaire est invalide.** `FormControl` (`@cap-collectif/form`) n'affiche l'erreur en mode `onChange` que si
  le champ a été touché (`getTouchedState`) : soumettre un formulaire de création sans toucher au titre requis ne
  montre alors aucun message, et rien ne se passe. Garder le mode par défaut (`onSubmit`, puis revalidation à la
  saisie) ; `VideoFormWrapper.tsx` contourne le problème en désactivant le bouton (`disabled={!isValid}`), sans
  expliquer pourquoi. Si ce mode est conservé, déplacer le focus après la saisie invalide dans le test Cypress
  avant de vérifier le message. Vu sur la page des rubriques de navigation.
- **Navigateur headless : « The Json session is empty ! » dans les logs de `capco_nextjs_1` malgré une visite de
  `/`** : la partie JSON de la session (le `viewer`) n'est pas écrite. Cause observée sur la refonte de
  `settings.global` : `SessionWithJsonHandler::write()` n'ajoute le JSON que si la requête a un utilisateur, PHP
  n'appelle `write()` que si les données de session ont changé (`session.lazy_write`), et les requêtes parallèles
  d'une page (XHR, ressources) réécrivent la session sans le JSON : le dernier qui écrit gagne. Visiter des pages
  Symfony ne suffit donc pas de façon fiable. Correctif fiable : une requête **isolée** (sans navigation, donc sans
  XHR parallèle) qui modifie la session, par exemple un filtre Sonata mémorisé en session avec une valeur aléatoire
  pour qu'elle change à chaque fois, sur une liste Sonata qui répond 200 (`/admin/capco/app/page/list` répond
  désormais 404 et n'écrit rien), puis ouvrir la page admin-next :
  ```js
  await context.request.get(`${BASE}/admin/capco/app/section/list?filter%5B_per_page%5D=${Math.floor(Math.random() * 1000)}`)
  await page.goto(`${BASE}/admin-next/<page>`, { waitUntil: 'networkidle' })
  ```
  Dans un script, boucler quelques fois sur ce couple si l'URL obtenue n'est plus sous `/admin-next/`, plutôt que
  d'enchaîner les correctifs. Une redirection vers une liste Sonata n'est pas ce symptôme : c'est le garde du flag
  de migration désactivé.
- **`TextEditor` (Jodit) ne revalide pas le formulaire** : il écrit sa valeur avec `setValue(name, value)`,
  sans `shouldValidate`. Avec un schéma yup qui exige un contenu, `formState.isValid` reste donc à `false`
  et un bouton `disabled={!isValid}` ne s'active jamais, même contenu saisi. Appeler
  `trigger(\`${locale}-body\`)` dans un `useEffect` qui observe la valeur (`watch`), en sautant le premier
  rendu pour ne pas afficher l'erreur à l'ouverture d'un formulaire vide. Voir `CustomPageForm.tsx`.
  (`PostForm.tsx` contourne le problème autrement, avec un `isWYSIWYGContentEmpty` hors schéma.)
- **Un champ hérité d'une interface GraphQL peut ne jamais avoir été résolu** : `InternalPage` héritait de
  `UniformResourceLocatable` (`url: URI!`) sans resolver, et toute query de `url` levait « Cannot return null
  for non-nullable field ». Un champ présent dans le schéma n'est pas forcément utilisable : le tester en
  `curl` avant de l'utiliser, et ajouter le resolver manquant (ex: `PageUrlResolver`, sur le modèle de
  `ThemeUrlResolver`).
- **Warning « Function components cannot be given refs… Check the render method of `Uploader` »** : il vient de la
  miniature de `FieldInput type="uploader"` (CapUI) dès qu'une image est déjà enregistrée, et apparaît aussi sur
  l'édition d'un article. Il n'est pas causé par la page migrée : ne pas chercher à le corriger dans la refonte.
- **Warning « Each child in a list should have a unique "key" prop… Check the render method of `Input` »** : il vient
  des `onClickActions` de l'`Input` CapUI (ex: bouton « Copier »), et apparaît aussi sur `DebateWidgetIntegrationForm`.
  Il n'est pas causé par la page migrée : ne pas chercher à le corriger dans la refonte.
- **Navigateur headless : filtrer les réponses GraphQL sur `/graphql/`, pas sur `/graphql/internal`.** En dev,
  admin-next appelle `/graphql/dev` (`getGraphqlUrl` de `admin-next/utils/config.tsx`) : un filtre sur
  `/graphql/internal` ne voit aucune requête de la page.
- **`ListCard` (`@cap-collectif/ui`) ne pose aucune classe CSS sur ses lignes** : dans un test Cypress, cibler les
  `ButtonQuickAction` d'une ligne par un `id` qui contient l'id de l'élément (ex: `edit-contact-form-<globalId>`), et
  vérifier une ligne par son texte (`cy.contains(title)`).
- **`Search` (`@cap-collectif/ui`) est un react-select** : son `placeholder` est un `<div>`, pas un attribut de
  l'`<input>`. Lui passer un `aria-label` explicite (accessibilité), et le cibler en test par
  `input[aria-label="..."]`, pas par placeholder.

- **Nom d'opération Relay déjà pris dans `admin-next`** : le compilateur Relay d'`admin-next` est unique, donc
  réécrire une mutation legacy sous le même nom échoue si une autre partie d'`admin-next` l'utilise déjà (ex:
  `UpdateProfilePersonalDataMutation`, déjà définie par le parcours de participation). Vérifier avec
  `grep -rhoE "mutation <Nom>" admin-next/components admin-next/mutations` et choisir un nom propre à la page
  (ex: `UpdateUserAdminPersonalDataMutation`), le fichier portant le même nom que l'opération.
- **Libellé d'une case à cocher (`FieldInput type="checkbox"`) qui ne s'affiche pas** : passer une seule chaîne en
  `children`. Avec plusieurs enfants (ex: un texte suivi d'une date entre parenthèses), la case est rendue sans
  libellé. Construire la chaîne complète avant de la passer.
- **`FormLabel` n'accepte qu'une chaîne en `label`** : pour ajouter une icône à côté (ex: e-mail confirmé, avec
  `Tooltip`), la passer en `children` du `FormLabel`.
- **Ne pas ajouter de champ `id` à un type GraphQL dont les valeurs reprennent celles d'un autre type** (ex:
  `AppendixType.id` et `SectionAppendixType.id` valent tous deux `1`, `2`…). Relay range les enregistrements par
  `id`, quel que soit leur type : la page affiche « Expected __typename to be consistent » et peut mélanger les
  données des deux types. Le compilateur Relay ajoute en plus tout champ `id: ID` aux sélections, y compris dans le
  front legacy. Exposer plutôt l'identifiant sous un autre nom (ex: `Appendix.appendixTypeId`) et, côté fragment,
  aliaser un `id` de type `String` (`appendixTypeId: id`) pour qu'il ne serve pas de clé.
- **Navigateur headless et `TextEditor` (Jodit)** : la saisie dans un éditeur n'est transmise au formulaire que si
  le focus le quitte par une vraie interaction. Après `page.keyboard.type(...)` dans `.jodit-wysiwyg`, cliquer sur
  un autre champ (`locator.click()`) avant tout `page.fill()`, sinon le texte reste affiché mais est envoyé vide.
- **Fragments `... on X` sur une interface ou une union qui demandent un même champ de types différents** (ex:
  `bodyText` est `String!` sur `Opinion`, `HTML!` sur `Version`, `String` nullable sur `Proposal`) : la validation
  GraphQL refuse deux champs de même clé de réponse dont le type ou la nullabilité diffère, même sur des types
  différents. Utiliser un alias par type (`opinionText: bodyText`, `versionText: bodyText`). Voir
  `Reporting/ReportingModal.tsx`.
- **`Select` à options groupées (`[{ label, options: [...] }]`)** : `FieldInput type="select"` (et le `Select`
  de `@cap-collectif/form`) ne retrouve la valeur sélectionnée que dans une liste plate (`options.find(...)`) : avec
  des groupes, le champ s'affiche vide après chargement. Utiliser un `Controller` de react-hook-form autour du
  `Select` de `@cap-collectif/ui`, en cherchant la valeur dans les options aplaties, à l'intérieur d'un `FormControl`
  pour garder le libellé et le message d'erreur. Voir `EmailingCampaignParameters.tsx`.
- **`FieldInput type="radio"` avec `choices`** : la valeur du champ est `{ labels: ['VALEUR'] }`, pas la chaîne
  seule. Initialiser `defaultValues` et lire la valeur (`watch`, yup `.when`) sous cette forme.
- **Formulaire de page qui ouvre une modale contenant son propre `<form>`** (ex: envoi d'un e-mail de test) : ne
  pas rendre la page elle-même dans un `<form>` (`Flex as="form"`). La modale est rendue dans un portail, mais
  l'événement `submit` remonte l'arbre React jusqu'au formulaire parent. Déclencher les actions de la page avec
  `onClick={() => handleSubmit(...)()}`.
- **Validation différente selon le bouton** (ex: « Enregistrer le brouillon » n'exige que le titre, « Envoyer »
  exige un e-mail complet) : un seul schéma yup avec `.when('$isSending', ...)`, et un objet de contexte passé à
  `useForm({ context })` puis modifié juste avant chaque `handleSubmit`. Voir `EmailingCampaignFormWrapper.tsx`.
- **Aperçu HTML rendu par le serveur** (ex: e-mail d'une campagne) : l'afficher dans une `iframe` avec `srcDoc` et
  `sandbox=""` plutôt qu'avec `dangerouslySetInnerHTML`, pour isoler ses styles et bloquer ses scripts.
- **« Les liens de la page Sonata ne fonctionnent pas » : tester chaque destination avant de conclure.** Ouvrir chaque
  lien avec une session admin (`curl` ou navigateur headless) et noter le code HTTP et les erreurs GraphQL. Sur la liste
  des propositions, trois causes différentes se mélangeaient :
  - **GraphQL compilé périmé après un changement de branche** : toutes les pages React du back-office affichent « Désolé
    une erreur s'est produite » et `/graphql/internal` répond 500 `Could not find type with alias "<Type>"`. Les
    classes de `src/Capco/AppBundle/GraphQL/__generated__` (non versionnées) viennent de l'autre branche :
    `castor app:generate-graphql`. Ce n'est pas un bug de la page.
  - **Lien vers l'édition Sonata d'un projet** (`admin_capco_app_project_edit`) : 500 (`breadcrumbs_builder`). La
    configuration d'un projet est sur Admin Next : utiliser `Project.adminAlphaUrl` (`/admin-next/project/{globalId}`).
  - **Lien `show` d'une Admin sans `configureShowFields`** (ex: catégorie de proposition) : page vide. Ne pas le
    reproduire : texte simple, ou lien vers la page où l'objet se configure, au choix de l'utilisateurice.
- **Action legacy qui échoue silencieusement : rejouer sa mutation en `curl` avant de la reproduire.** Le bouton
  « Regrouper » de la liste des propositions n'envoyait pas `title`, devenu obligatoire dans
  `CreateProposalFusionInput` (#10617). Le composant legacy en `@ts-nocheck` ne le signalait pas, et le spec Cypress ne
  vérifiait rien après la soumission. Signaler ce genre de cas à l'utilisateurice, corriger la version Admin Next (ici
  un champ « Titre » requis) et vérifier dans le test Cypress le payload de la mutation (`its('response.body.data...')`)
  et la redirection.
- **Liste admin qui doit inclure les éléments supprimés (soft delete)** : la classe Admin Sonata désactivait le filtre
  Doctrine `softdeleted` dans `createQuery()`, sans le réactiver. Dans le resolver GraphQL, le désactiver seulement le
  temps de la requête et du comptage, puis le réactiver dans un `finally` pour ne pas affecter le reste de la requête
  GraphQL. Voir `AdminProposalListResolver.php`.
- **Réutiliser une connection existante dont les champs supplémentaires sont non nullables** (ex: `ProposalConnection`,
  `fusionCount: Int!`) : la `Connection` renvoyée par `Paginator::auto()` ne porte pas ces champs. La recopier dans une
  `ExtraFieldsConnection`, qui les déclare avec une valeur par défaut (`0`).
- **Cypress : un select asynchrone avec `defaultOptions` lance sa query dès son montage**, pas au clic. Déclarer
  `cy.interceptGraphQLOperation` avant l'action qui le monte (ouverture de la modale, choix d'un champ dont il
  dépend), sinon le `cy.wait` expire avec « No request ever occurred ».
- **Un même champ demandé avec des arguments différents par deux fragments de la page** (ex: `responses(first: 1)`
  dans le fragment de l'éditeur de questions, `responses(first: $count, after: $cursor)` dans une liste paginée des
  réponses) : Relay fusionne les fragments d'un même objet et refuse la query. Aliaser le champ de la liste
  (`answers: responses(first: $count, after: $cursor) @connection(key: "...", filters: [])`). Voir
  `QuestionnaireAdmin/Results/QuestionnaireAdminResultsText.tsx`.
- **Export PDF avec `@react-pdf/renderer` (2.x)** : ses composants sont typés sans `children` sous React 18. Les
  reprendre sous des alias typés `React.ComponentType<React.PropsWithChildren<P>>`, et importer `Image` sous un autre
  nom (`PdfImage`) : sinon `jsx-a11y/alt-text` le prend pour une balise `<img>`. Charger le document avec
  `next/dynamic` (`ssr: false`), et `html2canvas` par un `import()` au moment de la capture. Voir
  `QuestionnaireAdmin/Results/Pdf/`.
- **Cypress : `Uploader` (`@cap-collectif/ui`) ne pose pas son `id` sur l'`<input type="file">`** (il le passe à
  `useDropzone`). Cibler `.cap-uploader input[type="file"]` avec `selectFile(<fichier>, { force: true })`.
- **Lint d'un spec Cypress** : `cd cypress && node_modules/.bin/eslint --rulesdir eslint-rules <spec>`, sans quoi les
  règles maison (`valid-status`, `feature-flags-setup`…) sont inconnues. Les règles `jest/valid-expect*` refusent un
  `expect(...).to...` de chai dans un `.then` : écrire l'assertion en chaîne Cypress, ex:
  `cy.get('@XMutation').its('request.body.variables.input.questions').invoke('find', predicate).its('question.choices').should('have.length', n)`.
- **Cypress en local écrase la base de développement** : `db:restore` charge `var/db.backup` dans la base `symfony`,
  commune à `capco.dev` et `capco.test`, et restaure `snap_qa` dans l'index de l'alias `capco`. Pour rendre la base
  après un run : avant, `mysqldump --single-transaction symfony` dans un fichier hors du dépôt et un snapshot ES à part
  (`PUT /_snapshot/repository_qa/snap_<nom>?wait_for_completion=true` sur l'index de l'alias `capco`, sans toucher à
  `snap_qa`) ; après, réimporter le dump, puis `_close` de l'index, `_restore` du snapshot (`include_aliases: false`),
  `_open`, et supprimer le snapshot.
- **Cypress en local : `cy.wait('@<Query>')` après une navigation pleine page** (redirection `window.location` d'une
  page admin-next vers une page Symfony, ou l'inverse) peut expirer avec « No request ever occurred » alors que la page
  s'affiche : les requêtes de la nouvelle page partent sans `?operation=`. Observé sur des specs dont les jobs CI
  sont verts : ne pas modifier le spec pour le contourner. Une page ouverte par `cy.visit` n'est pas concernée.
- **Pas de `transform` yup sur un champ dont la valeur soumise devient la nouvelle valeur par défaut** (ex: latitude
  optionnelle en `FieldInput type="number"`, qui vaut un nombre ou `''` une fois vidé). Avec un resolver, `onSubmit`
  reçoit la sortie de yup : un `transform` qui change `''` en `null` fait de `null` la valeur par défaut après le
  double `reset`, alors que le champ vaut toujours `''`. Le formulaire reste « modifié » après l'enregistrement, et
  le bouton « Enregistrer » actif. Valider la valeur telle quelle (`yup.mixed().test(...)`), et ne la convertir
  (nombre ou `null`) qu'en construisant l'input de la mutation. Voir `Sections/ProjectsMap/schema.ts`.
- **Icône CapUI d'un marqueur Leaflet (`L.divIcon` + `renderToString`) en back-office : sa taille ne s'applique
  pas.** `renderToString` rend l'icône hors du thème : sa taille retombe sur un `max-width` de 10 px qui écrase le
  `style` passé à `Icon`, et le marqueur est à peine visible. Le front-office corrige ces marqueurs par une CSS
  globale (`src/app/styles.tsx`) que le back-office ne charge pas. Dimensionner le SVG depuis le conteneur de la
  carte, avec la classe du `divIcon` : `sx={{ '& .<classe> svg': { width: '100%', height: '100%', maxWidth: 'none',
  maxHeight: 'none', padding: 0 } }}`. Voir `Sections/ProjectsMap/ProjectsMapSectionMap.tsx`.
- **Warnings « validateDOMNesting… `<div>` cannot appear as a descendant of `<p>` » et « `<p>` cannot appear as a
  descendant of `<p>` »** : ils viennent de la barre de navigation, dont le titre (`NavBarTitle`, un `<p>`) contient
  le fil d'Ariane (`BreadCrumbItems`). Toute page qui pose un fil d'Ariane (`setBreadCrumbItems`) les affiche (ex:
  `/admin-next/section/projects`). Ils ne sont pas causés par la page migrée : ne pas chercher à les corriger dans
  la refonte.

## Validation yup : toujours un schéma, et un champ texte requis n'est pas juste `.required()`

- **Ne jamais se contenter du prop `isRequired` de `FormControl` seul** pour valider un formulaire React Hook
  Form, même à un seul champ. `FormControl` et `FieldInput` (`admin-next/shared/cap-collectif/form/src/components/`)
  appellent chacun `useController` séparément pour le même `name`/`control` — `FormControl` enregistre la règle
  `required`, `FieldInput` enregistre `minLength`/`maxLength`/`pattern`. Selon l'ordre de montage des effets,
  l'un peut écraser silencieusement les règles de l'autre, ce qui rend `isRequired` seul non fiable (rencontré
  sur `SourceCategoryModal.tsx` : un titre vide était accepté côté client et provoquait une erreur backend au
  lieu d'un message de validation). Toujours définir un schéma `yup` + `resolver: yupResolver(schema)` sur
  `useForm` — voir le skill `form-mutation`.
- **`.required()` seul n'exclut pas les chaînes composées uniquement d'espaces** (`"   "` passe `.required()`
  car ce n'est pas une chaîne vide). Pour qu'un champ texte considère une valeur "juste des espaces" comme
  vide, utiliser la méthode yup custom réutilisable `notBlank(message)` définie dans
  `admin-next/shared/utils/yupExtensions.ts` (enregistrée via `yup.addMethod(yup.string, 'notBlank', ...)`) à
  la place de `.required()` :
  ```typescript
  import * as yup from 'yup'
  import '@shared/utils/yupExtensions' // charge l'extension yup — sans cet import, .notBlank() n'existe pas au runtime

  const schema = yup.object().shape({
    title: yup.string().notBlank(intl.formatMessage({ id: 'global.required' })),
  })
  ```
  Ce cas (champ texte requis pouvant être rempli avec des espaces) se représente à chaque formulaire de
  création/édition avec un champ titre/nom — utiliser `notBlank` plutôt que de réécrire un `.test(...)` ad hoc
  à chaque fois. Si un nouveau besoin de validation générique apparaît (autre que "pas vide/blanc"), ajouter la
  méthode custom dans ce même fichier `yupExtensions.ts` plutôt que de la dupliquer dans chaque schéma.

## Suivi des migrations

Ce document ne doit **pas** contenir de section de suivi par page migrée (type "ProjectType : fait, voir
détails") — cette information est déjà dans l'historique git (commits, PR) et devient vite obsolète ici.
Seules les informations **génériques**, réutilisables pour n'importe quelle future migration, ont leur place
dans ce fichier.

Exception : l'inventaire des pages React legacy (section « Variante : page React legacy servie par Symfony »),
qui sert à répartir le travail restant. Il n'est fiable que s'il est mis à jour dans chaque PR qui fait avancer
une de ces pages, en suivant la consigne qui le précède.

## Mise à jour de ce fichier

Mettre à jour ce fichier avec tous les apprentissages faits lors des migrations effectuées qui pourront être utiles à d'autres migrations (consignes, common pitfalls, etc.)
