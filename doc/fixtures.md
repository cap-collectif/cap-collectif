# Fixtures

[Retour au README](../README.md)

Les commandes de la plateforme utilisent DoctrineFixturesBundle. Les données PHP
sont réparties en quatre groupes dans le dossier [fixtures](../fixtures).

| Groupe | Utilisation |
| --- | --- |
| Dev | Développement et tests, notamment les identifiants utilisés par Cypress et Jest |
| Prod | Initialisation des nouvelles plateformes, avec les paramètres de l’instance |
| Qa | Complément chargé après Dev avec l’option --append |
| Benchmark | Jeu de données volumineux pour les mesures de performance |

Utiliser les commandes habituelles de [l’installation locale](installation-locale.md)
pour reconstruire une base de développement ou de test. La commande Doctrine
purge les données par défaut. Sans groupe explicite, elle choisit le groupe de
l’environnement Symfony, avec Dev pour les tests. Charger un seul groupe à la fois.

## Ajouter une fixture

Chaque dossier contient un index PHP qui charge les définitions dans l’ordre.
Enregistrer tout nouveau fichier dans cet index. Un fichier absent de l’index
reste inactif. Les médias sources restent dans le dossier [files](../fixtures/files).

La clé de chaque définition est unique dans le groupe. Elle permet de retrouver
un objet par son nom, y compris si sa définition se trouve plus loin dans l’index.
Les identifiants persistés sont renseignés séparément avec les setters.

Voir par exemple [le projet de démonstration](../fixtures/Prod/Project.php),
[son auteur](../fixtures/Prod/ProjectAuthor.php) et
[les langues](../fixtures/Prod/Locale.php). Pour créer une série, utiliser une
boucle PHP comme dans [les votes](../fixtures/Dev/OpinionVote.php).

Chaque fonction crée une entité et la transmet avec `yield` pour que Doctrine
l’enregistre sous son nom avec `addReference()`. Après ce `yield`, appeler les
setters et les méthodes métier de l’entité. Utiliser
`$fixtures->getReference(name: 'user1', class: User::class)` pour retrouver
une entité, même si les deux objets se référencent mutuellement. Les paramètres
Symfony et Faker sont accessibles via `$fixtures->parameters` et `$fixtures->faker`.

Les [comptes de développement](../fixtures/Dev/Accounts.php) sont partagés
entre les fixtures des utilisateurs et le bandeau de connexion rapide.

## Fonctionnement interne

Les commandes Capco indiquent le groupe à charger. Pour un appel direct à
`doctrine:fixtures:load`, [FixtureGroupSelection](../src/Capco/AppBundle/DataFixtures/ORM/FixtureGroupSelection.php)
définit le groupe par défaut et refuse plusieurs options `--group`. Sans ce
réglage, Doctrine chargerait tous les groupes ensemble.

[PlatformFixtures](../src/Capco/AppBundle/DataFixtures/ORM/PlatformFixtures.php)
construit les objets en mémoire dans `build()`, puis `load()` les enregistre en base.

```mermaid
flowchart TD
    A["Lire l’index du groupe"] --> B["Conserver les générateurs dans $pending"]
    B --> C["Première passe · créer et enregistrer les objets avec addReference()"]
    C --> D["Deuxième passe · terminer les setters avec getReference()"]
    D --> E["Inverser l’ordre d’enregistrement des références"]
    E --> F["Configurer les générateurs d’identifiants"]
    F --> G["Préparer les médias et appeler persist()"]
    G --> H["Exécuter flush()"]
    H --> I["Restaurer les générateurs et finaliser les médias"]
```

### Pourquoi deux `yield` ?

Dans [l’index de production](../fixtures/Prod/fixtures.php), `ProjectAuthor.php`
précède `Project.php` et `User.php`. L’auteur `pa1` peut pourtant utiliser
`p1` et `user1`, comme dans cet extrait de [ProjectAuthor.php](../fixtures/Prod/ProjectAuthor.php).

