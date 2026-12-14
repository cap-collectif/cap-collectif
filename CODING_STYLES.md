# Style de code PHP

Applique ces conventions au code PHP que tu écris ou modifies. En revue, vérifie-les sur le code modifié. Pour le formatage et l’analyse statique, utilise la configuration du dépôt. [PHP-CS-Fixer](.php-cs-fixer.dist.php) · [PHPStan](phpstan.neon)

La CI contrôle les arguments nommés et l’usage de `foreach` pendant l’analyse PHPStan habituelle. Les règles sont définies dans [phpstan-style.neon](phpstan-style.neon). Lance la même vérification depuis la racine du dépôt.

```bash
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/phpstan analyse -c phpstan.neon
```

Le [fichier de référence](phpstan-style-baseline.neon) recense les écarts présents lors de l’activation. Retire les occurrences correspondantes à mesure que tu les corriges.

## Conditions et flux

### Sortir tôt

Utilise un retour anticipé quand un cas ne demande aucun traitement.

```php
function sendReminder(Event $event): void
{
    if (!$event->hasRegistrations()) {
        return;
    }

    $event->sendReminderToRegistrants();
}
```

### Traiter les erreurs avant le parcours nominal

Place les erreurs de validation avant le calcul ou l’action attendus. Conserve l’ordre des validations lorsque les appelants dépendent de la première erreur retournée.

```php
function pageOffset(int $page, int $pageSize): int
{
    if ($page < 1) {
        throw new InvalidExportPage(message: 'Page must be at least 1.');
    }

    return ($page - 1) * $pageSize;
}
```

### Limiter les ternaires à un niveau

Réserve le ternaire à deux valeurs simples. Donne une branche explicite aux autres cas.

```php
function exportStatus(bool $isArchived, bool $isReady): string
{
    if ($isArchived) {
        return 'archived';
    }

    return $isReady ? 'ready' : 'pending';
}
```

### Utiliser `match`

Utilise `match` pour associer une valeur à un résultat parmi plusieurs branches. Lors d’une migration depuis `switch`, vérifie les comparaisons strictes, le traitement des valeurs inconnues et les éventuels enchaînements entre branches.

```php
function exportMimeType(string $format): string
{
    return match ($format) {
        'csv' => 'text/csv',
        'json' => 'application/json',
        default => throw new UnsupportedExportFormat(message: 'Unsupported export format.'),
    };
}
```

### Nommer les conditions métier

Donne un nom qui exprime la règle métier à une condition composée.

```php
$hasReminderSinceLastActivity = null !== $reminderSentAt && $reminderSentAt >= $lastActivityAt;

if ($hasReminderSinceLastActivity) {
    return;
}
```

### Fournir une valeur de repli avec `??`

Utilise `??` quand le repli s’applique à `null`. L’expression conserve les valeurs comme une chaîne vide ou zéro.

```php
function resolveLocale(?string $requestedLocale, string $defaultLocale): string
{
    return $requestedLocale ?? $defaultLocale;
}
```

## Méthodes et contrats

### Nommer les arguments à l’appel

Utilise des arguments nommés dans les fonctions, les méthodes et les constructeurs. Vérifie les noms dans la signature appelée et tiens compte des appels existants si tu renommes un paramètre. Le contrôle automatique s’applique quand PHPStan peut identifier les noms des paramètres fournis et que la signature accepte les arguments nommés. Les arguments dépliés avec `...` et les valeurs positionnelles d’un paramètre variadique suivent la signature d’origine.

Utilise des arguments positionnels pour `ObjectManager::persist`, `remove`, `detach`, `refresh`, `contains` et `getRepository`, ainsi que pour `Collection::add` : les implémentations Doctrine ne conservent pas toujours les noms de paramètres de leurs interfaces.

```php
$exporter->export(project: $project, includeHeader: true, includeDrafts: false);
```

### Extraire les règles métier et séparer les responsabilités

Extrais une méthode quand un bloc porte une règle métier qu’on peut nommer. Sépare les opérations qui ont des responsabilités distinctes. Dans cet exemple, une méthode décide si le rappel doit être envoyé et le service d’envoi exécute l’action.

