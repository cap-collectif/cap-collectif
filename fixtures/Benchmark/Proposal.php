<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Status;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposal' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'proposal' . $i);
            $proposal->setTitle(title: 'proposal' . $i);
            $proposal->setSlug(slug: 'proposal-' . $i);
            $proposal->setBody(body: $fixtures->faker->text(300));
            $proposal->setAuthor(author: $fixtures->getReference(name: 'voter' . $fixtures->faker->numberBetween(int1: 1, int2: 1000), class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
            $proposal->setStatus(status: $fixtures->getReference(name: 'status' . $fixtures->faker->numberBetween(int1: 1, int2: 2), class: Status::class));
            $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory' . $fixtures->faker->numberBetween(int1: 1, int2: 4), class: ProposalCategory::class));
            $publishedAt = new DateTime();
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setCreatedAt(createdAt: new DateTime());
            $proposal->setReference(reference: $i);
            $proposal->setUndraftAt(undraftAt: $publishedAt);
        };
    }
})();
