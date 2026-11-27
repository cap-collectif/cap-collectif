# Spécification — fournisseur OpenID local et CI

**Statut : brouillon à valider**

## Objectif

Les parcours OpenID de la plateforme doivent pouvoir être exécutés en local et
dans la CI sans requête vers un fournisseur d'identité externe.

Le fournisseur OpenID de test doit exposer un comportement réel compatible avec
le flux OAuth 2.0 / OpenID Connect utilisé par l'application : autorisation,
retour vers le callback de la plateforme, échange du code contre un jeton et
récupération du profil.

## Périmètre

Inclus :

- développement local ;
- environnement de test utilisé par Cypress et CircleCI ;
- configuration OpenID chargée par les fixtures de développement et de test ;
- le parcours Cypress de connexion OpenID et de suppression souple du compte.

Exclus :

- QA ;
- production ;
- changement des fournisseurs d'identité configurés sur les instances
  déployées ;
- modification fonctionnelle de la connexion OpenID pour les utilisateurs.

## Contraintes fonctionnelles

1. Un fournisseur OpenID entièrement local est disponible avec la stack de
   développement et avec la stack de tests CI.
2. Le fournisseur ne dépend d'aucun service, compte, secret ou réponse réseau
   externe.
3. Il contient un client OpenID de test et un utilisateur de test permanent,
   avec des identifiants connus des tests (`test` / `test`, sauf décision
   explicite contraire).
4. Le client accepte les callbacks de la plateforme pour les deux hôtes de
   test : `capco.dev` en local et `capco.test` en CI.
5. Le client accepte les redirections de fin de session OpenID vers la racine
   et vers le callback de changement d'utilisateur de ces deux hôtes de test.
6. La console de compte Keycloak accepte le client local comme referrer et le
   retour vers l'URL courante de ces deux hôtes de test.
7. Après une initialisation ou une restauration des données de test, la
   configuration `ssoOauth2` pointe vers ce fournisseur local. Elle reste
   désactivée par défaut hors scénario qui l'active explicitement.
8. Une modification de la configuration OpenID par un scénario de test est
   immédiatement visible par la requête de connexion suivante : aucun cache ne
   doit pouvoir conserver une configuration précédente.
9. Un test attend la disponibilité du fournisseur avant de commencer un flux
   OpenID. Il ne compense pas son indisponibilité par une attente fixe ou une
   hausse générale des timeouts.
10. Le scénario Cypress OpenID conserve une couverture de bout en bout : il
   redirige vers le fournisseur, s'y authentifie, revient sur l'application,
   crée ou retrouve l'identité locale attendue, puis vérifie la suppression
   souple du compte.
11. Le même scénario est rejouable au moins deux fois de suite, en local comme
   en CI, sans état résiduel du fournisseur ni de Redis, de MySQL ou du
   navigateur.
12. Les autres suites Cypress ne doivent pas acquérir une dépendance au
    fournisseur OpenID lorsqu'elles ne couvrent pas cette fonctionnalité.

## Critères d'acceptation

- L'exécution locale ciblée de `frontOffice/user/sso.cy.ts` passe sans accès
  réseau à un IdP externe.
- Le job CI qui couvre cette spec passe avec le fournisseur local ; ses sorties
  ne contiennent aucune URL d'IdP externe.
- Une indisponibilité des réseaux externes ne modifie pas le résultat de ce
  parcours OpenID.
- Un échec de démarrage du fournisseur de test est explicite et bloque le test
  avant l'exécution du scénario navigateur.
- Les déploiements QA et production conservent leurs manifests, leur topologie
  et leurs fournisseurs OpenID actuels.

## Décisions laissées à l'implémentation

- version exacte de l'image Keycloak ;
- topologie réseau et URL d'accès navigateur / backend ;
- découpage éventuel du job Cypress dédié ;
- mécanisme d'import et de remise à zéro du realm ;
- mécanisme précis d'invalidation du cache de configuration SSO.

Ces choix doivent respecter toutes les contraintes ci-dessus et être documentés
avec les commandes locales et CI nécessaires.
