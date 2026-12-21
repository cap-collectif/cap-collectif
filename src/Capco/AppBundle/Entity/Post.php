<?php

namespace Capco\AppBundle\Entity;

use Capco\AppBundle\Command\Service\ExportInterface\ExportableContributionInterface;
use Capco\AppBundle\Elasticsearch\IndexableInterface;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Interfaces\CreatableInterface;
use Capco\AppBundle\Entity\Interfaces\Ownerable;
use Capco\AppBundle\Model\CommentableInterface;
use Capco\AppBundle\Model\TranslatableInterface;
use Capco\AppBundle\Traits\BodyUsingJoditWysiwygTrait;
use Capco\AppBundle\Traits\CommentableTrait;
use Capco\AppBundle\Traits\CreatableTrait;
use Capco\AppBundle\Traits\CustomCodeTrait;
use Capco\AppBundle\Traits\OwnerableTrait;
use Capco\AppBundle\Traits\TimestampableTrait;
use Capco\AppBundle\Traits\TranslatableTrait;
use Capco\AppBundle\Traits\UuidTrait;
use Capco\AppBundle\Utils\Text;
use Capco\Capco\Facade\EntityInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Table(name="blog_post")
 *
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\PostRepository")
 *
 * @ORM\HasLifecycleCallbacks()
 */
class Post implements EntityInterface, CommentableInterface, IndexableInterface, Ownerable, TranslatableInterface, CreatableInterface, \Stringable, ExportableContributionInterface
{
    use BodyUsingJoditWysiwygTrait;
    use CommentableTrait;
    use CreatableTrait;
    use CustomCodeTrait;
    use OwnerableTrait;
    use TimestampableTrait;
    use TranslatableTrait;
    use UuidTrait;

    /**
     * @ORM\Column(name="is_published", type="boolean", options={"default": false})
     */
    private bool $isPublished = false;

    /**
     * @ORM\Column(name="dislayed_on_blog", type="boolean", nullable=false)
     */
    private bool $displayedOnBlog = true;

    /**
     * @ORM\Column(name="published_at", type="datetime", nullable=true)
     */
    private \DateTime $publishedAt;

    /**
     * @Gedmo\Timestampable(on="change", field={"title", "body", "abstract"})
     *
     * @ORM\Column(name="updated_at", type="datetime")
     */
    private \DateTime $updatedAt;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\Media", cascade={"persist"})
     *
     * @ORM\JoinColumn(name="media_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    private ?Media $media = null;

    /**
     * @ORM\ManyToMany(targetEntity="Capco\AppBundle\Entity\Theme", inversedBy="posts", cascade={"persist"})
     *
     * @ORM\JoinTable(name="theme_post")
     */
    private Collection $themes;

    /**
     * @ORM\ManyToMany(targetEntity="Capco\AppBundle\Entity\Project", inversedBy="posts", cascade={"persist"})
     *
     * @ORM\JoinTable(name="project_post")
     */
    private Collection $projects;

    /**
     * @ORM\ManyToMany(targetEntity="Capco\AppBundle\Entity\Proposal", cascade={"persist"})
     *
     * @ORM\JoinTable(name="proposal_post")
     */
    private Collection $proposals;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\PostAuthor", cascade={"persist", "remove"}, mappedBy="post", orphanRemoval=true)
     */
    private Collection $authors;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\PostComment", mappedBy="post")
     */
    private Collection $comments;

    public function __construct()
    {
        $this->authors = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->themes = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->proposals = new ArrayCollection();
        $this->commentsCount = 0;
        $this->updatedAt = new \DateTime();
        $this->publishedAt = new \DateTime();
    }

    public function __toString(): string
    {
        return (string) ($this->getId() ? $this->translate()->getTitle() : 'New post');
    }

    public static function getTranslationEntityClass(): string
    {
        return PostTranslation::class;
    }

    public function getTitle(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getTitle();
    }

    public function setTitle(string $title): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setTitle($title);

        return $this;
    }

    public function getAbstract(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getAbstract();
    }

    public function setAbstract(?string $abstract = null): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setAbstract($abstract);

