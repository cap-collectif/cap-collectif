# Rappels d’anonymisation : traitement asynchrone

## Contexte et objectif

La commande `capco:send_anonymize_users_reminder_email_command` prépare les rappels des utilisateurs et participants inactifs. Le cron de production la lance à 1 h avec un timeout de cinq minutes. Une autre commande, `capco:anonymize_users_automated`, anonymise les comptes à 2 h ; elle ne doit pas être confondue avec l’envoi des rappels.

L’objectif est de traiter une première campagne volumineuse sans bloquer le cron, puis d’assurer un suivi fiable du flux quotidien. Le traitement reste par instance cliente : le découpage par organisation et la centralisation de l’anonymisation ont été écartés pour ce chantier.

Le déploiement du nouveau flux sera progressif, piloté par feature flag par instance. Purpoz est proposé comme première instance pilote ; valider son activation, observer les résultats et le quota partagé avant de poursuivre sur les autres instances. Prévoir la désactivation du nouveau flux et la coexistence sûre avec le flux actuel, sans envoyer deux rappels pour un même cycle.

### Constats à vérifier sur l’environnement cible

- Dans la configuration Messenger observée localement, `MailSingleRecipientMessage` n’est routé vers aucun transport. Le handler appelle directement l’API Mailchimp Transactional pour un destinataire ; le `dispatch` est donc synchrone et le `DelayStamp` ne planifie pas l’envoi. Confirmer la configuration effective de production avant déploiement.
- La commande construit le HTML Twig avant le `dispatch`. Elle met ensuite à jour en bloc la date de rappel des utilisateurs. Pour les participants, elle attend actuellement le résultat immédiat du handler et conserve un identifiant Mailchimp quand l’envoi est en attente. Un simple ajout de routage asynchrone casserait cette logique.
- Le cron a un timeout de cinq minutes. Même après déport des appels réseau, mesurer le temps de sélection et de publication, et permettre une reprise si tous les messages ne peuvent pas être planifiés en une exécution.
- Le 30 novembre 2026, une copie locale Purpoz comptait environ 102 947 utilisateurs et 18 404 participants candidats au rappel avec un seuil indicatif de 365 jours. Ces chiffres sont un instantané, pas un objectif permanent. La copie ne disposait pas de la colonne `participant.anonymization_reminder_message_id` : le décompte participants supposait cette colonne à `NULL`.
- Le 1er décembre 2026, un nouveau comptage de cette base locale avec un seuil de 365 jours donnait 102 957 utilisateurs et environ 18 449 participants, soit 121 406 candidats. Le chiffre participants suppose toujours la colonne absente à `NULL` ; il ne garantit pas autant d’envois effectifs.
- Le même compte Mailchimp est partagé entre tous les clients et d’autres usages. Le 30 novembre 2026, l’API indiquait un quota de 27 740 e-mails par heure et un backlog de zéro. Ces valeurs changent et ne doivent pas être codées en dur. Le seuil actuel de 10 000 par heure dans la commande est une valeur applicative, pas une limite universelle Mailchimp.

## 1. Queue dédiée

Créer un transport et une queue Messenger dédiés aux rappels, avec routage explicite et workers configurés pour les environnements local et distant. L’isolation doit empêcher une campagne volumineuse de monopoliser la queue applicative courante ; le nombre de workers et les paramètres de reprise doivent être configurables.

Vérifier la création des ressources RabbitMQ, leur consommation effective, le redémarrage des workers, la gestion des messages en échec et le déploiement sur toutes les instances concernées. Une queue dédiée isole la charge ; elle ne garantit pas à elle seule le respect du quota partagé.

## 2. Préparation, envoi et suivi dans les workers

Le cron doit planifier le travail sans attendre Mailchimp. Déplacer la préparation personnalisée et les appels externes dans le traitement asynchrone. Définir un message dédié et une représentation persistante du rappel, avec au minimum les états à traiter, en cours, en attente chez Mailchimp, envoyé et échec. Préciser ce que signifie chaque état : acceptation par l’API, envoi par Mailchimp et délivrance au destinataire sont des événements différents.

### Envoi groupé

Les workers regroupent les rappels compatibles par instance, langue et modèle, puis appellent l’API Mailchimp Transactional de façon synchrone pour chaque lot : un worker attend la réponse HTTP, enregistre le résultat de chaque destinataire et passe au lot suivant. Le cron et les workers restent découplés par Messenger. Plusieurs workers peuvent traiter des lots en parallèle ; leur nombre et le débit doivent être configurables en tenant compte du quota partagé.