```php
yield 'pa1' => static function (PlatformFixtures $fixtures): Generator {
    $projectAuthor = new ProjectAuthor();

    yield $projectAuthor;
    $projectAuthor->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
    $projectAuthor->setProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
};
```

1. **Le fichier fournit une fonction** avec `yield 'pa1' => …`. En appelant
   cette fonction, `build()` obtient un générateur PHP et le range dans
   `$pending['pa1']`. PHP attend avant d’exécuter le corps de la fonction.
2. **La fonction fournit l’objet** avec `yield $projectAuthor`. L’appel à
   `current()` dans `register()` crée l’instance et s’arrête à ce deuxième
   `yield`. Doctrine peut déjà retrouver l’objet sous le nom `pa1`.
3. **La fonction reprend** quand `getReference()` appelle `next()`. Les deux
   setters s’exécutent sur cette même instance. Si `user1` ou `p1` attend
   encore dans `$pending`, sa propre initialisation se poursuit à la demande.

Une fonction de création doit donc céder son objet **une seule fois**.
Un constructeur peut demander une référence dès la première passe. Pour une
relation circulaire, placer les deux liens après le `yield` pour que chaque
instance soit disponible quand l’autre la demande.

### Pourquoi retirer une entrée de `$pending` avant `next()` ?

En Dev, [la réponse officielle](../fixtures/Dev/OfficialResponse.php)
`officialResponse22` référence [son auteur](../fixtures/Dev/OfficialResponseAuthor.php)
`officialResponseAuthor7`, qui référence à son tour la réponse.

Si la réponse commence à exécuter ses setters, `getReference()` la retire
d’abord de `$pending`. Quand l’auteur redemande la réponse, Doctrine renvoie
donc l’instance déjà enregistrée. Inverser `unset()` et `next()` tenterait de
relancer un générateur en cours d’exécution, ce que PHP interdit.

On peut alors relier les deux objets. En revanche, un setter qui lit une
propriété de l’autre objet doit tenir compte du fait que son initialisation
peut encore être en cours.

### Identifiants et ordre de persistance

Doctrine choisit une stratégie d’identification par classe. Dans
[ValueResponse.php](../fixtures/Dev/ValueResponse.php), `responseTagCloud1`
impose son identifiant avec `setId()`, tandis que `response1` laisse Doctrine
générer un UUID. [FixtureIdGenerator](../src/Capco/AppBundle/DataFixtures/ORM/FixtureIdGenerator.php)
conserve la valeur fournie ou délègue au générateur d’origine.

Un premier `persist()` peut entraîner celui d’une entité liée par cascade.
`load()` prépare donc les générateurs de toutes les classes concernées avant
ce premier appel. Le bloc `finally` restaure la configuration de Doctrine,
même si l’écriture échoue.

Pour conserver l’ordre de persistance historique d’Alice, `build()` inverse
l’ordre dans lequel Doctrine a enregistré les références du groupe. Déplacer
une définition peut modifier les identifiants automatiques, les suffixes des
slugs ou la séquence des valeurs Faker. Vérifier ces effets avant toute mise
à jour des snapshots.

## Vérification

Depuis la racine du dépôt, lancer les tests dédiés aux fixtures et au bandeau
de connexion avec la commande suivante.

    docker exec -w /var/www capco_application_1 bin/phpunit --filter 'PlatformFixturesTest|FixtureGroupSelectionTest|FixtureIdGeneratorTest|DevUsersRuntimeTest'

Les tests construisent les groupes Dev, Qa et Benchmark en mémoire.
Pour vérifier les données initiales de Prod, charger chaque version avec
`capco:load-prod-data --force --env=prod` sur une base vide et isolée,
avec les mêmes paramètres et sans dépendances de développement. Comparer
les lignes, les relations et le contenu des médias en tenant compte des
identifiants, dates et autres valeurs générées à chaque chargement.

Pour les tests d’API, suivre le [guide des snapshots](../docs/tests/jest/api-graphql.md).
