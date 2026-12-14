<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\CapcoAppBundleEvents;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Event\CommentChangedEvent;
use Capco\AppBundle\Form\CommentType as CommentForm;
use Capco\AppBundle\GraphQL\DataLoader\Commentable\CommentableCommentsDataLoader;
use Capco\AppBundle\Manager\CommentResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Security\Exception\ProjectAccessDeniedException;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Entity;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class CommentController extends Controller
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly CommentableCommentsDataLoader $commentableCommentsDataLoader,
        private readonly CommentResolver $commentResolver,
        private readonly TranslatorInterface $translator,
        private readonly EntityManagerInterface $em,
        private readonly SessionInterface $session,
        private readonly Manager $manager
    ) {}

    /**
     * @Route("/comments/{commentId}/edit", name="app_comment_edit")
     *
     * @Template("@CapcoApp/Comment/update.html.twig")
     *
     * @Entity("comment", class="CapcoAppBundle:Comment", options={"mapping" = {"commentId": "id"}, "repository_method"= "find", "map_method_signature" = true})
     *
     * @Security("is_granted('ROLE_USER')")
     *
     * @return array|RedirectResponse
     *
     * @throws ProjectAccessDeniedException
     */
    public function updateCommentAction(Request $request, Comment $comment)
    {
        if (false === $comment->canContribute(user: $this->getUser())) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'comment.error.no_contribute', parameters: [], domain: 'CapcoAppBundle'));
        }

        $isAuthorAdmin = $comment->getAuthor() ? $comment->getAuthor()->isAdmin() : false;
        $isModerationEnabled = $this->manager->isActive(name: Manager::moderation_comment);
        if ($isModerationEnabled && $comment->isApproved() && !$isAuthorAdmin) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'cannot-edit-already-approved-comment', parameters: [], domain: 'CapcoAppBundle'));
        }

        $userCurrent = $this->getUser();
        $userPostComment = $comment->getAuthor();

        if ($userCurrent !== $userPostComment) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'comment.error.not_author', parameters: [], domain: 'CapcoAppBundle'));
        }

        $form = $this->createForm(type: CommentForm::class, data: $comment, options: ['actionType' => 'edit']);
        if ($request->isMethod(method: 'POST')) {
            $form->handleRequest(request: $request);

            // We create a session for flashBag
            $flashBag = $this->session->getFlashBag();

            if ($form->isValid()) {
                $comment->resetVotes();
                $this->em->persist($comment);
                $this->em->flush();
                $this->eventDispatcher->dispatch(
                    event: new CommentChangedEvent(comment: $comment, action: 'update'),
                    eventName: CapcoAppBundleEvents::COMMENT_CHANGED
                );

                $flashBag->add('success', $this->translator->trans(id: 'comment.update.success'));

                return $this->redirect(url: $this->commentResolver->getUrlOfRelatedObject(comment: $comment));
            }
            $flashBag->add('danger', $this->translator->trans(id: 'comment.update.error'));
        }

        return ['form' => $form->createView(), 'comment' => $comment];
    }

    /**
     * @Route("/comments/{commentId}/delete", name="app_comment_delete")
     *
     * @Entity("comment", options={"mapping": {"commentId" : "id"}})
     *
     * @Template("@CapcoApp/Comment/delete.html.twig")
     *
     * @Security("is_granted('ROLE_USER')")
     *
     * @return array|RedirectResponse
     *
     * @throws ProjectAccessDeniedException
     */
    public function deleteCommentAction(Request $request, Comment $comment)
    {
        if (false === $comment->canContribute(user: $this->getUser())) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'comment.error.no_contribute', parameters: [], domain: 'CapcoAppBundle'));
        }

        $userCurrent = $this->getUser()->getId();
        $userPostComment = $comment->getAuthor()->getId();

        if ($userCurrent !== $userPostComment) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'comment.error.not_author', parameters: [], domain: 'CapcoAppBundle'));
        }

        // Champ CSRF
        $form = $this->createFormBuilder()->getForm();

        if ('POST' === $request->getMethod()) {
            $form->handleRequest(request: $request);

            // We create a session for flashBag
            $flashBag = $this->session->getFlashBag();

            if ($form->isValid()) {
                $this->em->remove($comment);
                $this->eventDispatcher->dispatch(
                    event: new CommentChangedEvent(comment: $comment, action: 'remove'),
                    eventName: CapcoAppBundleEvents::COMMENT_CHANGED
                );
                $this->em->flush();

                $flashBag->add('info', $this->translator->trans(id: 'comment.delete.success'));

                $this->commentableCommentsDataLoader->invalidate(
                    commentableId: $comment->getRelatedObject()->getId()
                );

                return $this->redirect(url: $this->commentResolver->getUrlOfRelatedObject(comment: $comment));
            }
            $flashBag->add('danger', $this->translator->trans(id: 'comment.delete.error'));
        }

        return ['form' => $form->createView(), 'comment' => $comment];
    }
}
