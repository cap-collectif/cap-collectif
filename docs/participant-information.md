# Requested participant information

## Step configuration and participation

Step configuration separates requesting information from requiring it. Existing requirements stay mandatory by default. Authentication, contact verification and privacy consent remain mandatory when enabled. Consultation steps use the legacy participation form and keep their mandatory requirements and civil-status name fields.

Optional information does not count against participation completeness or open the flow by itself. A flow opened for mandatory information can include optional fields. Participation without an account retains the existing captcha and consent behavior.

An entirely optional screen uses "Informations facultatives". A mixed screen labels its optional fields. An optional date of birth starts empty. Submitting an empty optional value clears a previously saved value.

Usual first and last names are always optional. Each requires its corresponding civil-status name field, and existing steps do not enable these fields automatically. While a usual name field is visible, the corresponding labels are "Prénoms" and "Nom de famille". They read "Prénom" and "Nom" when the usual name field is hidden.

Usual names follow existing personal-data access controls and account anonymization. The account GDPR export and the participant, contribution, vote and user exports that include both civil-status name columns put the usual name columns immediately after them. The cells are empty when the usual names are absent. Profile and admin user-record editing, mediator entry and name search remain outside the scope of the feature.

## Storage and identity

Internal GraphQL exposes the configuration as `StepRequirementInput.optional` and `Requirement.optional`. The usual name types are `USAGE_FIRSTNAME` and `USAGE_LASTNAME`. Their values use the existing `usageFirstname` and `usageLastname` fields.

After a successful optional screen submission, the existing user or participant requirement records store the acknowledgement. `viewerHasAnswered` and the token-protected `participantHasAnswered` distinguish fields that were acknowledged or answered from fields that have yet to be presented. Opening or abandoning a screen does not acknowledge it.

An empty acknowledgement also records a skip on the account or participant. Standard fields use the information type across steps and projects, even if the original requirement is deleted. A checkbox uses its requirement ID as well. Editing its label preserves the skip history, and creating a checkbox starts a new history.

Reopening the flow respects matching skips. A requirement made mandatory later still needs an actual value or explicit checkbox selection. Concurrent submissions read and save acknowledgements under the contributor lock. Identity reconciliation combines skip histories for email confirmation, phone verification and login, including when no contributions transfer. The final merge and source participant deletion share the same transaction.

## FranceConnect

FranceConnect prefill uses the configured and authorized scopes. `given_name` is preserved as transmitted, `family_name` supplies the civil-status family name, `birthdate` supplies a valid date of birth, and `preferred_username` supplies the usual last name. Missing optional claims preserve saved values. FranceConnect provides no inferred usual first name.

Login and explicit account association record which claims were actually imported. Collected civil-status fields are locked in the participation flow and protected from self-service personal-data updates. Existing accounts gain this provenance on their next successful FranceConnect import. Enable birth date and usual last name in FranceConnect configuration only where authorized.

## Deployment

Apply the database migrations before using the new schema, rebuild the GraphQL definitions and both Relay frontends, then renew Symfony caches. The migration carries existing empty optional acknowledgements into the skip history.