```php
public function sendRegistrationReminder(Event $event): void
{
    if (!$this->shouldSendRegistrationReminder(event: $event)) {
        return;
    }

    $this->reminders->sendToRegistrants(event: $event);
}

private function shouldSendRegistrationReminder(Event $event): bool
{
    return $event->hasRegistrations() && !$event->isCancelled();
}
```

### Retourner un DTO pour un résultat structuré

Utilise un DTO typé pour un résultat métier qui regroupe plusieurs champs nommés.

```php
final class ExportSummary
{
    public function __construct(
        public readonly int $exported,
        public readonly int $skipped,
    ) {}
}

function exportSummary(int $exported, int $skipped): ExportSummary
{
    return new ExportSummary(exported: $exported, skipped: $skipped);
}
```

### Donner un nom à chaque variante d’une action

Expose deux méthodes aux noms explicites pour les deux variantes d’une action.

```php
$csvWithHeader = $exporter->exportWithHeader(rows: $rows);
$csvWithoutHeader = $exporter->exportWithoutHeader(rows: $rows);
```

### Utiliser un setter pour écrire une propriété

Nomme le setter d’après la propriété qu’il renseigne. Utilise le même setter pour effacer une valeur nullable.

```php
$export->setArchivedAt(archivedAt: $now);
$export->setArchivedAt(archivedAt: null);
```

### Lever une exception de validation dédiée

Donne à l’exception un type dédié qui indique la règle de validation enfreinte. L’appelant peut ainsi intercepter cette erreur précisément.

```php
final class InvalidExportPageSize extends \InvalidArgumentException {}

if ($pageSize < 1) {
    throw new InvalidExportPageSize(message: 'Page size must be at least 1.');
}
```

## Collections, types et dépendances

### Transformer une liste avec `foreach`

Utilise `foreach` pour transformer les éléments d’un tableau. Quand tu remplaces un `array_map` sur un seul tableau associatif, conserve ses clés dans la boucle. Utilise `array_filter` quand le traitement consiste à sélectionner des éléments et que le prédicat se lit directement. `array_filter` conserve les clés. Réindexe avec `array_values` si le résultat doit être une `list`.

```php
$proposalIds = [];

foreach ($proposals as $proposal) {
    $proposalIds[] = $proposal->getId();
}
```

Le filtre ci-dessous sélectionne les propositions publiées en conservant leurs identifiants comme clés.

```php
$publishedProposalsById = array_filter(
    array: $proposalsById,
    callback: static fn (Proposal $proposal): bool => $proposal->isPublished(),
);
```

### Promouvoir les propriétés du constructeur

Utilise la promotion de propriété pour une dépendance stockée telle quelle depuis le constructeur.

```php
final class EventExporter
{
    public function __construct(private readonly EventRepository $events) {}
}
```

### Déclarer les dépendances stables en `readonly`

Utilise `readonly` pour les dépendances qui gardent la même référence après initialisation.

```php
public function __construct(
    private readonly EventRepository $events,
    private readonly ExportWriter $writer,
) {}
```

### Représenter un ensemble fermé par une enum

Utilise une enum pour un ensemble fermé de valeurs métier. Utilise une enum adossée quand les valeurs ont une représentation scalaire, comme un format stocké ou transmis sous forme de chaîne.

```php
enum ExportFormat: string
{
    case Csv = 'csv';
    case Json = 'json';
}

function exportExtension(ExportFormat $format): string
{
    return '.' . $format->value;
}
```

### Nommer les seuils métier

Place un seuil métier fixe dans une constante privée dont le nom indique ce qu’il contrôle.

```php
private const ASYNC_EXPORT_MIN_ROWS = 1000;

private function shouldQueueExport(int $rowCount): bool
{
    return $rowCount >= self::ASYNC_EXPORT_MIN_ROWS;
}
```

## Expressions

### Enchaîner les transformations

Enchaîne les appels qui contribuent au même résultat. Ici, `$now` est un `DateTimeImmutable` et les trois opérations calculent le prochain minuit local.

```php
$nextLocalMidnight = $now
    ->setTimezone(timezone: $timezone)
    ->setTime(hour: 0, minute: 0)
    ->add(interval: new \DateInterval(duration: 'P1D'))
;
```

### Interpoler les variables dans les chaînes simples

Utilise l’interpolation quand une chaîne combine du texte fixe et une variable.

```php
$filename = "project-{$projectId}.csv";
```
