<a id="command"></a> 🇫🇷 Les Commandes
=========

[⬅️](../README.md) Retour

### Sommaire
1. [Outils](#outils)
2. [Import](#import)
3. [Export](#export)
4. [Génération d'emails](#emails)
5. [Autres](#autres)



On a plus de 70 commandes différentes. Je ne vais détailler que les plus importantes

<a div="outils"></a> Outils
---

Activer / désactiver des features

      capco:toggle:disable                        
      capco:toggle:enable  # en dev, l'option --all permet d'activer toutes les features                    
      capco:toggle:list  

Indexation Elasticsearch

      capco:es:clean                              
      capco:es:create                             
      capco:es:create-analytics-test-index        
      capco:es:mapping                            
      capco:es:migrate                            
      capco:es:populate
      capco:es:populate-project <project-id>

`capco:es:populate-project` synchronise un projet par son identifiant en base dans
l'index actif. Il traite par lots les documents rattachés au projet ou à ses
étapes, y compris les choix des questionnaires d'évaluation et d'analyse et les
quartiers configurés dans les formulaires de dépôt. Il vérifie aussi les
documents encore associés au projet dans l'index et les actualise ou les
supprime d'après leur état en base. Il recalcule ensuite les compteurs du projet
et des contributeurs actuels ou précédemment comptabilisés. Les informations des
étapes sont incluses dans les documents qui les référencent. Le flag `indexation`
doit être actif.

```bash
capcocli exec <instance> 'php -d memory_limit=-1 bin/console capco:es:populate-project <uuid-du-projet>'
```

Lorsqu'une soumission de questionnaire a quitté le projet, la commande retrouve
ses réponses à partir de la soumission encore associée au projet dans l'index.
Si l'ancien lien d'un document détaché a déjà disparu de l'index, utiliser la
synchronisation par identifiant si l'identifiant est connu, ou reconstruire
l'index.

La commande `capco:es:populate [type] [offset]` accepte aussi `--id=<identifiant>`
pour synchroniser un seul document à partir de son ID ou UUID en base, ou de son Global ID
GraphQL. Le format est détecté automatiquement, sans option supplémentaire.
Le type encodé dans un Global ID doit désigner l'objet demandé, y compris son
sous-type (`ValueResponse` ou `MediaResponse`, par exemple). En cas d'incohérence,
la commande échoue sans modifier l'index.
Le type est obligatoire avec `--id`, qui ne peut pas être combiné à un offset non nul.
Si l'objet est absent de la base ou n'est plus indexable, son document Elasticsearch
est supprimé. Un document déjà absent ne provoque pas d'erreur. Le type d'un Global ID
est vérifié même si l'entité a disparu ; si elle existe, son sous-type est également vérifié.
Les autres documents restent inchangés.

La correspondance entre types Elasticsearch et classes Doctrine est conservée dans
le cache système Symfony et préparée pendant le warmup, sans connexion à Elasticsearch.
Après l'ajout d'une entité indexable ou la modification de son type, reconstruire
ce cache avec `bin/console cache:clear` (avec warmup) ou `bin/console cache:warmup`,
dans le conteneur applicatif et l'environnement concerné.

```bash
# Toutes les propositions
docker exec -w /var/www capco_application_1 bin/console capco:es:populate proposal

# Synchroniser une proposition (ou supprimer son document si elle a disparu), avec rafraîchissement immédiat
docker exec -w /var/www capco_application_1 bin/console capco:es:populate proposal --id=<uuid>

# Le même argument accepte un Global ID GraphQL (exemple : Proposal:proposal1)
docker exec -w /var/www capco_application_1 bin/console capco:es:populate proposal --id=UHJvcG9zYWw6cHJvcG9zYWwx

# Sur une instance distante
capcocli exec <instance> 'php -d memory_limit=-1 bin/console capco:es:populate proposal --id=<uuid>'
```

Importer les fixtures de production ou benchmark. Pour définir le mot de passe
du super-administrateur initial, fournir `SYMFONY_INSTANCE_DEFAULT_ADMIN_PASSWORD`
avec une valeur unique et secrète. Sans cette variable ou si elle est vide, le
compte créé ne peut pas se connecter par mot de passe.

      capco:load-benchmark-data                   
      capco:load-prod-data

Réinitialiser l'instance

      capco:reinit
      capco:reset-feature-flags                   
      capco:reset:default-locale                  
      capco:reset:translate-parameters      

Trouver des doublons d'utilisateurs

      capco:find:duplicate-sso                    


<a div="import"></a> Import
---
l'import utilisateur classique

      capco:import:users
Il prend un csv avec username, email et password(facultatif)

      capco:import:idf-users

⬆ Le même import, avec les colonnes openid_id en plus et  

      capco:import-proposals:generate-header-csv
      capco:import:consultation-from-csv
      capco:import:idf-proposals-from-csv         
      capco:import:proposals-from-csv             
      capco:import:structure-from-csv

<a div="export"></a>Export
---

Pour les prochaines commandes d'export merci de ne pas utiliser graphQL, mais bien exporter en SQL pur, c'est plus rapide. Comme dans `capco:export:users`

      capco:export:analysis                       
      capco:export:consultation                   
      capco:export:debate                         
      capco:export:events                         
      capco:export:events:participants         
      capco:export:user                           
      capco:export:users   
      capco:export:legacyUsers  # la version legacy passe par graphql
      capco:export:projects-contributors          
      capco:export:collect-selection:contributions
      capco:export:questionnaire:contributions
      capco:export:step-contributors
      capco:export:applogs

`capco:export:events:participants --eventId=<id>` génère uniquement le CSV des
inscrits à l'évènement indiqué. Sans cette option, la commande conserve l'export
de tous les évènements éligibles avec inscriptions activées.


<a div="emails"></a>Génération d'emails - Obsolète ?
---  
      capco:make:message                          
      capco:make:notifier                         
      capco:make:processor 

<a div="magiclinks"></a> Génération de Magic Links
---  
Cette commande permet de créer des comptes à partir d'une liste d'emails.
Elle prend en paramètre un nom de fichier csv contenant une liste au même format que `var/magiclinks/template.csv`.
Le fichier utilisé doit être placé dans le dossier `var/magiclinks` et permettra la création d'un fichier csv suffixé de _complete qui contiendra la liste des tous les comptes non admin existants et nouvellement créés ainsi que leur lien de connexion.
Si des comptes ne peuvent pas être gérés (souvent des comptes softdeleted) ils seront placés dans un fichier .txt suffixé de _errors.

      capco:generate:magiclinks <file>

Les liens ainsi fournis ont une validitée déterminée par la variable d'environnement SYMFONY_MAGICLINKS_DURATION_IN_MINUTES.

<a div="autres"></a>Autres
---
 
      capco:fix:malformed-responses               
      capco:fix:opinion-types                     
      capco:follower-notifier                     
      capco:generate:map-token                    
      capco:migrate:eventAddress-to-jsonAddress   
      capco:migrate:theme-to-categories           
      capco:process_proposals                     
      capco:publisher                             
      capco:remind-user-account-confirmation      
      capco:remind-user-account-confirmation-before-step-close
      capco:send-emailing-campaign                
      capco:sms-credit-consumption-alert          
      capco:user:unsubscribe                      
      capco:api:create-token                      
      capco:check:user-invite-status              
      capco:compute:diff                          
      capco:compute:users-counters                
      capco:create-users-account-from-csv         
      capco:debate:invite
