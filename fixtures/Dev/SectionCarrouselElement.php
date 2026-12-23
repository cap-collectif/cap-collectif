<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Section\SectionCarrouselElement;

return (static function (): Generator {
    yield 'SectionCarrouselElement1' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement1');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrousel', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement1');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement1 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCannabis', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 1');
        $sectionCarrouselElement->setPosition(position: 1);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'article');
    };

    yield 'SectionCarrouselElement2' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement2');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrousel', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement2');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement2 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageConfinement', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 2');
        $sectionCarrouselElement->setPosition(position: 2);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'project');
    };

    yield 'SectionCarrouselElement3' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement3');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrousel', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement3');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement3 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCereale', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 3');
        $sectionCarrouselElement->setPosition(position: 3);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'event');
    };

    yield 'SectionCarrouselElement4' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement4');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrousel', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement4');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement4 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCafetier', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 4');
        $sectionCarrouselElement->setPosition(position: 4);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: false);
        $sectionCarrouselElement->setType(type: 'theme');
    };

    yield 'SectionCarrouselElement5' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement5');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrousel', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement5');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement5 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageOculus', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 5');
        $sectionCarrouselElement->setPosition(position: 5);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: false);
        $sectionCarrouselElement->setType(type: 'article');
    };

    yield 'SectionCarrouselElement6' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement6');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrousel', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement6');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement6 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCafe', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 6');
        $sectionCarrouselElement->setPosition(position: 6);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'project');
    };

    yield 'SectionCarrouselElement7' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement7');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement7');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement7 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCannabis', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 1');
        $sectionCarrouselElement->setPosition(position: 1);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'article');
    };

    yield 'SectionCarrouselElement8' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement8');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement8');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement8 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageConfinement', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 2');
        $sectionCarrouselElement->setPosition(position: 2);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'project');
    };

    yield 'SectionCarrouselElement9' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement9');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement9');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement9 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCereale', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 3');
        $sectionCarrouselElement->setPosition(position: 3);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'event');
        $sectionCarrouselElement->setStartAt(startAt: '2024-01-16 10:00:00');
        $sectionCarrouselElement->setEndAt(endAt: '2060-01-16 10:00:00');
    };

    yield 'SectionCarrouselElement10' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement10');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement10');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement10 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCafetier', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 4');
        $sectionCarrouselElement->setPosition(position: 4);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: false);
        $sectionCarrouselElement->setType(type: 'theme');
    };

    yield 'SectionCarrouselElement11' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement11');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement11');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement11 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageOculus', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 5');
        $sectionCarrouselElement->setPosition(position: 5);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: false);
        $sectionCarrouselElement->setType(type: 'article');
    };

    yield 'SectionCarrouselElement12' => static function (PlatformFixtures $fixtures): Generator {
        $sectionCarrouselElement = new SectionCarrouselElement();

        yield $sectionCarrouselElement;
        $sectionCarrouselElement->setId(id: 'SectionCarrouselElement12');
        $sectionCarrouselElement->setSection(section: $fixtures->getReference(name: 'SectionCarrouselHighlighted', class: Section::class));
        $sectionCarrouselElement->setTitle(title: 'SectionCarrouselElement12');
        $sectionCarrouselElement->setDescription(description: 'SectionCarrouselElement12 description');
        $sectionCarrouselElement->setImage(image: $fixtures->getReference(name: 'imageCafe', class: Media::class));
        $sectionCarrouselElement->setRedirectLink(redirectLink: 'http://www.example.com');
        $sectionCarrouselElement->setButtonLabel(buttonLabel: 'Label 6');
        $sectionCarrouselElement->setPosition(position: 6);
        $sectionCarrouselElement->setIsDisplayed(isDisplayed: true);
        $sectionCarrouselElement->setType(type: 'project');
    };
})();