        return $this;
    }

    public function getSlug(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getSlug();
    }

    public function setSlug(string $slug): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setSlug($slug);

        return $this;
    }

    public function getMetaDescription(
        ?string $locale = null,
        ?bool $fallbackToDefault = false
    ): ?string {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getMetaDescription();
    }

    public function setMetaDescription(?string $metadescription = null): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setMetaDescription($metadescription);

        return $this;
    }

    public function getBody(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        $body = $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getBody();

        return html_entity_decode(string: (string) $body, flags: \ENT_QUOTES, encoding: 'UTF-8');
    }

    public function setBody(?string $body = null): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setBody($body);

        return $this;
    }

    public function getBodyText(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getBodyText();
    }

    /**
     * @return string
     */
    public function getAbstractOrBeginningOfTheText(
        ?string $locale = null,
        ?bool $fallbackToDefault = false
    ) {
        if ($this->getAbstract(locale: $locale, fallbackToDefault: $fallbackToDefault)) {
            return Text::htmlToString(str: $this->getAbstract(locale: $locale, fallbackToDefault: $fallbackToDefault));
        }

        $abstract
            = \strlen(string: (string) $this->getBodyText(locale: $locale, fallbackToDefault: $fallbackToDefault)) > 300
                ? substr(string: (string) $this->getBodyText(locale: $locale, fallbackToDefault: $fallbackToDefault), offset: 0, length: 300) . ' [&hellip;]'
                : $this->getBodyText(locale: $locale, fallbackToDefault: $fallbackToDefault);

        return Text::htmlToString(str: $abstract);
    }

    public function setIsPublished(bool $isPublished): self
    {
        $this->isPublished = $isPublished;

        return $this;
    }

    public function getIsPublished(): bool
    {
        return $this->isPublished;
    }

    public function setDisplayedOnBlog(bool $displayedOnBlog): self
    {
        $this->displayedOnBlog = $displayedOnBlog;

        return $this;
    }

    public function isDisplayedOnBlog(): bool
    {
        return $this->displayedOnBlog;
    }

    public function setPublishedAt(?\DateTime $publishedAt): self
    {
        $this->publishedAt = $publishedAt;

        return $this;
    }

    public function publishNow(): self
    {
        $this->isPublished = true;
        $this->publishedAt = new \DateTime();

        return $this;
    }

    public function getPublishedAt(): ?\DateTime
    {
        return $this->publishedAt;
    }

    public function setUpdatedAt(\DateTime $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getUpdatedAt(): \DateTime
    {
        return $this->updatedAt;
    }

    public function addAuthor(PostAuthor $postAuthor): self
    {
        if (
            !$this->authors->contains(element: $postAuthor)
            && !$this->containAuthor(author: $postAuthor->getAuthor())
        ) {
            $this->authors->add($postAuthor);
        }

        return $this;
    }

    public function containAuthor(?Author $author): bool
    {
        if (!$author) {
            return false;
        }

        /** @var PostAuthor $postAuthor */
        foreach ($this->authors as $postAuthor) {
            if ($postAuthor->getAuthor() === $author) {
                return true;
            }
        }

        return false;
    }

    public function getPostAuthor(Author $author): ?PostAuthor
    {
        /** @var PostAuthor $postAuthor */
        foreach ($this->authors as $postAuthor) {
            if ($postAuthor->getAuthor() === $author) {
                return $postAuthor;
            }
        }

        return null;
    }

    public function removeAuthor(PostAuthor $author): self
    {
        if ($this->authors->contains(element: $author)) {
            $this->authors->removeElement(element: $author);
        }

        return $this;
    }

    public function setAuthors(?ArrayCollection $authors): self
    {
        $this->authors = $authors ?? new ArrayCollection(elements: []);

        return $this;
    }

    public function getAuthors(): Collection
    {
        return $this->authors;
    }

    public function getAuthorsObject(): Collection
    {
        return $this->authors->map(func: fn (PostAuthor $author) => $author->getAuthor());
    }

    /**
     * Returns true if the post is publicly visible at a given date.
     */
    public function isPublic(?\DateTime $now = null): bool
    {
        $now ??= new \DateTime();

        return $this->isPublished && $now > $this->publishedAt;
    }

    public function setMedia(?Media $media = null): self
    {
        $this->media = $media;

        return $this;
    }

    public function getMedia(): ?Media
    {
        return $this->media;
    }

    public function getThemes(): Collection
    {
        return $this->themes;
    }

    public function addTheme(Theme $theme): self
    {
        if (!$this->themes->contains(element: $theme)) {
            $this->themes->add($theme);
        }
        $theme->addPost(post: $this);

        return $this;
    }

    public function removeTheme(Theme $theme): self
    {
        $this->themes->removeElement(element: $theme);
        $theme->removePost(post: $this);

        return $this;
    }

    public function getProjects(): Collection
    {
        return $this->projects;
    }

    public function addProject(Project $project): self
    {
        if (!$this->projects->contains(element: $project)) {
            $this->projects->add($project);
        }
        $project->addPost(post: $this);

        return $this;
    }

    /**
     * @return $this
     */
    public function removeProject(Project $project): self
    {
        $this->projects->removeElement(element: $project);
        $project->removePost(post: $this);

        return $this;
    }

    public function getProposals(): Collection
    {
        return $this->proposals;
    }

    public function addProposal(Proposal $proposal): self
    {
        if (!$this->proposals->contains(element: $proposal)) {
            $this->proposals->add($proposal);
        }

        return $this;
    }

    public function removeProposal(Proposal $proposal): self
    {
        if ($this->proposals->contains(element: $proposal)) {
            $this->proposals->removeElement(element: $proposal);
        }

        return $this;
    }

    // **************************** Commentable Methods **************************

    /**
     * @return string
     */
    public function getClassName()
    {
        return 'Post';
    }

    /**
     * @deprecated: please consider using `viewerCanSee` instead.
     */
    public function canDisplay()
    {
        return true;
    }

    /**
     * @return bool
     */
    public function canContribute()
    {
        return $this->isPublished;
    }

    // ************************** Lifecycle **************************************

    /**
     * @ORM\PreRemove
     */
    public function deletePost()
    {
        if ($this->themes->count() > 0) {
            foreach ($this->themes as $theme) {
                $theme->removePost($this);
            }
        }

        if ($this->projects->count() > 0) {
            foreach ($this->projects as $project) {
                $project->removePost($this);
            }
        }
    }

    public function isAuthor(Author $author): bool
    {
        foreach ($this->authors as $postAuthor) {
            if ($postAuthor->getAuthor() === $author) {
                return true;
            }
        }

        return false;
    }

    public function isIndexable(): bool
    {
        return true;
    }

    public static function getElasticsearchPriority(): int
    {
        return 2;
    }

    public static function getElasticsearchTypeName(): string
    {
        return 'post';
    }

    /**
     * @return list<string>
     */
    public static function getElasticsearchSerializationGroups(): array
    {
        return ['Elasticsearch', 'ElasticsearchNestedAuthor'];
    }

    public static function create(User $creator): self
    {
        return (new self())->setCreator(creator: $creator);
    }
}
