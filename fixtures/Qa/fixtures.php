<?php

declare(strict_types=1);

return (static function (): Generator {
    yield from require __DIR__ . '/ProposalStepPaperVoteCounter.php';
    yield from require __DIR__ . '/ProposalCollectVote.php';
    yield from require __DIR__ . '/Selection.php';
    yield from require __DIR__ . '/Proposal.php';
    yield from require __DIR__ . '/ProposalForm.php';
    yield from require __DIR__ . '/ProposalFormNotificationConfiguration.php';
    yield from require __DIR__ . '/ProjectAbstractStep.php';
    yield from require __DIR__ . '/Status.php';
    yield from require __DIR__ . '/SelectionStep.php';
    yield from require __DIR__ . '/CollectStep.php';
    yield from require __DIR__ . '/Project.php';
    yield from require __DIR__ . '/UserTypeTranslation.php';
    yield from require __DIR__ . '/UserType.php';
    yield from require __DIR__ . '/UserInvite.php';
    yield from require __DIR__ . '/User.php';
    yield from require __DIR__ . '/OrganizationTranslation.php';
    yield from require __DIR__ . '/OrganizationMember.php';
    yield from require __DIR__ . '/Organization.php';
    yield from require __DIR__ . '/Font.php';
})();