Le nombre maximal de destinataires par lot est configurable par une variable d’environnement et vaut **100 par défaut**. Valider cette valeur sur un environnement de test ; ce n’est pas une limite Mailchimp. L’API ne fixe pas de nombre maximal de destinataires, mais le JSON complet doit rester inférieur à 10 Mo ; imposer une marge et tester les requêtes volumineuses. Pour plus de 10 destinataires, Mailchimp traite le lot en arrière-plan et renvoie initialement `queued` pour chaque destinataire. Un appel groupé réduit les appels HTTP, pas le nombre d’e-mails décomptés du quota. Sources : [envoi à plusieurs destinataires](https://mailchimp.com/developer/transactional/docs/outbound-email/#multiple-recipients), [API d’envoi](https://mailchimp.com/developer/transactional/api/messages/send/).

Conserver Twig côté application pour produire le HTML commun ; fournir à Mailchimp les variables individuelles (`merge_vars`), notamment les liens de conservation. S’assurer que chaque destinataire ne voit que son adresse et reçoit son propre lien. Les contenus propres aux personnes doivent être échappés correctement ; regrouper les variantes compatibles sans supposer que tous les modèles Twig produisent le même HTML. Le SDK `mailchimp/transactional` actuellement verrouillé expose déjà `messages.send` ; sa mise à jour n’est pas un prérequis aux envois groupés.

### Suivi individuel et webhook

Prévoir une table de suivi persistante, avec une ligne par destinataire et cycle de rappel, reliant le rappel à son utilisateur ou participant et à l’identifiant Mailchimp. Elle porte l’état et les informations nécessaires aux tentatives, à la reprise et au contrôle de concurrence. Éviter d’y copier l’adresse ou le token si le worker peut les recharger ; définir leur conservation et les contraintes de confidentialité.

Enregistrer individuellement les résultats de l’appel, puis recevoir les événements d’envoi et d’échec via un webhook Mailchimp authentifié. Un webhook peut réunir jusqu’à 1 000 événements, regroupés indépendamment de nos lots d’envoi et transmis environ une fois par minute. Traiter chaque événement selon son identifiant de message, de manière idempotente et robuste aux doublons et à l’arrivée dans le désordre. Authentifier la requête ; enregistrer durablement les événements utiles avant de répondre HTTP 200, puis les traiter en arrière-plan. Ne pas journaliser leur contenu brut, les adresses ou les liens personnels. Voir la [documentation des webhooks](https://mailchimp.com/developer/transactional/docs/webhooks/).

Réconcilier périodiquement les rappels restés `queued` à partir de leur identifiant Mailchimp, notamment si un webhook manque, est retardé ou désactivé. Distinguer le traitement d’un événement du message et l’identifiant du message lui-même : plusieurs événements peuvent concerner le même message. Comme le compte Mailchimp est partagé, déterminer comment router de façon sûre les événements vers la bonne instance et filtrer les autres usages ; ne pas supposer que les instances partagent stockage ou infrastructure.

### Réessais individuels

En cas d’erreur temporaire confirmée et lorsque Mailchimp ne traite plus le message précédent, reprogrammer uniquement le rappel concerné avec un délai croissant et un nombre maximal de tentatives ; il peut rejoindre un nouveau lot. Une adresse invalide, un rejet permanent ou une désinscription ne doit pas être rejoué automatiquement. Un message `queued` ou temporairement différé reste sous traitement Mailchimp : ne pas le renvoyer en parallèle. Les autres rappels du lot poursuivent leur propre cycle.

Si l’appel expire ou que sa réponse est perdue après une acceptation possible, conserver un état incertain et tenter une réconciliation avant tout renvoi ; les identifiants Mailchimp peuvent alors ne pas être disponibles. Préciser la procédure de résolution et le risque résiduel de doublon. Définir aussi la règle métier applicable à un rebond après `sent`, notamment son effet sur la purge et le délai de réaction. Pour les participants, préserver la protection contre une anonymisation prématurée tant que l’envoi requis n’est pas confirmé.

Le statut et la date retenus pour la purge doivent refléter le comportement métier décidé, et non le seul dépôt en queue. Préserver le délai de rappel avant anonymisation et revalider l’éligibilité si le compte est redevenu actif entre la sélection et l’envoi. Couvrir utilisateurs et participants : leurs règles actuelles diffèrent. Examiner aussi les personnes sans adresse utilisable et les rappels déjà en attente chez Mailchimp.

Concevoir explicitement la reprise après interruption du cron ou d’un worker, les retries et la concurrence. Empêcher les doublons de planification et limiter les doubles envois ; documenter le cas incertain où Mailchimp accepte un message mais où le worker s’interrompt avant d’enregistrer la réponse. Ne pas promettre une garantie exactement une fois sans mécanisme fiable de déduplication côté fournisseur. Étudier un outbox ou un mécanisme équivalent pour éviter qu’une écriture en base et une publication RabbitMQ divergent.

Minimiser les données personnelles et les secrets dans les messages, logs et événements. Si les workers sont isolés par instance, déterminer quelles données doivent être rechargées au traitement et quelle durée de conservation est nécessaire. Ne pas enregistrer de token ni d’adresse e-mail dans Kibana.

## 3. Commande de statistiques

Créer une commande opérationnelle en lecture seule qui expose, pour l’instance et les périodes choisies, les volumes par état, les réussites et échecs, les rappels en attente et l’âge du plus ancien. Afficher séparément, si l’accès au compte le permet, le quota et le backlog Mailchimp globaux : ils couvrent tous les clients et ne doivent pas être présentés comme propres à l’instance.

Documenter les définitions et le fuseau horaire. Une date historique `anonymization_reminder_email_sent_at` ne prouve pas nécessairement une livraison effective : prévoir une reprise des données existantes qui ne transforme pas une incertitude en confirmation. Éviter d’afficher des adresses, tokens ou autres données personnelles.

## 4. Tableau de bord Kibana

Produire des événements ou métriques structurés permettant un suivi régulièrement actualisé : volumes par état, débit et erreurs dans le temps, âge du plus ancien message et délai entre planification et envoi. Ajouter si possible le quota et le backlog globaux Mailchimp, avec une ventilation par client pour les seules métriques qui le permettent.

La base applicative est la référence des états ; Kibana sert à l’observation et à l’historique. Aucun mécanisme de collecte Kibana/Filebeat n’a été identifié dans ce dépôt : vérifier l’infrastructure de logs existante, la latence et les conventions avant de choisir l’intégration. Ne pas supposer que l’Elasticsearch de recherche applicative est une plateforme d’observabilité.

## 5. Quota Mailchimp partagé — piste ultérieure

Ce chantier est une piste à envisager ultérieurement, pas un prérequis aux quatre premiers points. En attendant, tenir compte du quota partagé lors de la configuration et de la supervision des envois.

Un éventuel contrôle de débit devrait être **global entre instances** : un compteur ou une limite locale par client ne suffit pas lorsque plusieurs crons tournent en parallèle. Prévoir une capacité configurable et une marge pour les autres e-mails du compte, notamment les messages sensibles au temps. Identifier tous les producteurs concernés : un limiteur appliqué aux seuls rappels ne maîtrise pas les envois effectués par d’autres circuits.

Vérifier le quota effectif, les limites applicables aux sous-comptes éventuels, l’état du backlog et la manière d’ajuster le débit. Mailchimp peut placer les messages dépassant le quota en attente ; les envois groupés réduisent les appels HTTP sans supprimer le quota d’e-mails. Leur validation exige des liens personnalisés, la confidentialité des destinataires et un suivi individuel corrects.

Le choix du mécanisme partagé (service de coordination, stockage partagé ou infrastructure existante) reste à concevoir selon l’architecture réellement déployée. Ne pas supposer que les Redis ou RabbitMQ des différentes instances sont partagés.

## Validation attendue

- Tests de sélection et de cycle de vie pour utilisateurs et participants, y compris reprise après échec, concurrence, activité entre sélection et traitement, et cas Mailchimp `sent`, `queued` et échec. Tester la compatibilité avec la purge et le délai métier.
- Tester des lots mixtes, les liens et contenus individualisés, la confidentialité, le seuil de taille JSON, les événements webhook groupés, dupliqués, désordonnés ou manquants et la réconciliation. Couvrir les erreurs temporaires, permanentes et les réponses perdues sans rejouer aveuglément le lot.
- Mesurer pour plusieurs tailles de lots le nombre d’appels, leur latence, le temps de préparation et le débit réel, puis choisir la configuration du pilote Purpoz. Vérifier l’activation et le retour arrière du feature flag sans doublon avec l’ancien flux.
- Vérifier sur des services de test la publication vers le transport dédié, la consommation, les retries et le comportement après interruption ; ne jamais envoyer de vrais rappels aux adresses d’une copie de production.
- Mesurer le temps de planification sur une volumétrie représentative et vérifier la reprise après le timeout du cron. Si un contrôle global du quota est mis en place ultérieurement, le vérifier avec plusieurs instances simulées.
- Préparer les migrations et leur déploiement avant le changement de code, ainsi que la cohabitation avec les rappels existants. Contrôler les plans SQL et les index nécessaires aux nouvelles sélections.
- Documenter les commandes, la configuration, les workers et la supervision ; consulter les ADR et guides de tests applicables avant implémentation.

## Points d’entrée

- `src/Capco/AppBundle/Command/SendAnonymizeUsersReminderEmailCommand.php`
- `src/Capco/AppBundle/Command/AnonymizeUsersAutomatedCommand.php`
- `src/Capco/AppBundle/Repository/ParticipantRepository.php` et `src/Capco/UserBundle/Repository/UserRepository.php`
- `src/Capco/AppBundle/MessageHandler/MailSingleRecipientMessageHandler.php` et `src/Capco/AppBundle/Service/MailChimpClient.php`
- `config/packages/messenger.yaml`, `infrastructure/services/remote/cron/crontab` et les configurations Supervisor locales et distantes
- [Quota et backlog Mailchimp Transactional](https://mailchimp.com/developer/transactional/docs/outbound-email/) ; [informations du compte](https://mailchimp.com/developer/transactional/api/users/info)
